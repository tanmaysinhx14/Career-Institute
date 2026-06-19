<?php
  function createConfiguredMailer(bool $throwExceptions = true): \PHPMailer\PHPMailer\PHPMailer {
    $username = $_ENV['ML1_USERNAME'] ?? getenv('ML1_USERNAME') ?: null;
    $password = $_ENV['ML1_PASSWORD'] ?? getenv('ML1_PASSWORD') ?: null;

    if ($username === null || $password === null) {
      throw new RuntimeException('Mail credentials are missing.');
    }

    $mail = new \PHPMailer\PHPMailer\PHPMailer($throwExceptions);
    $mail->SMTPDebug = 0;
    $mail->isSMTP();
    $mail->Host = $_ENV['ML1_HOST'] ?? getenv('ML1_HOST') ?: 'smtp.hostinger.com';
    $mail->SMTPAuth = true;
    $mail->Username = $username;
    $mail->Password = $password;
    $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = (int) ($_ENV['ML1_PORT'] ?? getenv('ML1_PORT') ?: 587);
    $mail->setFrom(
      $_ENV['ML1_FROM_ADDRESS'] ?? getenv('ML1_FROM_ADDRESS') ?: 'mail@careerinstitute.co.in',
      $_ENV['ML1_FROM_NAME'] ?? getenv('ML1_FROM_NAME') ?: 'Career Institute'
    );

    return $mail;
  }

  function queueEmailRecord(PDO $db, string $userCode, string $recipient, string $subject, string $body): bool {
    $userCode = trim($userCode);
    $recipient = trim($recipient);
    $subject = trim($subject);
    $body = trim($body);

    if ($userCode === '' || !filter_var($recipient, FILTER_VALIDATE_EMAIL) || $subject === '' || $body === '') {
      return false;
    }

    $STMT_insertEmailRecords = 'INSERT INTO email_records (email_usercode, email_subject, email_body, email_recipient)
                                VALUES (:usercode, :subject, :body, :recipient)';
    $currentAttemptForInsertingEmailRecords = 0;
    $maxAttemptsForInsertingEmailRecords = 3;

    while ($currentAttemptForInsertingEmailRecords < $maxAttemptsForInsertingEmailRecords) {
      try {
        $insertEmailRecord = $db->prepare($STMT_insertEmailRecords);
        $insertEmailRecord->bindValue(':usercode', $userCode, PDO::PARAM_STR);
        $insertEmailRecord->bindValue(':subject', $subject, PDO::PARAM_STR);
        $insertEmailRecord->bindValue(':body', $body, PDO::PARAM_STR);
        $insertEmailRecord->bindValue(':recipient', $recipient, PDO::PARAM_STR);

        return $insertEmailRecord->execute();
      }
      catch (PDOException $ex) {
        $currentAttemptForInsertingEmailRecords++;

        if (!isRetryablePdoException($ex) || ($currentAttemptForInsertingEmailRecords === $maxAttemptsForInsertingEmailRecords - 1) ) {
          return false;
        }

        sleep(5);
      }
    }

    return false;
  }

  # Email Body Constructor for Password Reset OTP
  function buildPasswordResetOtpEmailBody(string $email, int $otp): string {
    $safeEmail = htmlspecialchars($email, ENT_QUOTES, 'UTF-8');
    $safeOtp = htmlspecialchars((string) $otp, ENT_QUOTES, 'UTF-8');

    return '<!DOCTYPE html>
            <html lang="en">
            <head>
              <meta charset="UTF-8">
              <meta name="viewport" content="width=device-width, initial-scale=1.0">
              <title>Password Reset OTP</title>
            </head>
            <body style="margin:0; padding:0; background-color:#f0f4f8; font-family:Arial, sans-serif;">
              <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                <tr>
                  <td align="center" style="padding:40px 16px;">
                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px; background-color:#ffffff; border-radius:8px; overflow:hidden; box-shadow:0 2px 8px rgba(0,0,0,0.08);">

                      <tr>
                        <td align="center" style="background-color:#007BFF; padding:28px 24px;">
                          <h1 style="margin:0; font-size:22px; color:#ffffff; letter-spacing:0.5px;">Career Institute</h1>
                          <p style="margin:6px 0 0; font-size:13px; color:#cce5ff;">careerinstitute.co.in</p>
                        </td>
                      </tr>

                      <tr>
                        <td style="padding:36px 32px 24px;">
                          <h2 style="margin:0 0 16px; font-size:18px; color:#1a1a2e;">Password Reset Request</h2>
                          <p style="margin:0 0 12px; font-size:14px; color:#444444; line-height:1.7;">
                            A password reset was requested for <strong style="color:#1a1a2e;">' . $safeEmail . '</strong>.
                            Use the OTP below to proceed. It is valid for a limited time.
                          </p>

                          <table role="presentation" cellpadding="0" cellspacing="0" align="center" style="margin:28px auto;">
                            <tr>
                              <td align="center" style="background-color:#f0f7ff; border:2px dashed #007BFF; border-radius:6px; padding:16px 40px;">
                                <p style="margin:0 0 4px; font-size:11px; color:#6b7280; text-transform:uppercase; letter-spacing:1px;">One-Time Password</p>
                                <p style="margin:0; font-size:28px; font-weight:bold; letter-spacing:6px; color:#007BFF; font-family:\'Courier New\', monospace;">' . $safeOtp . '</p>
                              </td>
                            </tr>
                          </table>

                          <p style="margin:0; font-size:13px; color:#6b7280; line-height:1.7;">
                            If you did not request a password reset, you can safely ignore this email. No changes will be made to your account.
                          </p>
                        </td>
                      </tr>

                      <tr>
                        <td style="padding:0 32px 32px;">
                          <hr style="border:none; border-top:1px solid #e5e7eb; margin:0 0 20px;">
                          <p style="margin:0 0 4px; font-size:13px; color:#444444; line-height:1.6;">Best regards,</p>
                          <p style="margin:0 0 2px; font-size:13px; font-weight:bold; color:#1a1a2e;">The Career Institute Team</p>
                          <p style="margin:0; font-size:12px; color:#9ca3af; font-style:italic;">Your Future, Our Commitment.</p>
                        </td>
                      </tr>

                      <tr>
                        <td align="center" style="background-color:#f9fafb; border-top:1px solid #e5e7eb; padding:16px 24px;">
                          <p style="margin:0 0 4px; font-size:11px; color:#9ca3af; line-height:1.6;">
                            You received this email because your account at
                            <a href="https://careerinstitute.co.in" style="color:#007BFF; text-decoration:none;">careerinstitute.co.in</a>
                            triggered a password reset.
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

  function queuePasswordResetOtp(PDO $db, string $userCode, string $email, int $otp): bool {
    return queueEmailRecord(
      $db,
      $userCode,
      $email,
      'Password Change OTP | Career Institute',
      buildPasswordResetOtpEmailBody($email, $otp)
    );
  }

  # Email Body Constructor for Password Reset Success
  function buildPasswordResetSuccessEmailBody(string $email, array $deviceDetails): string {
    $safeEmail = htmlspecialchars($email, ENT_QUOTES, 'UTF-8');
    $safeIpAddress = htmlspecialchars((string) ($deviceDetails['ip_address'] ?? 'Unknown'), ENT_QUOTES, 'UTF-8');
    $safeBrowser = htmlspecialchars((string) ($deviceDetails['browser'] ?? 'Unknown'), ENT_QUOTES, 'UTF-8');
    $safeBrowserVersion = htmlspecialchars((string) ($deviceDetails['browser_version'] ?? 'Unknown'), ENT_QUOTES, 'UTF-8');
    $safePlatform = htmlspecialchars((string) ($deviceDetails['platform'] ?? 'Unknown'), ENT_QUOTES, 'UTF-8');
    $safeDeviceType = htmlspecialchars((string) ($deviceDetails['device_type'] ?? 'Unknown'), ENT_QUOTES, 'UTF-8');
    $safeTimestamp = htmlspecialchars(
      function_exists('getCurrentTimestamp') ? getCurrentTimestamp() : date('d/m/Y H:i:s'),
      ENT_QUOTES,
      'UTF-8'
    );

    $rows = [
      ['Time',        $safeTimestamp],
      ['IP Address',  $safeIpAddress],
      ['Browser',     $safeBrowser . ' ' . $safeBrowserVersion],
      ['Platform',    $safePlatform],
      ['Device Type', $safeDeviceType],
    ];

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
                          <h1 style="margin:0; font-size:22px; color:#ffffff; letter-spacing:0.5px;">Career Institute</h1>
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
                            You received this because a sensetive account activity was detected on your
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

  function queuePasswordResetSuccessEmail(PDO $db, string $userCode, string $email, array $deviceDetails): bool {
    return queueEmailRecord(
      $db,
      $userCode,
      $email,
      'Password Change Notification | Career Institute',
      buildPasswordResetSuccessEmailBody($email, $deviceDetails)
    );
  }

  # Email Body Constructor for Login Attempts
  function buildNewLoginAttemptEmailBody(string $email, array $deviceDetails): string {
    $safeEmail = htmlspecialchars($email, ENT_QUOTES, 'UTF-8');
    $safeIpAddress = htmlspecialchars((string) ($deviceDetails['ip_address'] ?? 'Unknown'), ENT_QUOTES, 'UTF-8');
    $safeBrowser = htmlspecialchars((string) ($deviceDetails['browser'] ?? 'Unknown'), ENT_QUOTES, 'UTF-8');
    $safeBrowserVersion = htmlspecialchars((string) ($deviceDetails['browser_version'] ?? 'Unknown'), ENT_QUOTES, 'UTF-8');
    $safePlatform = htmlspecialchars((string) ($deviceDetails['platform'] ?? 'Unknown'), ENT_QUOTES, 'UTF-8');
    $safeDeviceType = htmlspecialchars((string) ($deviceDetails['device_type'] ?? 'Unknown'), ENT_QUOTES, 'UTF-8');
    $safeTimestamp = htmlspecialchars(
      function_exists('getCurrentTimestamp') ? getCurrentTimestamp() : date('d/m/Y H:i:s'),
      ENT_QUOTES,
      'UTF-8'
    );

    $rows = [
      ['Time',        $safeTimestamp],
      ['IP Address',  $safeIpAddress],
      ['Browser',     $safeBrowser . ' ' . $safeBrowserVersion],
      ['Platform',    $safePlatform],
      ['Device Type', $safeDeviceType],
    ];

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
                          <h1 style="margin:0; font-size:22px; color:#ffffff; letter-spacing:0.5px;">Career Institute</h1>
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

  function queueNewLoginAttemptEmail(PDO $db, string $userCode, string $email, array $deviceDetails): bool {
    return queueEmailRecord(
      $db,
      $userCode,
      $email,
      'Login Attempt Notification | Career Institute',
      buildNewLoginAttemptEmailBody($email, $deviceDetails)
    );
  }

  # Email Body Constructor for Deactivation Attempts
  function buildNewDeactivationAttemptEmailBody(string $email): string {
    $safeEmail = htmlspecialchars($email, ENT_QUOTES, 'UTF-8');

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
                          <h1 style="margin:0; font-size:22px; color:#ffffff; letter-spacing:0.5px;">Career Institute</h1>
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

  function queueNewDeactivationAttemptEmail(PDO $db, string $userCode, string $email): bool {
    return queueEmailRecord(
      $db,
      $userCode,
      $email,
      'Deactivation Attempt Notification | Career Institute',
      buildNewDeactivationAttemptEmailBody($email)
    );
  }

  # Email Body Constructor for Reactivation Attempts
  function buildNewReactivationAttemptEmailBody(string $email, array $deviceDetails): string {
    $safeEmail = htmlspecialchars($email, ENT_QUOTES, 'UTF-8');
    $safeIpAddress = htmlspecialchars((string) ($deviceDetails['ip_address'] ?? 'Unknown'), ENT_QUOTES, 'UTF-8');
    $safeBrowser = htmlspecialchars((string) ($deviceDetails['browser'] ?? 'Unknown'), ENT_QUOTES, 'UTF-8');
    $safeBrowserVersion = htmlspecialchars((string) ($deviceDetails['browser_version'] ?? 'Unknown'), ENT_QUOTES, 'UTF-8');
    $safePlatform = htmlspecialchars((string) ($deviceDetails['platform'] ?? 'Unknown'), ENT_QUOTES, 'UTF-8');
    $safeDeviceType = htmlspecialchars((string) ($deviceDetails['device_type'] ?? 'Unknown'), ENT_QUOTES, 'UTF-8');
    $safeTimestamp = htmlspecialchars(
      function_exists('getCurrentTimestamp') ? getCurrentTimestamp() : date('d/m/Y H:i:s'),
      ENT_QUOTES,
      'UTF-8'
    );

    $rows = [
      ['Time',        $safeTimestamp],
      ['IP Address',  $safeIpAddress],
      ['Browser',     $safeBrowser . ' ' . $safeBrowserVersion],
      ['Platform',    $safePlatform],
      ['Device Type', $safeDeviceType],
    ];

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
                          <h1 style="margin:0; font-size:22px; color:#ffffff; letter-spacing:0.5px;">Career Institute</h1>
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

  function queueNewReactivationAttemptEmail(PDO $db, string $userCode, string $email, array $deviceDetails): bool {
    return queueEmailRecord(
      $db,
      $userCode,
      $email,
      'Account Reactivation Notification | Career Institute',
      buildNewReactivationAttemptEmailBody($email, $deviceDetails)
    );
  }

  # Builds the alternative text body for a queued email
  function buildQueuedEmailAltBody(string $htmlBody): string {
    $bodyWithBreaks = preg_replace('/<br\s*\/?>/i', "\n", $htmlBody);
    $plainText = html_entity_decode(strip_tags((string) $bodyWithBreaks), ENT_QUOTES, 'UTF-8');
    $plainText = preg_replace("/[ \t]+/", ' ', $plainText);
    $plainText = preg_replace("/\n{3,}/", "\n\n", $plainText);

    return trim((string) $plainText);
  }

  function sendQueuedEmailRecord(array $record): bool {
    $recipient = trim((string) ($record['email_recipient'] ?? ''));
    $subject = trim((string) ($record['email_subject'] ?? ''));
    $body = trim((string) ($record['email_body'] ?? ''));

    if (!filter_var($recipient, FILTER_VALIDATE_EMAIL) || $subject === '' || $body === '') {
      return false;
    }

    $mail = createConfiguredMailer();
    $mail->addAddress($recipient);
    $mail->isHTML(true);
    $mail->Subject = $subject;
    $mail->Body = $body;
    $mail->AltBody = buildQueuedEmailAltBody($body);

    return $mail->send();
  }
?>