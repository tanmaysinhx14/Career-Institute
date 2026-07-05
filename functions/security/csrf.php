 <?php
   function gcCsrfTokens(): void {
     if (empty($_SESSION['csrf_tokens']) || !is_array(value: $_SESSION['csrf_tokens'])) {
       $_SESSION['csrf_tokens'] = [];
       return;
     }

     $now = time();
     foreach ($_SESSION['csrf_tokens'] as $token => $expiresAt) {
       if ($expiresAt <= $now) {
         unset($_SESSION['csrf_tokens'][$token]);
       }
     }
   }

   function generateCsrfToken(): string {
     gcCsrfTokens();                         // drop expired entries
     if (count(value: $_SESSION['csrf_tokens'] ?? []) >= 20) {
       array_shift(array: $_SESSION['csrf_tokens']); // cap pool size, evict oldest
     }
     try {
       $token = bin2hex(string: random_bytes(length: 32));
     }
     catch (Throwable) {}
     $_SESSION['csrf_tokens'][$token] = time() + 1800;
     return $token;
   }

   function validateCSRFToken(string $token): bool {
     gcCsrfTokens();
     return isset($_SESSION['csrf_tokens'][$token]);
   }

   function unsetCsrfToken(string $token): void {
     unset($_SESSION['csrf_tokens'][$token]);
   }