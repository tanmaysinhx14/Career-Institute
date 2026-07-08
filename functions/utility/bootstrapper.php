<?php

  use Random\RandomException;

  /**
   * Determine whether the current request uses HTTPS.
   *
   * @return bool
   */
  function isHttpsRequest(): bool {
    return ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') || (($_SERVER['REQUEST_SCHEME'] ?? '') === 'https'));
  }

  /**
   * Send baseline security headers for the current request.
   *
   * @return void
   * @throws RandomException
   */
  function issueSecurityHeaders(): void {
    if (headers_sent()) {
      return;
    }

    if (!defined(constant_name: 'CSP_NONCE')) {
      define(constant_name: 'CSP_NONCE', value: base64_encode(string: random_bytes(length: 16)));
    }

    $cspPolicy = sprintf(format:"base-uri 'self'; form-action 'self'; frame-ancestors 'none'; object-src 'none'; script-src 'self' 'nonce-%s';", values: CSP_NONCE);

    header(header: 'X-Content-Type-Options: nosniff');
    header(header: 'Referrer-Policy: strict-origin-when-cross-origin');
    header(header: 'X-Frame-Options: DENY');
    header(header: 'Content-Security-Policy: ' . $cspPolicy);
    header(header: 'Permissions-Policy: geolocation=(), microphone=(), camera=()');

    if (isHttpsRequest()) {
      header(header: 'Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
  }

  /**
   * Configure secure PHP session settings.
   *
   * @return void
   */
  function initializeSecureSession(): void {
    if (session_status() !== PHP_SESSION_NONE) {
      return;
    }

    $cookieParams = session_get_cookie_params();

    session_name(name: 'CI_ACCOUNTS_SID');
    session_set_cookie_params(lifetime_or_options: [
      'lifetime' => 0,
      'path' => $cookieParams['path'] ?? '/',
      'domain' => $cookieParams['domain'] ?? '',
      'secure' => isHttpsRequest(),
      'httponly' => true,
      'samesite' => 'Lax',
    ]);

    ini_set(option: 'session.use_strict_mode', value: '1');
    ini_set(option: 'session.use_only_cookies', value: '1');
    ini_set(option: 'session.cookie_httponly', value: '1');
    ini_set(option: 'session.cookie_secure', value: isHttpsRequest() ? '1' : '0');
    ini_set(option: 'session.cookie_samesite', value: 'Lax');
  }

  /**
   * Increment a student's malpractice counter.
   *
   * @param PDO $db1
   * @param string|null $usercode
   * @return int|null
   */
  function incrementStudentMalpracticeCounter(PDO $db1, ?string $usercode): ?int {
    if (is_null(value: $usercode)) {
      return null;
    }

    $maxRetriesForUpdatingMalpracticeCounter = 3;
    for ($currentAttemptForUpdatingMalpracticeCounter = 1;
      $currentAttemptForUpdatingMalpracticeCounter <= $maxRetriesForUpdatingMalpracticeCounter;
      $currentAttemptForUpdatingMalpracticeCounter++) {
      try {
        $incrementMalpracticeCounter = $db1->prepare(
          query: 'UPDATE student_configurations
                SET student_malpractice_counter = LAST_INSERT_ID(student_malpractice_counter + 1)
                WHERE student_usercode = :usercode'
        );
        $incrementMalpracticeCounter->bindValue(param: ':usercode', value: $usercode);
        $incrementMalpracticeCounter->execute();

        return (int) $db1->lastInsertId();
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          return null;
        }
      }
      if ($currentAttemptForUpdatingMalpracticeCounter === $maxRetriesForUpdatingMalpracticeCounter) {
        return null;
      }
      sleep(seconds: 2 ** $currentAttemptForUpdatingMalpracticeCounter);
    }
    return null;
  }
