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

  function initializeSecureSession(): void {
    if (session_status() !== PHP_SESSION_NONE) {
      return;
    }

    $cookieParams = session_get_cookie_params();

    session_name(name: 'CI_ACCOUNTS_SID');
    session_set_cookie_params(lifetime_or_options: [
      'lifetime' => 0,
      'path' => $cookieParams['path'] ?? '/',
      'domain' => $cookieParams['domain'] ?? '',
      'secure' => isHttpsRequest(),
      'httponly' => true,
      'samesite' => 'Lax',
    ]);

    ini_set(option: 'session.use_strict_mode', value: '1');
    ini_set(option: 'session.use_only_cookies', value: '1');
    ini_set(option: 'session.cookie_httponly', value: '1');
    ini_set(option: 'session.cookie_secure', value: isHttpsRequest() ? '1' : '0');
    ini_set(option: 'session.cookie_samesite', value: 'Lax');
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

  function incrementStudentMalpracticeCounter(PDO $db, string $usercode): ?int {
    $maxRetriesForUpdatingMalpracticeCounter = 3;
    for ($currentAttemptForUpdatingMalpracticeCounter = 0; 
         $currentAttemptForUpdatingMalpracticeCounter < $maxRetriesForUpdatingMalpracticeCounter; 
         $currentAttemptForUpdatingMalpracticeCounter++) {
      try {
        $incrementMalpracticeCounter = $db->prepare(
          query: 'UPDATE student_configurations
                  SET student_malpractice_counter = LAST_INSERT_ID(student_malpractice_counter + 1)
                  WHERE student_usercode = :usercode'
        );
        $incrementMalpracticeCounter->bindValue(param: ':usercode', value: $usercode);
        $incrementMalpracticeCounter->execute();

        return (int) $db->lastInsertId();
      }
      catch (PDOException $ex) {
        if(!isRetryablePdoException(ex: $ex) || ($currentAttemptForUpdatingMalpracticeCounter === $maxRetriesForUpdatingMalpracticeCounter - 1)) {
          return null;
        }

        sleep(seconds: 2 ** $currentAttemptForUpdatingMalpracticeCounter);
      }
    }
    return null;
  }

  function setupUserSession(string $userRole, array $userRecord, string $generatedSessionID): bool {
    $roleMap = getRoleDatabaseMap(role: $userRole);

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
    $_SESSION['sessionID'] = $generatedSessionID;

    return true;
  }

  function saveDeviceDetails(PDO $db, string $userType, array $userData, string $rememberMePreference, string  $generatedSessionID): bool {
    $role = match ($userType) {
      'ST' => 'student',
      'FC' => 'faculty',
      'AD' => 'admin',
      default => null,
    };

    $roleMap = !is_null(value: $role) ? getRoleDatabaseMap(role: $role) : null;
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
        $db->beginTransaction();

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
            $role . '_IP_address',
            $role . '_browser',
            $role . '_browser_version',
            $role . '_platform',
            $role . '_device_type',
            $role . '_user_agent',
            $roleMap['device_session_column'],
            $role . '_session_creation_timestamp',
            $role . '_session_expire_timestamp',
            $role . '_last_activity_timestamp',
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

        $saveDeviceDetails = $db->prepare(query: $insertSql);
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
          $updateTimestamp = $db->prepare(
            query: 'UPDATE ' . $roleMap['timestamps_table'] . '
         SET ' . $roleMap['last_login_column'] . ' = :last_login_timestamp
         WHERE ' . $roleMap['usercode_column'] . ' = :usercode
         LIMIT 1'
          );
          $updateTimestamp->bindValue(param: ':last_login_timestamp', value: $currentTimestamp);
          $updateTimestamp->bindValue(param: ':usercode', value: $usercode);
          $updateTimestamp->execute();
        }

        $db->commit();
        return true;
      }
      catch (PDOException $ex) {
        if ($db->inTransaction()) {
          $db->rollBack();
        }

        if (!isRetryablePdoException(ex: $ex)) {
          return false;
        }

        if ($currentAttemptForUpdatingLoginDetails === $maxRetriesForUpdatingLoginDetails) {
          break;
        }

        sleep(seconds: 2 ** $currentAttemptForUpdatingLoginDetails);
      }
    }

    return false;
  }

  function fetchActiveSessions(PDO $db, string $role, string $usercode): array {
    $roleMap = getRoleDatabaseMap(role: $role);
    if (is_null(value: $roleMap)) return [];

    $stmt = $db->prepare(
      query: 'SELECT ' . $roleMap['device_session_column'] . ' AS session_id,
              ' . $role . '_browser AS browser,
              ' . $role . '_platform AS platform,
              ' . $role . '_device_type AS device_type,
              ' . $role . '_IP_address AS ip_address,
              ' . $role . '_session_creation_timestamp AS created_at,
              ' . $role . '_session_expire_timestamp AS expires_at,
              ' . $roleMap['remember_me_column'] . ' AS remember_me
      FROM ' . $roleMap['device_table'] . '
      WHERE ' . $roleMap['usercode_column'] . ' = :usercode
      ORDER BY ' . $role . '_session_creation_timestamp DESC'
    );
    $stmt->bindValue(param: ':usercode', value: $usercode);
    $stmt->execute();

    return $stmt->fetchAll(mode: PDO::FETCH_ASSOC) ?: [];
  }
