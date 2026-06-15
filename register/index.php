<?php
  require __DIR__ . '/../bootstrap.php';

  $bootstrapData = bootstrapAccounts([
    'guest_only' => true
  ]);

  extract($bootstrapData, EXTR_OVERWRITE);
?>

<?php // Backend for Student Registration
  $registrationSuccessData = null;

  function getRegistrationRequestIpAddress(): string {
    $ipAddress = null;

    if (!empty($_SERVER['HTTP_CF_CONNECTING_IP']))
      $ipAddress = (string) $_SERVER['HTTP_CF_CONNECTING_IP'];
    elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR']))
      $ipAddress = trim(explode(',', (string) $_SERVER['HTTP_X_FORWARDED_FOR'])[0]);
    else
      $ipAddress = (string) ($_SERVER['REMOTE_ADDR'] ?? '');

    return filter_var($ipAddress, FILTER_VALIDATE_IP) ? $ipAddress : 'Unknown';
  }

  function getApprovalRegistrationRateLimitStatus(PDO $db, string $ipAddress, int $maxIpRequests = 5, int $ipWindowSeconds = 3600): array {
    if ($ipAddress === 'Unknown') {
      return [
        'limited'     => false,
        'reason'      => null,
        'retry_after' => 0,
      ];
    }

    try {
      $ipWindowSeconds = max(60, $ipWindowSeconds);

      $STMT_countRecentIpRequests = 'SELECT COUNT(*) AS recentRequestCount,
                                            UNIX_TIMESTAMP(MIN(approval_rate_limiting_timestamp)) AS oldestRequestTimestamp
                                    FROM approval_users
                                    WHERE approval_IP_address = :approval_IP_address
                                      AND approval_rate_limiting_timestamp >= DATE_SUB(NOW(), INTERVAL ' . (int) $ipWindowSeconds . ' SECOND)';

      $countRecentIpRequests = $db->prepare($STMT_countRecentIpRequests);
      $countRecentIpRequests->bindValue(':approval_IP_address', $ipAddress, PDO::PARAM_STR);
      $countRecentIpRequests->execute();

      $rateLimitRecord    = $countRecentIpRequests->fetch(PDO::FETCH_ASSOC) ?: [];
      $recentRequestCount = (int) ($rateLimitRecord['recentRequestCount'] ?? 0);

      if ($recentRequestCount >= $maxIpRequests) {
        $oldestRequestTimestamp = (int) ($rateLimitRecord['oldestRequestTimestamp'] ?? time());
        $retryAfter = max(1, ($oldestRequestTimestamp + $ipWindowSeconds) - time());

        return [
          'limited'     => true,
          'reason'      => 'ip',
          'retry_after' => $retryAfter,
        ];
      }
    }
    catch (PDOException) {
      return [
        'limited'     => false,
        'reason'      => null,
        'retry_after' => 0,
      ];
    }

    return [
      'limited'     => false,
      'reason'      => null,
      'retry_after' => 0,
    ];
  }

  if (isset($_POST['registerStudentBtn'])) {
    $enteredEmail             = normalizeInput($_POST['email'] ?? null);
    $enteredNewPassword       = readPasswordInput($_POST['new_password'] ?? null);
    $enteredName              = normalizeInput($_POST['student_name'] ?? null);
    $enteredFatherName        = normalizeInput($_POST['father_name'] ?? null);
    $enteredBatch             = normalizeInput($_POST['batchSelect'] ?? null);
    $enteredConfirmPassword   = readPasswordInput($_POST['confirm_password'] ?? null);
    $optForEmailCommunication = isset($_POST['optForEmailCommunication']) ? 1 : 0;
    $csrfToken                = normalizeInput($_POST['csrf_token'] ?? null);
    $registrationIpAddress    = (string) (getUserLoginEnvironment()['ip_address'] ?? 'Unknown');
    $registrationRateLimitKey = 'accounts_student_registration';
    $registrationRateLimitIdentity = buildRequestRateLimitIdentity($registrationRateLimitKey);

    if (validateCsrfToken($csrfToken)) {
      unsetCsrfToken();

      if (isset($_POST['agreeTermsAndConditions'])) {
        $registrationRateLimitStatus = getDatabaseRateLimitStatus($db2, $registrationRateLimitKey, $registrationRateLimitIdentity, 5, 3600, 1800);

        if (($registrationRateLimitStatus['limited'] ?? false) === true) {
          $retryAfter        = max(1, (int) ($registrationRateLimitStatus['retry_after'] ?? 0));
          $retryAfterMinutes = max(1, (int) ceil($retryAfter / 60));

          setToast('Too many registration requests were submitted from this device or network. Please wait about ' . $retryAfterMinutes . ' minutes before trying again.', 'danger', 7000);

          $emailValidationStatus = 'is-invalid';
          $emailHelpText         = '<span class="text-danger d-flex align-items-center justify-content-center my-3">
                                      <span class="material-symbols-outlined me-1">info</span>
                                      Too many recent registration requests from this device or network.
                                    </span>';
        }
        else {
          registerDatabaseRateLimitFailure($db2, $registrationRateLimitKey, $registrationRateLimitIdentity, 5, 3600, 1800);
        }

        if (($registrationRateLimitStatus['limited'] ?? false) !== true
              &&
            validateEmail($enteredEmail)
              &&
            validatePassword($enteredNewPassword)
              &&
            validatePassword($enteredConfirmPassword)
              &&
            checkForEquality($enteredNewPassword, $enteredConfirmPassword, 'strict')) {
          if (!checkUserRecord($db1, 'approval_users',  ['approval_email' => $enteredEmail])
                &&
                  !checkUserRecord($db1, 'student_details', ['student_email'   => $enteredEmail])) {

            if (checkForEquality($enteredNewPassword, $enteredConfirmPassword, 'strict')) {
              $hashedPassword    = password_hash($enteredNewPassword, PASSWORD_DEFAULT);
              $approvalTimestamp = getCurrentTimestamp();
              $generatedCode     = generateReferenceCode();

              $currentAttempt = 0;
              $maxRetries     = 3;

              while ($currentAttempt < $maxRetries) {
                try {
                  $STMT_logApprovalUser = 'INSERT INTO approval_users
                                            (approval_email, approval_password, approval_code, approval_name, approval_father_name, approval_batch_details, approval_IP_address, approval_timestamp)
                                          VALUES
                                            (:approval_email, :approval_password, :approval_code, :approval_name, :approval_father_name, :approval_batch_details, :approval_IP_address, :approval_timestamp)';
                  $logApprovalUser = $db1->prepare($STMT_logApprovalUser);
                  $logApprovalUser->bindValue(':approval_email',          $enteredEmail,         PDO::PARAM_STR);
                  $logApprovalUser->bindValue(':approval_password',       $hashedPassword,       PDO::PARAM_STR);
                  $logApprovalUser->bindValue(':approval_code',           $generatedCode,        PDO::PARAM_STR);
                  $logApprovalUser->bindValue(':approval_name',           $enteredName,          PDO::PARAM_STR);
                  $logApprovalUser->bindValue(':approval_father_name',    $enteredFatherName,    PDO::PARAM_STR);
                  $logApprovalUser->bindValue(':approval_batch_details',  $enteredBatch,         PDO::PARAM_STR);
                  $logApprovalUser->bindValue(':approval_IP_address',     $registrationIpAddress,PDO::PARAM_STR);
                  $logApprovalUser->bindValue(':approval_timestamp',      $approvalTimestamp,    PDO::PARAM_STR);
                  $logApprovalUser->execute();
                  break;
                }
                catch (PDOException $ex) {
                  if (!isRetryablePdoException($ex)) {
                    setToast('Error occurred while Registering User. Contact Admin.', 'danger', 7000);
                    logAppError($db2, null, getCurrentURL(), 'DATABASE', 'Error occurred while Registering Student: ' . $ex->getMessage());
                    exit;
                  }

                  $currentAttempt++;
                  sleep(5);
                }
              }
              if ($currentAttempt >= $maxRetries) {
                setToast('Error occurred while Registering User. Contact Admin.', 'danger', 7000);
                exit;
              }

              $displayEmail        = escapeOutput($enteredEmail);
              $displayGeneratedCode = escapeOutput($generatedCode);

              $mail = createConfiguredMailer();
              $mail->addAddress($enteredEmail);
              $mail->isHTML(true);
              $mail->Subject = 'Account Creation Successful | Career Institute';
              $mail->Body    = '
                <!DOCTYPE html>
                <html lang="en">
                <head>
                  <meta charset="UTF-8">
                  <title>Account Activation</title>
                </head>
                <body style="margin:0; padding:0; background-color:#f4f4f4;">
                  <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%"
                        style="border-collapse:collapse; background-color:#f4f4f4;">
                    <tr>
                      <td align="center" style="padding:20px 10px;">
                        <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%"
                              style="max-width:600px; border-collapse:collapse; background-color:#ffffff;">

                          <tr>
                            <td align="center" style="background-color:#007BFF; padding:20px;">
                              <h1 style="margin:0; font-family:Arial, sans-serif; font-size:24px; line-height:1.4; color:#ffffff;">
                                Career Institute
                              </h1>
                            </td>
                          </tr>

                          <tr>
                            <td style="padding:25px 25px 10px 25px; font-family:Arial, sans-serif; color:#333333;">
                              <h2 style="margin:0 0 15px 0; font-size:20px; color:#007BFF; line-height:1.4;">
                                Welcome, ' . $displayEmail . '!
                              </h2>
                              <p style="margin:0 0 12px 0; font-size:14px; line-height:1.6;">
                                Thank you for creating an account with Career Institute.
                              </p>
                              <p style="margin:0 0 12px 0; font-size:14px; line-height:1.6;">
                                To activate your account, please reach out to us at the office and provide the activation code below.
                              </p>
                            </td>
                          </tr>

                          <tr>
                            <td align="center" style="padding:10px 25px 20px 25px;">
                              <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                  <td align="center" bgcolor="#007BFF" style="border-radius:4px;">
                                    <span style="display:inline-block;
                                                padding:10px 24px;
                                                font-family:Arial, sans-serif;
                                                font-size:14px;
                                                font-weight:bold;
                                                color:#ffffff;
                                                border-radius:4px;">
                                      ' . $displayGeneratedCode . '
                                    </span>
                                  </td>
                                </tr>
                              </table>
                            </td>
                          </tr>

                          <tr>
                            <td style="padding:0 25px 20px 25px; font-family:Arial, sans-serif; color:#333333;">
                              <p style="margin:0 0 12px 0; font-size:14px; line-height:1.6;">
                                If you did not create an account with Career Institute, you can safely ignore this email.
                                If you have any concerns, please contact us at
                                <a href="mailto:careerinstitutepatna@gmail.com" style="color:#007BFF; text-decoration:none;">
                                  careerinstitutepatna@gmail.com
                                </a>
                                or visit our
                                <a href="https://careerinstitute.co.in/contactUs/"
                                  style="color:#007BFF; text-decoration:none;">Contact Us</a> page.
                              </p>
                            </td>
                          </tr>

                          <tr>
                            <td style="padding:0 25px 25px 25px; font-family:Arial, sans-serif; color:#333333;">
                              <p style="margin:0 0 4px 0; font-size:14px; line-height:1.6;">Best regards,</p>
                              <p style="margin:0 0 4px 0; font-size:14px; line-height:1.6;"><strong>The Career Institute Team</strong></p>
                              <p style="margin:0; font-size:13px; line-height:1.6;"><em>Your Future, Our Commitment.</em></p>
                            </td>
                          </tr>

                          <tr>
                            <td align="center" style="background-color:#f4f4f4; padding:15px 20px;
                                        font-family:Arial, sans-serif; color:#888888;">
                              <p style="margin:0 0 6px 0; font-size:11px; line-height:1.6;">
                                You are receiving this email because your email address was used to create an account at
                                <a href="https://careerinstitute.co.in" style="color:#007BFF; text-decoration:none;">Career Institute</a>.
                              </p>
                              <p style="margin:0; font-size:11px; line-height:1.6;">
                                K-180 Shashi Complex (2nd Floor), Kali Mandir Road, Kankarbagh, Patna 800020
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
              $mail->AltBody = "Welcome to Career Institute!\n\nYour account creation request was submitted successfully.\nReference code: " . $generatedCode . "\n\nPlease keep this code for the approval process.";

              $activationEmailSent = false;
              $emailAttempt        = 0;
              $maxEmailRetries     = 3;

              while ($emailAttempt < $maxEmailRetries) {
                try {
                  if ($mail->send()) {
                    $activationEmailSent = true;
                    break;
                  }
                }
                catch (Exception $ex) {
                  if (!isRetryableSmtpFailure($mail)) {
                    logAppError($db2, null, getCurrentURL(), 'MAIL', 'Error occurred while Sending Activation Mail: ' . $mail->ErrorInfo);
                    break;
                  }
                }
                $emailAttempt++;
                sleep(5);
              }

              $registrationSuccessData = [
                'email'          => $enteredEmail,
                'name'           => $enteredName,
                'batch'          => $enteredBatch,
                'generated_code' => $generatedCode,
                'created_at'     => $approvalTimestamp, // display-only, never written to DB
                'email_sent'     => $activationEmailSent,
              ];

              if ($activationEmailSent) {
                setToast('Account Details Submitted Successfully. Waiting for Approval from Admin.', 'success', 15000);
              } else {
                setToast('Account Details Submitted Successfully. Keep the displayed code safely.', 'warning', 15000);
              }
            }
            else {
              setToast('New Password and Confirm Password do not match.', 'danger', 7000);

              $newPasswordValidationStatus     = 'is-invalid';
              $confirmPasswordValidationStatus = 'is-invalid';
              $newPasswordHelpText             = '<span class="text-danger d-flex align-items-center justify-content-center my-3">
                                                    <span class="material-symbols-outlined me-1">info</span>
                                                    Entered Passwords do not match. Please enter the details carefully!
                                                  </span>';
              $confirmPasswordHelpText         = '<span class="text-danger d-flex align-items-center justify-content-center my-3">
                                                    <span class="material-symbols-outlined me-1">info</span>
                                                    Entered Passwords do not match. Please enter the details carefully!
                                                  </span>';
            }
          }
          else {
            if (checkUserRecord($db1, 'approval_users', ['approval_email' => $enteredEmail])) {
              setToast('This E-mail was recently used for account creation. Try another one.', 'danger', 7000);

              $emailValidationStatus = 'is-invalid';
              $emailHelpText         = '<span class="text-danger d-flex align-items-center justify-content-center my-3">
                                          <span class="material-symbols-outlined me-1">info</span>
                                          This E-mail was recently used for account creation. Contact Office.
                                        </span>';
            }
            elseif (checkUserRecord($db1, 'student_details', ['student_email' => $enteredEmail])) {
              setToast('The E-mail entered is already associated with another account. Try another one.', 'danger', 7000);

              $emailValidationStatus = 'is-invalid';
              $emailHelpText         = '<span class="text-danger d-flex align-items-center justify-content-center my-3">
                                          <span class="material-symbols-outlined me-1">info</span>
                                          The E-mail entered is already associated with another account. Try another one.
                                        </span>';
            }
          }
        }
        else {
          setToast('One or more Input Fields were wrongly filled.', 'danger', 7000);

          if (!validateEmail($enteredEmail)) {
            $emailValidationStatus = 'is-invalid';
            $emailHelpText         = '<span class="text-danger d-flex align-items-center justify-content-center my-3">
                                        <span class="material-symbols-outlined me-1">info</span>
                                        E-Mail entered is not valid.
                                      </span>';
          }
          elseif (!validatePassword($enteredNewPassword) && !validatePassword($enteredConfirmPassword)) {
            $newPasswordValidationStatus     = 'is-invalid';
            $confirmPasswordValidationStatus = 'is-invalid';
            $newPasswordHelpText             = '<span class="text-danger d-flex align-items-center justify-content-center my-3">
                                                  <span class="material-symbols-outlined me-1">info</span>
                                                  Password must be at least 8 characters with 1 symbol and 1 numeral.
                                                </span>';
            $confirmPasswordHelpText         = $newPasswordHelpText;
          }
          elseif (!validatePassword($enteredNewPassword)) {
            $newPasswordValidationStatus = 'is-invalid';
            $newPasswordHelpText         = '<span class="text-danger d-flex align-items-center justify-content-center my-3">
                                              <span class="material-symbols-outlined me-1">info</span>
                                              Password must be at least 8 characters with 1 symbol and 1 numeral.
                                            </span>';
          }
          elseif (!validatePassword($enteredConfirmPassword)) {
            $confirmPasswordValidationStatus = 'is-invalid';
            $confirmPasswordHelpText         = '<span class="text-danger d-flex align-items-center justify-content-center my-3">
                                                  <span class="material-symbols-outlined me-1">info</span>
                                                  Password must be at least 8 characters with 1 symbol and 1 numeral.
                                                </span>';
          }
          elseif (!checkForEquality($enteredNewPassword, $enteredConfirmPassword, 'strict')) {
            $newPasswordValidationStatus     = 'is-invalid';
            $confirmPasswordValidationStatus = 'is-invalid';
            $newPasswordHelpText             = '<span class="text-danger d-flex align-items-center justify-content-center my-3">
                                                  <span class="material-symbols-outlined me-1">info</span>
                                                  Entered Passwords do not match. Please enter the details carefully!
                                                </span>';
            $confirmPasswordHelpText         = $newPasswordHelpText;
          }
        }
      }
      else {
        setToast('Agree to Terms and Conditions before proceeding ahead.', 'danger', 7000);

        $agreeTermsAndConditionsValidationStatus = 'is-invalid';
        $agreeTermsAndConditionsHelpText         = '<span class="text-danger d-flex align-items-center justify-content-center my-3">
                                                      <span class="material-symbols-outlined me-1">info</span>
                                                      Accept to Terms and Conditions before proceeding.
                                                    </span>';
      }
    }
    else setToast('Page Reload Activity detected. Please avoid reloading the page.', 'danger', 7000);
  }
?>

<?php // Headers
  $page_title = "Register | careerinstitute.co.in";

  require_once '../components/header.php';
?>

<section>
  <div class="container d-flex flex-column">
    <div class="row gx-0 align-items-between justify-content-center">
      <div class="col-12 col-lg-9 px-0 px-lg-8 py-8">

        <p class="display-4 fw-bold text-center">Register</p>
        <p class="text-lead mb-5 text-center text-body-secondary">
          Create your student account to access classes, materials, and your dashboard.
        </p>

        <?php if (is_array($registrationSuccessData)): ?>
          <?php
            $displayName      = escapeOutput($registrationSuccessData['name']           ?? 'Student');
            $displayEmail     = escapeOutput($registrationSuccessData['email']          ?? '');
            $displayCode      = escapeOutput($registrationSuccessData['generated_code'] ?? '');
            $displayCreatedAt = escapeOutput($registrationSuccessData['created_at']     ?? getCurrentTimestamp());
            $displayBatch     = escapeOutput(prettyPrintClassCode($registrationSuccessData['batch'] ?? ''));
            $emailSent        = (bool) ($registrationSuccessData['email_sent']          ?? false);
          ?>

          <div class="card border shadow-lg mb-5">
            <div class="card-header py-3 text-center">
              <span class="badge bg-success-subtle text-success rounded-pill px-4 py-2 mb-3">
                Request Submitted
              </span>
              <h2 class="h3 fw-bold mb-1">Account Creation Request Received</h2>
              <small class="text-body-secondary">
                Your details were saved successfully and are now waiting for admin approval.
              </small>
            </div>
            <div class="card-body p-6 p-md-8">
              <div class="row g-4 align-items-start">
                <div class="col-12 col-md-5">
                  <p class="text-uppercase small text-body-secondary fw-bold mb-2">Reference Code</p>
                  <p class="display-5 fw-bold text-primary mb-3"><?php echo $displayCode; ?></p>
                  <p class="text-body-secondary mb-0">
                    Keep this code safe. You need it during the approval process.
                  </p>
                </div>
                <div class="col-12 col-md-7">
                  <div class="border rounded-3 p-4 bg-light">
                    <p class="fw-semibold mb-2">Submitted Details</p>
                    <p class="mb-1"><span class="text-body-secondary">Name:</span> <?php echo $displayName; ?></p>
                    <p class="mb-1"><span class="text-body-secondary">Email:</span> <?php echo $displayEmail; ?></p>
                    <p class="mb-1"><span class="text-body-secondary">Batch:</span> <?php echo $displayBatch; ?></p>
                    <p class="mb-0"><span class="text-body-secondary">Submitted:</span> <?php echo $displayCreatedAt; ?></p>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div class="card border shadow-sm mb-7">
            <div class="card-header py-3">
              <h3 class="h4 fw-semibold mb-0">Next Instructions</h3>
            </div>
            <div class="card-body p-6">
              <p class="mb-3">
                <span class="text-success d-flex align-items-start justify-content-center my-3">
                  <span class="material-symbols-outlined me-1 mt-1">info</span>
                  Use this reference code to track your request and communicate with the admin.
                </span>
              </p>
              <p class="mt-5 mb-0 fs-sm text-uppercase text-body-secondary text-center">
                <?php echo $emailSent
                  ? 'You created an account with Career Institute.'
                  : 'The confirmation email could not be sent right now, but your request was saved successfully.'; ?>
              </p>
            </div>
          </div>

          <div class="d-flex flex-column flex-sm-row gap-3 justify-content-center">
            <a class="btn btn-outline-primary rounded-pill px-5" href="./">Back to Register</a>
          </div>

        <?php else: ?>
          <form class="my-4 d-flex flex-column gap-4" method="POST" action="./">
            <div class="card border shadow-lg">
              <div class="card-header pt-3">
                <h4 class="mb-0 fw-semibold">Basic Details</h4>
                <small class="text-body-secondary">Your personal and academic information</small>
              </div>

              <div class="card-body p-7">

                <div class="row g-3 mb-3">

                  <div class="col-12 col-md-6">
                    <div class="form-floating">
                      <input class="form-control <?php echo $studentNameValidationStatus ?? null; ?>"
                            id="student_name"
                            type="text"
                            name="student_name"
                            placeholder=" "
                            required>
                      <label for="student_name">Student Name <span class="text-danger">*</span></label>
                    </div>
                    <div class="form-text"><?php echo $studentNameHelpText ?? ''; ?></div>
                  </div>

                  <div class="col-12 col-md-6">
                    <div class="form-floating">
                      <input class="form-control <?php echo $fatherNameValidationStatus ?? null; ?>"
                            id="father_name"
                            type="text"
                            name="father_name"
                            placeholder=" "
                            required>
                      <label for="father_name">Father Name <span class="text-danger">*</span></label>
                    </div>
                    <div class="form-text"><?php echo $fatherNameHelpText ?? ''; ?></div>
                  </div>

                </div>

                <div class="row g-3">

                  <div class="col-12 col-md-6">

                    <div class="form-floating mb-3">
                      <select class="form-select" id="boardSelect" name="boardSelect" required>
                        <option value="" disabled selected></option>
                        <option value="CBSE">CBSE</option>
                        <option value="BSEB">BSEB</option>
                        <option value="ICSE">ICSE</option>
                      </select>
                      <label for="boardSelect">Board of Education <span class="text-danger">*</span></label>
                    </div>

                    <div class="form-floating">
                      <select class="form-select <?php echo $studentBatchValidationStatus ?? null; ?>"
                              id="batchSelect"
                              name="batchSelect"
                              required
                              disabled>
                        <option value="" disabled selected></option>
                        <?php
                          $array_batchlist = retrieveActiveBatchlist($db2);
                          $batches = json_decode($array_batchlist["value"], true);
                          $batches = array_values($batches);

                          foreach ($batches as $code) {
                            $pretty = prettyPrintClassCode($code);
                            foreach (['CBSE', 'BSEB', 'ICSE'] as $board) {
                              if (str_contains($code, $board)) {
                                echo '<option value="' . htmlspecialchars($code, ENT_QUOTES, 'UTF-8') . '" data-board="' . $board . '" style="display:none">'
                                    . htmlspecialchars($pretty, ENT_QUOTES, 'UTF-8') . '</option>';
                                break;
                              }
                            }
                          }
                        ?>
                      </select>
                      <label for="batchSelect">Select Batch <span class="text-danger">*</span></label>
                    </div>

                    <div class="form-text"><?php echo $studentBatchHelpText ?? ''; ?></div>

                  </div>

                  <div class="col-12 col-md-6">
                    <div class="form-floating">
                      <input class="form-control <?php echo $emailValidationStatus ?? null; ?>"
                            id="email"
                            type="email"
                            name="email"
                            placeholder=" "
                            required>
                      <label for="email">Email Address <span class="text-danger">*</span></label>
                    </div>
                    <div class="form-text"><?php echo $emailHelpText ?? ''; ?></div>
                  </div>

                </div>

              </div>
            </div>

            <div class="card border shadow-lg mb-3">
              <div class="card-header py-3">
                <h3 class="mb-0 fw-semibold">Account Credentials</h3>
                <small class="text-body-secondary">Set a secure password for your account</small>
              </div>

              <div class="card-body p-7">

                <div class="row g-3 mb-3">

                  <div class="col-12 mb-3">
                    <div class="form-floating position-relative">
                      
                      <input class="form-control pe-5 <?php echo $newPasswordValidationStatus ?? null; ?>"
                            id="new_password"
                            type="password"
                            name="new_password"
                            placeholder=" "
                            required>

                      <label for="new_password">Password <span class="text-danger">*</span></label>

                      <button type="button"
                              class="btn position-absolute top-50 end-0 translate-middle-y me-2 p-0 border-0 bg-transparent"
                              onclick="togglePassword('new_password', this)">
                        
                        <svg width="20" height="20" fill="currentColor" viewBox="0 0 16 16">
                          <path class="eye-open" d="M16 8s-3-5.5-8-5.5S0 8 0 8s3 5.5 8 5.5S16 8 16 8zM8 13c-3.314 0-6-3-6-5s2.686-5 6-5 6 3 6 5-2.686 5-6 5z"/>
                          <path class="eye-open" d="M8 5a3 3 0 100 6 3 3 0 000-6z"/>
                          <path class="eye-closed d-none" d="M13.359 11.238C14.742 10.06 16 8 16 8s-3-5.5-8-5.5c-1.28 0-2.47.29-3.536.77l1.53 1.53A3 3 0 018 5a3 3 0 013 3c0 .343-.058.672-.165.978l2.524 2.23zM2.454 1.146l12.4 12.4-.708.708-2.078-2.078C10.978 12.68 9.54 13.5 8 13.5 3 13.5 0 8 0 8s1.273-2.338 3.361-3.738L1.746 1.854l.708-.708z"/>
                        </svg>

                      </button>

                    </div>

                    <div class="form-text">
                      <?php echo $newPasswordHelpText ?? 'Min. 8 characters with 1 symbol and 1 numeral.'; ?>
                    </div>
                  </div>

                  <div class="col-12 mb-3">
                    <div class="form-floating position-relative">
                      
                      <input class="form-control pe-5 <?php echo $confirmPasswordValidationStatus ?? null; ?>"
                            id="confirm_password"
                            type="password"
                            name="confirm_password"
                            placeholder=" "
                            required>

                      <label for="confirm_password">Confirm Password <span class="text-danger">*</span></label>

                      <button type="button"
                              class="btn position-absolute top-50 end-0 translate-middle-y me-2 p-0 border-0 bg-transparent"
                              onclick="togglePassword('confirm_password', this)">
                        
                        <svg width="20" height="20" fill="currentColor" viewBox="0 0 16 16">
                          <path class="eye-open" d="M16 8s-3-5.5-8-5.5S0 8 0 8s3 5.5 8 5.5S16 8 16 8zM8 13c-3.314 0-6-3-6-5s2.686-5 6-5 6 3 6 5-2.686 5-6 5z"/>
                          <path class="eye-open" d="M8 5a3 3 0 100 6 3 3 0 000-6z"/>
                          <path class="eye-closed d-none" d="M13.359 11.238C14.742 10.06 16 8 16 8s-3-5.5-8-5.5c-1.28 0-2.47.29-3.536.77l1.53 1.53A3 3 0 018 5a3 3 0 013 3c0 .343-.058.672-.165.978l2.524 2.23zM2.454 1.146l12.4 12.4-.708.708-2.078-2.078C10.978 12.68 9.54 13.5 8 13.5 3 13.5 0 8 0 8s1.273-2.338 3.361-3.738L1.746 1.854l.708-.708z"/>
                        </svg>

                      </button>

                    </div>

                    <div class="form-text">
                      <?php echo $confirmPasswordHelpText ?? 'Re-enter your password for verification.'; ?>
                    </div>
                  </div>

                </div>

                <div class="row g-3">
                  <div class="col-12">
                    <div class="d-flex align-items-start gap-2">
                      <input class="form-check-input mt-1 <?php echo $agreeTermsAndConditionsValidationStatus ?? null; ?>"
                            type="checkbox"
                            name="agreeTermsAndConditions"
                            id="agreeTermsAndConditions"
                            checked
                            required>
                      <label class="form-check-label" for="agreeTermsAndConditions">
                        Agree to <a href="https://careerinstitute.co.in/terms&Service/">Terms and Conditions</a>.
                      </label>
                    </div>
                    <div class="form-text"><?php echo $agreeTermsAndConditionsHelpText ?? null; ?></div>
                  </div>
                </div>

                <input type="hidden"
                      name="csrf_token"
                      value="<?php echo htmlspecialchars(generateCsrfToken(), ENT_QUOTES, 'UTF-8'); ?>">

              </div>
            </div>

            <button class="btn btn-primary rounded-pill w-100" name="registerStudentBtn" type="submit">
              Register as Student
            </button>

          </form>

          <p class="text-center text-body-secondary mb-2">
            Already have an account? <a href="../login/">Login</a>.
          </p>
        <?php endif; ?>

      </div>
    </div>
  </div>
</section>

<script type="text/javascript">
  function togglePassword(fieldId, btn) {
    const input     = document.getElementById(fieldId);
    const eyeOpen   = btn.querySelector('.eye-open');
    const eyeClosed = btn.querySelector('.eye-closed');

    if (input.type === 'password') {
      input.type = 'text';
      eyeOpen.classList.add('d-none');
      eyeClosed.classList.remove('d-none');
    } else {
      input.type = 'password';
      eyeOpen.classList.remove('d-none');
      eyeClosed.classList.add('d-none');
    }
  }

  const boardSelect = document.getElementById('boardSelect');
  if (boardSelect) {
    boardSelect.addEventListener('change', function () {
      const board       = this.value;
      const batchSelect = document.getElementById('batchSelect');
      const options     = batchSelect.querySelectorAll('option[data-board]');

      batchSelect.value = '';
      options.forEach(function (opt) {
        const matches  = opt.dataset.board === board;
        opt.style.display = matches ? '' : 'none';
        opt.disabled      = !matches;
      });

      batchSelect.disabled = ![...options].some(function (o) { return o.dataset.board === board; });
    });
  }
</script>

<?php require_once '../components/footer.php'; ?>
