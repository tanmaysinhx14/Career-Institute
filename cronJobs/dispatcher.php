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

  $hour = (int) date('H');
  $minute = (int) date('i');

  if ($hour === 2 && $minute === 0) {
    runScript($root . '/clearDeviceDetails.php', $php);
  }
  if ($hour === 2 && $minute === 5) {
    runScript($root . '/clearExpiredNotifications.php', $php);
  }
  if ($hour === 2 && $minute === 10) {
    runScript($root . '/deleteDeactivatedUsers.php', $php);
}