<?php
  function base64UrlEncode(string $data): string {
    return rtrim(string: strtr(base64_encode(string: $data), '+/', '-_'), characters: '=');
  }

  function base64UrlDecode(string $data): string|false {
    $normalizedData = strtr($data, '-_', '+/');
    $padding = strlen(string: $normalizedData) % 4;

    if ($padding !== 0) {
      $normalizedData .= str_repeat(string: '=', times: 4 - $padding);
    }

    return base64_decode(string: $normalizedData, strict: true);
  }

  function normalizeSecretKey(string $secretKey): string {
    $secretKey = trim(string: $secretKey);

    if ($secretKey !== '' && ctype_xdigit(text: $secretKey) && strlen(string: $secretKey) === 64) {
      $binaryKey = hex2bin(string: $secretKey);
      if ($binaryKey !== false) {
        return $binaryKey;
      }
    }

    if (strlen(string: $secretKey) === 32) {
      return $secretKey;
    }

    return hash(algo: 'sha256', data: $secretKey, binary: true);
  }

  function encryptData(string $data, string $secretKey): string|false {
    $normalizedKey = normalizeSecretKey(secretKey: $secretKey);
    try {
      $iv = random_bytes(length: 16);
    }
    catch(Exception) {
      return false;
    }

    $cipherText = openssl_encrypt(
      data: $data, cipher_algo: 'AES-256-CBC', passphrase: $normalizedKey, options: OPENSSL_RAW_DATA, iv: $iv
    );

    if ($cipherText === false) {
      return false;
    }

    // Prefixing an HMAC keeps new tokens authenticated while decryptData()
    // still accepts legacy payloads that stored only IV + ciphertext.
    $mac = hash_hmac(algo: 'sha256', data: $iv . $cipherText, key: $normalizedKey, binary: true);

    return base64UrlEncode(data: $iv . $mac . $cipherText);
  }

  function decryptData(string $encryptedData, string $secretKey): string|false {
    $normalizedKey = normalizeSecretKey(secretKey: $secretKey);
    $decodedData = base64UrlDecode(data: $encryptedData);

    if ($decodedData === false || strlen(string: $decodedData) < 17) {
      return false;
    }

    if (strlen(string: $decodedData) >= 49) {
      $iv = substr(string: $decodedData, offset: 0, length: 16);
      $mac = substr(string: $decodedData, offset: 16, length: 32);
      $cipherText = substr(string: $decodedData, offset: 48);
      $expectedMac = hash_hmac(algo: 'sha256', data: $iv . $cipherText, key: $normalizedKey, binary: true);

      if (hash_equals(known_string: $expectedMac, user_string: $mac)) {
        return openssl_decrypt(data: $cipherText, cipher_algo: 'AES-256-CBC', passphrase: $normalizedKey, options: OPENSSL_RAW_DATA, iv: $iv);
      }
    }

    // Legacy payload support: IV + ciphertext without MAC.
    $iv = substr(string: $decodedData, offset: 0, length: 16);
    $cipherText = substr(string: $decodedData, offset: 16);

    return openssl_decrypt(data: $cipherText, cipher_algo: 'AES-256-CBC', passphrase: $normalizedKey, options: OPENSSL_RAW_DATA, iv: $iv);
  }

  function encryptTokenPayload(array $payload, string $secretKey): string|false {
    $jsonPayload = json_encode(value: $payload, flags: JSON_UNESCAPED_SLASHES);

    if (!is_string(value: $jsonPayload)) {
      return false;
    }

    return encryptData(data: $jsonPayload, secretKey: $secretKey);
  }

  function decryptTokenPayload(string $encryptedData, string $secretKey): ?array {
    $decryptedPayload = decryptData(encryptedData: $encryptedData, secretKey: $secretKey);

    if (!is_string(value: $decryptedPayload) || $decryptedPayload === '') {
      return null;
    }

    $decodedPayload = json_decode(json: $decryptedPayload, associative: true);

    return is_array(value: $decodedPayload) ? $decodedPayload : null;
  }
