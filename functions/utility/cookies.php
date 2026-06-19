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

  function createCookie(string $cookieName, string $cookieValue, int $cookieExpiryInDays) {
    $expireTime = time() + ($cookieExpiryInDays * 24 * 60 * 60);

    setcookie($cookieName, $cookieValue, getCookieOptions($expireTime));
  }

  function destroyCookie(string $cookieName) {
    setcookie($cookieName, '', getCookieOptions(time() - 3600));
  }

  function parseRememberMeCookieValue(string $cookieValue, string $secretKey): ?array {
    $payload = decryptTokenPayload($cookieValue, $secretKey);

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

    $legacyPayload = decryptData($cookieValue, $secretKey);

    if (is_string($legacyPayload) && str_contains($legacyPayload, '_')) {
      [$userCode, $sessionID] = explode('_', $legacyPayload, 2);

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
    $sessionStorage = getcurrent_active_sessionStorage($role);

    if ($roleMap === null || $sessionStorage === null) {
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
      $updateDevice->bindValue(':newSessionID', $newSessionID, PDO::PARAM_STR);
      $updateDevice->bindValue(':createdAt', getCurrentTimestamp(), PDO::PARAM_STR);
      $updateDevice->bindValue(':expiresAt', getTimestampAfterDays(7), PDO::PARAM_STR);
      $updateDevice->bindValue(':rememberMe', 1, PDO::PARAM_INT);
      $updateDevice->bindValue(':usercode', $userCode, PDO::PARAM_STR);
      $updateDevice->bindValue(':oldSessionID', $oldSessionID, PDO::PARAM_STR);
      $updateDevice->execute();

      if ($updateDevice->rowCount() < 1) {
        if ($db1->inTransaction()) {
          $db1->rollBack();
        }

        return false;
      }

      $updateSession = $db1->prepare(
        'UPDATE ' . $sessionStorage['table'] . '
         SET ' . $sessionStorage['column'] . ' = :newSessionID
         WHERE ' . $roleMap['usercode_column'] . ' = :usercode
           AND ' . $sessionStorage['column'] . ' = :oldSessionID
         LIMIT 1'
      );
      $updateSession->bindValue(':newSessionID', $newSessionID, PDO::PARAM_STR);
      $updateSession->bindValue(':usercode', $userCode, PDO::PARAM_STR);
      $updateSession->bindValue(':oldSessionID', $oldSessionID, PDO::PARAM_STR);
      $updateSession->execute();

      if ($roleMap['timestamps_table'] !== null && $roleMap['last_login_column'] !== null) {
        $updateLastLogin = $db1->prepare(
          'UPDATE ' . $roleMap['timestamps_table'] . '
           SET ' . $roleMap['last_login_column'] . ' = :lastLogin
           WHERE ' . $roleMap['usercode_column'] . ' = :usercode
           LIMIT 1'
        );
        $updateLastLogin->bindValue(':lastLogin', getCurrentTimestamp(), PDO::PARAM_STR);
        $updateLastLogin->bindValue(':usercode', $userCode, PDO::PARAM_STR);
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
    $sessionStorage = getcurrent_active_sessionStorage($role);

    if ($roleMap === null || $sessionStorage === null) {
      throw new InvalidArgumentException('Invalid role');
    }

    $sessionRecord = fetchUserRecord($db1, $sessionStorage['table'], $roleMap['usercode_column'], $userCode);    
    if (!$sessionRecord || !isset($sessionRecord[$sessionStorage['column']])) {    
      deleteRememberMeData($db1, $db2, $role, $userCode, $sessionID);
      return false;
    }

    $deviceRecord = fetchDeviceSessionRecord($db1, $role, $userCode, $sessionID);
    if ($deviceRecord && checkForEquality($sessionRecord[$sessionStorage['column']] ?? null, $sessionID, 'strict') && isDeviceSessionRecordValid($role, $deviceRecord, true) ) {
      $rotatedSessionID = generateSessionID();

      if (!rotateRememberMeSession($db1, $role, $userCode, $sessionID, $rotatedSessionID)) {
        deleteRememberMeData($db1, $db2, $role, $userCode, $sessionID);
        return false;
      }

      if (!setupUserSession($role, $userRecord, $rotatedSessionID)) {
        deleteRememberMeData($db1, $db2, $role, $userCode, $sessionID);
        return false;
      }

      $cookieValue = encryptTokenPayload(['purpose' => 'remember_me','usercode' => $userCode,'session_id' => $rotatedSessionID,'exp' => time() + (7 * 86400)], $rememberMeEncryptionKey);

      if (!is_string($cookieValue) || $cookieValue === '') {
        deleteRememberMeData($db1, $db2, $role, $userCode, $sessionID);
        return false;
      }

      createCookie('rememberMe', $cookieValue, 7);
      session_regenerate_id(true);
      return true;
    }

    deleteRememberMeData($db1, $db2, $role, $userCode, $sessionID);

    return false;
  }

  // Clears Current Active Session in Database + Saved Device Details in Database + Saved Login Credentials on Device. 
  function deleteRememberMeData(PDO $db1, PDO $db2, string $role, string $userCode, string $sessionID, int $maxRetries = 3): bool {
    $roleMap = getRoleDatabaseMap($role);
    $sessionStorage = getcurrent_active_sessionStorage($role);

    if ($roleMap === null || $sessionStorage === null) {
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
        $deleteDevice->bindValue(':usercode', $userCode, PDO::PARAM_STR);
        $deleteDevice->bindValue(':sessionID', $sessionID, PDO::PARAM_STR);
        $deleteDevice->execute();

        $clearSession = $db1->prepare(
          'UPDATE ' . $sessionStorage['table'] . '
           SET ' . $sessionStorage['column'] . ' = :currentSession
           WHERE ' . $roleMap['usercode_column'] . ' = :usercode'
        );
        $clearSession->bindValue(':currentSession', null, PDO::PARAM_NULL);
        $clearSession->bindValue(':usercode', $userCode, PDO::PARAM_STR);
        $clearSession->execute();

        $db1->commit();
        destroyCookie('rememberMe');
        return true;
      }
      catch (PDOException $ex) {
        if ($db1->inTransaction()) {
          $db1->rollBack();
        }

        if (!isRetryablePdoException($ex)) {
          logAppError($db2, $userCode, getCurrentURL(), 'DATABASE', ucfirst($role) . ' remember-me deletion failed: ' . $ex->getMessage());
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

    if ($roleMap === null) {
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

        $query->bindValue(':usercode', $userCode, PDO::PARAM_STR);
        $query->bindValue(':sessionID', $sessionID, PDO::PARAM_STR);
        $query->execute();

        if ($query->rowCount() < 1) {
          return false;
        }

        destroyCookie('rememberMe');
        return true;

      } catch (PDOException $ex) {
        if (!isRetryablePdoException($ex)) {
          logAppError(
            $db2,
            $userCode,
            getCurrentURL(),
            'DATABASE',
            ucfirst($role) . ' remember-me device deletion failed: ' . $ex->getMessage()
          );
          return false;
        }

        $attempt++;
        sleep(5);
      }
    }

    return false;
  }
?>
