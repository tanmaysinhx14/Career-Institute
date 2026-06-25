<?php
  require __DIR__ . '/../bootstrap.php';

  $bootstrapData = bootstrapAccounts(options: ['guest_only' => true]);

  extract(array: $bootstrapData);
?>

<?php // Backend for Student Registration
  $registrationSuccessData = null;

  /**
   * @param string $enteredEmail
   * @param string $enteredNewPassword
   * @param string $enteredConfirmPassword
   * @param PDO|null $db2
   * @param string $enteredBatch
   * @param string $enteredName
   * @param string $enteredFatherName
   * @return bool
   */
  function checkRegistrationFormFieldsValidation(string $enteredEmail, string $enteredNewPassword, string $enteredConfirmPassword, ?PDO $db2, string $enteredBatch, string $enteredName, string $enteredFatherName): bool {
    return validateEmail(email: $enteredEmail) && validatePassword(password: $enteredNewPassword) && validatePassword(password: $enteredConfirmPassword) && checkForEquality(value1: $enteredNewPassword, value2: $enteredConfirmPassword, equalityType: 'strict') && validateBatch(db: $db2, batchToCheck: $enteredBatch) && validateRequiredFormFields(fields: [$enteredName, $enteredFatherName]);
  }

  /**
   * @param PDO|null $db1
   * @param string $enteredEmail
   * @return bool
   */
  function checkForDuplicateAccounts(?PDO $db1, string $enteredEmail): bool {
    return !checkUserRecord(db: $db1, table: 'approval_users', conditions: ['approval_email' => $enteredEmail]) && !checkUserRecord(db: $db1, table: 'student_details', conditions: ['student_email' => $enteredEmail]);
  }

  if (isset($_POST['registerStudentBtn'])) {
    $enteredEmail = normalizeInput(value: $_POST['email'] ?? null);
    $enteredNewPassword = readPasswordInput(value: $_POST['new_password'] ?? null);
    $enteredName = normalizeInput(value: $_POST['student_name'] ?? null);
    $enteredFatherName = normalizeInput(value: $_POST['father_name'] ?? null);
    $enteredBatch = normalizeInput(value: $_POST['batchSelect'] ?? null);
    $enteredConfirmPassword = readPasswordInput(value: $_POST['confirm_password'] ?? null);
    $optForEmailCommunication = isset($_POST['optForEmailCommunication']) ? 1 : 0;
    $agreeTermsAndConditions = normalizeInput(value: $_POST['agreeTermsAndConditions'] ?? null);
    $csrfToken = normalizeInput(value: $_POST['csrf_token'] ?? null);

    $registrationIpAddress = (string)(getUserLoginEnvironment()['ip_address'] ?? 'Unknown');
    $registrationRateLimitKey = 'accounts_student_registration';
    $registrationRateLimitIdentity = buildRequestRateLimitIdentity(extra: $registrationRateLimitKey);

    if (validateCsrfToken(token: $csrfToken)) {
      unsetCsrfToken();

      if (checkForEquality(value1: $agreeTermsAndConditions, value2: 'on', equalityType: 'strict')) {
        $registrationRateLimitStatus = getDatabaseRateLimitStatus(db: $db2, actionKey: $registrationRateLimitKey, identityHash: $registrationRateLimitIdentity, windowSeconds: 3600, blockSeconds: 1800);

        if (($registrationRateLimitStatus['limited'] ?? false) === true) {
          $retryAfter = max(1, (int)($registrationRateLimitStatus['retry_after'] ?? 0));
          $retryAfterMinutes = max(1, (int)ceil(num: $retryAfter / 60));

          setToast(message: 'Too many registration requests were submitted from this device or network. Please wait about ' . $retryAfterMinutes . ' minutes before trying again.', type: 'danger');

          $emailValidationStatus = 'is-invalid';
          $emailHelpText = '<span class="text-danger d-flex my-3">
                              <span class="material-symbols-outlined me-2">error</span>
                              Too many recent registration requests from this device or network.
                            </span>';
        }
        else {
          // Integrated check for all required field values.
          if (checkRegistrationFormFieldsValidation(enteredEmail: $enteredEmail, enteredNewPassword: $enteredNewPassword, enteredConfirmPassword: $enteredConfirmPassword, db2: $db2, enteredBatch: $enteredBatch, enteredName: $enteredName, enteredFatherName: $enteredFatherName)) {
            // Checks for presence of entries in Student Details and Approval Users
            if (checkForDuplicateAccounts(db1: $db1, enteredEmail: $enteredEmail)) {
              $hashedPassword = password_hash(password: $enteredNewPassword, algo: PASSWORD_DEFAULT);
              $approvalTimestamp = getCurrentTimestamp();
              $generatedCode = generateReferenceCode();

              $currentAttemptForLoggingApprovalUser = 0;
              $maxRetriesForLoggingApprovalUser = 3;
              while ($currentAttemptForLoggingApprovalUser < $maxRetriesForLoggingApprovalUser) {
                try {
                  $STMT_logApprovalUser = 'INSERT INTO approval_users
                                            (approval_email, approval_password, approval_code, approval_name, approval_father_name, approval_batch_details, approval_IP_address, approval_timestamp)
                                          VALUES
                                            (:approval_email, :approval_password, :approval_code, :approval_name, :approval_father_name, :approval_batch_details, :approval_IP_address, :approval_timestamp)';
                  $logApprovalUser = $db1->prepare(query: $STMT_logApprovalUser);
                  $logApprovalUser->bindValue(param: ':approval_email', value: $enteredEmail);
                  $logApprovalUser->bindValue(param: ':approval_password', value: $hashedPassword);
                  $logApprovalUser->bindValue(param: ':approval_code', value: $generatedCode);
                  $logApprovalUser->bindValue(param: ':approval_name', value: $enteredName);
                  $logApprovalUser->bindValue(param: ':approval_father_name', value: $enteredFatherName);
                  $logApprovalUser->bindValue(param: ':approval_batch_details', value: $enteredBatch);
                  $logApprovalUser->bindValue(param: ':approval_IP_address', value: $registrationIpAddress);
                  $logApprovalUser->bindValue(param: ':approval_timestamp', value: $approvalTimestamp);
                  $logApprovalUser->execute();

                  break; // Success
                }
                catch (PDOException $ex) {
                  if (!isRetryablePdoException(ex: $ex)) {
                    setToast(message: 'Error occurred while Registering User. Contact Admin.', type: 'danger');
                    logAppError(db: $db2, usercode: null, url: getCurrentURL(), type: 'DATABASE', desc: 'Error occurred while Registering Student: ' . $ex->getMessage());

                    exit; // Stop registration execution. Registration mail should not be generated.
                  }

                  $currentAttemptForLoggingApprovalUser++;
                  sleep(seconds: 2 ** $currentAttemptForLoggingApprovalUser);
                }
              }
              if ($currentAttemptForLoggingApprovalUser >= $maxRetriesForLoggingApprovalUser) {
                setToast(message: 'Error occurred while Registering User. Contact Admin.', type: 'danger');

                exit; // Stop registration execution. Registration mail should not be generated.
              }

              $displayEmail = escapeOutput(value: $enteredEmail);
              $displayGeneratedCode = escapeOutput(value: $generatedCode);

              $mail = createConfiguredMailer(db: $db2, usercode: null);
              try {
                $mail->addAddress(address: $enteredEmail);
              }
              catch (Exception $ex) {
                logAppError($db2, usercode: null, url: getCurrentURL(), type: 'MAIL', desc: 'Error occurred while Registering Student: ' . $ex->getMessage());
                setToast(message: 'Error occurred while parsing email details.', type: 'danger');

                exit; // Stop registration execution. Registration mail should not be generated.
              }
              $mail->isHTML();
              $mail->Subject = 'Account Creation Successful | Career Institute';
              $mail->Body = '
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

              $currentAttemptForSendingRegistrationMail = 0;
              $maxRetriesForSendingRegistrationMail = 3;

              while ($currentAttemptForSendingRegistrationMail < $maxRetriesForSendingRegistrationMail) {
                try {
                  if ($mail->send()) break; // Success
                }
                catch (Exception $ex) {
                  if (!isRetryableSmtpFailure(mail: $mail)) {
                    logAppError(db: $db2, usercode: null, url: getCurrentURL(), type: 'MAIL', desc: 'Error occurred while Sending Activation Mail: ' . $mail->ErrorInfo);

                    break; // Stop further execution. Mail could not be sent.
                  }
                }
                $currentAttemptForSendingRegistrationMail++;
                sleep(seconds: 2 ** $currentAttemptForSendingRegistrationMail);
              }

              // Registration Confirmation Data
              $registrationSuccessData = [
                'email' => $enteredEmail,
                'name' => $enteredName,
                'batch' => $enteredBatch,
                'generated_code' => $generatedCode,
                'created_at' => $approvalTimestamp, // Stored in DB only for displaying purposes.
                'email_sent' => $activationEmailSent
              ];

              clearDatabaseRateLimit(db: $db2, actionKey: $registrationRateLimitKey, identityHash: $registrationRateLimitIdentity);
              setToast(message: 'Account Details Submitted Successfully. Waiting for Admin Approval.', type: 'success', duration: 15000);
            }
            else {
              registerDatabaseRateLimitFailure(db: $db2, actionKey: $registrationRateLimitKey, identityHash: $registrationRateLimitIdentity);

              if (checkUserRecord(db: $db1, table: 'approval_users', conditions: ['approval_email' => $enteredEmail])) {
                setToast(message: 'This E-mail was recently used for account creation. Try another one.', type: 'danger');

                $emailValidationStatus = 'is-invalid';
                $emailHelpText = '<span class="text-danger d-flex my-3">
                                    <span class="material-symbols-outlined me-2">error</span>
                                    This E-mail was recently used for account creation. Contact Office.
                                  </span>';
              }
              elseif (checkUserRecord(db: $db1, table: 'student_details', conditions: ['student_email' => $enteredEmail])) {
                setToast(message: 'The E-mail entered is already associated with another account. Try another one.', type: 'danger');

                $emailValidationStatus = 'is-invalid';
                $emailHelpText = '<span class="text-danger d-flex my-3">
                                    <span class="material-symbols-outlined me-2">error</span>
                                    The E-mail entered is already associated with another account. Try another one.
                                  </span>';
              }
            }
          }
          else {
            setToast(message: 'One or more Input Fields were wrongly filled.', type: 'danger');

            if (!validateEmail(email: $enteredEmail)) { // Email Validated Failed
              $emailValidationStatus = 'is-invalid';
              $emailHelpText = '<span class="text-danger d-flex my-3">
                                  <span class="material-symbols-outlined me-2">error</span>
                                  E-Mail entered is not valid.
                                </span>';
            }

            if (!checkForEquality(value1: $enteredNewPassword, value2: $enteredConfirmPassword, equalityType: 'strict')) { // Passwords entered do not match
              $newPasswordValidationStatus = 'is-invalid';
              $confirmPasswordValidationStatus = 'is-invalid';
              $newPasswordHelpText = '<span class="text-danger d-flex my-3">
                                        <span class="material-symbols-outlined me-2">error</span>
                                        Entered Passwords do not match. Please enter the details carefully!
                                      </span>';
              $confirmPasswordHelpText = $newPasswordHelpText;
            }
            else { // Passwords match, but fails validation
              if (!validatePassword(password: $enteredNewPassword) && !validatePassword(password: $enteredConfirmPassword)) { // Both entered passwords fail validation
                $newPasswordValidationStatus = 'is-invalid';
                $confirmPasswordValidationStatus = 'is-invalid';
                $newPasswordHelpText = '<span class="text-danger d-flex my-3">
                                          <span class="material-symbols-outlined me-2">error</span>
                                          Password must be at least 8 characters with 1 symbol and 1 numeral.
                                        </span>';
                $confirmPasswordHelpText = $newPasswordHelpText;
              }
              else { // Either of entered passwords fails validation
                if (!validatePassword(password: $enteredNewPassword)){ // New Password fails validation
                  $newPasswordValidationStatus = 'is-invalid';
                  $newPasswordHelpText = '<span class="text-danger d-flex my-3">
                                            <span class="material-symbols-outlined me-2">error</span>
                                            Password must be at least 8 characters with 1 symbol and 1 numeral.
                                          </span>';
                }
                elseif(!validatePassword(password: $enteredConfirmPassword)){ // Confirm Password fails validation
                  $confirmPasswordValidationStatus = 'is-invalid';
                  $confirmPasswordHelpText = '<span class="text-danger d-flex my-3">
                                                <span class="material-symbols-outlined me-2">error</span>
                                                Password must be at least 8 characters with 1 symbol and 1 numeral.
                                              </span>';
                }
              }
            }

          }
        }
      }
      else {
        setToast(message: 'Agree to Terms and Conditions before proceeding ahead.', type: 'danger');

        $agreeTermsAndConditionsValidationStatus = 'is-invalid';
        $agreeTermsAndConditionsHelpText = '<span class="text-danger d-flex my-3">
                                                        <span class="material-symbols-outlined me-2">error</span>
                                                        Accept to Terms and Conditions before proceeding.
                                                      </span>';
      }
    }
    else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
  }
?>

<?php // Headers
  $page_title = "Register | Career Institute";

  require_once '../components/accounts/header.php';
?>

  <section class="flex-grow-1 justify-content-start">
    <div class="container d-flex flex-column">
      <div class="row gx-0 align-items-between justify-content-center">
        <div class="col-12 col-lg-9 px-0 px-lg-8 py-8">

          <p class="display-4 fw-bold text-center">Register</p>
          <p class="text-lead mb-5 text-center text-body-secondary">
            Create your student account to access classes, materials, and your dashboard.
          </p>

          <?php if (is_array(value: $registrationSuccessData)): ?>
            <?php
            $displayName = escapeOutput(value: $registrationSuccessData['name'] ?? 'Student');
            $displayEmail = escapeOutput(value: $registrationSuccessData['email'] ?? '');
            $displayCode = escapeOutput(value: $registrationSuccessData['generated_code'] ?? '');
            $displayCreatedAt = escapeOutput(value: $registrationSuccessData['created_at'] ?? getCurrentTimestamp());
            $displayBatch = escapeOutput(value: prettyPrintClassCode(code: $registrationSuccessData['batch'] ?? ''));
            $emailSent = (bool)($registrationSuccessData['email_sent'] ?? false);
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
                      <p class="mb-1">
                        <span class="text-body-secondary">Name:</span> <?php echo $displayName; ?></p>
                      <p class="mb-1">
                        <span class="text-body-secondary">Email:</span> <?php echo $displayEmail; ?></p>
                      <p class="mb-1">
                        <span class="text-body-secondary">Batch:</span> <?php echo $displayBatch; ?></p>
                      <p class="mb-0">
                        <span class="text-body-secondary">Submitted:</span> <?php echo $displayCreatedAt; ?></p>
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
                  <?php echo $emailSent ? 'You created an account with Career Institute.' : 'The confirmation email could not be sent right now, but your request was saved successfully.'; ?>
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
                        <input
                          class="form-control <?php echo $studentNameValidationStatus ?? null; ?>"
                          id="student_name"
                          type="text"
                          name="student_name"
                          placeholder=" "
                          required>
                        <label for="student_name">Student Name
                          <span class="text-danger">*</span>
                        </label>
                      </div>
                      <div class="form-text"><?php echo $studentNameHelpText ?? ''; ?></div>
                    </div>

                    <div class="col-12 col-md-6">
                      <div class="form-floating">
                        <input
                          class="form-control <?php echo $fatherNameValidationStatus ?? null; ?>"
                          id="father_name"
                          type="text"
                          name="father_name"
                          placeholder=" "
                          required>
                        <label for="father_name">Father Name
                          <span class="text-danger">*</span>
                        </label>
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
                        <label for="boardSelect">Board of Education
                          <span class="text-danger">*</span>
                        </label>
                      </div>

                      <div class="form-floating">
                        <select
                          class="form-select <?php echo $studentBatchValidationStatus ?? null; ?>"
                          id="batchSelect"
                          name="batchSelect"
                          required
                          disabled>
                          <option value="" disabled selected></option>
                          <?php
                            $array_batchlist = retrieveActiveBatchlist(db: $db2);
                            $batches = json_decode(json: $array_batchlist["value"], associative: true);
                            $batches = array_values(array: $batches);

                            foreach ($batches as $code) {
                              $pretty = prettyPrintClassCode(code: $code);
                              foreach (['CBSE', 'BSEB', 'ICSE'] as $board) {
                                if (str_contains(haystack: $code, needle: $board)) {
                                  echo '<option value="' . htmlspecialchars(string: $code, flags: ENT_QUOTES, encoding: 'UTF-8') . '" data-board="' . $board . '" style="display:none">' . htmlspecialchars(string: $pretty, flags: ENT_QUOTES, encoding: 'UTF-8') . '</option>';
                                  break;
                                }
                              }
                            }
                          ?>
                        </select>
                        <label for="batchSelect">Select Batch
                          <span class="text-danger">*</span>
                        </label>
                      </div>

                      <div class="form-text"><?php echo $studentBatchHelpText ?? ''; ?></div>

                    </div>

                    <div class="col-12 col-md-6">
                      <div class="form-floating">
                        <input
                          class="form-control <?php echo $emailValidationStatus ?? null; ?>"
                          id="email"
                          type="email"
                          name="email"
                          placeholder=" "
                          required>
                        <label for="email">Email Address
                          <span class="text-danger">*</span>
                        </label>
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
                      <div class="position-relative">
                        <div class="form-floating">
                          <input
                            class="form-control pe-5 <?php echo $newPasswordValidationStatus ?? null; ?>"
                            id="new_password"
                            type="password"
                            name="new_password"
                            placeholder=" "
                            required>

                          <label for="new_password">Password
                            <span class="text-danger">*</span>
                          </label>
                        </div>

                        <button
                          type="button"
                          class="btn me-2 p-0 border-0 bg-transparent"
                          style="position: absolute;
                                    top: 50%;
                                    right: 6px;
                                    transform: translateY(-50%);"
                          onclick="togglePassword('new_password', this)">
                          <svg width="28" height="28" fill="none" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path class="eye-open" d="M9 4.45962C9.91153 4.16968 10.9104 4 12 4C16.1819 4 19.028 6.49956 20.7251 8.70433C21.575 9.80853 22 10.3606 22 12C22 13.6394 21.575 14.1915 20.7251 15.2957C19.028 17.5004 16.1819 20 12 20C7.81811 20 4.97196 17.5004 3.27489 15.2957C2.42496 14.1915 2 13.6394 2 12C2 10.3606 2.42496 9.80853 3.27489 8.70433C3.75612 8.07914 4.32973 7.43025 5 6.82137" stroke="#1C274C" stroke-width="1.5" stroke-linecap="round"></path>
                            <path class="eye-open" d="M15 12C15 13.6569 13.6569 15 12 15C10.3431 15 9 13.6569 9 12C9 10.3431 10.3431 9 12 9C13.6569 9 15 10.3431 15 12Z" stroke="#1C274C" stroke-width="1.5"></path>
                            <path
                              class="eye-closed d-none" d="M2.68936 6.70456C2.52619 6.32384 2.08528 6.14747 1.70456 6.31064C1.32384 6.47381 1.14747 6.91472 1.31064 7.29544L2.68936 6.70456ZM15.5872 13.3287L15.3125 12.6308L15.5872 13.3287ZM9.04145 13.7377C9.26736 13.3906 9.16904 12.926 8.82185 12.7001C8.47466 12.4742 8.01008 12.5725 7.78417 12.9197L9.04145 13.7377ZM6.37136 15.091C6.14545 15.4381 6.24377 15.9027 6.59096 16.1286C6.93815 16.3545 7.40273 16.2562 7.62864 15.909L6.37136 15.091ZM22.6894 7.29544C22.8525 6.91472 22.6762 6.47381 22.2954 6.31064C21.9147 6.14747 21.4738 6.32384 21.3106 6.70456L22.6894 7.29544ZM19 11.1288L18.4867 10.582V10.582L19 11.1288ZM19.9697 13.1592C20.2626 13.4521 20.7374 13.4521 21.0303 13.1592C21.3232 12.8663 21.3232 12.3914 21.0303 12.0985L19.9697 13.1592ZM11.25 16.5C11.25 16.9142 11.5858 17.25 12 17.25C12.4142 17.25 12.75 16.9142 12.75 16.5H11.25ZM16.3714 15.909C16.5973 16.2562 17.0619 16.3545 17.409 16.1286C17.7562 15.9027 17.8545 15.4381 17.6286 15.091L16.3714 15.909ZM5.53033 11.6592C5.82322 11.3663 5.82322 10.8914 5.53033 10.5985C5.23744 10.3056 4.76256 10.3056 4.46967 10.5985L5.53033 11.6592ZM2.96967 12.0985C2.67678 12.3914 2.67678 12.8663 2.96967 13.1592C3.26256 13.4521 3.73744 13.4521 4.03033 13.1592L2.96967 12.0985ZM12 13.25C8.77611 13.25 6.46133 11.6446 4.9246 9.98966C4.15645 9.16243 3.59325 8.33284 3.22259 7.71014C3.03769 7.3995 2.90187 7.14232 2.8134 6.96537C2.76919 6.87696 2.73689 6.80875 2.71627 6.76411C2.70597 6.7418 2.69859 6.7254 2.69411 6.71533C2.69187 6.7103 2.69036 6.70684 2.68957 6.70503C2.68917 6.70413 2.68896 6.70363 2.68892 6.70355C2.68891 6.70351 2.68893 6.70357 2.68901 6.70374C2.68904 6.70382 2.68913 6.70403 2.68915 6.70407C2.68925 6.7043 2.68936 6.70456 2 7C1.31064 7.29544 1.31077 7.29575 1.31092 7.29609C1.31098 7.29624 1.31114 7.2966 1.31127 7.2969C1.31152 7.29749 1.31183 7.2982 1.31218 7.299C1.31287 7.30062 1.31376 7.30266 1.31483 7.30512C1.31698 7.31003 1.31988 7.31662 1.32353 7.32483C1.33083 7.34125 1.34115 7.36415 1.35453 7.39311C1.38127 7.45102 1.42026 7.5332 1.47176 7.63619C1.57469 7.84206 1.72794 8.13175 1.93366 8.47736C2.34425 9.16716 2.96855 10.0876 3.8254 11.0103C5.53867 12.8554 8.22389 14.75 12 14.75V13.25ZM15.3125 12.6308C14.3421 13.0128 13.2417 13.25 12 13.25V14.75C13.4382 14.75 14.7246 14.4742 15.8619 14.0266L15.3125 12.6308ZM7.78417 12.9197L6.37136 15.091L7.62864 15.909L9.04145 13.7377L7.78417 12.9197ZM22 7C21.3106 6.70456 21.3107 6.70441 21.3108 6.70427C21.3108 6.70423 21.3108 6.7041 21.3109 6.70402C21.3109 6.70388 21.311 6.70376 21.311 6.70368C21.3111 6.70352 21.3111 6.70349 21.3111 6.7036C21.311 6.7038 21.3107 6.70452 21.3101 6.70576C21.309 6.70823 21.307 6.71275 21.3041 6.71924C21.2983 6.73223 21.2889 6.75309 21.2758 6.78125C21.2495 6.83757 21.2086 6.92295 21.1526 7.03267C21.0406 7.25227 20.869 7.56831 20.6354 7.9432C20.1669 8.69516 19.4563 9.67197 18.4867 10.582L19.5133 11.6757C20.6023 10.6535 21.3917 9.56587 21.9085 8.73646C22.1676 8.32068 22.36 7.9668 22.4889 7.71415C22.5533 7.58775 22.602 7.48643 22.6353 7.41507C22.6519 7.37939 22.6647 7.35118 22.6737 7.33104C22.6782 7.32097 22.6818 7.31292 22.6844 7.30696C22.6857 7.30398 22.6867 7.30153 22.6876 7.2996C22.688 7.29864 22.6883 7.29781 22.6886 7.29712C22.6888 7.29677 22.6889 7.29646 22.689 7.29618C22.6891 7.29604 22.6892 7.29585 22.6892 7.29578C22.6893 7.29561 22.6894 7.29544 22 7ZM18.4867 10.582C17.6277 11.3882 16.5739 12.1343 15.3125 12.6308L15.8619 14.0266C17.3355 13.4466 18.5466 12.583 19.5133 11.6757L18.4867 10.582ZM18.4697 11.6592L19.9697 13.1592L21.0303 12.0985L19.5303 10.5985L18.4697 11.6592ZM11.25 14V16.5H12.75V14H11.25ZM14.9586 13.7377L16.3714 15.909L17.6286 15.091L16.2158 12.9197L14.9586 13.7377ZM4.46967 10.5985L2.96967 12.0985L4.03033 13.1592L5.53033 11.6592L4.46967 10.5985Z" fill="#1C274C"></path>
                          </svg>
                        </button>
                      </div>

                      <div class="form-text">
                        <?php echo $newPasswordHelpText ?? 'Min. 8 characters with 1 symbol and 1 numeral.'; ?>
                      </div>
                    </div>

                    <div class="col-12 mb-3">
                      <div class="position-relative">
                        <div class="form-floating">
                          <input
                            class="form-control pe-5 <?php echo $confirmPasswordValidationStatus ?? null; ?>"
                            id="confirm_password"
                            type="password"
                            name="confirm_password"
                            placeholder=" "
                            required>
                          <label for="confirm_password">Confirm Password
                            <span class="text-danger">*</span>
                          </label>
                        </div>

                        <button
                          type="button"
                          class="btn me-2 p-0 border-0 bg-transparent"
                          style="position: absolute;
                                    top: 50%;
                                    right: 6px;
                                    transform: translateY(-50%);"
                          onclick="togglePassword('confirm_password', this)">
                          <svg width="28" height="28" fill="none" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path class="eye-open" d="M9 4.45962C9.91153 4.16968 10.9104 4 12 4C16.1819 4 19.028 6.49956 20.7251 8.70433C21.575 9.80853 22 10.3606 22 12C22 13.6394 21.575 14.1915 20.7251 15.2957C19.028 17.5004 16.1819 20 12 20C7.81811 20 4.97196 17.5004 3.27489 15.2957C2.42496 14.1915 2 13.6394 2 12C2 10.3606 2.42496 9.80853 3.27489 8.70433C3.75612 8.07914 4.32973 7.43025 5 6.82137" stroke="#1C274C" stroke-width="1.5" stroke-linecap="round"></path>
                            <path class="eye-open" d="M15 12C15 13.6569 13.6569 15 12 15C10.3431 15 9 13.6569 9 12C9 10.3431 10.3431 9 12 9C13.6569 9 15 10.3431 15 12Z" stroke="#1C274C" stroke-width="1.5"></path>
                            <path
                              class="eye-closed d-none" d="M2.68936 6.70456C2.52619 6.32384 2.08528 6.14747 1.70456 6.31064C1.32384 6.47381 1.14747 6.91472 1.31064 7.29544L2.68936 6.70456ZM15.5872 13.3287L15.3125 12.6308L15.5872 13.3287ZM9.04145 13.7377C9.26736 13.3906 9.16904 12.926 8.82185 12.7001C8.47466 12.4742 8.01008 12.5725 7.78417 12.9197L9.04145 13.7377ZM6.37136 15.091C6.14545 15.4381 6.24377 15.9027 6.59096 16.1286C6.93815 16.3545 7.40273 16.2562 7.62864 15.909L6.37136 15.091ZM22.6894 7.29544C22.8525 6.91472 22.6762 6.47381 22.2954 6.31064C21.9147 6.14747 21.4738 6.32384 21.3106 6.70456L22.6894 7.29544ZM19 11.1288L18.4867 10.582V10.582L19 11.1288ZM19.9697 13.1592C20.2626 13.4521 20.7374 13.4521 21.0303 13.1592C21.3232 12.8663 21.3232 12.3914 21.0303 12.0985L19.9697 13.1592ZM11.25 16.5C11.25 16.9142 11.5858 17.25 12 17.25C12.4142 17.25 12.75 16.9142 12.75 16.5H11.25ZM16.3714 15.909C16.5973 16.2562 17.0619 16.3545 17.409 16.1286C17.7562 15.9027 17.8545 15.4381 17.6286 15.091L16.3714 15.909ZM5.53033 11.6592C5.82322 11.3663 5.82322 10.8914 5.53033 10.5985C5.23744 10.3056 4.76256 10.3056 4.46967 10.5985L5.53033 11.6592ZM2.96967 12.0985C2.67678 12.3914 2.67678 12.8663 2.96967 13.1592C3.26256 13.4521 3.73744 13.4521 4.03033 13.1592L2.96967 12.0985ZM12 13.25C8.77611 13.25 6.46133 11.6446 4.9246 9.98966C4.15645 9.16243 3.59325 8.33284 3.22259 7.71014C3.03769 7.3995 2.90187 7.14232 2.8134 6.96537C2.76919 6.87696 2.73689 6.80875 2.71627 6.76411C2.70597 6.7418 2.69859 6.7254 2.69411 6.71533C2.69187 6.7103 2.69036 6.70684 2.68957 6.70503C2.68917 6.70413 2.68896 6.70363 2.68892 6.70355C2.68891 6.70351 2.68893 6.70357 2.68901 6.70374C2.68904 6.70382 2.68913 6.70403 2.68915 6.70407C2.68925 6.7043 2.68936 6.70456 2 7C1.31064 7.29544 1.31077 7.29575 1.31092 7.29609C1.31098 7.29624 1.31114 7.2966 1.31127 7.2969C1.31152 7.29749 1.31183 7.2982 1.31218 7.299C1.31287 7.30062 1.31376 7.30266 1.31483 7.30512C1.31698 7.31003 1.31988 7.31662 1.32353 7.32483C1.33083 7.34125 1.34115 7.36415 1.35453 7.39311C1.38127 7.45102 1.42026 7.5332 1.47176 7.63619C1.57469 7.84206 1.72794 8.13175 1.93366 8.47736C2.34425 9.16716 2.96855 10.0876 3.8254 11.0103C5.53867 12.8554 8.22389 14.75 12 14.75V13.25ZM15.3125 12.6308C14.3421 13.0128 13.2417 13.25 12 13.25V14.75C13.4382 14.75 14.7246 14.4742 15.8619 14.0266L15.3125 12.6308ZM7.78417 12.9197L6.37136 15.091L7.62864 15.909L9.04145 13.7377L7.78417 12.9197ZM22 7C21.3106 6.70456 21.3107 6.70441 21.3108 6.70427C21.3108 6.70423 21.3108 6.7041 21.3109 6.70402C21.3109 6.70388 21.311 6.70376 21.311 6.70368C21.3111 6.70352 21.3111 6.70349 21.3111 6.7036C21.311 6.7038 21.3107 6.70452 21.3101 6.70576C21.309 6.70823 21.307 6.71275 21.3041 6.71924C21.2983 6.73223 21.2889 6.75309 21.2758 6.78125C21.2495 6.83757 21.2086 6.92295 21.1526 7.03267C21.0406 7.25227 20.869 7.56831 20.6354 7.9432C20.1669 8.69516 19.4563 9.67197 18.4867 10.582L19.5133 11.6757C20.6023 10.6535 21.3917 9.56587 21.9085 8.73646C22.1676 8.32068 22.36 7.9668 22.4889 7.71415C22.5533 7.58775 22.602 7.48643 22.6353 7.41507C22.6519 7.37939 22.6647 7.35118 22.6737 7.33104C22.6782 7.32097 22.6818 7.31292 22.6844 7.30696C22.6857 7.30398 22.6867 7.30153 22.6876 7.2996C22.688 7.29864 22.6883 7.29781 22.6886 7.29712C22.6888 7.29677 22.6889 7.29646 22.689 7.29618C22.6891 7.29604 22.6892 7.29585 22.6892 7.29578C22.6893 7.29561 22.6894 7.29544 22 7ZM18.4867 10.582C17.6277 11.3882 16.5739 12.1343 15.3125 12.6308L15.8619 14.0266C17.3355 13.4466 18.5466 12.583 19.5133 11.6757L18.4867 10.582ZM18.4697 11.6592L19.9697 13.1592L21.0303 12.0985L19.5303 10.5985L18.4697 11.6592ZM11.25 14V16.5H12.75V14H11.25ZM14.9586 13.7377L16.3714 15.909L17.6286 15.091L16.2158 12.9197L14.9586 13.7377ZM4.46967 10.5985L2.96967 12.0985L4.03033 13.1592L5.53033 11.6592L4.46967 10.5985Z" fill="#1C274C"></path>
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
                        <input
                          class="form-check-input mt-1 <?php echo $agreeTermsAndConditionsValidationStatus ?? null; ?>"
                          type="checkbox"
                          name="agreeTermsAndConditions"
                          id="agreeTermsAndConditions"
                          checked
                          required>
                        <label class="form-check-label" for="agreeTermsAndConditions">
                          Agree to
                          <a href="https://careerinstitute.co.in/terms&Service/" class="text-decoration-none">Terms and Conditions</a>
                          .
                        </label>
                      </div>
                      <div class="form-text"><?php echo $agreeTermsAndConditionsHelpText ?? null; ?></div>
                    </div>
                  </div>

                  <input
                    type="hidden"
                    name="csrf_token"
                    value="<?php echo htmlspecialchars(string: generateCsrfToken(), flags: ENT_QUOTES, encoding: 'UTF-8'); ?>">

                </div>
              </div>

              <button class="btn btn-primary rounded-pill w-100" name="registerStudentBtn" type="submit">
                Register as Student
              </button>

            </form>

            <p class="text-center text-body-secondary mb-2">
              Already have an account?
              <a href="../login/" class="text-decoration-none">Login</a>
              .
            </p>
          <?php endif; ?>

        </div>
      </div>
    </div>
  </section>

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

    const boardSelect = document.getElementById('boardSelect');
    if (boardSelect) {
      boardSelect.addEventListener('change', function () {
        const board = this.value;
        const batchSelect = document.getElementById('batchSelect');
        const options = batchSelect.querySelectorAll('option[data-board]');

        batchSelect.value = '';
        options.forEach(function (opt) {
          const matches = opt.dataset.board === board;
          opt.style.display = matches ? '' : 'none';
          opt.disabled = !matches;
        });

        batchSelect.disabled = ![...options].some(function (o) {
          return o.dataset.board === board;
        });
      });
    }
  </script>

<?php require_once __DIR__ . '/../components/accounts/footer.php'; ?>