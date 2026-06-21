#!/usr/bin/php
<?php
  $root = __DIR__;
  $php = PHP_BINARY;

  function runScript(string $path, string $php): void {
    $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
    $process = proc_open([$php, $path], $descriptors, $pipes);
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

  runScript($root . '/sendQueuedEmails.php', $php);

  $db2 = connectDatabase('DB2', PDO::ERRMODE_SILENT);

  if ($db2 instanceof PDO) {
    if (shouldRunCron($db2, 'clearDeviceDetails', 86400)) {
      runScript($root . '/clearDeviceDetails.php', $php);
    }
    if (shouldRunCron($db2, 'clearExpiredNotifications', 86400)) {
      runScript($root . '/clearExpiredNotifications.php', $php);
    }
    if (shouldRunCron($db2, 'deleteDeactivatedUsers', 86400)) {
      runScript($root . '/deleteDeactivatedUsers.php', $php);
    }
  }

  $functionsRoot = $root . '/../functions';
  require_once $functionsRoot . '/database/database.php';
  require_once $functionsRoot . '/security/envLoader.php';
  require_once $functionsRoot . '/utility/errorLogger.php';
  require_once $functionsRoot . '/cron/cron.php';
  loadEnv($functionsRoot . '/security/credentials.env');

  $db2 = connectDatabase('DB2', PDO::ERRMODE_SILENT);

  if ($db2 instanceof PDO) {
    $logs = fetchCronRunLog($db2);
    echo "\n----- CRON STATUS SUMMARY -----\n";
    foreach ($logs as $row) {
      $ts = $row['last_run_timestamp'] ?? 'NEVER';
      $status = $row['last_status'] ?? 'UNKNOWN';
      $summary = $row['last_summary'] ?? '-';
      echo str_pad($row['cron_name'], 28) . " | " . str_pad($status, 8) . " | " . $ts . " | " . $summary . "\n";
    }
    echo "--------------------------------\n";
  }
?>