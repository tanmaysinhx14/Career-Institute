<?php
  const IDLE_SESSION_LIFETIME_SECONDS = 3600;
  const REMEMBER_ME_SESSION_LIFETIME_SECONDS = 604800;

  function getUserRoleUsingUsercode(string $usercode): ?string {
    $prefix = substr((string) $usercode, 3, 2);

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

    session_name('CI_ACCOUNTS_SID');
    session_set_cookie_params([
      'lifetime' => 0,
      'path' => $cookieParams['path'] ?? '/',
      'domain' => $cookieParams['domain'] ?? '',
      'secure' => isHttpsRequest(),
      'httponly' => true,
      'samesite' => 'Lax',
    ]);

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_secure', isHttpsRequest() ? '1' : '0');
    ini_set('session.cookie_samesite', 'Lax');
  }

  function generateSessionID(int $length = 32): string {
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $charactersLength = strlen($characters);
    $token = '';

    for ($i = 0; $i < $length; $i++) {
      $token .= $characters[random_int(0, $charactersLength - 1)];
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

    session_regenerate_id(true);
  }

  function getcurrent_active_sessionStorage(string $role): ?array {
    $roleMap = getRoleDatabaseMap($role);

    if (is_null($roleMap)) {
      return null;
    }

    return [
      'table' => $roleMap['config_table'] ?? $roleMap['details_table'],
      'column' => $roleMap['current_session_column'],
    ];
  }

  function buildAuthenticatedUserCriteria(string $role): ?array {
    $roleMap = getRoleDatabaseMap($role);

    if (is_null($roleMap) || empty($_SESSION['id']) || empty($_SESSION['usercode']) || empty($_SESSION['email'])) {
      return null;
    }

    return [
      $roleMap['id_column'] => $_SESSION['id'],
      $roleMap['usercode_column'] => $_SESSION['usercode'],
      $roleMap['email_column'] => $_SESSION['email'],
    ];
  }

  function fetchDeviceSessionRecord(PDO $db, string $role, string $userCode, string $sessionID): ?array {
    $roleMap = getRoleDatabaseMap($role);

    if (is_null($roleMap)) {
      return null;
    }

    try {
      $fetchDeviceSessionRecord = $db->prepare(
        'SELECT * FROM ' . $roleMap['device_table'] . '
         WHERE ' . $roleMap['usercode_column'] . ' = :usercode
           AND ' . $roleMap['device_session_column'] . ' = :sessionID
         LIMIT 1'
      );
      $fetchDeviceSessionRecord->bindValue(':usercode', $userCode, PDO::PARAM_STR);
      $fetchDeviceSessionRecord->bindValue(':sessionID', $sessionID, PDO::PARAM_STR);
      $fetchDeviceSessionRecord->execute();

      $result = $fetchDeviceSessionRecord->fetch(PDO::FETCH_ASSOC);
      return $result ?: null;
    }
    catch (PDOException) {
      return null;
    }
  }

  function isDeviceSessionRecordValid(string $role, ?array $deviceRecord, bool $requireRememberMe = false): bool {
    $roleMap = getRoleDatabaseMap($role);

    if (is_null($roleMap) || is_null($deviceRecord)) {
      return false;
    }

    if ($requireRememberMe && (int) ($deviceRecord[$roleMap['remember_me_column']] ?? 0) !== 1) {
      return false;
    }

    return !isStoredTimestampExpired($deviceRecord[$role . '_session_expire_timestamp'] ?? null);
  }

  function touchSessionActivity(PDO $db, string $role, string $userCode, string $sessionID, bool $isRememberMe): void {
    $roleMap = getRoleDatabaseMap($role);
    if ($roleMap === null) return;

    if ($isRememberMe) {
      // Fixed 7-day cap — only refresh last_activity, never extend expiry.
      $stmt = $db->prepare(
        'UPDATE ' . $roleMap['device_table'] . '
        SET ' . $role . '_last_activity_timestamp = :now
        WHERE ' . $roleMap['usercode_column'] . ' = :usercode
          AND ' . $roleMap['device_session_column'] . ' = :sessionID
        LIMIT 1'
      );
      $stmt->bindValue(':now', getCurrentTimestamp(), PDO::PARAM_STR);
    } else {
      // Rolling idle timeout — push expiry forward on every active request.
      $stmt = $db->prepare(
        'UPDATE ' . $roleMap['device_table'] . '
        SET ' . $role . '_session_expire_timestamp = :expiry,
            ' . $role . '_last_activity_timestamp = :now
        WHERE ' . $roleMap['usercode_column'] . ' = :usercode
          AND ' . $roleMap['device_session_column'] . ' = :sessionID
        LIMIT 1'
      );
      $stmt->bindValue(':expiry', getTimestampAfterSeconds(IDLE_SESSION_LIFETIME_SECONDS), PDO::PARAM_STR);
      $stmt->bindValue(':now', getCurrentTimestamp(), PDO::PARAM_STR);
    }

    $stmt->bindValue(':usercode', $userCode, PDO::PARAM_STR);
    $stmt->bindValue(':sessionID', $sessionID, PDO::PARAM_STR);

    try { $stmt->execute(); } catch (PDOException) {}
  }

  function checkLoginStatus(PDO $db): bool {
    if (empty($_SESSION['login_status']) || empty($_SESSION['usercode']) || empty($_SESSION['sessionID'])) {
      return false;
    }

    $role = getUserRoleUsingUsercode($_SESSION['usercode']);
    if (is_null($role)) {
      return false;
    }

    $baseConditions = buildAuthenticatedUserCriteria($role);
    if ($baseConditions === []) {
      return false;
    }

    $roleMap = getRoleDatabaseMap($role);
    if (!checkUserRecord($db, $roleMap['details_table'], $baseConditions)) {
      return false;
    }

    $deviceRecord = fetchDeviceSessionRecord($db, $role, $_SESSION['usercode'], $_SESSION['sessionID']);

    if (!isDeviceSessionRecordValid($role, $deviceRecord)) {
      return false;
    }

    $isRememberMe = (int) ($deviceRecord[$roleMap['remember_me_column']] ?? 0) === 1;
    touchSessionActivity($db, $role, $_SESSION['usercode'], $_SESSION['sessionID'], $isRememberMe);

    return true;
  }

  function getAuthenticatedUserRecord(PDO $db): ?array {
    if (!checkLoginStatus($db) || empty($_SESSION['usercode'])) {
      return null;
    }

    $role = getUserRoleUsingUsercode($_SESSION['usercode']);
    if (is_null($role)) {
      return null;
    }

    $criteria = buildAuthenticatedUserCriteria($role);
    if ($criteria === []) {
      return null;
    }

    return fetchUserRecordsFromMultipleTables($db, getTableArray($role), $criteria);
  }

  function incrementStudentMalpracticeCounter(PDO $db, string $usercode): ?int {
    $maxRetriesForUpdatingMalpracticeCounter = 3;
    for ($currentAttemptForUpdatingMalpracticeCounter = 0; 
         $currentAttemptForUpdatingMalpracticeCounter < $maxRetriesForUpdatingMalpracticeCounter; 
         $currentAttemptForUpdatingMalpracticeCounter++) {
      try {
        $incrementMalpracticeCounter = $db->prepare(
          'UPDATE student_configurations
           SET student_malpractice_counter = LAST_INSERT_ID(student_malpractice_counter + 1)
           WHERE student_usercode = :usercode'
        );
        $incrementMalpracticeCounter->bindValue(':usercode', $usercode, PDO::PARAM_STR);
        $incrementMalpracticeCounter->execute();

        return (int) $db->lastInsertId();
      }
      catch (PDOException $ex) {
        if(!isRetryablePdoException($ex) || ($currentAttemptForUpdatingMalpracticeCounter === $maxRetriesForUpdatingMalpracticeCounter - 1)) {
          return null;
        }

        sleep(5);
      }
    }
    return null;
  }

  function setupUserSession(string $userRole, array $userRecord, string $generatedSessionID): bool {
    $roleMap = getRoleDatabaseMap((string) $userRole);

    if (is_null($roleMap)) {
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

  function saveDeviceDetails(PDO $db, string $userType, array $userData, string $rememberMePreference, string $generatedSessionID) {
    $role = match ((string) $userType) {
      'ST' => 'student',
      'FC' => 'faculty',
      'AD' => 'admin',
      default => null,
    };

    $roleMap = $role !== null ? getRoleDatabaseMap($role) : null;
    if (is_null($roleMap) || count($userData) < 3) {
      return false;
    }

    [$id, $usercode, $email] = $userData;
    $deviceDetails = getUserLoginEnvironment();
    $currentAttemptForUpdatingLoginDetails = 0;
    $maxRetriesForUpdatingLoginDetails = 3;

    while ($currentAttemptForUpdatingLoginDetails < $maxRetriesForUpdatingLoginDetails) {
      try {
        $db->beginTransaction();

        $currentTimestamp = getCurrentTimestamp();
        $opted_for_remember_me = checkForEquality($rememberMePreference, 'on', 'strict') ? 1 : 0;
        $sessionLifetime = $opted_for_remember_me === 1
          ? REMEMBER_ME_SESSION_LIFETIME_SECONDS
          : IDLE_SESSION_LIFETIME_SECONDS;
        $sessionExpireTimestamp = getTimestampAfterSeconds($sessionLifetime);

        $insertSql = 'INSERT INTO ' . $roleMap['device_table'] . ' (' .
          implode(', ', [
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
          implode(', ', [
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

        $saveDeviceDetails = $db->prepare($insertSql);
        $saveDeviceDetails->bindValue(':id', $id, PDO::PARAM_INT);
        $saveDeviceDetails->bindValue(':usercode', $usercode, PDO::PARAM_STR);
        $saveDeviceDetails->bindValue(':email', $email, PDO::PARAM_STR);
        $saveDeviceDetails->bindValue(':ipAddress', $deviceDetails['ip_address'], PDO::PARAM_STR);
        $saveDeviceDetails->bindValue(':browser', $deviceDetails['browser'], PDO::PARAM_STR);
        $saveDeviceDetails->bindValue(':browserVersion', $deviceDetails['browser_version'], PDO::PARAM_STR);
        $saveDeviceDetails->bindValue(':platform', $deviceDetails['platform'], PDO::PARAM_STR);
        $saveDeviceDetails->bindValue(':device_type', $deviceDetails['device_type'], PDO::PARAM_STR);
        $saveDeviceDetails->bindValue(':user_agent', $deviceDetails['user_agent'], PDO::PARAM_STR);
        $saveDeviceDetails->bindValue(':sessionID', $generatedSessionID, PDO::PARAM_STR);
        $saveDeviceDetails->bindValue(':session_creation_timestamp', $currentTimestamp, PDO::PARAM_STR);
        $saveDeviceDetails->bindValue(':sessionExpireTimestamp', $sessionExpireTimestamp, PDO::PARAM_STR);
        $saveDeviceDetails->bindValue(':lastActivityTimestamp', $currentTimestamp, PDO::PARAM_STR);
        $saveDeviceDetails->bindValue(':rememberMe', $opted_for_remember_me, PDO::PARAM_INT);
        $saveDeviceDetails->execute();

        if ($roleMap['timestamps_table'] !== null && $roleMap['last_login_column'] !== null) {
          $updateTimestamp = $db->prepare(
            'UPDATE ' . $roleMap['timestamps_table'] . '
             SET ' . $roleMap['last_login_column'] . ' = :last_login_timestamp
             WHERE ' . $roleMap['usercode_column'] . ' = :usercode
             LIMIT 1'
          );
          $updateTimestamp->bindValue(':last_login_timestamp', $currentTimestamp, PDO::PARAM_STR);
          $updateTimestamp->bindValue(':usercode', $usercode, PDO::PARAM_STR);
          $updateTimestamp->execute();
        }

        $sessionStorage = getcurrent_active_sessionStorage($role);

        $db->commit();
        return true;
      }
      catch (PDOException $ex) {
        if ($db->inTransaction()) {
          $db->rollBack();
        }

        if (!isRetryablePdoException($ex)) {
          return false;
        }

        $currentAttemptForUpdatingLoginDetails++;
        sleep(5);
      }
    }

    return false;
  }

  function fetchActiveSessions(PDO $db, string $role, string $usercode): array {
    $roleMap = getRoleDatabaseMap($role);
    if ($roleMap === null) return [];

    $stmt = $db->prepare(
      'SELECT ' . $roleMap['device_session_column'] . ' AS session_id,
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
    $stmt->bindValue(':usercode', $usercode, PDO::PARAM_STR);
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
  }
?>
