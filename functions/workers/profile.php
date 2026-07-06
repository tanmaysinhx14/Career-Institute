<?php
  /**
   * Fetch active device sessions for a user.
   *
   * @param PDO $db
   * @param PDO $db2
   * @param string $role
   * @param string $usercode
   * @return array
   */
  function fetchActiveSessions(PDO $db, PDO $db2, string $role, string $usercode): array {
    $roleMap = getRoleDatabaseMap(userRole: $role);
    if (is_null(value: $roleMap)) return [];

    $maxRetriesForFetchingActiveSessions = 3;
    for ($currentAttemptForFetchingActiveSessions = 1; $currentAttemptForFetchingActiveSessions <= $maxRetriesForFetchingActiveSessions; $currentAttemptForFetchingActiveSessions++) {
      try {
        $stmt = $db->prepare(
          query: 'SELECT ' . $roleMap['device_session_column'] . ' AS session_id,
              ' . $role . '_browser AS browser,
              ' . $role . '_platform AS platform,
              ' . $role . '_device_type AS device_type,
              ' . $role . '_IP_address AS ip_address,
              ' . $role . '_session_creation_timestamp AS created_at,
              ' . $role . '_session_expire_timestamp AS expires_at,
              ' . $roleMap['remember_me_column'] . ' AS remember_me
      FROM ' . $roleMap['device_table'] . '
      WHERE ' . $roleMap['usercode_column'] . ' = :usercode
      ORDER BY ' . $role . '_session_creation_timestamp DESC'
        );
        $stmt->bindValue(param: ':usercode', value: $usercode);
        $stmt->execute();
        return $stmt->fetchAll(mode: PDO::FETCH_ASSOC) ?: [];
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(db2: $db2, errorCode: ERR_PROF_DB_R_001, usercode: $usercode, userRole: $role, url: getCurrentURL(), detail: 'Error fetching active sessions: ' . $ex->getMessage());
          setToast(message: ERR_PROF_DB_R_001['public_msg'], type: 'danger', errorCode: ERR_PROF_DB_R_001['code']);
          return [];
        }
      }
      if ($currentAttemptForFetchingActiveSessions === $maxRetriesForFetchingActiveSessions) {
        logAppError(db2: $db2, errorCode: ERR_PROF_DB_R_002, usercode: $usercode, userRole: $role, url: getCurrentURL(), detail: 'Error fetching active sessions: Max retry attempts exhausted.');
        setToast(message: ERR_PROF_DB_R_002['public_msg'], type: 'danger', errorCode: ERR_PROF_DB_R_002['code']);
        return [];
      }
      sleep(seconds: 2 ** $currentAttemptForFetchingActiveSessions);
    }
    return [];
  }

  /**
   * @param string $lastUpdatedAt
   * @return bool
   */
  function isEligibleForBatchChange(string $lastUpdatedAt): bool {
    $lastUpdate = parseStoredTimestamp(inputTimestamp: $lastUpdatedAt);

    if (is_null(value: $lastUpdate)) {
      return false;
    }

    $year = (int)$lastUpdate->format(format: 'Y');
    $month = (int)$lastUpdate->format(format: 'm');

    $unlockYear = ($month >= 4) ? ($year + 1) : $year;
    try {
      $unlockDate = new DateTimeImmutable(datetime: $unlockYear . '-04-01 00:00:00', timezone: new DateTimeZone(timezone: 'Asia/Kolkata'));
    }
    catch (Exception) {
      return false;
    }

    try {
      return (new DateTimeImmutable(datetime: 'now', timezone: new DateTimeZone(timezone: 'Asia/Kolkata'))) >= $unlockDate;
    }
    catch (Exception) {
      return false;
    }
  }

  /**
   * Runs profile backend actions and fetches render data.
   *
   * @param PDO $db1
   * @param PDO $db2
   * @param array $userRecord
   * @param string|null $currentUserRole
   * @return array
   */
  function runProfileBackend(PDO $db1, PDO $db2, array $userRecord, ?string $currentUserRole): array {
    $activeBatchesRaw = retrieveActiveBatchlist(db2: $db2);
    $activeBatches = json_decode(json: $activeBatchesRaw['value'] ?? '[]', associative: true) ?: [];

    if ($currentUserRole === 'student') { // For Students
      $isProfileEditable = getSecondsPassed(inputTimestamp: $userRecord['student_profile_updating_timestamp']) >= 86400;
      $isBatchEditable = isEligibleForBatchChange(lastUpdatedAt: $userRecord['student_batch_updating_timestamp']);
      $profileComplete = checkForEquality(value1: $userRecord['student_has_updated_username'], value2: 1, equalityType: 'strict');

      function canSubmitStudentProfileForm(PDO $db1, PDO $db2, string $usercode): bool {
        $rateLimit = getUserTimestampRateLimitStatus(db1: $db1, role: 'student', usercode: $usercode, cname: 'student_profile_rate_limit_timestamp', cooldownSeconds: 60, db2: $db2);

        if (($rateLimit['limited'] ?? false) === true) {
          setToast(message: 'Please wait ' . max(1, (int)($rateLimit['retry_after'] ?? 0)) . ' seconds before submitting another profile change.', type: 'danger');
          return false;
        }

        touchUserRateLimitTimestamp(db1: $db1, role: 'student', usercode: $usercode, cname: 'student_profile_rate_limit_timestamp', db2: $db2);
        return true;
      }

      if (isset($_POST['saveAdditionalDetails'])) {
        $updatedUsername = normalizeInput(value: $_POST['updatedUsername'] ?? null);
        $updatedFatherName = normalizeInput(value: $_POST['fatherName'] ?? null);
        $updatedGuardianName = normalizeInput(value: $_POST['guardianName'] ?? null);
        $batchDetails = normalizeInput(value: $_POST['batchDetails'] ?? null);
        $updatedSchoolName = normalizeInput(value: $_POST['schoolName'] ?? null);
        $updatedStudentBio = normalizeInput(value: $_POST['studentBio'] ?? null);
        $csrfTokenValue = isset($_POST['csrf_token']) ? normalizeInput(value: $_POST['csrf_token']) : null;

        if (validateCSRFToken(token: $csrfTokenValue)) { // CSRF Validation
          unsetCsrfToken(token: $csrfTokenValue);

          if (canSubmitStudentProfileForm(db1: $db1, db2: $db2, usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null)) { // Profile Rate Limiting

            if (!$profileComplete && !validateUsername(username: $updatedUsername)) {
              setToast(message: 'Enter Username according to the Instructions provided.', type: 'danger');
            }

            // student_batch_details is intentionally omitted from validation and the UPDATE query here.
            // By design, first-time users cannot modify their pre-assigned batch. Batch edits unlock only after the 24-hour cooldown.
            elseif (!$profileComplete) {
              $usernameCheckStatus = checkUserRecord(db1: $db1, tname: 'student_details', conditions: ['student_username' => $updatedUsername], db2: $db2);

              if (checkForEquality(value1: $usernameCheckStatus, value2: true, equalityType: 'strict')) {
                setToast(message: 'This Username has already been taken. Please try another one.', type: 'danger');
              }
              elseif (!validateRequiredFormFields(fields: [$updatedFatherName, $updatedGuardianName, $updatedSchoolName])) {
                setToast(message: 'One or more required fields are empty!', type: 'danger');
              }
              else {
                $currentTimestamp = getCurrentTimestamp();

                $maxRetriesForProfileCreation = 3;
                for ($currentAttemptForProfileCreation = 1; $currentAttemptForProfileCreation <= $maxRetriesForProfileCreation; $currentAttemptForProfileCreation++) {
                  try {
                    $db1->beginTransaction();

                    $STMT_firstTimeStudentDetails = 'UPDATE student_details
                                                     SET student_username       = :student_username,
                                                         student_father_name    = :student_father_name,
                                                         student_guardian_name  = :student_guardian_name,
                                                         student_school_name    = :student_school_name,
                                                         student_bio            = :student_bio
                                                     WHERE student_usercode = :student_usercode';
                    $firstTimeStudentDetails = $db1->prepare(query: $STMT_firstTimeStudentDetails);
                    $firstTimeStudentDetails->bindValue(param: ':student_username', value: $updatedUsername);
                    $firstTimeStudentDetails->bindValue(param: ':student_father_name', value: $updatedFatherName);
                    $firstTimeStudentDetails->bindValue(param: ':student_guardian_name', value: $updatedGuardianName);
                    $firstTimeStudentDetails->bindValue(param: ':student_school_name', value: $updatedSchoolName);
                    $firstTimeStudentDetails->bindValue(param: ':student_bio', value: $updatedStudentBio);
                    $firstTimeStudentDetails->bindValue(param: ':student_usercode', value: $_SESSION['usercode']);
                    $firstTimeStudentDetails->execute();

                    $STMT_firstTimeStudentConfigurations = 'UPDATE student_configurations
                                                            SET student_has_updated_username       = :student_has_updated_username,
                                                                student_has_updated_account_profile = :student_has_updated_account_profile
                                                            WHERE student_usercode = :student_usercode';
                    $firstTimeStudentConfigurations = $db1->prepare(query: $STMT_firstTimeStudentConfigurations);
                    $firstTimeStudentConfigurations->bindValue(param: ':student_has_updated_username', value: 1, type: PDO::PARAM_BOOL);
                    $firstTimeStudentConfigurations->bindValue(param: ':student_has_updated_account_profile', value: 1, type: PDO::PARAM_INT);
                    $firstTimeStudentConfigurations->bindValue(param: ':student_usercode', value: $_SESSION['usercode']);
                    $firstTimeStudentConfigurations->execute();

                    $STMT_firstTimeStudentTimestamps = 'UPDATE student_timestamps
                                                        SET student_profile_updating_timestamp = :student_profile_updating_timestamp
                                                        WHERE student_usercode = :student_usercode';
                    $firstTimeStudentTimestamps = $db1->prepare(query: $STMT_firstTimeStudentTimestamps);
                    $firstTimeStudentTimestamps->bindValue(param: ':student_profile_updating_timestamp', value: $currentTimestamp);
                    $firstTimeStudentTimestamps->bindValue(param: ':student_usercode', value: $_SESSION['usercode']);
                    $firstTimeStudentTimestamps->execute();

                    if ($db1->commit()) {
                      setToast(message: 'Profile created successfully.', type: 'success');
                      redirectTo(url: './');
                      // Redirect To Function is equivalent of using break; statement
                    }
                  }
                  catch (PDOException $ex) {
                    if ($db1->inTransaction()) {
                      $db1->rollBack();
                    }

                    if (!isRetryablePdoException(ex: $ex)) {
                      setToast(message: ERR_PROF_DB_W_001['public_msg'], type: 'danger', errorCode: ERR_PROF_DB_W_001['code']);
                      logAppError(
                        db2: $db2,
                        errorCode: ERR_PROF_DB_W_001,
                        usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
                        userRole: 'student',
                        url: getCurrentURL(),
                        detail: 'Error occurred while Creating Student Profile: ' . $ex->getMessage()
                      );
                      break;
                    }

                    if ($currentAttemptForProfileCreation === $maxRetriesForProfileCreation) {
                      setToast(message: ERR_PROF_DB_W_001['public_msg'], type: 'danger', errorCode: ERR_PROF_DB_W_001['code']);
                      break;
                    }

                    sleep(seconds: 2 ** $currentAttemptForProfileCreation);
                  }
                }
              }
            }

            elseif ($isProfileEditable) {
              $currentTimestamp = getCurrentTimestamp();

              // Strict backend validation using in_array() ensures the POSTed batch exactly matches an active batch.
              // This prevents arbitrary string injection if a user bypasses the frontend dropdown.
              if ($isBatchEditable) {
                $isProfileFormFieldsValidated = (validateRequiredFormFields(fields: [$updatedFatherName, $updatedGuardianName, $batchDetails, $updatedSchoolName]) && (in_array(needle: $batchDetails, haystack: $activeBatches, strict: true)));
              }
              if ($isBatchEditable) {
                $isProfileFormFieldsValidated = (validateRequiredFormFields(fields: [$updatedFatherName, $updatedGuardianName, $batchDetails, $updatedSchoolName]) && (in_array(needle: $batchDetails, haystack: $activeBatches, strict: true)));
              }
              else {
                $isProfileFormFieldsValidated = validateRequiredFormFields(fields: [$updatedFatherName, $updatedGuardianName, $updatedSchoolName]);
              }
              if ($isProfileFormFieldsValidated) {
                $maxRetriesForUpdatingProfileDetails = 3;
                for ($currentAttemptForUpdatingProfileDetails = 1; $currentAttemptForUpdatingProfileDetails <= $maxRetriesForUpdatingProfileDetails; $currentAttemptForUpdatingProfileDetails++) {
                  try {
                    $db1->beginTransaction();

                    if ($isBatchEditable) {
                      $STMT_updateStudentDetails = 'UPDATE student_details
                                                    SET student_father_name      = :student_father_name,
                                                        student_guardian_name    = :student_guardian_name,
                                                        student_batch_details    = :student_batch_details,
                                                        student_school_name      = :student_school_name,
                                                        student_bio              = :student_bio
                                                    WHERE student_usercode = :student_usercode';
                    }
                    else {
                      $STMT_updateStudentDetails = 'UPDATE student_details
                                                    SET student_father_name      = :student_father_name,
                                                        student_guardian_name    = :student_guardian_name,
                                                        student_school_name      = :student_school_name,
                                                        student_bio              = :student_bio
                                                    WHERE student_usercode = :student_usercode';
                    }

                    $update_studentDetails = $db1->prepare(query: $STMT_updateStudentDetails);
                    $update_studentDetails->bindValue(param: ':student_father_name', value: $updatedFatherName);
                    $update_studentDetails->bindValue(param: ':student_guardian_name', value: $updatedGuardianName);
                    if ($isBatchEditable) {
                      $update_studentDetails->bindValue(param: ':student_batch_details', value: $batchDetails);
                    }
                    $update_studentDetails->bindValue(param: ':student_school_name', value: $updatedSchoolName);
                    $update_studentDetails->bindValue(param: ':student_bio', value: $updatedStudentBio);
                    $update_studentDetails->bindValue(param: ':student_usercode', value: $_SESSION['usercode']);
                    $update_studentDetails->execute();

                    if ($isBatchEditable) {
                      $STMT_uploadProfileUpdationTimestamp = 'UPDATE student_timestamps
                                                              SET student_profile_updating_timestamp = :student_profile_updating_timestamp,
                                                                  student_batch_updating_timestamp   = :student_batch_updating_timestamp
                                                              WHERE student_usercode = :student_usercode';
                    }
                    else {
                      $STMT_uploadProfileUpdationTimestamp = 'UPDATE student_timestamps
                                                              SET student_profile_updating_timestamp = :student_profile_updating_timestamp
                                                              WHERE student_usercode = :student_usercode';
                    }

                    $uploadProfileUpdationTimestamp = $db1->prepare(query: $STMT_uploadProfileUpdationTimestamp);
                    $uploadProfileUpdationTimestamp->bindValue(param: ':student_profile_updating_timestamp', value: $currentTimestamp);
                    if ($isBatchEditable) {
                      $uploadProfileUpdationTimestamp->bindValue(param: ':student_batch_updating_timestamp', value: $currentTimestamp);
                    }
                    $uploadProfileUpdationTimestamp->bindValue(param: ':student_usercode', value: $_SESSION['usercode']);
                    $uploadProfileUpdationTimestamp->execute();

                    if ($db1->commit()) {
                      setToast(message: 'Profile Details updated successfully.', type: 'success');
                      redirectTo(url: './');
                      // Redirect To Function is equivalent of using break; statement
                    }
                  }
                  catch (PDOException $ex) {
                    if ($db1->inTransaction()) {
                      $db1->rollBack();
                    }

                    if (!isRetryablePdoException(ex: $ex)) {
                      setToast(message: ERR_PROF_DB_W_002['public_msg'], type: 'danger', errorCode: ERR_PROF_DB_W_002['code']);
                      logAppError(
                        db2: $db2,
                        errorCode: ERR_PROF_DB_W_002,
                        usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
                        userRole: 'student',
                        url: getCurrentURL(),
                        detail: 'Error occurred while Updating Additional Details: ' . $ex->getMessage()
                      );
                      break;
                    }

                    if ($currentAttemptForUpdatingProfileDetails === $maxRetriesForUpdatingProfileDetails) {
                      setToast(message: ERR_PROF_DB_W_002['public_msg'], type: 'danger', errorCode: ERR_PROF_DB_W_002['code']);
                      break;
                    }

                    sleep(seconds: 2 ** $currentAttemptForUpdatingProfileDetails);
                  }
                }
              }
              else {
                setToast(message: 'One or more required fields cannot be validated!', type: 'danger');
              }
            }
            else {
              setToast(message: 'Profile Details can be changed again after 1 day!', type: 'danger');
            }
          }
        }
        else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
      }

      elseif (isset($_POST['saveConfigurations'])) {
        $csrfTokenValue = isset($_POST['csrf_token']) ? normalizeInput(value: $_POST['csrf_token']) : null;

        if (validateCSRFToken(token: $csrfTokenValue)) { // CSRF Validation
          unsetCsrfToken(token: $csrfTokenValue);

          if (canSubmitStudentProfileForm(db1: $db1, db2: $db2, usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null)) {
            $maxAttemptsForUpdatingEmailPreference = 3;

            for ($currentAttemptForUpdatingEmailPreference = 1; $currentAttemptForUpdatingEmailPreference <= $maxAttemptsForUpdatingEmailPreference; $currentAttemptForUpdatingEmailPreference++) {
              try {
                $STMT_updateStudentEmailPreference = 'UPDATE student_configurations
                                          SET student_has_opted_email_communication = :student_has_opted_email_communication
                                          WHERE student_usercode = :student_usercode
                                          LIMIT 1';
                $updateStudentEmailPreference = $db1->prepare(query: $STMT_updateStudentEmailPreference);
                $updateStudentEmailPreference->bindValue(param: ':student_has_opted_email_communication', value: isset($_POST['emailConfiguration']) ? 1 : 0, type: PDO::PARAM_INT);
                $updateStudentEmailPreference->bindValue(param: ':student_usercode', value: $_SESSION['usercode']);

                if ($updateStudentEmailPreference->execute()) {
                  setToast(message: 'Email Communication Preference saved successfully.', type: 'success');
                  redirectTo(url: './');

                  // Redirect To Function is equivalent of using break; statement
                }
              }
              catch (PDOException $ex) {
                if (!isRetryablePdoException(ex: $ex)) {
                  setToast(message: ERR_PROF_DB_W_003['public_msg'], type: 'danger', errorCode: ERR_PROF_DB_W_003['code']);
                  logAppError(
                    db2: $db2,
                    errorCode: ERR_PROF_DB_W_003,
                    usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
                    userRole: 'student',
                    url: getCurrentURL(),
                    detail: 'Error occurred while updating Email Preference: ' . $ex->getMessage()
                  );
                  break;
                }

                if ($currentAttemptForUpdatingEmailPreference === $maxAttemptsForUpdatingEmailPreference) {
                  setToast(message: ERR_PROF_DB_W_003['public_msg'], type: 'danger', errorCode: ERR_PROF_DB_W_003['code']);
                  break;
                }

                sleep(seconds: 2 ** $currentAttemptForUpdatingEmailPreference);
              }
            }
          }
        }
        else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
      }
    }

    if ($currentUserRole === 'faculty') { // For Faculties
      $isProfileEditable = getSecondsPassed(inputTimestamp: $userRecord['faculty_profile_updating_timestamp']) >= 86400;

      $isUsernameEditable = checkForEquality(value1: $userRecord['faculty_has_updated_username'], value2: 0, equalityType: 'strict');
      $profileComplete = checkForEquality(value1: $userRecord['faculty_has_updated_username'], value2: 1, equalityType: 'strict');

      function canSubmitFacultyProfileForm(PDO $db1, PDO $db2, string $usercode): bool {
        $rateLimit = getUserTimestampRateLimitStatus(db1: $db1, role: 'faculty', usercode: $usercode, cname: 'faculty_profile_rate_limit_timestamp', cooldownSeconds: 60, db2: $db2);

        if (($rateLimit['limited'] ?? false) === true) {
          setToast(message: 'Please wait ' . max(1, (int)($rateLimit['retry_after'] ?? 0)) . ' seconds before submitting another profile change.', type: 'danger');
          return false;
        }

        touchUserRateLimitTimestamp(db1: $db1, role: 'faculty', usercode: $usercode, cname: 'faculty_profile_rate_limit_timestamp', db2: $db2);
        return true;
      }

      if (isset($_POST['saveFacultyProfileBtn'])) {
        $updatedName = normalizeInput(value: $_POST['facultyName'] ?? null);
        $updatedBio = normalizeInput(value: $_POST['facultyBio'] ?? null);
        $updatedUsername = normalizeInput(value: $_POST['facultyUsername'] ?? null);
        $csrfTokenValue = isset($_POST['csrf_token']) ? normalizeInput(value: $_POST['csrf_token']) : null;

        if (validateCSRFToken(token: $csrfTokenValue)) { // CSRF Validation
          unsetCsrfToken(token: $csrfTokenValue);

          if (canSubmitFacultyProfileForm(db1: $db1, db2: $db2, usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null)) {
            if (!$profileComplete && !validateUsername(username: $updatedUsername)) {
              setToast(message: 'Enter a valid Username (3–16 alphanumeric characters, must contain at least one letter and one number).', type: 'danger');
            }
            elseif (!$profileComplete) {
              $usernameExists = checkUserRecord(db1: $db1, tname: 'faculty_details', conditions: ['faculty_username' => $updatedUsername], db2: $db2);

              if (checkForEquality(value1: $usernameExists, value2: true, equalityType: 'strict')) {
                setToast(message: 'This Username has already been taken. Please try another one.', type: 'danger');
              }
              elseif (!validateRequiredFormFields(fields: [$updatedName])) {
                setToast(message: 'Name is required.', type: 'danger');
              }
              else {
                $maxRetriesForUpdatingProfileDetails = 3;
                for ($currentAttemptForUpdatingProfileDetails = 1; $currentAttemptForUpdatingProfileDetails <= $maxRetriesForUpdatingProfileDetails; $currentAttemptForUpdatingProfileDetails++) {
                  try {
                    $db1->beginTransaction();

                    $db1->prepare(
                      query: 'UPDATE faculty_details
                SET faculty_username = :username,
                    faculty_name     = :name,
                    faculty_bio      = :bio
                WHERE faculty_usercode = :usercode')->execute(params: [':username' => $updatedUsername, ':name' => $updatedName, ':bio' => $updatedBio, ':usercode' => $_SESSION['usercode'],]);

                    $db1->prepare(
                      query: 'UPDATE faculty_configurations
                SET faculty_has_updated_username        = 1,
                    faculty_has_updated_account_profile = 1
                WHERE faculty_usercode = :usercode')->execute(params: [':usercode' => $_SESSION['usercode']]);

                    $db1->prepare(
                      query: 'UPDATE faculty_timestamps
                SET faculty_profile_updating_timestamp = :ts
                WHERE faculty_usercode = :usercode')->execute(params: [':ts' => getCurrentTimestamp(), ':usercode' => $_SESSION['usercode'],]);

                    if ($db1->commit()) {
                      setToast(message: 'Profile saved successfully.', type: 'success');
                      redirectTo(url: './');
                      // Redirect To Function is equivalent of using break; statement
                    }
                  }
                  catch (PDOException $ex) {
                    if ($db1->inTransaction()) {
                      $db1->rollBack();
                    }

                    if (!isRetryablePdoException(ex: $ex)) {
                      setToast(message: ERR_PROF_DB_W_004['public_msg'], type: 'danger', errorCode: ERR_PROF_DB_W_004['code']);
                      logAppError(
                        db2: $db2,
                        errorCode: ERR_PROF_DB_W_004,
                        usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
                        userRole: 'faculty',
                        url: getCurrentURL(),
                        detail: 'Faculty first-time profile save error: ' . $ex->getMessage()
                      );
                      break;
                    }

                    if ($currentAttemptForUpdatingProfileDetails === $maxRetriesForUpdatingProfileDetails) {
                      setToast(message: ERR_PROF_DB_W_004['public_msg'], type: 'danger', errorCode: ERR_PROF_DB_W_004['code']);
                      break;
                    }

                    sleep(seconds: 2 ** $currentAttemptForUpdatingProfileDetails);
                  }
                }
              }
            }
            else {
              if (!$isProfileEditable) {
                setToast(message: 'Profile Details can only be changed once per day.', type: 'danger');
              }
              elseif (!validateRequiredFormFields(fields: [$updatedName])) {
                setToast(message: 'Name is required.', type: 'danger');
              }
              else {
                $maxRetriesForUpdatingProfileDetails = 3;
                for ($currentAttemptForUpdatingProfileDetails = 1; $currentAttemptForUpdatingProfileDetails <= $maxRetriesForUpdatingProfileDetails; $currentAttemptForUpdatingProfileDetails++) {
                  try {
                    $db1->beginTransaction();

                    $db1->prepare(
                      query: 'UPDATE faculty_details
                SET faculty_name = :name,
                    faculty_bio  = :bio
                WHERE faculty_usercode = :usercode')->execute(params: [':name' => $updatedName, ':bio' => $updatedBio, ':usercode' => $_SESSION['usercode'],]);

                    // Mark profile as updated (idempotent)
                    $db1->prepare(
                      query: 'UPDATE faculty_configurations
                SET faculty_has_updated_account_profile = 1
                WHERE faculty_usercode = :usercode')->execute(params: [':usercode' => $_SESSION['usercode']]);

                    $db1->prepare(
                      query: 'UPDATE faculty_timestamps
                SET faculty_profile_updating_timestamp = :ts
                WHERE faculty_usercode = :usercode')->execute(params: [':ts' => getCurrentTimestamp(), ':usercode' => $_SESSION['usercode'],]);

                    if ($db1->commit()) {
                      setToast(message: 'Profile updated successfully.', type: 'success');
                      redirectTo(url: './');
                      // Redirect To Function is equivalent of using break; statement
                    }
                  }
                  catch (PDOException $ex) {
                    if ($db1->inTransaction()) {
                      $db1->rollBack();
                    }

                    if (!isRetryablePdoException(ex: $ex)) {
                      setToast(message: ERR_PROF_DB_W_005['public_msg'], type: 'danger', errorCode: ERR_PROF_DB_W_005['code']);
                      logAppError(
                        db2: $db2,
                        errorCode: ERR_PROF_DB_W_005,
                        usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
                        userRole: 'faculty',
                        url: getCurrentURL(),
                        detail: 'Faculty profile update error: ' . $ex->getMessage()
                      );
                      break;
                    }

                    if ($currentAttemptForUpdatingProfileDetails === $maxRetriesForUpdatingProfileDetails) {
                      setToast(message: ERR_PROF_DB_W_005['public_msg'], type: 'danger', errorCode: ERR_PROF_DB_W_005['code']);
                      break;
                    }

                    sleep(seconds: 2 ** $currentAttemptForUpdatingProfileDetails);
                  }
                }
              }
            }
          }
        }
        else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
      }

      elseif (isset($_POST['saveConfigurations'])) {
        $csrfTokenValue = isset($_POST['csrf_token']) ? normalizeInput(value: $_POST['csrf_token']) : null;

        if (validateCSRFToken(token: $csrfTokenValue)) { // CSRF Validation
          unsetCsrfToken(token: $csrfTokenValue);

          if (canSubmitFacultyProfileForm(db1: $db1, db2: $db2, usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null)) {
            $emailOptIn = isset($_POST['emailConfiguration']) ? 1 : 0;

            $maxRetriesForUpdatingEmailPreference = 3;
            for ($currentAttemptForUpdatingEmailPreference = 1; $currentAttemptForUpdatingEmailPreference <= $maxRetriesForUpdatingEmailPreference; $currentAttemptForUpdatingEmailPreference++) {
              try {
                $db1->prepare(
                  query: 'UPDATE faculty_configurations
                SET faculty_has_opted_email_communication = :opt
                WHERE faculty_usercode = :usercode
                LIMIT 1')->execute(params: [':opt' => $emailOptIn, ':usercode' => $_SESSION['usercode'],]);

                setToast(message: 'Email Communication Preference saved successfully.', type: 'success');
                redirectTo(url: './');
                // Redirect To Function is equivalent of using break; statement
              }
              catch (PDOException $ex) {
                if (!isRetryablePdoException(ex: $ex)) {
                  setToast(message: ERR_PROF_DB_W_006['public_msg'], type: 'danger', errorCode: ERR_PROF_DB_W_006['code']);
                  logAppError(
                    db2: $db2,
                    errorCode: ERR_PROF_DB_W_006,
                    usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
                    userRole: 'faculty',
                    url: getCurrentURL(),
                    detail: 'Faculty email preference error: ' . $ex->getMessage()
                  );
                  break;
                }

                if ($currentAttemptForUpdatingEmailPreference === $maxRetriesForUpdatingEmailPreference) {
                  setToast(message: ERR_PROF_DB_W_006['public_msg'], type: 'danger', errorCode: ERR_PROF_DB_W_006['code']);
                  break;
                }

                sleep(seconds: 2 ** $currentAttemptForUpdatingEmailPreference);
              }
            }
          }

        }
        else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
      }
    }

    if ($currentUserRole === 'admin') { // For Admins
      function canSubmitAdminPreferencesForm(PDO $db1, PDO $db2, string $usercode): bool {
        $rateLimit = getUserTimestampRateLimitStatus(db1: $db1, role: 'admin', usercode: $usercode, cname: 'admin_password_change_rate_limit_timestamp', cooldownSeconds: 60, db2: $db2);

        if (($rateLimit['limited'] ?? false) === true) {
          setToast(message: 'Please wait ' . max(1, (int)($rateLimit['retry_after'] ?? 0)) . ' seconds before submitting again.', type: 'danger');
          return false;
        }

        touchUserRateLimitTimestamp(db1: $db1, role: 'admin', usercode: $usercode, cname: 'admin_password_change_rate_limit_timestamp', db2: $db2);
        return true;
      }

      if (isset($_POST['saveConfigurations'])) {
        $csrfTokenValue = isset($_POST['csrf_token']) ? normalizeInput(value: $_POST['csrf_token']) : null;

        if (validateCSRFToken(token: $csrfTokenValue)) { // CSRF Validation
          unsetCsrfToken(token: $csrfTokenValue);

          if (canSubmitAdminPreferencesForm(db1: $db1, db2: $db2, usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null)) {
            $emailOptIn = isset($_POST['emailConfiguration']) ? 1 : 0;

            $maxRetriesForUpdatingEmailPreference = 3;
            for ($currentAttemptForUpdatingEmailPreference = 1; $currentAttemptForUpdatingEmailPreference <= $maxRetriesForUpdatingEmailPreference; $currentAttemptForUpdatingEmailPreference++) {
              try {
                $db1->prepare(
                  query: 'UPDATE admin_configurations
              SET admin_has_opted_email_communication = :opt
              WHERE admin_usercode = :usercode
              LIMIT 1')->execute(
                  params: [':opt' => $emailOptIn, ':usercode' => $_SESSION['usercode']]);

                setToast(message: 'Email Communication Preference saved successfully.', type: 'success');
                redirectTo(url: './');
                // Redirect To Function is equivalent of using break; statement
              }
              catch (PDOException $ex) {
                if (!isRetryablePdoException(ex: $ex)) {
                  setToast(message: ERR_PROF_DB_W_007['public_msg'], type: 'danger', errorCode: ERR_PROF_DB_W_007['code']);
                  logAppError(
                    db2: $db2,
                    errorCode: ERR_PROF_DB_W_007,
                    usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
                    userRole: 'admin',
                    url: getCurrentURL(),
                    detail: 'Admin email preference error: ' . $ex->getMessage()
                  );
                  break;
                }

                if ($currentAttemptForUpdatingEmailPreference === $maxRetriesForUpdatingEmailPreference) {
                  setToast(message: ERR_PROF_DB_W_007['public_msg'], type: 'danger', errorCode: ERR_PROF_DB_W_007['code']);
                  break;
                }

                sleep(seconds: 2 ** $currentAttemptForUpdatingEmailPreference);
              }
            }
          }
        }
        else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
      }
    }

    if (isset($_POST['revokeSession'])) {
      $csrfTokenValue = isset($_POST['csrf_token']) ? normalizeInput(value: $_POST['csrf_token']) : null;
      $targetSessionID = normalizeInput(value: $_POST['target_session_id'] ?? null);

      if (validateCSRFToken(token: $csrfTokenValue)) { // CSRF Validation
        unsetCsrfToken(token: $csrfTokenValue);

        if ($targetSessionID === ($_SESSION['sessionID'] ?? null)) {
          setToast(message: 'Use the Logout page to end your current session.', type: 'danger');
        }
        else {
          removeRememberMeDevice(db1: $db1, db2: $db2, role: $currentUserRole, usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null, sessionID: $targetSessionID);
          setToast(message: 'Session revoked successfully.', type: 'success');
        }
        redirectTo(url: './');
      }
      else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
    }

    $activeSessions = fetchActiveSessions(db: $db1, db2: $db2, role: $currentUserRole, usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null);

    function getDeviceIcon(string $deviceType): string {
      return match (strtolower(string: $deviceType)) {
        'mobile', 'phone' => 'mobile-3',
        'tablet'          => 'tablet',
        'laptop'          => 'computer',
        default           => 'monitor',
      };
    }

    function formatRelativeTime(string $timestamp, bool $isFuture = false): string {
      $diff = $isFuture ? strtotime(datetime: $timestamp) - time() : time() - strtotime(datetime: $timestamp);

      if ($diff < 0) {
        return $isFuture ? 'Expired' : 'Just now';
      }
      if ($diff < 60) {
        return $isFuture ? 'Less than a minute' : 'Just now';
      }

      $units = [31536000 => 'year', 2592000 => 'month', 86400 => 'day', 3600 => 'hour', 60 => 'minute',];

      foreach ($units as $seconds => $label) {
        $count = intdiv(num1: $diff, num2: $seconds);
        if ($count >= 1) {
          $unitLabel = $count === 1 ? $label : $label . 's';
          return $isFuture ? "in $count $unitLabel" : "$count $unitLabel ago";
        }
      }

      return $isFuture ? 'soon' : 'just now';
    }

    $currentSessionId = $_SESSION['sessionID'] ?? null;

    usort(array: $activeSessions, callback: function ($a, $b) use ($currentSessionId) {
      $aIsCurrent = checkForEquality(value1: $a['session_id'], value2: $currentSessionId, equalityType: 'strict');
      $bIsCurrent = checkForEquality(value1: $b['session_id'], value2: $currentSessionId, equalityType: 'strict');
      if ($aIsCurrent !== $bIsCurrent) {
        return $bIsCurrent <=> $aIsCurrent;
      }
      return strtotime(datetime: $b['created_at']) <=> strtotime(datetime: $a['created_at']);
    });

    $currentSessionId = $_SESSION['sessionID'] ?? null;
    $otherSessionsExist = count(
        value: array_filter(
        array: $activeSessions, callback: fn($s) => !checkForEquality(value1: $s['session_id'], value2: $currentSessionId, equalityType: 'strict'))) > 0;

    if (isset($_POST['revokeAllOtherSessions'])) {
      $csrfTokenValue = isset($_POST['csrf_token']) ? normalizeInput(value: $_POST['csrf_token']) : null;
      if (validateCSRFToken(token: $csrfTokenValue)) { // CSRF Validation
        unsetCsrfToken(token: $csrfTokenValue);
        foreach (fetchActiveSessions(db: $db1, db2: $db2, role: $currentUserRole, usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null) as $session) {
          if (!checkForEquality(value1: $session['session_id'], value2: $_SESSION['sessionID'] ?? null, equalityType: 'strict')) {
            removeRememberMeDevice(db1: $db1, db2: $db2, role: $currentUserRole, usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null, sessionID: $session['session_id']);
          }
        }
        setToast(message: 'Signed out of all other sessions.', type: 'success');
      }
      else {
        setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
      }
      redirectTo(url: './');
    }

    return get_defined_vars();
  }
