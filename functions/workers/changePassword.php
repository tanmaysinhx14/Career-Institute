<?php
  function clearPasswordResetChallenge(bool $preserveFormStatus = false): void {
    unset(
      $_SESSION['passwordResetChallenge'], $_SESSION['passwordResetUserRole'], $_SESSION['passwordResetUserCode'], $_SESSION['passwordResetEmail'], $_SESSION['OTP']);

    if (!$preserveFormStatus) {
      $_SESSION['changePasswordFormStatus'] = 'OTP_REQUEST_PENDING';
    }
  }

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

  function storePasswordResetChallenge(array $challenge): void {
    $_SESSION['passwordResetChallenge'] = $challenge;
  }

  function isPasswordResetChallengeExpired(array $challenge): bool {
    return (int)($challenge['otp_expires_at'] ?? 0) <= time();
  }

  function buildPasswordResetChallenge(string $role, ?string $userCode, string $email, int $otp, bool $knownIdentity, int $ttlSeconds = 600): array {
    return ['role' => $role, 'usercode' => $userCode, 'email' => $email, 'known_identity' => $knownIdentity, 'otp_hash' => password_hash(password: (string)$otp, algo: PASSWORD_DEFAULT), 'otp_expires_at' => time() + max(120, $ttlSeconds), 'attempts' => 0, 'max_attempts' => 5, 'verified' => false,];
  }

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

  function sendPasswordResetOtp(PDO $db, string $email, string $usercode, int $otp): bool {
    $mail = createConfiguredMailer(db: $db, usercode: $usercode);
    try {
      $mail->addAddress(address: $email);
    }
    catch (Exception $ex) {
      logAppError(db: $db, usercode: null, url: getCurrentURL(), type: 'MAIL', desc: 'Error occurred while Changing Password: ' . $ex->getMessage());
      setToast(message: 'Error occurred while parsing email details.', type: 'danger');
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
      logAppError(db: $db, usercode: null, url: getCurrentURL(), type: 'MAIL', desc: 'Error occurred while Changing Password: ' . $ex->getMessage());
      setToast(message: 'Error occurred while sending Password Reset OTP to your registered email.', type: 'danger');
      return false;
    }
  }

  function queuePasswordResetSuccessNotification(PDO $db2, string $role, array $userRecord): void {
    $roleMap = getRoleDatabaseMap(role: $role);

    if (is_null(value: $roleMap)l) {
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
          db: $db2, usercode: $userCode, url: getCurrentURL(), type: 'MAIL_QUEUE', desc: 'Unable to queue new password reset attempt email.');
      }
    }
    catch (Throwable $ex) {
      logAppError(
        db: $db2, usercode: $userCode, url: getCurrentURL(), type: 'MAIL_QUEUE', desc: 'Error occurred while queueing new password reset attempt email: ' . substr(
          string: $ex->getMessage(), offset: 0, length: 170));
    }
  }

  /**
   * @param PDO $db2
   * @param array $resetIdentity
   * @param int $generatedOTP
   * @param PDO $db1
   * @param mixed $userrole
   * @param string|null $currentTimestamp
   * @param string $passwordResetRequestRateLimitKey
   * @param string $passwordResetRequestRateLimitIdentity
   * @return void
   */
  function proceedToVerifyOTPStage(PDO $db2, array $resetIdentity, int $generatedOTP, PDO $db1, mixed $userrole, ?string $currentTimestamp, string $passwordResetRequestRateLimitKey, string $passwordResetRequestRateLimitIdentity): void {
    $maxAttemptsForSendingPasswordChangeEmail = 3;

    for ($currentAttemptForSendingPasswordChangeEmail = 1; $currentAttemptForSendingPasswordChangeEmail <= $maxAttemptsForSendingPasswordChangeEmail; $currentAttemptForSendingPasswordChangeEmail++) {
      try {
        if (sendPasswordResetOtp(
            db: $db2, email: $resetIdentity['email'], usercode: $resetIdentity['usercode'], otp: $generatedOTP) && updateOTPRequestTimestamp(
            db: $db1, usertype: $userrole, usercode: $resetIdentity['usercode'], timestamp: $currentTimestamp)) {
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
          db: $db2, usercode: $resetIdentity['usercode'], url: getCurrentURL(), type: 'MAIL', desc: 'Error occurred while sending OTP Email: ' . $ex->getMessage());

        if ($currentAttemptForSendingPasswordChangeEmail === $maxAttemptsForSendingPasswordChangeEmail) {
          setToast(
            message: 'Problem occurred while sending OTP Email. Contact Admin.', type: 'danger');

          return;
        }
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
          setToast(
            message: 'Your password has been updated successfully. You can now sign in.', type: 'success');

          redirectTo(url: '../login/');
        }

        setToast(
          message: 'Your password has been updated successfully.', type: 'success');

        redirectTo(url: './?stage=requestOTP');
      }
      catch (PDOException $ex) {
        if ($db1->inTransaction()) {
          $db1->rollBack();
        }

        if (!isRetryablePdoException(ex: $ex)) {
          setToast(
            message: 'Error occurred while updating your password. Contact Admin.', type: 'danger');

          logAppError(
            db: $db2, usercode: $resetIdentity['usercode'], url: getCurrentURL(), type: 'DATABASE', desc: 'Error occurred while updating user password: ' . $ex->getMessage());

          return;
        }
      }

      if ($currentAttemptForUpdatingUserPassword === $maxAttemptsForUpdatingUserPassword) {
        return;
      }

      sleep(seconds: 2 ** $currentAttemptForUpdatingUserPassword);
    }
  }