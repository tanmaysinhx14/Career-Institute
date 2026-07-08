<?php
  $functionsRoot = __DIR__ . '/../functions';

  require_once $functionsRoot . '/database/database.php';
  require_once $functionsRoot . '/database/dataRetrievers.php';

  require_once $functionsRoot . '/security/encryption.php';
  loadEnv(filePath: __DIR__ . '/../credentials.env');

  require_once $functionsRoot . '/utility/errorLogger.php';
  require_once $functionsRoot . '/utility/errorCodes.php';
  require_once $functionsRoot . '/utility/utilities.php';

  require_once $functionsRoot . '/mail/Exception.php';
  require_once $functionsRoot . '/mail/PHPMailer.php';
  require_once $functionsRoot . '/mail/POP3.php';
  require_once $functionsRoot . '/mail/SMTP.php';
  require_once $functionsRoot . '/mail/mailer.php';

  require_once $functionsRoot . '/workers/malpracticeReport.php';

  require_once $functionsRoot . '/cron/cron.php';


  echo "[START] Cron started at " . date(format: 'Y-m-d H:i:s') . PHP_EOL;

  $db1 = connectDatabase(dbPrefix: 'DB1', connectionMode: PDO::ERRMODE_SILENT);
  $db2 = connectDatabase(dbPrefix: 'DB2', connectionMode: PDO::ERRMODE_SILENT);

  $emailsQueued = 0;

  if ($db1 instanceof PDO && $db2 instanceof PDO) {
    try {
      $lockThreshold = retrieveMalpracticeThreshold(db2: $db2);
      $reportThreshold = max(1, $lockThreshold - 1); // one below the lock threshold — "approaching lock"

      $fetchFlagged = $db1->prepare(
        query: 'SELECT student_usercode, student_malpractice_counter
                FROM student_configurations
                WHERE student_malpractice_counter >= :threshold'
      );
      $fetchFlagged->bindValue(param: ':threshold', value: $reportThreshold, type: PDO::PARAM_INT);
      $fetchFlagged->execute();
      $flagged = $fetchFlagged->fetchAll(mode: PDO::FETCH_ASSOC);

      if (!empty($flagged)) {
        $adminEmails = fetchAdminEmailsWithNotificationOptIn(db1: $db1);

        foreach ($adminEmails as $adminEmail) {
          if (queueMalpracticeReportEmail(db2: $db2, adminEmail: $adminEmail, flaggedStudents: $flagged, threshold: $lockThreshold)) {
            $emailsQueued++;
          }
        }
      }
    }
    catch (Throwable $ex) {
      logAppError(
        db2: $db2,
        errorCode: ERR_CRON_DB_W_006,
        usercode: 'SYSTEM',
        userRole: 'SYSTEM',
        url: 'cron://reportMalpracticeActivity',
        detail: 'Report generation failed: ' . $ex->getMessage()
      );
    }

    updateCronRunLog(
      db2: $db2,
      cronName: 'reportMalpracticeActivity',
      status: 'OK',
      summary: "Report emails queued: $emailsQueued"
    );
  }

  echo "[END] Cron finished at " . date(format: 'Y-m-d H:i:s') .
    " | Emails queued: $emailsQueued" . PHP_EOL;