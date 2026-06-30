<?php
  /**
   * Check whether a remember-me cookie is present.
   *
   * @return bool
   */
  function checkRememberMeCookiePresence(): bool {
    return !empty($_COOKIE['rememberMe']);
  }

  /**
   * Store a remember-me cookie for an authenticated session.
   *
   * @param string $userCode
   * @param string $sessionID
   * @return void
   */
  function rememberAuthenticatedSession(string $userCode, string $sessionID): void {
    global $rememberMeEncryptionKey;
    $cookieValue = encryptTokenPayload(
      payload: ['purpose' => 'remember_me',
                'usercode' => $userCode,
                'session_id' => $sessionID,
                'exp' => time() + (7 * 86400)],
                secretKey: $rememberMeEncryptionKey);
    if (is_string(value: $cookieValue) && $cookieValue !== '') {
      createCookie(cookieName: 'rememberMe', cookieValue: $cookieValue, cookieExpiryInDays: 7);
    }
  }

  /**
   * @param string $cookieValue
   * @param string $secretKey
   * @return array|null
   */
  function parseRememberMeCookieValue(string $cookieValue, string $secretKey): ?array {
    $payload = decryptTokenPayload(encryptedData: $cookieValue, secretKey: $secretKey);

    if (is_array(value: $payload)) {
      $userCode = $payload['usercode'] ?? null;
      $sessionID = $payload['session_id'] ?? null;
      $expiresAt = isset($payload['exp']) ? (int) $payload['exp'] : 0;

      if (
        ($payload['purpose'] ?? null) === 'remember_me'
        && is_string(value: $userCode) && $userCode !== ''
        && is_string(value: $sessionID) && $sessionID !== ''
        && $expiresAt > time()
      ) {
        return [
          'usercode' => $userCode,
          'session_id' => $sessionID,
          'expires_at' => $expiresAt,
          'legacy' => false,
        ];
      }

      return null;
    }

    $legacyPayload = decryptData(encryptedData: $cookieValue, secretKey: $secretKey);

    if (is_string(value: $legacyPayload) && str_contains(haystack: $legacyPayload, needle: '_')) {
      [$userCode, $sessionID] = explode(separator: '_', string: $legacyPayload, limit: 2);

      if ($userCode !== '' && $sessionID !== '') {
        return [
          'usercode' => $userCode,
          'session_id' => $sessionID,
          'expires_at' => 0,
          'legacy' => true,
        ];
      }
    }

    return null;
  }

  /**
   * @param string $userRole
   * @param array $userRecord
   * @param string $generatedSessionID
   * @return bool
   */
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

  /**
   * @param PDO $db
   * @param string $userType
   * @param array $userData
   * @param string $rememberMePreference
   * @param string $generatedSessionID
   * @return bool
   */
  function saveDeviceDetails(PDO $db, string $userType, array $userData, string $rememberMePreference, string $generatedSessionID): bool {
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

  /**
   * Complete login session setup for a validated user.
   *
   * @param PDO $db1
   * @param string $role
   * @param array $userRecord
   * @param string $rememberMe
   * @return bool
   */
  function completeLogin(PDO $db1, string $role, array $userRecord, string $rememberMe): bool {
    $roleMap = getRoleDatabaseMap(role: $role);
    if (is_null(value: $roleMap)) {
      return false;
    }

    $generatedSessionID = generateSessionID();
    $success = setupUserSession(userRole: $role, userRecord: $userRecord, generatedSessionID: $generatedSessionID) && saveDeviceDetails(db: $db1, userType: $roleMap['prefix'], userData: [$userRecord[$roleMap['id_column']], $userRecord[$roleMap['usercode_column']], $userRecord[$roleMap['email_column']],], rememberMePreference: $rememberMe, generatedSessionID: $generatedSessionID);

    if (!$success) {
      return false;
    }

    if (checkForEquality(value1: $rememberMe, value2: 'on', equalityType: 'strict')) {
      rememberAuthenticatedSession(userCode: $userRecord[$roleMap['usercode_column']], sessionID: $generatedSessionID);
    }

    session_regenerate_id(delete_old_session: true);
    return true;
  }

  /**
   * Reactivate a deactivated student account.
   *
   * @param PDO $db1
   * @param PDO $db2
   * @param array $userRecord
   * @return bool
   */
  function reactivateStudentAccount(PDO $db1, PDO $db2, array $userRecord): bool {
    $maxAttemptsForReactivatingStudentAccount = 3;

    for ($currentAttemptForReactivatingStudentAccount = 1; $currentAttemptForReactivatingStudentAccount <= $maxAttemptsForReactivatingStudentAccount; $currentAttemptForReactivatingStudentAccount++) {
      try {
        $db1->beginTransaction();

        $STMT_updateStudentActivationStatus = 'UPDATE student_configurations
                                             SET student_account_activation_status = :status
                                             WHERE student_usercode = :usercode
                                             LIMIT 1';
        $updateStudentActivationStatus = $db1->prepare(query: $STMT_updateStudentActivationStatus);
        $updateStudentActivationStatus->bindValue(param: ':status', value: 1, type: PDO::PARAM_INT);
        $updateStudentActivationStatus->bindValue(param: ':usercode', value: $userRecord['student_usercode']);
        $updateStudentActivationStatus->execute();

        $STMT_updateStudentDeactivationTimestamp = 'UPDATE student_timestamps
                                                  SET student_account_deactivation_timestamp = :ts
                                                  WHERE student_usercode = :usercode
                                                  LIMIT 1';
        $updateStudentDeactivationTimestamp = $db1->prepare(query: $STMT_updateStudentDeactivationTimestamp);
        $updateStudentDeactivationTimestamp->bindValue(param: ':ts', value: '2000-01-01 00:00:00');
        $updateStudentDeactivationTimestamp->bindValue(param: ':usercode', value: $userRecord['student_usercode']);
        $updateStudentDeactivationTimestamp->execute();

        $db1->commit();
        return true;
      }
      catch (PDOException $ex) {
        if ($db1->inTransaction()) $db1->rollBack();

        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db: $db2,
            errorCode: ERR_AUTH_DB_W_001,
            usercode: $userRecord['student_usercode'],
            userRole: 'student',
            url: getCurrentURL(),
            detail: 'Error activating account: ' . $ex->getMessage()
          );
          setToast(message: ERR_AUTH_DB_W_001['public_msg'], type: 'danger', errorCode: ERR_AUTH_DB_W_001['code']);
          return false;
        }
      }

      if ($currentAttemptForReactivatingStudentAccount === $maxAttemptsForReactivatingStudentAccount) {
        logAppError(
          db: $db2,
          errorCode: ERR_AUTH_DB_W_002,
          usercode: $userRecord['student_usercode'],
          userRole: 'student',
          url: getCurrentURL(),
          detail: 'Error activating account: Max retry attempts exhausted.'
        );
        setToast(message: ERR_AUTH_DB_W_002['public_msg'], type: 'danger', errorCode: ERR_AUTH_DB_W_002['code']);
        return false;
      }
      sleep(seconds: 2 ** $currentAttemptForReactivatingStudentAccount);
    }

    return false; // Defense for Return Type
  }

  /**
   * Queue a login attempt notification.
   *
   * @param PDO $db2
   * @param string $role
   * @param array $userRecord
   * @return void
   */
  function queueLoginAttemptNotification(PDO $db2, string $role, array $userRecord): void {
    $roleMap = getRoleDatabaseMap(role: $role);
    if (is_null(value: $roleMap)) {
      return;
    }

    $usercode = $userRecord[$roleMap['usercode_column']] ?? null;
    $email = $userRecord[$roleMap['email_column']] ?? null;
    if (!is_string(value: $usercode) || $usercode === '' || !is_string(value: $email) || $email === '') {
      return;
    }

    $maxRetriesForSendingLoginNotification = 3;
    for($currentAttemptForSendingLoginNotification = 1; $currentAttemptForSendingLoginNotification <= $maxRetriesForSendingLoginNotification; $currentAttemptForSendingLoginNotification++) {
      try {
        queueNewLoginAttemptEmail(db: $db2, userCode: $usercode, email: $email, deviceDetails: getUserLoginEnvironment());
        break;
      }
      catch (Throwable) {
        // Do nothing.
      }
      if ($currentAttemptForSendingLoginNotification === $maxRetriesForSendingLoginNotification) {
        logAppError(
          db: $db2,
          errorCode: ERR_AUTH_ML_S_001,
          usercode: $usercode,
          userRole: $role,
          url: getCurrentURL(),
          detail: 'Error queueing login email. Max retry attempts exhausted.'
        );
        setToast(message: ERR_AUTH_ML_S_001['public_msg'], type: 'danger', errorCode: ERR_AUTH_ML_S_001['code']);
        break;
      }
    }
  }

  /**
   * Queue a reactivation attempt notification.
   *
   * @param PDO $db2
   * @param string $role
   * @param array $userRecord
   * @return void
   */
  function queueReactivationAttemptNotification(PDO $db2, string $role, array $userRecord): void {
    $roleMap = getRoleDatabaseMap(role: $role);
    if (is_null(value: $roleMap)) {
      return;
    }

    $userCode = $userRecord[$roleMap['usercode_column']] ?? null;
    $email = $userRecord[$roleMap['email_column']] ?? null;
    if (!is_string(value: $userCode) || $userCode === '' || !is_string(value: $email) || $email === '') {
      return;
    }

    $maxRetriesForSendingReactivationNotification = 3;
    for ($currentAttemptForSendingReactivationNotification = 1; $currentAttemptForSendingReactivationNotification <= $maxRetriesForSendingReactivationNotification; $currentAttemptForSendingReactivationNotification++) {
      try {
        queueNewReactivationAttemptEmail(db: $db2, userCode: $userCode, email: $email, deviceDetails: getUserLoginEnvironment());
        break;
      }
      catch (Throwable) {
        // Do Nothing
      }
      if($currentAttemptForSendingReactivationNotification === $maxRetriesForSendingReactivationNotification) {
        logAppError(
          db: $db2,
          errorCode: ERR_AUTH_ML_S_002,
          usercode: $userCode,
          userRole: $role,
          url: getCurrentURL(),
          detail: 'Error queueing reactivation email: Max retry attempts exhausted.'
        );
        setToast(message: ERR_AUTH_ML_S_002['public_msg'], type: 'danger', errorCode: ERR_AUTH_ML_S_002['code']);
        break;
      }
    }

  }

  // Controls Login using Cookies
  /**
   * @param PDO $db1
   * @param PDO $db2
   * @param string $role
   * @param string $userCode
   * @param string $sessionID
   * @param array $userRecord
   * @return void
   */
  function handleRememberMeAutoLogin(PDO $db1, PDO $db2, string $role, string $userCode, string $sessionID, array $userRecord): void {
    global $rememberMeEncryptionKey;

    $roleMap = getRoleDatabaseMap(role: $role);
    if (is_null(value: $roleMap)) {
      return;
    }

    $deviceRecord = fetchDeviceSessionRecord(db: $db1, role: $role, userCode: $userCode, sessionID: $sessionID);

    if ($deviceRecord && isDeviceSessionRecordValid(role: $role, deviceRecord: $deviceRecord, requireRememberMe: true)) {
      $rotatedSessionID = generateSessionID();

      if (!rotateRememberMeSession(db1: $db1, role: $role, userCode: $userCode, oldSessionID: $sessionID, newSessionID: $rotatedSessionID)) {
        deleteRememberMeData(db1: $db1, db2: $db2, role: $role, userCode: $userCode, sessionID: $sessionID);
        return;
      }

      if (!setupUserSession(userRole: $role, userRecord: $userRecord, generatedSessionID: $rotatedSessionID)) {
        deleteRememberMeData(db1: $db1, db2: $db2, role: $role, userCode: $userCode, sessionID: $sessionID);
        return;
      }

      $cookieValue = encryptTokenPayload(payload: ['purpose' => 'remember_me','usercode' => $userCode,'session_id' => $rotatedSessionID,'exp' => time() + (7 * 86400)], secretKey: $rememberMeEncryptionKey);

      if (!is_string(value: $cookieValue) || $cookieValue === '') {
        deleteRememberMeData(db1: $db1, db2: $db2, role: $role, userCode: $userCode, sessionID: $sessionID);
        return;
      }

      createCookie(cookieName: 'rememberMe', cookieValue: $cookieValue, cookieExpiryInDays: 7);
      session_regenerate_id(delete_old_session: true);
      return;
    }

    deleteRememberMeData(db1: $db1, db2: $db2, role: $role, userCode: $userCode, sessionID: $sessionID);
  }