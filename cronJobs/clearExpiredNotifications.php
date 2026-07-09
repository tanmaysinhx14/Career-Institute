<?php
  $functionsRoot = __DIR__ . '/../functions';

  require_once $functionsRoot . '/database/database.php';

  require_once $functionsRoot . '/security/encryption.php';
  loadEnv(filePath: __DIR__ . '/../credentials.env');

  require_once $functionsRoot . '/utility/errorLogger.php';

  require_once $functionsRoot . '/cron/cron.php';


  echo "[START] Cron started at " . date(format: 'Y-m-d H:i:s') . PHP_EOL;

  $db2 = connectDatabase(dbPrefix: 'DB2', connectionMode: PDO::ERRMODE_SILENT);

  $deletedCount = 0;

  if ($db2 instanceof PDO) {
    $fetchExpired = $db2->prepare(
      query: 'SELECT id, notification_heading, notification_expire_timestamp
              FROM notification_records'
    );
    $fetchExpired->execute();
    $records = $fetchExpired->fetchAll(mode: PDO::FETCH_ASSOC);

    foreach ($records as $record) {
      $expiry = $record['notification_expire_timestamp'] ?? null;

      if (empty($expiry) || strtotime(datetime: $expiry) > time()) {
        continue;
      }

      $maxRetriesForDeletingNotificationRecord = 3;
      for ($currentAttemptForDeletingNotificationRecord = 1;
           $currentAttemptForDeletingNotificationRecord <= $maxRetriesForDeletingNotificationRecord;
           $currentAttemptForDeletingNotificationRecord++) {
        try {
          $deleteNotif = $db2->prepare(
            query: 'DELETE FROM notification_records WHERE id = :id LIMIT 1'
          );
          $deleteNotif->bindValue(param: ':id', value: (int) $record['id'], type: PDO::PARAM_INT);
          $deleteNotif->execute();

          $deletedCount++;

          echo "[DELETED] Notification ID: " . $record['id'] . " | " . $record['notification_heading'] . PHP_EOL;
          break;
        }
        catch (PDOException $ex) {
          if (!isRetryablePdoException(ex: $ex)) {
            logAppError(
              db2: $db2,
              errorCode: ERR_CRON_DB_W_003,
              usercode: 'SYSTEM',
              userRole: 'SYSTEM',
              url: 'cron://deleteExpiredNotifications',
              detail: 'Notification deletion failed: ' . $ex->getMessage()
            );
            break;
          }
        }
        if ($currentAttemptForDeletingNotificationRecord === $maxRetriesForDeletingNotificationRecord) {
          logAppError(
            db2: $db2,
            errorCode: ERR_CRON_DB_W_004,
            usercode: 'SYSTEM',
            userRole: 'SYSTEM',
            url: 'cron://deleteExpiredNotifications',
            detail: 'Notification deletion failed: ' . $ex->getMessage()
          );
          break;
        }
        sleep(seconds: 2 ** $currentAttemptForDeletingNotificationRecord);
      }
    }
  }

  if ($db2 instanceof PDO) {
    updateCronRunLog(
      db2: $db2,
      cronName: 'clearExpiredNotifications',
      status: 'OK',
      summary: "Notifications deleted: $deletedCount"
    );
  }
  
  echo "[END] Cron finished at " . date(format: 'Y-m-d H:i:s') .
       " | Notifications deleted: $deletedCount" . PHP_EOL;
