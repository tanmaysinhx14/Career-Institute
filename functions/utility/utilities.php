<?php /** @noinspection BadExpressionStatementJS */
/** @noinspection PhpNoReturnAttributeCanBeAddedInspection */
function isHttpsRequest(): bool {
    return (
      (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
      ||
      (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
      ||
      (($_SERVER['REQUEST_SCHEME'] ?? '') === 'https')
    );
  }

  function issueSecurityHeaders(): void {
    if (headers_sent()) {
      return;
    }

    header(header: 'X-Content-Type-Options: nosniff');
    header(header: 'Referrer-Policy: strict-origin-when-cross-origin');
    header(header: 'X-Frame-Options: DENY');
    header(header: "Content-Security-Policy: base-uri 'self'; form-action 'self'; frame-ancestors 'none'; object-src 'none'");
    header(header: 'Permissions-Policy: geolocation=(), microphone=(), camera=()');

    if (isHttpsRequest()) {
      header(header: 'Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
  }

  function getCurrentURL(): string {
    $scheme = isHttpsRequest() ? 'https' : 'http';
    $host = preg_replace(pattern: '/[^A-Za-z0-9.\-:]/', replacement: '', subject: (string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
    $requestUri = preg_replace(pattern: '/[\r\n]+/', replacement: '', subject: (string) ($_SERVER['REQUEST_URI'] ?? '/'));

    return $scheme . '://' . $host . $requestUri;
  }

  function checkForEquality(mixed $value1, mixed $value2, string $equalityType): bool {
    return match ($equalityType) {
      'normal' => $value1 == $value2,
      'strict' => $value1 === $value2,
      default => false,
    };
  }

  function formatTimestampForStorage(int $timestamp): ?string {
    try {
      return (new DateTimeImmutable(datetime: '@' . $timestamp))->setTimezone(timezone: new DateTimeZone(timezone: 'Asia/Kolkata'))->format(format: 'Y-m-d H:i:s');
    }
    catch (Exception) {
      return null;
    }
  }

  function parseStoredTimestamp(?string $inputTimestamp): ?DateTimeImmutable {
    if (!is_string(value: $inputTimestamp) || trim(string: $inputTimestamp) === '') {
      return null;
    }

    $parsed = DateTimeImmutable::createFromFormat(
      format: 'Y-m-d H:i:s', datetime: trim(string: $inputTimestamp), timezone: new DateTimeZone(timezone: 'Asia/Kolkata')
    );

    return $parsed ?: null;
  }

  function formatTimestampForDisplay(?string $storedTimestamp): ?string {
    $dt = parseStoredTimestamp(inputTimestamp: $storedTimestamp);
    return $dt?->format(format: 'd/m/Y H:i:s');

  }

  function getCurrentTimestamp(): ?string {
    return formatTimestampForStorage(timestamp: time());
  }

  function getTimestampAfterSeconds(int $seconds): string {
    return formatTimestampForStorage(timestamp: time() + max(0, $seconds));
  }

  function getTimestampAfterDays(int $days = 7): string {
    return getTimestampAfterSeconds(seconds: $days * 86400);
  }

  function isStoredTimestampExpired(?string $inputTimestamp): bool {
    $parsed = parseStoredTimestamp(inputTimestamp: $inputTimestamp);

    if ($parsed === null) {
      return true;
    }

    return $parsed->getTimestamp() <= time();
  }

  function parseDeactivationTimestamp(?string $timestamp): ?string {
    if (!$timestamp) return null;

    try {
      $dt = new DateTime(datetime: $timestamp);
    }
    catch (Exception) {
      return null;
    }
    $dt->modify(modifier: '+30 days');
    $dt->modify(modifier: '+1 day');
    $dt->setTime(hour: 0, minute: 10);
    return $dt->format(format: 'Y-m-d H:i:s');
  }

  function generateUserCode(string $userType, int $lastEnteredID): ?string {
    $currentYear = date(format: "Y");
    $paddedID = str_pad(string: (string) $lastEnteredID, length: 4, pad_string: '0', pad_type: STR_PAD_LEFT);

    return match ($userType) {
      'student' => 'CI-ST' . $currentYear . $paddedID,
      'faculty' => 'CI-FC' . $currentYear . $paddedID,
      'admin' => 'CI-AD' . $currentYear . $paddedID,
      default => null,
    };
  }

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

  function redirectTo(string $url, int $timeout = 0): void {
    $safeUrl = preg_replace(pattern: '/[\r\n]+/', replacement: '', subject: $url);

    if ($timeout <= 0 && !headers_sent()) {
      header(header: 'Location: ' . $safeUrl, response_code: 303);
      exit;
    }

    echo '<script>
      setTimeout(function () {
        window.location.href = ' . json_encode(value: $safeUrl) . ';
      }, ' . ($timeout * 1000) . ')
    </script>';
    exit;
  }

  function prettyPrintClassCode(string $code): string {
    $parts = explode(separator: '-', string: trim(string: $code));

    if (count(value: $parts) < 2) {
      return $code;
    }

    $class = $parts[0];
    $board = $parts[1];
    $stream = $parts[2] ?? null;

    if ($stream === null || strtoupper(string: $stream) === 'NULL' || $stream === '') {
      return "$class $board";
    }

    return "$class $board ($stream)";
  }

  function updateOTPRequestTimestamp(PDO $db, string $usertype, string $usercode, string $timestamp): bool {
    if (!isValidSqlIdentifier(identifier: $usertype)) {
      return false;
    }

    $STMT_updateOTPRequestTimestamp = "UPDATE {$usertype}_timestamps
                                        SET {$usertype}_last_OTP_request_timestamp = :last_OTP_request_timestamp
                                        WHERE {$usertype}_usercode = :usercode";

    $updateOTPRequestTimestamp = $db->prepare(query: $STMT_updateOTPRequestTimestamp);

    $updateOTPRequestTimestamp->bindValue(param: ':last_OTP_request_timestamp', value: $timestamp);
    $updateOTPRequestTimestamp->bindValue(param: ':usercode', value: $usercode);
    
    $currentAttemptForUpdatingOTPRequestTimestamp = 0;
    $maxRetriesForUpdatingOTPRequestTimestamp = 3;
    while ($currentAttemptForUpdatingOTPRequestTimestamp < $maxRetriesForUpdatingOTPRequestTimestamp) {
      try {
        if ($updateOTPRequestTimestamp->execute()) {
          return true;
        }
      }
      catch (PDOException $exception) {
        if (!isRetryablePdoException(ex: $exception)) {
          return false;
        }
      }

      $currentAttemptForUpdatingOTPRequestTimestamp++;
      sleep(seconds: 5);
    }

    return false;
  }

  function getSecondsPassed(string $inputTimestamp): int{
    $parsed = parseStoredTimestamp(inputTimestamp: $inputTimestamp);

    if ($parsed === null) {
      return PHP_INT_MAX;
    }

    return time() - $parsed->getTimestamp();
  }

  function isEligibleForBatchChange(string $lastUpdatedAt): bool {
    $lastUpdate = parseStoredTimestamp(inputTimestamp: $lastUpdatedAt);

    if ($lastUpdate === null) {
      return false;
    }

    $year  = (int) $lastUpdate->format(format: 'Y');
    $month = (int) $lastUpdate->format(format: 'm');

    $unlockYear = ($month >= 4) ? ($year + 1) : $year;
    try {
      $unlockDate = new DateTimeImmutable(datetime: $unlockYear . '-04-01 00:00:00', timezone: new DateTimeZone(timezone: 'Asia/Kolkata'));
    }
    catch (Exception) {
      return false;
    }

    try {
      return (new DateTimeImmutable(datetime: 'now', timezone: new DateTimeZone(timezone: 'Asia/Kolkata'))) >= $unlockDate;
    }
    catch (Exception) {
      return false;
    }
  }

  function ensureRateLimitStore(): void {
    if (!isset($_SESSION['rate_limits']) || !is_array(value: $_SESSION['rate_limits'])) {
      $_SESSION['rate_limits'] = [];
    }
  }

  function getRateLimitStatus(string $key, int $maxAttempts = 5, int $windowSeconds = 900, int $blockSeconds = 300): array {
    if (session_status() !== PHP_SESSION_ACTIVE) {
      return [
        'limited' => false,
        'retry_after' => 0,
        'attempts' => 0,
      ];
    }

    ensureRateLimitStore();

    $now = time();
    $bucket = $_SESSION['rate_limits'][$key] ?? [
      'window_started_at' => $now,
      'attempts' => 0,
      'blocked_until' => 0,
    ];

    if (($bucket['blocked_until'] ?? 0) > $now) {
      return [
        'limited' => true,
        'retry_after' => (int) $bucket['blocked_until'] - $now,
        'attempts' => (int) ($bucket['attempts'] ?? 0),
      ];
    }

    if (($bucket['window_started_at'] ?? $now) + $windowSeconds <= $now) {
      $bucket = [
        'window_started_at' => $now,
        'attempts' => 0,
        'blocked_until' => 0,
      ];
      $_SESSION['rate_limits'][$key] = $bucket;
    }

    return [
      'limited' => false,
      'retry_after' => 0,
      'attempts' => (int) ($bucket['attempts'] ?? 0),
      'max_attempts' => $maxAttempts,
      'block_seconds' => $blockSeconds,
      'window_seconds' => $windowSeconds,
    ];
  }

  function registerRateLimitFailure(string $key, int $maxAttempts = 5, int $windowSeconds = 900, int $blockSeconds = 300): int {
    if (session_status() !== PHP_SESSION_ACTIVE) {
      return 0;
    }

    ensureRateLimitStore();

    $now = time();
    $bucket = $_SESSION['rate_limits'][$key] ?? [
      'window_started_at' => $now,
      'attempts' => 0,
      'blocked_until' => 0,
    ];

    if (($bucket['window_started_at'] ?? $now) + $windowSeconds <= $now) {
      $bucket = [
        'window_started_at' => $now,
        'attempts' => 0,
        'blocked_until' => 0,
      ];
    }

    $bucket['attempts'] = (int) ($bucket['attempts'] ?? 0) + 1;

    if ($bucket['attempts'] >= $maxAttempts) {
      $bucket['blocked_until'] = $now + $blockSeconds;
      $bucket['attempts'] = 0;
      $bucket['window_started_at'] = $now;
    }

    $_SESSION['rate_limits'][$key] = $bucket;

    return max(0, (int) ($bucket['blocked_until'] ?? 0) - $now);
  }

  function clearRateLimit(string $key): void {
    if (session_status() !== PHP_SESSION_ACTIVE) {
      return;
    }

    ensureRateLimitStore();
    unset($_SESSION['rate_limits'][$key]);
  }

  function normalizeInput(mixed $value, int $maxLength = 255): string {
    if (is_array(value: $value)) {
      return '';
    }

    $input = htmlspecialchars_decode(string: (string) ($value ?? ''), flags: ENT_QUOTES);
    $input = trim(string: $input);
    $input = preg_replace(pattern: '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', replacement: '', subject: $input) ?? $input;

    if ($maxLength > 0 && strlen(string: $input) > $maxLength) {
      $input = function_exists(function: 'mb_substr')
        ? mb_substr(string: $input, start: 0, length: $maxLength, encoding: 'UTF-8')
        : substr(string: $input, offset: 0, length: $maxLength);
    }

    return $input;
  }

  function readPasswordInput(mixed $value, int $maxLength = 1024): string {
    if (is_array(value: $value)) {
      return '';
    }

    $input = (string) ($value ?? '');
    $input = str_replace(search: "\0", replace: '', subject: $input);

    if ($maxLength > 0 && strlen(string: $input) > $maxLength) {
      $input = substr(string: $input, offset: 0, length: $maxLength);
    }

    return $input;
  }

  function buildRequestRateLimitIdentity(string $extra = ''): string {
    $environment = getUserLoginEnvironment();
    $ipAddress = (string) ($environment['ip_address'] ?? 'Unknown');
    $userAgent = (string) ($environment['user_agent'] ?? 'Unknown');
    $acceptLanguage = (string) ($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '');

    return hash(algo: 'sha256', data: strtolower(string: $ipAddress) . '|' . $userAgent . '|' . $acceptLanguage . '|' . $extra);
  }

  function getRateLimitRecordKey(string $actionKey, string $identityHash): string {
    return hash(algo: 'sha256', data: $actionKey . '|' . $identityHash);
  }

  function getDatabaseRateLimitStatus(PDO $db, string $actionKey, string $identityHash, int $maxAttempts = 5, int $windowSeconds = 900, int $blockSeconds = 300): array {
    try {
      $limiterKey = getRateLimitRecordKey(actionKey: $actionKey, identityHash: $identityHash);
      $stmt = $db->prepare(query: 'SELECT attempts, window_started_at, blocked_until FROM app_rate_limits WHERE limiter_key = :limiter_key LIMIT 1');
      $stmt->bindValue(param: ':limiter_key', value: $limiterKey);
      $stmt->execute();
      $record = $stmt->fetch(mode: PDO::FETCH_ASSOC) ?: null;

      if ($record === null) {
        return ['limited' => false, 'retry_after' => 0, 'attempts' => 0, 'max_attempts' => $maxAttempts];
      }

      $blockedUntil = parseStoredTimestamp(inputTimestamp: $record['blocked_until'] ?? null);
      if ($blockedUntil !== null && $blockedUntil->getTimestamp() > time()) {
        return [
          'limited' => true,
          'retry_after' => max(1, $blockedUntil->getTimestamp() - time()),
          'attempts' => (int) ($record['attempts'] ?? 0),
          'max_attempts' => $maxAttempts,
        ];
      }

      $windowStartedAt = parseStoredTimestamp(inputTimestamp: $record['window_started_at'] ?? null);
      if ($windowStartedAt === null || ($windowStartedAt->getTimestamp() + $windowSeconds) <= time()) {
        return ['limited' => false, 'retry_after' => 0, 'attempts' => 0, 'max_attempts' => $maxAttempts];
      }

      return [
        'limited' => false,
        'retry_after' => 0,
        'attempts' => (int) ($record['attempts'] ?? 0),
        'max_attempts' => $maxAttempts,
        'block_seconds' => $blockSeconds,
        'window_seconds' => $windowSeconds,
      ];
    }
    catch (PDOException) {
      return ['limited' => false, 'retry_after' => 0, 'attempts' => 0, 'max_attempts' => $maxAttempts];
    }
  }

  function registerDatabaseRateLimitFailure(PDO $db, string $actionKey, string $identityHash, int $maxAttempts = 5, int $windowSeconds = 900, int $blockSeconds = 300): int {
    try {
      $limiterKey = getRateLimitRecordKey(actionKey: $actionKey, identityHash: $identityHash);
      $now = time();
      $nowStored = formatTimestampForStorage(timestamp: $now);
      $blockedUntilStored = null;
      $attempts = 1;
      $windowStartedAtStored = $nowStored;

      $stmt = $db->prepare(query: 'SELECT attempts, window_started_at, blocked_until FROM app_rate_limits WHERE limiter_key = :limiter_key LIMIT 1');
      $stmt->bindValue(param: ':limiter_key', value: $limiterKey);
      $stmt->execute();
      $record = $stmt->fetch(mode: PDO::FETCH_ASSOC) ?: null;

      if ($record !== null) {
        $blockedUntil = parseStoredTimestamp(inputTimestamp: $record['blocked_until'] ?? null);
        if ($blockedUntil !== null && $blockedUntil->getTimestamp() > $now) {
          return max(1, $blockedUntil->getTimestamp() - $now);
        }

        $windowStartedAt = parseStoredTimestamp(inputTimestamp: $record['window_started_at'] ?? null);
        if ($windowStartedAt !== null && ($windowStartedAt->getTimestamp() + $windowSeconds) > $now) {
          $windowStartedAtStored = $windowStartedAt->format(format: 'Y-m-d H:i:s');
          $attempts = (int) ($record['attempts'] ?? 0) + 1;
        }
      }

      if ($attempts >= $maxAttempts) {
        $blockedUntilStored = formatTimestampForStorage(timestamp: $now + $blockSeconds);
        $attempts = 0;
        $windowStartedAtStored = $nowStored;
      }

      $upsert = $db->prepare(
        query: 'INSERT INTO app_rate_limits
          (limiter_key, action_key, identity_hash, attempts, window_started_at, blocked_until, last_attempt_at, updated_at)
         VALUES
          (:limiter_key, :action_key, :identity_hash, :attempts, :window_started_at, :blocked_until, :last_attempt_at, :updated_at)
         ON DUPLICATE KEY UPDATE
          attempts = VALUES(attempts),
          window_started_at = VALUES(window_started_at),
          blocked_until = VALUES(blocked_until),
          last_attempt_at = VALUES(last_attempt_at),
          updated_at = VALUES(updated_at)'
      );
      $upsert->bindValue(param: ':limiter_key', value: $limiterKey);
      $upsert->bindValue(param: ':action_key', value: $actionKey);
      $upsert->bindValue(param: ':identity_hash', value: $identityHash);
      $upsert->bindValue(param: ':attempts', value: $attempts, type: PDO::PARAM_INT);
      $upsert->bindValue(param: ':window_started_at', value: $windowStartedAtStored);
      $upsert->bindValue(param: ':blocked_until', value: $blockedUntilStored, type: $blockedUntilStored === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
      $upsert->bindValue(param: ':last_attempt_at', value: $nowStored);
      $upsert->bindValue(param: ':updated_at', value: $nowStored);
      $upsert->execute();

      return $blockedUntilStored === null ? 0 : $blockSeconds;
    }
    catch (PDOException) {
      return 0;
    }
  }

  function clearDatabaseRateLimit(PDO $db, string $actionKey, string $identityHash): void {
    try {
      $stmt = $db->prepare(query: 'DELETE FROM app_rate_limits WHERE limiter_key = :limiter_key LIMIT 1');
      $stmt->bindValue(param: ':limiter_key', value: getRateLimitRecordKey(actionKey: $actionKey, identityHash: $identityHash));
      $stmt->execute();
    }
    catch (PDOException) {}
  }

  function databaseColumnExists(PDO $db, string $table, string $column): bool {
    static $cache = [];

    if (!isValidSqlIdentifier(identifier: $table) || !isValidSqlIdentifier(identifier: $column)) {
      return false;
    }

    $cacheKey = $table . '.' . $column;
    if (array_key_exists(key: $cacheKey, array: $cache)) {
      return $cache[$cacheKey];
    }

    try {
      $stmt = $db->prepare(query: 'SHOW COLUMNS FROM `' . $table . '` LIKE :column');
      $stmt->bindValue(param: ':column', value: $column);
      $stmt->execute();
      $cache[$cacheKey] = $stmt->fetch(mode: PDO::FETCH_ASSOC) !== false;
      return $cache[$cacheKey];
    }
    catch (PDOException) {
      $cache[$cacheKey] = false;
      return false;
    }
  }

  function getUserTimestampRateLimitStatus(PDO $db, string $role, string $userCode, string $column, int $cooldownSeconds): array {
    $roleMap = getRoleDatabaseMap(role: $role);

    if ($roleMap === null || !isValidSqlIdentifier(identifier: $column) || !databaseColumnExists(db: $db, table: $roleMap['timestamps_table'], column: $column)) {
      return ['limited' => false, 'retry_after' => 0];
    }

    try {
      $stmt = $db->prepare(
        query: 'SELECT `' . $column . '` AS rate_limit_timestamp
         FROM `' . $roleMap['timestamps_table'] . '`
         WHERE `' . $roleMap['usercode_column'] . '` = :usercode
         LIMIT 1'
      );
      $stmt->bindValue(param: ':usercode', value: $userCode);
      $stmt->execute();
      $timestamp = $stmt->fetchColumn();
      $parsed = is_string(value: $timestamp) ? parseStoredTimestamp(inputTimestamp: $timestamp) : null;

      if ($parsed === null) {
        return ['limited' => false, 'retry_after' => 0];
      }

      $retryAfter = ($parsed->getTimestamp() + $cooldownSeconds) - time();
      return [
        'limited' => $retryAfter > 0,
        'retry_after' => max(0, $retryAfter),
      ];
    }
    catch (PDOException) {
      return ['limited' => false, 'retry_after' => 0];
    }
  }

  function touchUserRateLimitTimestamp(PDO $db, string $role, string $userCode, string $column): bool {
    $roleMap = getRoleDatabaseMap(role: $role);

    if ($roleMap === null || !isValidSqlIdentifier(identifier: $column) || !databaseColumnExists(db: $db, table: $roleMap['timestamps_table'], column: $column)) {
      return true;
    }

    try {
      $stmt = $db->prepare(
        query: 'UPDATE `' . $roleMap['timestamps_table'] . '`
         SET `' . $column . '` = :timestamp
         WHERE `' . $roleMap['usercode_column'] . '` = :usercode
         LIMIT 1'
      );
      $stmt->bindValue(param: ':timestamp', value: getCurrentTimestamp());
      $stmt->bindValue(param: ':usercode', value: $userCode);
      return $stmt->execute();
    }
    catch (PDOException) {
      return false;
    }
  }

  function setToast(string $message, string $type = 'info', int $duration = 7000): void {
    $_SESSION['toasts'][] = [
        'message'  => $message,
        'type'     => $type,
        'duration' => $duration,
    ];
  }

  function isRetryableSmtpFailure($mail): bool {
    $error = $mail->ErrorInfo ?? '';

    if ($error === '') {
      return false;
    }

    if (preg_match(pattern: '/\b([45]\d{2})\b/', subject: $error, matches: $matches)) {
      $code = (int) $matches[1];

      if ($code >= 400 && $code < 500) {
        return true;
      }

      return false;
    }

    $retryablePatterns = [
      'Connection timed out',
      'Connection refused',
      'Connection reset',
      'Could not connect to SMTP host',
      'SMTP connect() failed',
      'Temporary failure in name resolution',
      'TLS handshake failed',
      'timeout',
      'try again later',
      'server busy',
      'resources temporarily unavailable',
    ];

    foreach ($retryablePatterns as $pattern) {
      if (stripos(haystack: $error, needle: $pattern) !== false) {
        return true;
      }
    }

    $nonRetryablePatterns = [
      'authentication failed',
      'invalid login',
      'username and password not accepted',
      'relay access denied',
      'sender address rejected',
      'recipient address rejected',
      'mailbox unavailable',
      'syntax error',
    ];

    foreach ($nonRetryablePatterns as $pattern) {
      if (stripos(haystack: $error, needle: $pattern) !== false) {
        return false;
      }
    }

    return false;
  }

  function decodeOutput(mixed $value): string {
    return htmlspecialchars_decode(string: (string) ($value ?? ''), flags: ENT_QUOTES);
  }

  function escapeOutput(mixed $value): string {
    return htmlspecialchars(string: decodeOutput(value: $value), flags: ENT_QUOTES, encoding: 'UTF-8');
  }
