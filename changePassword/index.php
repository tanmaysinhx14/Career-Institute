<?php
  require __DIR__ . '/../bootstrap.php';

  $bootstrapData = bootstrapAccounts(options: [
    'require_login' => false,
  ]);

  extract(array: $bootstrapData);
?>

<?php // Backend for Change Password
  function clearPasswordResetChallenge(bool $preserveFormStatus = false): void
  {
    unset(
      $_SESSION['passwordResetChallenge'],
      $_SESSION['passwordResetUserRole'],
      $_SESSION['passwordResetUserCode'],
      $_SESSION['passwordResetEmail'],
      $_SESSION['OTP']
    );

    if (!$preserveFormStatus) {
      $_SESSION['changePasswordFormStatus'] = 'OTP_REQUEST_PENDING';
    }
  }

  function getPasswordResetChallenge(): ?array
  {
    $challenge = $_SESSION['passwordResetChallenge'] ?? null;

    if (!is_array(value: $challenge)) {
      return null;
    }

    $requiredKeys = [
      'role',
      'email',
      'known_identity',
      'otp_hash',
      'otp_expires_at',
      'attempts',
      'max_attempts',
      'verified',
    ];

    foreach ($requiredKeys as $key) {
      if (!array_key_exists(key: $key, array: $challenge)) {
        clearPasswordResetChallenge();
        return null;
      }
    }

    return $challenge;
  }

  function storePasswordResetChallenge(array $challenge): void
  {
    $_SESSION['passwordResetChallenge'] = $challenge;
  }

  function isPasswordResetChallengeExpired(array $challenge): bool
  {
    return (int) ($challenge['otp_expires_at'] ?? 0) <= time();
  }

  function buildPasswordResetChallenge(string $role, ?string $userCode, string $email, int $otp, bool $knownIdentity, int $ttlSeconds = 600): array
  {
    return [
      'role' => $role,
      'usercode' => $userCode,
      'email' => $email,
      'known_identity' => $knownIdentity,
      'otp_hash' => password_hash(password: (string) $otp, algo: PASSWORD_DEFAULT),
      'otp_expires_at' => time() + max(120, $ttlSeconds),
      'attempts' => 0,
      'max_attempts' => 5,
      'verified' => false,
    ];
  }

  function getPasswordResetIdentity(PDO $db1, ?array $currentUserRecord = null): ?array
  {
    if (checkLoginStatus(db: $db1)) {
      $role = getUserRoleUsingUsercode(usercode: $_SESSION['usercode'] ?? null);

      if ($role === null) {
        return null;
      }

      return [
        'role' => $role,
        'usercode' => $_SESSION['usercode'],
        'email' => $_SESSION['email'],
        'record' => $currentUserRecord ?? getAuthenticatedUserRecord(db: $db1),
      ];
    }

    $challenge = getPasswordResetChallenge();

    if (
      $challenge === null ||
      ($challenge['known_identity'] ?? false) !== true ||
      empty($challenge['usercode'])
    ) {
      return null;
    }

    $role = $challenge['role'];
    $roleMap = getRoleDatabaseMap(role: (string) $role);

    if ($roleMap === null) {
      clearPasswordResetChallenge();
      return null;
    }

    $record = fetchUserRecordByRoleAndLookup(
      db: $db1, role: $role, lookupColumn: $roleMap['usercode_column'], lookupValue: $challenge['usercode']);

    if ($record === null) {
      clearPasswordResetChallenge();
      return null;
    }

    return [
      'role' => $role,
      'usercode' => $challenge['usercode'],
      'email' => $challenge['email'],
      'record' => $record,
    ];
  }

  function sendPasswordResetOtp(PDO $db, string $email, string $usercode, int $otp): bool
  {
    $mail = createConfiguredMailer(db: $db, usercode: $usercode);
    try {
      $mail->addAddress(address: $email);
    }
    catch(Exception $ex) {
      logAppError(db: $db, usercode: null, url: getCurrentURL(), type: 'MAIL', desc: 'Error occurred while Changing Password: ' . $ex->getMessage());
      setToast(message: 'Error occurred while parsing email details.', type: 'danger');
      return false;
    }

    $mail->isHTML();
    $mail->Subject = 'Password Change OTP | Career Institute';
    $mail->Body = '
        <!DOCTYPE html>
        <html lang="en">
        <head>
          <meta charset="UTF-8">
          <title>Password Change OTP</title>
        </head>
        <body style="margin:0; padding:0; background-color:#f4f4f4;">
          <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f4f4f4;">
            <tr>
              <td align="center" style="padding:24px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px; background-color:#ffffff; border-collapse:collapse;">
                  <tr>
                    <td align="center" style="background-color:#007BFF; padding:22px;">
                      <h1 style="margin:0; font-family:Arial, sans-serif; font-size:24px; color:#ffffff;">
                        Career Institute
                      </h1>
                    </td>
                  </tr>
                  <tr>
                    <td style="padding:30px; font-family:Arial, sans-serif; color:#333333;">
                      <p style="margin:0 0 14px 0; font-size:14px; line-height:1.6;">
                        A password reset request was received for <strong>' . escapeOutput(value: $email) . '</strong>.
                      </p>
                      <p style="margin:0 0 18px 0; font-size:14px; line-height:1.6;">
                        Use the following One-Time Password (OTP) to continue:
                      </p>
                      <table role="presentation" cellpadding="0" cellspacing="0" align="center" style="margin:22px auto;">
                        <tr>
                          <td align="center" style="padding:14px 26px; font-size:20px; letter-spacing:3px; font-weight:bold; font-family:Courier New, monospace; color:#333333; background-color:#f8f9fb; border:2px dashed #007BFF;">
                            ' . $otp . '
                          </td>
                        </tr>
                      </table>
                      <p style="margin:0; font-size:13px; line-height:1.6;">
                        If you did not request this change, you can safely ignore this email.
                      </p>
                    </td>
                  </tr>
                </table>
              </td>
            </tr>
          </table>
        </body>
        </html>
      ';
    $mail->AltBody = 'Password reset OTP for Career Institute: ' . $otp;

    try {
      $mail->send();
      return true;
    }
    catch(Exception $ex) {
      logAppError(db: $db, usercode: null, url: getCurrentURL(), type: 'MAIL', desc: 'Error occurred while Changing Password: ' . $ex->getMessage());
      setToast(message: 'Error occurred while sending Password Reset OTP to your registered email.', type: 'danger');
      return false;
    }
  }

  function queuePasswordResetSuccessNotification(PDO $db2, string $role, array $userRecord): void
  {
    $roleMap = getRoleDatabaseMap(role: $role);

    if ($roleMap === null) {
      return;
    }

    $userCode = $userRecord[$roleMap['usercode_column']] ?? null;
    $email = $userRecord[$roleMap['email_column']] ?? null;

    if (!is_string(value: $userCode) || $userCode === '' || !is_string(value: $email) || $email === '') {
      return;
    }

    try {
      if (!queuePasswordResetSuccessEmail(db: $db2, userCode: $userCode, email: $email, deviceDetails: getUserLoginEnvironment())) {
        logAppError(db: $db2, usercode: $userCode, url: getCurrentURL(), type: 'MAIL_QUEUE',
          desc: 'Unable to queue new password reset attempt email.');
      }
    } catch (Throwable $ex) {
      logAppError(db: $db2, usercode: $userCode, url: getCurrentURL(), type: 'MAIL_QUEUE',
        desc: 'Error occurred while queueing new password reset attempt email: ' . substr(string: $ex->getMessage(),
          offset: 0,
          length: 170));
    }
  }

  $allowedStages = [
    'requestOTP' => 'OTP_REQUEST_PENDING',
    'verifyOTP' => 'OTP_VERIFICATION_PENDING',
    'changePassword' => 'CHANGE_PASSWORD_PENDING',
  ];

  $requestedStage = $_GET['stage'] ?? 'requestOTP';
  if (!isset($allowedStages[$requestedStage])) {
    $requestedStage = 'requestOTP';
  }

  if (!isset($_SESSION['changePasswordFormStatus'])) {
    $_SESSION['changePasswordFormStatus'] = 'OTP_REQUEST_PENDING';
  }

  $passwordResetChallenge = getPasswordResetChallenge();

  if (!is_null(value: $passwordResetChallenge) && isPasswordResetChallengeExpired(challenge: $passwordResetChallenge) && $_SESSION['changePasswordFormStatus'] !== 'OTP_REQUEST_PENDING') {
    clearPasswordResetChallenge();
    setToast(message: 'Your reset code has expired. Please request a new OTP.', type: 'warning');
    redirectTo(url: './?stage=requestOTP');
  }

  if ($_SESSION['changePasswordFormStatus'] !== 'OTP_REQUEST_PENDING' && is_null(value: $passwordResetChallenge)) {
    clearPasswordResetChallenge();
    redirectTo(url: './?stage=requestOTP');
  }

  if ($_SESSION['changePasswordFormStatus'] === 'CHANGE_PASSWORD_PENDING' && (($passwordResetChallenge['verified'] ?? false) !== true)) {
    clearPasswordResetChallenge();
    redirectTo(url: './?stage=requestOTP');
  }

  if ($allowedStages[$requestedStage] !== $_SESSION['changePasswordFormStatus']) {
    $requestedStage = match ($_SESSION['changePasswordFormStatus']) {
      'OTP_VERIFICATION_PENDING' => 'verifyOTP',
      'CHANGE_PASSWORD_PENDING' => 'changePassword',
      default => 'requestOTP',
    };
    redirectTo(url: './?stage=' . $requestedStage);
  }

  $resetIdentity = getPasswordResetIdentity(db1: $db1, currentUserRecord: $userRecord ?? null);
  $passwordResetRequestRateLimitKey = 'accounts_password_reset_request';
  $passwordResetVerifyRateLimitKey = 'accounts_password_reset_verify';

  if (isset($_POST['generateOTPButton'])) {
    $csrfToken = escapeOutput(value: $_POST['csrf_token']) ?? null;

    if (validateCsrfToken(token: $csrfToken)) {
      unsetCsrfToken();

      $requestRateLimit = getRateLimitStatus(key: $passwordResetRequestRateLimitKey, maxAttempts: 4);
      if (($requestRateLimit['limited'] ?? false) === true) {
        setToast(
          message: 'Too many OTP requests. Please wait ' . max(1, (int) ($requestRateLimit['retry_after'] ?? 0)) . ' seconds before trying again.',
          type: 'danger');
      }
      else {
        $challengeRole = null;
        $challengeEmail = null;
        $knownIdentity = $resetIdentity !== null;

        if (!checkLoginStatus(db: $db1)) {
          $enteredEmail = escapeOutput(value: $_POST['email']) ?? null;
          $requestedRole = escapeOutput(value: $_POST['chosen_userRole']) ?? null;
          $roleMap = getRoleDatabaseMap(role: (string) $requestedRole);

          $challengeRole = is_string(value: $requestedRole) ? $requestedRole : '';
          $challengeEmail = is_string(value: $enteredEmail) ? $enteredEmail : '';

          if (!validateEmail(email: $enteredEmail)) {
            $emailValidationStatus = 'is-invalid';
            $emailHelpText = '<span class="text-danger d-flex my-3">
                                  <span class="material-symbols-outlined me-2">error</span>
                                  Enter a valid registered email address.
                                </span>';
            setToast(message: 'Please enter a valid registered email address.', type: 'danger');
          }
          elseif ($roleMap === null) {
            setToast(message: 'Please choose the account type for password reset.', type: 'danger');
          }
          else {
            $resetRecord = fetchUserRecordByRoleAndLookup(
              db: $db1, role: $requestedRole, lookupColumn: $roleMap['email_column'], lookupValue: $enteredEmail);

            if ($resetRecord !== null) {
              $resetIdentity = [
                'role' => $requestedRole,
                'usercode' => $resetRecord[$roleMap['usercode_column']],
                'email' => $enteredEmail,
                'record' => $resetRecord,
              ];
              $knownIdentity = true;
            }
          }
        }
        else {
          $challengeRole = $resetIdentity['role'] ?? null;
          $challengeEmail = $resetIdentity['email'] ?? null;
        }

        if ($challengeRole === null && $resetIdentity !== null) {
          $challengeRole = $resetIdentity['role'];
        }

        if ($challengeEmail === null && $resetIdentity !== null) {
          $challengeEmail = $resetIdentity['email'];
        }

        if ($resetIdentity !== null) {
          $userrole = $resetIdentity['role'];
          $currentTimestamp = getCurrentTimestamp();
          $lastOtpTimestamp = $resetIdentity['record'][$userrole . '_last_OTP_request_timestamp'] ?? '01/01/2000 00:00:00';

          if (getSecondsPassed(inputTimestamp: $lastOtpTimestamp) <= 60) {
            setToast(message: 'Please wait before requesting another OTP. Cooldown for 60 seconds.', type: 'warning');
          }
          else {
            try {
              $generatedOTP = random_int(min: 100000, max: 999999);
            }
            catch(Exception $ex) {
              logAppError(db: $db2, usercode: $resetIdentity['usercode'], url: getCurrentURL(), type: 'SERVER', desc: 'Error occurred while generating Password Change OTP for user: ' . $ex->getMessage());
              setToast(message: 'Error occurred while generating Password Change OTP.', type: 'danger');
            }
            $currentAttemptForSendingPasswordChangeEmail = 0;
            $maxRetriesForSendingPasswordChangeEmail = 3;

            while ($currentAttemptForSendingPasswordChangeEmail < $maxRetriesForSendingPasswordChangeEmail) {
              try {
                if (sendPasswordResetOtp(db: $db2, email: $resetIdentity['email'], usercode: $resetIdentity['usercode'], otp: $generatedOTP)      &&
                    updateOTPRequestTimestamp(db: $db1, usertype: $userrole, usercode: $resetIdentity['usercode'], timestamp: $currentTimestamp)) {
                  storePasswordResetChallenge(
                    challenge: buildPasswordResetChallenge(
                      role: $resetIdentity['role'], userCode: $resetIdentity['usercode'], email: $resetIdentity['email'], otp: $generatedOTP, knownIdentity: true
                    )
                  );
                  $_SESSION['changePasswordFormStatus'] = 'OTP_VERIFICATION_PENDING';
                  clearRateLimit(key: $passwordResetRequestRateLimitKey);

                  $message = checkLoginStatus(db: $db1)
                    ? 'OTP has been sent to your registered email address.'
                    : 'If the account details match our records, an OTP has been sent to the registered email address.';
                  setToast(message: $message, type: 'success');
                  redirectTo(url: './?stage=verifyOTP');

                  // Redirect To Function is equivalent of using break; statement
                }
              } catch (Exception $ex) {
                logAppError(db: $db2, usercode: $resetIdentity['usercode'], url: getCurrentURL(), type: 'MAIL',
                  desc: 'Error occurred while sending OTP Email: ' . $ex->getMessage());

                if ($currentAttemptForSendingPasswordChangeEmail >= $maxRetriesForSendingPasswordChangeEmail - 1) {
                  setToast(message: 'Problem occurred while sending OTP Email. Contact Admin.', type: 'danger');
                }
              }

              $currentAttemptForSendingPasswordChangeEmail++;
              sleep(seconds: 5);
            }
          }
        }
        elseif (is_string(value: $challengeRole) && $challengeRole !== '' && is_string(value: $challengeEmail) && $challengeEmail !== '') {
          try {
            $generatedOTP = random_int(min: 100000, max: 999999);
          }
          catch(Exception $ex) {
            logAppError(db: $db2,  usercode: $resetIdentity['usercode'], url: getCurrentURL(), type: 'SERVER', desc: 'Error occurred while generating OTP for user: ' . $ex->getMessage());
          }
          storePasswordResetChallenge(
            challenge: buildPasswordResetChallenge(
              role: $challengeRole, userCode: null, email: $challengeEmail, otp: $generatedOTP, knownIdentity: false
            )
          );
          $_SESSION['changePasswordFormStatus'] = 'OTP_VERIFICATION_PENDING';
          clearRateLimit(key: $passwordResetRequestRateLimitKey);
          setToast(message: 'If the account details match our records, an OTP has been sent to the registered email address.',
            type: 'success');
          redirectTo(url: './?stage=verifyOTP');
        }
      }
    }
    else {
      setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
    }
  }
  elseif (isset($_POST['verifyOTPButton'])) {
    $enteredOTP = escapeOutput(value: $_POST['OTP'] ?? null);
    $csrfToken  = escapeOutput(value: $_POST['csrf_token']) ?? null;

    if (validateCsrfToken(token: $csrfToken)) {
      unsetCsrfToken();

      $passwordResetChallenge = getPasswordResetChallenge();
      $verifyRateLimit = getRateLimitStatus(key: $passwordResetVerifyRateLimitKey, windowSeconds: 600, blockSeconds: 120);

      if (($verifyRateLimit['limited'] ?? false) === true) {
        setToast(
          message: 'Too many OTP attempts. Please wait ' . max(1, (int) ($verifyRateLimit['retry_after'] ?? 0)) . ' seconds before trying again.',
          type: 'danger');
      }
      elseif ($passwordResetChallenge === null) {
        clearPasswordResetChallenge();
        setToast(message: 'Your reset session expired. Please request a new OTP.', type: 'warning');
        redirectTo(url: './?stage=requestOTP');
      }
      elseif (isPasswordResetChallengeExpired(challenge: $passwordResetChallenge)) {
        clearPasswordResetChallenge();
        setToast(message: 'Your reset code has expired. Please request a new OTP.', type: 'warning');
        redirectTo(url: './?stage=requestOTP');
      }
      elseif ((int) ($passwordResetChallenge['attempts'] ?? 0) >= (int) ($passwordResetChallenge['max_attempts'] ?? 5)) {
        clearPasswordResetChallenge();
        setToast(message: 'Too many incorrect OTP attempts. Please request a new OTP.', type: 'danger');
        redirectTo(url: './?stage=requestOTP');
      }
      elseif (!is_numeric(value: $enteredOTP)
                ||
              !password_verify(password: (string) $enteredOTP, hash: (string) ($passwordResetChallenge['otp_hash'] ?? ''))) {
        $passwordResetChallenge['attempts'] = (int) ($passwordResetChallenge['attempts'] ?? 0) + 1;
        storePasswordResetChallenge(challenge: $passwordResetChallenge);
        $retryAfter = registerRateLimitFailure(key: $passwordResetVerifyRateLimitKey, windowSeconds: 600, blockSeconds: 120);

        if ($passwordResetChallenge['attempts'] >= (int) ($passwordResetChallenge['max_attempts'] ?? 5)) {
          clearPasswordResetChallenge();
          setToast(message: 'Too many incorrect OTP attempts. Please request a new OTP.', type: 'danger');
          redirectTo(url: './?stage=requestOTP');
        }

        $remainingAttempts = max(0, (int) ($passwordResetChallenge['max_attempts'] ?? 5) - $passwordResetChallenge['attempts']);
        $message = 'Incorrect OTP entered. Please try again.';

        if ($retryAfter > 0) {
          $message .= ' Wait ' . $retryAfter . ' seconds before your next attempt.';
        }

        setToast(message: $message, type: 'danger');
        $OTPValidationStatus = 'is-invalid';
        $OTPHelpText = '<span class="text-danger d-flex my-3">
                            <span class="material-symbols-outlined me-2">error</span>
                            Incorrect OTP entered. Remaining attempts: ' . $remainingAttempts . '.
                          </span>';
      } else {
        clearRateLimit(key: $passwordResetVerifyRateLimitKey);

        if (($passwordResetChallenge['known_identity'] ?? false) !== true || empty($passwordResetChallenge['usercode'])) {
          clearPasswordResetChallenge();
          setToast(message: 'Your reset session expired. Please request a new OTP.', type: 'warning');
          redirectTo(url: './?stage=requestOTP');
        }

        $passwordResetChallenge['verified'] = true;
        $passwordResetChallenge['attempts'] = 0;
        $passwordResetChallenge['otp_expires_at'] = time() + 900;
        storePasswordResetChallenge(challenge: $passwordResetChallenge);

        $_SESSION['changePasswordFormStatus'] = 'CHANGE_PASSWORD_PENDING';
        setToast(message: 'OTP verified successfully. You can now change your password.', type: 'success');
        redirectTo(url: './?stage=changePassword');
      }
    } else {
      setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
    }
  }
  elseif (isset($_POST['submitPasswordChanges'])) {
    $updatedNewPassword     = escapeOutput(value: $_POST['new_password']) ?? null;
    $updatedConfirmPassword = escapeOutput(value: $_POST['confirm_password']) ?? null;
    $csrfToken              = escapeOutput(value: $_POST['csrf_token']) ?? null;

    if (validateCsrfToken(token: $csrfToken)) {
      unsetCsrfToken();

      $passwordResetChallenge = getPasswordResetChallenge();
      $resetIdentity = getPasswordResetIdentity(db1: $db1, currentUserRecord: $userRecord ?? null);

      if (!validatePassword(password: $updatedNewPassword) || !validatePassword(password: $updatedConfirmPassword)) {
        setToast(message: 'Password does not meet the required criteria. Please try again.', type: 'danger');
        $newPasswordValidationStatus = 'is-invalid';
        $newPasswordHelpText = '<span class="text-danger d-flex my-3">
                                    <span class="material-symbols-outlined me-2">error</span>
                                    Incorrect Password Entered!
                                  </span>';
      } elseif (!checkForEquality(value1: $updatedNewPassword, value2: $updatedConfirmPassword, equalityType: 'strict')) {
        setToast(message: 'Passwords do not match. Please re-enter the same password.', type: 'danger');
        $confirmPasswordValidationStatus = 'is-invalid';
        $confirmPasswordHelpText = '<span class="text-danger d-flex my-3">
                                        <span class="material-symbols-outlined me-2">error</span>
                                        Passwords do not match. Please re-enter the same password.
                                      </span>';
      } elseif (
        $passwordResetChallenge === null ||
        ($passwordResetChallenge['verified'] ?? false) !== true ||
        ($passwordResetChallenge['known_identity'] ?? false) !== true ||
        isPasswordResetChallengeExpired(challenge: $passwordResetChallenge)
      ) {
        clearPasswordResetChallenge();
        setToast(message: 'Your reset session expired. Please request a new OTP.', type: 'warning');
        redirectTo(url: './?stage=requestOTP');
      } elseif ($resetIdentity === null) {
        clearPasswordResetChallenge();
        setToast(message: 'Your reset session expired. Please request a new OTP.', type: 'warning');
        redirectTo(url: './?stage=requestOTP');
      }
      else {
        $roleMap = getRoleDatabaseMap(role: $resetIdentity['role']);
        $hashedPassword = password_hash(password: $updatedNewPassword, algo: PASSWORD_DEFAULT);

        $updateUserPassword = $db1->prepare(
          query: "UPDATE {$roleMap['details_table']}
                SET {$roleMap['password_column']} = :updatedPassword
                WHERE {$roleMap['usercode_column']} = :usercode
                LIMIT 1"
        );
        $updateUserPassword->bindValue(param: ':updatedPassword', value: $hashedPassword);
        $updateUserPassword->bindValue(param: ':usercode', value: $resetIdentity['usercode']);

        $updatePasswordFlag = $db1->prepare(
          query: "UPDATE {$roleMap['config_table']}
                SET {$roleMap['password_updated_column']} = 1
                WHERE {$roleMap['usercode_column']} = :usercode
                LIMIT 1"
        );
        $updatePasswordFlag->bindValue(param: ':usercode', value: $resetIdentity['usercode']);

        $currentAttemptForUpdatingUserPassword = 0;
        $maxRetriesForUpdatingUserPassword = 3;

        while ($currentAttemptForUpdatingUserPassword < $maxRetriesForUpdatingUserPassword) {
          try {
            $db1->beginTransaction();

            $updateUserPassword->execute();
            $updatePasswordFlag->execute();

            $db1->commit();

            clearPasswordResetChallenge();
            clearRateLimit(key: $passwordResetVerifyRateLimitKey);

            queuePasswordResetSuccessNotification(db2: $db2, role: $resetIdentity['role'], userRecord: $resetIdentity['record']);

            if (!checkLoginStatus(db: $db1)) {
              setToast(message: 'Your password has been updated successfully. You can now sign in.', type: 'success');
              redirectTo(url: '../login/');
            }

            setToast(message: 'Your password has been updated successfully.', type: 'success');
            redirectTo(url: './?stage=requestOTP');

            // Redirect To Function is equivalent of using break; statement
          }
          catch (PDOException $ex) {
            if ($db1->inTransaction()) $db1->rollBack();

            if (!isRetryablePdoException(ex: $ex)) {
              setToast(message: 'Error occurred while updating your password. Contact Admin.', type: 'danger');
              logAppError(db: $db2, usercode: $resetIdentity['usercode'], url: getCurrentURL(), type: 'DATABASE',
                desc: 'Error occurred while updating user password: ' . $ex->getMessage());
              break;
            }
          }

          $currentAttemptForUpdatingUserPassword++;
          sleep(seconds: 5);
        }

        if ($currentAttemptForUpdatingUserPassword >= $maxRetriesForUpdatingUserPassword) {
          logAppError(db: $db2, usercode: $resetIdentity['usercode'], url: getCurrentURL(), type: 'DATABASE',
            desc: 'Max retries reached while updating user password.');
        }
      }
    } else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
  }
?>

<?php // Headers 
  $page_title = "Change Password | Career Institute";

  require_once '../components/accounts/header.php';

  $passwordResetBackUrl = checkForEquality(value1: checkLoginStatus(db: $db1), value2: true, equalityType: 'strict') ? '../dashboard/' : '../login/';
  $passwordResetBackLabel = checkForEquality(value1: checkLoginStatus(db: $db1), value2: true, equalityType: 'strict') ? 'Dashboard' : 'Login';
  if (checkForEquality(value1: checkLoginStatus(db: $db1), value2: true, equalityType: 'strict')) {
    $breadcrumb_url_1 = '../dashboard/';
    $breadcrumb_title_1 = 'Dashboard';
  } elseif (checkForEquality(value1: checkLoginStatus(db: $db1), value2: false, equalityType: 'strict')) {
    $breadcrumb_url_1 = '../login/';
    $breadcrumb_title_1 = 'Login';
  }

  $breadcrumb_url_active = './';
  $breadcrumb_title_active = 'Change Password';

  require_once '../components/breadcrumb.php';
?>

<?php if (checkForEquality(value1: $_SESSION['changePasswordFormStatus'], value2: 'OTP_REQUEST_PENDING', equalityType: 'strict')): ?>
  <?php if (checkForEquality(value1: checkLoginStatus(db: $db1), value2: true, equalityType: 'strict')): // User Logged In ?>
    <section class="flex-grow-1 justify-content-start">
      <div class="container d-flex flex-column">
        <div class="row gx-0 align-items-center justify-content-center">
          <div class="col-12 col-lg-6 col-md-8 px-8 py-8 text-center">
            <h1 class="mb-0 fw-bold">Reset Password</h1>
            <p class="lead mb-7 text-body-secondary">
              To update your account password, we first need to verify your identity.
            </p>
            <p class="text-body-secondary">
              Click the button below to receive a One-Time Password (OTP) on your registered email address.
            </p>
            <form class="my-5 mt-7" method="POST" action="./?stage=requestOTP">
              <button class="btn btn-primary"
                name="generateOTPButton"
                type="submit">
                Request an OTP on <?= escapeOutput(value: $_SESSION['email'] ?? '') ?>
              </button>

              <input type="hidden"
                name="csrf_token"
                value="<?php echo htmlspecialchars(string: generateCsrfToken()); ?>">
            </form>
            <p class="text-center text-body-secondary mb-0">
              Back to <a href="<?php echo escapeOutput(value: $passwordResetBackUrl); ?>"><?php echo escapeOutput(value: $passwordResetBackLabel); ?></a>.
            </p>
          </div>
        </div>
      </div>
    </section>

  <?php else: // User Logged Out ?>
    <section class="flex-grow-1 justify-content-start">
      <div class="container d-flex flex-column">
        <div class="row gx-0 align-items-center justify-content-center">
          <div class="col-12 col-lg-6 col-md-8 px-8 py-8">
            <h1 class="mb-0 fw-bold text-center">Reset Password</h1>
            <p class="lead mb-7 text-center text-body-secondary">
              To update your account password, we first need to verify your identity.
            </p>
            <p class="text-center text-body-secondary">
              Choose your account type, enter your registered email address, and request an OTP.
            </p>
            <form class="my-5 mt-7" method="POST" action="./?stage=requestOTP">
              <div class="my-4">
                <div class="form-label">Choose User Type</div>
                <div class="d-flex gap-4">
                  <div class="form-check">
                    <input class="form-check-input" type="radio" name="chosen_userRole" id="reset_student" value="student" checked>
                    <label class="form-check-label" for="reset_student">Student</label>
                  </div>
                  <div class="form-check">
                    <input class="form-check-input" type="radio" name="chosen_userRole" id="reset_faculty" value="faculty">
                    <label class="form-check-label" for="reset_faculty">Faculty</label>
                  </div>
                  <div class="form-check">
                    <input class="form-check-input" type="radio" name="chosen_userRole" id="reset_admin" value="admin">
                    <label class="form-check-label" for="reset_admin">Admin</label>
                  </div>
                </div>
              </div>

              <div class="my-7">
                <label class="visually-hidden" for="email">Email</label>
                <input class="form-control <?php echo $emailValidationStatus ?? null; ?>"
                  id="email"
                  type="email"
                  name="email"
                  aria-describedby="email"
                  placeholder="Enter your email for requesting OTP.">
                <div id="email" class="form-text">
                  <?php echo $emailHelpText ?? 'Enter your registered email address.'; ?>
                </div>
              </div>

              <button class="btn btn-primary w-100"
                name="generateOTPButton"
                type="submit">
                Request an OTP
              </button>

              <input type="hidden"
                name="csrf_token"
                value="<?php echo htmlspecialchars(string: generateCsrfToken()); ?>">
            </form>
            <p class="text-center text-body-secondary mb-0">
              Back to <a href="<?php echo escapeOutput(value: $passwordResetBackUrl); ?>"><?php echo escapeOutput(value: $passwordResetBackLabel); ?></a>.
            </p>
          </div>
        </div>
      </div>
    </section>

  <?php endif; ?>

<?php elseif (checkForEquality(value1: $_SESSION['changePasswordFormStatus'], value2: 'OTP_VERIFICATION_PENDING', equalityType: 'strict')): ?>
  <section class="flex-grow-1 justify-content-start">
    <div class="container d-flex flex-column">
      <div class="row gx-0 align-items-center justify-content-center">
        <div class="col-12 col-lg-6 col-md-8 px-8 py-8">
          <h1 class="mb-0 fw-bold text-center">Verify OTP</h1>
          <p class="lead mb-7 text-center text-body-secondary">
            Enter the One-Time Password (OTP) sent to your registered email address to continue.
          </p>
          <form class="my-5 mt-7" method="POST" action="./?stage=verifyOTP" id="otpForm">
            <div class="my-7">
              <label class="visually-hidden" for="otp_1">OTP</label>

              <div class="d-flex justify-content-center gap-3 mb-2" id="otpInputGroup">
                <?php for ($i = 1; $i <= 6; $i++): ?>
                  <label for="otp_<?= $i ?>">
                    <input type="text"
                           inputmode="numeric"
                           maxlength="1"
                           id="otp_<?= $i ?>"
                           class="form-control border border-primary focus-ring focus-ring-primary text-center fw-bold fs-4 otp-digit <?php echo ($i === 1 ? ($OTPValidationStatus ?? '') : ''); ?>"
                           style="width:58px; height:58px;"
                           autocomplete="off"
                           pattern="[0-9]">
                  </label>
                <?php endfor; ?>
              </div>

              <!-- Hidden field that PHP reads -->
              <input type="hidden" name="OTP" id="OTP_hidden">

              <div class="form-text text-center mt-2">
                <?php echo $OTPHelpText ?? 'Enter the OTP sent to your registered email address.'; ?>
              </div>
            </div>

            <div class="mb-4">
              <button class="btn btn-primary w-100"
                name="verifyOTPButton"
                type="submit">
                Verify OTP
              </button>
            </div>

            <input type="hidden" name="csrf_token"
              value="<?php echo htmlspecialchars(string: generateCsrfToken()); ?>">
          </form>
          <p class="text-center text-body-secondary mb-0">
            Back to <a href="<?php echo escapeOutput(value: $passwordResetBackUrl); ?>"><?php echo escapeOutput(value: $passwordResetBackLabel); ?></a>.
          </p>
        </div>
      </div>
    </div>
  </section>

<?php elseif (checkForEquality(value1: $_SESSION['changePasswordFormStatus'], value2: 'CHANGE_PASSWORD_PENDING', equalityType: 'strict')): ?>
  <section class="flex-grow-1 justify-content-start">
    <div class="container d-flex flex-column">
      <div class="row gx-0 align-items-center justify-content-center">
        <div class="col-12 col-lg-6 col-md-8 px-8 py-8">
          <h1 class="mb-0 fw-bold text-center">Change Password</h1>
          <p class="lead mb-7 text-center text-body-secondary">
            Set a fresh password for your account and confirm it to finish the reset.
          </p>
          <form class="my-5 mt-7" method="POST" action="./?stage=changePassword">
            <div class="my-4">
              <label class="visually-hidden" for="new_password">New Password</label>
              <div class="position-relative">
                <input class="form-control pe-5 <?php echo $newPasswordValidationStatus ?? null; ?>"
                  id="new_password"
                  type="password"
                  name="new_password"
                  placeholder="Enter your new account password..."
                  required>
                <button type="button"
                  class="btn me-2 p-0 border-0 bg-transparent"
                  style="position: absolute; 
                         top: 50%;
                         right: 6px;
                         transform: translateY(-50%);"
                  onclick="togglePassword('new_password', this)">
                  <svg width="28" height="28" fill="none" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path class="eye-open" d="M9 4.45962C9.91153 4.16968 10.9104 4 12 4C16.1819 4 19.028 6.49956 20.7251 8.70433C21.575 9.80853 22 10.3606 22 12C22 13.6394 21.575 14.1915 20.7251 15.2957C19.028 17.5004 16.1819 20 12 20C7.81811 20 4.97196 17.5004 3.27489 15.2957C2.42496 14.1915 2 13.6394 2 12C2 10.3606 2.42496 9.80853 3.27489 8.70433C3.75612 8.07914 4.32973 7.43025 5 6.82137" stroke="#1C274C" stroke-width="1.5" stroke-linecap="round"></path>
                    <path class="eye-open" d="M15 12C15 13.6569 13.6569 15 12 15C10.3431 15 9 13.6569 9 12C9 10.3431 10.3431 9 12 9C13.6569 9 15 10.3431 15 12Z" stroke="#1C274C" stroke-width="1.5"></path>
                    <path class="eye-closed d-none" d="M2.68936 6.70456C2.52619 6.32384 2.08528 6.14747 1.70456 6.31064C1.32384 6.47381 1.14747 6.91472 1.31064 7.29544L2.68936 6.70456ZM15.5872 13.3287L15.3125 12.6308L15.5872 13.3287ZM9.04145 13.7377C9.26736 13.3906 9.16904 12.926 8.82185 12.7001C8.47466 12.4742 8.01008 12.5725 7.78417 12.9197L9.04145 13.7377ZM6.37136 15.091C6.14545 15.4381 6.24377 15.9027 6.59096 16.1286C6.93815 16.3545 7.40273 16.2562 7.62864 15.909L6.37136 15.091ZM22.6894 7.29544C22.8525 6.91472 22.6762 6.47381 22.2954 6.31064C21.9147 6.14747 21.4738 6.32384 21.3106 6.70456L22.6894 7.29544ZM19 11.1288L18.4867 10.582V10.582L19 11.1288ZM19.9697 13.1592C20.2626 13.4521 20.7374 13.4521 21.0303 13.1592C21.3232 12.8663 21.3232 12.3914 21.0303 12.0985L19.9697 13.1592ZM11.25 16.5C11.25 16.9142 11.5858 17.25 12 17.25C12.4142 17.25 12.75 16.9142 12.75 16.5H11.25ZM16.3714 15.909C16.5973 16.2562 17.0619 16.3545 17.409 16.1286C17.7562 15.9027 17.8545 15.4381 17.6286 15.091L16.3714 15.909ZM5.53033 11.6592C5.82322 11.3663 5.82322 10.8914 5.53033 10.5985C5.23744 10.3056 4.76256 10.3056 4.46967 10.5985L5.53033 11.6592ZM2.96967 12.0985C2.67678 12.3914 2.67678 12.8663 2.96967 13.1592C3.26256 13.4521 3.73744 13.4521 4.03033 13.1592L2.96967 12.0985ZM12 13.25C8.77611 13.25 6.46133 11.6446 4.9246 9.98966C4.15645 9.16243 3.59325 8.33284 3.22259 7.71014C3.03769 7.3995 2.90187 7.14232 2.8134 6.96537C2.76919 6.87696 2.73689 6.80875 2.71627 6.76411C2.70597 6.7418 2.69859 6.7254 2.69411 6.71533C2.69187 6.7103 2.69036 6.70684 2.68957 6.70503C2.68917 6.70413 2.68896 6.70363 2.68892 6.70355C2.68891 6.70351 2.68893 6.70357 2.68901 6.70374C2.68904 6.70382 2.68913 6.70403 2.68915 6.70407C2.68925 6.7043 2.68936 6.70456 2 7C1.31064 7.29544 1.31077 7.29575 1.31092 7.29609C1.31098 7.29624 1.31114 7.2966 1.31127 7.2969C1.31152 7.29749 1.31183 7.2982 1.31218 7.299C1.31287 7.30062 1.31376 7.30266 1.31483 7.30512C1.31698 7.31003 1.31988 7.31662 1.32353 7.32483C1.33083 7.34125 1.34115 7.36415 1.35453 7.39311C1.38127 7.45102 1.42026 7.5332 1.47176 7.63619C1.57469 7.84206 1.72794 8.13175 1.93366 8.47736C2.34425 9.16716 2.96855 10.0876 3.8254 11.0103C5.53867 12.8554 8.22389 14.75 12 14.75V13.25ZM15.3125 12.6308C14.3421 13.0128 13.2417 13.25 12 13.25V14.75C13.4382 14.75 14.7246 14.4742 15.8619 14.0266L15.3125 12.6308ZM7.78417 12.9197L6.37136 15.091L7.62864 15.909L9.04145 13.7377L7.78417 12.9197ZM22 7C21.3106 6.70456 21.3107 6.70441 21.3108 6.70427C21.3108 6.70423 21.3108 6.7041 21.3109 6.70402C21.3109 6.70388 21.311 6.70376 21.311 6.70368C21.3111 6.70352 21.3111 6.70349 21.3111 6.7036C21.311 6.7038 21.3107 6.70452 21.3101 6.70576C21.309 6.70823 21.307 6.71275 21.3041 6.71924C21.2983 6.73223 21.2889 6.75309 21.2758 6.78125C21.2495 6.83757 21.2086 6.92295 21.1526 7.03267C21.0406 7.25227 20.869 7.56831 20.6354 7.9432C20.1669 8.69516 19.4563 9.67197 18.4867 10.582L19.5133 11.6757C20.6023 10.6535 21.3917 9.56587 21.9085 8.73646C22.1676 8.32068 22.36 7.9668 22.4889 7.71415C22.5533 7.58775 22.602 7.48643 22.6353 7.41507C22.6519 7.37939 22.6647 7.35118 22.6737 7.33104C22.6782 7.32097 22.6818 7.31292 22.6844 7.30696C22.6857 7.30398 22.6867 7.30153 22.6876 7.2996C22.688 7.29864 22.6883 7.29781 22.6886 7.29712C22.6888 7.29677 22.6889 7.29646 22.689 7.29618C22.6891 7.29604 22.6892 7.29585 22.6892 7.29578C22.6893 7.29561 22.6894 7.29544 22 7ZM18.4867 10.582C17.6277 11.3882 16.5739 12.1343 15.3125 12.6308L15.8619 14.0266C17.3355 13.4466 18.5466 12.583 19.5133 11.6757L18.4867 10.582ZM18.4697 11.6592L19.9697 13.1592L21.0303 12.0985L19.5303 10.5985L18.4697 11.6592ZM11.25 14V16.5H12.75V14H11.25ZM14.9586 13.7377L16.3714 15.909L17.6286 15.091L16.2158 12.9197L14.9586 13.7377ZM4.46967 10.5985L2.96967 12.0985L4.03033 13.1592L5.53033 11.6592L4.46967 10.5985Z" fill="#1C274C"></path>
                  </svg>
                </button>
              </div>
              <div class="form-text">
                <?php echo $newPasswordHelpText ?? 'Please enter your new account password.'; ?>
              </div>
            </div>

            <div class="my-4">
              <label class="visually-hidden" for="confirm_password">Confirm Password</label>
              <div class="position-relative">
                <input class="form-control pe-5 <?php echo $confirmPasswordValidationStatus ?? null; ?>"
                  id="confirm_password"
                  type="password"
                  name="confirm_password"
                  placeholder="Re-enter your password..."
                  required>
                <button type="button"
                  class="btn me-2 p-0 border-0 bg-transparent"
                  style="position: absolute; 
                         top: 50%;
                         right: 6px;
                         transform: translateY(-50%);"
                  onclick="togglePassword('confirm_password', this)">
                  <svg width="28" height="28" fill="none" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path class="eye-open" d="M9 4.45962C9.91153 4.16968 10.9104 4 12 4C16.1819 4 19.028 6.49956 20.7251 8.70433C21.575 9.80853 22 10.3606 22 12C22 13.6394 21.575 14.1915 20.7251 15.2957C19.028 17.5004 16.1819 20 12 20C7.81811 20 4.97196 17.5004 3.27489 15.2957C2.42496 14.1915 2 13.6394 2 12C2 10.3606 2.42496 9.80853 3.27489 8.70433C3.75612 8.07914 4.32973 7.43025 5 6.82137" stroke="#1C274C" stroke-width="1.5" stroke-linecap="round"></path>
                    <path class="eye-open" d="M15 12C15 13.6569 13.6569 15 12 15C10.3431 15 9 13.6569 9 12C9 10.3431 10.3431 9 12 9C13.6569 9 15 10.3431 15 12Z" stroke="#1C274C" stroke-width="1.5"></path>
                    <path class="eye-closed d-none" d="M2.68936 6.70456C2.52619 6.32384 2.08528 6.14747 1.70456 6.31064C1.32384 6.47381 1.14747 6.91472 1.31064 7.29544L2.68936 6.70456ZM15.5872 13.3287L15.3125 12.6308L15.5872 13.3287ZM9.04145 13.7377C9.26736 13.3906 9.16904 12.926 8.82185 12.7001C8.47466 12.4742 8.01008 12.5725 7.78417 12.9197L9.04145 13.7377ZM6.37136 15.091C6.14545 15.4381 6.24377 15.9027 6.59096 16.1286C6.93815 16.3545 7.40273 16.2562 7.62864 15.909L6.37136 15.091ZM22.6894 7.29544C22.8525 6.91472 22.6762 6.47381 22.2954 6.31064C21.9147 6.14747 21.4738 6.32384 21.3106 6.70456L22.6894 7.29544ZM19 11.1288L18.4867 10.582V10.582L19 11.1288ZM19.9697 13.1592C20.2626 13.4521 20.7374 13.4521 21.0303 13.1592C21.3232 12.8663 21.3232 12.3914 21.0303 12.0985L19.9697 13.1592ZM11.25 16.5C11.25 16.9142 11.5858 17.25 12 17.25C12.4142 17.25 12.75 16.9142 12.75 16.5H11.25ZM16.3714 15.909C16.5973 16.2562 17.0619 16.3545 17.409 16.1286C17.7562 15.9027 17.8545 15.4381 17.6286 15.091L16.3714 15.909ZM5.53033 11.6592C5.82322 11.3663 5.82322 10.8914 5.53033 10.5985C5.23744 10.3056 4.76256 10.3056 4.46967 10.5985L5.53033 11.6592ZM2.96967 12.0985C2.67678 12.3914 2.67678 12.8663 2.96967 13.1592C3.26256 13.4521 3.73744 13.4521 4.03033 13.1592L2.96967 12.0985ZM12 13.25C8.77611 13.25 6.46133 11.6446 4.9246 9.98966C4.15645 9.16243 3.59325 8.33284 3.22259 7.71014C3.03769 7.3995 2.90187 7.14232 2.8134 6.96537C2.76919 6.87696 2.73689 6.80875 2.71627 6.76411C2.70597 6.7418 2.69859 6.7254 2.69411 6.71533C2.69187 6.7103 2.69036 6.70684 2.68957 6.70503C2.68917 6.70413 2.68896 6.70363 2.68892 6.70355C2.68891 6.70351 2.68893 6.70357 2.68901 6.70374C2.68904 6.70382 2.68913 6.70403 2.68915 6.70407C2.68925 6.7043 2.68936 6.70456 2 7C1.31064 7.29544 1.31077 7.29575 1.31092 7.29609C1.31098 7.29624 1.31114 7.2966 1.31127 7.2969C1.31152 7.29749 1.31183 7.2982 1.31218 7.299C1.31287 7.30062 1.31376 7.30266 1.31483 7.30512C1.31698 7.31003 1.31988 7.31662 1.32353 7.32483C1.33083 7.34125 1.34115 7.36415 1.35453 7.39311C1.38127 7.45102 1.42026 7.5332 1.47176 7.63619C1.57469 7.84206 1.72794 8.13175 1.93366 8.47736C2.34425 9.16716 2.96855 10.0876 3.8254 11.0103C5.53867 12.8554 8.22389 14.75 12 14.75V13.25ZM15.3125 12.6308C14.3421 13.0128 13.2417 13.25 12 13.25V14.75C13.4382 14.75 14.7246 14.4742 15.8619 14.0266L15.3125 12.6308ZM7.78417 12.9197L6.37136 15.091L7.62864 15.909L9.04145 13.7377L7.78417 12.9197ZM22 7C21.3106 6.70456 21.3107 6.70441 21.3108 6.70427C21.3108 6.70423 21.3108 6.7041 21.3109 6.70402C21.3109 6.70388 21.311 6.70376 21.311 6.70368C21.3111 6.70352 21.3111 6.70349 21.3111 6.7036C21.311 6.7038 21.3107 6.70452 21.3101 6.70576C21.309 6.70823 21.307 6.71275 21.3041 6.71924C21.2983 6.73223 21.2889 6.75309 21.2758 6.78125C21.2495 6.83757 21.2086 6.92295 21.1526 7.03267C21.0406 7.25227 20.869 7.56831 20.6354 7.9432C20.1669 8.69516 19.4563 9.67197 18.4867 10.582L19.5133 11.6757C20.6023 10.6535 21.3917 9.56587 21.9085 8.73646C22.1676 8.32068 22.36 7.9668 22.4889 7.71415C22.5533 7.58775 22.602 7.48643 22.6353 7.41507C22.6519 7.37939 22.6647 7.35118 22.6737 7.33104C22.6782 7.32097 22.6818 7.31292 22.6844 7.30696C22.6857 7.30398 22.6867 7.30153 22.6876 7.2996C22.688 7.29864 22.6883 7.29781 22.6886 7.29712C22.6888 7.29677 22.6889 7.29646 22.689 7.29618C22.6891 7.29604 22.6892 7.29585 22.6892 7.29578C22.6893 7.29561 22.6894 7.29544 22 7ZM18.4867 10.582C17.6277 11.3882 16.5739 12.1343 15.3125 12.6308L15.8619 14.0266C17.3355 13.4466 18.5466 12.583 19.5133 11.6757L18.4867 10.582ZM18.4697 11.6592L19.9697 13.1592L21.0303 12.0985L19.5303 10.5985L18.4697 11.6592ZM11.25 14V16.5H12.75V14H11.25ZM14.9586 13.7377L16.3714 15.909L17.6286 15.091L16.2158 12.9197L14.9586 13.7377ZM4.46967 10.5985L2.96967 12.0985L4.03033 13.1592L5.53033 11.6592L4.46967 10.5985Z" fill="#1C274C"></path>
                  </svg>
                </button>
              </div>
              <div class="form-text">
                <?php echo $confirmPasswordHelpText ?? 'Please re-enter your password for confirmation.'; ?>
              </div>
            </div>

            <div class="mt-7 mb-4">
              <button class="btn btn-primary w-100"
                name="submitPasswordChanges"
                type="submit">
                Change Password
              </button>
            </div>

            <input type="hidden"
              name="csrf_token"
              value="<?php echo htmlspecialchars(string: generateCsrfToken()); ?>">
          </form>
          <p class="text-center text-body-secondary mb-0">
            Back to <a href="<?php echo escapeOutput(value: $passwordResetBackUrl); ?>"><?php echo escapeOutput(value: $passwordResetBackLabel); ?></a>.
          </p>
        </div>
      </div>
    </div>
  </section>

<?php endif; ?>

<script type="text/javascript">
  function togglePassword(fieldId, btn) {
    const input = document.getElementById(fieldId);
    const eyeOpen = btn.querySelectorAll('.eye-open');
    const eyeClosed = btn.querySelector('.eye-closed');

    if (input.type === 'password') {
      input.type = 'text';
      eyeOpen.forEach(p => p.classList.add('d-none'));
      eyeClosed.classList.remove('d-none');
    } else {
      input.type = 'password';
      eyeOpen.forEach(p => p.classList.remove('d-none'));
      eyeClosed.classList.add('d-none');
    }
  }

  const otpForm = document.getElementById('otpForm');
  if (otpForm) {
    const digits = otpForm.querySelectorAll('.otp-digit');
    const hidden = document.getElementById('OTP_hidden');

    digits.forEach((input, idx) => {
      input.addEventListener('input', e => {
        const val = e.target.value.replace(/\D/g, '');
        e.target.value = val.slice(-1);
        if (val && idx < digits.length - 1) digits[idx + 1].focus();
      });

      input.addEventListener('keydown', e => {
        if (e.key === 'Backspace' && !e.target.value && idx > 0) {
          digits[idx - 1].focus();
        }
      });

      input.addEventListener('paste', e => {
        e.preventDefault();
        const pasted = (e.clipboardData || window.clipboardData)
          .getData('text').replace(/\D/g, '').slice(0, 6);
        [...pasted].forEach((ch, i) => {
          if (digits[i]) digits[i].value = ch;
        });
        const next = Math.min(pasted.length, digits.length - 1);
        digits[next].focus();
      });
    });

    otpForm.addEventListener('submit', e => {
      const code = [...digits].map(d => d.value).join('');
      if (code.length !== 6) {
        e.preventDefault();
        digits[0].focus();
        return;
      }
      hidden.value = code;
    });
  }
</script>

<?php require_once __DIR__ . '/../components/accounts/footer.php'; ?>