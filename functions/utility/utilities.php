<?php
  /** @noinspection PhpNoReturnAttributeCanBeAddedInspection */
  /** @noinspection BadExpressionStatementJS */

  /**
   * @param mixed $value1
   * @param mixed $value2
   * @param string $equalityType
   * @return bool
   */
  function checkForEquality(mixed $value1, mixed $value2, string $equalityType): bool {
    return match ($equalityType) {
      'normal' => $value1 == $value2,
      'strict' => $value1 === $value2,
      default  => false,
    };
  }

  /**
   * @return string
   */
  function getCurrentURL(): string {
    $scheme = isHttpsRequest() ? 'https' : 'http';
    $host = preg_replace(pattern: '/[^A-Za-z0-9.\-:]/', replacement: '', subject: (string)($_SERVER['HTTP_HOST'] ?? 'localhost'));
    $requestUri = preg_replace(pattern: '/[\r\n]+/', replacement: '', subject: (string)($_SERVER['REQUEST_URI'] ?? '/'));

    return $scheme . '://' . $host . $requestUri;
  }

  /**
   * @param string $userRole
   * @param int $id
   * @return string|null
   */
  function generateUserCode(string $userRole, int $id): ?string {
    $currentYear = date(format: "Y");
    $paddedID = str_pad(string: (string)$id, length: 4, pad_string: '0', pad_type: STR_PAD_LEFT);

    return match ($userRole) {
      'student' => 'CI-ST' . $currentYear . $paddedID,
      'faculty' => 'CI-FC' . $currentYear . $paddedID,
      'admin'   => 'CI-AD' . $currentYear . $paddedID,
      default   => null,
    };
  }

  /**
   * @param int $length
   * @return string
   */
  function generateReferenceCode(int $length = 8): string {
    $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $token = '';
    $maxIndex = strlen(string: $characters) - 1;

    for ($i = 0; $i < $length; $i++) {
      try {
        $token .= $characters[random_int(min: 0, max: $maxIndex)];
      }
      catch (Exception) {
        $token .= null;
      }
    }

    return $token;
  }

  /**
   * @param string $usercode
   * @return string|null
   */
  function getUserRoleUsingUsercode(string $usercode): ?string {
    $prefix = substr(string: $usercode, offset: 3, length: 2);

    return match ($prefix) {
      'ST' => 'student',
      'FC' => 'faculty',
      'AD' => 'admin',
      default => null,
    };
  }

  /**
   * @param string $code
   * @return string
   */
  function prettyPrintClassCode(string $code): string {
    $parts = explode(separator: '-', string: trim(string: $code));

    if (count(value: $parts) < 2) {
      return $code;
    }

    $class = $parts[0];
    $board = $parts[1];
    $stream = $parts[2] ?? null;

    if (is_null(value: $stream) || strtoupper(string: $stream) === 'NULL' || $stream === '') {
      return "$class $board";
    }

    return "$class $board ($stream)";
  }

  /**
   * @param string $url
   * @param int $duration
   * @return void
   */
  function redirectTo(string $url, int $duration = 0): void {
    $safeUrl = preg_replace(pattern: '/[\r\n]+/', replacement: '', subject: $url);

    if ($duration <= 0 && !headers_sent()) {
      header(header: 'Location: ' . $safeUrl, response_code: 303);
      exit;
    }

    echo '<script nonce="' . escapeOutput(value: CSP_NONCE) . '">
    setTimeout(function () {
      window.location.href = ' . json_encode(value: $safeUrl, flags: JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) . ';
    }, ' . ($duration * 1000) . ')
  </script>';
    exit;
  }

  /**
   * @param string|int|float|bool|Stringable|null $value
   * @param int $maxLength
   * @return string
   */
  function normalizeInput(string|int|float|bool|Stringable|null $value, int $maxLength = 255): string {
    $input = trim(string: (string)($value ?? ''));
    $input = preg_replace(pattern: '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', replacement: '', subject: $input) ?? $input;

    if ($maxLength > 0 && mb_strlen(string: $input) > $maxLength) {
      $input = mb_substr(string: $input, start: 0, length: $maxLength, encoding: 'UTF-8');
    }

    return $input;
  }

  /**
   * @param string|int|float|bool|Stringable|null $value
   * @param int $maxLength
   * @return string
   */
  function readPasswordInput(string|int|float|bool|Stringable|null $value, int $maxLength = 1024): string {
    $input = (string)($value ?? '');
    $input = str_replace(search: "\0", replace: '', subject: $input);

    if ($maxLength > 0 && strlen(string: $input) > $maxLength) {
      $input = substr(string: $input, offset: 0, length: $maxLength);
    }

    return $input;
  }

  /** Store a public-facing toast message for the current session.
   *
   * @param string $message
   * @param string $type
   * @param int $duration
   * @param string|null $errorCode
   * @return void
   * */
  function setToast(string $message, string $type, int $duration = 7000, ?string $errorCode = null): void {
    $currentRole = $_SESSION['role'] ?? null;
    $toastMessage = $message;

    if (!is_null(value: $errorCode) && $currentRole === 'admin') {
      $toastMessage .= ' [' . $errorCode . ']';
    }

    $_SESSION['toasts'][] = ['message' => $toastMessage, 'type' => $type, 'duration' => $duration,];
  }

  /**
   * @param string|int|float|bool|Stringable|null $value
   * @return string
   */
  function escapeOutput(string|int|float|bool|Stringable|null $value): string {
    return htmlspecialchars(string: (string)($value ?? ''), flags: ENT_QUOTES | ENT_SUBSTITUTE, encoding: 'UTF-8');
  }

  /**
   * @param string $message
   * @return string
   */
  function buildFieldError(string $message): string {
    return '<span class="text-danger d-flex my-3"><span class="material-symbols-outlined me-2">error</span>' . escapeOutput(value: $message) . '</span>';
  }

  /**
   * Generate a cryptographically secure password-reset OTP.
   *
   * @param PDO $db2
   * @return int|null
   */
  function generatePasswordResetOTP(PDO $db2): ?int {
    try {
      return random_int(min: 100000, max: 999999);
    }
    catch (Exception $ex) {
      logAppError(
        db2: $db2,
        errorCode: ERR_FUNC_SV_003,
        usercode: $_SESSION['usercode'] ?? null,
        userRole: $_SESSION['role'] ?? null,
        url: getCurrentURL(),
        detail: 'Error occurred while generating Password Change OTP: ' . $ex->getMessage()
      );
      return null;
    }
  }

  function formatBatchLabel(string $code): string {
    [$grade, $board, $stream] = array_pad(array: explode(separator: '-', string: $code, limit: 3), length: 3, value: 'NULL');
    $roman = ['5' => 'V', '6' => 'VI', '7' => 'VII', '8' => 'VIII', '9' => 'IX', '10' => 'X', '11' => 'XI', '12' => 'XII'];
    $gradeLabel = $roman[$grade] ?? $grade;
    $streamLabel = ($stream && $stream !== 'NULL') ? ' (' . ucfirst(string: strtolower(string: $stream)) . ')' : '';
    return $gradeLabel . ' ' . $board . $streamLabel;
  }

  /**
   * @param array $rawPairs
   * @param array $activeBatchlist
   * @param array $activeSubjects
   * @return array
   */
  function buildValidPairs(array $rawPairs, array $activeBatchlist, array $activeSubjects): array {
    $validPairs = [];
    $seenPairs = [];

    foreach ($rawPairs as $pair) {
      $b = normalizeInput(value: $pair['batch'] ?? null);
      $s = normalizeInput(value: $pair['subject'] ?? null);
      $key = $b . '|' . $s;

      if (in_array(needle: $b, haystack: $activeBatchlist, strict: true) && in_array(needle: $s, haystack: $activeSubjects, strict: true) && !isset($seenPairs[$key])) {
        $seenPairs[$key] = true;
        $validPairs[] = ['batch' => $b, 'subject' => $s];
      }
    }
    return $validPairs;
  }