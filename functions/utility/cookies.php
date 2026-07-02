<?php
  /**
   * @param string $cookieName
   * @param string $cookieValue
   * @param int $cookieExpiryInDays
   * @return void
   */
  function createCookie(string $cookieName, string $cookieValue, int $cookieExpiryInDays): void {
  $expireTime = time() + ($cookieExpiryInDays * 24 * 60 * 60);

  setcookie($cookieName, $cookieValue, getCookieOptions(expires: $expireTime));
}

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

  /**
   * @param string $cookieValue
   * @param string $secretKey
   * @return array|null
   */
  function parseRememberMeCookieValue(string $cookieValue, string $secretKey): ?array {
    $payload = decryptTokenPayload(encryptedData: $cookieValue, secretKey: $secretKey);

    if (is_array(value: $payload)) {
      $usercode = $payload['usercode'] ?? null;
      $sessionID = $payload['session_id'] ?? null;
      $expiresAt = isset($payload['exp']) ? (int) $payload['exp'] : 0;

      if (
        ($payload['purpose'] ?? null) === 'remember_me'
        && is_string(value: $usercode) && $usercode !== ''
        && is_string(value: $sessionID) && $sessionID !== ''
        && $expiresAt > time()
      ) {
        return [
          'usercode' => $usercode,
          'session_id' => $sessionID,
          'expires_at' => $expiresAt,
          'legacy' => false,
        ];
      }

      return null;
    }

    $legacyPayload = decryptData(encryptedData: $cookieValue, secretKey: $secretKey);

    if (is_string(value: $legacyPayload) && str_contains(haystack: $legacyPayload, needle: '_')) {
      [$usercode, $sessionID] = explode(separator: '_', string: $legacyPayload, limit: 2);

      if ($usercode !== '' && $sessionID !== '') {
        return [
          'usercode' => $usercode,
          'session_id' => $sessionID,
          'expires_at' => 0,
          'legacy' => true,
        ];
      }
    }

    return null;
  }

  /**
   * Check whether a remember-me cookie is present.
   *
   * @return bool
   */
  function checkRememberMeCookiePresence(): bool {
    return !empty($_COOKIE['rememberMe']);
  }

  /**
   * @param string $cookieName
   * @return void
   */
  function destroyCookie(string $cookieName) : void {
    setcookie($cookieName, '', getCookieOptions(expires: time() - 3600));
  }