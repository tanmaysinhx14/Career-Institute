<?php
  /**
   * @param string $code
   * @return string
   */
  function formatBatchLabel(string $code): string {
    [$grade, $board, $stream] = array_pad(array: explode(separator: '-', string: $code, limit: 3), length: 3, value: 'NULL');
    $roman = ['5' => 'V', '6' => 'VI', '7' => 'VII', '8' => 'VIII', '9' => 'IX', '10' => 'X', '11' => 'XI', '12' => 'XII'];
    $gradeLabel = $roman[$grade] ?? $grade;
    $streamLabel = ($stream && $stream !== 'NULL') ? ' (' . ucfirst(string: strtolower(string: $stream)) . ')' : '';
    return $gradeLabel . ' ' . $board . $streamLabel;
  }

  /**
   * @param array $rawPairs
   * @param array $activeBatchlist
   * @param array $activeSubjects
   * @return array
   */
  function buildValidPairs(array $rawPairs, array $activeBatchlist, array $activeSubjects): array {
    $validPairs = [];
    $seenPairs = [];

    foreach ($rawPairs as $pair) {
      $b = htmlspecialchars(string: $pair['batch'] ?? '', flags: ENT_QUOTES, encoding: 'UTF-8');
      $s = htmlspecialchars(string: $pair['subject'] ?? '', flags: ENT_QUOTES, encoding: 'UTF-8');
      $key = $b . '|' . $s;

      if (in_array(needle: $b, haystack: $activeBatchlist, strict: true) && in_array(needle: $s, haystack: $activeSubjects, strict: true) && !isset($seenPairs[$key])) {
        $seenPairs[$key] = true;
        $validPairs[] = ['batch' => $b, 'subject' => $s];
      }
    }
    return $validPairs;
  }

  /**
   * Fetch all faculty records for management.
   *
   * @param PDO $db
   * @param PDO $db2
   * @return array
   */
  function fetchFacultyRecords(PDO $db, PDO $db2): array {
    $maxRetriesForFetchingFacultyRecords = 3;
    for ($currentAttemptForFetchingFacultyRecords = 1; $currentAttemptForFetchingFacultyRecords <= $maxRetriesForFetchingFacultyRecords; $currentAttemptForFetchingFacultyRecords++) {
      try {
        $STMT_fetchFaculty = 'SELECT fd.faculty_id,
                                      fd.faculty_usercode,
                                      fd.faculty_name,
                                      fd.faculty_email,
                                      fd.faculty_username,
                                      fd.faculty_bio,
                                      fd.faculty_reference_code,
                                      fc.faculty_account_activation_status,
                                      fc.faculty_batch_subject_map,
                                      ft.faculty_account_creation_timestamp
                                FROM faculty_details fd
                                LEFT JOIN faculty_configurations fc
                                  ON fd.faculty_id = fc.faculty_id
                                LEFT JOIN faculty_timestamps ft
                                  ON fd.faculty_id = ft.faculty_id
                                ORDER BY fd.faculty_id DESC';
        $fetchFaculty = $db->query(query: $STMT_fetchFaculty);
        return $fetchFaculty->fetchAll(mode: PDO::FETCH_ASSOC) ?: [];
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(db2: $db2, errorCode: ERR_FACM_DB_R_001, usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null, userRole: 'admin', url: getCurrentURL(), detail: 'Error fetching faculty records: ' . $ex->getMessage());
          setToast(message: ERR_FACM_DB_R_001['public_msg'], type: 'danger', errorCode: ERR_FACM_DB_R_001['code']);
          return [];
        }
      }
      if ($currentAttemptForFetchingFacultyRecords === $maxRetriesForFetchingFacultyRecords) {
        logAppError(db2: $db2, errorCode: ERR_FACM_DB_R_002, usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null, userRole: 'admin', url: getCurrentURL(), detail: 'Error fetching faculty records: Max retry attempts exhausted.');
        setToast(message: ERR_FACM_DB_R_002['public_msg'], type: 'danger', errorCode: ERR_FACM_DB_R_002['code']);
        return [];
      }
      sleep(seconds: 2 ** $currentAttemptForFetchingFacultyRecords);
    }
    return [];
  }

  /**
   * Check whether another faculty record uses an email.
   *
   * @param PDO $db
   * @param PDO $db2
   * @param string $email
   * @param int $excludeId
   * @return bool
   */
  function isFacultyEmailDuplicate(PDO $db, PDO $db2, string $email, int $excludeId): bool {
    try {
      $stmt = $db->prepare(query: "SELECT 1 FROM faculty_details WHERE faculty_email = :email AND faculty_id != :id LIMIT 1");
      $stmt->execute(params: ['email' => $email, 'id' => $excludeId]);
      return (bool)$stmt->fetchColumn();
    }
    catch (PDOException $ex) {
      logAppError(db2: $db2, errorCode: ERR_FACM_DB_R_003, usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null, userRole: 'admin', url: getCurrentURL(), detail: 'Error checking faculty email duplication: ' . $ex->getMessage());
      return false;
    }
  }

  /**
   * Check whether another faculty record uses a username.
   *
   * @param PDO $db
   * @param PDO $db2
   * @param string|null $username
   * @param int $excludeId
   * @return bool
   */
  function isFacultyUsernameDuplicate(PDO $db, PDO $db2, ?string $username, int $excludeId): bool {
    if (empty($username)) {
      return false;
    }

    try {
      $stmt = $db->prepare(query: "SELECT 1 FROM faculty_details WHERE faculty_username = :username AND faculty_id != :id LIMIT 1");
      $stmt->execute(params: ['username' => $username, 'id' => $excludeId]);
      return (bool)$stmt->fetchColumn();
    }
    catch (PDOException $ex) {
      logAppError(db2: $db2, errorCode: ERR_FACM_DB_R_003, usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null, userRole: 'admin', url: getCurrentURL(), detail: 'Error checking faculty username duplication: ' . $ex->getMessage());
      return false;
    }
  }

  /**
   * @param PDO $db1
   * @param string $email
   * @param string $name
   * @param string $password
   * @param string $refCode
   * @param string $batchDetails
   * @param string $timestamp
   * @param PDO $db2
   * @return void
   */
  function insertFacultyRecords(PDO $db1, string $email, string $name, string $password, string $refCode, string $batchDetails, string $timestamp, PDO $db2): void {
    $maxRetriesForInsertingFacultyData = 3;

    for ($currentAttemptForInsertingFacultyData = 1; $currentAttemptForInsertingFacultyData <= $maxRetriesForInsertingFacultyData; $currentAttemptForInsertingFacultyData++) {
      try {
        $db1->beginTransaction();

        $STMT_insertFacultyDetails = 'INSERT INTO faculty_details (faculty_email, faculty_name, faculty_password, faculty_reference_code)
                                    VALUES (:faculty_email, :faculty_name, :faculty_password, :faculty_reference_code)';
        $insertFacultyDetails = $db1->prepare(query: $STMT_insertFacultyDetails);
        $insertFacultyDetails->bindValue(param: ':faculty_email', value: $email);
        $insertFacultyDetails->bindValue(param: ':faculty_name', value: $name);
        $insertFacultyDetails->bindValue(param: ':faculty_password', value: $password);
        $insertFacultyDetails->bindValue(param: ':faculty_reference_code', value: $refCode);
        $insertFacultyDetails->execute();

        $facultyId = (int)$db1->lastInsertId();
        $facultyUsercode = generateUserCode(userRole: 'faculty', id: $facultyId);

        $STMT_updateFacultyUsercode = 'UPDATE faculty_details 
                                     SET faculty_usercode = :faculty_usercode 
                                     WHERE faculty_id = :faculty_id
                                     LIMIT 1';
        $updateFacultyUsercode = $db1->prepare(query: $STMT_updateFacultyUsercode);
        $updateFacultyUsercode->bindValue(param: ':faculty_usercode', value: $facultyUsercode);
        $updateFacultyUsercode->bindValue(param: ':faculty_id', value: $facultyId, type: PDO::PARAM_INT);
        $updateFacultyUsercode->execute();

        $STMT_insertFacultyConfig = 'INSERT INTO faculty_configurations (faculty_id, faculty_usercode, faculty_email, faculty_account_activation_status, faculty_batch_subject_map, faculty_has_updated_username, faculty_has_updated_account_profile, faculty_has_updated_password, faculty_has_opted_email_communication)
                                   VALUES (:faculty_id, :faculty_usercode, :faculty_email, 1, :faculty_batch_subject_map, 0, 0, 0, 1)';
        $insertFacultyConfig = $db1->prepare(query: $STMT_insertFacultyConfig);
        $insertFacultyConfig->bindValue(param: ':faculty_id', value: $facultyId, type: PDO::PARAM_INT);
        $insertFacultyConfig->bindValue(param: ':faculty_usercode', value: $facultyUsercode);
        $insertFacultyConfig->bindValue(param: ':faculty_email', value: $email);
        $insertFacultyConfig->bindValue(param: ':faculty_batch_subject_map', value: $batchDetails);
        $insertFacultyConfig->execute();

        $STMT_insertFacultyTimestamps = 'INSERT INTO faculty_timestamps (faculty_id, faculty_usercode, faculty_email, faculty_account_creation_timestamp)
                                       VALUES (:faculty_id, :faculty_usercode, :faculty_email, :faculty_account_creation_timestamp)';
        $insertFacultyTimestamps = $db1->prepare(query: $STMT_insertFacultyTimestamps);
        $insertFacultyTimestamps->bindValue(param: ':faculty_id', value: $facultyId, type: PDO::PARAM_INT);
        $insertFacultyTimestamps->bindValue(param: ':faculty_usercode', value: $facultyUsercode);
        $insertFacultyTimestamps->bindValue(param: ':faculty_email', value: $email);
        $insertFacultyTimestamps->bindValue(param: ':faculty_account_creation_timestamp', value: $timestamp);
        $insertFacultyTimestamps->execute(); // DB Operations end.

        $isRegistrationEmailQueued = queueFacultyRegistrationEmail(db2: $db2, usercode: $facultyUsercode, email: $email, refCode: $refCode);

        if (!$isRegistrationEmailQueued) {
          $db1->rollBack();

          if ($currentAttemptForInsertingFacultyData === $maxRetriesForInsertingFacultyData) {
            logAppError(
              db2: $db2,
              errorCode: ERR_FACM_ML_S_001,
              usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
              userRole: getUserRoleUsingUsercode(usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null),
              url: getCurrentURL(),
              detail: 'Failed to queue faculty registration email.'
            );
            setToast(message: 'Failed to create account due to email queuing error.', type: 'danger');
            return;
          }

          sleep(seconds: 2 ** $currentAttemptForInsertingFacultyData);
          continue;
        }

        $db1->commit();
        setToast(message: 'Faculty account created successfully.', type: 'success');
        return;
      }
      catch (PDOException $ex) {
        if($db1->inTransaction()) $db1->rollBack();

        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_FACM_DB_W_001,
            usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
            userRole: getUserRoleUsingUsercode(usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null),
            url: getCurrentURL(),
            detail: 'Error creating faculty record: ' . $ex->getMessage()
          );
          setToast(message: ERR_FACM_DB_W_001['public_msg'], type: 'danger', errorCode: ERR_FACM_DB_W_001['code']);
          return; // Terminal failure, exit function
        }

        if ($currentAttemptForInsertingFacultyData === $maxRetriesForInsertingFacultyData) {
          logAppError(
            db2: $db2,
            errorCode: ERR_FACM_DB_W_002,
            usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
            userRole: getUserRoleUsingUsercode(usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null),
            url: getCurrentURL(),
            detail: 'Error creating faculty record: Max retry attempts exhausted.'
          );
          setToast(message: ERR_FACM_DB_W_002['public_msg'], type: 'danger', errorCode: ERR_FACM_DB_W_002['code']);
          return; // Terminal failure, exit function
        }

        sleep(seconds: 2 ** $currentAttemptForInsertingFacultyData);
      }
    }
  }

  /**
   * @param PDO $db1
   * @param int $editId
   * @param string $editName
   * @param string $editEmail
   * @param string|null $finalUsername
   * @param string|null $finalBio
   * @param int $editActivation
   * @param string $editBatchValue
   * @param PDO $db2
   * @return void
   */
  function updateFacultyRecords(PDO $db1, int $editId, string $editName, string $editEmail, ?string $finalUsername, ?string $finalBio, int $editActivation, string $editBatchValue, PDO $db2): void {
    $maxRetriesForUpdatingFacultyRecord = 3;

    for ($currentAttemptForUpdatingFacultyRecord = 1; $currentAttemptForUpdatingFacultyRecord <= $maxRetriesForUpdatingFacultyRecord; $currentAttemptForUpdatingFacultyRecord++) {
      try {
        $db1->beginTransaction();

        $STMT_updateFacultyDetails = 'UPDATE faculty_details
                                    SET faculty_name     = :name,
                                        faculty_email    = :email,
                                        faculty_username = :username,
                                        faculty_bio      = :bio
                                    WHERE faculty_id = :id
                                    LIMIT 1';
        $updateFacultyDetails = $db1->prepare(query: $STMT_updateFacultyDetails);
        $updateFacultyDetails->bindValue(param: ':name', value: $editName);
        $updateFacultyDetails->bindValue(param: ':email', value: $editEmail);
        $updateFacultyDetails->bindValue(param: ':username', value: $finalUsername, type: !empty($finalUsername) ? PDO::PARAM_STR : PDO::PARAM_NULL);
        $updateFacultyDetails->bindValue(param: ':bio', value: $finalBio, type: !empty($finalBio) ? PDO::PARAM_STR : PDO::PARAM_NULL);
        $updateFacultyDetails->bindValue(param: ':id', value: $editId, type: PDO::PARAM_INT);
        $updateFacultyDetails->execute();

        $STMT_updateFacultyConfig = 'UPDATE faculty_configurations
                                   SET faculty_account_activation_status = :status,
                                       faculty_email                     = :email,
                                       faculty_batch_subject_map        = :batch_list
                                   WHERE faculty_id = :id
                                   LIMIT 1';
        $updateFacultyConfig = $db1->prepare(query: $STMT_updateFacultyConfig);
        $updateFacultyConfig->bindValue(param: ':status', value: $editActivation, type: PDO::PARAM_INT);
        $updateFacultyConfig->bindValue(param: ':email', value: $editEmail);
        $updateFacultyConfig->bindValue(param: ':batch_list', value: $editBatchValue);
        $updateFacultyConfig->bindValue(param: ':id', value: $editId, type: PDO::PARAM_INT);
        $updateFacultyConfig->execute();

        $STMT_updateFacultyTimestamps = 'UPDATE faculty_timestamps
                                       SET faculty_email = :email
                                       WHERE faculty_id = :id
                                       LIMIT 1';
        $updateFacultyTimestamps = $db1->prepare(query: $STMT_updateFacultyTimestamps);
        $updateFacultyTimestamps->bindValue(param: ':email', value: $editEmail);
        $updateFacultyTimestamps->bindValue(param: ':id', value: $editId, type: PDO::PARAM_INT);
        $updateFacultyTimestamps->execute();

        $db1->commit();
        setToast(message: 'Faculty record updated successfully.', type: 'success');
        return;

      } catch (PDOException $ex) {
        if ($db1->inTransaction()) {
          $db1->rollBack();
        }

        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_FACM_DB_W_003,
            usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
            userRole: getUserRoleUsingUsercode(usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null),
            url: getCurrentURL(),
            detail: 'Error updating faculty record: ' . $ex->getMessage()
          );
          setToast(message: ERR_FACM_DB_W_003['public_msg'], type: 'danger', errorCode: ERR_FACM_DB_W_003['code']);
          return;
        }

        if ($currentAttemptForUpdatingFacultyRecord === $maxRetriesForUpdatingFacultyRecord) {
          logAppError(
            db2: $db2,
            errorCode: ERR_FACM_DB_W_004,
            usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
            userRole: getUserRoleUsingUsercode(usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null),
            url: getCurrentURL(),
            detail: 'Error updating faculty record: Max retry attempts exhausted.'
          );
          setToast(message: ERR_FACM_DB_W_004['public_msg'], type: 'danger', errorCode: ERR_FACM_DB_W_004['code']);
          return;
        }

        sleep(seconds: 2 ** $currentAttemptForUpdatingFacultyRecord);
      }
    }
  }

  /**
   * @param PDO $db1
   * @param PDO $db2
   * @param int $deleteId
   * @return void
   */
  function deleteFacultyRecord(PDO $db1, PDO $db2, int $deleteId): void {
    $maxRetriesForDeletingFacultyRecord = 3;

    for ($currentAttemptForDeletingFacultyRecord = 1; $currentAttemptForDeletingFacultyRecord <= $maxRetriesForDeletingFacultyRecord; $currentAttemptForDeletingFacultyRecord++) {
      try {
        $db1->beginTransaction();

        $generatedUsercode = generateUserCode(userRole: 'faculty', id: $deleteId);

        foreach (['faculty_configurations', 'faculty_timestamps', 'faculty_devicedetails'] as $table) {
          $stmt = $db1->prepare(query: "DELETE FROM $table WHERE faculty_usercode = :usercode");
          $stmt->bindValue(param: ':usercode', value: $generatedUsercode);
          $stmt->execute();
        }

        $STMT_deleteFacultyDetails = 'DELETE FROM faculty_details WHERE faculty_usercode = :usercode LIMIT 1';
        $deleteFacultyDetails = $db1->prepare(query: $STMT_deleteFacultyDetails);
        $deleteFacultyDetails->bindValue(param: ':usercode', value: $generatedUsercode);
        $deleteFacultyDetails->execute();

        $db1->commit();
        setToast(message: 'Faculty record deleted successfully.', type: 'success');
        return;

      } catch (PDOException $ex) {
        if ($db1->inTransaction()) {
          $db1->rollBack();
        }

        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_FACM_DB_W_005,
            usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
            userRole: getUserRoleUsingUsercode(usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null),
            url: getCurrentURL(),
            detail: 'Error deleting faculty record: ' . $ex->getMessage()
          );
          setToast(message: ERR_FACM_DB_W_005['public_msg'], type: 'danger', errorCode: ERR_FACM_DB_W_005['code']);
          return;
        }

        if ($currentAttemptForDeletingFacultyRecord === $maxRetriesForDeletingFacultyRecord) {
          logAppError(
            db2: $db2,
            errorCode: ERR_FACM_DB_W_006,
            usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
            userRole: getUserRoleUsingUsercode(usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null),
            url: getCurrentURL(),
            detail: 'Error deleting faculty record: Max retry attempts exhausted.'
          );
          setToast(message: ERR_FACM_DB_W_006['public_msg'], type: 'danger', errorCode: ERR_FACM_DB_W_006['code']);
          return;
        }

        sleep(seconds: 2 ** $currentAttemptForDeletingFacultyRecord);
      }
    }
  }
