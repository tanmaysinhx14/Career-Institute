<?php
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

    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('X-Frame-Options: DENY');
    header("Content-Security-Policy: base-uri 'self'; form-action 'self'; frame-ancestors 'none'; object-src 'none'");
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');

    if (isHttpsRequest()) {
      header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
  }

  function getCurrentURL(): string {
    $scheme = isHttpsRequest() ? 'https' : 'http';
    $host = preg_replace('/[^A-Za-z0-9.\-:]/', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
    $requestUri = preg_replace('/[\r\n]+/', '', (string) ($_SERVER['REQUEST_URI'] ?? '/'));

    return $scheme . '://' . $host . $requestUri;
  }

  function checkForEquality(mixed $value1, mixed $value2, string $equalityType): bool {
    switch ($equalityType) {
      case 'normal': 
        return $value1 == $value2;

      case 'strict':
        return $value1 === $value2;

      default: 
        return false;
    }
  }

  function formatTimestampForStorage(int $timestamp): string {
    return (new DateTimeImmutable('@' . $timestamp))
      ->setTimezone(new DateTimeZone('Asia/Kolkata'))
      ->format('Y-m-d H:i:s');
  }

  function parseStoredTimestamp(?string $inputTimestamp): ?DateTimeImmutable {
    if (!is_string($inputTimestamp) || trim($inputTimestamp) === '') {
      return null;
    }

    $parsed = DateTimeImmutable::createFromFormat(
      'Y-m-d H:i:s',
      trim($inputTimestamp),
      new DateTimeZone('Asia/Kolkata')
    );

    return $parsed ?: null;
  }

  function formatTimestampForDisplay(?string $storedTimestamp): ?string {
    $dt = parseStoredTimestamp($storedTimestamp);
    if (!$dt) return null;

    return $dt->format('d/m/Y H:i:s');
  }

  function getCurrentTimestamp() {
    return formatTimestampForStorage(time());
  }

  function getTimestampAfterSeconds(int $seconds): string {
    return formatTimestampForStorage(time() + max(0, $seconds));
  }

  function getTimestampAfterDays(int $days = 7): string {
    return getTimestampAfterSeconds($days * 86400);
  }

  function isStoredTimestampExpired(?string $inputTimestamp): bool {
    $parsed = parseStoredTimestamp($inputTimestamp);

    if ($parsed === null) {
      return true;
    }

    return $parsed->getTimestamp() <= time();
  }

  function getSecondsUntilStoredTimestamp(?string $inputTimestamp): int {
    $parsed = parseStoredTimestamp($inputTimestamp);

    if ($parsed === null) {
      return 0;
    }

    return max(0, $parsed->getTimestamp() - time());
  }

  function parseDeactivationTimestamp(?string $timestamp): ?string {
    if (!$timestamp) return null;

    $dt = new DateTime($timestamp);
    $dt->modify('+30 days');
    $dt->modify('+1 day');
    $dt->setTime(0, 10, 0);
    $deletionDate = $dt->format('Y-m-d H:i:s');

    return $deletionDate;
  }

  function generateUserCode(string $userType, int $lastEnteredID): ?string {
    $currentYear = date("Y");
    $paddedID = str_pad((string) $lastEnteredID, 4, '0', STR_PAD_LEFT);

    switch ($userType) {
      case 'student':
        return 'CI-ST' . $currentYear . $paddedID;
      case 'faculty':
        return 'CI-FC' . $currentYear . $paddedID;
      case 'admin':
        return 'CI-AD' . $currentYear . $paddedID;
      default:
        return null;
    }
  }

  function generateReferenceCode(int $length = 8): string {
    $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $token = '';
    $maxIndex = strlen($characters) - 1;

    for ($i = 0; $i < $length; $i++) {
      $token .= $characters[random_int(0, $maxIndex)];
    }

    return $token;
  }

  function redirectTo(string $url, int $timeout = 0) {
    $safeUrl = preg_replace('/[\r\n]+/', '', (string) $url);

    if ($timeout <= 0 && !headers_sent()) {
      header('Location: ' . $safeUrl, true, 303);
      exit;
    }

    echo '<script>
      setTimeout(function () {
        window.location.href = ' . json_encode($safeUrl) . ';
      }, ' . ((int) $timeout * 1000) . ');
    </script>';
    exit;
  }

  function prettyPrintClassCode(string $code): string {
    $parts = explode('-', trim((string) $code));

    if (count($parts) < 2) {
      return (string) $code;
    }

    $class = $parts[0];
    $board = $parts[1];
    $stream = $parts[2] ?? null;

    if ($stream === null || strtoupper($stream) === 'NULL' || $stream === '') {
      return "$class $board";
    }

    return "$class $board ($stream)";
  }

  function updateOTPRequestTimestamp(PDO $db, string $usertype, string $usercode, string $timestamp): bool {
    if (!isValidSqlIdentifier((string) $usertype)) {
      return false;
    }

    $STMT_updateOTPRequestTimestamp = "UPDATE {$usertype}_timestamps
                                        SET {$usertype}_last_OTP_request_timestamp = :last_OTP_request_timestamp
                                        WHERE {$usertype}_usercode = :usercode";

    $updateOTPRequestTimestamp = $db->prepare($STMT_updateOTPRequestTimestamp);

    $updateOTPRequestTimestamp->bindValue(':last_OTP_request_timestamp', $timestamp, PDO::PARAM_STR);
    $updateOTPRequestTimestamp->bindValue(':usercode', $usercode, PDO::PARAM_STR);
    
    $currentAttemptForUpdatingOTPRequestTimestamp = 0;
    $maxRetriesForUpdatingOTPRequestTimestamp = 3;
    while ($currentAttemptForUpdatingOTPRequestTimestamp < $maxRetriesForUpdatingOTPRequestTimestamp) {
      try {
        if ($updateOTPRequestTimestamp->execute()) {
          return true;
        }
      }
      catch (PDOException $exception) {
        if (!isRetryablePdoException($exception)) {
          return false;
        }
      }

      $currentAttemptForUpdatingOTPRequestTimestamp++;
      sleep(5);
    }

    return false;
  }

  function getSecondsPassed(string $inputTimestamp) {
    $parsed = parseStoredTimestamp(is_string($inputTimestamp) ? $inputTimestamp : null);

    if ($parsed === null) {
      return PHP_INT_MAX;
    }

    return time() - $parsed->getTimestamp();
  }

  function isEligibleForBatchChange(string $lastUpdatedAt): bool {
    $lastUpdate = parseStoredTimestamp($lastUpdatedAt);

    if ($lastUpdate === null) {
      return false;
    }

    $year  = (int) $lastUpdate->format('Y');
    $month = (int) $lastUpdate->format('m');

    $unlockYear = ($month >= 4) ? ($year + 1) : $year;
    $unlockDate = new DateTimeImmutable($unlockYear . '-04-01 00:00:00', new DateTimeZone('Asia/Kolkata'));

    return (new DateTimeImmutable('now', new DateTimeZone('Asia/Kolkata'))) >= $unlockDate;
  }

  function ensureRateLimitStore(): void {
    if (!isset($_SESSION['rate_limits']) || !is_array($_SESSION['rate_limits'])) {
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
    if (is_array($value)) {
      return '';
    }

    $input = htmlspecialchars_decode((string) ($value ?? ''), ENT_QUOTES);
    $input = trim($input);
    $input = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $input) ?? $input;

    if ($maxLength > 0 && strlen($input) > $maxLength) {
      $input = function_exists('mb_substr')
        ? mb_substr($input, 0, $maxLength, 'UTF-8')
        : substr($input, 0, $maxLength);
    }

    return $input;
  }

  function normalizeNullableInput(mixed $value, int $maxLength = 255): ?string {
    $input = normalizeInput($value, $maxLength);
    return $input === '' ? null : $input;
  }

  function readPasswordInput(mixed $value, int $maxLength = 1024): string {
    if (is_array($value)) {
      return '';
    }

    $input = (string) ($value ?? '');
    $input = str_replace("\0", '', $input);

    if ($maxLength > 0 && strlen($input) > $maxLength) {
      $input = substr($input, 0, $maxLength);
    }

    return $input;
  }

  function buildRequestRateLimitIdentity(string $extra = ''): string {
    $environment = getUserLoginEnvironment();
    $ipAddress = (string) ($environment['ip_address'] ?? 'Unknown');
    $userAgent = (string) ($environment['user_agent'] ?? 'Unknown');
    $acceptLanguage = (string) ($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '');

    return hash('sha256', strtolower($ipAddress) . '|' . $userAgent . '|' . $acceptLanguage . '|' . $extra);
  }

  function buildUserRateLimitIdentity(string $role, string $userCode): string {
    return hash('sha256', 'user|' . strtolower($role) . '|' . $userCode);
  }

  function getRateLimitRecordKey(string $actionKey, string $identityHash): string {
    return hash('sha256', $actionKey . '|' . $identityHash);
  }

  function getDatabaseRateLimitStatus(PDO $db, string $actionKey, string $identityHash, int $maxAttempts = 5, int $windowSeconds = 900, int $blockSeconds = 300): array {
    try {
      $limiterKey = getRateLimitRecordKey($actionKey, $identityHash);
      $stmt = $db->prepare('SELECT attempts, window_started_at, blocked_until FROM app_rate_limits WHERE limiter_key = :limiter_key LIMIT 1');
      $stmt->bindValue(':limiter_key', $limiterKey, PDO::PARAM_STR);
      $stmt->execute();
      $record = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

      if ($record === null) {
        return ['limited' => false, 'retry_after' => 0, 'attempts' => 0, 'max_attempts' => $maxAttempts];
      }

      $blockedUntil = parseStoredTimestamp($record['blocked_until'] ?? null);
      if ($blockedUntil !== null && $blockedUntil->getTimestamp() > time()) {
        return [
          'limited' => true,
          'retry_after' => max(1, $blockedUntil->getTimestamp() - time()),
          'attempts' => (int) ($record['attempts'] ?? 0),
          'max_attempts' => $maxAttempts,
        ];
      }

      $windowStartedAt = parseStoredTimestamp($record['window_started_at'] ?? null);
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
      $limiterKey = getRateLimitRecordKey($actionKey, $identityHash);
      $now = time();
      $nowStored = formatTimestampForStorage($now);
      $blockedUntilStored = null;
      $attempts = 1;
      $windowStartedAtStored = $nowStored;

      $stmt = $db->prepare('SELECT attempts, window_started_at, blocked_until FROM app_rate_limits WHERE limiter_key = :limiter_key LIMIT 1');
      $stmt->bindValue(':limiter_key', $limiterKey, PDO::PARAM_STR);
      $stmt->execute();
      $record = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

      if ($record !== null) {
        $blockedUntil = parseStoredTimestamp($record['blocked_until'] ?? null);
        if ($blockedUntil !== null && $blockedUntil->getTimestamp() > $now) {
          return max(1, $blockedUntil->getTimestamp() - $now);
        }

        $windowStartedAt = parseStoredTimestamp($record['window_started_at'] ?? null);
        if ($windowStartedAt !== null && ($windowStartedAt->getTimestamp() + $windowSeconds) > $now) {
          $windowStartedAtStored = $windowStartedAt->format('Y-m-d H:i:s');
          $attempts = (int) ($record['attempts'] ?? 0) + 1;
        }
      }

      if ($attempts >= $maxAttempts) {
        $blockedUntilStored = formatTimestampForStorage($now + $blockSeconds);
        $attempts = 0;
        $windowStartedAtStored = $nowStored;
      }

      $upsert = $db->prepare(
        'INSERT INTO app_rate_limits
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
      $upsert->bindValue(':limiter_key', $limiterKey, PDO::PARAM_STR);
      $upsert->bindValue(':action_key', $actionKey, PDO::PARAM_STR);
      $upsert->bindValue(':identity_hash', $identityHash, PDO::PARAM_STR);
      $upsert->bindValue(':attempts', $attempts, PDO::PARAM_INT);
      $upsert->bindValue(':window_started_at', $windowStartedAtStored, PDO::PARAM_STR);
      $upsert->bindValue(':blocked_until', $blockedUntilStored, $blockedUntilStored === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
      $upsert->bindValue(':last_attempt_at', $nowStored, PDO::PARAM_STR);
      $upsert->bindValue(':updated_at', $nowStored, PDO::PARAM_STR);
      $upsert->execute();

      return $blockedUntilStored === null ? 0 : $blockSeconds;
    }
    catch (PDOException) {
      return 0;
    }
  }

  function clearDatabaseRateLimit(PDO $db, string $actionKey, string $identityHash): void {
    try {
      $stmt = $db->prepare('DELETE FROM app_rate_limits WHERE limiter_key = :limiter_key LIMIT 1');
      $stmt->bindValue(':limiter_key', getRateLimitRecordKey($actionKey, $identityHash), PDO::PARAM_STR);
      $stmt->execute();
    }
    catch (PDOException) {}
  }

  function databaseColumnExists(PDO $db, string $table, string $column): bool {
    static $cache = [];

    if (!isValidSqlIdentifier($table) || !isValidSqlIdentifier($column)) {
      return false;
    }

    $cacheKey = $table . '.' . $column;
    if (array_key_exists($cacheKey, $cache)) {
      return $cache[$cacheKey];
    }

    try {
      $stmt = $db->prepare('SHOW COLUMNS FROM `' . $table . '` LIKE :column');
      $stmt->bindValue(':column', $column, PDO::PARAM_STR);
      $stmt->execute();
      $cache[$cacheKey] = $stmt->fetch(PDO::FETCH_ASSOC) !== false;
      return $cache[$cacheKey];
    }
    catch (PDOException) {
      $cache[$cacheKey] = false;
      return false;
    }
  }

  function getUserTimestampRateLimitStatus(PDO $db, string $role, string $userCode, string $column, int $cooldownSeconds): array {
    $roleMap = getRoleDatabaseMap($role);

    if ($roleMap === null || !isValidSqlIdentifier($column) || !databaseColumnExists($db, $roleMap['timestamps_table'], $column)) {
      return ['limited' => false, 'retry_after' => 0];
    }

    try {
      $stmt = $db->prepare(
        'SELECT `' . $column . '` AS rate_limit_timestamp
         FROM `' . $roleMap['timestamps_table'] . '`
         WHERE `' . $roleMap['usercode_column'] . '` = :usercode
         LIMIT 1'
      );
      $stmt->bindValue(':usercode', $userCode, PDO::PARAM_STR);
      $stmt->execute();
      $timestamp = $stmt->fetchColumn();
      $parsed = is_string($timestamp) ? parseStoredTimestamp($timestamp) : null;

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
    $roleMap = getRoleDatabaseMap($role);

    if ($roleMap === null || !isValidSqlIdentifier($column) || !databaseColumnExists($db, $roleMap['timestamps_table'], $column)) {
      return true;
    }

    try {
      $stmt = $db->prepare(
        'UPDATE `' . $roleMap['timestamps_table'] . '`
         SET `' . $column . '` = :timestamp
         WHERE `' . $roleMap['usercode_column'] . '` = :usercode
         LIMIT 1'
      );
      $stmt->bindValue(':timestamp', getCurrentTimestamp(), PDO::PARAM_STR);
      $stmt->bindValue(':usercode', $userCode, PDO::PARAM_STR);
      return $stmt->execute();
    }
    catch (PDOException) {
      return false;
    }
  }

  function buildAccountActivationToken(string $role, string $userCode, string $email, int $ttlSeconds = 86400): string|false {
    global $activationEmailEncryptionKey;

    $issuedAt = time();

    return encryptTokenPayload([
      'purpose' => 'account_activation',
      'role' => $role,
      'usercode' => $userCode,
      'email' => $email,
      'iat' => $issuedAt,
      'exp' => $issuedAt + max(300, $ttlSeconds),
    ], $activationEmailEncryptionKey);
  }

  function buildAccountActivationUrl(string $activationLink, string $role, string $userCode, string $email, int $ttlSeconds = 86400): ?string {
    $token = buildAccountActivationToken($role, $userCode, $email, $ttlSeconds);

    if (!is_string($token) || $token === '') {
      return null;
    }

    $separator = str_contains($activationLink, '?') ? '&' : '?';
    return $activationLink . $separator . http_build_query([
      'type' => 'emailActivation',
      'token' => $token,
    ]);
  }

  function parseAccountActivationToken(string $token): ?array {
    global $activationEmailEncryptionKey;

    $payload = decryptTokenPayload($token, $activationEmailEncryptionKey);

    if (is_array($payload)) {
      $role = $payload['role'] ?? null;
      $userCode = $payload['usercode'] ?? null;
      $email = $payload['email'] ?? null;
      $purpose = $payload['purpose'] ?? null;
      $expiresAt = isset($payload['exp']) ? (int) $payload['exp'] : 0;
      $issuedAt = isset($payload['iat']) ? (int) $payload['iat'] : 0;

      if (
        $purpose === 'account_activation'
        && in_array($role, ['student', 'faculty', 'admin'], true)
        && is_string($userCode) && $userCode !== ''
        && filter_var($email, FILTER_VALIDATE_EMAIL)
        && $expiresAt > time()
        && $issuedAt > 0
      ) {
        return [
          'role' => $role,
          'usercode' => $userCode,
          'email' => $email,
          'issued_at' => $issuedAt,
          'expires_at' => $expiresAt,
          'legacy' => false,
        ];
      }

      return null;
    }

    $legacyEmail = decryptData($token, $activationEmailEncryptionKey);

    if (is_string($legacyEmail) && filter_var($legacyEmail, FILTER_VALIDATE_EMAIL)) {
      return [
        'role' => 'student',
        'usercode' => null,
        'email' => $legacyEmail,
        'issued_at' => null,
        'expires_at' => null,
        'legacy' => true,
      ];
    }

    return null;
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

    if (preg_match('/\b([45]\d{2})\b/', $error, $matches)) {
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
      if (stripos($error, $pattern) !== false) {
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
      if (stripos($error, $pattern) !== false) {
        return false;
      }
    }

    return false;
  }

  function decodeOutput(mixed $value): string {
    return htmlspecialchars_decode((string) ($value ?? ''), ENT_QUOTES);
  }

  function escapeOutput(mixed $value): string {
    return htmlspecialchars(decodeOutput($value), ENT_QUOTES, 'UTF-8');
  }
?>
