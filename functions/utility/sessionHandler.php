<?php
  const IDLE_SESSION_LIFETIME_SECONDS = 3600;
  const REMEMBER_ME_SESSION_LIFETIME_SECONDS = 604800;

  /**
   * @param int $length
   * @return string
   */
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

  /**
   * @param string $role
   * @return array|null
   */
  function buildAuthenticatedUserCriteria(string $role): ?array {
    $roleMap = getRoleDatabaseMap(userRole: $role);

    if (is_null(value: $roleMap) || empty($_SESSION['id']) || empty($_SESSION['usercode']) || empty($_SESSION['email'])) {
      return null;
    }

    return [
      $roleMap['id_column'] => $_SESSION['id'],
      $roleMap['usercode_column'] => $_SESSION['usercode'],
      $roleMap['email_column'] => $_SESSION['email'],
    ];
  }

  /**
   * Store a remember-me cookie for an authenticated session.
   *
   * @param PDO $db2
   * @param string $usercode
   * @param string $sessionID
   * @return void
   */
  function rememberAuthenticatedSession(PDO $db2, string $usercode, string $sessionID): void {
    global $rememberMeEncryptionKey;
    $cookieValue = encryptTokenPayload(
      payload: [
        'purpose' => 'remember_me',
        'usercode' => $usercode,
        'session_id' => $sessionID,
        'exp' => time() + (7 * 86400),
        'v' => 2
      ],
      secretKey: $rememberMeEncryptionKey
    );
    if (is_string(value: $cookieValue) && $cookieValue !== '') {
      createCookie(cookieName: 'rememberMe', cookieValue: $cookieValue, cookieExpiryInDays: 7);
      return;
    }
    logAppError(
      db2: $db2,
      errorCode: ERR_FUNC_SV_002,
      usercode: !empty($usercode) ? $usercode : null,
      userRole: !empty($usercode) ? getUserRoleUsingUsercode(usercode: $usercode) : null,
      url: getCurrentURL(),
      detail: 'Remember-me cookie encryption fails.'
    );
  }

  /**
   * @param bool $destroySession
   * @return void
   */
  function clearAuthenticationSession(bool $destroySession = false): void {
    $keysToUnset = [
      'login_status',
      'last_login_timestamp',
      'id',
      'usercode',
      'email',
      'sessionID',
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

  /**
   * @param PDO $db1
   * @param PDO $db2
   * @return array|null
   */
  function getAuthenticatedUserRecord(PDO $db1, PDO $db2): ?array {
    if (!checkLoginStatus(db1: $db1, db2: $db2) || empty($_SESSION['usercode'])) {
      return null;
    }

    $role = $_SESSION['role'] ?? null;
    if (is_null(value: $role)) {
      return null;
    }

    $criteria = buildAuthenticatedUserCriteria(role: $role);
    if ($criteria === []) {
      return null;
    }

    return fetchUserRecordsFromMultipleTables(db1: $db1, tnames: getTableArray(userRole: $role), criteria: $criteria, db2: $db2);
  }

  /**
   * @param PDO $db1
   * @param string $userRole
   * @param string $usercode
   * @param string $oldSessionID
   * @param string $newSessionID
   * @param PDO $db2
   * @return bool
   */
  function rotateRememberMeSession(PDO $db1, string $userRole, string $usercode, string $oldSessionID, string $newSessionID, PDO $db2): bool {
    if (!isValidSqlIdentifier(identifier: $userRole)) {
      return false;
    }
    $roleMap = getRoleDatabaseMap(userRole: $userRole);

    if (is_null(value: $roleMap)) {
      return false;
    }

    $maxRetriesForRotatingRememberMeSession = 3;
    for ($currentRetriesForRotatingRememberMeSession = 1; $currentRetriesForRotatingRememberMeSession <= $maxRetriesForRotatingRememberMeSession; $currentRetriesForRotatingRememberMeSession++) {
      try {
        $db1->beginTransaction();

        $updateDevice = $db1->prepare(
          query: 'UPDATE ' . $roleMap['device_table'] . '
                  SET ' . $roleMap['device_session_column'] . ' = :newSessionID,
                      ' . $userRole . '_session_creation_timestamp = :createdAt,
                      ' . $userRole . '_session_expire_timestamp = :expiresAt,
                      ' . $roleMap['remember_me_column'] . ' = :rememberMe
                  WHERE ' . $roleMap['usercode_column'] . ' = :usercode
                    AND ' . $roleMap['device_session_column'] . ' = :oldSessionID
                  LIMIT 1'
        );
        $updateDevice->bindValue(param: ':newSessionID', value: $newSessionID);
        $updateDevice->bindValue(param: ':createdAt', value: getCurrentTimestamp());
        $updateDevice->bindValue(param: ':expiresAt', value: getTimestampAfterSeconds(seconds: 7 * 86400));
        $updateDevice->bindValue(param: ':rememberMe', value: 1, type: PDO::PARAM_INT);
        $updateDevice->bindValue(param: ':usercode', value: $usercode);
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
          $updateLastLogin->bindValue(param: ':usercode', value: $usercode);
          $updateLastLogin->execute();
        }

        $db1->commit();
        return true;
      }
      catch (PDOException $ex) {
        if ($db1->inTransaction()) {
          $db1->rollBack();
        }

        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_FUNC_DB_T_005,
            usercode: $_SESSION['usercode'] ?? null,
            userRole: $_SESSION['role'] ?? null,
            url: getCurrentURL(),
            detail: 'Error rotating Remember Me Session: ' . $ex->getMessage(),
          );
          return false;
        }
      }

      if ($currentRetriesForRotatingRememberMeSession === $maxRetriesForRotatingRememberMeSession) {
        logAppError(
          db2: $db2,
          errorCode: ERR_FUNC_DB_T_006,
          usercode: $_SESSION['usercode'] ?? null,
          userRole: $_SESSION['role'] ?? null,
          url: getCurrentURL(),
          detail: 'Error rotating Remember Me Session: Max retry attempts exhausted.',
        );
        return false;
      }
    }
    return false; // Defense for Return Type
  }

  /**
   * @param PDO $db1
   * @param string $userRole
   * @param string $usercode
   * @param string $sessionID
   * @param PDO $db2
   * @return array|null
   */
  function fetchDeviceSessionRecord(PDO $db1, string $userRole, string $usercode, string $sessionID, PDO $db2): ?array {
    if (!isValidSqlIdentifier(identifier: $userRole)) {
      return null;
    }

    $roleMap = getRoleDatabaseMap(userRole: $userRole);

    if (is_null(value: $roleMap)) {
      return null;
    }

    $maxRetriesForFetchingDeviceSessionRecord = 3;
    for ($currentAttemptForFetchingDeviceSessionRecord = 1;
      $currentAttemptForFetchingDeviceSessionRecord <= $maxRetriesForFetchingDeviceSessionRecord;
      $currentAttemptForFetchingDeviceSessionRecord++) {
      try {
        $fetchDeviceSessionRecord = $db1->prepare(
          query: 'SELECT * FROM ' . $roleMap['device_table'] . '
                  WHERE ' . $roleMap['usercode_column'] . ' = :usercode
                    AND ' . $roleMap['device_session_column'] . ' = :sessionID
                  LIMIT 1'
        );
        $fetchDeviceSessionRecord->bindValue(param: ':usercode', value: $usercode);
        $fetchDeviceSessionRecord->bindValue(param: ':sessionID', value: $sessionID);
        $fetchDeviceSessionRecord->execute();

        $result = $fetchDeviceSessionRecord->fetch(mode: PDO::FETCH_ASSOC);
        return $result ?: null;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_FUNC_DB_R_033,
            usercode: $_SESSION['usercode'] ?? null,
            userRole: $_SESSION['role'] ?? null,
            url: getCurrentURL(),
            detail: 'Error fetching Device Session Record: ' . $ex->getMessage(),
          );
          return null;
        }
      }
      if ($currentAttemptForFetchingDeviceSessionRecord === $maxRetriesForFetchingDeviceSessionRecord) {
        logAppError(
          db2: $db2,
          errorCode: ERR_FUNC_DB_R_034,
          usercode: $_SESSION['usercode'] ?? null,
          userRole: $_SESSION['role'] ?? null,
          url: getCurrentURL(),
          detail: 'Error fetching Device Session Record: Max retry attempts exhausted.',
        );
        return null;
      }
    }
    return null; // Defense for Return Type
  }

  /**
   * @param string $role
   * @param array|null $deviceRecord
   * @param bool $requireRememberMe
   * @return bool
   */
  function isDeviceSessionRecordValid(string $role, ?array $deviceRecord, bool $requireRememberMe = false): bool {
    $roleMap = getRoleDatabaseMap(userRole: $role);

    if (is_null(value: $roleMap) || is_null(value: $deviceRecord)) {
      return false;
    }

    if ($requireRememberMe && (int) ($deviceRecord[$roleMap['remember_me_column']] ?? 0) !== 1) {
      return false;
    }

    return !isStoredTimestampExpired(inputTimestamp: $deviceRecord[$role . '_session_expire_timestamp'] ?? null);
  }

  /**
   * @param PDO $db1
   * @param string $userRole
   * @param string $usercode
   * @param string $sessionID
   * @param bool $isRememberMe
   * @param PDO $db2
   * @return void
   */
  function touchSessionActivity(PDO $db1, string $userRole, string $usercode, string $sessionID, bool $isRememberMe, PDO $db2): void {
    if (!isValidSqlIdentifier(identifier: $userRole)) {
      return;
    }

    $roleMap = getRoleDatabaseMap(userRole: $userRole);
    if (is_null(value: $roleMap)) return;

    $maxRetriesForTouchingSessionActivity = 3;
    for ($currentAttemptForTouchingSessionActivity = 1;
      $currentAttemptForTouchingSessionActivity <= $maxRetriesForTouchingSessionActivity;
      $currentAttemptForTouchingSessionActivity++) {
      try {
        if ($isRememberMe) {
          $touchSessionActivity = $db1->prepare(
            query: 'UPDATE ' . $roleMap['device_table'] . '
                    SET ' . $userRole . '_last_activity_timestamp = :now
                    WHERE ' . $roleMap['usercode_column'] . ' = :usercode
                      AND ' . $roleMap['device_session_column'] . ' = :sessionID
                    LIMIT 1'
          );
        }
        else {
          $touchSessionActivity = $db1->prepare(
            query: 'UPDATE ' . $roleMap['device_table'] . '
                    SET ' . $userRole . '_session_expire_timestamp = :expiry,
                        ' . $userRole . '_last_activity_timestamp = :now
                    WHERE ' . $roleMap['usercode_column'] . ' = :usercode
                      AND ' . $roleMap['device_session_column'] . ' = :sessionID
                    LIMIT 1'
          );
          $touchSessionActivity->bindValue(param: ':expiry', value: getTimestampAfterSeconds(seconds: IDLE_SESSION_LIFETIME_SECONDS));
        }
        $touchSessionActivity->bindValue(param: ':now', value: getCurrentTimestamp());
        $touchSessionActivity->bindValue(param: ':usercode', value: $usercode);
        $touchSessionActivity->bindValue(param: ':sessionID', value: $sessionID);

        $touchSessionActivity->execute();
        return;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_FUNC_DB_W_009,
            usercode: $_SESSION['usercode'] ?? null,
            userRole: $_SESSION['role'] ?? null,
            url: getCurrentURL(),
            detail: 'Error touching Session Activity: ' . $ex->getMessage(),
          );
          return;
        }
      }
      if ($currentAttemptForTouchingSessionActivity === $maxRetriesForTouchingSessionActivity) {
        logAppError(
          db2: $db2,
          errorCode: ERR_FUNC_DB_W_010,
          usercode: $_SESSION['usercode'] ?? null,
          userRole: $_SESSION['role'] ?? null,
          url: getCurrentURL(),
          detail: 'Error touching Session Activity: Max retry attempts exhausted.',
        );
        return;
      }
    }
  }

  /**
   * @param PDO $db1
   * @param PDO $db2
   * @return bool
   */
  function checkLoginStatus(PDO $db1, PDO $db2): bool {
    if (empty($_SESSION['login_status']) || empty($_SESSION['usercode']) || empty($_SESSION['sessionID'])) {
      return false;
    }

    $role = $_SESSION['role'] ?? null;
    if (is_null(value: $role)) {
      return false;
    }

    $baseConditions = buildAuthenticatedUserCriteria(role: $role);
    if ($baseConditions === []) {
      return false;
    }

    $roleMap = getRoleDatabaseMap(userRole: $role);
    if (!checkUserRecord(db1: $db1, tname: $roleMap['details_table'], conditions: $baseConditions, db2: $db2)) {
      return false;
    }

    $deviceRecord = fetchDeviceSessionRecord(db1: $db1, userRole: $role, usercode: $_SESSION['usercode'], sessionID: $_SESSION['sessionID'], db2: $db2);

    if (!isDeviceSessionRecordValid(role: $role, deviceRecord: $deviceRecord)) {
      return false;
    }

    $isRememberMe = (int) ($deviceRecord[$roleMap['remember_me_column']] ?? 0) === 1;
    touchSessionActivity(db1: $db1, userRole: $role, usercode: $_SESSION['usercode'], sessionID: $_SESSION['sessionID'], isRememberMe: $isRememberMe, db2: $db2);

    return true;
  }

  // Clears Current Active Session in Database + Saved Device Details in Database + Saved Login Credentials on Device.
  /**
   * @param PDO $db1
   * @param PDO $db2
   * @param string $role
   * @param string $usercode
   * @param string $sessionID
   * @return void
   */
  function deleteRememberMeData(PDO $db1, PDO $db2, string $role, string $usercode, string $sessionID): void {
    $roleMap = getRoleDatabaseMap(userRole: $role);

    if (is_null(value: $roleMap)) {
      throw new InvalidArgumentException(message: 'Invalid role');
    }

    $maxRetriesForDeletingRememberMeData = 3;
    for ($currentAttemptForDeletingRememberMeData = 1;
      $currentAttemptForDeletingRememberMeData <= $maxRetriesForDeletingRememberMeData;
      $currentAttemptForDeletingRememberMeData++) {
      try {
        $deleteDeviceDetails = $db1->prepare(
          query: 'DELETE FROM ' . $roleMap['device_table'] . '
                  WHERE ' . $roleMap['usercode_column'] . ' = :usercode
                    AND ' . $roleMap['device_session_column'] . ' = :sessionID'
        );
        $deleteDeviceDetails->bindValue(param: ':usercode', value: $usercode);
        $deleteDeviceDetails->bindValue(param: ':sessionID', value: $sessionID);
        $deleteDeviceDetails->execute();

        destroyCookie(cookieName: 'rememberMe');
        return;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_FUNC_DB_W_011,
            usercode: !empty($usercode) ? $usercode : null,
            userRole: !empty($role) ? $role : null,
            url: getCurrentURL(),
            detail: ucfirst(string: $role) . ' Remember-me deletion failed: ' . $ex->getMessage()
          );
          return;
        }
      }

      if ($currentAttemptForDeletingRememberMeData === $maxRetriesForDeletingRememberMeData) {
        logAppError(
          db2: $db2,
          errorCode: ERR_FUNC_DB_W_012,
          usercode: !empty($usercode) ? $usercode : null,
          userRole: !empty($role) ? $role : null,
          url: getCurrentURL(),
          detail: ucfirst(string: $role) . ' Remember-me deletion failed: Max retry attempts exhausted.'
        );
        return;
      }
      sleep(seconds: 2 ** $currentAttemptForDeletingRememberMeData);
    }
  }

  // Clears Current Active Session in Database + Saved Login Credentials on Device.
  /**
   * @param PDO $db1
   * @param PDO $db2
   * @param string $role
   * @param string $usercode
   * @param string $sessionID
   * @return void
   */
  function removeRememberMeDevice(PDO $db1, PDO $db2, string $role, string $usercode, string $sessionID): void {
    $roleMap = getRoleDatabaseMap(userRole: $role);

    if (is_null(value: $roleMap)) {
      throw new InvalidArgumentException(message: 'Invalid role');
    }

    $maxRetriesForRemovingRememberMeDevice = 3;
    for ($currentAttemptForRemovingRememberMeDevice = 1;
      $currentAttemptForRemovingRememberMeDevice <= $maxRetriesForRemovingRememberMeDevice;
      $currentAttemptForRemovingRememberMeDevice++) {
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
            db2: $db2,
            errorCode: ERR_FUNC_DB_W_013,
            usercode: !empty($usercode) ? $usercode : null,
            userRole: !empty($role) ? $role : null,
            url: getCurrentURL(),
            detail: ucfirst(string: $role) . ' Remember-me device deletion failed: ' . $ex->getMessage()
          );
          return;
        }
      }

      if ($currentAttemptForRemovingRememberMeDevice === $maxRetriesForRemovingRememberMeDevice) {
        logAppError(
          db2: $db2,
          errorCode: ERR_FUNC_DB_W_014,
          usercode: !empty($usercode) ? $usercode : null,
          userRole: !empty($role) ? $role : null,
          url: getCurrentURL(),
          detail: ucfirst(string: $role) . ' Remember-me device deletion failed: Max retry attempts exhausted.'
        );
        return;
      }
      sleep(seconds: 2 ** $currentAttemptForRemovingRememberMeDevice);
    }
  }

  /**
   * @param string $userRole
   * @param array $userRecord
   * @param string $generatedSessionID
   * @return bool
   */
  function setupUserSession(string $userRole, array $userRecord, string $generatedSessionID): bool {
    $roleMap = getRoleDatabaseMap(userRole: $userRole);

    if (is_null(value: $roleMap)) {
      return false;
    }

    $requiredColumns = [
      $roleMap['id_column'],
      $roleMap['usercode_column'],
      $roleMap['email_column'],
    ];

    foreach ($requiredColumns as $column) {
      if (!isset($userRecord[$column])) {
        return false;
      }
    }

    $_SESSION['login_status'] = true;
    $_SESSION['last_login_timestamp'] = getCurrentTimestamp();
    $_SESSION['id'] = $userRecord[$roleMap['id_column']];
    $_SESSION['usercode'] = $userRecord[$roleMap['usercode_column']];
    $_SESSION['email'] = $userRecord[$roleMap['email_column']];
    $_SESSION['role'] = $userRole;
    $_SESSION['sessionID'] = $generatedSessionID;

    return true;
  }

  /**
   * @param PDO $db1
   * @param string $userType
   * @param array $userData
   * @param string $rememberMePreference
   * @param string $generatedSessionID
   * @param PDO $db2
   * @return bool
   */
  function saveDeviceDetails(PDO $db1, string $userType, array $userData, string $rememberMePreference, string $generatedSessionID, PDO $db2): bool {
    $userRole = match ($userType) {
      'ST' => 'student',
      'FC' => 'faculty',
      'AD' => 'admin',
      default => null,
    };

    if (!isValidSqlIdentifier(identifier: $userRole)) {
      return false;
    }

    $roleMap = !is_null(value: $userRole) ? getRoleDatabaseMap(userRole: $userRole) : null;
    if (is_null(value: $roleMap) || count(value: $userData) < 3) {
      return false;
    }

    [$id, $usercode, $email] = $userData;
    $deviceDetails = getUserLoginEnvironment();
    $maxRetriesForUpdatingLoginDetails = 3;

    for ($currentAttemptForUpdatingLoginDetails = 1;
      $currentAttemptForUpdatingLoginDetails <= $maxRetriesForUpdatingLoginDetails;
      $currentAttemptForUpdatingLoginDetails++) {
      try {
        $db1->beginTransaction();

        $currentTimestamp = getCurrentTimestamp();
        $opted_for_remember_me = checkForEquality(value1: $rememberMePreference, value2: 'on', equalityType: 'strict') ? 1 : 0;
        $sessionLifetime = $opted_for_remember_me === 1
          ? REMEMBER_ME_SESSION_LIFETIME_SECONDS
          : IDLE_SESSION_LIFETIME_SECONDS;
        $sessionExpireTimestamp = getTimestampAfterSeconds(seconds: $sessionLifetime);

        $insertSql = 'INSERT INTO ' . $roleMap['device_table'] . ' (' .
          implode(separator: ', ', array: [
            $roleMap['id_column'],
            $roleMap['usercode_column'],
            $roleMap['email_column'],
            $userRole . '_IP_address',
            $userRole . '_browser',
            $userRole . '_browser_version',
            $userRole . '_platform',
            $userRole . '_device_type',
            $userRole . '_user_agent',
            $roleMap['device_session_column'],
            $userRole . '_session_creation_timestamp',
            $userRole . '_session_expire_timestamp',
            $userRole . '_last_activity_timestamp',
            $roleMap['remember_me_column'],
          ]) .
          ') VALUES (' .
          implode(separator: ', ', array: [
            ':id',
            ':usercode',
            ':email',
            ':ipAddress',
            ':browser',
            ':browserVersion',
            ':platform',
            ':device_type',
            ':user_agent',
            ':sessionID',
            ':session_creation_timestamp',
            ':sessionExpireTimestamp',
            ':lastActivityTimestamp',
            ':rememberMe',
          ]) .
          ')';

        $saveDeviceDetails = $db1->prepare(query: $insertSql);
        $saveDeviceDetails->bindValue(param: ':id', value: $id, type: PDO::PARAM_INT);
        $saveDeviceDetails->bindValue(param: ':usercode', value: $usercode);
        $saveDeviceDetails->bindValue(param: ':email', value: $email);
        $saveDeviceDetails->bindValue(param: ':ipAddress', value: $deviceDetails['ip_address']);
        $saveDeviceDetails->bindValue(param: ':browser', value: $deviceDetails['browser']);
        $saveDeviceDetails->bindValue(param: ':browserVersion', value: $deviceDetails['browser_version']);
        $saveDeviceDetails->bindValue(param: ':platform', value: $deviceDetails['platform']);
        $saveDeviceDetails->bindValue(param: ':device_type', value: $deviceDetails['device_type']);
        $saveDeviceDetails->bindValue(param: ':user_agent', value: $deviceDetails['user_agent']);
        $saveDeviceDetails->bindValue(param: ':sessionID', value: $generatedSessionID);
        $saveDeviceDetails->bindValue(param: ':session_creation_timestamp', value: $currentTimestamp);
        $saveDeviceDetails->bindValue(param: ':sessionExpireTimestamp', value: $sessionExpireTimestamp);
        $saveDeviceDetails->bindValue(param: ':lastActivityTimestamp', value: $currentTimestamp);
        $saveDeviceDetails->bindValue(param: ':rememberMe', value: $opted_for_remember_me, type: PDO::PARAM_INT);
        $saveDeviceDetails->execute();

        if (!is_null(value: $roleMap['timestamps_table']) && !is_null(value: $roleMap['last_login_column'])) {
          $updateTimestamp = $db1->prepare(
            query: 'UPDATE ' . $roleMap['timestamps_table'] . '
                    SET ' . $roleMap['last_login_column'] . ' = :last_login_timestamp
                    WHERE ' . $roleMap['usercode_column'] . ' = :usercode
                    LIMIT 1'
          );
          $updateTimestamp->bindValue(param: ':last_login_timestamp', value: $currentTimestamp);
          $updateTimestamp->bindValue(param: ':usercode', value: $usercode);
          $updateTimestamp->execute();
        }

        $db1->commit();
        return true;
      }
      catch (PDOException $ex) {
        if ($db1->inTransaction()) {
          $db1->rollBack();
        }

        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_FUNC_DB_T_007,
            usercode: !empty($usercode) ? $usercode : null,
            userRole: !empty($userRole) ? $userRole : null,
            url: getCurrentURL(),
            detail: 'Error saving device details: ' . $ex->getMessage()
          );
          return false;
        }
      }

      if ($currentAttemptForUpdatingLoginDetails === $maxRetriesForUpdatingLoginDetails) {
        logAppError(
          db2: $db2,
          errorCode: ERR_FUNC_DB_T_008,
          usercode: !empty($usercode) ? $usercode : null,
          userRole: !empty($userRole) ? $userRole : null,
          url: getCurrentURL(),
          detail: 'Error saving device details: Max retry attempts exhausted.'
        );
        return false;
      }
      sleep(seconds: 2 ** $currentAttemptForUpdatingLoginDetails);
    }

    return false; // Defense for Return Type
  }

  // Controls Login using Cookies
  /**
   * @param PDO $db1
   * @param PDO $db2
   * @param string $role
   * @param string $usercode
   * @param string $sessionID
   * @param array $userRecord
   * @return void
   */
  function handleRememberMeAutoLogin(PDO $db1, PDO $db2, string $role, string $usercode, string $sessionID, array $userRecord): void {
    global $rememberMeEncryptionKey;

    $roleMap = getRoleDatabaseMap(userRole: $role);
    if (is_null(value: $roleMap)) {
      return;
    }

    $deviceRecord = fetchDeviceSessionRecord(db1: $db1, userRole: $role, usercode: $usercode, sessionID: $sessionID, db2: $db2);

    if ($deviceRecord && isDeviceSessionRecordValid(role: $role, deviceRecord: $deviceRecord, requireRememberMe: true)) {
      $rotatedSessionID = generateSessionID();

      if (!rotateRememberMeSession(db1: $db1, userRole: $role, usercode: $usercode, oldSessionID: $sessionID, newSessionID: $rotatedSessionID, db2: $db2)) {
        deleteRememberMeData(db1: $db1, db2: $db2, role: $role, usercode: $usercode, sessionID: $sessionID);
        return;
      }

      if (!setupUserSession(userRole: $role, userRecord: $userRecord, generatedSessionID: $rotatedSessionID)) {
        deleteRememberMeData(db1: $db1, db2: $db2, role: $role, usercode: $usercode, sessionID: $sessionID);
        return;
      }

      $cookieValue = encryptTokenPayload(
        payload: [
          'purpose' => 'remember_me',
          'usercode' => $usercode,
          'session_id' => $rotatedSessionID,
          'exp' => time() + (7 * 86400),
          'v' => 2
        ],
        secretKey: $rememberMeEncryptionKey
      );

      if (!is_string(value: $cookieValue) || $cookieValue === '') {
        logAppError(
          db2: $db2,
          errorCode: ERR_FUNC_SV_002,
          usercode: $usercode,
          userRole: $role,
          url: getCurrentURL(),
          detail: 'Remember-me cookie encryption fails during automatic login.'
        );
        deleteRememberMeData(db1: $db1, db2: $db2, role: $role, usercode: $usercode, sessionID: $sessionID);
        return;
      }

      createCookie(cookieName: 'rememberMe', cookieValue: $cookieValue, cookieExpiryInDays: 7);
      session_regenerate_id(delete_old_session: true);
      return;
    }

    deleteRememberMeData(db1: $db1, db2: $db2, role: $role, usercode: $usercode, sessionID: $sessionID);
  }
