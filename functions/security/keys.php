<?php
  const INSECURE_DEFAULT_APP_SECRET_HEX = '916dc48491a9cd78bced685954a896a6f912ef92808067e99bd505e11e1a8985';

  function resolveSecretKey(string $envKey): string {
    $value = $_ENV[$envKey] ?? getenv(name: $envKey);
    $value = is_string(value: $value) ? trim(string: $value) : '';

    if ($value === '' || hash_equals(known_string: INSECURE_DEFAULT_APP_SECRET_HEX, user_string: $value)) {
      throw new RuntimeException(message: "Missing secure application secret: $envKey");
    }

    if (strlen(string: $value) >= 32) {
      return $value;
    }

    throw new RuntimeException(message: "Application secret $envKey must be at least 32 characters, or a 64-character hex key.");
  }

  $rememberMeEncryptionKey = resolveSecretKey(envKey: 'REMEMBER_ME_ENCRYPTION_KEY');

  $GLOBALS['rememberMeEncryptionKey'] = $rememberMeEncryptionKey;
