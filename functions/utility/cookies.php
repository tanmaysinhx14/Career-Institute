<?php
  function getCookieOptions(int $expires): array {
    $isSecure = (
      (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
      ||
      (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
    );

    return [
      'expires' => $expires,
      'path' => '/',
      'secure' => $isSecure,
      'httponly' => true,
      'samesite' => 'Lax',
    ];
  }

  function createCookie(string $cookieName, string $cookieValue, int $cookieExpiryInDays): void {
    $expireTime = time() + ($cookieExpiryInDays * 24 * 60 * 60);

    setcookie($cookieName, $cookieValue, getCookieOptions(expires: $expireTime));
  }

  function destroyCookie(string $cookieName) : void {
    setcookie($cookieName, '', getCookieOptions(expires: time() - 3600));
  }