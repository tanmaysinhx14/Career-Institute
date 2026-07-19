<?php
  /**
   * @param string $lastUpdatedAt
   * @param PDO $db2
   * @return bool
   */
  function isEligibleForBatchChange(string $lastUpdatedAt, PDO $db2): bool {
    $lastUpdate = parseStoredTimestamp(inputTimestamp: $lastUpdatedAt);

    if (is_null(value: $lastUpdate)) {
      return false;
    }

    $year = (int)$lastUpdate->format(format: 'Y');
    $month = (int)$lastUpdate->format(format: 'm');

    $unlockYear = ($month >= 4) ? ($year + 1) : $year;
    try {
      $unlockDate = new DateTimeImmutable(datetime: $unlockYear . '-04-01 00:00:00', timezone: new DateTimeZone(timezone: 'Asia/Kolkata'));
      return (new DateTimeImmutable(datetime: 'now', timezone: new DateTimeZone(timezone: 'Asia/Kolkata'))) >= $unlockDate;
    }
    catch (Exception $ex) {
      logAppError(
        db2: $db2,
        errorCode: ERR_PROF_SV_001,
        usercode: $_SESSION['usercode'] ?? null,
        userRole: $_SESSION['role'] ?? null,
        url: getCurrentURL(),
        detail: 'Datetime Error: ' . $ex->getMessage(),
      );
      return false;
    }
  }

  /**
   * @param PDO $db1
   * @param PDO $db2
   * @param string $usercode
   * @return bool
   */
  function canSubmitStudentProfileForm(PDO $db1, PDO $db2, string $usercode): bool {
    $rateLimit =
      getUserTimestampRateLimitStatus(
        db1: $db1,
        role: 'student',
        usercode: $usercode,
        cname: 'student_profile_rate_limit_timestamp',
        cooldownSeconds: 60,
        db2: $db2
      );

    if (($rateLimit['limited'] ?? false) === true) {
      setToast(
        message: 'Please wait ' . max(1, (int)($rateLimit['retry_after'] ?? 0)) . ' seconds before submitting another profile change.',
        type: 'danger'
      );
      return false;
    }

    touchUserRateLimitTimestamp(
      db1: $db1,
      role: 'student',
      usercode: $usercode,
      cname: 'student_profile_rate_limit_timestamp',
      db2: $db2
    );
    return true;
  }

  /**
   * @param PDO $db1
   * @param PDO $db2
   * @param string $updatedUsername
   * @param string $updatedFatherName
   * @param string $updatedGuardianName
   * @param string $updatedSchoolName
   * @param string $updatedStudentBio
   * @param string $currentTimestamp
   * @return void
   */
  function createStudentProfile(PDO $db1, PDO $db2, string $updatedUsername, string $updatedFatherName, string $updatedGuardianName, string $updatedSchoolName, string $updatedStudentBio, string $currentTimestamp): void {
    $maxRetriesForProfileCreation = 3;
    for ($currentAttemptForProfileCreation = 1;
         $currentAttemptForProfileCreation <= $maxRetriesForProfileCreation;
         $currentAttemptForProfileCreation++) {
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

        $db1->commit();
        setToast(message: 'Profile created successfully.', type: 'success');
        redirectTo(url: './#basic');
        // Redirect To Function is equivalent of using return; statement
      }
      catch (PDOException $ex) {
        if ($db1->inTransaction()) {
          $db1->rollBack();
        }

        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_PROF_DB_T_001,
            usercode: $_SESSION['usercode'] ?? null,
            userRole: 'student',
            url: getCurrentURL(),
            detail: 'Error occurred while Creating Student Profile: ' . $ex->getMessage()
          );
          setToast(message: ERR_PROF_DB_T_001['public_msg'], type: 'danger', errorCode: ERR_PROF_DB_T_001['code']);
          return;
        }
      }
      if ($currentAttemptForProfileCreation === $maxRetriesForProfileCreation) {
        logAppError(
          db2: $db2,
          errorCode: ERR_PROF_DB_T_002,
          usercode: $_SESSION['usercode'] ?? null,
          userRole: 'student',
          url: getCurrentURL(),
          detail: 'Error occurred while Creating Student Profile: Max retry attempts exhausted.'
        );
        setToast(message: ERR_PROF_DB_T_002['public_msg'], type: 'danger', errorCode: ERR_PROF_DB_T_002['code']);
        return;
      }

      sleep(seconds: 2 ** $currentAttemptForProfileCreation);
    }
  }


  /**
   * @param PDO $db1
   * @param PDO $db2
   * @param bool $isBatchEditable
   * @param string $updatedFatherName
   * @param string $updatedGuardianName
   * @param string $batchDetails
   * @param string $updatedSchoolName
   * @param string $updatedStudentBio
   * @param string $currentTimestamp
   * @return void
   */
  function updateStudentProfile(PDO $db1, PDO $db2, bool $isBatchEditable, string $updatedFatherName, string $updatedGuardianName, string $batchDetails, string $updatedSchoolName, string $updatedStudentBio, string $currentTimestamp): void {
    $maxRetriesForUpdatingProfileDetails = 3;
    for ($currentAttemptForUpdatingProfileDetails = 1;
         $currentAttemptForUpdatingProfileDetails <= $maxRetriesForUpdatingProfileDetails;
         $currentAttemptForUpdatingProfileDetails++) {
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

        $db1->commit();
        setToast(message: 'Profile Details updated successfully.', type: 'success');
        redirectTo(url: './#basic');
        // Redirect To Function is equivalent of using return; statement
      }
      catch (PDOException $ex) {
        if ($db1->inTransaction()) {
          $db1->rollBack();
        }

        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_PROF_DB_T_003,
            usercode: $_SESSION['usercode'] ?? null,
            userRole: 'student',
            url: getCurrentURL(),
            detail: 'Error occurred while Updating Additional Details: ' . $ex->getMessage()
          );
          setToast(message: ERR_PROF_DB_T_003['public_msg'], type: 'danger', errorCode: ERR_PROF_DB_T_003['code']);
          return;
        }
      }
      if ($currentAttemptForUpdatingProfileDetails === $maxRetriesForUpdatingProfileDetails) {
        logAppError(
          db2: $db2,
          errorCode: ERR_PROF_DB_T_004,
          usercode: $_SESSION['usercode'] ?? null,
          userRole: 'student',
          url: getCurrentURL(),
          detail: 'Error occurred while Updating Additional Details: Max retry attempts exhausted.'
        );
        setToast(message: ERR_PROF_DB_T_004['public_msg'], type: 'danger', errorCode: ERR_PROF_DB_T_004['code']);
        return;
      }
      sleep(seconds: 2 ** $currentAttemptForUpdatingProfileDetails);
    }
  }

  /**
   * @param PDO $db1
   * @param PDO $db2
   * @param bool $hasOptedEmail
   * @return void
   */
  function updateStudentEmailPreference(PDO $db1, PDO $db2, bool $hasOptedEmail): void {
    $maxAttemptsForUpdatingEmailPreference = 3;
    for ($currentAttemptForUpdatingEmailPreference = 1;
         $currentAttemptForUpdatingEmailPreference <= $maxAttemptsForUpdatingEmailPreference;
         $currentAttemptForUpdatingEmailPreference++) {
      try {
        $updateStudentEmailPreference = $db1->prepare(
          query: 'UPDATE student_configurations
                  SET student_has_opted_email_communication = :student_has_opted_email_communication
                  WHERE student_usercode = :student_usercode
                  LIMIT 1'
        );
        $updateStudentEmailPreference->bindValue(param: ':student_has_opted_email_communication', value: $hasOptedEmail, type: PDO::PARAM_INT);
        $updateStudentEmailPreference->bindValue(param: ':student_usercode', value: $_SESSION['usercode']);

        $updateStudentEmailPreference->execute();
        setToast(message: 'Email Communication Preference saved successfully.', type: 'success');
        redirectTo(url: './#communication');
        // Redirect To Function is equivalent of using return; statement
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_PROF_DB_W_001,
            usercode: $_SESSION['usercode'] ?? null,
            userRole: 'student',
            url: getCurrentURL(),
            detail: 'Error occurred while updating Email Preference: ' . $ex->getMessage()
          );
          setToast(message: ERR_PROF_DB_W_001['public_msg'], type: 'danger', errorCode: ERR_PROF_DB_W_001['code']);
          return;
        }
      }
      if ($currentAttemptForUpdatingEmailPreference === $maxAttemptsForUpdatingEmailPreference) {
        logAppError(
          db2: $db2,
          errorCode: ERR_PROF_DB_W_002,
          usercode: $_SESSION['usercode'] ?? null,
          userRole: 'student',
          url: getCurrentURL(),
          detail: 'Error occurred while updating Email Preference: Max retry attempts exhausted.'
        );
        setToast(message: ERR_PROF_DB_W_002['public_msg'], type: 'danger', errorCode: ERR_PROF_DB_W_002['code']);
        return;
      }
      sleep(seconds: 2 ** $currentAttemptForUpdatingEmailPreference);
    }
  }

  /**
   * @param PDO $db1
   * @param PDO $db2
   * @param string $usercode
   * @return bool
   */
  function canSubmitFacultyProfileForm(PDO $db1, PDO $db2, string $usercode): bool {
    $rateLimit =
      getUserTimestampRateLimitStatus(
        db1: $db1,
        role: 'faculty',
        usercode: $usercode,
        cname: 'faculty_profile_rate_limit_timestamp',
        cooldownSeconds: 60,
        db2: $db2
      );

    if (($rateLimit['limited'] ?? false) === true) {
      setToast(
        message: 'Please wait ' . max(1, (int)($rateLimit['retry_after'] ?? 0)) . ' seconds before submitting another profile change.',
        type: 'danger'
      );
      return false;
    }

    touchUserRateLimitTimestamp(
      db1: $db1,
      role: 'faculty',
      usercode: $usercode,
      cname: 'faculty_profile_rate_limit_timestamp',
      db2: $db2
    );
    return true;
  }

  /**
   * @param PDO $db1
   * @param PDO $db2
   * @param string $updatedUsername
   * @param string $updatedName
   * @param string $updatedBio
   * @return void
   */
  function createFacultyProfile(PDO $db1, PDO $db2, string $updatedUsername, string $updatedName, string $updatedBio): void {
    $maxRetriesForUpdatingProfileDetails = 3;
    for ($currentAttemptForUpdatingProfileDetails = 1;
         $currentAttemptForUpdatingProfileDetails <= $maxRetriesForUpdatingProfileDetails;
         $currentAttemptForUpdatingProfileDetails++) {
      try {
        $db1->beginTransaction();

        $STMT_updateFacultyDetails = 'UPDATE faculty_details
                                      SET faculty_username = :username,
                                          faculty_name     = :name,
                                          faculty_bio      = :bio
                                      WHERE faculty_usercode = :usercode';
        $updateFacultyDetails = $db1->prepare(query: $STMT_updateFacultyDetails);
        $updateFacultyDetails->bindValue(param: ':username', value: $updatedUsername);
        $updateFacultyDetails->bindValue(param: ':name', value: $updatedName);
        $updateFacultyDetails->bindValue(param: ':bio', value: $updatedBio);
        $updateFacultyDetails->bindValue(param: ':usercode', value: $_SESSION['usercode']);
        $updateFacultyDetails->execute();

        $STMT_updateFacultyConfigurations = 'UPDATE faculty_configurations
                                             SET faculty_has_updated_username        = 1,
                                                 faculty_has_updated_account_profile = 1
                                             WHERE faculty_usercode = :usercode';
        $updateFacultyConfigurations = $db1->prepare(query: $STMT_updateFacultyConfigurations);
        $updateFacultyConfigurations->bindValue(param: ':usercode', value: $_SESSION['usercode']);
        $updateFacultyConfigurations->execute();

        $STMT_updateFacultyTimestamps = 'UPDATE faculty_timestamps
                                         SET faculty_profile_updating_timestamp = :ts
                                         WHERE faculty_usercode = :usercode';
        $updateFacultyTimestamps = $db1->prepare(query: $STMT_updateFacultyTimestamps);
        $updateFacultyTimestamps->bindValue(param: ':ts', value: getCurrentTimestamp());
        $updateFacultyTimestamps->bindValue(param: ':usercode', value: $_SESSION['usercode']);
        $updateFacultyTimestamps->execute();

        $db1->commit();
        setToast(message: 'Profile saved successfully.', type: 'success');
        redirectTo(url: './#basic');
        // Redirect To Function is equivalent of using return; statement
      }
      catch (PDOException $ex) {
        if ($db1->inTransaction()) {
          $db1->rollBack();
        }

        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_PROF_DB_T_005,
            usercode: $_SESSION['usercode'] ?? null,
            userRole: 'faculty',
            url: getCurrentURL(),
            detail: 'Faculty first-time profile save error: ' . $ex->getMessage())
          ;
          setToast(message: ERR_PROF_DB_T_005['public_msg'], type: 'danger', errorCode: ERR_PROF_DB_T_005['code']);
          return;
        }
      }
      if ($currentAttemptForUpdatingProfileDetails === $maxRetriesForUpdatingProfileDetails) {
        logAppError(
          db2: $db2,
          errorCode: ERR_PROF_DB_T_006,
          usercode: $_SESSION['usercode'] ?? null,
          userRole: 'faculty',
          url: getCurrentURL(),
          detail: 'Faculty first-time profile save error: Max retry attempts exhausted.'
        );
        setToast(message: ERR_PROF_DB_T_006['public_msg'], type: 'danger', errorCode: ERR_PROF_DB_T_006['code']);
        return;
      }
      sleep(seconds: 2 ** $currentAttemptForUpdatingProfileDetails);
    }
  }

  /**
   * @param PDO $db1
   * @param PDO $db2
   * @param string $updatedName
   * @param string $updatedBio
   * @return void
   */
  function updateFacultyProfile(PDO $db1, PDO $db2, string $updatedName, string $updatedBio): void {
    $maxRetriesForUpdatingProfileDetails = 3;
    for ($currentAttemptForUpdatingProfileDetails = 1;
         $currentAttemptForUpdatingProfileDetails <= $maxRetriesForUpdatingProfileDetails;
         $currentAttemptForUpdatingProfileDetails++) {
      try {
        $db1->beginTransaction();

        $STMT_updateFacultyDetails = 'UPDATE faculty_details
                                      SET faculty_name = :name,
                                          faculty_bio  = :bio
                                      WHERE faculty_usercode = :usercode';
        $updateFacultyDetails = $db1->prepare(query: $STMT_updateFacultyDetails);
        $updateFacultyDetails->bindValue(param: ':name', value: $updatedName);
        $updateFacultyDetails->bindValue(param: ':bio', value: $updatedBio);
        $updateFacultyDetails->bindValue(param: ':usercode', value: $_SESSION['usercode']);
        $updateFacultyDetails->execute();

        $STMT_updateFacultyConfigurations = 'UPDATE faculty_configurations
                                             SET faculty_has_updated_account_profile = 1
                                             WHERE faculty_usercode = :usercode';
        $updateFacultyConfigurations = $db1->prepare(query: $STMT_updateFacultyConfigurations);
        $updateFacultyConfigurations->bindValue(param: ':usercode', value: $_SESSION['usercode']);
        $updateFacultyConfigurations->execute();

        $STMT_updateFacultyTimestamps = 'UPDATE faculty_timestamps
                                         SET faculty_profile_updating_timestamp = :ts
                                         WHERE faculty_usercode = :usercode';
        $updateFacultyTimestamps = $db1->prepare(query: $STMT_updateFacultyTimestamps);
        $updateFacultyTimestamps->bindValue(param: ':ts', value: getCurrentTimestamp());
        $updateFacultyTimestamps->bindValue(param: ':usercode', value: $_SESSION['usercode']);
        $updateFacultyTimestamps->execute();

        $db1->commit();
        setToast(message: 'Profile updated successfully.', type: 'success');
        redirectTo(url: './#basic');
        // Redirect To Function is equivalent of using return; statement
      }
      catch (PDOException $ex) {
        if ($db1->inTransaction()) {
          $db1->rollBack();
        }

        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_PROF_DB_T_007,
            usercode: $_SESSION['usercode'] ?? null,
            userRole: 'faculty',
            url: getCurrentURL(),
            detail: 'Faculty profile update error: ' . $ex->getMessage()
          );
          setToast(message: ERR_PROF_DB_T_007['public_msg'], type: 'danger', errorCode: ERR_PROF_DB_T_007['code']);
          return;
        }
      }
      if ($currentAttemptForUpdatingProfileDetails === $maxRetriesForUpdatingProfileDetails) {
        logAppError(
          db2: $db2,
          errorCode: ERR_PROF_DB_T_008,
          usercode: $_SESSION['usercode'] ?? null,
          userRole: 'faculty',
          url: getCurrentURL(),
          detail: 'Faculty profile update error: Max retry attempts exhausted.'
        );
        setToast(message: ERR_PROF_DB_T_008['public_msg'], type: 'danger', errorCode: ERR_PROF_DB_T_008['code']);
        return;
      }
      sleep(seconds: 2 ** $currentAttemptForUpdatingProfileDetails);
    }
  }

  /**
   * @param PDO $db1
   * @param PDO $db2
   * @param bool $hasOptedEmail
   * @return void
   */
  function updateFacultyEmailPreference(PDO $db1, PDO $db2, bool $hasOptedEmail): void {
    $maxRetriesForUpdatingEmailPreference = 3;

    for ($currentAttemptForUpdatingEmailPreference = 1; $currentAttemptForUpdatingEmailPreference <= $maxRetriesForUpdatingEmailPreference; $currentAttemptForUpdatingEmailPreference++) {
      try {
        $updateFacultyEmailPreference = $db1->prepare(
          query: 'UPDATE faculty_configurations
                  SET faculty_has_opted_email_communication = :opt
                  WHERE faculty_usercode = :usercode
                  LIMIT 1'
        );
        $updateFacultyEmailPreference->bindValue(param: ':opt', value: $hasOptedEmail, type: PDO::PARAM_INT);
        $updateFacultyEmailPreference->bindValue(param: ':usercode', value: $_SESSION['usercode']);
        $updateFacultyEmailPreference->execute();

        setToast(message: 'Email Communication Preference saved successfully.', type: 'success');
        redirectTo(url: './#communication');
        // Redirect To Function is equivalent of using return; statement
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_PROF_DB_W_003,
            usercode:  $_SESSION['usercode'] ?? null,
            userRole: 'faculty',
            url: getCurrentURL(),
            detail: 'Faculty email preference error: ' . $ex->getMessage()
          );
          setToast(message: ERR_PROF_DB_W_003['public_msg'], type: 'danger', errorCode: ERR_PROF_DB_W_003['code']);
          return;
        }
      }
      if ($currentAttemptForUpdatingEmailPreference === $maxRetriesForUpdatingEmailPreference) {
        logAppError(
          db2: $db2,
          errorCode: ERR_PROF_DB_W_004,
          usercode:  $_SESSION['usercode'] ?? null,
          userRole: 'faculty',
          url: getCurrentURL(),
          detail: 'Faculty email preference error: Max retry attempts exhausted.'
        );
        setToast(message: ERR_PROF_DB_W_004['public_msg'], type: 'danger', errorCode: ERR_PROF_DB_W_004['code']);
        return;
      }
      sleep(seconds: 2 ** $currentAttemptForUpdatingEmailPreference);
    }
  }

  /**
   * @param PDO $db1
   * @param PDO $db2
   * @param string $usercode
   * @return bool
   */
  function canSubmitAdminPreferencesForm(PDO $db1, PDO $db2, string $usercode): bool {
    $rateLimit =
      getUserTimestampRateLimitStatus(
        db1: $db1,
        role: 'admin',
        usercode: $usercode,
        cname: 'admin_password_change_rate_limit_timestamp',
        cooldownSeconds: 60,
        db2: $db2
      );

    if (($rateLimit['limited'] ?? false) === true) {
      setToast(
        message: 'Please wait ' . max(1, (int)($rateLimit['retry_after'] ?? 0)) . ' seconds before submitting again.',
        type: 'danger'
      );
      return false;
    }

    touchUserRateLimitTimestamp(
      db1: $db1,
      role: 'admin',
      usercode: $usercode,
      cname: 'admin_password_change_rate_limit_timestamp',
      db2: $db2
    );
    return true;
  }

  /**
   * @param PDO $db1
   * @param PDO $db2
   * @param bool $hasOptedEmail
   * @return void
   */
  function updateAdminEmailPreference(PDO $db1, PDO $db2, bool $hasOptedEmail): void {
    $maxRetriesForUpdatingEmailPreference = 3;

    for ($currentAttemptForUpdatingEmailPreference = 1; $currentAttemptForUpdatingEmailPreference <= $maxRetriesForUpdatingEmailPreference; $currentAttemptForUpdatingEmailPreference++) {
      try {
        $STMT_updateAdminEmailPreference = 'UPDATE admin_configurations
                                            SET admin_has_opted_email_communication = :opt
                                            WHERE admin_usercode = :usercode
                                            LIMIT 1';
        $updateAdminEmailPreference = $db1->prepare(query: $STMT_updateAdminEmailPreference);
        $updateAdminEmailPreference->bindValue(param: ':opt', value: $hasOptedEmail ? 1 : 0, type: PDO::PARAM_INT);
        $updateAdminEmailPreference->bindValue(param: ':usercode', value: $_SESSION['usercode']);
        $updateAdminEmailPreference->execute();

        setToast(message: 'Email Communication Preference saved successfully.', type: 'success');
        redirectTo(url: './#communication');
        // Redirect To Function is equivalent of using return; statement
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_PROF_DB_W_005,
            usercode: $_SESSION['usercode'] ?? null,
            userRole: 'admin',
            url: getCurrentURL(),
            detail: 'Admin email preference error: ' . $ex->getMessage()
          );
          setToast(message: ERR_PROF_DB_W_005['public_msg'], type: 'danger', errorCode: ERR_PROF_DB_W_005['code']);
          return;
        }
      }
      if ($currentAttemptForUpdatingEmailPreference === $maxRetriesForUpdatingEmailPreference) {
        logAppError(
          db2: $db2,
          errorCode: ERR_PROF_DB_W_006,
          usercode: $_SESSION['usercode'] ?? null,
          userRole: 'admin',
          url: getCurrentURL(),
          detail: 'Admin email preference error: Max retry attempts exhausted.'
        );
        setToast(message: ERR_PROF_DB_W_006['public_msg'], type: 'danger', errorCode: ERR_PROF_DB_W_006['code']);
        return;
      }

      sleep(seconds: 2 ** $currentAttemptForUpdatingEmailPreference);
    }
  }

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
    for ($currentAttemptForFetchingActiveSessions = 1;
         $currentAttemptForFetchingActiveSessions <= $maxRetriesForFetchingActiveSessions;
         $currentAttemptForFetchingActiveSessions++) {
      try {
        $fetchActiveSessions = $db->prepare(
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
        $fetchActiveSessions->bindValue(param: ':usercode', value: $usercode);
        $fetchActiveSessions->execute();
        return $fetchActiveSessions->fetchAll(mode: PDO::FETCH_ASSOC) ?: [];
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_PROF_DB_R_001,
            usercode: $usercode,
            userRole: $role,
            url: getCurrentURL(),
            detail: 'Error fetching active sessions: ' . $ex->getMessage())
          ;
          setToast(message: ERR_PROF_DB_R_001['public_msg'], type: 'danger', errorCode: ERR_PROF_DB_R_001['code']);
          return [];
        }
      }
      if ($currentAttemptForFetchingActiveSessions === $maxRetriesForFetchingActiveSessions) {
        logAppError(
          db2: $db2,
          errorCode: ERR_PROF_DB_R_002,
          usercode: $usercode,
          userRole: $role,
          url: getCurrentURL(),
          detail: 'Error fetching active sessions: Max retry attempts exhausted.'
        );
        setToast(message: ERR_PROF_DB_R_002['public_msg'], type: 'danger', errorCode: ERR_PROF_DB_R_002['code']);
        return [];
      }
      sleep(seconds: 2 ** $currentAttemptForFetchingActiveSessions);
    }
    return []; // Defense for Return Type
  }
