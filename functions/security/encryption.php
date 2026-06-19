<?php
  function base64UrlEncode(string $data): string {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
  }

  function base64UrlDecode(string $data): string|false {
    $normalizedData = strtr($data, '-_', '+/');
    $padding = strlen($normalizedData) % 4;

    if ($padding !== 0) {
      $normalizedData .= str_repeat('=', 4 - $padding);
    }

    return base64_decode($normalizedData, true);
  }

  function normalizeSecretKey(string $secretKey): string {
    $secretKey = trim($secretKey);

    if ($secretKey !== '' && ctype_xdigit($secretKey) && strlen($secretKey) === 64) {
      $binaryKey = hex2bin($secretKey);
      if ($binaryKey !== false) {
        return $binaryKey;
      }
    }

    if (strlen($secretKey) === 32) {
      return $secretKey;
    }

    return hash('sha256', $secretKey, true);
  }

  function encryptData(string $data, string $secretKey): string|false {
    $normalizedKey = normalizeSecretKey((string) $secretKey);
    $iv = random_bytes(16);

    $cipherText = openssl_encrypt(
      (string) $data,
      'AES-256-CBC',
      $normalizedKey,
      OPENSSL_RAW_DATA,
      $iv
    );

    if ($cipherText === false) {
      return false;
    }

    // Prefixing an HMAC keeps new tokens authenticated while decryptData()
    // still accepts legacy payloads that stored only IV + ciphertext.
    $mac = hash_hmac('sha256', $iv . $cipherText, $normalizedKey, true);

    return base64UrlEncode($iv . $mac . $cipherText);
  }

  function decryptData(string $encryptedData, string $secretKey): string|false {
    $normalizedKey = normalizeSecretKey((string) $secretKey);
    $decodedData = base64UrlDecode((string) $encryptedData);

    if ($decodedData === false || strlen($decodedData) < 17) {
      return false;
    }

    if (strlen($decodedData) >= 49) {
      $iv = substr($decodedData, 0, 16);
      $mac = substr($decodedData, 16, 32);
      $cipherText = substr($decodedData, 48);
      $expectedMac = hash_hmac('sha256', $iv . $cipherText, $normalizedKey, true);

      if (hash_equals($expectedMac, $mac)) {
        return openssl_decrypt($cipherText, 'AES-256-CBC', $normalizedKey, OPENSSL_RAW_DATA, $iv);
      }
    }

    // Legacy payload support: IV + ciphertext without MAC.
    $iv = substr($decodedData, 0, 16);
    $cipherText = substr($decodedData, 16);

    return openssl_decrypt($cipherText, 'AES-256-CBC', $normalizedKey, OPENSSL_RAW_DATA, $iv);
  }

  function encryptTokenPayload(array $payload, string $secretKey): string|false {
    $jsonPayload = json_encode($payload, JSON_UNESCAPED_SLASHES);

    if (!is_string($jsonPayload)) {
      return false;
    }

    return encryptData($jsonPayload, $secretKey);
  }

  function decryptTokenPayload(string $encryptedData, string $secretKey): ?array {
    $decryptedPayload = decryptData($encryptedData, $secretKey);

    if (!is_string($decryptedPayload) || $decryptedPayload === '') {
      return null;
    }

    $decodedPayload = json_decode($decryptedPayload, true);

    return is_array($decodedPayload) ? $decodedPayload : null;
  }
?>
