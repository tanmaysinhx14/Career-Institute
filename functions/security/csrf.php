 <?php
  function generateCsrfToken(): ?string {
    if (empty($_SESSION['csrf_token'])) {
      try {
        $_SESSION['csrf_token'] = bin2hex(string: random_bytes(length: 32));
      }
      catch(Exception) {
        return '';
      }
    }
    return $_SESSION['csrf_token'];
  }

  function validateCsrfToken(string $token): ?bool {
    return isset($_SESSION['csrf_token']) && hash_equals(known_string: $_SESSION['csrf_token'], user_string: $token);
  }

  function unsetCsrfToken(): void {
    unset($_SESSION['csrf_token']);
  }