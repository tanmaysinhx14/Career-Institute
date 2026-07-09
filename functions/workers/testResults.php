<?php /** @noinspection SqlCaseVsIf */
  function trAcademicYearBounds(int $academicYearStart): array {
    return [$academicYearStart . '-04-01', ($academicYearStart + 1) . '-03-31'];
  }

  /**
   * @param PDO $db2
   * @param string $batchCode
   * @return void
   */
  function invalidateBatchRankCache(PDO $db2, string $batchCode): void {
    $maxRetriesForInvalidatingBatchRankCache = 3;
    for ($currentAttemptForInvalidatingBatchRankCache = 1;
         $currentAttemptForInvalidatingBatchRankCache <= $maxRetriesForInvalidatingBatchRankCache;
         $currentAttemptForInvalidatingBatchRankCache++) {
      try {
        $invalidateBatchRankCache = $db2->prepare(
          query: 'DELETE FROM class_rank_cache 
                  WHERE batch_code = :b'
        );
        $invalidateBatchRankCache->bindValue(param: ':b', value: $batchCode);
        $invalidateBatchRankCache->execute();
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_TSTR_DB_W_001,
            usercode: $_SESSION['usercode'] ?? null,
            userRole: $_SESSION['role'] ?? null,
            url: getCurrentURL(),
            detail: 'Error invalidating batch rank cache: ' . $ex->getMessage()
          );
          setToast(message: ERR_TSTR_DB_W_001['public_msg'], type: 'danger', errorCode: ERR_TSTR_DB_W_001['code']);
          return;
        }
      }
      if ($currentAttemptForInvalidatingBatchRankCache === $maxRetriesForInvalidatingBatchRankCache) {
        logAppError(
          db2: $db2,
          errorCode: ERR_TSTR_DB_W_002,
          usercode: $_SESSION['usercode'] ?? null,
          userRole: $_SESSION['role'] ?? null,
          url: getCurrentURL(),
          detail: 'Error invalidating batch rank cache: Max retry attempts exhausted.'
        );
        setToast(message: ERR_TSTR_DB_W_002['public_msg'], type: 'danger', errorCode: ERR_TSTR_DB_W_002['code']);
        return;
      }
      sleep(seconds: 2 ** $currentAttemptForInvalidatingBatchRankCache);
    }
  }

  /**
   * @param PDO $db2
   * @param string $batchCode
   * @param int $academicYearStart
   * @param float $minAttendanceRatio
   * @return array
   */
  function computeBatchRankTable(PDO $db2, string $batchCode, int $academicYearStart, float $minAttendanceRatio = 0.5): array {
    [$start, $end] = trAcademicYearBounds(academicYearStart: $academicYearStart);

    $maxRetriesForComputingBatchRankTable = 3;
    for ($currentAttemptForComputingBatchRankTable = 1;
      $currentAttemptForComputingBatchRankTable <= $maxRetriesForComputingBatchRankTable;
      $currentAttemptForComputingBatchRankTable++) {
      try {
        $computeBatchRankTable = $db2->prepare(
          query: "SELECT ts.student_usercode,
                         AVG(COALESCE(ts.marks_obtained, 0) / td.full_marks * 100) AS avg_pct,
                         COUNT(*) AS total_tests,
                         SUM(CASE WHEN ts.status = 'present' THEN 1 ELSE 0 END) AS attempted_tests
                 FROM test_scores ts
                 JOIN test_definitions td ON td.test_id = ts.test_id
                 WHERE td.batch_code = :batch
                   AND td.test_date BETWEEN :start AND :end
                 GROUP BY ts.student_usercode
                 ORDER BY avg_pct DESC"
        );
        $computeBatchRankTable->bindValue(param: ':batch', value: $batchCode);
        $computeBatchRankTable->bindValue(param: ':start', value: $start);
        $computeBatchRankTable->bindValue(param: ':end', value: $end);
        $computeBatchRankTable->execute();
        $rows = $computeBatchRankTable->fetchAll(mode: PDO::FETCH_ASSOC) ?: [];

        // Split into eligible (met minimum attendance) and ineligible pools.
        // Ineligible students are ranked below all eligible ones, ordered
        // among themselves by the same pct — visible but not competitive.
        $eligible = [];
        $ineligible = [];
        foreach ($rows as $row) {
          $ratio = $row['total_tests'] > 0 ? $row['attempted_tests'] / $row['total_tests'] : 0;
          if ($ratio >= $minAttendanceRatio) {
            $eligible[] = $row;
          } else {
            $ineligible[] = $row;
          }
        }

        $ranked = [];
        foreach ([$eligible, $ineligible] as $pool) {
          $rank = 0;
          $lastPct = null;
          $position = count(value: $ranked);
          foreach ($pool as $row) {
            $position++;
            $pct = round(num: (float)$row['avg_pct'], precision: 2);
            if ($pct !== $lastPct) {
              $rank = $position;
              $lastPct = $pct;
            }
            $ranked[$row['student_usercode']] = [
              'avg_pct' => $pct,
              'rank' => $rank,
              'attempted_tests' => (int)$row['attempted_tests'],
              'total_tests' => (int)$row['total_tests'],
              'eligible' => $pool === $eligible,
            ];
          }
        }

        return $ranked;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_TSTR_DB_R_001,
            usercode: $_SESSION['usercode'] ?? null,
            userRole: $_SESSION['role'] ?? null,
            url: getCurrentURL(),
            detail: 'Error computing rank table: ' . $ex->getMessage()
          );
          setToast(message: ERR_TSTR_DB_R_001['public_msg'], type: 'danger', errorCode: ERR_TSTR_DB_R_001['code']);
          return [];
        }
      }
      if ($currentAttemptForComputingBatchRankTable === $maxRetriesForComputingBatchRankTable) {
        logAppError(
          db2: $db2,
          errorCode: ERR_TSTR_DB_R_002,
          usercode: $_SESSION['usercode'] ?? null,
          userRole: $_SESSION['role'] ?? null,
          url: getCurrentURL(),
          detail: 'Error computing rank table: Max retry attempts exhausted.'
        );
        setToast(message: ERR_TSTR_DB_R_002['public_msg'], type: 'danger', errorCode: ERR_TSTR_DB_R_002['code']);
        return [];
      }
      sleep(seconds: 2 ** $currentAttemptForComputingBatchRankTable);
    }
    return []; // Defense for Return Type
  }

  /**
   * @param PDO $db2
   * @param string $adminUsercode
   * @param string $batchCode
   * @param string $subject
   * @param string $chapter
   * @param int $fullMarks
   * @param string $testDate
   * @param array $scores
   * @param array $allRosterUsercodes
   * @return void
   */
  function insertTestRecord(PDO $db2, string $adminUsercode, string $batchCode, string $subject, string $chapter, int $fullMarks, string $testDate, array $scores, array $allRosterUsercodes): void {
    $maxRetriesForInsertingTestRecord = 3;
    for ($currentAttemptForInsertingTestRecord = 1;
         $currentAttemptForInsertingTestRecord <= $maxRetriesForInsertingTestRecord;
         $currentAttemptForInsertingTestRecord++) {
      try {
        $db2->beginTransaction();

        $insertTestDefinition = $db2->prepare(
          query: 'INSERT INTO test_definitions (admin_usercode, batch_code, subject, chapter, full_marks, test_date)
                  VALUES (:uc, :batch, :subj, :chap, :full, :date)');
        $insertTestDefinition->bindValue(param: ':uc', value: $adminUsercode);
        $insertTestDefinition->bindValue(param: ':batch', value: $batchCode);
        $insertTestDefinition->bindValue(param: ':subj', value: $subject);
        $insertTestDefinition->bindValue(param: ':chap', value: $chapter);
        $insertTestDefinition->bindValue(param: ':full', value: $fullMarks, type: PDO::PARAM_INT);
        $insertTestDefinition->bindValue(param: ':date', value: $testDate);
        $insertTestDefinition->execute();

        $testId = (int)$db2->lastInsertId();

        $insertTestScore = $db2->prepare(
          query: 'INSERT INTO test_scores (test_id, student_usercode, marks_obtained, status) 
                                   VALUES (:tid, :uc, :marks, :status)'
        );

        foreach ($allRosterUsercodes as $studentUsercode) {
          $hasMark = array_key_exists(key: $studentUsercode, array: $scores);
          $insertTestScore->bindValue(param: ':tid', value: $testId, type: PDO::PARAM_INT);
          $insertTestScore->bindValue(param: ':uc', value: $studentUsercode);
          $insertTestScore->bindValue(param: ':marks', value: $hasMark ? min((float)$scores[$studentUsercode], (float)$fullMarks) : null, type: $hasMark ? PDO::PARAM_STR : PDO::PARAM_NULL);
          $insertTestScore->bindValue(param: ':status', value: $hasMark ? 'present' : 'absent');
          $insertTestScore->execute();
        }

        $db2->commit();
        invalidateBatchRankCache(db2: $db2, batchCode: $batchCode);
        setToast(message: 'Test record created successfully.', type: 'success');
        return;
      }
      catch (PDOException $ex) {
        if ($db2->inTransaction())
          $db2->rollBack();

        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_TSTR_DB_T_001,
            usercode: $adminUsercode,
            userRole: 'admin',
            url: getCurrentURL(),
            detail: 'Error creating test record: ' . $ex->getMessage()
          );
          setToast(message: ERR_TSTR_DB_T_001['public_msg'], type: 'danger', errorCode: ERR_TSTR_DB_T_001['code']);
          return;
        }
      }
      if ($currentAttemptForInsertingTestRecord === $maxRetriesForInsertingTestRecord) {
        logAppError(
          db2: $db2,
          errorCode: ERR_TSTR_DB_T_002,
          usercode: $adminUsercode,
          userRole: 'admin',
          url: getCurrentURL(),
          detail: 'Error creating test record: Max retry attempts exhausted.'
        );
        setToast(message: ERR_TSTR_DB_T_002['public_msg'], type: 'danger', errorCode: ERR_TSTR_DB_T_002['code']);
        return;
      }
      sleep(seconds: 2 ** $currentAttemptForInsertingTestRecord);
    }
  }

  /**
   * @param PDO $db2
   * @param int $testId
   * @param string $batchCode
   * @param string $chapter
   * @param int $fullMarks
   * @param string $testDate
   * @param array $scores
   * @param array $allRosterUsercodes
   * @return void
   */
  function updateTestRecord(PDO $db2, int $testId, string $batchCode, string $chapter, int $fullMarks, string $testDate, array $scores, array $allRosterUsercodes): void {
    $maxRetriesForUpdatingTestRecord = 3;
    for ($currentAttemptForUpdatingTestRecord = 1;
         $currentAttemptForUpdatingTestRecord <= $maxRetriesForUpdatingTestRecord;
         $currentAttemptForUpdatingTestRecord++) {
      try {
        $db2->beginTransaction();

        $updateTestDefinition = $db2->prepare(
          query: 'UPDATE test_definitions 
                  SET chapter = :chap, full_marks = :full, test_date = :date 
                  WHERE test_id = :id 
                    AND batch_code = :b
                  LIMIT 1'
        );
        $updateTestDefinition->bindValue(param: ':chap', value: $chapter);
        $updateTestDefinition->bindValue(param: ':full', value: $fullMarks, type: PDO::PARAM_INT);
        $updateTestDefinition->bindValue(param: ':date', value: $testDate);
        $updateTestDefinition->bindValue(param: ':id', value: $testId, type: PDO::PARAM_INT);
        $updateTestDefinition->bindValue(param: ':b', value: $batchCode);
        $updateTestDefinition->execute();

        $updateTestScore = $db2->prepare(
          query: 'UPDATE test_scores 
                  SET marks_obtained = :marks, status = :status 
                  WHERE test_id = :tid 
                    AND student_usercode = :uc 
                  LIMIT 1'
        );

        foreach ($allRosterUsercodes as $studentUsercode) {
          $hasMark = array_key_exists(key: $studentUsercode, array: $scores);
          $updateTestScore->bindValue(param: ':marks', value: $hasMark ? min((float)$scores[$studentUsercode], (float)$fullMarks) : null, type: $hasMark ? PDO::PARAM_STR : PDO::PARAM_NULL);
          $updateTestScore->bindValue(param: ':status', value: $hasMark ? 'present' : 'absent');
          $updateTestScore->bindValue(param: ':tid', value: $testId, type: PDO::PARAM_INT);
          $updateTestScore->bindValue(param: ':uc', value: $studentUsercode);
          $updateTestScore->execute();
        }

        $db2->commit();
        invalidateBatchRankCache(db2: $db2, batchCode: $batchCode);
        setToast(message: 'Test updated successfully.', type: 'success');
        return;
      }
      catch (PDOException $ex) {
        if ($db2->inTransaction())
          $db2->rollBack();

        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_TSTR_DB_T_003,
            usercode: $_SESSION['usercode'],
            userRole: 'admin',
            url: getCurrentURL(),
            detail: 'Error updating test: ' . $ex->getMessage()
          );
          setToast(message: ERR_TSTR_DB_T_003['public_msg'], type: 'danger', errorCode: ERR_TSTR_DB_T_003['code']);
          return;
        }
      }
      if ($currentAttemptForUpdatingTestRecord === $maxRetriesForUpdatingTestRecord) {
        logAppError(
          db2: $db2,
          errorCode: ERR_TSTR_DB_T_004,
          usercode: $_SESSION['usercode'],
          userRole: 'admin',
          url: getCurrentURL(),
          detail: 'Error updating test: Max retry attempts exhausted.'
        );
        setToast(message: ERR_TSTR_DB_T_004['public_msg'], type: 'danger', errorCode: ERR_TSTR_DB_T_004['code']);
        return;
      }
      sleep(seconds: 2 ** $currentAttemptForUpdatingTestRecord);
    }
  }

  /**
   * @param PDO $db2
   * @param int $testId
   * @param string $batchCode
   * @return void
   */
  function deleteTestDefinition(PDO $db2, int $testId, string $batchCode): void {
    $maxRetriesForDeletingTestDefinition = 3;
    for ($currentAttemptForDeletingTestDefinition = 1;
      $currentAttemptForDeletingTestDefinition <= $maxRetriesForDeletingTestDefinition;
      $currentAttemptForDeletingTestDefinition++) {
      try {
        // ON DELETE CASCADE on test_scores handles child rows.
        $deleteTestDefinitions = $db2->prepare(
          query: 'DELETE FROM test_definitions 
                  WHERE test_id = :id 
                    AND batch_code = :b
                  LIMIT 1');
        $deleteTestDefinitions->bindValue(param: ':id', value: $testId, type: PDO::PARAM_INT);
        $deleteTestDefinitions->bindValue(param: ':b', value: $batchCode);
        $deleteTestDefinitions->execute();

        if ($deleteTestDefinitions->rowCount() > 0) {
          invalidateBatchRankCache(db2: $db2, batchCode: $batchCode);
          setToast(message: 'Test record deleted successfully.', type: 'success');
        }
        else {
          setToast(message: 'Record not found.', type: 'danger');
        }
        return;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_TSTR_DB_W_003,
            usercode: $_SESSION['usercode'] ?? null,
            userRole: $_SESSION['role'] ?? null,
            url: getCurrentURL(),
            detail: 'Error deleting test definition: ' . $ex->getMessage()
          );
          setToast(message: ERR_TSTR_DB_W_003['public_msg'], type: 'danger', errorCode: ERR_TSTR_DB_W_003['code']);
          return;
        }
      }
      if ($currentAttemptForDeletingTestDefinition === $maxRetriesForDeletingTestDefinition) {
        logAppError(
          db2: $db2,
          errorCode: ERR_TSTR_DB_W_004,
          usercode: $_SESSION['usercode'] ?? null,
          userRole: $_SESSION['role'] ?? null,
          url: getCurrentURL(),
          detail: 'Error deleting test definition: Max retry attempts exhausted.'
        );
        setToast(message: ERR_TSTR_DB_W_004['public_msg'], type: 'danger', errorCode: ERR_TSTR_DB_W_004['code']);
        return;
      }
      sleep(seconds: 2 ** $currentAttemptForDeletingTestDefinition);
    }
  }

  /**
   * @param PDO $db2
   * @param string $batchCode
   * @param string $subject
   * @return array
   */
  function fetchTestsForBatch(PDO $db2, string $batchCode, string $subject = ''): array {
    $maxRetriesForFetchingTestsForBatch = 3;
    for ($currentAttemptForFetchingTestsForBatch = 1;
      $currentAttemptForFetchingTestsForBatch <= $maxRetriesForFetchingTestsForBatch;
      $currentAttemptForFetchingTestsForBatch++) {
      try {
        $STMT_fetchTestsForBatch = 'SELECT td.test_id, td.admin_usercode, td.batch_code, td.subject, td.chapter, td.full_marks, td.test_date, td.created_timestamp
                                    FROM test_definitions td
                                    WHERE td.batch_code = :batch';
        if ($subject !== '') {
          $STMT_fetchTestsForBatch .= ' AND td.subject = :subject';
        }
        $STMT_fetchTestsForBatch .= ' ORDER BY td.test_date DESC';

        $fetchTestsForBatch = $db2->prepare(query: $STMT_fetchTestsForBatch);
        $fetchTestsForBatch->bindValue(param: ':batch', value: $batchCode);
        if ($subject !== '') {
          $fetchTestsForBatch->bindValue(param: ':subject', value: $subject);
        }
        $fetchTestsForBatch->execute();
        return $fetchTestsForBatch->fetchAll(mode: PDO::FETCH_ASSOC) ?: [];
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_TSTR_DB_R_003,
            usercode: $_SESSION['usercode'] ?? null,
            userRole: $_SESSION['role'] ?? null,
            url: getCurrentURL(),
            detail: 'Error fetching batch test definitions: ' . $ex->getMessage()
          );
          setToast(message: ERR_TSTR_DB_R_003['public_msg'], type: 'danger', errorCode: ERR_TSTR_DB_R_003['code']);
          return [];
        }
      }
      if ($currentAttemptForFetchingTestsForBatch === $maxRetriesForFetchingTestsForBatch) {
        logAppError(
          db2: $db2,
          errorCode: ERR_TSTR_DB_R_004,
          usercode: $_SESSION['usercode'] ?? null,
          userRole: $_SESSION['role'] ?? null,
          url: getCurrentURL(),
          detail: 'Error fetching batch test definitions: Max retry attempts exhausted.'
        );
        setToast(message: ERR_TSTR_DB_R_004['public_msg'], type: 'danger', errorCode: ERR_TSTR_DB_R_004['code']);
        return [];
      }
      sleep(seconds: 2 ** $currentAttemptForFetchingTestsForBatch);
    }
    return []; // Defense for Return Type
  }

  /**
   * @param PDO $db2
   * @param array $testIds
   * @return array
   */
  function fetchScoresForTests(PDO $db2, array $testIds): array {
    if (empty($testIds)) return [];

    $maxRetriesForFetchingScoresForTests = 3;
    for ($currentAttemptForFetchingScoresForTests = 1;
      $currentAttemptForFetchingScoresForTests <= $maxRetriesForFetchingScoresForTests;
      $currentAttemptForFetchingScoresForTests++) {
      try {
        $placeholders = implode(separator: ',', array: array_fill(start_index: 0, count: count(value: $testIds), value: '?'));
        $fetchScoresForTests = $db2->prepare(
          query: "SELECT test_id, student_usercode, marks_obtained 
                  FROM test_scores 
                  WHERE test_id 
                    IN ($placeholders)"
        );
        $fetchScoresForTests->execute(params: array_values(array: $testIds));

        $out = [];
        foreach ($fetchScoresForTests->fetchAll(mode: PDO::FETCH_ASSOC) as $row) {
          $out[(int)$row['test_id']][$row['student_usercode']] = $row['marks_obtained'] !== null ? (float)$row['marks_obtained'] : null;
        }
        return $out;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_TSTR_DB_R_005,
            usercode: $_SESSION['usercode'] ?? null,
            userRole: $_SESSION['role'] ?? null,
            url: getCurrentURL(),
            detail: 'Error fetching batch test scores: ' . $ex->getMessage()
          );
          setToast(message: ERR_TSTR_DB_R_005['public_msg'], type: 'danger', errorCode: ERR_TSTR_DB_R_005['code']);
          return [];
        }
      }
      if ($currentAttemptForFetchingScoresForTests === $maxRetriesForFetchingScoresForTests) {
        logAppError(
          db2: $db2,
          errorCode: ERR_TSTR_DB_R_006,
          usercode: $_SESSION['usercode'] ?? null,
          userRole: $_SESSION['role'] ?? null,
          url: getCurrentURL(),
          detail: 'Error fetching batch test scores: Max retry attempts exhausted.'
        );
        setToast(message: ERR_TSTR_DB_R_006['public_msg'], type: 'danger', errorCode: ERR_TSTR_DB_R_006['code']);
        return [];
      }
      sleep(seconds: 2 ** $currentAttemptForFetchingScoresForTests);
    }
    return []; // Defense for Return Type
  }

  /**
   * @param PDO $db1
   * @param string $currentUsercode
   * @param array $activeBatches
   * @param PDO $db2
   * @return array
   */
  function getFacultyTaughtBatches(PDO $db1, string $currentUsercode, array $activeBatches, PDO $db2): array {
    $maxRetriesForFetchingFacultyTaughtBatches = 3;
    for ($currentAttemptForFetchingFacultyTaughtBatches = 1;
      $currentAttemptForFetchingFacultyTaughtBatches <= $maxRetriesForFetchingFacultyTaughtBatches;
      $currentAttemptForFetchingFacultyTaughtBatches++) {
      try {
        $fetchFacultyTaughtBatches = $db1->prepare(
          query: 'SELECT faculty_batch_subject_map 
                  FROM faculty_configurations 
                  WHERE faculty_usercode = :uc 
                  LIMIT 1'
        );
        $fetchFacultyTaughtBatches->bindValue(param: ':uc', value: $currentUsercode);
        $fetchFacultyTaughtBatches->execute();
        $row = $fetchFacultyTaughtBatches->fetch(mode: PDO::FETCH_ASSOC);
        $pairs = json_decode(json: $row['faculty_batch_subject_map'] ?? '[]', associative: true) ?: [];

        $batches = [];
        foreach ($pairs as $pair) {
          $b = $pair['batch'] ?? '';
          if (in_array(needle: $b, haystack: $activeBatches, strict: true) && !in_array(needle: $b, haystack: $batches, strict: true)) {
            $batches[] = $b;
          }
        }
        return $batches;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_TSTR_DB_R_007,
            usercode: $_SESSION['usercode'] ?? null,
            userRole: $_SESSION['role'] ?? null,
            url: getCurrentURL(),
            detail: 'Error fetching faculty batch-subject map: ' . $ex->getMessage()
          );
          setToast(message: ERR_TSTR_DB_R_007['public_msg'], type: 'danger', errorCode: ERR_TSTR_DB_R_007['code']);
          return [];
        }
      }
      if ($currentAttemptForFetchingFacultyTaughtBatches === $maxRetriesForFetchingFacultyTaughtBatches) {
        logAppError(
          db2: $db2,
          errorCode: ERR_TSTR_DB_R_008,
          usercode: $_SESSION['usercode'] ?? null,
          userRole: $_SESSION['role'] ?? null,
          url: getCurrentURL(),
          detail: 'Error fetching faculty batch-subject map: Max retry attempts exhausted.'
        );
        setToast(message: ERR_TSTR_DB_R_008['public_msg'], type: 'danger', errorCode: ERR_TSTR_DB_R_008['code']);
        return [];
      }
      sleep(seconds: 2 ** $currentAttemptForFetchingFacultyTaughtBatches);
    }
    return []; // Defense for Return Type
  }

  function trResolveAcademicYearStart(int $month, int $year): int {
    return ($month >= 4) ? $year : $year - 1;
  }

  function fetchStudentMonthlyTrend(PDO $db2, string $studentUsercode, int $academicYearStart): array {
    [$start, $end] = trAcademicYearBounds(academicYearStart: $academicYearStart);

    $skeleton = [];

    try {
      $cursor = new DateTime(datetime: $start);
      for ($i = 0; $i < 12; $i++) {
        $skeleton[$cursor->format(format: 'Y-m')] = ['pct' => null];
        $cursor->modify(modifier: '+1 month');
      }
    }
    catch (Exception $ex) {
      logAppError(
        db2: $db2,
        errorCode: ERR_TSTR_SV_001,
        usercode: $studentUsercode,
        userRole: 'student',
        url: getCurrentURL(),
        detail: 'Error generating datetime skeleton for monthly trends: ' . $ex->getMessage()
      );
      setToast(message: ERR_TSTR_SV_001['public_msg'], type: 'danger', errorCode: ERR_TSTR_SV_001['code']);
      return $skeleton;
    }

    $maxRetriesForFetchingStudentMonthlyTrend = 3;
    for ($currentAttemptForFetchingStudentMonthlyTrend = 1;
      $currentAttemptForFetchingStudentMonthlyTrend <= $maxRetriesForFetchingStudentMonthlyTrend;
      $currentAttemptForFetchingStudentMonthlyTrend++) {
      try {
        $fetchStudentMonthlyTrend = $db2->prepare(
          query: "SELECT DATE_FORMAT(td.test_date, '%Y-%m') AS ym,
                         AVG(COALESCE(ts.marks_obtained, 0) / td.full_marks * 100) AS avg_pct
                  FROM test_scores ts
                  JOIN test_definitions td ON td.test_id = ts.test_id
                  WHERE ts.student_usercode = :uc
                    AND td.test_date BETWEEN :start AND :end
                  GROUP BY ym");
        $fetchStudentMonthlyTrend->bindValue(param: ':uc', value: $studentUsercode);
        $fetchStudentMonthlyTrend->bindValue(param: ':start', value: $start);
        $fetchStudentMonthlyTrend->bindValue(param: ':end', value: $end);
        $fetchStudentMonthlyTrend->execute();

        foreach ($fetchStudentMonthlyTrend->fetchAll(mode: PDO::FETCH_ASSOC) as $row) {
          if (!isset($skeleton[$row['ym']])) continue;
          $skeleton[$row['ym']] = ['pct' => $row['avg_pct'] !== null ? round(num: (float)$row['avg_pct'], precision: 1) : null];
        }

        return $skeleton;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_TSTR_DB_R_009,
            usercode: $studentUsercode,
            userRole: 'student',
            url: getCurrentURL(),
            detail: 'Error fetching student monthly trend: ' . $ex->getMessage()
          );
          setToast(message: ERR_TSTR_DB_R_009['public_msg'], type: 'danger', errorCode: ERR_TSTR_DB_R_009['code']);
          return $skeleton;
        }
      }
      if ($currentAttemptForFetchingStudentMonthlyTrend === $maxRetriesForFetchingStudentMonthlyTrend) {
        logAppError(
          db2: $db2,
          errorCode: ERR_TSTR_DB_R_010,
          usercode: $studentUsercode,
          userRole: 'student',
          url: getCurrentURL(),
          detail: 'Error fetching student monthly trend: Max retry attempts exhausted.'
        );
        setToast(message: ERR_TSTR_DB_R_010['public_msg'], type: 'danger', errorCode: ERR_TSTR_DB_R_010['code']);
        return $skeleton;
      }
      sleep(seconds: 2 ** $currentAttemptForFetchingStudentMonthlyTrend);
    }

    return $skeleton;
  }

  function fetchStudentSubjectTrend(PDO $db2, string $studentUsercode, int $academicYearStart): array {
    [$start, $end] = trAcademicYearBounds(academicYearStart: $academicYearStart);

    $maxRetriesForFetchingStudentSubjectTrend = 3;
    for ($currentAttemptForFetchingStudentSubjectTrend = 1;
      $currentAttemptForFetchingStudentSubjectTrend <= $maxRetriesForFetchingStudentSubjectTrend;
      $currentAttemptForFetchingStudentSubjectTrend++) {
      try {
        $fetchSubjectSubjectTrend = $db2->prepare(
          query: "SELECT td.subject,
                        DATE_FORMAT(td.test_date, '%Y-%m') AS ym,
                        AVG(COALESCE(ts.marks_obtained, 0) / td.full_marks * 100) AS avg_pct
                  FROM test_scores ts
                  JOIN test_definitions td ON td.test_id = ts.test_id
                  WHERE ts.student_usercode = :uc
                    AND td.test_date BETWEEN :start AND :end
                  GROUP BY td.subject, ym
                  ORDER BY ym");
        $fetchSubjectSubjectTrend->bindValue(param: ':uc', value: $studentUsercode);
        $fetchSubjectSubjectTrend->bindValue(param: ':start', value: $start);
        $fetchSubjectSubjectTrend->bindValue(param: ':end', value: $end);
        $fetchSubjectSubjectTrend->execute();

        $out = [];
        foreach ($fetchSubjectSubjectTrend->fetchAll(mode: PDO::FETCH_ASSOC) as $row) {
          $out[$row['subject']][$row['ym']] = $row['avg_pct'] !== null ? round(num: (float)$row['avg_pct'], precision: 1) : null;
        }
        return $out;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_TSTR_DB_R_011,
            usercode: $studentUsercode,
            userRole: 'student',
            url: getCurrentURL(),
            detail: 'Error fetching student subject trend: ' . $ex->getMessage()
          );
          setToast(message: ERR_TSTR_DB_R_011['public_msg'], type: 'danger', errorCode: ERR_TSTR_DB_R_011['code']);
          return [];
        }
      }
      if ($currentAttemptForFetchingStudentSubjectTrend === $maxRetriesForFetchingStudentSubjectTrend) {
        logAppError(
          db2: $db2,
          errorCode: ERR_TSTR_DB_R_012,
          usercode: $studentUsercode,
          userRole: 'student',
          url: getCurrentURL(),
          detail: 'Error fetching student subject trend: Max retry attempts exhausted.'
        );
        setToast(message: ERR_TSTR_DB_R_012['public_msg'], type: 'danger', errorCode: ERR_TSTR_DB_R_012['code']);
        return [];
      }
      sleep(seconds: 2 ** $currentAttemptForFetchingStudentSubjectTrend);
    }
    return []; // Defense for Return Type
  }

  function fetchSubjectWiseClassComparison(PDO $db2, string $studentUsercode, string $batchCode, int $academicYearStart): array {
    [$start, $end] = trAcademicYearBounds(academicYearStart: $academicYearStart);

    $maxRetriesForFetchingSubjectWiseClassComparison = 3;
    for ($currentAttemptForFetchingSubjectWiseClassComparison = 1;
      $currentAttemptForFetchingSubjectWiseClassComparison <= $maxRetriesForFetchingSubjectWiseClassComparison;
      $currentAttemptForFetchingSubjectWiseClassComparison++) {
      try {
        // Class average per subject (average of per-test percentages across all students in batch)
        $classStmt = $db2->prepare(
          query: "SELECT td.subject, AVG(COALESCE(ts.marks_obtained,0) / td.full_marks * 100) AS avg_pct
                  FROM test_scores ts JOIN test_definitions td ON td.test_id = ts.test_id
                  WHERE td.batch_code = :batch AND td.test_date BETWEEN :start AND :end
                  GROUP BY td.subject");
        $classStmt->bindValue(param: ':batch', value: $batchCode);
        $classStmt->bindValue(param: ':start', value: $start);
        $classStmt->bindValue(param: ':end', value: $end);
        $classStmt->execute();

        $result = [];
        foreach ($classStmt->fetchAll(mode: PDO::FETCH_ASSOC) as $row) {
          $result[$row['subject']] = ['self' => null, 'class' => round(num: (float)$row['avg_pct'], precision: 1)];
        }

        // 3. In fetchSubjectWiseClassComparison() (Update $selfStmt only; $classStmt is already correct)
        $selfStmt = $db2->prepare(
          query: "SELECT td.subject, AVG(COALESCE(ts.marks_obtained, 0) / td.full_marks * 100) AS avg_pct
                  FROM test_scores ts
                  JOIN test_definitions td ON td.test_id = ts.test_id
                  WHERE ts.student_usercode = :uc
                    AND td.batch_code = :batch
                    AND td.test_date BETWEEN :start AND :end
                  GROUP BY td.subject");
        $selfStmt->bindValue(param: ':uc', value: $studentUsercode);
        $selfStmt->bindValue(param: ':batch', value: $batchCode);
        $selfStmt->bindValue(param: ':start', value: $start);
        $selfStmt->bindValue(param: ':end', value: $end);
        $selfStmt->execute();

        foreach ($selfStmt->fetchAll(mode: PDO::FETCH_ASSOC) as $row) {
          $result[$row['subject']]['self'] = round(num: (float)$row['avg_pct'], precision: 1);
        }

        return $result;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_TSTR_DB_R_013,
            usercode: $studentUsercode,
            userRole: 'student',
            url: getCurrentURL(),
            detail: 'Error fetching subject-wise class comparison: ' . $ex->getMessage()
          );
          setToast(message: ERR_TSTR_DB_R_013['public_msg'], type: 'danger', errorCode: ERR_TSTR_DB_R_013['code']);
          return [];
        }
      }
      if ($currentAttemptForFetchingSubjectWiseClassComparison === $maxRetriesForFetchingSubjectWiseClassComparison) {
        logAppError(
          db2: $db2,
          errorCode: ERR_TSTR_DB_R_014,
          usercode: $studentUsercode,
          userRole: 'student',
          url: getCurrentURL(),
          detail: 'Error fetching subject-wise class comparison: Max retry attempts exhausted.'
        );
        setToast(message: ERR_TSTR_DB_R_014['public_msg'], type: 'danger', errorCode: ERR_TSTR_DB_R_014['code']);
        return [];
      }
      sleep(seconds: 2 ** $currentAttemptForFetchingSubjectWiseClassComparison);
    }
    return []; // Defense for Return Type
  }

  function getCachedBatchRankTable(PDO $db2, string $batchCode, int $academicYearStart): array {
    $maxRetriesForFetchingCachedBatchRankTable = 3;
    for ($currentAttemptForFetchingCachedBatchRankTable = 1;
      $currentAttemptForFetchingCachedBatchRankTable <= $maxRetriesForFetchingCachedBatchRankTable;
      $currentAttemptForFetchingCachedBatchRankTable++) {
      try {
        $fetchCachedBatchRankTable = $db2->prepare(
          query: 'SELECT rank_data 
                  FROM class_rank_cache 
                  WHERE batch_code = :b 
                    AND academic_year_start = :y 
                  LIMIT 1'
        );
        $fetchCachedBatchRankTable->bindValue(param: ':b', value: $batchCode);
        $fetchCachedBatchRankTable->bindValue(param: ':y', value: $academicYearStart, type: PDO::PARAM_INT);
        $fetchCachedBatchRankTable->execute();
        $row = $fetchCachedBatchRankTable->fetch(mode: PDO::FETCH_ASSOC);
        if ($row) return json_decode(json: $row['rank_data'], associative: true) ?: [];

        break; // Break the loop if the query succeeded but no cache was found, so it proceeds to compute.
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_TSTR_DB_R_015,
            usercode: $_SESSION['usercode'] ?? null,
            userRole: $_SESSION['role'] ?? null,
            url: getCurrentURL(),
            detail: 'Error fetching cached batch rank table: ' . $ex->getMessage()
          );
          setToast(message: ERR_TSTR_DB_R_015['public_msg'], type: 'danger', errorCode: ERR_TSTR_DB_R_015['code']);
          break; // Break instead of return to allow fallback to computeBatchRankTable
        }
      }
      if ($currentAttemptForFetchingCachedBatchRankTable === $maxRetriesForFetchingCachedBatchRankTable) {
        logAppError(
          db2: $db2,
          errorCode: ERR_TSTR_DB_R_016,
          usercode: $_SESSION['usercode'] ?? null,
          userRole: $_SESSION['role'] ?? null,
          url: getCurrentURL(),
          detail: 'Error fetching cached batch rank table: Max retry attempts exhausted.'
        );
        setToast(message: ERR_TSTR_DB_R_016['public_msg'], type: 'danger', errorCode: ERR_TSTR_DB_R_016['code']);
        break; // Break instead of return to allow fallback to computeBatchRankTable
      }
      sleep(seconds: 2 ** $currentAttemptForFetchingCachedBatchRankTable);
    }

    $computed = computeBatchRankTable(db2: $db2, batchCode: $batchCode, academicYearStart: $academicYearStart);

    $maxRetriesForInsertingCachedBatchRankTable = 3;
    for ($currentAttemptForInsertingCachedBatchRankTable = 1;
         $currentAttemptForInsertingCachedBatchRankTable <= $maxRetriesForInsertingCachedBatchRankTable;
         $currentAttemptForInsertingCachedBatchRankTable++) {
      try {
        $insertCachedBatchRankTable = $db2->prepare(
          query: 'INSERT INTO class_rank_cache (batch_code, academic_year_start, rank_data)
                                        VALUES (:b, :y, :data)
                  ON DUPLICATE KEY UPDATE rank_data = VALUES(rank_data), computed_at = CURRENT_TIMESTAMP'
        );
        $insertCachedBatchRankTable->bindValue(param: ':b', value: $batchCode);
        $insertCachedBatchRankTable->bindValue(param: ':y', value: $academicYearStart, type: PDO::PARAM_INT);
        $insertCachedBatchRankTable->bindValue(param: ':data', value: json_encode(value: $computed));
        $insertCachedBatchRankTable->execute();
      }
      catch (PDOException) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_TSTR_DB_R_017,
            usercode: $_SESSION['usercode'] ?? null,
            userRole: $_SESSION['role'] ?? null,
            url: getCurrentURL(),
            detail: 'Error inserting cached batch rank table: ' . $ex->getMessage()
          );
          break;
        }
      }
      if ($currentAttemptForInsertingCachedBatchRankTable === $maxRetriesForInsertingCachedBatchRankTable) {
        logAppError(
          db2: $db2,
          errorCode: ERR_TSTR_DB_R_018,
          usercode: $_SESSION['usercode'] ?? null,
          userRole: $_SESSION['role'] ?? null,
          url: getCurrentURL(),
          detail: 'Error inserting cached batch rank table: Max retry attempts exhausted.'
        );
        break;
      }
    }
    return $computed;
  }

  function fetchBatchTestsWithinYear(PDO $db2, string $batchCode, int $academicYearStart): array {
    [$start, $end] = trAcademicYearBounds(academicYearStart: $academicYearStart);

    $maxRetriesForFetchingBatchTestsWithinYear = 3;
    for ($currentAttemptForFetchingBatchTestsWithinYear = 1;
      $currentAttemptForFetchingBatchTestsWithinYear <= $maxRetriesForFetchingBatchTestsWithinYear;
      $currentAttemptForFetchingBatchTestsWithinYear++) {
      try {
        $fetchBatchTestsWithinYear = $db2->prepare(
          query: 'SELECT test_id, subject, chapter, full_marks, test_date
                  FROM test_definitions
                  WHERE batch_code = :batch AND test_date BETWEEN :start AND :end
                  ORDER BY test_date'
        );
        $fetchBatchTestsWithinYear->bindValue(param: ':batch', value: $batchCode);
        $fetchBatchTestsWithinYear->bindValue(param: ':start', value: $start);
        $fetchBatchTestsWithinYear->bindValue(param: ':end', value: $end);
        $fetchBatchTestsWithinYear->execute();
        return $fetchBatchTestsWithinYear->fetchAll(mode: PDO::FETCH_ASSOC) ?: [];
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_TSTR_DB_R_019,
            usercode: $_SESSION['usercode'] ?? null,
            userRole: $_SESSION['role'] ?? null,
            url: getCurrentURL(),
            detail: 'Error fetching yearly batch test records: ' . $ex->getMessage()
          );
          setToast(message: ERR_TSTR_DB_R_019['public_msg'], type: 'danger', errorCode: ERR_TSTR_DB_R_019['code']);
          return [];
        }
      }
      if ($currentAttemptForFetchingBatchTestsWithinYear === $maxRetriesForFetchingBatchTestsWithinYear) {
        logAppError(
          db2: $db2,
          errorCode: ERR_TSTR_DB_R_020,
          usercode: $_SESSION['usercode'] ?? null,
          userRole: $_SESSION['role'] ?? null,
          url: getCurrentURL(),
          detail: 'Error fetching yearly batch test records: Max retry attempts exhausted.'
        );
        setToast(message: ERR_TSTR_DB_R_020['public_msg'], type: 'danger', errorCode: ERR_TSTR_DB_R_020['code']);
        return [];
      }
      sleep(seconds: 2 ** $currentAttemptForFetchingBatchTestsWithinYear);
    }
    return []; // Defense for Return Type
  }

  function trFormatBatchLabel(string $code): string {
    [$grade, $board, $stream] = array_pad(array: explode(separator: '-', string: $code, limit: 3), length: 3, value: 'NULL');
    $roman = ['5' => 'V', '6' => 'VI', '7' => 'VII', '8' => 'VIII', '9' => 'IX', '10' => 'X', '11' => 'XI', '12' => 'XII'];
    $g = $roman[$grade] ?? $grade;
    $s = ($stream && $stream !== 'NULL') ? ' (' . ucfirst(string: strtolower(string: $stream)) . ')' : '';
    return "$g $board$s";
  }

  function trSubjectAbbreviation(string $subject): string {
    static $map = [
      'Physics' => 'Phy', 'Chemistry' => 'Chem', 'Mathematics' => 'Maths',
      'Biology' => 'Bio', 'English' => 'Eng', 'Hindi' => 'Hin', 'Sanskrit' => 'San',
      'Science' => 'Sci', 'Social Science' => 'SSc', 'History' => 'Hist',
      'Civics' => 'Civ', 'Geography' => 'Geo', 'Economics' => 'Eco',
      'Political Science' => 'PolSc', 'Psychology' => 'Psy', 'Sociology' => 'Soc',
      'Home Sciences' => 'HSc'
    ];
    return $map[$subject] ?? substr(string: $subject, offset: 0, length: 4);
  }