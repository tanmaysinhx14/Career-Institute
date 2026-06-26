<?php
  function loadEnv(string $filePath): bool {
    if (!is_file(filename: $filePath)) {
      return false;
    }

    $lines = file(filename: $filePath, flags: FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
      return false;
    }

    foreach ($lines as $line) {
      $line = trim(string: $line);

      if ($line === '' || str_starts_with(haystack: $line, needle: '#')) {
        continue;
      }

      [$key, $value] = array_pad(array: explode(separator: '=', string: $line, limit: 2), length: 2, value: null);

      $key = trim(string: (string) $key);
      if ($key === '' || is_null(value: $value)) {
        continue;
      }

      $value = trim(string: $value);

      if (
        strlen(string: $value) >= 2 &&
        (
          ($value[0] === '"' && $value[strlen(string: $value) - 1] === '"') ||
          ($value[0] === "'" && $value[strlen(string: $value) - 1] === "'")
        )
      ) {
        $value = substr(string: $value, offset: 1, length: -1);
      }

      if (getenv(name: $key) === false) {
        putenv(assignment: $key . '=' . $value);
      } else {
        $value = (string) getenv(name: $key);
      }

      $_ENV[$key] = $value;
      $_SERVER[$key] = $value;
    }

    return true;
  }