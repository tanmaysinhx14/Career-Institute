<?php

  /**
   * Fetch admin emails that have opted into email communication.
   *
   * @param PDO $db1
   * @return array
   */
  function fetchAdminEmailsWithNotificationOptIn(PDO $db1): array {
    try {
      $fetchAdminEmails = $db1->query(
        query: 'SELECT ad.admin_email
                FROM admin_details ad
                INNER JOIN admin_configurations ac
                  ON ad.admin_id = ac.admin_id
                WHERE ac.admin_has_opted_email_communication = 1
                  AND ad.admin_email IS NOT NULL');
      return $fetchAdminEmails->fetchAll(mode: PDO::FETCH_COLUMN) ?: [];
    }
    catch (PDOException) {
      return [];
    }
  }

  /**
   * Build the HTML body for the malpractice activity report email.
   *
   * @param array $flaggedStudents
   * @param int $threshold
   * @return string
   */
  function buildMalpracticeReportBody(array $flaggedStudents, int $threshold): string {
    $rows = '';
    foreach ($flaggedStudents as $student) {
      $usercode = escapeOutput(value: $student['student_usercode']);
      $counter = (int)$student['student_malpractice_counter'];
      $isAtThreshold = $counter >= $threshold;
      $badgeColor = $isAtThreshold ? '#dc3545' : '#f59e0b';
      $badgeText = $isAtThreshold ? 'LOCKED' : 'Approaching Lock';

      $rows .= '
      <tr>
        <td style="padding:12px 16px; font-size:13px; color:#111827; border-bottom:1px solid #f3f4f6;">' . $usercode . '</td>
        <td style="padding:12px 16px; font-size:13px; color:#111827; border-bottom:1px solid #f3f4f6; text-align:center;">' . $counter . '</td>
        <td style="padding:12px 16px; border-bottom:1px solid #f3f4f6; text-align:center;">
          <span style="display:inline-block; padding:2px 10px; border-radius:12px; font-size:11px; font-weight:600; color:#ffffff; background-color:' . $badgeColor . ';">' . $badgeText . '</span>
        </td>
      </tr>';
    }

    return '<!DOCTYPE html>
          <html lang="en">
          <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Malpractice Activity Report</title>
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
                        <h2 style="margin:0 0 16px; font-size:20px; font-weight:600; color:#111827;">Malpractice Activity Report</h2>
                        <p style="margin:0 0 24px; font-size:15px; color:#4b5563; line-height:1.6;">
                          The following student accounts have recorded unauthorized access attempts. Review and take action if necessary.
                        </p>

                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse; border-radius:8px; overflow:hidden; border:1px solid #e5e7eb;">
                          <tr style="background-color:#f9fafb;">
                            <th style="padding:12px 16px; font-size:12px; text-transform:uppercase; color:#6b7280; text-align:left;">Usercode</th>
                            <th style="padding:12px 16px; font-size:12px; text-transform:uppercase; color:#6b7280; text-align:center;">Counter</th>
                            <th style="padding:12px 16px; font-size:12px; text-transform:uppercase; color:#6b7280; text-align:center;">Status</th>
                          </tr>
                          ' . $rows . '
                        </table>
                      </td>
                    </tr>

                    <tr>
                      <td style="padding:0 32px 32px;">
                        <hr style="border:none; border-top:1px solid #e5e7eb; margin:0 0 20px;">
                        <p style="margin:0 0 4px; font-size:14px; color:#4b5563;">Best regards,</p>
                        <p style="margin:0; font-size:14px; font-weight:600; color:#111827;">Career Institute Automated Reporting</p>
                      </td>
                    </tr>

                  </table>
                </td>
              </tr>
            </table>
          </body>
          </html>';
  }

  /**
   * Queue the malpractice report email to all opted-in admins.
   *
   * @param PDO $db2
   * @param string $adminEmail
   * @param array $flaggedStudents
   * @param int $threshold
   * @return bool
   */
  function queueMalpracticeReportEmail(PDO $db2, string $adminEmail, array $flaggedStudents, int $threshold): bool {
    return queueEmailRecord(
      db2: $db2, usercode: 'SYSTEM', recipient: $adminEmail, subject: 'Malpractice Activity Report | Career Institute', body: buildMalpracticeReportBody(flaggedStudents: $flaggedStudents, threshold: $threshold));
  }