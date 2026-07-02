<?php
  $functionsRoot = __DIR__ . '/../functions';

  require_once $functionsRoot . '/database/database.php';
  require_once $functionsRoot . '/security/encryption.php';
  require_once $functionsRoot . '/utility/errorLogger.php';
  require_once $functionsRoot . '/utility/utilities.php';
  require_once $functionsRoot . '/cron/cron.php';

  loadEnv(filePath: $functionsRoot . '/security/credentials.env');

  echo "[START] Cron started at " . date(format: 'Y-m-d H:i:s') . PHP_EOL;

  $db1 = connectDatabase(dbPrefix: 'DB1');
  $db2 = connectDatabase(dbPrefix: 'DB2', connectionMode: PDO::ERRMODE_SILENT);

  $deletedCount = 0;

  if ($db1 instanceof PDO) {
    $fetchExpired = $db1->prepare(
      query: 'SELECT sc.student_usercode
              FROM student_configurations sc
              INNER JOIN student_timestamps st
              ON sc.student_usercode COLLATE utf8mb4_unicode_ci = st.student_usercode COLLATE utf8mb4_unicode_ci
              WHERE sc.student_account_activation_status = 0
              AND st.student_account_deactivation_timestamp != :sentinel'
    );
    $fetchExpired->bindValue(param: ':sentinel', value: '01/01/2000 00:00:00');
    $fetchExpired->execute();

    $candidates = $fetchExpired->fetchAll(mode: PDO::FETCH_ASSOC);

    foreach ($candidates as $candidate) {
      $usercode = $candidate['student_usercode'];

      $fetchTimestamp = $db1->prepare(
        query: 'SELECT student_account_deactivation_timestamp
         FROM student_timestamps
         WHERE student_usercode = :usercode
         LIMIT 1'
      );
      $fetchTimestamp->bindValue(param: ':usercode', value: $usercode);
      $fetchTimestamp->execute();
      $row = $fetchTimestamp->fetch(mode: PDO::FETCH_ASSOC);

      if (!$row) {
        continue;
      }

      if (getSecondsPassed(inputTimestamp: $row['student_account_deactivation_timestamp']) <= 2592000) {
        continue;
      }

      try {
        $db1->beginTransaction();

        foreach ([
          'student_devicedetails',
          'student_timestamps',
          'student_configurations',
          'student_details',
        ] as $table) {
          $stmt = $db1->prepare(
            query: 'DELETE FROM ' . $table . '
             WHERE student_usercode = :usercode'
          );
          $stmt->bindValue(param: ':usercode', value: $usercode);
          $stmt->execute();
        }

        $db1->commit();
        $deletedCount++;

        echo "[DELETED] " . $usercode . PHP_EOL;
      }
      catch (Throwable $ex) {
        if ($db1->inTransaction()) {
          $db1->rollBack();
        }

        if ($db2 instanceof PDO) {
          logAppError(
            db2: $db2,
            errorCode: ERR_CRON_DB_W_003,
            usercode: 'SYSTEM',
            userRole: 'SYSTEM',
            url: 'cron://deleteExpiredStudents',
            detail: 'Student deletion failed: ' . $ex->getMessage()
          );
        }
      }
    }
  }

  if ($db2 instanceof PDO) {
    updateCronRunLog(db2: $db2, cronName: 'deleteDeactivatedUsers', status: 'OK', summary: "Students deleted: $deletedCount");
  }

  echo "[END] Cron finished at " . date(format: 'Y-m-d H:i:s') .
       " | Students deleted: $deletedCount" . PHP_EOL;
