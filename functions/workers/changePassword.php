<?php
  /**
   * @param bool $preserveFormStatus
   * @return void
   */
  function clearPasswordResetChallenge(bool $preserveFormStatus = false): void {
    unset(
      $_SESSION['passwordResetChallenge'], $_SESSION['passwordResetUserRole'], $_SESSION['passwordResetUserCode'], $_SESSION['passwordResetEmail'], $_SESSION['OTP']);

    if (!$preserveFormStatus) {
      $_SESSION['changePasswordFormStatus'] = 'OTP_REQUEST_PENDING';
    }
  }

  /**
   * @return array|null
   */
  function getPasswordResetChallenge(): ?array {
    $challenge = $_SESSION['passwordResetChallenge'] ?? null;

    if (!is_array(value: $challenge)) {
      return null;
    }

    $requiredKeys = ['role', 'email', 'known_identity', 'otp_hash', 'otp_expires_at', 'attempts', 'max_attempts', 'verified',];

    foreach ($requiredKeys as $key) {
      if (!array_key_exists(key: $key, array: $challenge)) {
        clearPasswordResetChallenge();
        return null;
      }
    }

    return $challenge;
  }

  /**
   * @param array $challenge
   * @return void
   */
  function storePasswordResetChallenge(array $challenge): void {
    $_SESSION['passwordResetChallenge'] = $challenge;
  }

  /**
   * @param array $challenge
   * @return bool
   */
  function isPasswordResetChallengeExpired(array $challenge): bool {
    return (int)($challenge['otp_expires_at'] ?? 0) <= time();
  }

  /**
   * @param string $role
   * @param string|null $userCode
   * @param string $email
   * @param int $otp
   * @param bool $knownIdentity
   * @param int $ttlSeconds
   * @return array
   */
  function buildPasswordResetChallenge(string $role, ?string $userCode, string $email, int $otp, bool $knownIdentity, int $ttlSeconds = 600): array {
    return ['role' => $role, 'usercode' => $userCode, 'email' => $email, 'known_identity' => $knownIdentity, 'otp_hash' => password_hash(password: (string)$otp, algo: PASSWORD_DEFAULT), 'otp_expires_at' => time() + max(120, $ttlSeconds), 'attempts' => 0, 'max_attempts' => 5, 'verified' => false,];
  }

  /**
   * @param PDO $db1
   * @param array|null $currentUserRecord
   * @return array|null
   */
  function getPasswordResetIdentity(PDO $db1, ?array $currentUserRecord = null): ?array {
    if (checkLoginStatus(db: $db1)) {
      $role = getUserRoleUsingUsercode(usercode: $_SESSION['usercode'] ?? null);

      if (is_null(value: $role)) {
        return null;
      }

      return ['role' => $role, 'usercode' => $_SESSION['usercode'], 'email' => $_SESSION['email'], 'record' => $currentUserRecord ?? getAuthenticatedUserRecord(db: $db1),];
    }

    $challenge = getPasswordResetChallenge();

    if (is_null(value: $challenge) || ($challenge['known_identity'] ?? false) !== true || empty($challenge['usercode'])) {
      return null;
    }

    $role = $challenge['role'];
    $roleMap = getRoleDatabaseMap(role: (string)$role);

    if (is_null(value: $roleMap)) {
      clearPasswordResetChallenge();
      return null;
    }

    $record = fetchUserRecordByRoleAndLookup(
      db: $db1, role: $role, lookupColumn: $roleMap['usercode_column'], lookupValue: $challenge['usercode']);

    if (is_null(value: $record)) {
      clearPasswordResetChallenge();
      return null;
    }

    return ['role' => $role, 'usercode' => $challenge['usercode'], 'email' => $challenge['email'], 'record' => $record,];
  }

  /**
   * @return int|null
   */
  function generatePasswordResetOTP(): ?int {
    try {
      return random_int(min: 100000, max: 999999);
    }
    catch (Exception $ex) {
      logAppError(
        db: $db2,
        errorCode: ERR_CPWD_SV_001,
        usercode: $resetIdentity['usercode'],
        userRole: $resetIdentity['role'],
        url: getCurrentURL(),
        detail: 'Error occurred while generating Password Change OTP: ' . $ex->getMessage()
      );
      setToast(message: ERR_CPWD_SV_001['public_msg'], type: 'danger', errorCode: ERR_CPWD_SV_001['code']);
      return null;
    }
  }

  /**
   * @param PDO $db
   * @param string $email
   * @param string $usercode
   * @param int $otp
   * @return bool
   */
  function sendPasswordResetOtp(PDO $db, string $email, string $usercode, int $otp): bool {
    $mail = createConfiguredMailer(db: $db, usercode: $usercode);
    try {
      $mail->addAddress(address: $email);
    }
    catch (Exception $ex) {
      logAppError(
        db: $db,
        errorCode: ERR_CPWD_ML_P_001,
        url: getCurrentURL(),
        detail: 'Error occurred while Changing Password: ' . $ex->getMessage()
      );
      setToast(message: ERR_CPWD_ML_P_001['public_msg'], type: 'danger', errorCode: ERR_CPWD_ML_P_001['code']);
      return false;
    }

    $mail->isHTML();
    $mail->Subject = 'Password Change OTP | Career Institute';
    $mail->Body = buildPasswordResetOtpEmailBody(email: $email, otp: $otp);
    $mail->AltBody = 'Password reset OTP for Career Institute: ' . $otp;

    try {
      $mail->send();
      return true;
    }
    catch (Exception $ex) {
      logAppError(
        db: $db,
        errorCode: ERR_CPWD_ML_S_001,
        url: getCurrentURL(),
        detail: 'Error occurred while Changing Password: ' . $ex->getMessage()
      );
      setToast(message: ERR_CPWD_ML_S_001['public_msg'], type: 'danger', errorCode: ERR_CPWD_ML_S_001['code']);
      return false;
    }
  }

  /**
   * @param PDO $db2
   * @param string $role
   * @param array $userRecord
   * @return void
   */
  function queuePasswordResetSuccessNotification(PDO $db2, string $role, array $userRecord): void {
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
      if (!queuePasswordResetSuccessEmail(db: $db2, userCode: $userCode, email: $email, deviceDetails: getUserLoginEnvironment())) {
        logAppError(
          db: $db2,
          errorCode: ERR_CPWD_ML_S_002,
          usercode: $userCode,
          userRole: getUserRoleUsingUsercode(usercode: $userCode),
          url: getCurrentURL(),
          detail: 'Unable to queue new password reset attempt email.'
        );
      }
    }
    catch (Throwable $ex) {
      logAppError(
        db: $db2,
        errorCode: ERR_CPWD_ML_S_003,
        usercode: $userCode,
        userRole: getUserRoleUsingUsercode(usercode: $userCode),
        url: getCurrentURL(),
        detail: 'Error occurred while queueing new password reset attempt email: ' . substr(string: $ex->getMessage(), offset: 0, length: 170)
      );
    }
  }

  /**
   * @param PDO $db2
   * @param array $resetIdentity
   * @param int $generatedOTP
   * @param PDO $db1
   * @param mixed $userRole
   * @param string|null $currentTimestamp
   * @param string $passwordResetRequestRateLimitKey
   * @param string $passwordResetRequestRateLimitIdentity
   * @return void
   */
  function proceedToVerifyOTPStage(PDO $db2, array $resetIdentity, int $generatedOTP, PDO $db1, mixed $userRole, ?string $currentTimestamp, string $passwordResetRequestRateLimitKey, string $passwordResetRequestRateLimitIdentity): void {
    $maxAttemptsForSendingPasswordChangeEmail = 3;

    for ($currentAttemptForSendingPasswordChangeEmail = 1; $currentAttemptForSendingPasswordChangeEmail <= $maxAttemptsForSendingPasswordChangeEmail; $currentAttemptForSendingPasswordChangeEmail++) {
      try {
        if (sendPasswordResetOtp(db: $db2, email: $resetIdentity['email'], usercode: $resetIdentity['usercode'], otp: $generatedOTP) &&
            updateOTPRequestTimestamp(db1: $db1, db2: $db2, usertype: $userRole, usercode: $resetIdentity['usercode'], timestamp: $currentTimestamp)) {
          storePasswordResetChallenge(
            challenge: buildPasswordResetChallenge(
              role: $resetIdentity['role'], userCode: $resetIdentity['usercode'], email: $resetIdentity['email'], otp: $generatedOTP, knownIdentity: true));

          $_SESSION['changePasswordFormStatus'] = 'OTP_VERIFICATION_PENDING';

          clearDatabaseRateLimit(
            db: $db2, actionKey: $passwordResetRequestRateLimitKey, identityHash: $passwordResetRequestRateLimitIdentity);

          $message = checkLoginStatus(db: $db1) ? 'OTP has been sent to your registered email address.' : 'If the account details match our records, an OTP has been sent to the registered email address.';

          setToast(message: $message, type: 'success');

          redirectTo(url: './?stage=verifyOTP');
        }
      }
      catch (Exception $ex) {
        logAppError(
          db: $db2,
          errorCode: ERR_CPWD_ML_S_004,
          usercode: $resetIdentity['usercode'],
          userRole: $resetIdentity['role'],
          url: getCurrentURL(),
          detail: 'Error sending OTP Email: ' . $ex->getMessage()
        );
        setToast(message: ERR_CPWD_ML_S_004['public_msg'], type: 'danger', errorCode: ERR_CPWD_ML_S_004['code']);
        return;
      }
      if ($currentAttemptForSendingPasswordChangeEmail === $maxAttemptsForSendingPasswordChangeEmail) {
        logAppError(
          db: $db2,
          errorCode: ERR_CPWD_ML_S_005,
          usercode: $resetIdentity['usercode'],
          userRole: $resetIdentity['role'],
          url: getCurrentURL(),
          detail: 'Error sending OTP Email: Max retry attempts exhausted.'
        );
        setToast(message: ERR_CPWD_ML_S_005['public_msg'], type: 'danger', errorCode: ERR_CPWD_ML_S_005['code']);
        return;
      }
      sleep(seconds: 2 ** $currentAttemptForSendingPasswordChangeEmail);
    }
  }

  /**
   * @param PDO $db1
   * @param PDO $db2
   * @param array $roleMap
   * @param array $resetIdentity
   * @param string $hashedPassword
   * @param array $passwordResetChallenge
   * @param string $passwordResetVerifyRateLimitKey
   * @return void
   */
  function updateUserPassword(PDO $db1, PDO $db2, array $roleMap, array $resetIdentity, string $hashedPassword, array $passwordResetChallenge, string $passwordResetVerifyRateLimitKey): void {
    $maxAttemptsForUpdatingUserPassword = 3;

    for ($currentAttemptForUpdatingUserPassword = 1; $currentAttemptForUpdatingUserPassword <= $maxAttemptsForUpdatingUserPassword; $currentAttemptForUpdatingUserPassword++) {
      try {
        $db1->beginTransaction();

        $STMT_updateUserPassword = "UPDATE {$roleMap['details_table']}
                                  SET {$roleMap['password_column']} = :updatedPassword
                                  WHERE {$roleMap['usercode_column']} = :usercode
                                  LIMIT 1";
        $updateUserPassword = $db1->prepare(query: $STMT_updateUserPassword);
        $updateUserPassword->bindValue(param: ':updatedPassword', value: $hashedPassword);
        $updateUserPassword->bindValue(param: ':usercode', value: $resetIdentity['usercode']);
        $updateUserPassword->execute();

        $STMT_updatePasswordFlag = "UPDATE {$roleMap['config_table']}
                                  SET {$roleMap['password_updated_column']} = 1
                                  WHERE {$roleMap['usercode_column']} = :usercode
                                  LIMIT 1";
        $updatePasswordFlag = $db1->prepare(query: $STMT_updatePasswordFlag);
        $updatePasswordFlag->bindValue(param: ':usercode', value: $resetIdentity['usercode']);
        $updatePasswordFlag->execute();

        $db1->commit();

        clearPasswordResetChallenge();

        $passwordResetVerifyScope = getRateLimitRecordKey(
          actionKey: $passwordResetVerifyRateLimitKey, identityHash: strtolower(
            string: ($passwordResetChallenge['role'] ?? '') . '|' . ($passwordResetChallenge['usercode'] ?? '') . '|' . ($passwordResetChallenge['email'] ?? '')));

        clearDatabaseRateLimit(
          db: $db2, actionKey: $passwordResetVerifyRateLimitKey, identityHash: buildRequestRateLimitIdentity(extra: $passwordResetVerifyScope));

        queuePasswordResetSuccessNotification(
          db2: $db2, role: $resetIdentity['role'], userRecord: $resetIdentity['record']);

        if (!checkLoginStatus(db: $db1)) {
          setToast(message: 'Your password has been updated successfully. You can now sign in.', type: 'success');
          redirectTo(url: '../login/');
        }

        setToast(message: 'Your password has been updated successfully.', type: 'success');
        redirectTo(url: './?stage=requestOTP');
      }
      catch (PDOException $ex) {
        if ($db1->inTransaction()) $db1->rollBack();

        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db: $db2,
            errorCode: ERR_CPWD_DB_W_001,
            usercode: $resetIdentity['usercode'],
            userRole: $resetIdentity['role'],
            url: getCurrentURL(),
            detail: 'Error occurred while updating user password: ' . $ex->getMessage()
          );
          setToast(message: ERR_CPWD_DB_W_001['public_msg'], type: 'danger', errorCode: ERR_CPWD_DB_W_001['code']);
          return;
        }
      }

      if ($currentAttemptForUpdatingUserPassword === $maxAttemptsForUpdatingUserPassword) {
        logAppError(
          db: $db2,
          errorCode: ERR_CPWD_DB_W_002,
          usercode: $resetIdentity['usercode'],
          userRole: $resetIdentity['role'],
          url: getCurrentURL(),
          detail: 'Error occurred while updating user password: ' . $ex->getMessage()
        );
        setToast(message: ERR_CPWD_DB_W_002['public_msg'], type: 'danger', errorCode: ERR_CPWD_DB_W_002['code']);
        return;
      }

      sleep(seconds: 2 ** $currentAttemptForUpdatingUserPassword);
    }
  }

  /** Update the last OTP request timestamp for a user. */
  /**
   * @param PDO $db1
   * @param PDO $db2
   * @param string $usertype
   * @param string $usercode
   * @param string $timestamp
   * @return bool
   */
  function updateOTPRequestTimestamp(PDO $db1, PDO $db2, string $usertype, string $usercode, string $timestamp): bool {
    if (!isValidSqlIdentifier(identifier: $usertype)) {
      return false;
    }

    $maxRetriesForUpdatingOTPRequestTimestamp = 3;

    for ($currentAttemptForUpdatingOTPRequestTimestamp = 1;
      $currentAttemptForUpdatingOTPRequestTimestamp <= $maxRetriesForUpdatingOTPRequestTimestamp;
      $currentAttemptForUpdatingOTPRequestTimestamp++) {
      try {
        $STMT_updateOTPRequestTimestamp = "UPDATE {$usertype}_timestamps
                                          SET {$usertype}_last_OTP_request_timestamp = :last_OTP_request_timestamp
                                          WHERE {$usertype}_usercode = :usercode";

        $updateOTPRequestTimestamp = $db1->prepare(query: $STMT_updateOTPRequestTimestamp);

        $updateOTPRequestTimestamp->bindValue(param: ':last_OTP_request_timestamp', value: $timestamp);
        $updateOTPRequestTimestamp->bindValue(param: ':usercode', value: $usercode);

        return $updateOTPRequestTimestamp->execute();
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db: $db2,
            errorCode: ERR_ROUT_DB_W_001,
            usercode: $usercode,
            userRole: getUserRoleUsingUsercode(usercode: $usercode),
            url: getCurrentURL(),
            detail: 'Error updating OTP request timestamp: ' . $ex->getMessage()
          );
          return false;
        }

        if ($currentAttemptForUpdatingOTPRequestTimestamp === $maxRetriesForUpdatingOTPRequestTimestamp) {
          break;
        }

        sleep(seconds: 2 ** $currentAttemptForUpdatingOTPRequestTimestamp);
      }
    }

    return false;
  }
