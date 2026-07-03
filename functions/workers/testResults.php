<?php

  /**
   * @param string $code
   * @return string
   */
  function trFormatBatchLabel(string $code): string {
    [$grade, $board, $stream] = array_pad(array: explode(separator: '-', string: $code, limit: 3), length: 3, value: 'NULL');
    $roman = ['5' => 'V', '6' => 'VI', '7' => 'VII', '8' => 'VIII', '9' => 'IX', '10' => 'X', '11' => 'XI', '12' => 'XII'];
    $g = $roman[$grade] ?? $grade;
    $s = ($stream && $stream !== 'NULL') ? ' (' . ucfirst(string: strtolower(string: $stream)) . ')' : '';
    return "$g $board$s";
  }

  /**
   * Distinct batches a faculty is assigned to, ignoring subject (per module spec).
   *
   * @param PDO $db1
   * @param string $currentUsercode
   * @param array $activeBatches
   * @return array
   */
  function getFacultyTaughtBatches(PDO $db1, string $currentUsercode, array $activeBatches): array {
    try {
      $stmt = $db1->prepare(query: 'SELECT faculty_batch_subject_map FROM faculty_configurations WHERE faculty_usercode = :uc LIMIT 1');
      $stmt->bindValue(param: ':uc', value: $currentUsercode);
      $stmt->execute();
      $row = $stmt->fetch(mode: PDO::FETCH_ASSOC);
      $pairs = json_decode(json: $row['faculty_batch_subject_map'] ?? '[]', associative: true) ?: [];
    }
    catch (PDOException) {
      return [];
    }

    $batches = [];
    foreach ($pairs as $pair) {
      $b = $pair['batch'] ?? '';
      if (in_array(needle: $b, haystack: $activeBatches, strict: true) && !in_array(needle: $b, haystack: $batches, strict: true)) {
        $batches[] = $b;
      }
    }
    return $batches;
  }

  /**
   * @param PDO $db2
   * @param string $batchCode
   * @param string $subject
   * @return array
   */
  function fetchTestsForBatch(PDO $db2, string $batchCode, string $subject = ''): array {
    $maxAttempts = 3;
    for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
      try {
        $sql = 'SELECT td.test_id, td.admin_usercode, td.batch_code, td.subject, td.chapter, td.full_marks, td.test_date, td.created_timestamp
                FROM test_definitions td
                WHERE td.batch_code = :batch';
        if ($subject !== '') {
          $sql .= ' AND td.subject = :subject';
        }
        $sql .= ' ORDER BY td.test_date DESC';

        $stmt = $db2->prepare(query: $sql);
        $stmt->bindValue(param: ':batch', value: $batchCode);
        if ($subject !== '') {
          $stmt->bindValue(param: ':subject', value: $subject);
        }
        $stmt->execute();
        return $stmt->fetchAll(mode: PDO::FETCH_ASSOC) ?: [];
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(db2: $db2, errorCode: ERR_TSTR_DB_R_001, usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null, userRole: !empty($_SESSION['usercode']) ? getUserRoleUsingUsercode(usercode: $_SESSION['usercode']) : null, url: getCurrentURL(), detail: 'Error fetching test definitions: ' . $ex->getMessage());
          setToast(message: ERR_TSTR_DB_R_001['public_msg'], type: 'danger', errorCode: ERR_TSTR_DB_R_001['code']);
          return [];
        }
      }
      if ($attempt === $maxAttempts) {
        logAppError(db2: $db2, errorCode: ERR_TSTR_DB_R_002, usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null, userRole: !empty($_SESSION['usercode']) ? getUserRoleUsingUsercode(usercode: $_SESSION['usercode']) : null, url: getCurrentURL(), detail: 'Error fetching test definitions: Max retry attempts exhausted.');
        setToast(message: ERR_TSTR_DB_R_002['public_msg'], type: 'danger', errorCode: ERR_TSTR_DB_R_002['code']);
        return [];
      }
      sleep(seconds: 2 ** $attempt);
    }
    return [];
  }

  /**
   * @param PDO $db2
   * @param string $batchCode
   * @return void
   */
  function invalidateBatchRankCache(PDO $db2, string $batchCode): void {
    try {
      $stmt = $db2->prepare(query: 'DELETE FROM class_rank_cache WHERE batch_code = :b');
      $stmt->bindValue(param: ':b', value: $batchCode);
      $stmt->execute();
    } catch (PDOException) {}
    // deletes all academic-year rows for that batch — cheap since batch count is small
  }

  /**
   * @param PDO $db2
   * @param array $testIds
   * @return array
   */
  function fetchScoresForTests(PDO $db2, array $testIds): array {
    if (empty($testIds)) return [];

    $maxAttempts = 3;
    for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
      try {
        $placeholders = implode(separator: ',', array: array_fill(start_index: 0, count: count(value: $testIds), value: '?'));
        $stmt = $db2->prepare(query: "SELECT test_id, student_usercode, marks_obtained FROM test_scores WHERE test_id IN ($placeholders)");
        $stmt->execute(params: array_values(array: $testIds));

        $out = [];
        foreach ($stmt->fetchAll(mode: PDO::FETCH_ASSOC) as $row) {
          $out[(int)$row['test_id']][$row['student_usercode']] = $row['marks_obtained'] !== null ? (float)$row['marks_obtained'] : null;
        }
        return $out;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(db2: $db2, errorCode: ERR_TSTR_DB_R_004, usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null, userRole: !empty($_SESSION['usercode']) ? getUserRoleUsingUsercode(usercode: $_SESSION['usercode']) : null, url: getCurrentURL(), detail: 'Error fetching test scores: ' . $ex->getMessage());
          setToast(message: ERR_TSTR_DB_R_004['public_msg'], type: 'danger', errorCode: ERR_TSTR_DB_R_004['code']);
          return [];
        }
      }
      if ($attempt === $maxAttempts) {
        logAppError(db2: $db2, errorCode: ERR_TSTR_DB_R_005, usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null, userRole: !empty($_SESSION['usercode']) ? getUserRoleUsingUsercode(usercode: $_SESSION['usercode']) : null, url: getCurrentURL(), detail: 'Error fetching test scores: Max retry attempts exhausted.');
        setToast(message: ERR_TSTR_DB_R_005['public_msg'], type: 'danger', errorCode: ERR_TSTR_DB_R_005['code']);
        return [];
      }
      sleep(seconds: 2 ** $attempt);
    }
    return [];
  }

  /**
   * @param PDO $db2
   * @param string $batchCode
   * @param int $academicYearStart
   * @return array
   */
  function fetchBatchTestsWithinYear(PDO $db2, string $batchCode, int $academicYearStart): array {
    [$start, $end] = trAcademicYearBounds(academicYearStart: $academicYearStart);

    $maxAttempts = 3;
    for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
      try {
        $stmt = $db2->prepare(
          query: 'SELECT test_id, subject, chapter, full_marks, test_date
                FROM test_definitions
                WHERE batch_code = :batch AND test_date BETWEEN :start AND :end
                ORDER BY test_date ASC');
        $stmt->bindValue(param: ':batch', value: $batchCode);
        $stmt->bindValue(param: ':start', value: $start);
        $stmt->bindValue(param: ':end', value: $end);
        $stmt->execute();
        return $stmt->fetchAll(mode: PDO::FETCH_ASSOC) ?: [];
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(db2: $db2, errorCode: ERR_TSTR_DB_R_004, usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null, userRole: 'student', url: getCurrentURL(), detail: 'Error fetching batch tests: ' . $ex->getMessage());
          setToast(message: ERR_TSTR_DB_R_004['public_msg'], type: 'danger', errorCode: ERR_TSTR_DB_R_004['code']);
          return [];
        }
      }
      if ($attempt === $maxAttempts) {
        logAppError(db2: $db2, errorCode: ERR_TSTR_DB_R_005, usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null, userRole: 'student', url: getCurrentURL(), detail: 'Error fetching batch tests: Max retry attempts exhausted.');
        setToast(message: ERR_TSTR_DB_R_005['public_msg'], type: 'danger', errorCode: ERR_TSTR_DB_R_005['code']);
        return [];
      }
      sleep(seconds: 2 ** $attempt);
    }
    return [];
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
  function insertTestDefinition(PDO $db2, string $adminUsercode, string $batchCode, string $subject, string $chapter, int $fullMarks, string $testDate, array $scores, array $allRosterUsercodes): void {
    $maxAttempts = 3;
    for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
      try {
        $db2->beginTransaction();

        $insertTest = $db2->prepare(
          query: 'INSERT INTO test_definitions (admin_usercode, batch_code, subject, chapter, full_marks, test_date)
                  VALUES (:uc, :batch, :subj, :chap, :full, :date)');
        $insertTest->bindValue(param: ':uc', value: $adminUsercode);
        $insertTest->bindValue(param: ':batch', value: $batchCode);
        $insertTest->bindValue(param: ':subj', value: $subject);
        $insertTest->bindValue(param: ':chap', value: $chapter);
        $insertTest->bindValue(param: ':full', value: $fullMarks, type: PDO::PARAM_INT);
        $insertTest->bindValue(param: ':date', value: $testDate);
        $insertTest->execute();

        $testId = (int)$db2->lastInsertId();

        $insertScore = $db2->prepare(
          query: 'INSERT INTO test_scores (test_id, student_usercode, marks_obtained, status) VALUES (:tid, :uc, :marks, :status)');

        foreach ($allRosterUsercodes as $studentUsercode) {
          $hasMark = array_key_exists(key: $studentUsercode, array: $scores);
          $insertScore->bindValue(param: ':tid', value: $testId, type: PDO::PARAM_INT);
          $insertScore->bindValue(param: ':uc', value: $studentUsercode);
          $insertScore->bindValue(param: ':marks', value: $hasMark ? min((float)$scores[$studentUsercode], (float)$fullMarks) : null, type: $hasMark ? PDO::PARAM_STR : PDO::PARAM_NULL);
          $insertScore->bindValue(param: ':status', value: $hasMark ? 'present' : 'absent');
          $insertScore->execute();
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
          logAppError(db2: $db2, errorCode: ERR_TSTR_DB_T_001, usercode: $adminUsercode, userRole: 'admin', url: getCurrentURL(), detail: 'Error creating test: ' . $ex->getMessage());
          setToast(message: ERR_TSTR_DB_T_001['public_msg'], type: 'danger', errorCode: ERR_TSTR_DB_T_001['code']);
          return;
        }
      }
      if ($attempt === $maxAttempts) {
        logAppError(db2: $db2, errorCode: ERR_TSTR_DB_T_002, usercode: $adminUsercode, userRole: 'admin', url: getCurrentURL(), detail: 'Error creating test: Max retry attempts exhausted.');
        setToast(message: ERR_TSTR_DB_T_002['public_msg'], type: 'danger', errorCode: ERR_TSTR_DB_T_002['code']);
        return;
      }
      sleep(seconds: 2 ** $attempt);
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
    $maxAttempts = 3;
    for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
      try {
        $db2->beginTransaction();

        $stmt = $db2->prepare(query: 'UPDATE test_definitions SET chapter = :chap, full_marks = :full, test_date = :date WHERE test_id = :id LIMIT 1');
        $stmt->bindValue(param: ':chap', value: $chapter);
        $stmt->bindValue(param: ':full', value: $fullMarks, type: PDO::PARAM_INT);
        $stmt->bindValue(param: ':date', value: $testDate);
        $stmt->bindValue(param: ':id', value: $testId, type: PDO::PARAM_INT);
        $stmt->execute();

        $updateScore = $db2->prepare(
          query: 'UPDATE test_scores SET marks_obtained = :marks, status = :status WHERE test_id = :tid AND student_usercode = :uc LIMIT 1');

        foreach ($allRosterUsercodes as $studentUsercode) {
          $hasMark = array_key_exists(key: $studentUsercode, array: $scores);
          $updateScore->bindValue(param: ':marks', value: $hasMark ? min((float)$scores[$studentUsercode], (float)$fullMarks) : null, type: $hasMark ? PDO::PARAM_STR : PDO::PARAM_NULL);
          $updateScore->bindValue(param: ':status', value: $hasMark ? 'present' : 'absent');
          $updateScore->bindValue(param: ':tid', value: $testId, type: PDO::PARAM_INT);
          $updateScore->bindValue(param: ':uc', value: $studentUsercode);
          $updateScore->execute();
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
          logAppError(db2: $db2, errorCode: ERR_TSTR_DB_T_003, usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null, userRole: 'admin', url: getCurrentURL(), detail: 'Error updating test: ' . $ex->getMessage());
          setToast(message: ERR_TSTR_DB_T_003['public_msg'], type: 'danger', errorCode: ERR_TSTR_DB_T_003['code']);
          return;
        }
      }
      if ($attempt === $maxAttempts) {
        logAppError(db2: $db2, errorCode: ERR_TSTR_DB_T_004, usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null, userRole: 'admin', url: getCurrentURL(), detail: 'Error updating test: Max retry attempts exhausted.');
        setToast(message: ERR_TSTR_DB_T_004['public_msg'], type: 'danger', errorCode: ERR_TSTR_DB_T_004['code']);
        return;
      }
      sleep(seconds: 2 ** $attempt);
    }
  }

  /**
   * @param PDO $db2
   * @param int $testId
   * @param string $batchCode
   * @return void
   */
  function deleteTestDefinition(PDO $db2, int $testId, string $batchCode): void {
    $maxAttempts = 3;
    for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
      try {
        // ON DELETE CASCADE on test_scores handles child rows.
        $stmt = $db2->prepare(query: 'DELETE FROM test_definitions WHERE test_id = :id LIMIT 1');
        $stmt->bindValue(param: ':id', value: $testId, type: PDO::PARAM_INT);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
          invalidateBatchRankCache(db2: $db2, batchCode: $batchCode);
          setToast(message: 'Test record deleted successfully.', type: 'success');
        } else {
          setToast(message: 'Record not found.', type: 'danger');
        }
        return;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(db2: $db2, errorCode: ERR_TSTR_DB_W_001, usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null, userRole: 'admin', url: getCurrentURL(), detail: 'Error deleting test: ' . $ex->getMessage());
          setToast(message: ERR_TSTR_DB_W_001['public_msg'], type: 'danger', errorCode: ERR_TSTR_DB_W_001['code']);
          return;
        }
      }
      if ($attempt === $maxAttempts) {
        logAppError(db2: $db2, errorCode: ERR_TSTR_DB_W_002, usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null, userRole: 'admin', url: getCurrentURL(), detail: 'Error deleting test: Max retry attempts exhausted.');
        setToast(message: ERR_TSTR_DB_W_002['public_msg'], type: 'danger', errorCode: ERR_TSTR_DB_W_002['code']);
        return;
      }
      sleep(seconds: 2 ** $attempt);
    }
  }

  /**
   * @return int academic year start (April..March cycle, mirrors attendance module)
   */
  function trResolveAcademicYearStart(int $month, int $year): int {
    return ($month >= 4) ? $year : $year - 1;
  }

  /**
   * @param int $academicYearStart
   * @return array [startDate, endDate] as Y-m-d strings
   */
  function trAcademicYearBounds(int $academicYearStart): array {
    return [$academicYearStart . '-04-01', ($academicYearStart + 1) . '-03-31'];
  }

  /**
   * Month-wise self performance within one academic year.
   * Returns ['2026-04' => ['obtained'=>x,'total'=>y,'pct'=>z], ...] for all 12 months, zero-filled.
   *
   * @param PDO $db2
   * @param string $studentUsercode
   * @param int $academicYearStart
   * @return array
   * @throws Exception
   */
  function fetchStudentMonthlyTrend(PDO $db2, string $studentUsercode, int $academicYearStart): array {
    [$start, $end] = trAcademicYearBounds(academicYearStart: $academicYearStart);

    $skeleton = [];
    $cursor = new DateTime(datetime: $start);
    for ($i = 0; $i < 12; $i++) {
      $skeleton[$cursor->format(format: 'Y-m')] = ['obtained' => 0.0, 'total' => 0, 'pct' => null];
      $cursor->modify(modifier: '+1 month');
    }

    try {
      $stmt = $db2->prepare(
        query: "SELECT DATE_FORMAT(td.test_date, '%Y-%m') AS ym,
                        SUM(ts.marks_obtained) AS obtained,
                        SUM(td.full_marks) AS total
                 FROM test_scores ts
                 JOIN test_definitions td ON td.test_id = ts.test_id
                 WHERE ts.student_usercode = :uc
                   AND td.test_date BETWEEN :start AND :end
                 GROUP BY ym");
      $stmt->bindValue(param: ':uc', value: $studentUsercode);
      $stmt->bindValue(param: ':start', value: $start);
      $stmt->bindValue(param: ':end', value: $end);
      $stmt->execute();

      foreach ($stmt->fetchAll(mode: PDO::FETCH_ASSOC) as $row) {
        if (!isset($skeleton[$row['ym']]))
          continue;
        $obtained = (float)$row['obtained'];
        $total = (int)$row['total'];
        $skeleton[$row['ym']] = ['obtained' => $obtained, 'total' => $total, 'pct' => $total > 0 ? round(num: $obtained / $total * 100, precision: 1) : null];
      }
    }
    catch (PDOException $ex) {
      logAppError(db2: $db2, errorCode: ERR_TSTR_DB_R_003, usercode: $studentUsercode, userRole: 'student', url: getCurrentURL(), detail: 'Error fetching monthly trend: ' . $ex->getMessage());
    }

    return $skeleton;
  }

  /**
   * Subject-wise trend across the whole academic year (one series per subject).
   * Returns ['Physics' => ['2026-04'=>pct, ...], 'Chemistry' => [...]]
   *
   * @param PDO $db2
   * @param string $studentUsercode
   * @param int $academicYearStart
   * @return array
   */
  function fetchStudentSubjectTrend(PDO $db2, string $studentUsercode, int $academicYearStart): array {
    [$start, $end] = trAcademicYearBounds(academicYearStart: $academicYearStart);

    try {
      $stmt = $db2->prepare(
        query: "SELECT td.subject,
                        DATE_FORMAT(td.test_date, '%Y-%m') AS ym,
                        SUM(ts.marks_obtained) AS obtained,
                        SUM(td.full_marks) AS total
                 FROM test_scores ts
                 JOIN test_definitions td ON td.test_id = ts.test_id
                 WHERE ts.student_usercode = :uc
                   AND td.test_date BETWEEN :start AND :end
                 GROUP BY td.subject, ym
                 ORDER BY ym");
      $stmt->bindValue(param: ':uc', value: $studentUsercode);
      $stmt->bindValue(param: ':start', value: $start);
      $stmt->bindValue(param: ':end', value: $end);
      $stmt->execute();

      $out = [];
      foreach ($stmt->fetchAll(mode: PDO::FETCH_ASSOC) as $row) {
        $total = (int)$row['total'];
        $pct = $total > 0 ? round(num: (float)$row['obtained'] / $total * 100, precision: 1) : null;
        $out[$row['subject']][$row['ym']] = $pct;
      }
      return $out;
    }
    catch (PDOException $ex) {
      logAppError(db2: $db2, errorCode: ERR_TSTR_DB_R_003, usercode: $studentUsercode, userRole: 'student', url: getCurrentURL(), detail: 'Error fetching subject trend: ' . $ex->getMessage());
      return [];
    }
  }

  /**
   * Student's subject-wise average % vs class average % for the academic year.
   * Returns ['Physics' => ['self'=>82.5,'class'=>71.2], ...]
   *
   * @param PDO $db2
   * @param string $studentUsercode
   * @param string $batchCode
   * @param int $academicYearStart
   * @return array
   */
  function fetchSubjectWiseClassComparison(PDO $db2, string $studentUsercode, string $batchCode, int $academicYearStart): array {
    [$start, $end] = trAcademicYearBounds(academicYearStart: $academicYearStart);

    try {
      // Class average per subject (average of per-test percentages across all students in batch)
      $classStmt = $db2->prepare(
        query: "SELECT td.subject, AVG(ts.marks_obtained / td.full_marks * 100) AS avg_pct
                 FROM test_scores ts
                 JOIN test_definitions td ON td.test_id = ts.test_id
                 WHERE td.batch_code = :batch
                   AND td.test_date BETWEEN :start AND :end
                 GROUP BY td.subject");
      $classStmt->bindValue(param: ':batch', value: $batchCode);
      $classStmt->bindValue(param: ':start', value: $start);
      $classStmt->bindValue(param: ':end', value: $end);
      $classStmt->execute();

      $result = [];
      foreach ($classStmt->fetchAll(mode: PDO::FETCH_ASSOC) as $row) {
        $result[$row['subject']] = ['self' => null, 'class' => round(num: (float)$row['avg_pct'], precision: 1)];
      }

      $selfStmt = $db2->prepare(
        query: "SELECT td.subject, AVG(ts.marks_obtained / td.full_marks * 100) AS avg_pct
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
      logAppError(db2: $db2, errorCode: ERR_TSTR_DB_R_003, usercode: $studentUsercode, userRole: 'student', url: getCurrentURL(), detail: 'Error fetching class comparison: ' . $ex->getMessage());
      return [];
    }
  }

  /**
   * Overall class rank for the academic year (ties share rank, next rank skips — standard competition ranking).
   *
   * @param PDO $db2
   * @param string $batchCode
   * @param int $academicYearStart
   * @return array ['CI-ST20260001' => ['avg_pct'=>82.4,'rank'=>1], ...]
   */
  function computeBatchRankTable(PDO $db2, string $batchCode, int $academicYearStart): array {
    [$start, $end] = trAcademicYearBounds(academicYearStart: $academicYearStart);

    try {
      $stmt = $db2->prepare(
        query: "SELECT ts.student_usercode, AVG(ts.marks_obtained / td.full_marks * 100) AS avg_pct
                 FROM test_scores ts
                 JOIN test_definitions td ON td.test_id = ts.test_id
                 WHERE td.batch_code = :batch
                   AND td.test_date BETWEEN :start AND :end
                 GROUP BY ts.student_usercode
                 ORDER BY avg_pct DESC");
      $stmt->bindValue(param: ':batch', value: $batchCode);
      $stmt->bindValue(param: ':start', value: $start);
      $stmt->bindValue(param: ':end', value: $end);
      $stmt->execute();
      $rows = $stmt->fetchAll(mode: PDO::FETCH_ASSOC) ?: [];
    }
    catch (PDOException $ex) {
      logAppError(db2: $db2, errorCode: ERR_TSTR_DB_R_003, url: getCurrentURL(), detail: 'Error computing rank table: ' . $ex->getMessage());
      return [];
    }

    $ranked = [];
    $rank = 0;
    $lastPct = null;
    $position = 0;
    foreach ($rows as $row) {
      $position++;
      $pct = round(num: (float)$row['avg_pct'], precision: 2);
      if ($pct !== $lastPct) {
        $rank = $position;
        $lastPct = $pct;
      }
      $ranked[$row['student_usercode']] = ['avg_pct' => $pct, 'rank' => $rank];
    }

    return $ranked;
  }

  /**
   * @param PDO $db2
   * @param string $batchCode
   * @param int $academicYearStart
   * @return array
   */
  function getCachedBatchRankTable(PDO $db2, string $batchCode, int $academicYearStart): array {
    try {
      $stmt = $db2->prepare(query: 'SELECT rank_data FROM class_rank_cache WHERE batch_code = :b AND academic_year_start = :y LIMIT 1');
      $stmt->bindValue(param: ':b', value: $batchCode);
      $stmt->bindValue(param: ':y', value: $academicYearStart, type: PDO::PARAM_INT);
      $stmt->execute();
      $row = $stmt->fetch(mode: PDO::FETCH_ASSOC);
      if ($row) return json_decode(json: $row['rank_data'], associative: true) ?: [];
    } catch (PDOException) {}

    $computed = computeBatchRankTable(db2: $db2, batchCode: $batchCode, academicYearStart: $academicYearStart);
    try {
      $stmt = $db2->prepare(
        query: 'INSERT INTO class_rank_cache (batch_code, academic_year_start, rank_data)
              VALUES (:b, :y, :data)
              ON DUPLICATE KEY UPDATE rank_data = VALUES(rank_data), computed_at = CURRENT_TIMESTAMP');
      $stmt->bindValue(param: ':b', value: $batchCode);
      $stmt->bindValue(param: ':y', value: $academicYearStart, type: PDO::PARAM_INT);
      $stmt->bindValue(param: ':data', value: json_encode(value: $computed));
      $stmt->execute();
    } catch (PDOException) {}

    return $computed;
  }