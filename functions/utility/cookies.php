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

    setcookie($cookieName, $cookieValue, getCookieOptions($expireTime));
  }

  function destroyCookie(string $cookieName) : void {
    setcookie($cookieName, '', getCookieOptions(time() - 3600));
  }

  function parseRememberMeCookieValue(string $cookieValue, string $secretKey): ?array {
    $payload = decryptTokenPayload(encryptedData: $cookieValue, secretKey: $secretKey);

    if (is_array($payload)) {
      $userCode = $payload['usercode'] ?? null;
      $sessionID = $payload['session_id'] ?? null;
      $expiresAt = isset($payload['exp']) ? (int) $payload['exp'] : 0;

      if (
        ($payload['purpose'] ?? null) === 'remember_me'
        && is_string($userCode) && $userCode !== ''
        && is_string($sessionID) && $sessionID !== ''
        && $expiresAt > time()
      ) {
        return [
          'usercode' => $userCode,
          'session_id' => $sessionID,
          'expires_at' => $expiresAt,
          'legacy' => false,
        ];
      }

      return null;
    }

    $legacyPayload = decryptData(encryptedData: $cookieValue, secretKey: $secretKey);

    if (is_string($legacyPayload) && str_contains(haystack: $legacyPayload, needle: '_')) {
      [$userCode, $sessionID] = explode(separator: '_', string: $legacyPayload, limit: 2);

      if ($userCode !== '' && $sessionID !== '') {
        return [
          'usercode' => $userCode,
          'session_id' => $sessionID,
          'expires_at' => 0,
          'legacy' => true,
        ];
      }
    }

    return null;
  }

  function rotateRememberMeSession(PDO $db1, string $role, string $userCode, string $oldSessionID, string $newSessionID): bool {
    $roleMap = getRoleDatabaseMap($role);

    if (is_null(value: $roleMap)) {
      return false;
    }

    try {
      $db1->beginTransaction();

      $updateDevice = $db1->prepare(
        'UPDATE ' . $roleMap['device_table'] . '
         SET ' . $roleMap['device_session_column'] . ' = :newSessionID,
             ' . $role . '_session_creation_timestamp = :createdAt,
             ' . $role . '_session_expire_timestamp = :expiresAt,
             ' . $roleMap['remember_me_column'] . ' = :rememberMe
         WHERE ' . $roleMap['usercode_column'] . ' = :usercode
           AND ' . $roleMap['device_session_column'] . ' = :oldSessionID
         LIMIT 1'
      );
      $updateDevice->bindValue(param: ':newSessionID', value: $newSessionID);
      $updateDevice->bindValue(param: ':createdAt', value: getCurrentTimestamp());
      $updateDevice->bindValue(param: ':expiresAt', value: getTimestampAfterDays());
      $updateDevice->bindValue(param: ':rememberMe', value: 1, type: PDO::PARAM_INT);
      $updateDevice->bindValue(param: ':usercode', value: $userCode);
      $updateDevice->bindValue(param: ':oldSessionID', value: $oldSessionID);
      $updateDevice->execute();

      if ($updateDevice->rowCount() < 1) {
        if ($db1->inTransaction()) {
          $db1->rollBack();
        }

        return false;
      }

      if (!is_null(value: $roleMap['timestamps_table']) && !is_null(value: $roleMap['last_login_column'])) {
        $updateLastLogin = $db1->prepare(
          'UPDATE ' . $roleMap['timestamps_table'] . '
           SET ' . $roleMap['last_login_column'] . ' = :lastLogin
           WHERE ' . $roleMap['usercode_column'] . ' = :usercode
           LIMIT 1'
        );
        $updateLastLogin->bindValue(param: ':lastLogin', value: getCurrentTimestamp());
        $updateLastLogin->bindValue(param: ':usercode', value: $userCode);
        $updateLastLogin->execute();
      }

      $db1->commit();
      return true;
    }
    catch (PDOException) {
      if ($db1->inTransaction()) {
        $db1->rollBack();
      }

      return false;
    }
  }

  // Controls Login using Cookies
  function handleRememberMeAutoLogin(PDO $db1, PDO $db2, string $role, string $userCode, string $sessionID, array $userRecord): bool {
    global $rememberMeEncryptionKey;

    $roleMap = getRoleDatabaseMap($role);
    if (is_null(value: $roleMap)) {
      throw new InvalidArgumentException('Invalid role');
    }

    $deviceRecord = fetchDeviceSessionRecord(db: $db1, role: $role, userCode: $userCode, sessionID: $sessionID);

    if ($deviceRecord && isDeviceSessionRecordValid(role: $role, deviceRecord: $deviceRecord, requireRememberMe: true)) {
      $rotatedSessionID = generateSessionID();

      if (!rotateRememberMeSession(db1: $db1, role: $role, userCode: $userCode, oldSessionID: $sessionID, newSessionID: $rotatedSessionID)) {
        deleteRememberMeData(db1: $db1, db2: $db2, role: $role, userCode: $userCode, sessionID: $sessionID);
        return false;
      }

      if (!setupUserSession(userRole: $role, userRecord: $userRecord, generatedSessionID: $rotatedSessionID)) {
        deleteRememberMeData(db1: $db1, db2: $db2, role: $role, userCode: $userCode, sessionID: $sessionID);
        return false;
      }

      $cookieValue = encryptTokenPayload(payload: ['purpose' => 'remember_me','usercode' => $userCode,'session_id' => $rotatedSessionID,'exp' => time() + (7 * 86400)], secretKey: $rememberMeEncryptionKey);

      if (!is_string($cookieValue) || $cookieValue === '') {
        deleteRememberMeData(db1: $db1, db2: $db2, role: $role, userCode: $userCode, sessionID: $sessionID);
        return false;
      }

      createCookie(cookieName: 'rememberMe', cookieValue: $cookieValue, cookieExpiryInDays: 7);
      session_regenerate_id(true);
      return true;
    }

    deleteRememberMeData(db1: $db1, db2: $db2, role: $role, userCode: $userCode, sessionID: $sessionID);
    return false;
  }

  // Clears Current Active Session in Database + Saved Device Details in Database + Saved Login Credentials on Device. 
  function deleteRememberMeData(PDO $db1, PDO $db2, string $role, string $userCode, string $sessionID, int $maxRetries = 3): bool {
    $roleMap = getRoleDatabaseMap($role);

    if (is_null(value: $roleMap)) {
      throw new InvalidArgumentException('Invalid role');
    }

    $attempt = 0;

    while ($attempt < $maxRetries) {
      try {
        $db1->beginTransaction();

        $deleteDevice = $db1->prepare(
          'DELETE FROM ' . $roleMap['device_table'] . '
           WHERE ' . $roleMap['usercode_column'] . ' = :usercode
             AND ' . $roleMap['device_session_column'] . ' = :sessionID'
        );
        $deleteDevice->bindValue(param: ':usercode', value: $userCode);
        $deleteDevice->bindValue(param: ':sessionID', value: $sessionID);
        $deleteDevice->execute();

        $db1->commit();
        destroyCookie('rememberMe');
        return true;
      }
      catch (PDOException $ex) {
        if ($db1->inTransaction()) {
          $db1->rollBack();
        }

        if (!isRetryablePdoException($ex)) {
          logAppError(db: $db2, usercode: $userCode, url: getCurrentURL(), type: 'DATABASE', desc: ucfirst($role) . ' remember-me deletion failed: ' . $ex->getMessage());
          return false;
        }

        $attempt++;
        sleep(5);
      }
    }

    return false;
  }

  // Clears Current Active Session in Database + Saved Login Credentials on Device.
  function removeRememberMeDevice(PDO $db1, PDO $db2, string $role, string $userCode, string $sessionID, int $maxRetries = 3): bool {
    $roleMap = getRoleDatabaseMap($role);

    if (is_null(value: $roleMap)) {
      return false;
    }

    $attempt = 0;

    while ($attempt < $maxRetries) {
      try {
        $query = $db1->prepare(
          'DELETE FROM ' . $roleMap['device_table'] . '
          WHERE ' . $roleMap['usercode_column'] . ' = :usercode
            AND ' . $roleMap['device_session_column'] . ' = :sessionID
          LIMIT 1'
        );

        $query->bindValue(param: ':usercode', value: $userCode);
        $query->bindValue(param: ':sessionID', value: $sessionID);
        $query->execute();

        if ($query->rowCount() < 1) {
          return false;
        }

        // Only clear this browser's cookie if it's actually the session being revoked.
        if (isset($_SESSION['sessionID']) && hash_equals(known_string: $_SESSION['sessionID'], user_string: $sessionID)) {
          destroyCookie('rememberMe');
        }
        return true;

      } 
      catch (PDOException $ex) {
        if (!isRetryablePdoException($ex)) {
          logAppError(db: $db2, usercode: $userCode, url: getCurrentURL(), type: 'DATABASE', desc: ucfirst($role) . ' remember-me device deletion failed: ' . $ex->getMessage());
          return false;
        }

        $attempt++;
        sleep(5);
      }
    }

    return false;
  }
