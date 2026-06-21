<?php 
  function fetchQueuedEmailRecords(PDO $db, int $limit = 25): array {
    $limit = max(1, min(100, $limit));

    try {
      $stmt = $db->query(
        'SELECT email_usercode, email_subject, email_body, email_recipient
         FROM email_records
         LIMIT ' . $limit
      );
      $records = $stmt->fetchAll(PDO::FETCH_ASSOC);

      return is_array($records) ? $records : [];
    }
    catch (PDOException) {
      return [];
    }
  }

  function deleteQueuedEmailRecord(PDO $db, array $record): bool {
    $sql = 'DELETE FROM email_records
            WHERE email_usercode = :usercode
              AND email_subject = :subject
              AND email_body = :body
              AND email_recipient = :recipient
            LIMIT 1';

    try {
      $stmt = $db->prepare($sql);
      $stmt->bindValue(':usercode', (string) ($record['email_usercode'] ?? ''), PDO::PARAM_STR);
      $stmt->bindValue(':subject', (string) ($record['email_subject'] ?? ''), PDO::PARAM_STR);
      $stmt->bindValue(':body', (string) ($record['email_body'] ?? ''), PDO::PARAM_STR);
      $stmt->bindValue(':recipient', (string) ($record['email_recipient'] ?? ''), PDO::PARAM_STR);

      return $stmt->execute();
    }
    catch (PDOException) {
      return false;
    }
  }

  function shouldRunCron(PDO $db, string $cronName, int $minIntervalSeconds): bool {
    $stmt = $db->prepare('SELECT last_run_timestamp FROM cron_run_log WHERE cron_name = :name LIMIT 1');
    $stmt->bindValue(':name', $cronName, PDO::PARAM_STR);
    $stmt->execute();
    $lastRun = $stmt->fetchColumn();

    if (!$lastRun) {
      return true; // never run
    }

    return (time() - strtotime($lastRun)) >= $minIntervalSeconds;
  }

  function updateCronRunLog(PDO $db, string $cronName, string $status, string $summary): void {
    try {
      $stmt = $db->prepare(
        'UPDATE cron_run_log
        SET last_run_timestamp = :ts, last_status = :status, last_summary = :summary
        WHERE cron_name = :name'
      );
      $stmt->bindValue(':ts', date('Y-m-d H:i:s'), PDO::PARAM_STR);
      $stmt->bindValue(':status', $status, PDO::PARAM_STR);
      $stmt->bindValue(':summary', $summary, PDO::PARAM_STR);
      $stmt->bindValue(':name', $cronName, PDO::PARAM_STR);
      $stmt->execute();
    }
    catch (Throwable) {
    }
  }

  function fetchCronRunLog(PDO $db): array {
    try {
      $stmt = $db->query('SELECT cron_name, last_run_timestamp, last_status, last_summary FROM cron_run_log');
      return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
    catch (Throwable) {
      return [];
    }
  }
?>