<?php
  /**
   * @param PDO $db2
   * @param int $limit
   * @return array
   */
  function fetchQueuedEmailRecords(PDO $db2, int $limit = 25): array {
    $limit = max(1, min(100, $limit));

    try {
      $STMT_fetchQueuedEmailRecords = $db2->query(
        query: 'SELECT email_usercode, email_subject, email_body, email_recipient
                FROM email_records
                LIMIT ' . $limit
      );
      $queuedEmailRecords = $STMT_fetchQueuedEmailRecords->fetchAll(mode: PDO::FETCH_ASSOC);

      return is_array(value: $queuedEmailRecords) ? $queuedEmailRecords : [];
    }
    catch (PDOException) {
      return [];
    }
  }

  /**
   * @param PDO $db2
   * @param array $record
   * @return bool
   */
  function deleteQueuedEmailRecord(PDO $db2, array $record): bool {
    $STMT_deleteQueuedEmailRecord = 'DELETE FROM email_records
                                     WHERE email_usercode = :usercode
                                     AND email_subject = :subject
                                     AND email_body = :body
                                     AND email_recipient = :recipient
                                     LIMIT 1';

    try {
      $deleteQueuedEmailRecord = $db2->prepare(query: $STMT_deleteQueuedEmailRecord);
      $deleteQueuedEmailRecord->bindValue(param: ':usercode', value: (string) ($record['email_usercode'] ?? ''));
      $deleteQueuedEmailRecord->bindValue(param: ':subject', value: (string) ($record['email_subject'] ?? ''));
      $deleteQueuedEmailRecord->bindValue(param: ':body', value: (string) ($record['email_body'] ?? ''));
      $deleteQueuedEmailRecord->bindValue(param: ':recipient', value: (string) ($record['email_recipient'] ?? ''));

      return $deleteQueuedEmailRecord->execute();
    }
    catch (PDOException) {
      return false;
    }
  }

  /**
   * @param PDO $db2
   * @param string $cronName
   * @param int $minIntervalSeconds
   * @return bool
   */
  function shouldRunCron(PDO $db2, string $cronName, int $minIntervalSeconds): bool {
    $checkCronLastRunTimestamp = $db2->prepare(
      query: 'SELECT last_run_timestamp 
              FROM cron_run_log 
              WHERE cron_name = :name 
              LIMIT 1');
    $checkCronLastRunTimestamp->bindValue(param: ':name', value: $cronName);
    $checkCronLastRunTimestamp->execute();
    $lastRun = $checkCronLastRunTimestamp->fetchColumn();

    if (!$lastRun) {
      return true; // Never Run
    }

    return (time() - strtotime(datetime: $lastRun)) >= $minIntervalSeconds;
  }

  /**
   * @param PDO $db2
   * @param string $cronName
   * @param string $status
   * @param string $summary
   * @return void
   */
  function updateCronRunLog(PDO $db2, string $cronName, string $status, string $summary): void {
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
    }
    catch (Throwable) {
    }
  }

  /**
   * @param PDO $db2
   * @return array
   */
  function fetchCronRunLog(PDO $db2): array {
    try {
      $fetchCronRunLog = $db2->query(
        query: 'SELECT cron_name, last_run_timestamp, last_status, last_summary 
                FROM cron_run_log');
      return $fetchCronRunLog->fetchAll(mode: PDO::FETCH_ASSOC) ?: [];
    }
    catch (Throwable) {
      return [];
    }
  }