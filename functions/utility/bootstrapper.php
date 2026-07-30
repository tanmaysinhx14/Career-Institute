<?php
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
   */
  function issueSecurityHeaders(): void {
    if (headers_sent()) {
      return;
    }

    if (!defined(constant_name: 'CSP_NONCE')) {
      try {
        define(constant_name: 'CSP_NONCE', value: base64_encode(string: random_bytes(length: 16)));
      }
      catch (Exception) {}
    }

    $cspPolicy = sprintf(
      "default-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'; " .
      "object-src 'none'; script-src 'self' 'nonce-%s'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; " .
      "img-src 'self' data:; font-src 'self' https://fonts.gstatic.com; connect-src 'self';",
      CSP_NONCE
    );

    header(header: 'X-Content-Type-Options: nosniff');
    header(header: 'Referrer-Policy: strict-origin-when-cross-origin');
    header(header: 'X-Frame-Options: DENY');
    header(header: 'Content-Security-Policy: ' . $cspPolicy);
    header(header: 'Permissions-Policy: geolocation=(), microphone=(), camera=()');

    if (isHttpsRequest()) {
      header(header: 'Strict-Transport-Security: max-age=31536000; includeSubDomains; preload');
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
