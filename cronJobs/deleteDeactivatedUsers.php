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
      query: 'SELECT sc.student_usercode, st.student_account_deactivation_timestamp
              FROM student_configurations sc
              INNER JOIN student_timestamps st
              ON sc.student_usercode COLLATE utf8mb4_unicode_ci = st.student_usercode COLLATE utf8mb4_unicode_ci
              WHERE sc.student_account_activation_status = 0
              AND st.student_account_deactivation_timestamp != :sentinel'
    );

    $fetchExpired->bindValue(param: ':sentinel', value: '2000-01-01 00:00:00');
    $fetchExpired->execute();

    $candidates = $fetchExpired->fetchAll(mode: PDO::FETCH_ASSOC);

    foreach ($candidates as $candidate) {
      $usercode = $candidate['student_usercode'];

      if (getSecondsPassed(inputTimestamp: $candidate['student_account_deactivation_timestamp']) <= 2592000) {
        continue;
      }

      $maxRetriesForClearingDeactivatedUserRecord = 3;
      for ($currentAttemptForClearingDeactivatedUserRecord = 1;
        $currentAttemptForClearingDeactivatedUserRecord <= $maxRetriesForClearingDeactivatedUserRecord;
        $currentAttemptForClearingDeactivatedUserRecord++) {

        $purgeSuccess = purgeUserEverywhere(db1: $db1, db2: $db2, role: 'student', usercode: $usercode);

        if ($purgeSuccess) {
          $deletedCount++;
          echo "[DELETED] " . $usercode . PHP_EOL;
          break;
        }

        if ($currentAttemptForClearingDeactivatedUserRecord === $maxRetriesForClearingDeactivatedUserRecord) {
          logAppError(
            db2: $db2,
            errorCode: ERR_CRON_DB_W_010,
            usercode: 'SYSTEM',
            userRole: 'SYSTEM',
            url: 'cron://deleteDeactivatedUsers',
            detail: 'Student deletion fails: Max retry attempts exhausted.'
          );
          break;
        }

        sleep(seconds: 2 ** $currentAttemptForClearingDeactivatedUserRecord);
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