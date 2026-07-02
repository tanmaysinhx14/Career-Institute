<?php
  /**
   * @param PDO $db1
   * @param string $selectedBatch
   * @param PDO $db2
   * @return array
   */
  function getStudentsUsingBatchcode(PDO $db1, string $selectedBatch, PDO $db2): array {
    $maxAttemptsForFetchingStudentsList = 3;

    for ($currentAttemptForFetchingStudentsList = 1;
      $currentAttemptForFetchingStudentsList <= $maxAttemptsForFetchingStudentsList;
      $currentAttemptForFetchingStudentsList++) {
      try {
        $STMT_fetchStudentListUsingBatchCode = $db1->prepare(
          query: 'SELECT student_usercode, student_name 
                FROM student_details 
                WHERE student_batch_details = :b 
                ORDER BY student_name'
        );
        $STMT_fetchStudentListUsingBatchCode->bindValue(param: ':b', value: $selectedBatch);
        $STMT_fetchStudentListUsingBatchCode->execute();

        return $STMT_fetchStudentListUsingBatchCode->fetchAll(mode: PDO::FETCH_ASSOC);
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_ATTD_DB_R_001,
            usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
            userRole: !empty($_SESSION['usercode']) ? getUserRoleUsingUsercode(usercode: $_SESSION['usercode']) : null,
            url: getCurrentURL(),
            detail: 'Error fetching Student Records: ' . $ex->getMessage()
          );
          setToast(message: ERR_ATTD_DB_R_001['public_msg'], type: 'danger', errorCode: ERR_ATTD_DB_R_001['code']);
          return [];
        }

        if ($currentAttemptForFetchingStudentsList === $maxAttemptsForFetchingStudentsList) {
          logAppError(
            db2: $db2,
            errorCode: ERR_ATTD_DB_R_002,
            usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
            userRole: !empty($_SESSION['usercode']) ? getUserRoleUsingUsercode(usercode: $_SESSION['usercode']) : null,
            url: getCurrentURL(),
            detail: 'Error updating App Status: Max retry attempts exhausted.'
          );
          setToast(message: ERR_ATTD_DB_R_002['public_msg'], type: 'danger', errorCode: ERR_ATTD_DB_R_002['code']);
          break;
        }

        sleep(seconds: 2 ** $currentAttemptForFetchingStudentsList);
      }
    }

    return [];
  }

  /**
   * @param PDO $db2
   * @param string|null $selectedBatch
   * @param array $batchAttendance
   * @return array
   */
  function getBatchAttendance(PDO $db2, ?string $selectedBatch, array $batchAttendance): array {
    $maxAttemptsForFetchingBatchAttendance = 3;
    for ($currentAttemptForFetchingBatchAttendance = 1; $currentAttemptForFetchingBatchAttendance <= $maxAttemptsForFetchingBatchAttendance; $currentAttemptForFetchingBatchAttendance++) {
      try {
        $STMT_fetchBatchAttendance = 'SELECT attendance_id, attendance_timestamp, attendance_value
                                    FROM attendance_records
                                    WHERE attendance_batch_code = :b';
        $fetchBatchAttendance = $db2->prepare(query: $STMT_fetchBatchAttendance);
        $fetchBatchAttendance->bindValue(param: ':b', value: $selectedBatch);
        $fetchBatchAttendance->execute();

        foreach ($fetchBatchAttendance->fetchAll(mode: PDO::FETCH_ASSOC) as $row) {
          $dt = parseStoredTimestamp(inputTimestamp: $row['attendance_timestamp']);
          $key = $dt ? $dt->format(format: 'Y-m-d') : date(format: 'Y-m-d', timestamp: strtotime(datetime: $row['attendance_timestamp']));

          $batchAttendance[$key] = ['id' => (int)$row['attendance_id'], 'usercodes' => is_array(value: $decoded = json_decode(json: $row['attendance_value'], associative: true)) ? $decoded : [],];
        }

        return $batchAttendance;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_ATTD_DB_R_003,
            usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
            userRole: !empty($_SESSION['usercode']) ? getUserRoleUsingUsercode(usercode: $_SESSION['usercode']) : null,
            url: getCurrentURL(),
            detail: 'Error fetching Batch Attendance: ' . $ex->getMessage()
          );
          setToast(message: ERR_ATTD_DB_R_003['public_msg'], type: 'danger', errorCode: ERR_ATTD_DB_R_003['code']);
          return $batchAttendance;
        }
      }

      if ($currentAttemptForFetchingBatchAttendance === $maxAttemptsForFetchingBatchAttendance) {
        logAppError(
          db2: $db2,
          errorCode: ERR_ATTD_DB_R_004,
          usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
          userRole: !empty($_SESSION['usercode']) ? getUserRoleUsingUsercode(usercode: $_SESSION['usercode']) : null,
          url: getCurrentURL(),
          detail: 'Error fetching Batch Attendance: Max retry attempts exhausted.'
        );
        setToast(message: ERR_ATTD_DB_R_004['public_msg'], type: 'danger', errorCode: ERR_ATTD_DB_R_004['code']);
        return $batchAttendance;
      }

      sleep(seconds: 2 ** $currentAttemptForFetchingBatchAttendance);
    }

    return $batchAttendance;
  }

  /**
   * @param PDO $db2
   * @param string $postBatch
   * @param int $timestamp
   * @return mixed
   */
  function getAttendanceRecordPresent(PDO $db2, string $postBatch, int $timestamp): mixed {
    $maxAttemptsForCheckingAttendanceRecord = 3;
    for ($currentAttemptForCheckingAttendanceRecord = 1; $currentAttemptForCheckingAttendanceRecord <= $maxAttemptsForCheckingAttendanceRecord; $currentAttemptForCheckingAttendanceRecord++) {
      try {
        $STMT_checkAttendanceRecord = 'SELECT attendance_id
                                    FROM attendance_records
                                    WHERE attendance_batch_code = :b
                                      AND DATE(attendance_timestamp) = :d
                                    LIMIT 1';
        $checkAttendanceRecord = $db2->prepare(query: $STMT_checkAttendanceRecord);
        $checkAttendanceRecord->execute(params: [':b' => $postBatch, ':d' => date(format: 'Y-m-d', timestamp: $timestamp)]);

        return $checkAttendanceRecord->fetchColumn();
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_ATTD_DB_R_005,
            usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
            userRole: !empty($_SESSION['usercode']) ? getUserRoleUsingUsercode(usercode: $_SESSION['usercode']) : null,
            url: getCurrentURL(),
            detail: 'Error fetching Batch Attendance: ' . $ex->getMessage()
          );
          setToast(message: ERR_ATTD_DB_R_005['public_msg'], type: 'danger', errorCode: ERR_ATTD_DB_R_005['code']);
          return false;
        }
      }

      if ($currentAttemptForCheckingAttendanceRecord === $maxAttemptsForCheckingAttendanceRecord) {
        logAppError(
          db2: $db2,
          errorCode: ERR_ATTD_DB_R_006,
          usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
          userRole: !empty($_SESSION['usercode']) ? getUserRoleUsingUsercode(usercode: $_SESSION['usercode']) : null,
          url: getCurrentURL(),
          detail: 'Error fetching Batch Attendance: Max retry attempts exhausted.'
        );
        setToast(message: ERR_ATTD_DB_R_006['public_msg'], type: 'danger', errorCode: ERR_ATTD_DB_R_006['code']);
        return false;
      }

      sleep(seconds: 2 ** $currentAttemptForCheckingAttendanceRecord);
    }

    return false;
  }

  /**
   * @param PDO $db2
   * @param string $postBatch
   * @param string|null $formattedTimestamp
   * @param bool|string $attendanceValue
   * @return void
   */
  function createAttendanceRecord(PDO $db2, string $postBatch, ?string $formattedTimestamp, bool|string $attendanceValue): void {
    $maxAttemptsForCreatingAttendanceRecord = 3;
    for ($currentAttemptForCreatingAttendanceRecord = 1; $currentAttemptForCreatingAttendanceRecord <= $maxAttemptsForCreatingAttendanceRecord; $currentAttemptForCreatingAttendanceRecord++) {
      try {
        $STMT_insertAttendanceRecord = 'INSERT INTO attendance_records (attendance_batch_code, attendance_timestamp, attendance_value)
                                        VALUES (:b, :t, :v)';
        $insertAttendanceRecord = $db2->prepare(query: $STMT_insertAttendanceRecord);
        $insertAttendanceRecord->execute(
          params: [':b' => $postBatch, ':t' => $formattedTimestamp, ':v' => $attendanceValue]);

        setToast(message: 'Attendance created successfully.', type: 'success');
        redirectTo(url: './?batch=' . rawurlencode(string: $postBatch));
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          setToast(message: ERR_ATTD_DB_W_001['public_msg'], type: 'danger', errorCode: ERR_ATTD_DB_W_001['code']);
          logAppError(
            db2: $db2,
            errorCode: ERR_ATTD_DB_W_001,
            usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
            userRole: !empty($_SESSION['usercode']) ? getUserRoleUsingUsercode(usercode: $_SESSION['usercode']) : null,
            url: getCurrentURL(),
            detail: 'Error creating attendance record: ' . $ex->getMessage()
          );
          setToast(message: ERR_ATTD_DB_W_001['public_msg'], type: 'danger', errorCode: ERR_ATTD_DB_W_001['code']);
          return;
        }
      }

      if ($currentAttemptForCreatingAttendanceRecord === $maxAttemptsForCreatingAttendanceRecord) {
        logAppError(
          db2: $db2,
          errorCode: ERR_ATTD_DB_W_002,
          usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
          userRole: !empty($_SESSION['usercode']) ? getUserRoleUsingUsercode(usercode: $_SESSION['usercode']) : null,
          url: getCurrentURL(),
          detail: 'Error creating attendance record: Max retry attempts exhausted.'
        );
        setToast(message: ERR_ATTD_DB_W_002['public_msg'], type: 'danger', errorCode: ERR_ATTD_DB_W_002['code']);
        return;
      }

      sleep(seconds: 2 ** $currentAttemptForCreatingAttendanceRecord);
    }
  }

  /**
   * @param PDO $db2
   * @param bool|string $attendanceValue
   * @param int $postId
   * @param string $postBatch
   * @return void
   */
  function updateAttendanceRecord(PDO $db2, bool|string $attendanceValue, int $postId, string $postBatch): void {
    $maxAttemptsForUpdatingAttendanceRecord = 3;
    for ($currentAttemptForUpdatingAttendanceRecord = 1; $currentAttemptForUpdatingAttendanceRecord <= $maxAttemptsForUpdatingAttendanceRecord; $currentAttemptForUpdatingAttendanceRecord++) {
      try {
        $STMT_updateAttendanceRecord = 'UPDATE attendance_records
                                        SET attendance_value = :v
                                        WHERE attendance_id = :id
                                        LIMIT 1';
        $updateAttendanceRecord = $db2->prepare(query: $STMT_updateAttendanceRecord);
        $updateAttendanceRecord->execute(params: [':v' => $attendanceValue, ':id' => $postId]);

        setToast(message: 'Attendance updated successfully.', type: 'success');
        redirectTo(url: './?batch=' . rawurlencode(string: $postBatch));
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_ATTD_DB_W_003,
            usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
            userRole: !empty($_SESSION['usercode']) ? getUserRoleUsingUsercode(usercode: $_SESSION['usercode']) : null,
            url: getCurrentURL(),
            detail: 'Error updating attendance record: ' . $ex->getMessage()
          );
          setToast(message: ERR_ATTD_DB_W_003['public_msg'], type: 'danger', errorCode: ERR_ATTD_DB_W_003['code']);
          return;
        }
      }

      if ($currentAttemptForUpdatingAttendanceRecord === $maxAttemptsForUpdatingAttendanceRecord) {
        logAppError(
          db2: $db2,
          errorCode: ERR_ATTD_DB_W_004,
          usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
          userRole: getUserRoleUsingUsercode(usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null),
          url: getCurrentURL(),
          detail: 'Error updating attendance record: Max retry attempts exhausted.'
        );
        setToast(message: ERR_ATTD_DB_W_004['public_msg'], type: 'danger', errorCode: ERR_ATTD_DB_W_004['code']);
        return;
      }

      sleep(seconds: 2 ** $currentAttemptForUpdatingAttendanceRecord);
    }
  }

  /**
   * @param PDO $db2
   * @param int $postId
   * @param string $postBatch
   * @return void
   */
  function deleteAttendanceRecord(PDO $db2, int $postId, string $postBatch): void {
    $maxAttemptsForDeletingAttendanceRecord = 3;
    for ($currentAttemptForDeletingAttendanceRecord = 1;
      $currentAttemptForDeletingAttendanceRecord <= $maxAttemptsForDeletingAttendanceRecord;
      $currentAttemptForDeletingAttendanceRecord++) {
      try {
        $STMT_deleteAttendanceRecord = 'DELETE FROM attendance_records
                                         WHERE attendance_id = :id
                                         LIMIT 1';
        $deleteAttendanceRecord = $db2->prepare(query: $STMT_deleteAttendanceRecord);
        $deleteAttendanceRecord->execute(params: [':id' => $postId]);

        setToast(message: 'Attendance record deleted successfully.', type: 'success');
        redirectTo(url: './?batch=' . rawurlencode(string: $postBatch));
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          setToast(message: ERR_ATTD_DB_W_003['public_msg'], type: 'danger', errorCode: ERR_ATTD_DB_W_003['code']);
          logAppError(
            db2: $db2,
            errorCode: ERR_ATTD_DB_W_005,
            usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
            userRole: getUserRoleUsingUsercode(usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null),
            url: getCurrentURL(),
            detail: 'Error deleting attendance record: ' . $ex->getMessage()
          );
          setToast(message: ERR_ATTD_DB_W_005['public_msg'], type: 'danger', errorCode: ERR_ATTD_DB_W_005['code']);
          return;
        }
      }

      if ($currentAttemptForDeletingAttendanceRecord === $maxAttemptsForDeletingAttendanceRecord) {
        logAppError(
          db2: $db2,
          errorCode: ERR_ATTD_DB_W_006,
          usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
          userRole: getUserRoleUsingUsercode(usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null),
          url: getCurrentURL(),
          detail: 'Error deleting attendance record: Max retry attempts exhausted.'
        );
        setToast(message: ERR_ATTD_DB_W_006['public_msg'], type: 'danger', errorCode: ERR_ATTD_DB_W_006['code']);
        return;
      }

      sleep(seconds: 2 ** $currentAttemptForDeletingAttendanceRecord);
    }
  }

  /**
   * @param PDO $db1
   * @param PDO $db2
   * @param array $attendanceByDate
   * @param array $attendanceStats
   * @return array[]
   */
  function getStudentAttendanceRecords(PDO $db1, PDO $db2, array $attendanceByDate, array $attendanceStats): array {
    $maxAttemptsForFetchingStudentAttendanceRecords = 3;
    for ($currentAttemptForFetchingStudentAttendanceRecords = 1;
      $currentAttemptForFetchingStudentAttendanceRecords <= $maxAttemptsForFetchingStudentAttendanceRecords;
      $currentAttemptForFetchingStudentAttendanceRecords++) {
      try {
        $STMT_fetchStudentBatch = 'SELECT student_batch_details
                                 FROM student_details
                                 WHERE student_usercode = :uc
                                 LIMIT 1';
        $fetchStudentBatch = $db1->prepare(query: $STMT_fetchStudentBatch);
        $fetchStudentBatch->bindValue(param: ':uc', value: $_SESSION['usercode']);
        $fetchStudentBatch->execute();

        $studentBatch = $fetchStudentBatch->fetchColumn();

        if ($studentBatch) {
          $STMT_fetchAttendanceRecords = 'SELECT attendance_timestamp, attendance_value
                                       FROM attendance_records
                                       WHERE attendance_batch_code = :b';
          $fetchAttendanceRecords = $db2->prepare(query: $STMT_fetchAttendanceRecords);
          $fetchAttendanceRecords->bindValue(param: ':b', value: $studentBatch);
          $fetchAttendanceRecords->execute();

          foreach ($fetchAttendanceRecords->fetchAll(mode: PDO::FETCH_ASSOC) as $row) {
            $dt = parseStoredTimestamp(inputTimestamp: $row['attendance_timestamp']);
            $key = $dt
              ? $dt->format(format: 'Y-m-d')
              : date(format: 'Y-m-d', timestamp: strtotime(datetime: $row['attendance_timestamp']));

            $usercodes = json_decode(json: (string)$row['attendance_value'], associative: true) ?? [];

            if (!in_array(needle: $_SESSION['usercode'], haystack: $usercodes, strict: true)) {
              continue;
            }

            if (isset($attendanceByDate[$key])) {
              continue;
            }

            $attendanceByDate[$key] = true;

            $recordYear = (int)substr(string: $key, offset: 0, length: 4);
            $recordMonth = (int)substr(string: $key, offset: 5, length: 2);

            if (!isset($attendanceStats[$recordYear])) {
              $attendanceStats[$recordYear] = [
                'yearTotal' => 0,
                'months' => array_fill(start_index: 1, count: 12, value: 0)
              ];
            }

            $attendanceStats[$recordYear]['yearTotal']++;
            $attendanceStats[$recordYear]['months'][$recordMonth]++;
          }
        }

        return [$attendanceByDate, $attendanceStats];
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_ATTD_DB_R_007,
            usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
            userRole: getUserRoleUsingUsercode(usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null),
            url: getCurrentURL(),
            detail: 'Error fetching attendance records: ' . $ex->getMessage(),
          );
          setToast(message: ERR_ATTD_DB_R_007['public_msg'], type: 'danger', errorCode: ERR_ATTD_DB_R_007['code']);
          return [$attendanceByDate, $attendanceStats];
        }
      }

      if ($currentAttemptForFetchingStudentAttendanceRecords === $maxAttemptsForFetchingStudentAttendanceRecords) {
        logAppError(
          db2: $db2,
          errorCode: ERR_ATTD_DB_R_008,
          usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
          userRole: !empty($_SESSION['usercode']) ? getUserRoleUsingUsercode(usercode: $_SESSION['usercode']) : null,
          url: getCurrentURL(),
          detail: 'Error fetching attendance records: Max retry attempts exhausted.'
        );
        setToast(message: ERR_ATTD_DB_R_008['public_msg'], type: 'danger', errorCode: ERR_ATTD_DB_R_008['code']);
        return [$attendanceByDate, $attendanceStats];
      }

      sleep(seconds: 2 ** $currentAttemptForFetchingStudentAttendanceRecords);
    }

    return [$attendanceByDate, $attendanceStats];
  }
