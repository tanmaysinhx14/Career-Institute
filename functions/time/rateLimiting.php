<?php
  /**
   * @param string $extra
   * @return string
   */
  function buildRequestRateLimitIdentity(string $extra = ''): string {
    $environment = getUserLoginEnvironment();
    $ipAddress = (string)($environment['ip_address'] ?? 'Unknown');

    return hash(algo: 'sha256', data: strtolower(string: $ipAddress) . '|' . $extra);
  }

  /**
   * @param string $actionKey
   * @param string $identityHash
   * @return string
   */
  function getRateLimitRecordKey(string $actionKey, string $identityHash): string {
    return hash(algo: 'sha256', data: $actionKey . '|' . $identityHash);
  }

  /**
   * @param PDO $db2
   * @param string $actionKey
   * @param string $identityHash
   * @param int $maxAttempts
   * @param int $windowSeconds
   * @param int $blockSeconds
   * @return array
   */
  function getDatabaseRateLimitStatus(PDO $db2, string $actionKey, string $identityHash, int $maxAttempts = 5, int $windowSeconds = 900, int $blockSeconds = 300): array {
    $maxRetriesForFetchingDatabaseRateLimitStatus = 3;
    for ($currentAttemptForFetchingDatabaseRateLimitStatus = 1;
         $currentAttemptForFetchingDatabaseRateLimitStatus <= $maxRetriesForFetchingDatabaseRateLimitStatus;
         $currentAttemptForFetchingDatabaseRateLimitStatus++) {
      try {
        $limiterKey = getRateLimitRecordKey(actionKey: $actionKey, identityHash: $identityHash);
        $clearDatabaseRateLimitStatus = $db2->prepare(
          query: 'SELECT attempts, window_started_at, blocked_until 
                  FROM app_rate_limits 
                  WHERE limiter_key = :limiter_key 
                  LIMIT 1'
        );
        $clearDatabaseRateLimitStatus->bindValue(param: ':limiter_key', value: $limiterKey);
        $clearDatabaseRateLimitStatus->execute();
        $record = $clearDatabaseRateLimitStatus->fetch(mode: PDO::FETCH_ASSOC) ?: null;

        if (is_null(value: $record)) {
          return [
            'limited' => false,
            'retry_after' => 0,
            'attempts' => 0,
            'max_attempts' => $maxAttempts
          ];
        }

        $blockedUntil = parseStoredTimestamp(inputTimestamp: $record['blocked_until'] ?? null);
        if (!is_null(value: $blockedUntil) && $blockedUntil->getTimestamp() > time()) {
          return [
            'limited' => true,
            'retry_after' => max(1, $blockedUntil->getTimestamp() - time()),
            'attempts' => (int)($record['attempts'] ?? 0),
            'max_attempts' => $maxAttempts
          ];
        }

        $windowStartedAt = parseStoredTimestamp(inputTimestamp: $record['window_started_at'] ?? null);
        if (is_null(value: $windowStartedAt) || ($windowStartedAt->getTimestamp() + $windowSeconds) <= time()) {
          return [
            'limited' => false,
            'retry_after' => 0,
            'attempts' => 0,
            'max_attempts' => $maxAttempts
          ];
        }

        return [
          'limited' => false,
          'retry_after' => 0,
          'attempts' => (int)($record['attempts'] ?? 0),
          'max_attempts' => $maxAttempts,
          'block_seconds' => $blockSeconds,
          'window_seconds' => $windowSeconds
        ];
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_FUNC_DB_R_023,
            usercode: $_SESSION['usercode'] ?? null,
            userRole: $_SESSION['role'] ?? null,
            url: getCurrentURL(),
            detail: 'Error fetching Rate Limit Status: ' . $ex->getMessage(),
          );
          return [
            'limited' => false,
            'retry_after' => 0,
            'attempts' => 0,
            'max_attempts' => $maxAttempts
          ];
        }
      }
      if ($currentAttemptForFetchingDatabaseRateLimitStatus === $maxRetriesForFetchingDatabaseRateLimitStatus) {
        logAppError(
          db2: $db2,
          errorCode: ERR_FUNC_DB_R_024,
          usercode: $_SESSION['usercode'] ?? null,
          userRole: $_SESSION['role'] ?? null,
          url: getCurrentURL(),
          detail: 'Error fetching Rate Limit Status: Max retry attempts exhausted.',
        );
        return [
          'limited' => false,
          'retry_after' => 0,
          'attempts' => 0,
          'max_attempts' => $maxAttempts
        ];
      }
    }
    return [
      'limited' => false,
      'retry_after' => 0,
      'attempts' => 0,
      'max_attempts' => $maxAttempts
    ];
  }

  /**
   * @param PDO $db2
   * @param string $actionKey
   * @param string $identityHash
   * @param int $maxAttempts
   * @param int $windowSeconds
   * @param int $blockSeconds
   * @return int
   */
  function registerDatabaseRateLimitFailure(PDO $db2, string $actionKey, string $identityHash, int $maxAttempts = 5, int $windowSeconds = 900, int $blockSeconds = 300): int {
    $maxRetriesForRegisteringDatabaseRateLimitFailure = 3;
    for ($currentAttemptForRegisteringDatabaseRateLimitFailure = 1;
      $currentAttemptForRegisteringDatabaseRateLimitFailure <= $maxRetriesForRegisteringDatabaseRateLimitFailure;
      $currentAttemptForRegisteringDatabaseRateLimitFailure++) {
      try {
        $limiterKey = getRateLimitRecordKey(actionKey: $actionKey, identityHash: $identityHash);
        $now = time();
        $nowStored = formatTimestampForStorage(timestamp: $now);
        $blockedUntilStored = null;
        $attempts = 1;
        $windowStartedAtStored = $nowStored;

        $registerDatabaseRateLimitFailure = $db2->prepare(
          query: 'SELECT attempts, window_started_at, blocked_until 
                  FROM app_rate_limits 
                  WHERE limiter_key = :limiter_key 
                  LIMIT 1'
        );
        $registerDatabaseRateLimitFailure->bindValue(param: ':limiter_key', value: $limiterKey);
        $registerDatabaseRateLimitFailure->execute();
        $record = $registerDatabaseRateLimitFailure->fetch(mode: PDO::FETCH_ASSOC) ?: null;

        if (!is_null(value: $record)) {
          $blockedUntil = parseStoredTimestamp(inputTimestamp: $record['blocked_until'] ?? null);
          if (!is_null(value: $blockedUntil) && $blockedUntil->getTimestamp() > $now) {
            return max(1, $blockedUntil->getTimestamp() - $now);
          }

          $windowStartedAt = parseStoredTimestamp(inputTimestamp: $record['window_started_at'] ?? null);
          if (!is_null(value: $windowStartedAt) && ($windowStartedAt->getTimestamp() + $windowSeconds) > $now) {
            $windowStartedAtStored = $windowStartedAt->format(format: 'Y-m-d H:i:s');
            $attempts = (int)($record['attempts'] ?? 0) + 1;
          }
        }

        if ($attempts >= $maxAttempts) {
          $blockedUntilStored = formatTimestampForStorage(timestamp: $now + $blockSeconds);
          $attempts = 0;
          $windowStartedAtStored = $nowStored;
        }

        $upsert = $db2->prepare(
          query: 'INSERT INTO app_rate_limits (limiter_key, action_key, identity_hash, attempts, window_started_at, blocked_until, last_attempt_at, updated_at)
                                       VALUES (:limiter_key, :action_key, :identity_hash, :attempts, :window_started_at, :blocked_until, :last_attempt_at, :updated_at)
                  ON DUPLICATE KEY UPDATE attempts = VALUES(attempts),
                                          window_started_at = VALUES(window_started_at),
                                          blocked_until = VALUES(blocked_until),
                                          last_attempt_at = VALUES(last_attempt_at),
                                          updated_at = VALUES(updated_at)'
        );
        $upsert->bindValue(param: ':limiter_key', value: $limiterKey);
        $upsert->bindValue(param: ':action_key', value: $actionKey);
        $upsert->bindValue(param: ':identity_hash', value: $identityHash);
        $upsert->bindValue(param: ':attempts', value: $attempts, type: PDO::PARAM_INT);
        $upsert->bindValue(param: ':window_started_at', value: $windowStartedAtStored);
        $upsert->bindValue(param: ':blocked_until', value: $blockedUntilStored, type: is_null(value: $blockedUntilStored) ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $upsert->bindValue(param: ':last_attempt_at', value: $nowStored);
        $upsert->bindValue(param: ':updated_at', value: $nowStored);
        $upsert->execute();

        return is_null(value: $blockedUntilStored) ? 0 : $blockSeconds;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_FUNC_DB_T_003, // Pseudo Transaction. Involves dependent DB read and write operations.
            usercode: $_SESSION['usercode'] ?? null,
          userRole: $_SESSION['role'] ?? null,
            url: getCurrentURL(),
            detail: 'Error registering Rate Limit Failure: ' . $ex->getMessage(),
          );
          return 0;
        }
      }
      if ($currentAttemptForRegisteringDatabaseRateLimitFailure === $maxRetriesForRegisteringDatabaseRateLimitFailure) {
        logAppError(
          db2: $db2,
          errorCode: ERR_FUNC_DB_T_004, // Pseudo Transaction. Involves dependent DB read and write operations.
          usercode: $_SESSION['usercode'] ?? null,
          userRole: $_SESSION['role'] ?? null,
          url: getCurrentURL(),
          detail: 'Error registering Rate Limit Failure: Max retry attempts exhausted.',
        );
        return 0;
      }
    }
    return 0;
  }

  /**
   * @param PDO $db2
   * @param string $actionKey
   * @param string $identityHash
   * @return void
   */
  function clearDatabaseRateLimit(PDO $db2, string $actionKey, string $identityHash): void {
    $maxRetriesForClearingDatabaseRateLimit = 3;
    for ($currentAttemptForClearingDatabaseRateLimit = 1;
      $currentAttemptForClearingDatabaseRateLimit <= $maxRetriesForClearingDatabaseRateLimit;
      $currentAttemptForClearingDatabaseRateLimit++) {
      try {
        $clearDatabaseRateLimit = $db2->prepare(
          query: 'DELETE FROM app_rate_limits 
                  WHERE limiter_key = :limiter_key 
                  LIMIT 1'
        );
        $clearDatabaseRateLimit->bindValue(param: ':limiter_key', value: getRateLimitRecordKey(actionKey: $actionKey, identityHash: $identityHash));
        $clearDatabaseRateLimit->execute();

        return;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_FUNC_DB_R_025,
            usercode: $_SESSION['usercode'] ?? null,
            userRole: $_SESSION['role'] ?? null,
            url: getCurrentURL(),
            detail: 'Error clearing Rate Limit: ' . $ex->getMessage(),
          );
          return;
        }
      }
      if ($currentAttemptForClearingDatabaseRateLimit === $maxRetriesForClearingDatabaseRateLimit) {
        logAppError(
          db2: $db2,
          errorCode: ERR_FUNC_DB_R_026,
          usercode: $_SESSION['usercode'] ?? null,
          userRole: $_SESSION['role'] ?? null,
          url: getCurrentURL(),
          detail: 'Error clearing Rate Limit: Max retry attempts exhausted.',
        );
        return;
      }
    }
  }

  /**
   * @param PDO $db1
   * @param string $table
   * @param string $cname
   * @param PDO $db2
   * @return bool
   */
  function databaseColumnExists(PDO $db1, string $table, string $cname, PDO $db2): bool {
    static $cache = [];

    if (!isValidSqlIdentifier(identifier: $table) || !isValidSqlIdentifier(identifier: $cname)) {
      return false;
    }

    $cacheKey = $table . '.' . $cname;
    if (array_key_exists(key: $cacheKey, array: $cache)) {
      return $cache[$cacheKey];
    }

    $maxRetriesForCheckingDatabaseColumnExists = 3;
    for ($currentAttemptForCheckingDatabaseColumnExists = 1;
      $currentAttemptForCheckingDatabaseColumnExists <= $maxRetriesForCheckingDatabaseColumnExists;
      $currentAttemptForCheckingDatabaseColumnExists++) {
      try {
        $checkDatabaseColumnExists = $db1->prepare(
          query: 'SHOW COLUMNS FROM `' . $table . '` LIKE :column'
        );
        $checkDatabaseColumnExists->bindValue(param: ':column', value: $cname);
        $checkDatabaseColumnExists->execute();
        $cache[$cacheKey] = $checkDatabaseColumnExists->fetch(mode: PDO::FETCH_ASSOC) !== false;
        return $cache[$cacheKey];
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          $cache[$cacheKey] = false;
          logAppError(
            db2: $db2,
            errorCode: ERR_FUNC_DB_R_027,
            usercode: $_SESSION['usercode'] ?? null,
            userRole: $_SESSION['role'] ?? null,
            url: getCurrentURL(),
            detail: 'Error checking Database Column Exists: ' . $ex->getMessage(),
          );
          return false;
        }
      }
      if ($currentAttemptForCheckingDatabaseColumnExists === $maxRetriesForCheckingDatabaseColumnExists) {
        $cache[$cacheKey] = false;
        logAppError(
          db2: $db2,
          errorCode: ERR_FUNC_DB_R_028,
          usercode: $_SESSION['usercode'] ?? null,
          userRole: $_SESSION['role'] ?? null,
          url: getCurrentURL(),
          detail: 'Error checking Database Column Exists: Max retry attempts exhausted.',
        );
        return false;
      }
    }
    return false;
  }

  /**
   * @param PDO $db1
   * @param string $role
   * @param string $usercode
   * @param string $cname
   * @param int $cooldownSeconds
   * @param PDO $db2
   * @return array
   */
  function getUserTimestampRateLimitStatus(PDO $db1, string $role, string $usercode, string $cname, int $cooldownSeconds, PDO $db2): array {
    $roleMap = getRoleDatabaseMap(userRole: $role);

    if (is_null(value: $roleMap) || !isValidSqlIdentifier(identifier: $cname) || !databaseColumnExists(db1: $db1, table: $roleMap['timestamps_table'], cname: $cname, db2: $db2)) {
      return ['limited' => false, 'retry_after' => 0];
    }

    $maxRetriesForFetchingUserTimestampRateLimitStatus = 3;
    for ($currentAttemptForFetchingUserTimestampRateLimitStatus = 1;
      $currentAttemptForFetchingUserTimestampRateLimitStatus <= $maxRetriesForFetchingUserTimestampRateLimitStatus;
      $currentAttemptForFetchingUserTimestampRateLimitStatus++) {
      try {
        $fetchUserTimestampRateLimitStatus = $db1->prepare(
          query: 'SELECT `' . $cname . '` AS rate_limit_timestamp
                  FROM `' . $roleMap['timestamps_table'] . '`
                  WHERE `' . $roleMap['usercode_column'] . '` = :usercode
                  LIMIT 1'
        );
        $fetchUserTimestampRateLimitStatus->bindValue(param: ':usercode', value: $usercode);
        $fetchUserTimestampRateLimitStatus->execute();
        $timestamp = $fetchUserTimestampRateLimitStatus->fetchColumn();
        $parsed = is_string(value: $timestamp) ? parseStoredTimestamp(inputTimestamp: $timestamp) : null;

        if (is_null(value: $parsed)) {
          return [
            'limited' => false,
            'retry_after' => 0
          ];
        }

        $retryAfter = ($parsed->getTimestamp() + $cooldownSeconds) - time();
        return [
          'limited' => $retryAfter > 0,
          'retry_after' => max(0, $retryAfter)
        ];
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_FUNC_DB_R_029,
            usercode: $_SESSION['usercode'] ?? null,
            userRole: $_SESSION['role'] ?? null,
            url: getCurrentURL(),
            detail: 'Error fetching User Timestamp Rate Limit Status: ' . $ex->getMessage(),
          );
          return [
            'limited' => false,
            'retry_after' => 0
          ];
        }
      }
      if ($currentAttemptForFetchingUserTimestampRateLimitStatus === $maxRetriesForFetchingUserTimestampRateLimitStatus) {
        logAppError(
          db2: $db2,
          errorCode: ERR_FUNC_DB_R_030,
          usercode: $_SESSION['usercode'] ?? null,
          userRole: $_SESSION['role'] ?? null,
          url: getCurrentURL(),
          detail: 'Error fetching User Timestamp Rate Limit Status: Max retry attempts exhausted.',
        );
        return [
          'limited' => false,
          'retry_after' => 0
        ];
      }
    }
    return [
      'limited' => false,
      'retry_after' => 0
    ];
  }

  /**
   * @param PDO $db1
   * @param string $role
   * @param string $usercode
   * @param string $cname
   * @param PDO $db2
   * @return bool
   */
  function touchUserRateLimitTimestamp(PDO $db1, string $role, string $usercode, string $cname, PDO $db2): bool {
    $roleMap = getRoleDatabaseMap(userRole: $role);

    if (is_null(value: $roleMap) || !isValidSqlIdentifier(identifier: $cname) || !databaseColumnExists(db1: $db1, table: $roleMap['timestamps_table'], cname: $cname, db2: $db2)) {
      return true;
    }

    $maxRetriesForTouchingUserRateLimitTimestamp = 3;
    for ($currentAttemptForTouchingUserRateLimitTimestamp = 1;
      $currentAttemptForTouchingUserRateLimitTimestamp <= $maxRetriesForTouchingUserRateLimitTimestamp;
      $currentAttemptForTouchingUserRateLimitTimestamp++) {
      try {
        $touchUserRateLimitTimestamp = $db1->prepare(
          query: 'UPDATE `' . $roleMap['timestamps_table'] . '`
                  SET `' . $cname . '` = :timestamp
                  WHERE `' . $roleMap['usercode_column'] . '` = :usercode
                  LIMIT 1'
        );
        $touchUserRateLimitTimestamp->bindValue(param: ':timestamp', value: getCurrentTimestamp());
        $touchUserRateLimitTimestamp->bindValue(param: ':usercode', value: $usercode);
        return $touchUserRateLimitTimestamp->execute();
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_FUNC_DB_R_031,
            usercode: $_SESSION['usercode'] ?? null,
            userRole: $_SESSION['role'] ?? null,
            url: getCurrentURL(),
            detail: 'Error touching User Rate Limit Timestamp: ' . $ex->getMessage(),
          );
          return false;
        }
      }
      if ($currentAttemptForTouchingUserRateLimitTimestamp === $maxRetriesForTouchingUserRateLimitTimestamp) {
        logAppError(
          db2: $db2,
          errorCode: ERR_FUNC_DB_R_032,
          usercode: $_SESSION['usercode'] ?? null,
          userRole: $_SESSION['role'] ?? null,
          url: getCurrentURL(),
          detail: 'Error touching User Rate Limit Timestamp: Max retry attempts exhausted.',
        );
        return false;
      }
    }
    return false; // Defense for Return Type
  }
