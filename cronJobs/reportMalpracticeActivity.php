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
  $lockThreshold = retrieveMalpracticeThreshold(db2: $db2);
  $reportThreshold = max(value: 1, values: $lockThreshold - 1);

  if ($db1 instanceof PDO && $db2 instanceof PDO) {
    $fetchSuccess = false;
    $maxRetriesForFetchingReportData = 3;

    for ($currentAttemptForFetchingReportData = 1;
      $currentAttemptForFetchingReportData <= $maxRetriesForFetchingReportData;
      $currentAttemptForFetchingReportData++) {
      try {
        $fetchFlagged = $db1->prepare(
          query: 'SELECT student_usercode, student_malpractice_counter
                  FROM student_configurations
                  WHERE student_malpractice_counter >= :threshold'
        );
        $fetchFlagged->bindValue(param: ':threshold', value: $reportThreshold, type: PDO::PARAM_INT);
        $fetchFlagged->execute();
        $flagged = $fetchFlagged->fetchAll(mode: PDO::FETCH_ASSOC);

        $adminEmails = [];
        if (!empty($flagged)) {
          $adminEmails = fetchAdminEmailsWithNotificationOptIn(db1: $db1);
        }

        $fetchSuccess = true;
        break;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_CRON_DB_R_001,
            usercode: 'SYSTEM',
            userRole: 'SYSTEM',
            url: 'cron://reportMalpracticeActivity',
            detail: 'Malpractice student record fetch fail: ' . $ex->getMessage()
          );
          break;
        }
      }

      if ($currentAttemptForFetchingReportData === $maxRetriesForFetchingReportData) {
        logAppError(
          db2: $db2,
          errorCode: ERR_CRON_DB_R_002,
          usercode: 'SYSTEM',
          userRole: 'SYSTEM',
          url: 'cron://reportMalpracticeActivity',
          detail: 'Malpractice student record fetch fail: Max retry attempts exhausted.'
        );
        break;
      }
      sleep(seconds: 2 ** $currentAttemptForFetchingReportData);
    }

    if ($fetchSuccess && !empty($flagged) && !empty($adminEmails)) {
      foreach ($adminEmails as $adminEmail) {
        $maxRetriesForQueuingEmail = 3;

        for ($currentAttemptForQueuingEmail = 1;
             $currentAttemptForQueuingEmail <= $maxRetriesForQueuingEmail;
             $currentAttemptForQueuingEmail++) {
          try {
            $isQueued = queueMalpracticeReportEmail(
              db2: $db2,
              adminEmail: $adminEmail,
              flaggedStudents: $flagged,
              threshold: $lockThreshold
            );

            if ($isQueued) {
              $emailsQueued++;
              break;
            }
          }
          catch (PDOException $ex) {
            if (!isRetryablePdoException(ex: $ex)) {
              logAppError(
                db2: $db2,
                errorCode: ERR_CRON_ML_S_001,
                usercode: 'SYSTEM',
                userRole: 'SYSTEM',
                url: 'cron://reportMalpracticeActivity',
                detail: "Email queueing failed for admin $adminEmail: " . $ex->getMessage()
              );
              break;
            }
          }
          if ($currentAttemptForQueuingEmail === $maxRetriesForQueuingEmail) {
            logAppError(
              db2: $db2,
              errorCode: ERR_CRON_ML_S_002,
              usercode: 'SYSTEM',
              userRole: 'SYSTEM',
              url: 'cron://reportMalpracticeActivity',
              detail: "Email queueing failed for admin $adminEmail: Max retry attempts exhausted."
            );
            break;
          }
          sleep(seconds: 2 ** $currentAttemptForQueuingEmail);
        }
      }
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