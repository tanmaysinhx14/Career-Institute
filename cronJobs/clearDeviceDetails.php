<?php
  $functionsRoot = __DIR__ . '/../functions';

  require_once $functionsRoot . '/database/database.php';

  require_once $functionsRoot . '/security/encryption.php';
  loadEnv(filePath: __DIR__ . '/../credentials.env');
  require_once $functionsRoot . '/security/keys.php';

  require_once $functionsRoot . '/time/timestamps.php';

  require_once $functionsRoot . '/utility/errorLogger.php';
  require_once $functionsRoot . '/utility/sessionHandler.php';

  require_once $functionsRoot . '/cron/cron.php';


  echo "[START] Cron started at " . date(format: 'Y-m-d H:i:s') . PHP_EOL;

  $db1 = connectDatabase(dbPrefix: 'DB1', connectionMode: PDO::ERRMODE_SILENT);
  $db2 = connectDatabase(dbPrefix: 'DB2', connectionMode: PDO::ERRMODE_SILENT);

  $deletedCount = 0;

  if ($db1 instanceof PDO) {
    foreach (['student', 'faculty', 'admin'] as $role) {
      $roleMap = getRoleDatabaseMap(userRole: $role);

      if (is_null(value: $roleMap)) {
        continue;
      }

      $fetchSessions = $db1->prepare(
        query: 'SELECT ' . $roleMap['usercode_column'] . ' AS usercode,
                ' . $roleMap['device_session_column'] . ' AS session_id,
                ' . $role . '_session_expire_timestamp AS session_expire_timestamp
         FROM ' . $roleMap['device_table'] . '
         WHERE ' . $roleMap['device_session_column'] . ' IS NOT NULL'
      );
      $fetchSessions->execute();

      while ($session = $fetchSessions->fetch(mode: PDO::FETCH_ASSOC)) {
        if (!isStoredTimestampExpired(inputTimestamp: $session['session_expire_timestamp'] ?? null)) {
          continue;
        }

        $maxRetriesForDeletingSession = 3;
        for ($currentAttemptForDeletingSession = 1;
             $currentAttemptForDeletingSession <= $maxRetriesForDeletingSession;
             $currentAttemptForDeletingSession++) {
          try {
            $deleteSession = $db1->prepare(
              query: 'DELETE FROM ' . $roleMap['device_table'] . '
             WHERE ' . $roleMap['usercode_column'] . ' = :usercode
               AND ' . $roleMap['device_session_column'] . ' = :sessionID'
            );
            $deleteSession->bindValue(param: ':usercode', value: $session['usercode']);
            $deleteSession->bindValue(param: ':sessionID', value: $session['session_id']);
            $deleteSession->execute();

            $deletedCount++;
            break;
          }
          catch (PDOException $ex) {
            if (!isRetryablePdoException(ex: $ex)) {
              logAppError(
                db2: $db2,
                errorCode: ERR_CRON_DB_W_001,
                usercode: 'SYSTEM',
                userRole: 'SYSTEM',
                url: 'cron://clearDeviceDetails',
                detail: ucfirst(string: $role) . ' session cleanup failed: ' . $ex->getMessage()
              );
              break;
            }
          }
          if ($currentAttemptForDeletingSession === $maxRetriesForDeletingSession) {
            logAppError(
              db2: $db2,
              errorCode: ERR_CRON_DB_W_002,
              usercode: 'SYSTEM',
              userRole: 'SYSTEM',
              url: 'cron://clearDeviceDetails',
              detail: ucfirst(string: $role) . ' session cleanup failed: Max retry attempts exhausted.'
            );
            break;
          }
          sleep(seconds: 2 ** $currentAttemptForDeletingSession);
        }
      }
    }
  }

  if ($db2 instanceof PDO) {
    updateCronRunLog(
      db2: $db2,
      cronName: 'clearDeviceDetails',
      status: 'OK',
      summary: "Sessions deleted: $deletedCount"
    );
  }

  echo "[END] Cron finished at " . date(format: 'Y-m-d H:i:s') .
     " | Sessions deleted: $deletedCount" . PHP_EOL;
