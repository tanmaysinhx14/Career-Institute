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
                              Welcome, ' . $safeEmail . '!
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
                                    ' . $safeReferenceCode . '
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
              <title>Account Approved</title>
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
                            Welcome back, ' . $safeEmail . '!
                          </h2>
                          <p style="margin:0 0 12px 0; font-size:14px; line-height:1.6;">
                            We are pleased to inform you that your account has been approved by the administrator.
                          </p>
                          <p style="margin:0 0 12px 0; font-size:14px; line-height:1.6;">
                            You can now log in to the portal using your registered credentials.
                          </p>
                        </td>
                      </tr>

                      <tr>
                        <td align="center" style="padding:10px 25px 20px 25px;">
                          <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                            <tr>
                              <td align="center" bgcolor="#007BFF" style="border-radius:4px;">
                                <a href="https://careerinstitute.co.in/" target="_blank"
                                  style="display:inline-block; padding:10px 24px; font-family:Arial, sans-serif; font-size:14px; font-weight:bold; color:#ffffff; text-decoration:none; border-radius:4px;">
                                  Log In Now
                                </a>
                              </td>
                            </tr>
                          </table>
                        </td>
                      </tr>

                      <tr>
                        <td style="padding:0 25px 20px 25px; font-family:Arial, sans-serif; color:#333333;">
                          <p style="margin:0 0 12px 0; font-size:14px; line-height:1.6;">
                            If you have any questions, please contact us at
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
                            You are receiving this email because you have an active account at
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
                        A password reset request was received for <strong>' . escapeOutput(value: $safeEmail) . '</strong>.
                      </p>
                      <p style="margin:0 0 18px 0; font-size:14px; line-height:1.6;">
                        Use the following One-Time Password (OTP) to continue:
                      </p>
                      <table role="presentation" cellpadding="0" cellspacing="0" align="center" style="margin:22px auto;">
                        <tr>
                          <td align="center" style="padding:14px 26px; font-size:20px; letter-spacing:3px; font-weight:bold; font-family:Courier New, monospace; color:#333333; background-color:#f8f9fb; border:2px dashed #007BFF;">
                            ' . $safeOtp . '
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
      string: function_exists(function: 'getCurrentTimestamp') ? getCurrentTimestamp() : date(format: 'd/m/Y H:i:s'), flags: ENT_QUOTES, encoding: 'UTF-8');

    $rows = [['Time', $safeTimestamp], ['IP Address', $safeIpAddress], ['Browser', $safeBrowser . ' ' . $safeBrowserVersion], ['Platform', $safePlatform], ['Device Type', $safeDeviceType],];

    $tableRows = '';
    foreach ($rows as $i => [$label, $value]) {
      $bg = $i % 2 === 0 ? '#f9fafb' : '#ffffff';
      $tableRows .= '
        <tr>
          <td style="padding:10px 14px; font-size:13px; color:#6b7280; background-color:' . $bg . '; border:1px solid #e5e7eb; width:120px; font-weight:bold;">' . $label . '</td>
          <td style="padding:10px 14px; font-size:13px; color:#1a1a2e; background-color:' . $bg . '; border:1px solid #e5e7eb;">' . $value . '</td>
        </tr>';
    }

    return '<!DOCTYPE html>
            <html lang="en">
            <head>
              <meta charset="UTF-8">
              <meta name="viewport" content="width=device-width, initial-scale=1.0">
              <title>Password Change Notification</title>
            </head>
            <body style="margin:0; padding:0; background-color:#f0f4f8; font-family:Arial, sans-serif;">
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                <tr>
                  <td align="center" style="padding:40px 16px;">
                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px; background-color:#ffffff; border-radius:8px; overflow:hidden; box-shadow:0 2px 8px rgba(0,0,0,0.08);">

                      <tr>
                        <td align="center" style="background-color:#007BFF; padding:28px 24px;">
                          <h1 style="margin:0; font-size:22px; color:#ffffff; letter-spacing:1px;">Career Institute</h1>
                          <p style="margin:6px 0 0; font-size:13px; color:#cce5ff;">careerinstitute.co.in</p>
                        </td>
                      </tr>

                      <tr>
                        <td style="padding:36px 32px 24px;">
                          <h2 style="margin:0 0 16px; font-size:18px; color:#1a1a2e;">Password Changed</h2>
                          <p style="margin:0 0 20px; font-size:14px; color:#444444; line-height:1.7;">
                            Your password has been changed for <strong style="color:#1a1a2e;">' . $safeEmail . '</strong>.
                            Here are the details:
                          </p>

                          <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse; border-radius:6px; overflow:hidden; border:1px solid #e5e7eb;">
                            ' . $tableRows . '
                          </table>

                          <table role="presentation" cellpadding="0" cellspacing="0" style="margin:24px 0 0;">
                            <tr>
                              <td style="background-color:#fff8f0; border-left:4px solid #f59e0b; border-radius:0 4px 4px 0; padding:12px 16px;">
                                <p style="margin:0; font-size:13px; color:#92400e; line-height:1.7;">
                                  <strong>Not you?</strong> Contact 
                                  <a href="mailto:careerinstitutepatna@gmail.com" style="color:#007BFF; text-decoration:none;">Career Institute support</a>.
                                </p>
                              </td>
                            </tr>
                          </table>
                        </td>
                      </tr>

                      <tr>
                        <td style="padding:0 32px 32px;">
                          <hr style="border:none; border-top:1px solid #e5e7eb; margin:0 0 20px;">
                          <p style="margin:0 0 4px; font-size:13px; color:#444444;">Best regards,</p>
                          <p style="margin:0 0 2px; font-size:13px; font-weight:bold; color:#1a1a2e;">The Career Institute Team</p>
                          <p style="margin:0; font-size:12px; color:#9ca3af; font-style:italic;">Your Future, Our Commitment.</p>
                        </td>
                      </tr>

                      <tr>
                        <td align="center" style="background-color:#f9fafb; border-top:1px solid #e5e7eb; padding:16px 24px;">
                          <p style="margin:0 0 4px; font-size:11px; color:#9ca3af; line-height:1.6;">
                            You received this because a sensitive account activity was detected on your
                            <a href="https://careerinstitute.co.in" style="color:#007BFF; text-decoration:none;">Career Institute</a> account.
                          </p>
                          <p style="margin:0; font-size:11px; color:#9ca3af;">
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

  # Email Body Constructor for Login Attempts
  function buildLoginAttemptEmailBody(string $email, array $deviceDetails): string {
    $safeEmail = htmlspecialchars(string: $email, flags: ENT_QUOTES, encoding: 'UTF-8');
    $safeIpAddress = htmlspecialchars(string: (string)($deviceDetails['ip_address'] ?? 'Unknown'), flags: ENT_QUOTES, encoding: 'UTF-8');
    $safeBrowser = htmlspecialchars(string: (string)($deviceDetails['browser'] ?? 'Unknown'), flags: ENT_QUOTES, encoding: 'UTF-8');
    $safeBrowserVersion = htmlspecialchars(string: (string)($deviceDetails['browser_version'] ?? 'Unknown'), flags: ENT_QUOTES, encoding: 'UTF-8');
    $safePlatform = htmlspecialchars(string: (string)($deviceDetails['platform'] ?? 'Unknown'), flags: ENT_QUOTES, encoding: 'UTF-8');
    $safeDeviceType = htmlspecialchars(string: (string)($deviceDetails['device_type'] ?? 'Unknown'), flags: ENT_QUOTES, encoding: 'UTF-8');
    $safeTimestamp = htmlspecialchars(
      string: function_exists(function: 'getCurrentTimestamp') ? getCurrentTimestamp() : date(format: 'd/m/Y H:i:s'), flags: ENT_QUOTES, encoding: 'UTF-8');

    $rows = [['Time', $safeTimestamp], ['IP Address', $safeIpAddress], ['Browser', $safeBrowser . ' ' . $safeBrowserVersion], ['Platform', $safePlatform], ['Device Type', $safeDeviceType],];

    $tableRows = '';
    foreach ($rows as $i => [$label, $value]) {
      $bg = $i % 2 === 0 ? '#f9fafb' : '#ffffff';
      $tableRows .= '
        <tr>
          <td style="padding:10px 14px; font-size:13px; color:#6b7280; background-color:' . $bg . '; border:1px solid #e5e7eb; width:120px; font-weight:bold;">' . $label . '</td>
          <td style="padding:10px 14px; font-size:13px; color:#1a1a2e; background-color:' . $bg . '; border:1px solid #e5e7eb;">' . $value . '</td>
        </tr>';
    }

    return '<!DOCTYPE html>
            <html lang="en">
            <head>
              <meta charset="UTF-8">
              <meta name="viewport" content="width=device-width, initial-scale=1.0">
              <title>New Login Detected</title>
            </head>
            <body style="margin:0; padding:0; background-color:#f0f4f8; font-family:Arial, sans-serif;">
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                <tr>
                  <td align="center" style="padding:40px 16px;">
                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px; background-color:#ffffff; border-radius:8px; overflow:hidden; box-shadow:0 2px 8px rgba(0,0,0,0.08);">

                      <tr>
                        <td align="center" style="background-color:#007BFF; padding:28px 24px;">
                          <h1 style="margin:0; font-size:22px; color:#ffffff; letter-spacing:1px;">Career Institute</h1>
                          <p style="margin:6px 0 0; font-size:13px; color:#cce5ff;">careerinstitute.co.in</p>
                        </td>
                      </tr>

                      <tr>
                        <td style="padding:36px 32px 24px;">
                          <h2 style="margin:0 0 16px; font-size:18px; color:#1a1a2e;">New Login Detected</h2>
                          <p style="margin:0 0 20px; font-size:14px; color:#444444; line-height:1.7;">
                            A successful login was recorded for <strong style="color:#1a1a2e;">' . $safeEmail . '</strong>.
                            Here are the details:
                          </p>

                          <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse; border-radius:6px; overflow:hidden; border:1px solid #e5e7eb;">
                            ' . $tableRows . '
                          </table>

                          <table role="presentation" cellpadding="0" cellspacing="0" style="margin:24px 0 0;">
                            <tr>
                              <td style="background-color:#fff8f0; border-left:4px solid #f59e0b; border-radius:0 4px 4px 0; padding:12px 16px;">
                                <p style="margin:0; font-size:13px; color:#92400e; line-height:1.7;">
                                  <strong>Not you?</strong> Change your password immediately or contact
                                  <a href="mailto:careerinstitutepatna@gmail.com" style="color:#007BFF; text-decoration:none;">Career Institute support</a>.
                                </p>
                              </td>
                            </tr>
                          </table>
                        </td>
                      </tr>

                      <tr>
                        <td style="padding:0 32px 32px;">
                          <hr style="border:none; border-top:1px solid #e5e7eb; margin:0 0 20px;">
                          <p style="margin:0 0 4px; font-size:13px; color:#444444;">Best regards,</p>
                          <p style="margin:0 0 2px; font-size:13px; font-weight:bold; color:#1a1a2e;">The Career Institute Team</p>
                          <p style="margin:0; font-size:12px; color:#9ca3af; font-style:italic;">Your Future, Our Commitment.</p>
                        </td>
                      </tr>

                      <tr>
                        <td align="center" style="background-color:#f9fafb; border-top:1px solid #e5e7eb; padding:16px 24px;">
                          <p style="margin:0 0 4px; font-size:11px; color:#9ca3af; line-height:1.6;">
                            You received this because a login was detected on your
                            <a href="https://careerinstitute.co.in" style="color:#007BFF; text-decoration:none;">Career Institute</a> account.
                          </p>
                          <p style="margin:0; font-size:11px; color:#9ca3af;">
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
            <body style="margin:0; padding:0; background-color:#f0f4f8; font-family:Arial, sans-serif;">
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                <tr>
                  <td align="center" style="padding:40px 16px;">
                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px; background-color:#ffffff; border-radius:8px; overflow:hidden; box-shadow:0 2px 8px rgba(0,0,0,0.08);">

                      <tr>
                        <td align="center" style="background-color:#007BFF; padding:28px 24px;">
                          <h1 style="margin:0; font-size:22px; color:#ffffff; letter-spacing:1px;">Career Institute</h1>
                          <p style="margin:6px 0 0; font-size:13px; color:#cce5ff;">careerinstitute.co.in</p>
                        </td>
                      </tr>

                      <tr>
                        <td style="padding:36px 32px 24px;">
                          <h2 style="margin:0 0 16px; font-size:18px; color:#1a1a2e;">Account Deactivated</h2>
                          <p style="margin:0 0 12px; font-size:14px; color:#444444; line-height:1.7;">
                            Hi <strong style="color:#1a1a2e;">' . $safeEmail . '</strong>,
                          </p>
                          <p style="margin:0 0 12px; font-size:14px; color:#444444; line-height:1.7;">
                            Your Career Institute account has been successfully deactivated.
                          </p>

                          <table role="presentation" cellpadding="0" cellspacing="0" style="margin:20px 0;">
                            <tr>
                              <td style="background-color:#fef2f2; border-left:4px solid #ef4444; border-radius:0 4px 4px 0; padding:12px 16px;">
                                <p style="margin:0; font-size:13px; color:#7f1d1d; line-height:1.7;">
                                  Your account and all associated data will be <strong>permanently deleted in 30 days</strong>.
                                  To cancel this, reactivate your account before the deadline.
                                </p>
                              </td>
                            </tr>
                          </table>

                          <p style="margin:0; font-size:14px; color:#444444; line-height:1.7;">
                            If you have any concerns, reach us at
                            <a href="mailto:careerinstitutepatna@gmail.com" style="color:#007BFF; text-decoration:none;">careerinstitutepatna@gmail.com</a>
                            or visit our <a href="https://careerinstitute.co.in/servicePages/contactUs/" style="color:#007BFF; text-decoration:none;">Contact Us</a> page.
                          </p>
                        </td>
                      </tr>

                      <tr>
                        <td style="padding:0 32px 32px;">
                          <hr style="border:none; border-top:1px solid #e5e7eb; margin:0 0 20px;">
                          <p style="margin:0 0 4px; font-size:13px; color:#444444;">Best regards,</p>
                          <p style="margin:0 0 2px; font-size:13px; font-weight:bold; color:#1a1a2e;">The Career Institute Team</p>
                          <p style="margin:0; font-size:12px; color:#9ca3af; font-style:italic;">Your Future, Our Commitment.</p>
                        </td>
                      </tr>

                      <tr>
                        <td align="center" style="background-color:#f9fafb; border-top:1px solid #e5e7eb; padding:16px 24px;">
                          <p style="margin:0 0 4px; font-size:11px; color:#9ca3af; line-height:1.6;">
                            You received this because your email was associated with a
                            <a href="https://careerinstitute.co.in" style="color:#007BFF; text-decoration:none;">Career Institute</a> account.
                          </p>
                          <p style="margin:0; font-size:11px; color:#9ca3af;">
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
      string: function_exists(function: 'getCurrentTimestamp') ? getCurrentTimestamp() : date(format: 'd/m/Y H:i:s'), flags: ENT_QUOTES, encoding: 'UTF-8');

    $rows = [['Time', $safeTimestamp], ['IP Address', $safeIpAddress], ['Browser', $safeBrowser . ' ' . $safeBrowserVersion], ['Platform', $safePlatform], ['Device Type', $safeDeviceType],];

    $tableRows = '';
    foreach ($rows as $i => [$label, $value]) {
      $bg = $i % 2 === 0 ? '#f9fafb' : '#ffffff';
      $tableRows .= '
        <tr>
          <td style="padding:10px 14px; font-size:13px; color:#6b7280; background-color:' . $bg . '; border:1px solid #e5e7eb; width:120px; font-weight:bold;">' . $label . '</td>
          <td style="padding:10px 14px; font-size:13px; color:#1a1a2e; background-color:' . $bg . '; border:1px solid #e5e7eb;">' . $value . '</td>
        </tr>';
    }

    return '<!DOCTYPE html>
            <html lang="en">
            <head>
              <meta charset="UTF-8">
              <meta name="viewport" content="width=device-width, initial-scale=1.0">
              <title>Account Reactivated</title>
            </head>
            <body style="margin:0; padding:0; background-color:#f0f4f8; font-family:Arial, sans-serif;">
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                <tr>
                  <td align="center" style="padding:40px 16px;">
                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px; background-color:#ffffff; border-radius:8px; overflow:hidden; box-shadow:0 2px 8px rgba(0,0,0,0.08);">

                      <tr>
                        <td align="center" style="background-color:#007BFF; padding:28px 24px;">
                          <h1 style="margin:0; font-size:22px; color:#ffffff; letter-spacing:1px;">Career Institute</h1>
                          <p style="margin:6px 0 0; font-size:13px; color:#cce5ff;">careerinstitute.co.in</p>
                        </td>
                      </tr>

                      <tr>
                        <td style="padding:36px 32px 24px;">
                          <h2 style="margin:0 0 16px; font-size:18px; color:#1a1a2e;">Account Reactivated</h2>
                          <p style="margin:0 0 20px; font-size:14px; color:#444444; line-height:1.7;">
                            A reactivation request was completed for <strong style="color:#1a1a2e;">' . $safeEmail . '</strong>.
                            Here are the details:
                          </p>

                          <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse; border-radius:6px; overflow:hidden; border:1px solid #e5e7eb;">
                            ' . $tableRows . '
                          </table>

                          <table role="presentation" cellpadding="0" cellspacing="0" style="margin:24px 0 0;">
                            <tr>
                              <td style="background-color:#fff8f0; border-left:4px solid #f59e0b; border-radius:0 4px 4px 0; padding:12px 16px;">
                                <p style="margin:0; font-size:13px; color:#92400e; line-height:1.7;">
                                  <strong>Not you?</strong> Change your password immediately or contact
                                  <a href="mailto:careerinstitutepatna@gmail.com" style="color:#007BFF; text-decoration:none;">Career Institute support</a>.
                                </p>
                              </td>
                            </tr>
                          </table>
                        </td>
                      </tr>

                      <tr>
                        <td style="padding:0 32px 32px;">
                          <hr style="border:none; border-top:1px solid #e5e7eb; margin:0 0 20px;">
                          <p style="margin:0 0 4px; font-size:13px; color:#444444;">Best regards,</p>
                          <p style="margin:0 0 2px; font-size:13px; font-weight:bold; color:#1a1a2e;">The Career Institute Team</p>
                          <p style="margin:0; font-size:12px; color:#9ca3af; font-style:italic;">Your Future, Our Commitment.</p>
                        </td>
                      </tr>

                      <tr>
                        <td align="center" style="background-color:#f9fafb; border-top:1px solid #e5e7eb; padding:16px 24px;">
                          <p style="margin:0 0 4px; font-size:11px; color:#9ca3af; line-height:1.6;">
                            You received this because a reactivation was detected on your
                            <a href="https://careerinstitute.co.in" style="color:#007BFF; text-decoration:none;">Career Institute</a> account.
                          </p>
                          <p style="margin:0; font-size:11px; color:#9ca3af;">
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
                            Welcome, ' . $safeEmail . '!
                          </h2>
                          <p style="margin:0 0 12px 0; font-size:14px; line-height:1.6;">
                            Thank you for creating an account with Career Institute.
                          </p>
                          <p style="margin:0 0 12px 0; font-size:14px; line-height:1.6;">
                            Use the below reference code as your password for logging into your account.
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
                                  ' . $safeReferenceCode . '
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
    $text = strip_tags($text);
    $text = html_entity_decode(string: $text, flags: ENT_QUOTES, encoding: 'UTF-8');
    $text = preg_replace(pattern: '/^[ \t]+|[ \t]+$/m', replacement: '', subject: $text);
    $text = preg_replace(pattern: "/\n{3,}/", replacement: "\n\n", subject: $text);

    return trim($text);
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
