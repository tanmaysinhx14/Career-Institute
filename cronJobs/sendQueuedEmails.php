<?php
  if (function_exists(function: 'set_time_limit')) {
    set_time_limit(seconds: 0);
  }

  $lockHandle = fopen(filename: sys_get_temp_dir() . '/career-institute-email-queue.lock', mode: 'c');

  if ($lockHandle === false || !flock(stream: $lockHandle, operation: LOCK_EX | LOCK_NB)) {
    echo "Queued email cron is already running.\n";
    exit(0);
  }

  register_shutdown_function(callback: function () use ($lockHandle): void {
    flock(stream: $lockHandle, operation: LOCK_UN);
    fclose(stream: $lockHandle);
  });


  $functionsRoot = __DIR__ . '/../functions';

  require_once $functionsRoot . '/database/database.php';

  require_once $functionsRoot . '/utility/errorLogger.php';

  require_once $functionsRoot . '/security/encryption.php';
  loadEnv(filePath: __DIR__ . '/../credentials.env');

  require_once $functionsRoot . '/cron/cron.php';

  require_once $functionsRoot . '/mail/Exception.php';
  require_once $functionsRoot . '/mail/PHPMailer.php';
  require_once $functionsRoot . '/mail/POP3.php';
  require_once $functionsRoot . '/mail/SMTP.php';
  require_once $functionsRoot . '/mail/mailer.php';


  $db2 = connectDatabase(dbPrefix: 'DB2');

  if (is_null(value: $db2)) {
    fwrite(stream: STDERR, data: "Unable to connect to the metadata database.\n");
    exit(1);
  }

  $limit = isset($argv[1]) ? (int) $argv[1] : 25;
  $records = fetchQueuedEmailRecords(db2: $db2, limit: $limit);
  $sentCount = 0;
  $failedCount = 0;

  foreach ($records as $record) {
    $usercode = isset($record['email_usercode']) ? (string) $record['email_usercode'] : null;

    try {
      if (!sendQueuedEmailRecord(db2: $db2, record: $record, usercode: $usercode)) {
        $failedCount++;
        logAppError(
          db2: $db2,
          errorCode: ERR_CRON_ML_S_003,
          usercode: 'SYSTEM',
          userRole: 'SYSTEM',
          url: 'cron://sendQueuedEmails',
          detail: 'Queued email send failed.'
        );
        continue;
      }

      if (!deleteQueuedEmailRecord(db2: $db2, record: $record)) {
        $failedCount++;
        logAppError(
          db2: $db2,
          errorCode: ERR_CRON_ML_S_004,
          usercode: 'SYSTEM',
          userRole: 'SYSTEM',
          url: 'cron://sendQueuedEmails',
          detail: 'Queued email was sent but could not be removed from email records.'
        );
        continue;
      }

      $sentCount++;
    }
    catch (Throwable $ex) {
      $failedCount++;
      logAppError(
        db2: $db2,
        errorCode: ERR_CRON_ML_S_005,
        usercode: 'SYSTEM',
        userRole: 'SYSTEM',
        url: 'cron://sendQueuedEmails',
        detail: 'Queued email send failed: ' . $ex->getMessage()
      );
    }
  }

  updateCronRunLog(
    db2: $db2,
    cronName: 'sendQueuedEmails',
    status: $failedCount > 0 ? 'PARTIAL' : 'OK',
    summary: "Sent: $sentCount, 
    Failed: $failedCount"
  );

  echo 'Queued email cron completed. Sent: ' . $sentCount . '. Failed: ' . $failedCount . ".\n";
