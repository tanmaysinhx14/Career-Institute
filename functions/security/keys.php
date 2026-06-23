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

  // These stay as variables for backwards compatibility with the existing pages.
  $activationEmailEncryptionKey = resolveSecretKey(envKey: 'ACTIVATION_EMAIL_ENCRYPTION_KEY');
  $qrGenerationEncryptionKey = resolveSecretKey(envKey: 'QR_ENCRYPTION_KEY');
  $attendanceEncryptionKey = resolveSecretKey(envKey: 'ATTENDANCE_ENCRYPTION_KEY');
  $rememberMeEncryptionKey = resolveSecretKey(envKey: 'REMEMBER_ME_ENCRYPTION_KEY');

  /*
    keys.php may be required from inside bootstrapAccounts(), which means these
    variables are created in function scope. Mirror them into $GLOBALS so page
    templates and helpers can read the same names without extra plumbing.
  */
  $GLOBALS['activationEmailEncryptionKey'] = $activationEmailEncryptionKey;
  $GLOBALS['qrGenerationEncryptionKey'] = $qrGenerationEncryptionKey;
  $GLOBALS['attendanceEncryptionKey'] = $attendanceEncryptionKey;
  $GLOBALS['rememberMeEncryptionKey'] = $rememberMeEncryptionKey;
