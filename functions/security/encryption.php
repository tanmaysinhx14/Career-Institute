<?php
  /**
   * @param string $filePath
   * @return bool
   */
  function loadEnv(string $filePath): bool {
    if (!is_file(filename: $filePath)) {
      return false;
    }

    $lines = file(filename: $filePath, flags: FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
      return false;
    }

    foreach ($lines as $line) {
      $line = trim(string: $line);

      if ($line === '' || str_starts_with(haystack: $line, needle: '#')) {
        continue;
      }

      [$key, $value] = array_pad(array: explode(separator: '=', string: $line, limit: 2), length: 2, value: null);

      $key = trim(string: (string) $key);
      if ($key === '' || is_null(value: $value)) {
        continue;
      }

      $value = trim(string: $value);

      if (
        strlen(string: $value) >= 2 &&
        (
          ($value[0] === '"' && $value[strlen(string: $value) - 1] === '"') ||
          ($value[0] === "'" && $value[strlen(string: $value) - 1] === "'")
        )
      ) {
        $value = substr(string: $value, offset: 1, length: -1);
      }

      if (getenv(name: $key) === false) {
        putenv(assignment: $key . '=' . $value);
      } else {
        $value = (string) getenv(name: $key);
      }

      $_ENV[$key] = $value;
      $_SERVER[$key] = $value;
    }

    return true;
  }

  /**
   * @param string $secretKey
   * @return string
   */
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

  /**
   * @param string $data
   * @return string
   */
  function base64UrlEncode(string $data): string {
    return rtrim(string: strtr(base64_encode(string: $data), '+/', '-_'), characters: '=');
  }

  /**
   * @param string $data
   * @return string|false
   */
  function base64UrlDecode(string $data): string|false {
    $normalizedData = strtr($data, '-_', '+/');
    $padding = strlen(string: $normalizedData) % 4;

    if ($padding !== 0) {
      $normalizedData .= str_repeat(string: '=', times: 4 - $padding);
    }

    return base64_decode(string: $normalizedData, strict: true);
  }

  /**
   * @param string $data
   * @param string $secretKey
   * @return string|false
   */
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

  /**
   * @param string $encryptedData
   * @param string $secretKey
   * @return string|false
   */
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

  /**
   * @param array $payload
   * @param string $secretKey
   * @return string|false
   */
  function encryptTokenPayload(array $payload, string $secretKey): string|false {
    $jsonPayload = json_encode(value: $payload, flags: JSON_UNESCAPED_SLASHES);

    if (!is_string(value: $jsonPayload)) {
      return false;
    }

    return encryptData(data: $jsonPayload, secretKey: $secretKey);
  }

  /**
   * @param string $encryptedData
   * @param string $secretKey
   * @return array|null
   */
  function decryptTokenPayload(string $encryptedData, string $secretKey): ?array {
    $decryptedPayload = decryptData(encryptedData: $encryptedData, secretKey: $secretKey);

    if (!is_string(value: $decryptedPayload) || $decryptedPayload === '') {
      return null;
    }

    $decodedPayload = json_decode(json: $decryptedPayload, associative: true);

    return is_array(value: $decodedPayload) ? $decodedPayload : null;
  }
