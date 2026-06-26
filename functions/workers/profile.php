<?php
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
    if(checkForEquality(value1: getUserRoleUsingUsercode(usercode: $_SESSION['usercode']), value2: 'student', equalityType: 'strict')) { // For Students
      $isProfileEditable = getSecondsPassed(inputTimestamp: $userRecord['student_profile_updating_timestamp']) >= 86400;
      $isBatchEditable = isEligibleForBatchChange(lastUpdatedAt: $userRecord['student_batch_updating_timestamp']);
      $profileComplete = checkForEquality(value1: $userRecord['student_has_updated_username'], value2: 1, equalityType: 'strict');

      function canSubmitStudentProfileForm(PDO $db, string $userCode): bool {
        $rateLimit = getUserTimestampRateLimitStatus(db: $db, role: 'student', userCode: $userCode, column: 'student_profile_rate_limit_timestamp', cooldownSeconds: 60);

        if (($rateLimit['limited'] ?? false) === true) {
          setToast(message: 'Please wait ' . max(1, (int) ($rateLimit['retry_after'] ?? 0)) . ' seconds before submitting another profile change.', type: 'warning');
          return false;
        }

        touchUserRateLimitTimestamp(db: $db, role: 'student', userCode: $userCode, column: 'student_profile_rate_limit_timestamp');
        return true;
      }

      if (isset($_POST['saveAdditionalDetails'])) {
        $updatedUsername     = normalizeInput(value: $_POST['updatedUsername'] ?? null);
        $updatedFatherName   = normalizeInput(value: $_POST['fatherName'] ?? null);
        $updatedGuardianName = normalizeInput(value: $_POST['guardianName'] ?? null);
        $batchDetails        = normalizeInput(value: $_POST['batchDetails'] ?? null);
        $updatedSchoolName   = normalizeInput(value: $_POST['schoolName'] ?? null);
        $updatedStudentBio   = normalizeInput(value: $_POST['studentBio'] ?? null);
        $csrfToken           = normalizeInput(value: $_POST['csrf_token'] ?? null);

        if(validateCsrfToken(token: $csrfToken)) {
          unsetCsrfToken();

          if (canSubmitStudentProfileForm(db: $db1, userCode: $_SESSION['usercode'])) {
            if (!$profileComplete && !validateUsername(username: $updatedUsername)) {
              setToast(message: 'Enter Username according to the Instructions provided.', type: 'danger');
            }
            elseif (!$profileComplete) {
              $usernameCheckStatus = checkUserRecord(db: $db1, table: 'student_details', conditions: ['student_username' => $updatedUsername]);

              if(checkForEquality(value1: $usernameCheckStatus, value2: true, equalityType: 'strict')) {
                setToast(message: 'This Username has already been taken. Please try another one.', type: 'danger');
              }
              elseif (!validateRequiredFormFields(fields: [$updatedFatherName, $updatedGuardianName, $batchDetails, $updatedSchoolName])) {
                setToast(message: 'One or more required fields are empty!', type: 'danger');
              }
              else {
                $currentTimestamp = getCurrentTimestamp();
                $attempt = 0;
                $maxAttempts = 3;
                while ($attempt < $maxAttempts) {
                  try {
                    $db1->beginTransaction();

                    $STMT_firstTimeStudentDetails = 'UPDATE student_details
                                                    SET student_username       = :student_username,
                                                        student_father_name    = :student_father_name,
                                                        student_guardian_name  = :student_guardian_name,
                                                        student_batch_details  = :student_batch_details,
                                                        student_school_name    = :student_school_name,
                                                        student_bio            = :student_bio
                                                    WHERE student_usercode = :student_usercode';
                    $firstTimeStudentDetails = $db1->prepare(query: $STMT_firstTimeStudentDetails);
                    $firstTimeStudentDetails->bindValue(param: ':student_username', value: $updatedUsername);
                    $firstTimeStudentDetails->bindValue(param: ':student_father_name', value: $updatedFatherName);
                    $firstTimeStudentDetails->bindValue(param: ':student_guardian_name', value: $updatedGuardianName);
                    $firstTimeStudentDetails->bindValue(param: ':student_batch_details', value: $batchDetails);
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
                    if ($db1->inTransaction()) $db1->rollBack();
                    if (!isRetryablePdoException(ex: $ex)) {
                      setToast(message: 'Error occurred while Creating Profile. Contact Admin.', type: 'danger');
                      logAppError(db: $db2, usercode: $_SESSION['usercode'], url: getCurrentURL(), type: 'DATABASE',  desc: 'Error occurred while Creating Student Profile: ' . $ex->getMessage());
                      break;
                    }
                    $attempt++;
                    sleep(seconds: 5);
                  }
                }
                if ($attempt >= $maxAttempts) {
                  setToast(message: 'Error occurred while Creating Profile. Contact Admin.', type: 'danger');
                }
              }
            }
            elseif($isProfileEditable) {
              if (validateRequiredFormFields(fields: [$updatedFatherName, $updatedGuardianName, $batchDetails, $updatedSchoolName])) {
                $currentTimestamp = getCurrentTimestamp();
                $attempt = 0;
                $maxAttempts = 3;
                while ($attempt < $maxAttempts) {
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

                    $STMT_uploadProfileUpdationTimestamp = 'UPDATE student_timestamps
                                                          SET student_profile_updating_timestamp = :student_profile_updating_timestamp
                                                          WHERE student_usercode = :student_usercode';
                    $uploadProfileUpdationTimestamp = $db1->prepare(query: $STMT_uploadProfileUpdationTimestamp);
                    $uploadProfileUpdationTimestamp->bindValue(param: ':student_profile_updating_timestamp', value: $currentTimestamp);
                    $uploadProfileUpdationTimestamp->bindValue(param: ':student_usercode', value: $_SESSION['usercode']);
                    $uploadProfileUpdationTimestamp->execute();

                    if ($db1->commit()) {
                      setToast(message: 'Profile Details updated successfully.', type: 'success');
                      redirectTo(url: './');
                      // Redirect To Function is equivalent of using break; statement
                    }
                  }
                  catch (PDOException $ex) {
                    if($db1->inTransaction()) $db1->rollBack();
                    if(!isRetryablePdoException(ex: $ex)) {
                      setToast(message: 'Error occurred while Updating Additional Details. Contact Admin.', type: 'danger');
                      logAppError(db: $db2, usercode: $_SESSION['usercode'], url: getCurrentURL(), type: 'DATABASE',
                        desc: 'Error occurred while Updating Additional Details: ' . $ex->getMessage());
                      break;
                    }
                    $attempt++;
                    sleep(seconds: 5);
                  }
                }
                if($attempt >= $maxAttempts) {
                  setToast(message: 'Error occurred while Updating Additional Details. Contact Admin.', type: 'danger');
                }
              }
              else {
                setToast(message: 'One or more required fields are empty!', type: 'danger');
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
        $csrfToken = normalizeInput(value: $_POST['csrf_token'] ?? null);

        if(validateCsrfToken(token: $csrfToken)) {
          unsetCsrfToken();

          if (canSubmitStudentProfileForm(db: $db1, userCode: $_SESSION['usercode'])) {
            $STMT_updateStudentEmailPreference = 'UPDATE student_configurations
                                                  SET student_has_opted_email_communication = :student_has_opted_email_communication
                                                  WHERE student_usercode = :student_usercode
                                                  LIMIT 1';
            $updateStudentEmailPreference = $db1->prepare(query: $STMT_updateStudentEmailPreference);
            $updateStudentEmailPreference->bindValue(param: ':student_has_opted_email_communication', value: isset($_POST['emailConfiguration']) ? 1 : 0, type: PDO::PARAM_INT);
            $updateStudentEmailPreference->bindValue(param: ':student_usercode', value: $_SESSION['usercode']);

            $currentAttemptForUpdatingEmailPreference = 0;
            $maxAttemptsForUpdatingEmailPreference = 3;
            while($currentAttemptForUpdatingEmailPreference < $maxAttemptsForUpdatingEmailPreference) {
              try {
                if($updateStudentEmailPreference->execute()) {
                  setToast(message: 'Email Communication Preference saved successfully.', type: 'success');
                  redirectTo(url: './');
                  // Redirect To Function is equivalent of using break; statement
                }
              }
              catch (PDOException $ex) {
                if(!isRetryablePdoException(ex: $ex)) {
                  setToast(message: 'Error occurred while Updating Email Preference. Contact Admin.', type: 'danger');
                  logAppError(db: $db2, usercode: $_SESSION['usercode'], url: getCurrentURL(), type: 'DATABASE', desc: 'Error occurred while updating Email Preference: ' . $ex->getMessage());
                  break;
                }
              }
              $currentAttemptForUpdatingEmailPreference++;
              sleep(seconds: 5);
            }
            if($currentAttemptForUpdatingEmailPreference >= $maxAttemptsForUpdatingEmailPreference) {
              setToast(message: 'Error occurred while updating Email Preference. Contact Admin.', type: 'danger');
            }

          }
        }
        else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
      }
    }

    if(checkForEquality(value1: getUserRoleUsingUsercode(usercode: $_SESSION['usercode']), value2: 'faculty', equalityType: 'strict')) { // For Faculties
      $isProfileEditable = getSecondsPassed(inputTimestamp: $userRecord['faculty_profile_updating_timestamp']) >= 86400;

      $isUsernameEditable = checkForEquality(value1: $userRecord['faculty_has_updated_username'], value2: 0, equalityType: 'strict');
      $profileComplete = checkForEquality(value1: $userRecord['faculty_has_updated_username'], value2: 1, equalityType: 'strict');

      function canSubmitFacultyProfileForm(PDO $db, string $userCode): bool {
        $rateLimit = getUserTimestampRateLimitStatus(db: $db, role: 'faculty', userCode: $userCode, column: 'faculty_profile_rate_limit_timestamp', cooldownSeconds: 60);

        if (($rateLimit['limited'] ?? false) === true) {
          setToast(message: 'Please wait ' . max(1, (int) ($rateLimit['retry_after'] ?? 0)) . ' seconds before submitting another profile change.', type: 'warning');
          return false;
        }

        touchUserRateLimitTimestamp(db: $db, role: 'faculty', userCode: $userCode, column: 'faculty_profile_rate_limit_timestamp');
        return true;
      }

      if (isset($_POST['saveFacultyProfileBtn'])) {
        $updatedName     = normalizeInput(value: $_POST['facultyName']      ?? null);
        $updatedBio      = normalizeInput(value: $_POST['facultyBio']       ?? null);
        $updatedUsername = normalizeInput(value: $_POST['facultyUsername']  ?? null);
        $csrfToken       = normalizeInput(value: $_POST['csrf_token']       ?? null);

        if (validateCsrfToken(token: $csrfToken)) {
          unsetCsrfToken();

          if (canSubmitFacultyProfileForm(db: $db1, userCode: $_SESSION['usercode'])) {
            if (!$profileComplete && !validateUsername(username: $updatedUsername)) {
              setToast(message: 'Enter a valid Username (3–16 alphanumeric characters, must contain at least one letter and one number).', type: 'danger');
            }
            elseif (!$profileComplete) {
              $usernameExists = checkUserRecord(db: $db1, table: 'faculty_details', conditions: ['faculty_username' => $updatedUsername]);

              if (checkForEquality(value1: $usernameExists, value2: true, equalityType: 'strict')) {
                setToast(message: 'This Username has already been taken. Please try another one.', type: 'danger');
              }
              elseif (!validateRequiredFormFields(fields: [$updatedName])) {
                setToast(message: 'Name is required.', type: 'danger');
              }
              else {
                $currentAttemptForUpdatingProfileDetails = 0;
                while ($currentAttemptForUpdatingProfileDetails < 3) {
                  try {
                    $db1->beginTransaction();

                    $db1->prepare(query: 'UPDATE faculty_details
                                SET faculty_username = :username,
                                    faculty_name     = :name,
                                    faculty_bio      = :bio
                                WHERE faculty_usercode = :usercode')
                      ->execute(params: [
                        ':username' => $updatedUsername,
                        ':name'     => $updatedName,
                        ':bio'      => $updatedBio,
                        ':usercode' => $_SESSION['usercode'],
                      ]);

                    $db1->prepare(query: 'UPDATE faculty_configurations
                                SET faculty_has_updated_username        = 1,
                                    faculty_has_updated_account_profile = 1
                                WHERE faculty_usercode = :usercode')
                      ->execute(params: [':usercode' => $_SESSION['usercode']]);

                    $db1->prepare(query: 'UPDATE faculty_timestamps
                                SET faculty_profile_updating_timestamp = :ts
                                WHERE faculty_usercode = :usercode')
                      ->execute(params: [
                        ':ts'      => getCurrentTimestamp(),
                        ':usercode'=> $_SESSION['usercode'],
                      ]);

                    if ($db1->commit()) {
                      setToast(message: 'Profile saved successfully.', type: 'success');
                      redirectTo(url: './');
                      // Redirect To Function is equivalent of using break; statement
                    }
                  }
                  catch (PDOException $ex) {
                    if ($db1->inTransaction()) $db1->rollBack();
                    if (!isRetryablePdoException(ex: $ex)) {
                      setToast(message: 'Error saving profile. Contact Admin.', type: 'danger');
                      logAppError(db: $db2, usercode: $_SESSION['usercode'], url: getCurrentURL(), type: 'DATABASE', desc: 'Faculty first-time profile save error: ' . $ex->getMessage());
                      break;
                    }
                    $currentAttemptForUpdatingProfileDetails++;
                    sleep(seconds: 5);
                  }
                }
                if ($currentAttemptForUpdatingProfileDetails >= 3) setToast(message: 'Error saving profile. Contact Admin.', type: 'danger');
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
                $currentAttemptForUpdatingProfileDetails = 0;
                while ($currentAttemptForUpdatingProfileDetails < 3) {
                  try {
                    $db1->beginTransaction();

                    $db1->prepare(query: 'UPDATE faculty_details
                                SET faculty_name = :name,
                                    faculty_bio  = :bio
                                WHERE faculty_usercode = :usercode')
                      ->execute(params: [
                        ':name'    => $updatedName,
                        ':bio'     => $updatedBio,
                        ':usercode'=> $_SESSION['usercode'],
                      ]);

                    // Mark profile as updated (idempotent)
                    $db1->prepare(query: 'UPDATE faculty_configurations
                                SET faculty_has_updated_account_profile = 1
                                WHERE faculty_usercode = :usercode')
                      ->execute(params: [':usercode' => $_SESSION['usercode']]);

                    $db1->prepare(query: 'UPDATE faculty_timestamps
                                SET faculty_profile_updating_timestamp = :ts
                                WHERE faculty_usercode = :usercode')
                      ->execute(params: [
                        ':ts'      => getCurrentTimestamp(),
                        ':usercode'=> $_SESSION['usercode'],
                      ]);

                    if ($db1->commit()) {
                      setToast(message: 'Profile updated successfully.', type: 'success');
                      redirectTo(url: './');
                      // Redirect To Function is equivalent of using break; statement
                    }
                  }
                  catch (PDOException $ex) {
                    if ($db1->inTransaction()) $db1->rollBack();
                    if (!isRetryablePdoException(ex: $ex)) {
                      setToast(message: 'Error updating profile. Contact Admin.', type: 'danger');
                      logAppError(db: $db2, usercode: $_SESSION['usercode'], url: getCurrentURL(), type: 'DATABASE', desc: 'Faculty profile update error: ' . $ex->getMessage());
                      break;
                    }
                    $currentAttemptForUpdatingProfileDetails++;
                    sleep(seconds: 5);
                  }
                }
                if ($currentAttemptForUpdatingProfileDetails >= 3) setToast(message: 'Error updating profile. Contact Admin.', type: 'danger');
              }
            }
          }
        }
        else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
      }

      elseif (isset($_POST['saveConfigurations'])) {
        $csrfToken = normalizeInput(value: $_POST['csrf_token'] ?? null);

        if (validateCsrfToken(token: $csrfToken)) {
          unsetCsrfToken();

          if (canSubmitFacultyProfileForm(db: $db1, userCode: $_SESSION['usercode'])) {
            $emailOptIn = isset($_POST['emailConfiguration']) ? 1 : 0;

            $currentAttemptForUpdatingEmailPreference = 0;
            while ($currentAttemptForUpdatingEmailPreference < 3) {
              try {
                $db1->prepare(query: 'UPDATE faculty_configurations
                            SET faculty_has_opted_email_communication = :opt
                            WHERE faculty_usercode = :usercode
                            LIMIT 1')
                  ->execute(params: [
                    ':opt'     => $emailOptIn,
                    ':usercode'=> $_SESSION['usercode'],
                  ]);

                setToast(message: 'Email Communication Preference saved successfully.', type: 'success');
                redirectTo(url: './');
                // Redirect To Function is equivalent of using break; statement
              }
              catch (PDOException $ex) {
                if (!isRetryablePdoException(ex: $ex)) {
                  setToast(message: 'Error updating Email Preference. Contact Admin.', type: 'danger');
                  logAppError(db: $db2, usercode: $_SESSION['usercode'], url: getCurrentURL(), type: 'DATABASE', desc: 'Faculty email preference error: ' . $ex->getMessage());
                  break;
                }
                $currentAttemptForUpdatingEmailPreference++;
                sleep(seconds: 5);
              }
            }
            if ($currentAttemptForUpdatingEmailPreference >= 3) setToast(message: 'Error updating Email Preference. Contact Admin.', type: 'danger');
          }

        }
        else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
      }
    }

    if(checkForEquality(value1: getUserRoleUsingUsercode(usercode: $_SESSION['usercode']), value2: 'admin', equalityType: 'strict')) { // For Admins
      function canSubmitAdminPreferencesForm(PDO $db, string $userCode): bool {
        $rateLimit = getUserTimestampRateLimitStatus(db: $db, role: 'admin', userCode: $userCode, column: 'admin_password_change_rate_limit_timestamp', cooldownSeconds: 60);

        if (($rateLimit['limited'] ?? false) === true) {
          setToast(message: 'Please wait ' . max(1, (int) ($rateLimit['retry_after'] ?? 0)) . ' seconds before submitting again.', type: 'warning');
          return false;
        }

        touchUserRateLimitTimestamp(db: $db, role: 'admin', userCode: $userCode, column: 'admin_password_change_rate_limit_timestamp');
        return true;
      }

      if (isset($_POST['saveConfigurations'])) {
        $csrfToken = normalizeInput(value: $_POST['csrf_token'] ?? null);

        if (validateCsrfToken(token: $csrfToken)) {
          unsetCsrfToken();

          if (canSubmitAdminPreferencesForm(db: $db1, userCode: $_SESSION['usercode'])) {
            $emailOptIn = isset($_POST['emailConfiguration']) ? 1 : 0;

            $currentAttemptForUpdatingEmailPreference = 0;
            while ($currentAttemptForUpdatingEmailPreference < 3) {
              try {
                $db1->prepare(
                  query: 'UPDATE admin_configurations
                          SET admin_has_opted_email_communication = :opt
                          WHERE admin_usercode = :usercode
                          LIMIT 1'
                )->execute(
                  params: [':opt'     => $emailOptIn,
                    ':usercode'=> $_SESSION['usercode']]
                );

                setToast(message: 'Email Communication Preference saved successfully.', type: 'success');
                redirectTo(url: './');
                // Redirect To Function is equivalent of using break; statement
              }
              catch (PDOException $ex) {
                if (!isRetryablePdoException(ex: $ex)) {
                  setToast(message: 'Error updating Email Preference. Contact Super-Admin.', type: 'danger');
                  logAppError(db: $db2, usercode: $_SESSION['usercode'], url: getCurrentURL(), type: 'DATABASE', desc: 'Admin email preference error: ' . $ex->getMessage());
                  break;
                }
                $currentAttemptForUpdatingEmailPreference++;
                sleep(seconds: 5);
              }
            }
            if ($currentAttemptForUpdatingEmailPreference >= 3) setToast(message: 'Error updating Email Preference. Contact Super-Admin.', type: 'danger');
          }
        }
        else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
      }
    }

    if (isset($_POST['revokeSession'])) {
      $csrfToken = normalizeInput(value: $_POST['csrf_token'] ?? null);
      $targetSessionID = normalizeInput(value: $_POST['target_session_id'] ?? null);

      if (validateCsrfToken(token: $csrfToken)) {
        unsetCsrfToken();

        if ($targetSessionID === ($_SESSION['sessionID'] ?? null)) {
          setToast(message: 'Use the Logout page to end your current session.', type: 'warning');
        }
        else {
          removeRememberMeDevice(db1: $db1, db2: $db2, role: $currentUserRole, userCode: $_SESSION['usercode'], sessionID: $targetSessionID);
          setToast(message: 'Session revoked successfully.', type: 'success');
        }
        redirectTo(url: './');
      }
      else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
    }

    $activeSessions = fetchActiveSessions(db: $db1, role: $currentUserRole, usercode: $_SESSION['usercode']);

    function getDeviceIcon(string $deviceType): string
    {
        return match (strtolower(string: $deviceType)) {
            'mobile', 'phone'   => 'mobile-3',
            'tablet'            => 'tablet',
            'laptop'            => 'computer',
            default             => 'monitor',
        };
    }

    function formatRelativeTime(string $timestamp, bool $isFuture = false): string
    {
        $diff = $isFuture
            ? strtotime(datetime: $timestamp) - time()
            : time() - strtotime(datetime: $timestamp);

        if ($diff < 0) {
            return $isFuture ? 'Expired' : 'Just now';
        }
        if ($diff < 60) {
            return $isFuture ? 'Less than a minute' : 'Just now';
        }

        $units = [
            31536000 => 'year',
            2592000  => 'month',
            86400    => 'day',
            3600     => 'hour',
            60       => 'minute',
        ];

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

    $currentSessionId   = $_SESSION['sessionID'] ?? null;
    $otherSessionsExist = count(value: array_filter(
        array: $activeSessions, callback: fn ($s) => !checkForEquality(value1: $s['session_id'], value2: $currentSessionId, equalityType: 'strict')
    )) > 0;

    if (isset($_POST['revokeAllOtherSessions'])) {
      $csrfToken = normalizeInput(value: $_POST['csrf_token'] ?? null);
      if (validateCsrfToken(token: $csrfToken)) {
        unsetCsrfToken();
        foreach (fetchActiveSessions(db: $db1, role: $currentUserRole, usercode: $_SESSION['usercode']) as $session) {
          if (!checkForEquality(value1: $session['session_id'], value2: $_SESSION['sessionID'] ?? null, equalityType: 'strict')) {
            removeRememberMeDevice(db1: $db1, db2: $db2, role: $currentUserRole, userCode: $_SESSION['usercode'], sessionID: $session['session_id']);
          }
        }
        setToast(message: 'Signed out of all other sessions.', type: 'success');
      } else {
        setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
      }
      redirectTo(url: './');
  }

    return get_defined_vars();
  }
