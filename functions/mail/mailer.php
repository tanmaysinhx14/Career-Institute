<?php
  use PHPMailer\PHPMailer\PHPMailer;

  function createConfiguredMailer(PDO $db2, string $usercode, bool $throwExceptions = true): PHPMailer {
    $username = $_ENV['ML1_USERNAME'] ?? getenv(name: 'ML1_USERNAME') ?: null;
    $password = $_ENV['ML1_PASSWORD'] ?? getenv(name: 'ML1_PASSWORD') ?: null;

    if (is_null(value: $username) || is_null(value: $password)) {
      throw new RuntimeException(message: 'Mail credentials are missing.');
    }

    $mail = new PHPMailer(exceptions: $throwExceptions);
    $mail->SMTPDebug = 0;
    $mail->isSMTP();
    $mail->Host = $_ENV['ML1_HOST'] ?? getenv(name: 'ML1_HOST') ?: 'smtp.hostinger.com';
    $mail->SMTPAuth = true;
    $mail->Username = $username;
    $mail->Password = $password;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = (int)($_ENV['ML1_PORT'] ?? getenv(name: 'ML1_PORT') ?: 587);

    try {
      $mail->setFrom(
        address: $_ENV['ML1_FROM_ADDRESS'] ?? getenv(name: 'ML1_FROM_ADDRESS') ?: 'mail@careerinstitute.co.in', name: $_ENV['ML1_FROM_NAME'] ?? getenv(name: 'ML1_FROM_NAME') ?: 'Career Institute');
    }
    catch (Exception $ex) {
      logAppError(
        db2: $db2,
        errorCode: ERR_FUNC_SV_001,
        usercode: !empty($usercode) ? $usercode : null,
        userRole: !empty($usercode) ? getUserRoleUsingUsercode(usercode: $usercode) : null,
        url: getCurrentURL(),
        detail: 'Mailer Function Error: ' . $ex->getMessage()
      );
      throw new RuntimeException(message: 'Mail Parsing Error.');
    }

    return $mail;
  }

  function queueEmailRecord(PDO $db2, string $usercode, string $recipient, string $subject, string $body): bool {
    $usercode = trim(string: $usercode);
    $recipient = trim(string: $recipient);
    $subject = trim(string: $subject);
    $body = trim(string: $body);

    if ($usercode === '' || !filter_var(value: $recipient, filter: FILTER_VALIDATE_EMAIL) || $subject === '' || $body === '') {
      return false;
    }

    $maxAttemptsForInsertingEmailRecords = 3;
    for ($currentAttemptForInsertingEmailRecords = 1;
         $currentAttemptForInsertingEmailRecords <= $maxAttemptsForInsertingEmailRecords;
         $currentAttemptForInsertingEmailRecords++) {
      try {
        $insertEmailRecord = $db2->prepare(
          query: 'INSERT INTO email_records (email_usercode, email_subject, email_body, email_recipient)
                                     VALUES (:usercode, :subject, :body, :recipient)'
        );
        $insertEmailRecord->bindValue(param: ':usercode', value: $usercode);
        $insertEmailRecord->bindValue(param: ':subject', value: $subject);
        $insertEmailRecord->bindValue(param: ':body', value: $body);
        $insertEmailRecord->bindValue(param: ':recipient', value: $recipient);

        return $insertEmailRecord->execute();
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_FUNC_DB_W_009,
            usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
            userRole: !empty($_SESSION['usercode']) ? getUserRoleUsingUsercode(usercode: $_SESSION['usercode']) : null,
            url: getCurrentURL(),
            detail: 'Error queuing email record: ' . $ex->getMessage()
          );
          setToast(message: ERR_FUNC_DB_W_009['public_msg'], type: 'danger', errorCode: ERR_FUNC_DB_W_009['code']);
          return false;
        }
      }
      if ($currentAttemptForInsertingEmailRecords === $maxAttemptsForInsertingEmailRecords) {
        logAppError(
          db2: $db2,
          errorCode: ERR_FUNC_DB_W_010,
          usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
          userRole: !empty($_SESSION['usercode']) ? getUserRoleUsingUsercode(usercode: $_SESSION['usercode']) : null,
          url: getCurrentURL(),
          detail: 'Error queuing email record: Max retry attempts exhausted.'
        );
        setToast(message: ERR_FUNC_DB_W_010['public_msg'], type: 'danger', errorCode: ERR_FUNC_DB_W_010['code']);
        return false;
      }
      sleep(seconds: 2 ** $currentAttemptForInsertingEmailRecords);
    }
    return false;
  }

  # Email Body Constructor for Student Registration (after registration only)
  function buildStudentRegistrationEmailBody(string $email, string $referenceCode): string {
    $safeEmail = htmlspecialchars(string: $email, flags: ENT_QUOTES, encoding: 'UTF-8');
    $safeReferenceCode = htmlspecialchars(string: $referenceCode, flags: ENT_QUOTES, encoding: 'UTF-8');

    return '<!DOCTYPE html>
          <html lang="en">
          <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Account Activation</title>
          </head>
          <body style="margin:0; padding:0; background-color:#f4f7f9; font-family:-apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Helvetica, Arial, sans-serif;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f4f7f9; padding:20px 0;">
              <tr>
                <td align="center" style="padding:40px 16px;">
                  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px; background-color:#ffffff; border-radius:8px; overflow:hidden; box-shadow:0 4px 10px rgba(0,0,0,0.05);">

                    <tr>
                      <td align="center" style="background-color:#007BFF; padding:15px 24px;">
                        <h1 style="margin:0; font-size:28px; font-weight:700; color:#ffffff; letter-spacing:-0.5px;">Career Institute</h1>
                      </td>
                    </tr>

                    <tr>
                      <td style="padding:36px 32px 16px;">
                        <h2 style="margin:0 0 16px; font-size:20px; font-weight:600; color:#111827;">
                          Welcome, ' . $safeEmail . '!
                        </h2>
                        <p style="margin:0 0 16px; font-size:15px; color:#4b5563; line-height:1.6;">
                          Thank you for creating an account with Career Institute.
                        </p>
                        <p style="margin:0 0 24px; font-size:15px; color:#4b5563; line-height:1.6;">
                          To activate your account, please reach out to us at the office and provide the activation code below.
                        </p>
                      </td>
                    </tr>

                    <tr>
                      <td align="center" style="padding:0 32px 24px;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                          <tr>
                            <td align="center" style="background-color:#f8faff; border:2px dashed #007BFF; border-radius:6px; padding:16px;">
                              <span style="display:inline-block; font-size:24px; font-weight:700; letter-spacing:4px; color:#007BFF;">
                                ' . $safeReferenceCode . '
                              </span>
                            </td>
                          </tr>
                        </table>
                      </td>
                    </tr>

                    <tr>
                      <td style="padding:0 32px 24px;">
                        <p style="margin:0 0 16px; font-size:14px; color:#6b7280; line-height:1.6;">
                          If you did not create an account with Career Institute, you can safely ignore this email.
                          If you have any concerns, please contact us at
                          <a href="mailto:careerinstitutepatna@gmail.com" style="color:#007BFF; text-decoration:none; font-weight:500;">careerinstitutepatna@gmail.com</a>
                          or visit our
                          <a href="https://careerinstitute.co.in/contactUs/" style="color:#007BFF; text-decoration:none; font-weight:500;">Contact Us</a> page.
                        </p>
                      </td>
                    </tr>

                    <tr>
                      <td style="padding:0 32px 32px;">
                        <hr style="border:none; border-top:1px solid #e5e7eb; margin:0 0 20px;">
                        <p style="margin:0 0 4px; font-size:14px; color:#4b5563;">Best regards,</p>
                        <p style="margin:0 0 4px; font-size:14px; font-weight:600; color:#111827;">The Career Institute Team</p>
                        <p style="margin:0; font-size:13px; color:#9ca3af; font-style:italic;">Your Future, Our Commitment.</p>
                      </td>
                    </tr>

                  </table>
                  
                  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;">
                    <tr>
                      <td align="center" style="padding:24px 20px; color:#9ca3af;">
                        <p style="margin:0 0 8px; font-size:12px; line-height:1.6;">
                          You are receiving this email because your email address was used to create an account at
                          <a href="https://careerinstitute.co.in" style="color:#9ca3af; text-decoration:underline;">Career Institute</a>.
                        </p>
                        <p style="margin:0; font-size:12px;">
                          K-180 Shashi Complex (2nd Floor), Kali Mandir Road, Kankarbagh, Patna 800020
                        </p>
                      </td>
                    </tr>
                  </table>

                </td>
              </tr>
            </table>
          </body>
          </html>';
  }

  function queueStudentRegistrationEmail(PDO $db2, string $usercode, string $email, string $refCode): bool {
    return queueEmailRecord(
      db2: $db2,
      usercode: $usercode,
      recipient: $email,
      subject: 'Account Creation Successful | Career Institute',
      body: buildStudentRegistrationEmailBody(email: $email, referenceCode: $refCode)
    );
  }

  # Email Body Constructor for Student Account Creation (after approving)
  function buildStudentAccountCreationEmailBody(string $email): string {
    $safeEmail = htmlspecialchars(string: $email, flags: ENT_QUOTES, encoding: 'UTF-8');

    return '<!DOCTYPE html>
          <html lang="en">
          <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Account Approved</title>
          </head>
          <body style="margin:0; padding:0; background-color:#f4f7f9; font-family:-apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Helvetica, Arial, sans-serif;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f4f7f9; padding:20px 0;">
              <tr>
                <td align="center" style="padding:40px 16px;">
                  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px; background-color:#ffffff; border-radius:8px; overflow:hidden; box-shadow:0 4px 10px rgba(0,0,0,0.05);">

                    <tr>
                      <td align="center" style="background-color:#007BFF; padding:15px 24px;">
                        <h1 style="margin:0; font-size:28px; font-weight:700; color:#ffffff; letter-spacing:-0.5px;">Career Institute</h1>
                      </td>
                    </tr>

                    <tr>
                      <td style="padding:36px 32px 16px;">
                        <h2 style="margin:0 0 16px; font-size:20px; font-weight:600; color:#111827;">
                          Account Approved!
                        </h2>
                        <p style="margin:0 0 16px; font-size:15px; color:#4b5563; line-height:1.6;">
                          Welcome back, <strong style="color:#111827;">' . $safeEmail . '</strong>.
                        </p>
                        <p style="margin:0 0 24px; font-size:15px; color:#4b5563; line-height:1.6;">
                          We are pleased to inform you that your account has been successfully approved by the administrator. You can now log in to the portal using your registered credentials.
                        </p>
                      </td>
                    </tr>

                    <tr>
                      <td align="center" style="padding:0 32px 28px;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                          <tr>
                            <td align="center">
                              <a href="https://careerinstitute.co.in/" target="_blank"
                                style="display:inline-block; padding:14px 32px; background-color:#007BFF; color:#ffffff; font-size:15px; font-weight:600; text-decoration:none; border-radius:6px; letter-spacing:1px;">
                                Log In Now
                              </a>
                            </td>
                          </tr>
                        </table>
                      </td>
                    </tr>

                    <tr>
                      <td style="padding:0 32px 24px;">
                        <p style="margin:0 0 16px; font-size:14px; color:#6b7280; line-height:1.6;">
                          If you have any questions, please contact us at
                          <a href="mailto:careerinstitutepatna@gmail.com" style="color:#007BFF; text-decoration:none; font-weight:500;">careerinstitutepatna@gmail.com</a>
                          or visit our
                          <a href="https://careerinstitute.co.in/contactUs/" style="color:#007BFF; text-decoration:none; font-weight:500;">Contact Us</a> page.
                        </p>
                      </td>
                    </tr>

                    <tr>
                      <td style="padding:0 32px 32px;">
                        <hr style="border:none; border-top:1px solid #e5e7eb; margin:0 0 20px;">
                        <p style="margin:0 0 4px; font-size:14px; color:#4b5563;">Best regards,</p>
                        <p style="margin:0 0 4px; font-size:14px; font-weight:600; color:#111827;">The Career Institute Team</p>
                        <p style="margin:0; font-size:13px; color:#9ca3af; font-style:italic;">Your Future, Our Commitment.</p>
                      </td>
                    </tr>

                  </table>
                  
                  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;">
                    <tr>
                      <td align="center" style="padding:24px 20px; color:#9ca3af;">
                        <p style="margin:0 0 8px; font-size:12px; line-height:1.6;">
                          You are receiving this email because you have an active account at
                          <a href="https://careerinstitute.co.in" style="color:#9ca3af; text-decoration:underline;">Career Institute</a>.
                        </p>
                        <p style="margin:0; font-size:12px;">
                          K-180 Shashi Complex (2nd Floor), Kali Mandir Road, Kankarbagh, Patna 800020
                        </p>
                      </td>
                    </tr>
                  </table>

                </td>
              </tr>
            </table>
          </body>
          </html>';
  }

  function queueStudentAccountCreationEmail(PDO $db2, string $usercode, string $email): bool {
    return queueEmailRecord(
      db2: $db2,
      usercode: $usercode,
      recipient: $email,
      subject: 'Account Approved | Career Institute',
      body: buildStudentAccountCreationEmailBody(email: $email)
    );
  }

  # Email Body Constructor for Password Reset OTP
  function buildPasswordResetOTPEmailBody(string $email, int $otp): string {
    $safeEmail = htmlspecialchars(string: $email, flags: ENT_QUOTES, encoding: 'UTF-8');
    $safeOtp = htmlspecialchars(string: (string)$otp, flags: ENT_QUOTES, encoding: 'UTF-8');

    return '<!DOCTYPE html>
          <html lang="en">
          <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Password Reset OTP</title>
          </head>
          <body style="margin:0; padding:0; background-color:#f4f7f9; font-family:-apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Helvetica, Arial, sans-serif;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f4f7f9; padding:20px 0;">
              <tr>
                <td align="center" style="padding:40px 16px;">
                  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px; background-color:#ffffff; border-radius:8px; overflow:hidden; box-shadow:0 4px 10px rgba(0,0,0,0.05);">

                    <tr>
                      <td align="center" style="background-color:#007BFF; padding:15px 24px;">
                        <h1 style="margin:0; font-size:28px; font-weight:700; color:#ffffff; letter-spacing:-0.5px;">Career Institute</h1>
                      </td>
                    </tr>

                    <tr>
                      <td style="padding:36px 32px 16px;">
                        <h2 style="margin:0 0 16px; font-size:20px; font-weight:600; color:#111827;">
                          Password Reset Request
                        </h2>
                        <p style="margin:0 0 16px; font-size:15px; color:#4b5563; line-height:1.6;">
                          We received a request to reset the password for <strong style="color:#111827;">' . $safeEmail . '</strong>.
                        </p>
                        <p style="margin:0 0 24px; font-size:15px; color:#4b5563; line-height:1.6;">
                          Use the following One-Time Password (OTP) to complete your request. This code is valid for a limited time.
                        </p>
                      </td>
                    </tr>

                    <tr>
                      <td align="center" style="padding:0 32px 28px;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                          <tr>
                            <td align="center" style="background-color:#f8faff; border:2px dashed #007BFF; border-radius:6px; padding:16px;">
                              <span style="display:inline-block; font-size:28px; font-weight:700; font-family:\'Courier New\', Courier, monospace; letter-spacing:6px; color:#007BFF;">
                                ' . $safeOtp . '
                              </span>
                            </td>
                          </tr>
                        </table>
                      </td>
                    </tr>

                    <tr>
                      <td style="padding:0 32px 24px;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#fffbeb; border-left:4px solid #f59e0b; border-radius:4px;">
                          <tr>
                            <td style="padding:16px;">
                              <p style="margin:0; font-size:14px; color:#92400e; line-height:1.6;">
                                <strong>Didn\'t request this?</strong> If you did not ask to reset your password, you can safely ignore this email. Your account remains secure.
                              </p>
                            </td>
                          </tr>
                        </table>
                      </td>
                    </tr>

                    <tr>
                      <td style="padding:0 32px 32px;">
                        <hr style="border:none; border-top:1px solid #e5e7eb; margin:0 0 20px;">
                        <p style="margin:0 0 4px; font-size:14px; color:#4b5563;">Best regards,</p>
                        <p style="margin:0 0 4px; font-size:14px; font-weight:600; color:#111827;">The Career Institute Team</p>
                        <p style="margin:0; font-size:13px; color:#9ca3af; font-style:italic;">Your Future, Our Commitment.</p>
                      </td>
                    </tr>

                  </table>
                  
                  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;">
                    <tr>
                      <td align="center" style="padding:24px 20px; color:#9ca3af;">
                        <p style="margin:0 0 8px; font-size:12px; line-height:1.6;">
                          You are receiving this email because a password reset was requested for your account at
                          <a href="https://careerinstitute.co.in" style="color:#9ca3af; text-decoration:underline;">Career Institute</a>.
                        </p>
                        <p style="margin:0; font-size:12px;">
                          K-180 Shashi Complex (2nd Floor), Kali Mandir Road, Kankarbagh, Patna 800020
                        </p>
                      </td>
                    </tr>
                  </table>

                </td>
              </tr>
            </table>
          </body>
          </html>';
  }

  function queuePasswordResetOTPEmail(PDO $db2, string $usercode, string $email, int $otp): bool {
    return queueEmailRecord(
      db2: $db2,
      usercode: $usercode,
      recipient: $email,
      subject: 'Password Change OTP | Career Institute',
      body: buildPasswordResetOTPEmailBody(email: $email, otp: $otp)
    );
  }

  # Email Body Constructor for Password Reset Success
  function buildPasswordResetSuccessEmailBody(string $email, array $deviceDetails): string {
    $safeEmail = htmlspecialchars(string: $email, flags: ENT_QUOTES, encoding: 'UTF-8');
    $safeIpAddress = htmlspecialchars(string: (string)($deviceDetails['ip_address'] ?? 'Unknown'), flags: ENT_QUOTES, encoding: 'UTF-8');
    $safeBrowser = htmlspecialchars(string: (string)($deviceDetails['browser'] ?? 'Unknown'), flags: ENT_QUOTES, encoding: 'UTF-8');
    $safeBrowserVersion = htmlspecialchars(string: (string)($deviceDetails['browser_version'] ?? 'Unknown'), flags: ENT_QUOTES, encoding: 'UTF-8');
    $safePlatform = htmlspecialchars(string: (string)($deviceDetails['platform'] ?? 'Unknown'), flags: ENT_QUOTES, encoding: 'UTF-8');
    $safeDeviceType = htmlspecialchars(string: (string)($deviceDetails['device_type'] ?? 'Unknown'), flags: ENT_QUOTES, encoding: 'UTF-8');
    $safeTimestamp = htmlspecialchars(
      string: function_exists(function: 'getCurrentTimestamp') ? getCurrentTimestamp() : date(format: 'd/m/Y H:i:s'), flags: ENT_QUOTES, encoding: 'UTF-8'
    );

    $rows = [
      ['Time', $safeTimestamp],
      ['IP Address', $safeIpAddress],
      ['Browser', trim(string: $safeBrowser . ' ' . $safeBrowserVersion)],
      ['Platform', $safePlatform],
      ['Device Type', $safeDeviceType],
    ];

    $tableRows = '';
    foreach ($rows as $i => [$label, $value]) {
      $bg = $i % 2 === 0 ? '#f9fafb' : '#ffffff';
      $tableRows .= '
      <tr>
        <td style="padding:14px 16px; font-size:13px; color:#6b7280; background-color:' . $bg . '; width:120px; font-weight:600; border-bottom:1px solid #f3f4f6;">' . $label . '</td>
        <td style="padding:14px 16px; font-size:13px; color:#111827; background-color:' . $bg . '; font-weight:500; border-bottom:1px solid #f3f4f6;">' . $value . '</td>
      </tr>';
    }

    return '<!DOCTYPE html>
          <html lang="en">
          <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Password Changed Successfully</title>
          </head>
          <body style="margin:0; padding:0; background-color:#f4f7f9; font-family:-apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Helvetica, Arial, sans-serif;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f4f7f9; padding:20px 0;">
              <tr>
                <td align="center" style="padding:40px 16px;">
                  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px; background-color:#ffffff; border-radius:8px; overflow:hidden; box-shadow:0 4px 10px rgba(0,0,0,0.05);">

                    <tr>
                      <td align="center" style="background-color:#007BFF; padding:15px 24px;">
                        <h1 style="margin:0; font-size:28px; font-weight:700; color:#ffffff; letter-spacing:-0.5px;">Career Institute</h1>
                      </td>
                    </tr>

                    <tr>
                      <td style="padding:36px 32px 24px;">
                        <h2 style="margin:0 0 16px; font-size:20px; font-weight:600; color:#111827;">Password Changed Successfully</h2>
                        <p style="margin:0 0 24px; font-size:15px; color:#4b5563; line-height:1.6;">
                          The password was recently changed for <strong style="color:#111827;">' . $safeEmail . '</strong>.
                          Here are the details of this activity:
                        </p>

                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse; border-radius:8px; overflow:hidden; border:1px solid #e5e7eb;">
                          ' . $tableRows . '
                        </table>

                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:28px 0 0; background-color:#fffbeb; border-left:4px solid #f59e0b; border-radius:4px;">
                          <tr>
                            <td style="padding:16px;">
                              <p style="margin:0; font-size:14px; color:#92400e; line-height:1.6;">
                                <strong>Didn\'t make this change?</strong> Please contact
                                <a href="mailto:careerinstitutepatna@gmail.com" style="color:#d97706; text-decoration:underline; font-weight:500;">Career Institute support</a> immediately to secure your account.
                              </p>
                            </td>
                          </tr>
                        </table>
                      </td>
                    </tr>

                    <tr>
                      <td style="padding:0 32px 32px;">
                        <hr style="border:none; border-top:1px solid #e5e7eb; margin:0 0 20px;">
                        <p style="margin:0 0 4px; font-size:14px; color:#4b5563;">Best regards,</p>
                        <p style="margin:0 0 4px; font-size:14px; font-weight:600; color:#111827;">The Career Institute Team</p>
                        <p style="margin:0; font-size:13px; color:#9ca3af; font-style:italic;">Your Future, Our Commitment.</p>
                      </td>
                    </tr>

                  </table>
                  
                  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;">
                    <tr>
                      <td align="center" style="padding:24px 20px; color:#9ca3af;">
                        <p style="margin:0 0 8px; font-size:12px; line-height:1.6;">
                          You received this because sensitive account activity was detected on your
                          <a href="https://careerinstitute.co.in" style="color:#9ca3af; text-decoration:underline;">Career Institute</a> account.
                        </p>
                        <p style="margin:0; font-size:12px;">
                          K-180 Shashi Complex (2nd Floor), Kali Mandir Road, Kankarbagh, Patna 800020
                        </p>
                      </td>
                    </tr>
                  </table>

                </td>
              </tr>
            </table>
          </body>
          </html>';
  }

  function queuePasswordResetSuccessEmail(PDO $db2, string $usercode, string $email, array $deviceDetails): bool {
    return queueEmailRecord(
      db2: $db2,
      usercode: $usercode,
      recipient: $email,
      subject: 'Password Change Notification | Career Institute',
      body: buildPasswordResetSuccessEmailBody(email: $email, deviceDetails: $deviceDetails));
  }

  function buildLoginAttemptEmailBody(string $email, array $deviceDetails): string {
    $safeEmail = htmlspecialchars(string: $email, flags: ENT_QUOTES, encoding: 'UTF-8');
    $safeIpAddress = htmlspecialchars(string: (string)($deviceDetails['ip_address'] ?? 'Unknown'), flags: ENT_QUOTES, encoding: 'UTF-8');
    $safeBrowser = htmlspecialchars(string: (string)($deviceDetails['browser'] ?? 'Unknown'), flags: ENT_QUOTES, encoding: 'UTF-8');
    $safeBrowserVersion = htmlspecialchars(string: (string)($deviceDetails['browser_version'] ?? 'Unknown'), flags: ENT_QUOTES, encoding: 'UTF-8');
    $safePlatform = htmlspecialchars(string: (string)($deviceDetails['platform'] ?? 'Unknown'), flags: ENT_QUOTES, encoding: 'UTF-8');
    $safeDeviceType = htmlspecialchars(string: (string)($deviceDetails['device_type'] ?? 'Unknown'), flags: ENT_QUOTES, encoding: 'UTF-8');
    $safeTimestamp = htmlspecialchars(
      string: function_exists(function: 'getCurrentTimestamp') ? getCurrentTimestamp() : date(format: 'd/m/Y H:i:s'), flags: ENT_QUOTES, encoding: 'UTF-8'
    );

    $rows = [
      ['Time', $safeTimestamp],
      ['IP Address', $safeIpAddress],
      ['Browser', trim(string: $safeBrowser . ' ' . $safeBrowserVersion)],
      ['Platform', $safePlatform],
      ['Device Type', $safeDeviceType],
    ];

    $tableRows = '';
    foreach ($rows as $i => [$label, $value]) {
      $bg = $i % 2 === 0 ? '#f9fafb' : '#ffffff';
      $tableRows .= '
    <tr>
      <td style="padding:14px 16px; font-size:13px; color:#6b7280; background-color:' . $bg . '; width:120px; font-weight:600; border-bottom:1px solid #f3f4f6;">' . $label . '</td>
      <td style="padding:14px 16px; font-size:13px; color:#111827; background-color:' . $bg . '; font-weight:500; border-bottom:1px solid #f3f4f6;">' . $value . '</td>
    </tr>';
    }

    return '<!DOCTYPE html>
          <html lang="en">
          <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>New Login Detected</title>
          </head>
          <body style="margin:0; padding:0; background-color:#f4f7f9; font-family:-apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Helvetica, Arial, sans-serif;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f4f7f9; padding:20px 0;">
              <tr>
                <td align="center" style="padding:40px 16px;">
                  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px; background-color:#ffffff; border-radius:8px; overflow:hidden; box-shadow:0 4px 10px rgba(0,0,0,0.05);">

                    <tr>
                      <td align="center" style="background-color:#007BFF; padding:15px 24px;">
                        <h1 style="margin:0; font-size:28px; font-weight:700; color:#ffffff; letter-spacing:-0.5px;">Career Institute</h1>
                      </td>
                    </tr>

                    <tr>
                      <td style="padding:36px 32px 24px;">
                        <h2 style="margin:0 0 16px; font-size:20px; font-weight:600; color:#111827;">New Login Detected</h2>
                        <p style="margin:0 0 24px; font-size:15px; color:#4b5563; line-height:1.6;">
                          A successful login was recorded for <strong style="color:#111827;">' . $safeEmail . '</strong>.
                          Here are the details of the session:
                        </p>

                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse; border-radius:8px; overflow:hidden; border:1px solid #e5e7eb;">
                          ' . $tableRows . '
                        </table>

                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:28px 0 0; background-color:#fffbeb; border-left:4px solid #f59e0b; border-radius:4px;">
                          <tr>
                            <td style="padding:16px;">
                              <p style="margin:0; font-size:14px; color:#92400e; line-height:1.6;">
                                <strong>Don\'t recognize this activity?</strong> Change your password immediately or contact
                                <a href="mailto:careerinstitutepatna@gmail.com" style="color:#d97706; text-decoration:underline; font-weight:500;">Career Institute support</a>.
                              </p>
                            </td>
                          </tr>
                        </table>
                      </td>
                    </tr>

                    <tr>
                      <td style="padding:0 32px 32px;">
                        <hr style="border:none; border-top:1px solid #e5e7eb; margin:0 0 20px;">
                        <p style="margin:0 0 4px; font-size:14px; color:#4b5563;">Best regards,</p>
                        <p style="margin:0 0 4px; font-size:14px; font-weight:600; color:#111827;">The Career Institute Team</p>
                        <p style="margin:0; font-size:13px; color:#9ca3af; font-style:italic;">Your Future, Our Commitment.</p>
                      </td>
                    </tr>

                  </table>
                  
                  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;">
                    <tr>
                      <td align="center" style="padding:24px 20px; color:#9ca3af;">
                        <p style="margin:0 0 8px; font-size:12px; line-height:1.6;">
                          You received this because a login was detected on your
                          <a href="https://careerinstitute.co.in" style="color:#9ca3af; text-decoration:underline;">Career Institute</a> account.
                        </p>
                        <p style="margin:0; font-size:12px;">
                          K-180 Shashi Complex (2nd Floor), Kali Mandir Road, Kankarbagh, Patna 800020
                        </p>
                      </td>
                    </tr>
                  </table>

                </td>
              </tr>
            </table>
          </body>
          </html>';
  }

  function queueLoginAttemptEmail(PDO $db2, string $usercode, string $email, array $deviceDetails): bool {
    return queueEmailRecord(
      db2: $db2,
      usercode: $usercode,
      recipient: $email,
      subject: 'Login Attempt Notification | Career Institute',
      body: buildLoginAttemptEmailBody(email: $email, deviceDetails: $deviceDetails));
  }

  # Email Body Constructor for Deactivation Attempts
  function buildDeactivationAttemptEmailBody(string $email): string {
    $safeEmail = htmlspecialchars(string: $email, flags: ENT_QUOTES, encoding: 'UTF-8');

    return '<!DOCTYPE html>
          <html lang="en">
          <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Account Deactivated</title>
          </head>
          <body style="margin:0; padding:0; background-color:#f4f7f9; font-family:-apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Helvetica, Arial, sans-serif;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f4f7f9; padding:20px 0;">
              <tr>
                <td align="center" style="padding:40px 16px;">
                  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px; background-color:#ffffff; border-radius:8px; overflow:hidden; box-shadow:0 4px 10px rgba(0,0,0,0.05);">

                    <tr>
                      <td align="center" style="background-color:#007BFF; padding:15px 24px;">
                        <h1 style="margin:0; font-size:28px; font-weight:700; color:#ffffff; letter-spacing:-0.5px;">Career Institute</h1>
                      </td>
                    </tr>

                    <tr>
                      <td style="padding:36px 32px 16px;">
                        <h2 style="margin:0 0 16px; font-size:20px; font-weight:600; color:#111827;">Account Deactivated</h2>
                        <p style="margin:0 0 16px; font-size:15px; color:#4b5563; line-height:1.6;">
                          Hi <strong style="color:#111827;">' . $safeEmail . '</strong>,
                        </p>
                        <p style="margin:0 0 24px; font-size:15px; color:#4b5563; line-height:1.6;">
                          Your Career Institute account has been successfully deactivated.
                        </p>

                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:24px 0; background-color:#fef2f2; border-left:4px solid #ef4444; border-radius:4px;">
                          <tr>
                            <td style="padding:16px;">
                              <p style="margin:0; font-size:14px; color:#991b1b; line-height:1.6;">
                                Your account and all associated data will be <strong>permanently deleted in 30 days</strong>.
                                To cancel this, reactivate your account before the deadline.
                              </p>
                            </td>
                          </tr>
                        </table>
                      </td>
                    </tr>

                    <tr>
                      <td style="padding:0 32px 24px;">
                        <p style="margin:0 0 16px; font-size:14px; color:#6b7280; line-height:1.6;">
                          If you have any concerns, reach us at
                          <a href="mailto:careerinstitutepatna@gmail.com" style="color:#007BFF; text-decoration:none; font-weight:500;">careerinstitutepatna@gmail.com</a>
                          or visit our <a href="https://careerinstitute.co.in/servicePages/contactUs/" style="color:#007BFF; text-decoration:none; font-weight:500;">Contact Us</a> page.
                        </p>
                      </td>
                    </tr>

                    <tr>
                      <td style="padding:0 32px 32px;">
                        <hr style="border:none; border-top:1px solid #e5e7eb; margin:0 0 20px;">
                        <p style="margin:0 0 4px; font-size:14px; color:#4b5563;">Best regards,</p>
                        <p style="margin:0 0 4px; font-size:14px; font-weight:600; color:#111827;">The Career Institute Team</p>
                        <p style="margin:0; font-size:13px; color:#9ca3af; font-style:italic;">Your Future, Our Commitment.</p>
                      </td>
                    </tr>

                  </table>
                  
                  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;">
                    <tr>
                      <td align="center" style="padding:24px 20px; color:#9ca3af;">
                        <p style="margin:0 0 8px; font-size:12px; line-height:1.6;">
                          You received this because your email was associated with a
                          <a href="https://careerinstitute.co.in" style="color:#9ca3af; text-decoration:underline;">Career Institute</a> account.
                        </p>
                        <p style="margin:0; font-size:12px;">
                          K-180 Shashi Complex (2nd Floor), Kali Mandir Road, Kankarbagh, Patna 800020
                        </p>
                      </td>
                    </tr>
                  </table>

                </td>
              </tr>
            </table>
          </body>
          </html>';
  }

  function queueDeactivationAttemptEmail(PDO $db2, string $usercode, string $email): bool {
    return queueEmailRecord(
      db2: $db2,
      usercode: $usercode,
      recipient: $email,
      subject: 'Deactivation Attempt Notification | Career Institute',
      body: buildDeactivationAttemptEmailBody(email: $email));
  }

  # Email Body Constructor for Reactivation Attempts
  function buildReactivationAttemptEmailBody(string $email, array $deviceDetails): string {
    $safeEmail = htmlspecialchars(string: $email, flags: ENT_QUOTES, encoding: 'UTF-8');
    $safeIpAddress = htmlspecialchars(string: (string)($deviceDetails['ip_address'] ?? 'Unknown'), flags: ENT_QUOTES, encoding: 'UTF-8');
    $safeBrowser = htmlspecialchars(string: (string)($deviceDetails['browser'] ?? 'Unknown'), flags: ENT_QUOTES, encoding: 'UTF-8');
    $safeBrowserVersion = htmlspecialchars(string: (string)($deviceDetails['browser_version'] ?? 'Unknown'), flags: ENT_QUOTES, encoding: 'UTF-8');
    $safePlatform = htmlspecialchars(string: (string)($deviceDetails['platform'] ?? 'Unknown'), flags: ENT_QUOTES, encoding: 'UTF-8');
    $safeDeviceType = htmlspecialchars(string: (string)($deviceDetails['device_type'] ?? 'Unknown'), flags: ENT_QUOTES, encoding: 'UTF-8');
    $safeTimestamp = htmlspecialchars(
      string: function_exists(function: 'getCurrentTimestamp') ? getCurrentTimestamp() : date(format: 'd/m/Y H:i:s'), flags: ENT_QUOTES, encoding: 'UTF-8'
    );

    $rows = [
      ['Time', $safeTimestamp],
      ['IP Address', $safeIpAddress],
      ['Browser', trim(string: $safeBrowser . ' ' . $safeBrowserVersion)],
      ['Platform', $safePlatform],
      ['Device Type', $safeDeviceType],
    ];

    $tableRows = '';
    foreach ($rows as $i => [$label, $value]) {
      $bg = $i % 2 === 0 ? '#f9fafb' : '#ffffff';
      $tableRows .= '
      <tr>
        <td style="padding:14px 16px; font-size:13px; color:#6b7280; background-color:' . $bg . '; width:120px; font-weight:600; border-bottom:1px solid #f3f4f6;">' . $label . '</td>
        <td style="padding:14px 16px; font-size:13px; color:#111827; background-color:' . $bg . '; font-weight:500; border-bottom:1px solid #f3f4f6;">' . $value . '</td>
      </tr>';
    }

    return '<!DOCTYPE html>
          <html lang="en">
          <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Account Reactivated</title>
          </head>
          <body style="margin:0; padding:0; background-color:#f4f7f9; font-family:-apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Helvetica, Arial, sans-serif;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f4f7f9; padding:20px 0;">
              <tr>
                <td align="center" style="padding:40px 16px;">
                  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px; background-color:#ffffff; border-radius:8px; overflow:hidden; box-shadow:0 4px 10px rgba(0,0,0,0.05);">

                    <tr>
                      <td align="center" style="background-color:#007BFF; padding:15px 24px;">
                        <h1 style="margin:0; font-size:28px; font-weight:700; color:#ffffff; letter-spacing:-0.5px;">Career Institute</h1>
                      </td>
                    </tr>

                    <tr>
                      <td style="padding:36px 32px 24px;">
                        <h2 style="margin:0 0 16px; font-size:20px; font-weight:600; color:#111827;">Account Reactivated</h2>
                        <p style="margin:0 0 24px; font-size:15px; color:#4b5563; line-height:1.6;">
                          A reactivation request was successfully completed for <strong style="color:#111827;">' . $safeEmail . '</strong>.
                          Here are the details of the session:
                        </p>

                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse; border-radius:8px; overflow:hidden; border:1px solid #e5e7eb;">
                          ' . $tableRows . '
                        </table>

                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:28px 0 0; background-color:#fffbeb; border-left:4px solid #f59e0b; border-radius:4px;">
                          <tr>
                            <td style="padding:16px;">
                              <p style="margin:0; font-size:14px; color:#92400e; line-height:1.6;">
                                <strong>Didn\'t do this?</strong> Change your password immediately or contact
                                <a href="mailto:careerinstitutepatna@gmail.com" style="color:#d97706; text-decoration:underline; font-weight:500;">Career Institute support</a> to secure your account.
                              </p>
                            </td>
                          </tr>
                        </table>
                      </td>
                    </tr>

                    <tr>
                      <td style="padding:0 32px 32px;">
                        <hr style="border:none; border-top:1px solid #e5e7eb; margin:0 0 20px;">
                        <p style="margin:0 0 4px; font-size:14px; color:#4b5563;">Best regards,</p>
                        <p style="margin:0 0 4px; font-size:14px; font-weight:600; color:#111827;">The Career Institute Team</p>
                        <p style="margin:0; font-size:13px; color:#9ca3af; font-style:italic;">Your Future, Our Commitment.</p>
                      </td>
                    </tr>

                  </table>
                  
                  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;">
                    <tr>
                      <td align="center" style="padding:24px 20px; color:#9ca3af;">
                        <p style="margin:0 0 8px; font-size:12px; line-height:1.6;">
                          You received this because a reactivation was detected on your
                          <a href="https://careerinstitute.co.in" style="color:#9ca3af; text-decoration:underline;">Career Institute</a> account.
                        </p>
                        <p style="margin:0; font-size:12px;">
                          K-180 Shashi Complex (2nd Floor), Kali Mandir Road, Kankarbagh, Patna 800020
                        </p>
                      </td>
                    </tr>
                  </table>

                </td>
              </tr>
            </table>
          </body>
          </html>';
  }

  function queueReactivationAttemptEmail(PDO $db2, string $usercode, string $email, array $deviceDetails): bool {
    return queueEmailRecord(
      db2: $db2,
      usercode: $usercode,
      recipient: $email,
      subject: 'Account Reactivation Notification | Career Institute',
      body: buildReactivationAttemptEmailBody(email: $email, deviceDetails: $deviceDetails));
  }

  # Email Body Constructor for Faculty Registration
  function buildFacultyRegistrationEmailBody(string $email, string $referenceCode): string {
    $safeEmail = htmlspecialchars(string: $email, flags: ENT_QUOTES, encoding: 'UTF-8');
    $safeReferenceCode = htmlspecialchars(string: $referenceCode, flags: ENT_QUOTES, encoding: 'UTF-8');

    return '<!DOCTYPE html>
          <html lang="en">
          <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Account Activation</title>
          </head>
          <body style="margin:0; padding:0; background-color:#f4f7f9; font-family:-apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Helvetica, Arial, sans-serif;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f4f7f9; padding:20px 0;">
              <tr>
                <td align="center" style="padding:40px 16px;">
                  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px; background-color:#ffffff; border-radius:8px; overflow:hidden; box-shadow:0 4px 10px rgba(0,0,0,0.05);">
                    <tr>
                      <td align="center" style="background-color:#007BFF; padding:15px 24px;">
                        <h1 style="margin:0; font-size:28px; font-weight:700; color:#ffffff; letter-spacing:-0.5px;">Career Institute</h1>
                      </td>
                    </tr>
                    <tr>
                      <td style="padding:36px 32px 16px;">
                        <h2 style="margin:0 0 16px; font-size:20px; font-weight:600; color:#111827;">
                          Welcome, ' . $safeEmail . '!
                        </h2>
                        <p style="margin:0 0 16px; font-size:15px; color:#4b5563; line-height:1.6;">
                          Thank you for creating an account with Career Institute.
                        </p>
                        <p style="margin:0 0 24px; font-size:15px; color:#4b5563; line-height:1.6;">
                          Use the below reference code as your password for logging into your account.
                        </p>
                      </td>
                    </tr>

                    <tr>
                      <td align="center" style="padding:0 32px 24px;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                          <tr>
                            <td align="center" style="background-color:#f8faff; border:2px dashed #007BFF; border-radius:6px; padding:16px;">
                              <span style="display:inline-block; font-size:24px; font-weight:700; letter-spacing:4px; color:#007BFF;">
                                ' . $safeReferenceCode . '
                              </span>
                            </td>
                          </tr>
                        </table>
                      </td>
                    </tr>

                    <tr>
                      <td style="padding:0 32px 24px;">
                        <p style="margin:0 0 16px; font-size:14px; color:#6b7280; line-height:1.6;">
                          If you did not create an account with Career Institute, you can safely ignore this email.
                          If you have any concerns, please contact us at
                          <a href="mailto:careerinstitutepatna@gmail.com" style="color:#007BFF; text-decoration:none; font-weight:500;">careerinstitutepatna@gmail.com</a>
                          or visit our
                          <a href="https://careerinstitute.co.in/contactUs/" style="color:#007BFF; text-decoration:none; font-weight:500;">Contact Us</a> page.
                        </p>
                      </td>
                    </tr>

                    <tr>
                      <td style="padding:0 32px 32px;">
                        <hr style="border:none; border-top:1px solid #e5e7eb; margin:0 0 20px;">
                        <p style="margin:0 0 4px; font-size:14px; color:#4b5563;">Best regards,</p>
                        <p style="margin:0 0 4px; font-size:14px; font-weight:600; color:#111827;">The Career Institute Team</p>
                        <p style="margin:0; font-size:13px; color:#9ca3af; font-style:italic;">Your Future, Our Commitment.</p>
                      </td>
                    </tr>

                  </table>
                  
                  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;">
                    <tr>
                      <td align="center" style="padding:24px 20px; color:#9ca3af;">
                        <p style="margin:0 0 8px; font-size:12px; line-height:1.6;">
                          You are receiving this email because your email address was used to create an account at
                          <a href="https://careerinstitute.co.in" style="color:#9ca3af; text-decoration:underline;">Career Institute</a>.
                        </p>
                        <p style="margin:0; font-size:12px;">
                          K-180 Shashi Complex (2nd Floor), Kali Mandir Road, Kankarbagh, Patna 800020
                        </p>
                      </td>
                    </tr>
                  </table>

                </td>
              </tr>
            </table>
          </body>
          </html>';
  }

  function queueFacultyRegistrationEmail(PDO $db2, string $usercode, string $email, string $refCode): bool {
    return queueEmailRecord(
      db2: $db2,
      usercode: $usercode,
      recipient: $email,
      subject: 'Faculty Account Created | Career Institute',
      body: buildFacultyRegistrationEmailBody(email: $email, referenceCode: $refCode));
  }

  # Builds the alternative text body for a queued email
  function buildQueuedEmailAltBody(string $htmlBody): string {
    $text = preg_replace(pattern: '/<br\s*\/?>/i', replacement: "\n", subject: $htmlBody);
    $text = strip_tags(string: $text);
    $text = html_entity_decode(string: $text, flags: ENT_QUOTES, encoding: 'UTF-8');
    $text = preg_replace(pattern: '/^[ \t]+|[ \t]+$/m', replacement: '', subject: $text);
    $text = preg_replace(pattern: "/\n{3,}/", replacement: "\n\n", subject: $text);

    return trim(string: $text);
  }

  function sendQueuedEmailRecord(PDO $db2, array $record, string $usercode): bool {
    $recipient = trim(string: (string)($record['email_recipient'] ?? ''));
    $subject = trim(string: (string)($record['email_subject'] ?? ''));
    $body = trim(string: (string)($record['email_body'] ?? ''));

    if (!filter_var(value: $recipient, filter: FILTER_VALIDATE_EMAIL) || $subject === '' || $body === '') {
      return false;
    }

    $mail = createConfiguredMailer(db2: $db2, usercode: $usercode);
    try {
      $mail->addAddress(address: $recipient);
    }
    catch (Exception $ex) {
      logAppError(
        db2: $db2,
        errorCode: ERR_FUNC_ML_P_001,
        usercode: !empty($usercode) ? $usercode : null,
        userRole: !empty($usercode) ? getUserRoleUsingUsercode(usercode: $usercode) : null,
        url: getCurrentURL(),
        detail: 'Error occurred while parsing email: ' . $ex->getMessage()
      );
    }
    $mail->isHTML();
    $mail->Subject = $subject;
    $mail->Body = $body;
    $mail->AltBody = buildQueuedEmailAltBody(htmlBody: $body);

    try {
      return $mail->send();
    }
    catch (Exception $ex) {
      logAppError(
        db2: $db2,
        errorCode: ERR_FUNC_ML_S_001,
        usercode: !empty($usercode) ? $usercode : null,
        userRole: !empty($usercode) ? getUserRoleUsingUsercode(usercode: $usercode) : null,
        url: getCurrentURL(),
        detail: 'Error occurred while sending email: ' . $ex->getMessage()
      );
      return false;
    }
  }
