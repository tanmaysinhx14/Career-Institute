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

    setcookie($cookieName, $cookieValue, getCookieOptions(expires: $expireTime));
  }

  function destroyCookie(string $cookieName) : void {
    setcookie($cookieName, '', getCookieOptions(expires: time() - 3600));
  }

  function parseRememberMeCookieValue(string $cookieValue, string $secretKey): ?array {
    $payload = decryptTokenPayload(encryptedData: $cookieValue, secretKey: $secretKey);

    if (is_array(value: $payload)) {
      $userCode = $payload['usercode'] ?? null;
      $sessionID = $payload['session_id'] ?? null;
      $expiresAt = isset($payload['exp']) ? (int) $payload['exp'] : 0;

      if (
        ($payload['purpose'] ?? null) === 'remember_me'
        && is_string(value: $userCode) && $userCode !== ''
        && is_string(value: $sessionID) && $sessionID !== ''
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

    if (is_string(value: $legacyPayload) && str_contains(haystack: $legacyPayload, needle: '_')) {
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
    $roleMap = getRoleDatabaseMap(role: $role);

    if (is_null(value: $roleMap)) {
      return false;
    }

    try {
      $db1->beginTransaction();

      $updateDevice = $db1->prepare(
        query: 'UPDATE ' . $roleMap['device_table'] . '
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
          query: 'UPDATE ' . $roleMap['timestamps_table'] . '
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

    $roleMap = getRoleDatabaseMap(role: $role);
    if (is_null(value: $roleMap)) {
      throw new InvalidArgumentException(message: 'Invalid role');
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

      if (!is_string(value: $cookieValue) || $cookieValue === '') {
        deleteRememberMeData(db1: $db1, db2: $db2, role: $role, userCode: $userCode, sessionID: $sessionID);
        return false;
      }

      createCookie(cookieName: 'rememberMe', cookieValue: $cookieValue, cookieExpiryInDays: 7);
      session_regenerate_id(delete_old_session: true);
      return true;
    }

    deleteRememberMeData(db1: $db1, db2: $db2, role: $role, userCode: $userCode, sessionID: $sessionID);
    return false;
  }

  // Clears Current Active Session in Database + Saved Device Details in Database + Saved Login Credentials on Device. 
  function deleteRememberMeData(PDO $db1, PDO $db2, string $role, string $userCode, string $sessionID): bool {
    $roleMap = getRoleDatabaseMap(role: $role);

    if (is_null(value: $roleMap)) {
      throw new InvalidArgumentException(message: 'Invalid role');
    }

    $maxRetriesForDeviceDeletion = 3;
    for ($currentAttemptForDeviceDeletion = 1;
      $currentAttemptForDeviceDeletion <= $maxRetriesForDeviceDeletion;
      $currentAttemptForDeviceDeletion++) {
      try {
        $db1->beginTransaction();

        $deleteDeviceDetails = $db1->prepare(
          query: 'DELETE FROM ' . $roleMap['device_table'] . '
                 WHERE ' . $roleMap['usercode_column'] . ' = :usercode
                   AND ' . $roleMap['device_session_column'] . ' = :sessionID'
        );
        $deleteDeviceDetails->bindValue(param: ':usercode', value: $userCode);
        $deleteDeviceDetails->bindValue(param: ':sessionID', value: $sessionID);
        $deleteDeviceDetails->execute();

        $db1->commit();
        destroyCookie(cookieName: 'rememberMe');
        return true;
      }
      catch (PDOException $ex) {
        if ($db1->inTransaction()) {
          $db1->rollBack();
        }

        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db: $db2,
            errorCode: ERR_ROUT_DB_W_002,
            usercode: $userCode,
            userRole: $role,
            url: getCurrentURL(),
            detail: ucfirst(string: $role) . ' remember-me deletion failed: ' . $ex->getMessage()
          );
          return false;
        }

        if ($currentAttemptForDeviceDeletion === $maxRetriesForDeviceDeletion) {
          break;
        }

        sleep(seconds: 2 ** $currentAttemptForDeviceDeletion);
      }
    }

    return false;
  }

  // Clears Current Active Session in Database + Saved Login Credentials on Device.
  function removeRememberMeDevice(PDO $db1, PDO $db2, string $role, string $userCode, string $sessionID): bool {
    $roleMap = getRoleDatabaseMap(role: $role);

    if (is_null(value: $roleMap)) {
      return false;
    }

    $maxRetriesForDeviceDeletion = 3;
    for ($currentAttemptForDeviceDeletion = 1;
      $currentAttemptForDeviceDeletion <= $maxRetriesForDeviceDeletion;
      $currentAttemptForDeviceDeletion++) {
      try {
        $query = $db1->prepare(
          query: 'DELETE FROM ' . $roleMap['device_table'] . '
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
          destroyCookie(cookieName: 'rememberMe');
        }

        return true;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db: $db2,
            errorCode: ERR_ROUT_DB_W_003,
            usercode: $userCode,
            userRole: $role,
            url: getCurrentURL(),
            detail: ucfirst(string: $role) . ' remember-me device deletion failed: ' . $ex->getMessage()
          );
          return false;
        }

        if ($currentAttemptForDeviceDeletion === $maxRetriesForDeviceDeletion) {
          break;
        }

        sleep(seconds: 2 ** $currentAttemptForDeviceDeletion);
      }
    }

    return false;
  }
