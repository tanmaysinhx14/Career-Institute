<?php

  /**
   * @return bool
   */
  function isHttpsRequest(): bool {
    return ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') || (($_SERVER['REQUEST_SCHEME'] ?? '') === 'https'));
  }

  /**
   * @return void
   */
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

  /**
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
   * @param PDO $db
   * @param string $usercode
   * @return int|null
   */
  function incrementStudentMalpracticeCounter(PDO $db, string $usercode): ?int {
    $maxRetriesForUpdatingMalpracticeCounter = 3;
    for ($currentAttemptForUpdatingMalpracticeCounter = 0;
      $currentAttemptForUpdatingMalpracticeCounter < $maxRetriesForUpdatingMalpracticeCounter;
      $currentAttemptForUpdatingMalpracticeCounter++) {
      try {
        $incrementMalpracticeCounter = $db->prepare(
          query: 'UPDATE student_configurations
                  SET student_malpractice_counter = LAST_INSERT_ID(student_malpractice_counter + 1)
                  WHERE student_usercode = :usercode'
        );
        $incrementMalpracticeCounter->bindValue(param: ':usercode', value: $usercode);
        $incrementMalpracticeCounter->execute();

        return (int) $db->lastInsertId();
      }
      catch (PDOException $ex) {
        if(!isRetryablePdoException(ex: $ex) || ($currentAttemptForUpdatingMalpracticeCounter === $maxRetriesForUpdatingMalpracticeCounter - 1)) {
          return null;
        }

        sleep(seconds: 2 ** $currentAttemptForUpdatingMalpracticeCounter);
      }
    }
    return null;
  }