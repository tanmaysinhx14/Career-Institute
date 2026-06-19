<?php
  function loadEnv(string $filePath): bool {
    if (!is_file($filePath)) {
      return false;
    }

    $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
      return false;
    }

    foreach ($lines as $line) {
      $line = trim($line);

      if ($line === '' || str_starts_with($line, '#')) {
        continue;
      }

      [$key, $value] = array_pad(explode('=', $line, 2), 2, null);

      $key = trim((string) $key);
      if ($key === '' || $value === null) {
        continue;
      }

      $value = trim($value);

      if (
        strlen($value) >= 2 &&
        (
          ($value[0] === '"' && $value[strlen($value) - 1] === '"') ||
          ($value[0] === "'" && $value[strlen($value) - 1] === "'")
        )
      ) {
        $value = substr($value, 1, -1);
      }

      if (getenv($key) === false) {
        putenv($key . '=' . $value);
      } else {
        $value = (string) getenv($key);
      }

      $_ENV[$key] = $value;
      $_SERVER[$key] = $value;
    }

    return true;
  }
?>
