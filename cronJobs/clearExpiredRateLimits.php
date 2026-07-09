<?php
  $functionsRoot = __DIR__ . '/../functions';

  require_once $functionsRoot . '/database/database.php';

  require_once $functionsRoot . '/security/encryption.php';
  loadEnv(filePath: __DIR__ . '/../credentials.env');

  require_once $functionsRoot . '/utility/errorLogger.php';
  require_once $functionsRoot . '/utility/errorCodes.php';

  require_once $functionsRoot . '/cron/cron.php';


  echo "[START] Cron started at " . date(format: 'Y-m-d H:i:s') . PHP_EOL;

  $db2 = connectDatabase(dbPrefix: 'DB2', connectionMode: PDO::ERRMODE_SILENT);

  $deletedCount = 0;
  $retentionBufferSeconds = 86400; // 1-day grace past last_attempt_at before physical deletion
  $batchSize = 500; // avoid long row-lock windows on a hot table

  if ($db2 instanceof PDO) {
    try {
      do {
        $deleteExpiredRateLimits = $db2->prepare(
          query: 'DELETE FROM app_rate_limits
                  WHERE (blocked_until IS NULL OR blocked_until < NOW())
                    AND last_attempt_at < (NOW() - INTERVAL :buffer SECOND)
                  LIMIT :batch'
        );
        $deleteExpiredRateLimits->bindValue(param: ':buffer', value: $retentionBufferSeconds, type: PDO::PARAM_INT);
        $deleteExpiredRateLimits->bindValue(param: ':batch', value: $batchSize, type: PDO::PARAM_INT);
        $deleteExpiredRateLimits->execute();

        $rowsThisBatch = $deleteExpiredRateLimits->rowCount();
        $deletedCount += $rowsThisBatch;
      }
      while ($rowsThisBatch === $batchSize);
    }
    catch (PDOException $ex) {
      logAppError(
        db2: $db2,
        errorCode: ERR_CRON_DB_W_005,
        usercode: 'SYSTEM',
        userRole: 'SYSTEM',
        url: 'cron://clearExpiredRateLimits',
        detail: 'Rate limit cleanup failed: ' . $ex->getMessage()
      );
    }

    updateCronRunLog(
      db2: $db2,
      cronName: 'clearExpiredRateLimits',
      status: 'OK',
      summary: "Rate limit rows deleted: $deletedCount"
    );
  }

  echo "[END] Cron finished at " . date(format: 'Y-m-d H:i:s') .
    " | Rows deleted: $deletedCount" . PHP_EOL;