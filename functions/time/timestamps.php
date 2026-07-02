<?php
  /**
   * @param int $timestamp
   * @return string|null
   */
  function formatTimestampForStorage(int $timestamp): ?string {
    try {
      return (new DateTimeImmutable(datetime: '@' . $timestamp))->setTimezone(timezone: new DateTimeZone(timezone: 'Asia/Kolkata'))->format(format: 'Y-m-d H:i:s');
    }
    catch (Exception) {
      return null;
    }
  }

  /**
   * @param string|null $inputTimestamp
   * @return DateTimeImmutable|null
   */
  function parseStoredTimestamp(?string $inputTimestamp): ?DateTimeImmutable {
    if (!is_string(value: $inputTimestamp) || trim(string: $inputTimestamp) === '') {
      return null;
    }

    $parsed = DateTimeImmutable::createFromFormat(format: 'Y-m-d H:i:s', datetime: trim(string: $inputTimestamp), timezone: new DateTimeZone(timezone: 'Asia/Kolkata'));

    return $parsed ?: null;
  }

  /**
   * @param string|null $storedTimestamp
   * @return string|null
   */
  function formatTimestampForDisplay(?string $storedTimestamp): ?string {
    $dt = parseStoredTimestamp(inputTimestamp: $storedTimestamp);
    return $dt?->format(format: 'd/m/Y H:i:s');
  }

  /**
   * @return string|null
   */
  function getCurrentTimestamp(): ?string {
    return formatTimestampForStorage(timestamp: time());
  }

  /**
   * @param int $seconds
   * @return string
   */
  function getTimestampAfterSeconds(int $seconds): string {
    return formatTimestampForStorage(timestamp: time() + max(0, $seconds));
  }

  /**
   * @param string|null $inputTimestamp
   * @return bool
   */
  function isStoredTimestampExpired(?string $inputTimestamp): bool {
    $parsed = parseStoredTimestamp(inputTimestamp: $inputTimestamp);

    if (is_null(value: $parsed)) {
      return true;
    }

    return $parsed->getTimestamp() <= time();
  }

  /**
   * @param string|null $timestamp
   * @return string|null
   */
  function parseDeactivationTimestamp(?string $timestamp): ?string {
    if (!$timestamp)
      return null;

    try {
      $dt = new DateTime(datetime: $timestamp);
    }
    catch (Exception) {
      return null;
    }
    $dt->modify(modifier: '+30 days');
    $dt->modify(modifier: '+1 day');
    $dt->setTime(hour: 0, minute: 10);
    return $dt->format(format: 'Y-m-d H:i:s');
  }

  /**
   * @param string $inputTimestamp
   * @return int
   */
  function getSecondsPassed(string $inputTimestamp): int {
    $parsed = parseStoredTimestamp(inputTimestamp: $inputTimestamp);

    if (is_null(value: $parsed)) {
      return PHP_INT_MAX;
    }

    return time() - $parsed->getTimestamp();
  }


  /** Update the last OTP request timestamp for a user. */
  /**
   * @param PDO $db1
   * @param PDO $db2
   * @param string $userRole
   * @param string $usercode
   * @param string $timestamp
   * @return bool
   */
  function updateOTPRequestTimestamp(PDO $db1, PDO $db2, string $userRole, string $usercode, string $timestamp): bool {
    if (!isValidSqlIdentifier(identifier: $userRole)) {
      return false;
    }

    $maxRetriesForUpdatingOTPRequestTimestamp = 3;

    for ($currentAttemptForUpdatingOTPRequestTimestamp = 1;
      $currentAttemptForUpdatingOTPRequestTimestamp <= $maxRetriesForUpdatingOTPRequestTimestamp;
      $currentAttemptForUpdatingOTPRequestTimestamp++) {
      try {
        $STMT_updateOTPRequestTimestamp = "UPDATE {$userRole}_timestamps
                                          SET {$userRole}_last_OTP_request_timestamp = :last_OTP_request_timestamp
                                          WHERE {$userRole}_usercode = :usercode";

        $updateOTPRequestTimestamp = $db1->prepare(query: $STMT_updateOTPRequestTimestamp);

        $updateOTPRequestTimestamp->bindValue(param: ':last_OTP_request_timestamp', value: $timestamp);
        $updateOTPRequestTimestamp->bindValue(param: ':usercode', value: $usercode);

        return $updateOTPRequestTimestamp->execute();
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_FUNC_DB_W_001,
            usercode: !empty($usercode) ? $usercode : null,
            userRole: !empty($usercode) ? getUserRoleUsingUsercode(usercode: $usercode) : null,
            url: getCurrentURL(),
            detail: 'Error updating OTP request timestamp: ' . $ex->getMessage()
          );
          return false;
        }

        if ($currentAttemptForUpdatingOTPRequestTimestamp === $maxRetriesForUpdatingOTPRequestTimestamp) {
          logAppError(
            db2: $db2,
            errorCode: ERR_FUNC_DB_W_002,
            usercode: !empty($usercode) ? $usercode : null,
            userRole: !empty($usercode) ? getUserRoleUsingUsercode(usercode: $usercode) : null,
            url: getCurrentURL(),
            detail: 'Error updating OTP request timestamp: Max retry attempts exhausted.'
          );
          break;
        }

        sleep(seconds: 2 ** $currentAttemptForUpdatingOTPRequestTimestamp);
      }
    }

    return false;
  }