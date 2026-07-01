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