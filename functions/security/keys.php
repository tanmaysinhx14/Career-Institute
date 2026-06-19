<?php
  const INSECURE_DEFAULT_APP_SECRET_HEX = '916dc48491a9cd78bced685954a896a6f912ef92808067e99bd505e11e1a8985';

  function resolveSecretKey(string $envKey): string {
    $value = $_ENV[$envKey] ?? getenv($envKey);
    $value = is_string($value) ? trim($value) : '';

    if ($value === '' || hash_equals(INSECURE_DEFAULT_APP_SECRET_HEX, $value)) {
      throw new RuntimeException("Missing secure application secret: {$envKey}");
    }

    if ((ctype_xdigit($value) && strlen($value) === 64) || strlen($value) >= 32) {
      return $value;
    }

    throw new RuntimeException("Application secret {$envKey} must be at least 32 characters, or a 64-character hex key.");
  }

  // These stay as variables for backwards compatibility with the existing pages.
  $activationEmailEncryptionKey = resolveSecretKey('ACTIVATION_EMAIL_ENCRYPTION_KEY');
  $qrGenerationEncryptionKey = resolveSecretKey('QR_ENCRYPTION_KEY');
  $attendanceEncryptionKey = resolveSecretKey('ATTENDANCE_ENCRYPTION_KEY');
  $rememberMeEncryptionKey = resolveSecretKey('REMEMBER_ME_ENCRYPTION_KEY');

  /*
    keys.php may be required from inside bootstrapAccounts(), which means these
    variables are created in function scope. Mirror them into $GLOBALS so page
    templates and helpers can read the same names without extra plumbing.
  */
  $GLOBALS['activationEmailEncryptionKey'] = $activationEmailEncryptionKey;
  $GLOBALS['qrGenerationEncryptionKey'] = $qrGenerationEncryptionKey;
  $GLOBALS['attendanceEncryptionKey'] = $attendanceEncryptionKey;
  $GLOBALS['rememberMeEncryptionKey'] = $rememberMeEncryptionKey;
?>
