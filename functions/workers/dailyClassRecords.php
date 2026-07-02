<?php // Daily Class Records: Shared Helpers
  /**
   * @param string $code
   * @return string
   */
  function dcrFormatBatchLabel(string $code): string {
    [$grade, $board, $stream] = array_pad(array: explode(separator: '-', string: $code, limit: 3), length: 3, value: 'NULL');
    $roman = ['5' => 'V', '6' => 'VI', '7' => 'VII', '8' => 'VIII', '9' => 'IX', '10' => 'X', '11' => 'XI', '12' => 'XII'];
    $g = $roman[$grade] ?? $grade;
    $s = ($stream && $stream !== 'NULL') ? ' (' . ucfirst(string: strtolower(string: $stream)) . ')' : '';
    return "$g $board$s";
  }

  /**
   * @param array $raw
   * @param array $activeBatches
   * @param array $activeSubjects
   * @return array
   */
  function dcrBuildValidPairs(array $raw, array $activeBatches, array $activeSubjects): array {
    $valid = [];
    $seen = [];
    foreach ($raw as $pair) {
      $b = htmlspecialchars(string: $pair['batch'] ?? '', flags: ENT_QUOTES, encoding: 'UTF-8');
      $s = htmlspecialchars(string: $pair['subject'] ?? '', flags: ENT_QUOTES, encoding: 'UTF-8');
      $k = "$b|$s";
      if (in_array(needle: $b, haystack: $activeBatches, strict: true) && in_array(needle: $s, haystack: $activeSubjects, strict: true) && !isset($seen[$k])) {
        $seen[$k] = true;
        $valid[] = ['batch' => $b, 'subject' => $s];
      }
    }
    return $valid;
  }

  /**
   * @param int $wordCount
   * @return string[]
   */
  function dcrGenuinenessScore(int $wordCount): array {
    if ($wordCount >= 60) {
      return ['label' => 'Detailed', 'class' => 'bg-success-subtle text-success'];
    }
    if ($wordCount >= 25) {
      return ['label' => 'Good', 'class' => 'bg-primary-subtle text-primary'];
    }
    if ($wordCount >= 10) {
      return ['label' => 'Brief', 'class' => 'bg-secondary-subtle text-dark'];
    }
    return ['label' => 'Very Low', 'class' => 'bg-danger-subtle text-danger'];
  }

  /**
   * @param PDO $db1
   * @param mixed $currentUsercode
   * @param mixed $activeBatches
   * @param mixed $activeSubjects
   * @param PDO $db2
   * @return array
   */
  function getAssignedPairs(PDO $db1, mixed $currentUsercode, mixed $activeBatches, mixed $activeSubjects, PDO $db2): array {
    $maxAttemptsForFetchingAssignedPairs = 3;

    for ($currentAttemptForFetchingAssignedPairs = 1; $currentAttemptForFetchingAssignedPairs <= $maxAttemptsForFetchingAssignedPairs; $currentAttemptForFetchingAssignedPairs++) {
      try {
        $STMT_fetchAssignedPairs = 'SELECT faculty_batch_subject_map
                                    FROM faculty_configurations
                                    WHERE faculty_usercode = :uc
                                    LIMIT 1';

        $fetchAssignedPairs = $db1->prepare(query: $STMT_fetchAssignedPairs);
        $fetchAssignedPairs->bindValue(param: ':uc', value: $currentUsercode);
        $fetchAssignedPairs->execute();

        $pairsRow = $fetchAssignedPairs->fetch(mode: PDO::FETCH_ASSOC);
        $rawPairs = json_decode(json: $pairsRow['faculty_batch_subject_map'] ?? '[]', associative: true) ?: [];

        return dcrBuildValidPairs(raw: $rawPairs, activeBatches: $activeBatches, activeSubjects: $activeSubjects);
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_DCRS_DB_R_001,
            usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
            userRole: getUserRoleUsingUsercode(usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null),
            url: getCurrentUrl(),
            detail: 'Error fetching Faculty Assigned Batch-Subject Pairs: ' . $ex->getMessage(),
          );
          setToast(message: ERR_DCRS_DB_R_001['public_msg'], type: 'danger', errorCode: ERR_DCRS_DB_R_001['code']);
          return [];
        }
      }

      if ($currentAttemptForFetchingAssignedPairs === $maxAttemptsForFetchingAssignedPairs) {
        logAppError(
          db2: $db2,
          errorCode: ERR_DCRS_DB_R_002,
          usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
          userRole: getUserRoleUsingUsercode(usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null),
          url: getCurrentUrl(),
          detail: 'Error fetching Faculty Assigned Batch-Subject Pairs: Max retry attempts exhausted.',
        );
        setToast(message: ERR_DCRS_DB_R_002['public_msg'], type: 'danger', errorCode: ERR_DCRS_DB_R_002['code']);
        return [];
      }

      sleep(seconds: 2 ** $currentAttemptForFetchingAssignedPairs);
    }

    return []; // Defense for Return Type
  }

  /**
   * @param PDO $db2
   * @param mixed $currentUsercode
   * @param mixed $submittedBatch
   * @param mixed $submittedSubject
   * @param string $chapter
   * @param string $topic
   * @param string|null $descValue
   * @param array|int $wordCount
   * @return void
   */
  function insertDailyClassRecord(PDO $db2, mixed $currentUsercode, mixed $submittedBatch, mixed $submittedSubject, string $chapter, string $topic, ?string $descValue, array|int $wordCount): void {
    $maxAttemptsForInsertingClassRecord = 3;
    for ($currentAttemptForInsertingClassRecord = 1; $currentAttemptForInsertingClassRecord <= $maxAttemptsForInsertingClassRecord; $currentAttemptForInsertingClassRecord++) {
      try {
        $STMT_insertClassRecord = 'INSERT INTO class_records (faculty_usercode, batch_code, subject, chapter, topic, description, word_count)
                                                      VALUES (:uc, :batch, :subj, :chap, :topic, :desc, :wc)';

        $insertClassRecord = $db2->prepare(query: $STMT_insertClassRecord);
        $insertClassRecord->bindValue(param: ':uc', value: $currentUsercode);
        $insertClassRecord->bindValue(param: ':batch', value: $submittedBatch);
        $insertClassRecord->bindValue(param: ':subj', value: $submittedSubject);
        $insertClassRecord->bindValue(param: ':chap', value: $chapter);
        $insertClassRecord->bindValue(param: ':topic', value: $topic);
        $insertClassRecord->bindValue(param: ':desc', value: $descValue, type: $descValue ? PDO::PARAM_STR : PDO::PARAM_NULL);
        $insertClassRecord->bindValue(param: ':wc', value: $wordCount, type: PDO::PARAM_INT);

        $insertClassRecord->execute();

        setToast(message: 'Class record submitted successfully.', type: 'success');
        return;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_DCRS_DB_W_001,
            usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
            userRole: getUserRoleUsingUsercode(usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null),
            url: getCurrentURL(),
            detail: 'Error inserting class_record: ' . $ex->getMessage()
          );
          setToast(message: ERR_DCRS_DB_W_001['public_msg'], type: 'danger', errorCode: ERR_DCRS_DB_W_001['code']);
          return;
        }
      }

      if ($currentAttemptForInsertingClassRecord === $maxAttemptsForInsertingClassRecord) {
        logAppError(
          db2: $db2,
          errorCode: ERR_DCRS_DB_W_002,
          usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
          userRole: getUserRoleUsingUsercode(usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null),
          url: getCurrentURL(),
          detail: 'Error inserting class_record: Max retry attempts exhausted.',
        );
        setToast(message: ERR_DCRS_DB_W_002['public_msg'], type: 'danger', errorCode: ERR_DCRS_DB_W_002['code']);
        return;
      }
      sleep(seconds: 2 ** $currentAttemptForInsertingClassRecord);
    }
  }

  /**
   * @param PDO $db2
   * @param bool $isAdmin
   * @param bool $isFaculty
   * @param int $deleteId
   * @param mixed $currentUsercode
   * @return void
   */
  function deleteDailyClassRecord(PDO $db2, bool $isAdmin, bool $isFaculty, int $deleteId, mixed $currentUsercode): void {
    $STMT_deleteClassRecord = $isAdmin ? 'DELETE FROM class_records
       WHERE record_id = :id
       LIMIT 1' : 'DELETE FROM class_records
       WHERE record_id = :id
         AND faculty_usercode = :uc
       LIMIT 1';

    $maxAttemptsForDeletingClassRecord = 3;

    for ($currentAttemptForDeletingClassRecord = 1; $currentAttemptForDeletingClassRecord <= $maxAttemptsForDeletingClassRecord; $currentAttemptForDeletingClassRecord++) {
      try {
        $deleteClassRecord = $db2->prepare(query: $STMT_deleteClassRecord);
        $deleteClassRecord->bindValue(param: ':id', value: $deleteId, type: PDO::PARAM_INT);

        if ($isFaculty) {
          $deleteClassRecord->bindValue(param: ':uc', value: $currentUsercode);
        }

        $deleteClassRecord->execute();

        if ($deleteClassRecord->rowCount() > 0) {
          setToast(message: 'Record deleted successfully.', type: 'success');
        }
        else {
          setToast(message: 'Record not found or permission denied.', type: 'danger');
        }

        return;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_DCRS_DB_W_003,
            usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
            userRole: getUserRoleUsingUsercode(usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null),
            url: getCurrentURL(),
            detail: 'Error deleting class_record: ' . $ex->getMessage()
          );
          setToast(message: ERR_DCRS_DB_W_003['public_msg'], type: 'danger', errorCode: ERR_DCRS_DB_W_003['code']);
          return;
        }
      }

      if ($currentAttemptForDeletingClassRecord === $maxAttemptsForDeletingClassRecord) {
        logAppError(
          db2: $db2,
          errorCode: ERR_DCRS_DB_W_004,
          usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
          userRole: getUserRoleUsingUsercode(usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null),
          url: getCurrentURL(),
          detail: 'Error deleting class_record: Max retry attempts exhausted.',
        );
        setToast(message: ERR_DCRS_DB_W_004['public_msg'], type: 'danger', errorCode: ERR_DCRS_DB_W_004['code']);
        return;
      }

      sleep(seconds: 2 ** $currentAttemptForDeletingClassRecord);
    }
  }

  /**
   * @param PDO $db2
   * @param string $payFacUc
   * @param string $payFrom
   * @param string $payTo
   * @param mixed $payNotes
   * @param mixed $currentUsercode
   * @return void
   */
  function markClassRecordsAsPaid(PDO $db2, string $payFacUc, string $payFrom, string $payTo, mixed $payNotes, mixed $currentUsercode): void {
    $maxAttemptsForMarkingClassRecordsAsPaid = 3;

    for ($currentAttemptForMarkingClassRecordsAsPaid = 1; $currentAttemptForMarkingClassRecordsAsPaid <= $maxAttemptsForMarkingClassRecordsAsPaid; $currentAttemptForMarkingClassRecordsAsPaid++) {
      try {
        $STMT_fetchClassRecords = 'SELECT record_id
                                 FROM class_records
                                 WHERE faculty_usercode = :uc
                                   AND DATE(record_timestamp) BETWEEN :from AND :to
                                   AND payment_ref IS NULL';

        $fetchClassRecords = $db2->prepare(query: $STMT_fetchClassRecords);
        $fetchClassRecords->bindValue(param: ':uc', value: $payFacUc);
        $fetchClassRecords->bindValue(param: ':from', value: $payFrom);
        $fetchClassRecords->bindValue(param: ':to', value: $payTo);
        $fetchClassRecords->execute();

        $fetchedClassRecords = $fetchClassRecords->fetchAll(mode: PDO::FETCH_COLUMN) ?: [];

        if (empty($fetchedClassRecords)) {
          setToast(message: 'No unpaid records found for this period.', type: 'danger');
          return;
        }

        try {
          $payReference = 'PAY' . date(format: 'ymd') . strtoupper(string: substr(string: bin2hex(string: random_bytes(length: 4)), offset: 0, length: 7));

          $placeholders = implode(separator: ',', array: array_fill(start_index: 0, count: count(value: $fetchedClassRecords), value: '?'));

          $db2->beginTransaction();

          $STMT_updateClassRecordsPaymentHistory = "UPDATE class_records
                                                  SET payment_ref = ?
                                                  WHERE record_id IN ($placeholders)
                                                    AND payment_ref IS NULL";
          $updateClassRecordsPaymentHistory = $db2->prepare(query: $STMT_updateClassRecordsPaymentHistory);
          $updateClassRecordsPaymentHistory->execute([$payReference, ...$fetchedClassRecords]);

          $STMT_insertClassRecordsPaymentHistory = 'INSERT INTO class_record_payments (
                                                    payment_ref,
                                                    faculty_usercode,
                                                    paid_by_usercode,
                                                    period_from,
                                                    period_to,
                                                    record_count,
                                                    notes
                                                  )
                                                  VALUES (?, ?, ?, ?, ?, ?, ?)';

          $insertClassRecordsPaymentHistory = $db2->prepare(query: $STMT_insertClassRecordsPaymentHistory);
          $insertClassRecordsPaymentHistory->execute([$payReference, $payFacUc, $currentUsercode, $payFrom, $payTo, count(value: $fetchedClassRecords), $payNotes ?: null]);

          $db2->commit();

          setToast(message: count(value: $fetchedClassRecords) . ' record(s) marked as paid. Ref: ' . $payReference, type: 'success');
          return;
        }
        catch (Exception $ex) {
          if ($db2->inTransaction()) $db2->rollBack();
          logAppError(
            db2: $db2,
            errorCode: ERR_DCRS_SV_001,
            usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
            userRole: getUserRoleUsingUsercode(usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null),
            url: getCurrentURL(),
            detail: 'Error generating Payment Reference Code: ' . $ex->getMessage()
          );
          return;
        }
      }
      catch (PDOException $ex) {
        if ($db2->inTransaction()) $db2->rollBack();

        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_DCRS_DB_T_001,
            usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
            userRole: getUserRoleUsingUsercode(usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null),
            url: getCurrentURL(),
            detail: 'Error marking paid: ' . $ex->getMessage()
          );
          setToast(message: ERR_DCRS_DB_T_001['public_msg'], type: 'danger', errorCode: ERR_DCRS_DB_T_001['code']);
          return;
        }
      }

      if ($currentAttemptForMarkingClassRecordsAsPaid === $maxAttemptsForMarkingClassRecordsAsPaid) {
        logAppError(
          db2: $db2,
          errorCode: ERR_DCRS_DB_T_002,
          usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
          userRole: getUserRoleUsingUsercode(usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null),
          url: getCurrentURL(),
          detail: 'Error marking paid: Max retry attempts exhausted.'
        );
        setToast(message: ERR_DCRS_DB_T_002['public_msg'], type: 'danger', errorCode: ERR_DCRS_DB_T_002['code']);
        return;
      }

      sleep(seconds: 2 ** $currentAttemptForMarkingClassRecordsAsPaid);
    }
  }

  /**
   * @param PDO $db2
   * @param mixed $currentUsercode
   * @return array
   */
  function fetchFacultyClassRecords(PDO $db2, mixed $currentUsercode): array {
    $maxAttemptsForFetchingFacultyClassRecords = 3;

    for ($currentAttemptForFetchingFacultyClassRecords = 1;
      $currentAttemptForFetchingFacultyClassRecords <= $maxAttemptsForFetchingFacultyClassRecords;
      $currentAttemptForFetchingFacultyClassRecords++) {
      try {
        $STMT_fetchFacultyClassRecords = 'SELECT *
                                       FROM class_records
                                       WHERE faculty_usercode = :uc
                                       ORDER BY record_timestamp DESC
                                       LIMIT 500';

        $fetchFacultyClassRecords = $db2->prepare(query: $STMT_fetchFacultyClassRecords);
        $fetchFacultyClassRecords->bindValue(param: ':uc', value: $currentUsercode);
        $fetchFacultyClassRecords->execute();

        return $fetchFacultyClassRecords->fetchAll(mode: PDO::FETCH_ASSOC) ?: [];
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_DCRS_DB_R_003,
            usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
            userRole: getUserRoleUsingUsercode(usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null),
            url: getCurrentURL(),
            detail: 'Error fetching Faculty Class Records: ' . $ex->getMessage()
          );
          setToast(message: ERR_DCRS_DB_R_003['public_msg'], type: 'danger', errorCode: ERR_DCRS_DB_R_003['code']);
          return [];
        }
      }

      if ($currentAttemptForFetchingFacultyClassRecords === $maxAttemptsForFetchingFacultyClassRecords) {
        logAppError(
          db2: $db2,
          errorCode: ERR_DCRS_DB_R_004,
          usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
          userRole: getUserRoleUsingUsercode(usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null),
          url: getCurrentURL(),
          detail: 'Error fetching Faculty Class Records: Max retry attempts exhausted.'
        );
        setToast(message: ERR_DCRS_DB_R_004['public_msg'], type: 'danger', errorCode: ERR_DCRS_DB_R_004['code']);
        return [];
      }

      sleep(seconds: 2 ** $currentAttemptForFetchingFacultyClassRecords);
    }

    return [];
  }

  /**
   * @param PDO $db2
   * @param mixed $currentUsercode
   * @param array $facultyDCRStats
   * @return array
   */
  function fetchFacultyDCRStats(PDO $db2, mixed $currentUsercode, array $facultyDCRStats): array {
    $maxAttemptsForFetchingFacultyDCRStats = 3;

    for ($currentAttemptForFetchingFacultyDCRStats = 1;
      $currentAttemptForFetchingFacultyDCRStats <= $maxAttemptsForFetchingFacultyDCRStats;
      $currentAttemptForFetchingFacultyDCRStats++) {
      try {
        $STMT_fetchFacultyDCRStats = 'SELECT COUNT(*)                        AS total_classes,
                                           COUNT(DISTINCT batch_code)             AS active_batches,
                                           COUNT(DISTINCT chapter)                AS total_chapters,
                                           COUNT(DISTINCT DATE(record_timestamp)) AS teaching_days
                                    FROM class_records
                                    WHERE faculty_usercode = :uc';

        $fetchFacultyDCRStats = $db2->prepare(query: $STMT_fetchFacultyDCRStats);
        $fetchFacultyDCRStats->bindValue(param: ':uc', value: $currentUsercode);
        $fetchFacultyDCRStats->execute();

        return $fetchFacultyDCRStats->fetch(mode: PDO::FETCH_ASSOC) ?: $facultyDCRStats;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_DCRS_DB_R_005,
            usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
            userRole: getUserRoleUsingUsercode(usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null),
            url: getCurrentURL(),
            detail: 'Error fetching Faculty DCR Stats: ' . $ex->getMessage()
          );
          setToast(message: ERR_DCRS_DB_R_005['public_msg'], type: 'danger', errorCode: ERR_DCRS_DB_R_005['code']);
          return $facultyDCRStats;
        }
      }

      if ($currentAttemptForFetchingFacultyDCRStats === $maxAttemptsForFetchingFacultyDCRStats) {
        logAppError(
          db2: $db2,
          errorCode: ERR_DCRS_DB_R_006,
          usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
          userRole: getUserRoleUsingUsercode(usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null),
          url: getCurrentURL(),
          detail: 'Error fetching Faculty DCR Stats: Max retry attempts exhausted.'
        );
        setToast(message: ERR_DCRS_DB_R_006['public_msg'], type: 'danger', errorCode: ERR_DCRS_DB_R_006['code']);
        return $facultyDCRStats;
      }

      sleep(seconds: 2 ** $currentAttemptForFetchingFacultyDCRStats);
    }

    return $facultyDCRStats;
  }

  /**
   * Fetch faculty usercodes mapped to faculty names.
   *
   * @param PDO $db1
   * @param PDO $db2
   * @return array
   */
  function fetchFacultyNameMap(PDO $db1, PDO $db2): array {
    $maxAttemptsForFetchingFacultyNameMap = 3;

    for ($currentAttemptForFetchingFacultyNameMap = 1;
      $currentAttemptForFetchingFacultyNameMap <= $maxAttemptsForFetchingFacultyNameMap;
      $currentAttemptForFetchingFacultyNameMap++) {
      try {
        $STMT_fetchFacultyNameMap = 'SELECT faculty_usercode, faculty_name
                                   FROM faculty_details';

        $fetchFacultyNameMap = $db1->query(query: $STMT_fetchFacultyNameMap);

        $facultyNameMap = [];
        foreach ($fetchFacultyNameMap->fetchAll(mode: PDO::FETCH_ASSOC) as $row) {
          $facultyNameMap[$row['faculty_usercode']] = $row['faculty_name'];
        }

        return $facultyNameMap;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_DCRS_DB_R_007,
            usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
            userRole: getUserRoleUsingUsercode(usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null),
            url: getCurrentURL(),
            detail: 'Error fetching Faculty User Details: ' . $ex->getMessage()
          );
          setToast(message: ERR_DCRS_DB_R_007['public_msg'], type: 'danger', errorCode: ERR_DCRS_DB_R_007['code']);
          return [];
        }
      }

      if ($currentAttemptForFetchingFacultyNameMap === $maxAttemptsForFetchingFacultyNameMap) {
        logAppError(
          db2: $db2,
          errorCode: ERR_DCRS_DB_R_008,
          usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
          userRole: getUserRoleUsingUsercode(usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null),
          url: getCurrentURL(),
          detail: 'Error fetching Faculty User Details: Max retry attempts exhausted.'
        );
        setToast(message: ERR_DCRS_DB_R_008['public_msg'], type: 'danger', errorCode: ERR_DCRS_DB_R_008['code']);
        return [];
      }

      sleep(seconds: 2 ** $currentAttemptForFetchingFacultyNameMap);
    }

    return [];
  }

  /**
   * Fetch all class records for admin review.
   *
   * @param PDO $db2
   * @return array
   */
  function fetchAllClassRecords(PDO $db2): array {
    $maxAttemptsForFetchingAllClassRecords = 3;

    for ($currentAttemptForFetchingAllClassRecords = 1;
      $currentAttemptForFetchingAllClassRecords <= $maxAttemptsForFetchingAllClassRecords;
      $currentAttemptForFetchingAllClassRecords++) {
      try {
        $STMT_fetchAllClassRecords = 'SELECT *
                                    FROM class_records
                                    ORDER BY record_timestamp DESC
                                    LIMIT 2000';

        $fetchAllClassRecords = $db2->query(query: $STMT_fetchAllClassRecords);

        return $fetchAllClassRecords->fetchAll(mode: PDO::FETCH_ASSOC) ?: [];
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_DCRS_DB_R_009,
            usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
            userRole: getUserRoleUsingUsercode(usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null),
            url: getCurrentURL(),
            detail: 'Error fetching Class Records: ' . $ex->getMessage()
          );
          setToast(message: ERR_DCRS_DB_R_009['public_msg'], type: 'danger', errorCode: ERR_DCRS_DB_R_009['code']);
          return [];
        }
      }

      if ($currentAttemptForFetchingAllClassRecords === $maxAttemptsForFetchingAllClassRecords) {
        logAppError(
          db2: $db2,
          errorCode: ERR_DCRS_DB_R_010,
          usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
          userRole: getUserRoleUsingUsercode(usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null),
          url: getCurrentURL(),
          detail: 'Error fetching Class Records: Max retry attempts exhausted.'
        );
        setToast(message: ERR_DCRS_DB_R_010['public_msg'], type: 'danger', errorCode: ERR_DCRS_DB_R_010['code']);
          return [];
      }

      sleep(seconds: 2 ** $currentAttemptForFetchingAllClassRecords);
    }

    return []; // Defense for Return Type
  }

  /**
   * Fetch payment preview records for a faculty date range.
   *
   * @param PDO $db2
   * @param string $paymentPreviewFaculty
   * @param string $paymentPreviewFrom
   * @param string $paymentPreviewTo
   * @return array
   */
  function fetchPaymentPreviewRecords(PDO $db2, string $paymentPreviewFaculty, string $paymentPreviewFrom, string $paymentPreviewTo): array {
    $maxAttemptsForFetchingPaymentPreviewRecords = 3;

    for ($currentAttemptForFetchingPaymentPreviewRecords = 1;
      $currentAttemptForFetchingPaymentPreviewRecords <= $maxAttemptsForFetchingPaymentPreviewRecords;
      $currentAttemptForFetchingPaymentPreviewRecords++) {
      try {
        $STMT_fetchPaymentPreviewRecords = "SELECT record_id, batch_code, subject, chapter, topic, word_count, payment_ref, DATE_FORMAT(record_timestamp, '%d %b %Y, %h:%i %p') AS ts_display
                    FROM class_records
                    WHERE faculty_usercode = :uc
                    AND DATE(record_timestamp) BETWEEN :from AND :to
                    ORDER BY record_timestamp";

        $fetchPaymentPreviewRecords = $db2->prepare(query: $STMT_fetchPaymentPreviewRecords);
        $fetchPaymentPreviewRecords->bindValue(param: ':uc', value: $paymentPreviewFaculty);
        $fetchPaymentPreviewRecords->bindValue(param: ':from', value: $paymentPreviewFrom);
        $fetchPaymentPreviewRecords->bindValue(param: ':to', value: $paymentPreviewTo);
        $fetchPaymentPreviewRecords->execute();

        return $fetchPaymentPreviewRecords->fetchAll(mode: PDO::FETCH_ASSOC) ?: [];
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_DCRS_DB_R_011,
            usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
            userRole: getUserRoleUsingUsercode(usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null),
            url: getCurrentURL(),
            detail: 'Error fetching Payment Preview: ' . $ex->getMessage()
          );
          setToast(message: ERR_DCRS_DB_R_011['public_msg'], type: 'danger', errorCode: ERR_DCRS_DB_R_011['code']);
          return [];
        }
      }

      if ($currentAttemptForFetchingPaymentPreviewRecords === $maxAttemptsForFetchingPaymentPreviewRecords) {
        logAppError(
          db2: $db2,
          errorCode: ERR_DCRS_DB_R_012,
          usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
          userRole: getUserRoleUsingUsercode(usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null),
          url: getCurrentURL(),
          detail: 'Error fetching Payment Preview: Max retry attempts exhausted.'
        );
        setToast(message: ERR_DCRS_DB_R_012['public_msg'], type: 'danger', errorCode: ERR_DCRS_DB_R_012['code']);
        return [];
      }

      sleep(seconds: 2 ** $currentAttemptForFetchingPaymentPreviewRecords);
    }

    return [];
  }
