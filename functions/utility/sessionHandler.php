<?php
  const IDLE_SESSION_LIFETIME_SECONDS = 3600;
  const REMEMBER_ME_SESSION_LIFETIME_SECONDS = 604800;

  function getUserRoleUsingUsercode(string $usercode): ?string {
    $prefix = substr(string: $usercode, offset: 3, length: 2);

    return match ($prefix) {
      'ST' => 'student',
      'FC' => 'faculty',
      'AD' => 'admin',
      default => null,
    };
  }

  function generateSessionID(int $length = 32): string {
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $charactersLength = strlen(string: $characters);
    $token = '';

    for ($i = 0; $i < $length; $i++) {
      try {
        $token .= $characters[random_int(min: 0, max: $charactersLength - 1)];
      }
      catch (Exception) {
        $token .= null;
      }
    }

    return $token;
  }

  function clearAuthenticationSession(bool $destroySession = false): void {
    $keysToUnset = [
      'login_status',
      'last_login_timestamp',
      'id',
      'usercode',
      'email',
      'sessionID',
      'session_ID',
      'passwordResetUserRole',
      'passwordResetUserCode',
      'passwordResetEmail',
      'OTP',
      'changePasswordFormStatus',
    ];

    foreach ($keysToUnset as $key) {
      unset($_SESSION[$key]);
    }

    if ($destroySession) {
      $_SESSION = [];

      if (session_status() === PHP_SESSION_ACTIVE) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
          'expires' => time() - 3600,
          'path' => $params['path'] ?? '/',
          'domain' => $params['domain'] ?? '',
          'secure' => (bool) ($params['secure'] ?? false),
          'httponly' => (bool) ($params['httponly'] ?? true),
          'samesite' => $params['samesite'] ?? 'Lax',
        ]);
        session_destroy();
      }

      return;
    }

    session_regenerate_id(delete_old_session: true);
  }

  function buildAuthenticatedUserCriteria(string $role): ?array {
    $roleMap = getRoleDatabaseMap(role: $role);

    if (is_null(value: $roleMap) || empty($_SESSION['id']) || empty($_SESSION['usercode']) || empty($_SESSION['email'])) {
      return null;
    }

    return [
      $roleMap['id_column'] => $_SESSION['id'],
      $roleMap['usercode_column'] => $_SESSION['usercode'],
      $roleMap['email_column'] => $_SESSION['email'],
    ];
  }

  function rotateRememberMeSession(PDO $db1, string $role, string $userCode, string $oldSessionID, string $newSessionID): bool {
    $roleMap = getRoleDatabaseMap(role: $role);

    if (is_null(value: $roleMap)) {
      return false;
    }

    try {
      $db1->beginTransaction();

      $updateDevice = $db1->prepare(
        query: 'UPDATE ' . $roleMap['device_table'] . '
         SET ' . $roleMap['device_session_column'] . ' = :newSessionID,
             ' . $role . '_session_creation_timestamp = :createdAt,
             ' . $role . '_session_expire_timestamp = :expiresAt,
             ' . $roleMap['remember_me_column'] . ' = :rememberMe
         WHERE ' . $roleMap['usercode_column'] . ' = :usercode
           AND ' . $roleMap['device_session_column'] . ' = :oldSessionID
         LIMIT 1'
      );
      $updateDevice->bindValue(param: ':newSessionID', value: $newSessionID);
      $updateDevice->bindValue(param: ':createdAt', value: getCurrentTimestamp());
      $updateDevice->bindValue(param: ':expiresAt', value: getTimestampAfterDays());
      $updateDevice->bindValue(param: ':rememberMe', value: 1, type: PDO::PARAM_INT);
      $updateDevice->bindValue(param: ':usercode', value: $userCode);
      $updateDevice->bindValue(param: ':oldSessionID', value: $oldSessionID);
      $updateDevice->execute();

      if ($updateDevice->rowCount() < 1) {
        if ($db1->inTransaction()) {
          $db1->rollBack();
        }

        return false;
      }

      if (!is_null(value: $roleMap['timestamps_table']) && !is_null(value: $roleMap['last_login_column'])) {
        $updateLastLogin = $db1->prepare(
          query: 'UPDATE ' . $roleMap['timestamps_table'] . '
           SET ' . $roleMap['last_login_column'] . ' = :lastLogin
           WHERE ' . $roleMap['usercode_column'] . ' = :usercode
           LIMIT 1'
        );
        $updateLastLogin->bindValue(param: ':lastLogin', value: getCurrentTimestamp());
        $updateLastLogin->bindValue(param: ':usercode', value: $userCode);
        $updateLastLogin->execute();
      }

      $db1->commit();
      return true;
    }
    catch (PDOException) {
      if ($db1->inTransaction()) {
        $db1->rollBack();
      }

      return false;
    }
  }

  function fetchDeviceSessionRecord(PDO $db, string $role, string $userCode, string $sessionID): ?array {
    $roleMap = getRoleDatabaseMap(role: $role);

    if (is_null(value: $roleMap)) {
      return null;
    }

    try {
      $fetchDeviceSessionRecord = $db->prepare(
        query: 'SELECT * FROM ' . $roleMap['device_table'] . '
         WHERE ' . $roleMap['usercode_column'] . ' = :usercode
           AND ' . $roleMap['device_session_column'] . ' = :sessionID
         LIMIT 1'
      );
      $fetchDeviceSessionRecord->bindValue(param: ':usercode', value: $userCode);
      $fetchDeviceSessionRecord->bindValue(param: ':sessionID', value: $sessionID);
      $fetchDeviceSessionRecord->execute();

      $result = $fetchDeviceSessionRecord->fetch(mode: PDO::FETCH_ASSOC);
      return $result ?: null;
    }
    catch (PDOException) {
      return null;
    }
  }

  function isDeviceSessionRecordValid(string $role, ?array $deviceRecord, bool $requireRememberMe = false): bool {
    $roleMap = getRoleDatabaseMap(role: $role);

    if (is_null(value: $roleMap) || is_null(value: $deviceRecord)) {
      return false;
    }

    if ($requireRememberMe && (int) ($deviceRecord[$roleMap['remember_me_column']] ?? 0) !== 1) {
      return false;
    }

    return !isStoredTimestampExpired(inputTimestamp: $deviceRecord[$role . '_session_expire_timestamp'] ?? null);
  }

  function touchSessionActivity(PDO $db, string $role, string $userCode, string $sessionID, bool $isRememberMe): void {
    $roleMap = getRoleDatabaseMap(role: $role);
    if (is_null(value: $roleMap)) return;

    if ($isRememberMe) {
      $stmt = $db->prepare(
        query: 'UPDATE ' . $roleMap['device_table'] . '
        SET ' . $role . '_last_activity_timestamp = :now
        WHERE ' . $roleMap['usercode_column'] . ' = :usercode
          AND ' . $roleMap['device_session_column'] . ' = :sessionID
        LIMIT 1'
      );
    }
    else {
      $stmt = $db->prepare(
        query: 'UPDATE ' . $roleMap['device_table'] . '
        SET ' . $role . '_session_expire_timestamp = :expiry,
            ' . $role . '_last_activity_timestamp = :now
        WHERE ' . $roleMap['usercode_column'] . ' = :usercode
          AND ' . $roleMap['device_session_column'] . ' = :sessionID
        LIMIT 1'
      );
      $stmt->bindValue(param: ':expiry', value: getTimestampAfterSeconds(seconds: IDLE_SESSION_LIFETIME_SECONDS));
    }
    $stmt->bindValue(param: ':now', value: getCurrentTimestamp());
    $stmt->bindValue(param: ':usercode', value: $userCode);
    $stmt->bindValue(param: ':sessionID', value: $sessionID);

    try { $stmt->execute(); } catch (PDOException) {}
  }

  function checkLoginStatus(PDO $db): bool {
    if (empty($_SESSION['login_status']) || empty($_SESSION['usercode']) || empty($_SESSION['sessionID'])) {
      return false;
    }

    $role = getUserRoleUsingUsercode(usercode: $_SESSION['usercode']);
    if (is_null(value: $role)) {
      return false;
    }

    $baseConditions = buildAuthenticatedUserCriteria(role: $role);
    if ($baseConditions === []) {
      return false;
    }

    $roleMap = getRoleDatabaseMap(role: $role);
    if (!checkUserRecord(db: $db, table: $roleMap['details_table'], conditions: $baseConditions)) {
      return false;
    }

    $deviceRecord = fetchDeviceSessionRecord(db: $db, role: $role, userCode: $_SESSION['usercode'], sessionID: $_SESSION['sessionID']);

    if (!isDeviceSessionRecordValid(role: $role, deviceRecord: $deviceRecord)) {
      return false;
    }

    $isRememberMe = (int) ($deviceRecord[$roleMap['remember_me_column']] ?? 0) === 1;
    touchSessionActivity(db: $db, role: $role, userCode: $_SESSION['usercode'], sessionID: $_SESSION['sessionID'], isRememberMe: $isRememberMe);

    return true;
  }

  function getAuthenticatedUserRecord(PDO $db): ?array {
    if (!checkLoginStatus(db: $db) || empty($_SESSION['usercode'])) {
      return null;
    }

    $role = getUserRoleUsingUsercode(usercode: $_SESSION['usercode']);
    if (is_null(value: $role)) {
      return null;
    }

    $criteria = buildAuthenticatedUserCriteria(role: $role);
    if ($criteria === []) {
      return null;
    }

    return fetchUserRecordsFromMultipleTables(db: $db, tables: getTableArray(userType: $role), criteria: $criteria);
  }

  // Clears Current Active Session in Database + Saved Device Details in Database + Saved Login Credentials on Device.
  function deleteRememberMeData(PDO $db1, PDO $db2, string $role, string $userCode, string $sessionID): void {
    $roleMap = getRoleDatabaseMap(role: $role);

    if (is_null(value: $roleMap)) {
      throw new InvalidArgumentException(message: 'Invalid role');
    }

    $maxRetriesForDeviceDeletion = 3;
    for ($currentAttemptForDeviceDeletion = 1;
      $currentAttemptForDeviceDeletion <= $maxRetriesForDeviceDeletion;
      $currentAttemptForDeviceDeletion++) {
      try {
        $db1->beginTransaction();

        $deleteDeviceDetails = $db1->prepare(
          query: 'DELETE FROM ' . $roleMap['device_table'] . '
                 WHERE ' . $roleMap['usercode_column'] . ' = :usercode
                   AND ' . $roleMap['device_session_column'] . ' = :sessionID');
        $deleteDeviceDetails->bindValue(param: ':usercode', value: $userCode);
        $deleteDeviceDetails->bindValue(param: ':sessionID', value: $sessionID);
        $deleteDeviceDetails->execute();

        $db1->commit();
        destroyCookie(cookieName: 'rememberMe');
        return;
      }
      catch (PDOException $ex) {
        if ($db1->inTransaction())
          $db1->rollBack();

        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db: $db2, errorCode: ERR_FUNC_DB_W_001, usercode: $userCode, userRole: $role, url: getCurrentURL(), detail: ucfirst(string: $role) . ' Remember-me deletion failed: ' . $ex->getMessage());
          setToast(message: ERR_FUNC_DB_W_001['public_msg'], type: 'danger', errorCode: ERR_FUNC_DB_W_001['code']);
          return;
        }

        if ($currentAttemptForDeviceDeletion === $maxRetriesForDeviceDeletion) {
          logAppError(
            db: $db2, errorCode: ERR_FUNC_DB_W_002, usercode: $userCode, userRole: $role, url: getCurrentURL(), detail: ucfirst(string: $role) . ' Remember-me deletion failed: Max retry attempts exhausted.');
          setToast(message: ERR_FUNC_DB_W_002['public_msg'], type: 'danger', errorCode: ERR_FUNC_DB_W_002['code']);
          return;
        }

        sleep(seconds: 2 ** $currentAttemptForDeviceDeletion);
      }
    }
  }

  // Clears Current Active Session in Database + Saved Login Credentials on Device.
  function removeRememberMeDevice(PDO $db1, PDO $db2, string $role, string $usercode, string $sessionID): void {
    $roleMap = getRoleDatabaseMap(role: $role);

    if (is_null(value: $roleMap)) {
      throw new invalidArgumentException(message: 'Invalid role');
    }

    $maxRetriesForDeviceDeletion = 3;
    for ($currentAttemptForDeviceDeletion = 1;
      $currentAttemptForDeviceDeletion <= $maxRetriesForDeviceDeletion;
      $currentAttemptForDeviceDeletion++) {
      try {
        $query = $db1->prepare(
          query: 'DELETE FROM ' . $roleMap['device_table'] . '
                  WHERE ' . $roleMap['usercode_column'] . ' = :usercode
                    AND ' . $roleMap['device_session_column'] . ' = :sessionID
                  LIMIT 1'
        );

        $query->bindValue(param: ':usercode', value: $usercode);
        $query->bindValue(param: ':sessionID', value: $sessionID);
        $query->execute();

        if ($query->rowCount() < 1) {
          return;
        }

        // Only clear this browser's cookie if it's actually the session being revoked.
        if (isset($_SESSION['sessionID']) && hash_equals(known_string: $_SESSION['sessionID'], user_string: $sessionID)) {
          destroyCookie(cookieName: 'rememberMe');
        }

        return;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db: $db2,
            errorCode: ERR_FUNC_DB_W_003,
            usercode: $usercode,
            userRole: $role,
            url: getCurrentURL(),
            detail: ucfirst(string: $role) . ' Remember-me device deletion failed: ' . $ex->getMessage()
          );
          setToast(message: ERR_FUNC_DB_W_003['public_msg'], type: 'danger', errorCode: ERR_FUNC_DB_W_003['code']);
          return;
        }

        if ($currentAttemptForDeviceDeletion === $maxRetriesForDeviceDeletion) {
          logAppError(
            db: $db2,
            errorCode: ERR_FUNC_DB_W_004,
            usercode: $usercode,
            userRole: $role,
            url: getCurrentURL(),
            detail: ucfirst(string: $role) . ' Remember-me device deletion failed: Max retry attempts exhausted.'
          );
          setToast(message: ERR_FUNC_DB_W_004['public_msg'], type: 'danger', errorCode: ERR_FUNC_DB_W_004['code']);
          return;
        }

        sleep(seconds: 2 ** $currentAttemptForDeviceDeletion);
      }
    }
  }


