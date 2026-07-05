<?php
  $functionsRoot = __DIR__ . '/../functions';

  require_once $functionsRoot . '/database/database.php';

  require_once $functionsRoot . '/security/encryption.php';
  loadEnv(filePath: __DIR__ . '/../credentials.env');

  require_once $functionsRoot . '/utility/errorLogger.php';

  require_once $functionsRoot . '/utility/utilities.php';

  require_once $functionsRoot . '/cron/cron.php';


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
        $success = purgeUserEverywhere(db1: $db1, db2: $db2, role: 'student', usercode: $usercode);

        if($success) {
          $deletedCount++;
          echo "[DELETED] " . $usercode . PHP_EOL;
        }
        else {
          logAppError(
            db2: $db2,
            errorCode: ERR_CRON_DB_W_003,
            usercode: 'SYSTEM',
            userRole: 'SYSTEM',
            url: 'cron://deleteDeactivatedUsers',
            detail: 'Student deletion failed for usercode: ' . $usercode . PHP_EOL
          );
        }
      }
      catch (Throwable $ex) {
        if ($db2 instanceof PDO) {
          logAppError(
            db2: $db2,
            errorCode: ERR_CRON_DB_W_004,
            usercode: 'SYSTEM',
            userRole: 'SYSTEM',
            url: 'cron://deleteDeactivatedUsers',
            detail: 'Student deletion threw exception: ' . $ex->getMessage()
          );
        }
      }
    }
  }

  if ($db2 instanceof PDO) {
    updateCronRunLog(
      db2: $db2,
      cronName: 'deleteDeactivatedUsers',
      status: 'OK',
      summary: "Students deleted: $deletedCount"
    );
  }

  echo "[END] Cron finished at " . date(format: 'Y-m-d H:i:s') .
       " | Students deleted: $deletedCount" . PHP_EOL;
