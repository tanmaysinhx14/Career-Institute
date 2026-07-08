#!/usr/bin/php
<?php
  $root = __DIR__;
  $php = PHP_BINARY;
  
  $functionsRoot = $root . '/../functions';

  require_once $functionsRoot . '/database/database.php';

  require_once $functionsRoot . '/security/encryption.php';
  loadEnv(filePath: __DIR__ . '/../credentials.env');

  require_once $functionsRoot . '/utility/errorLogger.php';

  require_once $functionsRoot . '/cron/cron.php';


  $db2 = connectDatabase(dbPrefix: 'DB2', connectionMode: PDO::ERRMODE_SILENT);

  function runScript(string $path, string $php): void {
    $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
    $process = proc_open(command: [$php, $path], descriptor_spec: $descriptors, pipes: $pipes);
    if (is_resource($process)) {
      fclose($pipes[0]);
      $out = stream_get_contents($pipes[1]);
      $err = stream_get_contents($pipes[2]);
      fclose($pipes[1]);
      fclose($pipes[2]);
      proc_close($process);
      echo $out;
      if ($err) {
        error_log($err);
      }
    }
  }

  runScript(path: $root . '/sendQueuedEmails.php', php: $php);

  if ($db2 instanceof PDO) {
    if (shouldRunCron(db2: $db2, cronName: 'clearDeviceDetails', minIntervalSeconds: 86400)) {
      runScript(path: $root . '/clearDeviceDetails.php', php: $php);
    }
    if (shouldRunCron(db2: $db2, cronName: 'clearExpiredNotifications', minIntervalSeconds: 86400)) {
      runScript(path: $root . '/clearExpiredNotifications.php', php: $php);
    }
    if (shouldRunCron(db2: $db2, cronName: 'deleteDeactivatedUsers', minIntervalSeconds: 86400)) {
      runScript(path: $root . '/deleteDeactivatedUsers.php', php: $php);
    }
    if (shouldRunCron(db2: $db2, cronName: 'decayMalpracticeCounters', minIntervalSeconds: 86400)) {
      runScript(path: $root . '/decayMalpracticeCounters.php', php: $php);
    }
    if (shouldRunCron(db2: $db2, cronName: 'reportMalpracticeActivity', minIntervalSeconds: 86400)) {
      runScript(path: $root . '/reportMalpracticeActivity.php', php: $php);
    }
    if (shouldRunCron(db2: $db2, cronName: 'clearExpiredRateLimits', minIntervalSeconds: 86400)) {
      runScript(path: $root . '/clearExpiredRateLimits.php', php: $php);
    }
  }

  if ($db2 instanceof PDO) {
    $logs = fetchCronRunLog($db2);
    echo "\n----- CRON STATUS SUMMARY -----\n";
    foreach ($logs as $row) {
      $ts = $row['last_run_timestamp'] ?? 'NEVER';
      $status = $row['last_status'] ?? 'UNKNOWN';
      $summary = $row['last_summary'] ?? '-';
      echo str_pad(string: $row['cron_name'], length: 28) . " | " . str_pad(string: $status, length: 8) . " | " . $ts . " | " . $summary . "\n";
    }
    echo "--------------------------------\n";
  }