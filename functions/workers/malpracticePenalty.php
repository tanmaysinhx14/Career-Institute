<?php
  /**
   * Log a malpractice counter event for audit trail.
   *
   * @param PDO $db2
   * @param string $usercode
   * @param string $eventType 'INCREMENT'|'DECAY'|'ADMIN_RESET'
   * @param int $counterValueAfter
   * @param string|null $triggeredUrl
   * @return void
   */
  function logMalpracticeEvent(PDO $db2, string $usercode, string $eventType, int $counterValueAfter, ?string $triggeredUrl = null): void {
    try {
      $insertMalpracticeEvent = $db2->prepare(
        query: 'INSERT INTO student_malpractice_events
                (student_usercode, event_type, counter_value_after, triggered_url)
                VALUES (:usercode, :event_type, :counter_value_after, :triggered_url)'
      );
      $insertMalpracticeEvent->bindValue(param: ':usercode', value: $usercode);
      $insertMalpracticeEvent->bindValue(param: ':event_type', value: $eventType);
      $insertMalpracticeEvent->bindValue(param: ':counter_value_after', value: $counterValueAfter, type: PDO::PARAM_INT);
      $insertMalpracticeEvent->bindValue(param: ':triggered_url', value: $triggeredUrl, type: is_null(value: $triggeredUrl) ? PDO::PARAM_NULL : PDO::PARAM_STR);
      $insertMalpracticeEvent->execute();
    }
    catch (PDOException) {
      // Non-critical audit trail; do not block the primary operation on failure.
    }
  }

  /**
   * Increment a student's malpractice counter.
   *
   * @param PDO $db1
   * @param string|null $usercode
   * @param PDO|null $db2
   * @return int|null
   */
  function incrementStudentMalpracticeCounter(PDO $db1, ?string $usercode, ?PDO $db2 = null): ?int {
    if (is_null(value: $usercode)) {
      return null;
    }

    $maxRetriesForUpdatingMalpracticeCounter = 3;
    for ($currentAttemptForUpdatingMalpracticeCounter = 1;
      $currentAttemptForUpdatingMalpracticeCounter <= $maxRetriesForUpdatingMalpracticeCounter;
      $currentAttemptForUpdatingMalpracticeCounter++) {
      try {
        $db1->beginTransaction();

        $incrementMalpracticeCounter = $db1->prepare(
          query: 'UPDATE student_configurations
                SET student_malpractice_counter = LAST_INSERT_ID(student_malpractice_counter + 1)
                WHERE student_usercode = :usercode'
        );
        $incrementMalpracticeCounter->bindValue(param: ':usercode', value: $usercode);
        $incrementMalpracticeCounter->execute();

        $newCount = (int) $db1->lastInsertId();

        $updateLastIncrementTimestamp = $db1->prepare(
          query: 'UPDATE student_timestamps
                SET student_malpractice_last_incremented_timestamp = :ts
                WHERE student_usercode = :usercode
                LIMIT 1'
        );
        $updateLastIncrementTimestamp->bindValue(param: ':ts', value: getCurrentTimestamp());
        $updateLastIncrementTimestamp->bindValue(param: ':usercode', value: $usercode);
        $updateLastIncrementTimestamp->execute();

        $db1->commit();

        if ($db2 instanceof PDO) {
          logMalpracticeEvent(
            db2: $db2,
            usercode: $usercode,
            eventType: 'INCREMENT',
            counterValueAfter: $newCount,
            triggeredUrl: getCurrentURL()
          );
        }

        return $newCount;
      }
      catch (PDOException $ex) {
        if ($db1->inTransaction()) {
          $db1->rollBack();
        }

        if (!isRetryablePdoException(ex: $ex)) {
          return null;
        }
      }
      if ($currentAttemptForUpdatingMalpracticeCounter === $maxRetriesForUpdatingMalpracticeCounter) {
        return null;
      }
      sleep(seconds: 2 ** $currentAttemptForUpdatingMalpracticeCounter);
    }
    return null;
  }