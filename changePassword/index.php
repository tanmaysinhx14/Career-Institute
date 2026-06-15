<?php
require __DIR__ . '/../bootstrap.php';

$bootstrapData = bootstrapAccounts([
  'require_login' => false,
]);

extract($bootstrapData, EXTR_OVERWRITE);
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

  if (!is_array($challenge)) {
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
    if (!array_key_exists($key, $challenge)) {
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
    'otp_hash' => password_hash((string) $otp, PASSWORD_DEFAULT),
    'otp_expires_at' => time() + max(120, $ttlSeconds),
    'attempts' => 0,
    'max_attempts' => 5,
    'verified' => false,
  ];
}

function getPasswordResetIdentity(PDO $db1, ?array $currentUserRecord = null): ?array
{
  if (checkLoginStatus($db1)) {
    $role = getUserRoleUsingUsercode($_SESSION['usercode'] ?? null);

    if ($role === null) {
      return null;
    }

    return [
      'role' => $role,
      'usercode' => $_SESSION['usercode'],
      'email' => $_SESSION['email'],
      'record' => $currentUserRecord ?? getAuthenticatedUserRecord($db1),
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
  $roleMap = getRoleDatabaseMap((string) $role);

  if ($roleMap === null) {
    clearPasswordResetChallenge();
    return null;
  }

  $record = fetchUserRecordByRoleAndLookup(
    $db1,
    $role,
    $roleMap['usercode_column'],
    $challenge['usercode'],
    true
  );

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

function sendPasswordResetOtp(string $email, int $otp): bool
{
  $mail = createConfiguredMailer();
  $mail->addAddress($email);
  $mail->isHTML(true);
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
                      A password reset request was received for <strong>' . escapeOutput($email) . '</strong>.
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

  return $mail->send();
}

function queuePasswordResetSuccessNotification(PDO $db2, string $role, array $userRecord): void
{
  $roleMap = getRoleDatabaseMap($role);

  if ($roleMap === null) {
    return;
  }

  $userCode = $userRecord[$roleMap['usercode_column']] ?? null;
  $email = $userRecord[$roleMap['email_column']] ?? null;

  if (!is_string($userCode) || $userCode === '' || !is_string($email) || $email === '') {
    return;
  }

  try {
    if (!queuePasswordResetSuccessEmail($db2, $userCode, $email, getUserLoginEnvironment())) {
      logAppError($db2, $userCode, getCurrentURL(), 'MAIL_QUEUE', 'Unable to queue new password reset attempt email.');
    }
  } catch (Throwable $ex) {
    logAppError($db2, $userCode, getCurrentURL(), 'MAIL_QUEUE', 'Error occured while queueing new password reset attempt email: ' . substr($ex->getMessage(), 0, 170));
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

if (
  $passwordResetChallenge !== null &&
  isPasswordResetChallengeExpired($passwordResetChallenge) &&
  $_SESSION['changePasswordFormStatus'] !== 'OTP_REQUEST_PENDING'
) {
  clearPasswordResetChallenge();
  setToast('Your reset code has expired. Please request a new OTP.', 'warning', 7000);
  redirectTo('./?stage=requestOTP', 0);
}

if (
  $_SESSION['changePasswordFormStatus'] !== 'OTP_REQUEST_PENDING' &&
  $passwordResetChallenge === null
) {
  clearPasswordResetChallenge();
  redirectTo('./?stage=requestOTP', 0);
}

if (
  $_SESSION['changePasswordFormStatus'] === 'CHANGE_PASSWORD_PENDING' &&
  (($passwordResetChallenge['verified'] ?? false) !== true)
) {
  clearPasswordResetChallenge();
  redirectTo('./?stage=requestOTP', 0);
}

if ($allowedStages[$requestedStage] !== $_SESSION['changePasswordFormStatus']) {
  $requestedStage = match ($_SESSION['changePasswordFormStatus']) {
    'OTP_VERIFICATION_PENDING' => 'verifyOTP',
    'CHANGE_PASSWORD_PENDING' => 'changePassword',
    default => 'requestOTP',
  };
  redirectTo('./?stage=' . $requestedStage, 0);
}

$resetIdentity = getPasswordResetIdentity($db1, $userRecord ?? null);
$passwordResetRequestRateLimitKey = 'accounts_password_reset_request';
$passwordResetVerifyRateLimitKey = 'accounts_password_reset_verify';

if (isset($_POST['generateOTPButton'])) {
  $csrfToken = escapeOutput($_POST['csrf_token']) ?? null;

  if (validateCsrfToken($csrfToken)) {
    unsetCsrfToken();

    $requestRateLimit = getRateLimitStatus($passwordResetRequestRateLimitKey, 4, 900, 300);
    if (($requestRateLimit['limited'] ?? false) === true) {
      setToast(
        'Too many OTP requests. Please wait ' . max(1, (int) ($requestRateLimit['retry_after'] ?? 0)) . ' seconds before trying again.',
        'danger',
        7000
      );
    } else {
      $challengeRole = null;
      $challengeEmail = null;
      $knownIdentity = $resetIdentity !== null;

      if (!checkLoginStatus($db1)) {
        $enteredEmail = escapeOutput($_POST['email']) ?? null;
        $requestedRole = escapeOutput($_POST['chosen_userRole']) ?? null;
        $roleMap = getRoleDatabaseMap((string) $requestedRole);

        $challengeRole = is_string($requestedRole) ? $requestedRole : '';
        $challengeEmail = is_string($enteredEmail) ? $enteredEmail : '';

        if (!validateEmail($enteredEmail)) {
          $emailValidationStatus = 'is-invalid';
          $emailHelpText = '<span class="text-danger d-flex align-items-center justify-content-center my-3">
                                <span class="material-symbols-outlined me-1">info</span>
                                Enter a valid registered email address.
                              </span>';
          setToast('Please enter a valid registered email address.', 'danger', 7000);
        } elseif ($roleMap === null) {
          setToast('Please choose the account type for password reset.', 'danger', 7000);
        } else {
          $resetRecord = fetchUserRecordByRoleAndLookup(
            $db1,
            $requestedRole,
            $roleMap['email_column'],
            $enteredEmail,
            true
          );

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
      } else {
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

        if (getSecondsPassed($lastOtpTimestamp) <= 60) {
          setToast('Please wait before requesting another OTP. Cooldown for 60 seconds.', 'warning', 7000);
        } else {
          $generatedOTP = random_int(100000, 999999);
          $currentAttemptForSendingPasswordChangeEmail = 0;
          $maxRetriesForSendingPasswordChangeEmail = 3;

          while ($currentAttemptForSendingPasswordChangeEmail < $maxRetriesForSendingPasswordChangeEmail) {
            try {
              if (
                sendPasswordResetOtp($resetIdentity['email'], $generatedOTP) &&
                updateOTPRequestTimestamp($db1, $userrole, $resetIdentity['usercode'], $currentTimestamp)
              ) {
                storePasswordResetChallenge(buildPasswordResetChallenge(
                  $resetIdentity['role'],
                  $resetIdentity['usercode'],
                  $resetIdentity['email'],
                  $generatedOTP,
                  true
                ));
                $_SESSION['changePasswordFormStatus'] = 'OTP_VERIFICATION_PENDING';
                clearRateLimit($passwordResetRequestRateLimitKey);

                $message = checkLoginStatus($db1)
                  ? 'OTP has been sent to your registered email address.'
                  : 'If the account details match our records, an OTP has been sent to the registered email address.';
                setToast($message, 'success', 7000);
                redirectTo('./?stage=verifyOTP', 0);
              }
            } catch (Exception $ex) {
              logAppError($db2, $resetIdentity['usercode'], getCurrentURL(), 'MAIL', 'Error occured while sending OTP Email: ' . $ex->getMessage());

              if ($currentAttemptForSendingPasswordChangeEmail >= $maxRetriesForSendingPasswordChangeEmail - 1) {
                setToast('Problem occurred while sending OTP Email. Contact Admin.', 'danger', 7000);
              }
            }

            $currentAttemptForSendingPasswordChangeEmail++;
            sleep(5);
          }
        }
      } elseif (is_string($challengeRole) && $challengeRole !== '' && is_string($challengeEmail) && $challengeEmail !== '') {
        storePasswordResetChallenge(buildPasswordResetChallenge(
          $challengeRole,
          null,
          $challengeEmail,
          random_int(100000, 999999),
          false
        ));
        $_SESSION['changePasswordFormStatus'] = 'OTP_VERIFICATION_PENDING';
        clearRateLimit($passwordResetRequestRateLimitKey);
        setToast('If the account details match our records, an OTP has been sent to the registered email address.', 'success', 7000);
        redirectTo('./?stage=verifyOTP', 0);
      }
    }
  } else {
    setToast('Page Reload Activity detected. Please avoid reloading the page.', 'danger', 7000);
  }
} elseif (isset($_POST['verifyOTPButton'])) {
  $enteredOTP = escapeOutput($_POST['OTP'] ?? null);
  $csrfToken  = escapeOutput($_POST['csrf_token']) ?? null;

  if (validateCsrfToken($csrfToken)) {
    unsetCsrfToken();

    $passwordResetChallenge = getPasswordResetChallenge();
    $verifyRateLimit = getRateLimitStatus($passwordResetVerifyRateLimitKey, 5, 600, 120);

    if (($verifyRateLimit['limited'] ?? false) === true) {
      setToast(
        'Too many OTP attempts. Please wait ' . max(1, (int) ($verifyRateLimit['retry_after'] ?? 0)) . ' seconds before trying again.',
        'danger',
        7000
      );
    } elseif ($passwordResetChallenge === null) {
      clearPasswordResetChallenge();
      setToast('Your reset session expired. Please request a new OTP.', 'warning', 7000);
      redirectTo('./?stage=requestOTP', 0);
    } elseif (isPasswordResetChallengeExpired($passwordResetChallenge)) {
      clearPasswordResetChallenge();
      setToast('Your reset code has expired. Please request a new OTP.', 'warning', 7000);
      redirectTo('./?stage=requestOTP', 0);
    } elseif ((int) ($passwordResetChallenge['attempts'] ?? 0) >= (int) ($passwordResetChallenge['max_attempts'] ?? 5)) {
      clearPasswordResetChallenge();
      setToast('Too many incorrect OTP attempts. Please request a new OTP.', 'danger', 7000);
      redirectTo('./?stage=requestOTP', 0);
    } elseif (
      !is_numeric($enteredOTP) ||
      !password_verify((string) $enteredOTP, (string) ($passwordResetChallenge['otp_hash'] ?? ''))
    ) {
      $passwordResetChallenge['attempts'] = (int) ($passwordResetChallenge['attempts'] ?? 0) + 1;
      storePasswordResetChallenge($passwordResetChallenge);
      $retryAfter = registerRateLimitFailure($passwordResetVerifyRateLimitKey, 5, 600, 120);

      if ((int) $passwordResetChallenge['attempts'] >= (int) ($passwordResetChallenge['max_attempts'] ?? 5)) {
        clearPasswordResetChallenge();
        setToast('Too many incorrect OTP attempts. Please request a new OTP.', 'danger', 7000);
        redirectTo('./?stage=requestOTP', 0);
      }

      $remainingAttempts = max(0, (int) ($passwordResetChallenge['max_attempts'] ?? 5) - (int) $passwordResetChallenge['attempts']);
      $message = 'Incorrect OTP entered. Please try again.';

      if ($retryAfter > 0) {
        $message .= ' Wait ' . $retryAfter . ' seconds before your next attempt.';
      }

      setToast($message, 'danger', 7000);
      $OTPValidationStatus = 'is-invalid';
      $OTPHelpText = '<span class="text-danger d-flex align-items-center justify-content-center my-3">
                          <span class="material-symbols-outlined me-1">info</span>
                          Incorrect OTP entered. Remaining attempts: ' . $remainingAttempts . '.
                        </span>';
    } else {
      clearRateLimit($passwordResetVerifyRateLimitKey);

      if (($passwordResetChallenge['known_identity'] ?? false) !== true || empty($passwordResetChallenge['usercode'])) {
        clearPasswordResetChallenge();
        setToast('Your reset session expired. Please request a new OTP.', 'warning', 7000);
        redirectTo('./?stage=requestOTP', 0);
      }

      $passwordResetChallenge['verified'] = true;
      $passwordResetChallenge['attempts'] = 0;
      $passwordResetChallenge['otp_expires_at'] = time() + 900;
      storePasswordResetChallenge($passwordResetChallenge);

      $_SESSION['changePasswordFormStatus'] = 'CHANGE_PASSWORD_PENDING';
      setToast('OTP verified successfully. You can now change your password.', 'success', 7000);
      redirectTo('./?stage=changePassword', 0);
    }
  } else {
    setToast('Page Reload Activity detected. Please avoid reloading the page.', 'danger', 7000);
  }
} elseif (isset($_POST['submitPasswordChanges'])) {
  $updatedNewPassword     = escapeOutput($_POST['new_password']) ?? null;
  $updatedConfirmPassword = escapeOutput($_POST['confirm_password']) ?? null;
  $csrfToken              = escapeOutput($_POST['csrf_token']) ?? null;

  if (validateCsrfToken($csrfToken)) {
    unsetCsrfToken();

    $passwordResetChallenge = getPasswordResetChallenge();
    $resetIdentity = getPasswordResetIdentity($db1, $userRecord ?? null);

    if (!validatePassword($updatedNewPassword) || !validatePassword($updatedConfirmPassword)) {
      setToast('Password does not meet the required criteria. Please try again.', 'danger', 7000);
      $newPasswordValidationStatus = 'is-invalid';
      $newPasswordHelpText = '<span class="text-danger d-flex align-items-center justify-content-center my-3">
                                  <span class="material-symbols-outlined me-1">info</span>
                                  Incorrect Password Entered!
                                </span>';
    } elseif (!checkForEquality($updatedNewPassword, $updatedConfirmPassword, 'strict')) {
      setToast('Passwords do not match. Please re-enter the same password.', 'danger', 7000);
      $confirmPasswordValidationStatus = 'is-invalid';
      $confirmPasswordHelpText = '<span class="text-danger d-flex align-items-center justify-content-center my-3">
                                      <span class="material-symbols-outlined me-1">info</span>
                                      Passwords do not match. Please re-enter the same password.
                                    </span>';
    } elseif (
      $passwordResetChallenge === null ||
      ($passwordResetChallenge['verified'] ?? false) !== true ||
      ($passwordResetChallenge['known_identity'] ?? false) !== true ||
      isPasswordResetChallengeExpired($passwordResetChallenge)
    ) {
      clearPasswordResetChallenge();
      setToast('Your reset session expired. Please request a new OTP.', 'warning', 7000);
      redirectTo('./?stage=requestOTP', 0);
    } elseif ($resetIdentity === null) {
      clearPasswordResetChallenge();
      setToast('Your reset session expired. Please request a new OTP.', 'warning', 7000);
      redirectTo('./?stage=requestOTP', 0);
    } 
    else {
      $roleMap = getRoleDatabaseMap($resetIdentity['role']);
      $hashedPassword = password_hash($updatedNewPassword, PASSWORD_DEFAULT);

      $updateUserPassword = $db1->prepare(
        "UPDATE {$roleMap['details_table']}
           SET {$roleMap['password_column']} = :updatedPassword
           WHERE {$roleMap['usercode_column']} = :usercode
           LIMIT 1"
      );

      if(checkForEquality($resetIdentity['role'], 'faculty', 'strict')) {
        $changePasswordUpdationStatus = $db1->prepare(
          "UPDATE {$roleMap['config_table']}
             SET {$roleMap['password_updated_column']} = :passwordUpdated
             WHERE {$roleMap['usercode_column']} = :usercode
             LIMIT 1"
        );
        $changePasswordUpdationStatus->bindValue(':passwordUpdated', 1, PDO::PARAM_INT);
        $changePasswordUpdationStatus->bindValue(':usercode', $resetIdentity['usercode'], PDO::PARAM_STR);
      }

      $updateUserPassword->bindValue(':updatedPassword', $hashedPassword, PDO::PARAM_STR);
      $updateUserPassword->bindValue(':usercode', $resetIdentity['usercode'], PDO::PARAM_STR);

      $currentAttemptForUpdatingUserPassword = 0;
      $maxRetriesForUpdatingUserPassword = 3;

      while ($currentAttemptForUpdatingUserPassword < $maxRetriesForUpdatingUserPassword) {
        try {
          $db1->beginTransaction();

          if (checkForEquality($resetIdentity['role'], 'faculty', 'strict') 
                &&
              checkForEquality($resetIdentity['password_updated_column'], 0, 'strict')) {
            $changePasswordUpdationStatus->execute();
          }
          
          $updateUserPassword->execute();

          $db1->commit();

          clearPasswordResetChallenge();
          clearRateLimit($passwordResetVerifyRateLimitKey);

          // Queue BEFORE any redirect so it runs for both logged-in and logged-out
          queuePasswordResetSuccessNotification($db2, $resetIdentity['role'], $resetIdentity['record']);

          if (!checkLoginStatus($db1)) {
            setToast('Your password has been updated successfully. You can now sign in.', 'success', 7000);
            redirectTo('../login/', 0);
          }

          setToast('Your password has been updated successfully.', 'success', 7000);
          redirectTo('./?stage=requestOTP', 0);

          break;
        } 
        catch (PDOException $ex) {
          if($db1->inTransaction()) $db1->rollBack();

          if (!isRetryablePdoException($ex)) {
            setToast('Error occurred while updating your password. Contact Admin.', 'danger', 7000);
            logAppError($db2, $resetIdentity['usercode'], getCurrentURL(), 'DATABASE', 'Error occured while updating user password: ' . $ex->getMessage());
            break;
          }
        }

        $currentAttemptForUpdatingUserPassword++;
        sleep(5);
      }

      if ($currentAttemptForUpdatingUserPassword >= $maxRetriesForUpdatingUserPassword) {
        logAppError($db2, $resetIdentity['usercode'], getCurrentURL(), 'DATABASE', 'Max retries reached while updating user password.');
      }
    }
  } else {
    setToast('Page Reload Activity detected. Please avoid reloading the page.', 'danger', 7000);
  }
}
?>

<?php // Headers 
$page_title = "Change Password | careerinstitute.co.in";

require_once '../components/header.php';

$passwordResetBackUrl = checkForEquality(checkLoginStatus($db1), true, 'strict') ? '../dashboard/' : '../login/';
$passwordResetBackLabel = checkForEquality(checkLoginStatus($db1), true, 'strict') ? 'Dashboard' : 'Login';
if (checkForEquality(checkLoginStatus($db1), true, 'strict')) {
  $breadcrumb_url_1 = '../dashboard/';
  $breadcrumb_title_1 = 'Dashboard';
} elseif (checkForEquality(checkLoginStatus($db1), false, 'strict')) {
  $breadcrumb_url_1 = '../login/';
  $breadcrumb_title_1 = 'Login';
}

$breadcrumb_url_active = './';
$breadcrumb_title_active = 'Change Password';

require_once '../components/breadcrumb.php';
?>

<?php if (checkForEquality($_SESSION['changePasswordFormStatus'], 'OTP_REQUEST_PENDING', 'strict')): ?>
  <?php if (checkForEquality(checkLoginStatus($db1), true, 'strict')): // User Logged In 
  ?>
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
                Request an OTP on <?= escapeOutput($_SESSION['email'] ?? '') ?>
              </button>

              <input type="hidden"
                name="csrf_token"
                value="<?php echo htmlspecialchars(generateCsrfToken()); ?>">
            </form>
            <p class="text-center text-body-secondary mb-0">
              Back to <a href="<?php echo escapeOutput($passwordResetBackUrl); ?>"><?php echo escapeOutput($passwordResetBackLabel); ?></a>.
            </p>
          </div>
        </div>
      </div>
    </section>

  <?php else: // User Logged Out 
  ?>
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
                value="<?php echo htmlspecialchars(generateCsrfToken()); ?>">
            </form>
            <p class="text-center text-body-secondary mb-0">
              Back to <a href="<?php echo escapeOutput($passwordResetBackUrl); ?>"><?php echo escapeOutput($passwordResetBackLabel); ?></a>.
            </p>
          </div>
        </div>
      </div>
    </section>
  <?php endif; ?>

<?php elseif (checkForEquality($_SESSION['changePasswordFormStatus'], 'OTP_VERIFICATION_PENDING', 'strict')): ?>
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
                  <input type="text"
                    inputmode="numeric"
                    maxlength="1"
                    id="otp_<?= $i ?>"
                    class="form-control border border-primary focus-ring focus-ring-primary text-center fw-bold fs-4 otp-digit <?php echo ($i === 1 ? ($OTPValidationStatus ?? '') : ''); ?>"
                    style="width:58px; height:58px;"
                    autocomplete="off"
                    pattern="[0-9]">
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
              value="<?php echo htmlspecialchars(generateCsrfToken()); ?>">
          </form>
          <p class="text-center text-body-secondary mb-0">
            Back to <a href="<?php echo escapeOutput($passwordResetBackUrl); ?>"><?php echo escapeOutput($passwordResetBackLabel); ?></a>.
          </p>
        </div>
      </div>
    </div>
  </section>

<?php elseif (checkForEquality($_SESSION['changePasswordFormStatus'], 'CHANGE_PASSWORD_PENDING', 'strict')): ?>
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
              value="<?php echo htmlspecialchars(generateCsrfToken()); ?>">
          </form>
          <p class="text-center text-body-secondary mb-0">
            Back to <a href="<?php echo escapeOutput($passwordResetBackUrl); ?>"><?php echo escapeOutput($passwordResetBackLabel); ?></a>.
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

<?php require_once '../components/footer.php'; ?>