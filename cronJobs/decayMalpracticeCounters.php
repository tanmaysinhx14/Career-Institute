<?php
  $functionsRoot = __DIR__ . '/../functions';

  require_once $functionsRoot . '/database/database.php';
  require_once $functionsRoot . '/database/dataRetrievers.php';

  require_once $functionsRoot . '/security/encryption.php';
  loadEnv(filePath: __DIR__ . '/../credentials.env');
  require_once $functionsRoot . '/security/keys.php';

  require_once $functionsRoot . '/time/timestamps.php';

  require_once $functionsRoot . '/utility/errorLogger.php';
  require_once $functionsRoot . '/utility/errorCodes.php';

  require_once $functionsRoot . '/workers/malpracticePenalty.php';

  require_once $functionsRoot . '/cron/cron.php';


  echo "[START] Cron started at " . date(format: 'Y-m-d H:i:s') . PHP_EOL;

  $db1 = connectDatabase(dbPrefix: 'DB1', connectionMode: PDO::ERRMODE_SILENT);
  $db2 = connectDatabase(dbPrefix: 'DB2', connectionMode: PDO::ERRMODE_SILENT);

  $decayWindowDays = 7; // Configurable: number of quiet days required before one point decays
  $decayedCount = 0;

  if ($db1 instanceof PDO) {
    try {
      $fetchCandidates = $db1->query(
        query: 'SELECT sc.student_usercode,
                       sc.student_malpractice_counter,
                       st.student_malpractice_last_incremented_timestamp
                FROM student_configurations sc
                INNER JOIN student_timestamps st
                  ON sc.student_usercode COLLATE utf8mb4_unicode_ci = st.student_usercode COLLATE utf8mb4_unicode_ci
                WHERE sc.student_malpractice_counter > 0'
      );
      $candidates = $fetchCandidates->fetchAll(mode: PDO::FETCH_ASSOC);
    }
    catch (Throwable $ex) {
      $candidates = [];
      if ($db2 instanceof PDO) {
        logAppError(
          db2: $db2,
          errorCode: ERR_CRON_DB_W_005,
          usercode: 'SYSTEM',
          userRole: 'SYSTEM',
          url: 'cron://decayMalpracticeCounters',
          detail: 'Failed to fetch decay candidates: ' . $ex->getMessage()
        );
      }
    }

    foreach ($candidates ?? [] as $candidate) {
      $usercode = $candidate['student_usercode'];
      $lastIncrementTimestamp = $candidate['student_malpractice_last_incremented_timestamp'] ?? null;

      if (getSecondsPassed(inputTimestamp: (string) $lastIncrementTimestamp) < ($decayWindowDays * 86400)) {
        continue;
      }

      try {
        $db1->beginTransaction();

        $decrementCounter = $db1->prepare(
          query: 'UPDATE student_configurations
                  SET student_malpractice_counter = GREATEST(0, student_malpractice_counter - 1)
                  WHERE student_usercode = :usercode
                  LIMIT 1'
        );
        $decrementCounter->bindValue(param: ':usercode', value: $usercode);
        $decrementCounter->execute();

        // Reset the anchor so remaining counter (if any) continues decaying on the same cadence.
        $resetAnchor = $db1->prepare(
          query: 'UPDATE student_timestamps
                  SET student_malpractice_last_incremented_timestamp = :ts
                  WHERE student_usercode = :usercode
                  LIMIT 1'
        );
        $resetAnchor->bindValue(param: ':ts', value: getCurrentTimestamp());
        $resetAnchor->bindValue(param: ':usercode', value: $usercode);
        $resetAnchor->execute();

        $db1->commit();

        $newCounterValue = max(0, (int) $candidate['student_malpractice_counter'] - 1);

        if ($db2 instanceof PDO) {
          logMalpracticeEvent(
            db2: $db2,
            usercode: $usercode,
            eventType: 'DECAY',
            counterValueAfter: $newCounterValue
          );
        }

        $decayedCount++;
        echo "[DECAYED] $usercode -> $newCounterValue" . PHP_EOL;
      }
      catch (Throwable $ex) {
        if ($db1->inTransaction()) {
          $db1->rollBack();
        }
        if ($db2 instanceof PDO) {
          logAppError(
            db2: $db2,
            errorCode: ERR_CRON_DB_W_005,
            usercode: 'SYSTEM',
            userRole: 'SYSTEM',
            url: 'cron://decayMalpracticeCounters',
            detail: "Decay failed for $usercode: " . $ex->getMessage()
          );
        }
      }
    }
  }

  if ($db2 instanceof PDO) {
    updateCronRunLog(
      db2: $db2,
      cronName: 'decayMalpracticeCounters',
      status: 'OK',
      summary: "Counters decayed: $decayedCount"
    );
  }

  echo "[END] Cron finished at " . date(format: 'Y-m-d H:i:s') .
    " | Counters decayed: $decayedCount" . PHP_EOL;