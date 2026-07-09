<?php

  /**
   * @param PDO $db2
   * @param int $limit
   * @return array
   */
  function fetchQueuedEmailRecords(PDO $db2, int $limit = 25): array {
    $limit = max(1, min(100, $limit));

    $maxRetriesForFetchingQueuedEmailRecords = 3;
    for ($currentAttemptForFetchingQueuedEmailRecords = 1;
         $currentAttemptForFetchingQueuedEmailRecords <= $maxRetriesForFetchingQueuedEmailRecords;
         $currentAttemptForFetchingQueuedEmailRecords++) {
      try {
        $fetchQueuedEmailRecords = $db2->query(
          query: 'SELECT email_id, email_usercode, email_subject, email_body, email_recipient
                  FROM email_records
                  LIMIT ' . $limit
        );
        return $fetchQueuedEmailRecords->fetchAll(mode: PDO::FETCH_ASSOC) ?? [];
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_FUNC_DB_R_001,
            usercode: $_SESSION['usercode'] ?? 'SYSTEM',
            userRole: $_SESSION['role'] ?? 'SYSTEM',
            url: getCurrentURL(),
            detail: 'Error fetching queued email records: ' . $ex->getMessage()
          );
          return [];
        }
      }

      if ($currentAttemptForFetchingQueuedEmailRecords === $maxRetriesForFetchingQueuedEmailRecords) {
        logAppError(
          db2: $db2,
          errorCode: ERR_FUNC_DB_R_002,
          usercode: $_SESSION['usercode'] ?? 'SYSTEM',
          userRole: $_SESSION['role'] ?? 'SYSTEM',
          url: getCurrentURL(),
          detail: 'Error fetching queued email records: Max retry attempts exhausted.'
        );
        return [];
      }

      sleep(seconds: 2 ** $currentAttemptForFetchingQueuedEmailRecords);
    }

    return [];
  }

  /**
   * @param PDO $db2
   * @param array $record
   * @return bool
   */
  function deleteQueuedEmailRecord(PDO $db2, array $record): bool {
    $maxRetriesForDeletingQueuedEmailRecord = 3;
    for ($currentAttemptForDeletingQueuedEmailRecord = 1;
         $currentAttemptForDeletingQueuedEmailRecord <= $maxRetriesForDeletingQueuedEmailRecord;
         $currentAttemptForDeletingQueuedEmailRecord++) {
      try {
        $deleteQueuedEmailRecord = $db2->prepare(
          query: 'DELETE FROM email_records 
                  WHERE email_id = :id 
                  LIMIT 1'
        );
        $deleteQueuedEmailRecord->bindValue(param: ':id', value: (int) ($record['email_id'] ?? 0), type: PDO::PARAM_INT);
        return $deleteQueuedEmailRecord->execute();
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_FUNC_DB_W_001,
            usercode: $_SESSION['usercode'] ?? 'SYSTEM',
            userRole: $_SESSION['role'] ?? 'SYSTEM',
            url: getCurrentURL(),
            detail: 'Error deleting queued email record: ' . $ex->getMessage()
          );
          return false;
        }
      }

      if ($currentAttemptForDeletingQueuedEmailRecord === $maxRetriesForDeletingQueuedEmailRecord) {
        logAppError(
          db2: $db2,
          errorCode: ERR_FUNC_DB_W_002,
          usercode: $_SESSION['usercode'] ?? 'SYSTEM',
          userRole: $_SESSION['role'] ?? 'SYSTEM',
          url: getCurrentURL(),
          detail: 'Error deleting queued email record: Max retry attempts exhausted.'
        );
        return false;
      }

      sleep(seconds: 2 ** $currentAttemptForDeletingQueuedEmailRecord);
    }

    return false; // Defense for Return Type
  }

  /**
   * @param PDO $db2
   * @param string $cronName
   * @param int $minIntervalSeconds
   * @return bool
   */
  function shouldRunCron(PDO $db2, string $cronName, int $minIntervalSeconds): bool {
    $maxRetriesForRunningCron = 3;
    for ($currentAttemptForRunningCron = 1;
         $currentAttemptForRunningCron <= $maxRetriesForRunningCron;
         $currentAttemptForRunningCron++) {
      try {
        $checkCronLastRunTimestamp = $db2->prepare(
          query: 'SELECT last_run_timestamp 
                  FROM cron_run_log 
                  WHERE cron_name = :name 
                  LIMIT 1'
        );
        $checkCronLastRunTimestamp->bindValue(param: ':name', value: $cronName);
        $checkCronLastRunTimestamp->execute();

        $lastRun = $checkCronLastRunTimestamp->fetchColumn();

        if (!$lastRun) {
          return true;
        }

        return (time() - strtotime(datetime: $lastRun)) >= $minIntervalSeconds;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_FUNC_DB_R_003,
            usercode: $_SESSION['usercode'] ?? 'SYSTEM',
            userRole: $_SESSION['role'] ?? 'SYSTEM',
            url: getCurrentURL(),
            detail: 'Error checking cron run status: ' . $ex->getMessage()
          );
          return false;
        }
      }

      if ($currentAttemptForRunningCron === $maxRetriesForRunningCron) {
        logAppError(
          db2: $db2,
          errorCode: ERR_FUNC_DB_R_004,
          usercode: $_SESSION['usercode'] ?? 'SYSTEM',
          userRole: $_SESSION['role'] ?? 'SYSTEM',
          url: getCurrentURL(),
          detail: 'Error checking cron run status: Max retry attempts exhausted.'
        );
        return false;
      }

      sleep(seconds: 2 ** $currentAttemptForRunningCron);
    }
    return false; // Defense for Return Type
  }

  /**
   * @param PDO $db2
   * @param string $cronName
   * @param string $status
   * @param string $summary
   * @return void
   */
  function updateCronRunLog(PDO $db2, string $cronName, string $status, string $summary): void {
    $maxRetriesForUpdatingCronRunLog = 3;

    for ($currentAttemptForUpdatingCronRunLog = 1;
         $currentAttemptForUpdatingCronRunLog <= $maxRetriesForUpdatingCronRunLog;
         $currentAttemptForUpdatingCronRunLog++) {
      try {
        $updateCronLastRunTimestamp = $db2->prepare(
          query: 'UPDATE cron_run_log
                  SET last_run_timestamp = :ts, last_status = :status, last_summary = :summary
                  WHERE cron_name = :name'
        );
        $updateCronLastRunTimestamp->bindValue(param: ':ts', value: date(format: 'Y-m-d H:i:s'));
        $updateCronLastRunTimestamp->bindValue(param: ':status', value: $status);
        $updateCronLastRunTimestamp->bindValue(param: ':summary', value: $summary);
        $updateCronLastRunTimestamp->bindValue(param: ':name', value: $cronName);
        $updateCronLastRunTimestamp->execute();
        return;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_FUNC_DB_W_003,
            usercode: $_SESSION['usercode'] ?? 'SYSTEM',
            userRole: $_SESSION['role'] ?? 'SYSTEM',
            url: getCurrentURL(),
            detail: 'Error updating cron run log: ' . $ex->getMessage()
          );
          return;
        }
      }

      if ($currentAttemptForUpdatingCronRunLog === $maxRetriesForUpdatingCronRunLog) {
        logAppError(
          db2: $db2,
          errorCode: ERR_FUNC_DB_W_004,
          usercode: $_SESSION['usercode'] ?? 'SYSTEM',
          userRole: $_SESSION['role'] ?? 'SYSTEM',
          url: getCurrentURL(),
          detail: 'Error updating cron run log: Max retry attempts exhausted.'
        );
        return;
      }

      sleep(seconds: 2 ** $currentAttemptForUpdatingCronRunLog);
    }
  }

  /**
   * @param PDO $db2
   * @return array
   */
  function fetchCronRunLog(PDO $db2): array {
    $maxRetriesForFetchingCronRunLog = 3;
    for ($currentAttemptForFetchingCronRunLog = 1;
         $currentAttemptForFetchingCronRunLog <= $maxRetriesForFetchingCronRunLog;
         $currentAttemptForFetchingCronRunLog++) {
      try {
        $fetchCronRunLog = $db2->query(
          query: 'SELECT cron_name, last_run_timestamp, last_status, last_summary 
                  FROM cron_run_log'
        );
        return $fetchCronRunLog->fetchAll(mode: PDO::FETCH_ASSOC) ?: [];
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_FUNC_DB_R_005,
            usercode: $_SESSION['usercode'] ?? 'SYSTEM',
            userRole: $_SESSION['role'] ?? 'SYSTEM',
            url: getCurrentURL(),
            detail: 'Error fetching cron run logs: ' . $ex->getMessage()
          );
          return [];
        }
      }

      if ($currentAttemptForFetchingCronRunLog === $maxRetriesForFetchingCronRunLog) {
        logAppError(
          db2: $db2,
          errorCode: ERR_FUNC_DB_R_006,
          usercode: $_SESSION['usercode'] ?? 'SYSTEM',
          userRole: $_SESSION['role'] ?? 'SYSTEM',
          url: getCurrentURL(),
          detail: 'Error fetching cron run logs: Max retry attempts exhausted.'
        );
        return [];
      }

      sleep(seconds: 2 ** $currentAttemptForFetchingCronRunLog);
    }
    return []; // Defense for Return Type
  }