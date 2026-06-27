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
    $cookieValue = encryptTokenPayload(payload: ['purpose' => 'remember_me', 'usercode' => $userCode, 'session_id' => $sessionID, 'exp' => time() + (7 * 86400)], secretKey: $rememberMeEncryptionKey);
    if (is_string(value: $cookieValue) && $cookieValue !== '') {
      createCookie(cookieName: 'rememberMe', cookieValue: $cookieValue, cookieExpiryInDays: 7);
    }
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
        if ($db1->inTransaction()) {
          $db1->rollBack();
        }

        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db: $db2,
            errorCode: ERR_AUTH_DB_W_001,
            usercode: $userRecord['student_usercode'],
            userRole: 'student',
            url: getCurrentURL(),
            detail: 'Error activating account: ' . $ex->getMessage()
          );
          return false;
        }
      }

      if ($currentAttemptForReactivatingStudentAccount === $maxAttemptsForReactivatingStudentAccount) {
        return false;
      }

      sleep(seconds: 2 ** $currentAttemptForReactivatingStudentAccount);
    }

    return false;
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

    $userCode = $userRecord[$roleMap['usercode_column']] ?? null;
    $email = $userRecord[$roleMap['email_column']] ?? null;
    if (!is_string(value: $userCode) || $userCode === '' || !is_string(value: $email) || $email === '') {
      return;
    }

    try {
      if (!queueNewLoginAttemptEmail(db: $db2, userCode: $userCode, email: $email, deviceDetails: getUserLoginEnvironment())) {
        logAppError(
          db: $db2,
          errorCode: ERR_AUTH_ML_S_001,
          usercode: $userCode,
          userRole: $role,
          url: getCurrentURL(),
          detail: 'Unable to queue login attempt email.'
        );
      }
    }
    catch (Throwable $ex) {
      logAppError(
        db: $db2,
        errorCode: ERR_AUTH_ML_S_002,
        usercode: $userCode,
        userRole: $role,
        url: getCurrentURL(),
        detail: 'Error queueing login email: ' . substr(string: $ex->getMessage(), offset: 0, length: 170)
      );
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

    try {
      if (!queueNewReactivationAttemptEmail(db: $db2, userCode: $userCode, email: $email, deviceDetails: getUserLoginEnvironment())) {
        logAppError(
          db: $db2,
          errorCode: ERR_AUTH_ML_S_003,
          usercode: $userCode,
          userRole: $role,
          url: getCurrentURL(),
          detail: 'Unable to queue reactivation email.'
        );
      }
    }
    catch (Throwable $ex) {
      logAppError(
        db: $db2,
        errorCode: ERR_AUTH_ML_S_004,
        usercode: $userCode,
        userRole: $role,
        url: getCurrentURL(),
        detail: 'Error queueing reactivation email: ' . substr(string: $ex->getMessage(), offset: 0, length: 170)
      );
    }
  }
