<?php
  $functionsRoot = __DIR__ . '/../functions';

  require_once $functionsRoot . '/database/database.php';
  require_once $functionsRoot . '/security/envLoader.php';
  require_once $functionsRoot . '/utility/errorLogger.php';
  require_once $functionsRoot . '/cron/cron.php';

  loadEnv($functionsRoot . '/security/credentials.env');

  echo "[START] Cron started at " . date('Y-m-d H:i:s') . PHP_EOL;

  $db2 = connectDatabase('DB2', PDO::ERRMODE_SILENT);

  $deletedCount = 0;

  if ($db2 instanceof PDO) {
    $fetchExpired = $db2->prepare(
      'SELECT id, notification_heading, notification_expire_timestamp
       FROM notification_records'
    );
    $fetchExpired->execute();
    $records = $fetchExpired->fetchAll(PDO::FETCH_ASSOC);

    foreach ($records as $record) {
      $expiry = $record['notification_expire_timestamp'] ?? null;

      if (empty($expiry) || strtotime($expiry) > time()) {
        continue;
      }

      try {
        $deleteNotif = $db2->prepare(
          'DELETE FROM notification_records WHERE id = :id LIMIT 1'
        );
        $deleteNotif->bindValue(':id', (int) $record['id'], PDO::PARAM_INT);
        $deleteNotif->execute();

        $deletedCount++;
        echo "[DELETED] Notification ID: " . $record['id'] . " | " . $record['notification_heading'] . PHP_EOL;
      }
      catch (Throwable $ex) {
        logAppError($db2, null, 'cron://deleteExpiredNotifications', 'DATABASE', 'Notification deletion failed: ' . $ex->getMessage());
      }
    }
  }

  if ($db2 instanceof PDO) {
    updateCronRunLog($db2, 'clearExpiredNotifications', 'OK', "Notifications deleted: $deletedCount");
  }
  
  echo "[END] Cron finished at " . date('Y-m-d H:i:s') .
       " | Notifications deleted: $deletedCount" . PHP_EOL;
?>
