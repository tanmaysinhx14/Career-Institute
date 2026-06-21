<?php
  require __DIR__ . '/../bootstrap.php';

  $bootstrapData = bootstrapAccounts([
    'require_login' => true,
    'required_roles' => ['student', 'faculty', 'admin']
  ]);

  extract($bootstrapData, EXTR_OVERWRITE);
?>

<?php // Backend for Profile
  if(checkForEquality(getUserRoleUsingUsercode($_SESSION['usercode']), 'student', 'strict')) { // For Students 
    $isProfileEditable = getSecondsPassed($userRecord['student_profile_updating_timestamp']) >= 86400;
    $isBatchEditable = isEligibleForBatchChange($userRecord['student_batch_updating_timestamp']);
    $profileComplete = checkForEquality($userRecord['student_has_updated_username'], 1, 'strict');

    function canSubmitStudentProfileForm(PDO $db, string $userCode): bool {
      $rateLimit = getUserTimestampRateLimitStatus($db, 'student', $userCode, 'student_profile_rate_limit_timestamp', 60);

      if (($rateLimit['limited'] ?? false) === true) {
        setToast('Please wait ' . max(1, (int) ($rateLimit['retry_after'] ?? 0)) . ' seconds before submitting another profile change.', 'warning', 7000);
        return false;
      }

      touchUserRateLimitTimestamp($db, 'student', $userCode, 'student_profile_rate_limit_timestamp');
      return true;
    }

    if (isset($_POST['saveAdditionalDetails'])) {
      $updatedUsername     = normalizeInput($_POST['updatedUsername'] ?? null);
      $updatedFatherName   = normalizeInput($_POST['fatherName'] ?? null);
      $updatedGuardianName = normalizeInput($_POST['guardianName'] ?? null);
      $batchDetails        = normalizeInput($_POST['batchDetails'] ?? null);
      $updatedSchoolName   = normalizeInput($_POST['schoolName'] ?? null);
      $updatedStudentBio   = normalizeInput($_POST['studentBio'] ?? null);
      $csrfToken           = normalizeInput($_POST['csrf_token'] ?? null);

      if(validateCsrfToken($csrfToken)) {
        unsetCsrfToken();

        if (!canSubmitStudentProfileForm($db1, $_SESSION['usercode'])) {
        }
        elseif (!$profileComplete && !validateUsername($updatedUsername)) {
          setToast('Enter Username according to the Instructions provided.', 'danger', 7000);
        }
        elseif (!$profileComplete) {
          $usernameCheckStatus = checkUserRecord($db1, 'student_details', ['student_username' => $updatedUsername]);

          if(checkForEquality($usernameCheckStatus, true, 'strict')) {
            setToast('This Username has already been taken. Please try another one.', 'danger', 7000);
          }
          elseif (!validateRequiredFormFields([$updatedFatherName, $updatedGuardianName, $batchDetails, $updatedSchoolName])) {
            setToast('One or more required fields are empty!', 'danger', 7000);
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
                $firstTimeStudentDetails = $db1->prepare($STMT_firstTimeStudentDetails);
                $firstTimeStudentDetails->bindValue(':student_username',      $updatedUsername,      PDO::PARAM_STR);
                $firstTimeStudentDetails->bindValue(':student_father_name',   $updatedFatherName,    PDO::PARAM_STR);
                $firstTimeStudentDetails->bindValue(':student_guardian_name', $updatedGuardianName,  PDO::PARAM_STR);
                $firstTimeStudentDetails->bindValue(':student_batch_details', $batchDetails,         PDO::PARAM_STR);
                $firstTimeStudentDetails->bindValue(':student_school_name',   $updatedSchoolName,    PDO::PARAM_STR);
                $firstTimeStudentDetails->bindValue(':student_bio',           $updatedStudentBio,    PDO::PARAM_STR);
                $firstTimeStudentDetails->bindValue(':student_usercode',      $_SESSION['usercode'], PDO::PARAM_STR);
                $firstTimeStudentDetails->execute();

                $STMT_firstTimeStudentConfigurations = 'UPDATE student_configurations
                                                        SET student_has_updated_username       = :student_has_updated_username,
                                                            student_has_updated_account_profile = :student_has_updated_account_profile
                                                        WHERE student_usercode = :student_usercode';
                $firstTimeStudentConfigurations = $db1->prepare($STMT_firstTimeStudentConfigurations);
                $firstTimeStudentConfigurations->bindValue(':student_has_updated_username', 1, PDO::PARAM_BOOL);
                $firstTimeStudentConfigurations->bindValue(':student_has_updated_account_profile', 1, PDO::PARAM_INT);
                $firstTimeStudentConfigurations->bindValue(':student_usercode', $_SESSION['usercode'], PDO::PARAM_STR);
                $firstTimeStudentConfigurations->execute();

                $STMT_firstTimeStudentTimestamps = 'UPDATE student_timestamps
                                                    SET student_profile_updating_timestamp = :student_profile_updating_timestamp
                                                    WHERE student_usercode = :student_usercode';
                $firstTimeStudentTimestamps = $db1->prepare($STMT_firstTimeStudentTimestamps);
                $firstTimeStudentTimestamps->bindValue(':student_profile_updating_timestamp', $currentTimestamp, PDO::PARAM_STR);
                $firstTimeStudentTimestamps->bindValue(':student_usercode', $_SESSION['usercode'], PDO::PARAM_STR);
                $firstTimeStudentTimestamps->execute();

                if ($db1->commit()) {
                  setToast('Profile created successfully.', 'success', 7000);
                  redirectTo('./', 0);
                  break;
                }
              }
              catch (PDOException $ex) {
                if ($db1->inTransaction()) $db1->rollBack();
                if (!isRetryablePdoException($ex)) {
                  setToast('Error occured while Creating Profile. Contact Admin.', 'danger', 7000);
                  logAppError($db2, $_SESSION['usercode'], getCurrentURL(), 'DATABASE', 'Error occured while Creating Student Profile: ' . $ex->getMessage());
                  break;
                }
                $attempt++;
                sleep(5);
              }
            }
            if ($attempt >= $maxAttempts) {
              setToast('Error occured while Creating Profile. Contact Admin.', 'danger', 7000);
            }
          }
        }
        elseif($isProfileEditable) {
          if (validateRequiredFormFields([$updatedFatherName, $updatedGuardianName, $batchDetails, $updatedSchoolName])) {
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

                $update_studentDetails = $db1->prepare($STMT_updateStudentDetails);
                $update_studentDetails->bindValue(':student_father_name',     $updatedFatherName,    PDO::PARAM_STR);
                $update_studentDetails->bindValue(':student_guardian_name',   $updatedGuardianName,  PDO::PARAM_STR);
                if ($isBatchEditable) {
                  $update_studentDetails->bindValue(':student_batch_details', $batchDetails,         PDO::PARAM_STR);
                }
                $update_studentDetails->bindValue(':student_school_name',     $updatedSchoolName,    PDO::PARAM_STR);
                $update_studentDetails->bindValue(':student_bio',             $updatedStudentBio,    PDO::PARAM_STR);
                $update_studentDetails->bindValue(':student_usercode',        $_SESSION['usercode'], PDO::PARAM_STR);
                $update_studentDetails->execute();

                $STMT_uploadProfileUpdationTimestamp = 'UPDATE student_timestamps
                                                        SET student_profile_updating_timestamp = :student_profile_updating_timestamp
                                                        WHERE student_usercode = :student_usercode';
                $uploadProfileUpdationTimestamp = $db1->prepare($STMT_uploadProfileUpdationTimestamp);
                $uploadProfileUpdationTimestamp->bindValue(':student_profile_updating_timestamp', $currentTimestamp, PDO::PARAM_STR);
                $uploadProfileUpdationTimestamp->bindValue(':student_usercode', $_SESSION['usercode'], PDO::PARAM_STR);
                $uploadProfileUpdationTimestamp->execute();

                if ($db1->commit()) {
                  setToast('Profile Details updated successfully.', 'success', 7000);
                  redirectTo('./', 0);
                  break;
                }
              }
              catch (PDOException $ex) {
                if($db1->inTransaction()) $db1->rollBack();
                if(!isRetryablePdoException($ex)) {
                  setToast('Error occured while Updating Additional Details. Contact Admin.', 'danger', 7000);
                  logAppError($db2, $_SESSION['usercode'], getCurrentURL(), 'DATABASE', 'Error occured while Updating Additional Details: ' . $ex->getMessage());
                  break;
                }
                $attempt++;
                sleep(5);
              }
            }
            if($attempt >= $maxAttempts) {
              setToast('Error occured while Updating Additional Details. Contact Admin.', 'danger', 7000);
            }
          }
          else {
            setToast('One or more required fields are empty!', 'danger', 7000);
          }
        }
        else {
          setToast('Profile Details can be changed again after 1 day!', 'danger', 7000);
        }
      }
      else setToast('Page Reload Activity detected. Please avoid reloading the page.', 'danger', 7000);
    }

    elseif (isset($_POST['saveConfigurations'])) {
      $csrfToken = normalizeInput($_POST['csrf_token'] ?? null);

      if(validateCsrfToken($csrfToken)) {
        unsetCsrfToken();

        if (!canSubmitStudentProfileForm($db1, $_SESSION['usercode'])) {
        }
        else {
          $STMT_updateStudentEmailPreference = 'UPDATE student_configurations
                                                SET student_has_opted_email_communication = :student_has_opted_email_communication
                                                WHERE student_usercode = :student_usercode
                                                LIMIT 1';
          $updateStudentEmailPreference = $db1->prepare($STMT_updateStudentEmailPreference);
          $updateStudentEmailPreference->bindValue(':student_has_opted_email_communication', isset($_POST['emailConfiguration']) ? 1 : 0, PDO::PARAM_INT);
          $updateStudentEmailPreference->bindValue(':student_usercode', $_SESSION['usercode'], PDO::PARAM_STR);

          $attempt = 0;
          $maxAttempts = 3;
          while($attempt < $maxAttempts) {
            try {
              if($updateStudentEmailPreference->execute()) {
                setToast('Email Communication Preference saved successfully.', 'success', 7000);
                redirectTo('./', 0);
                break;
              }
            }
            catch (PDOException $ex) {
              if(!isRetryablePdoException($ex)) {
                setToast('Error occured while Updating Email Preference. Contact Admin.', 'danger', 7000);
                logAppError($db2, $_SESSION['usercode'], getCurrentURL(), 'DATABASE', 'Error occured while updating Email Preference: ' . $ex->getMessage());
                break;
              }
            }
            $attempt++;
            sleep(5);
          }
          if($attempt >= $maxAttempts) {
            setToast('Error occured while updating Email Preference. Contact Admin.', 'danger', 7000);
          }
        }
      }
      else setToast('Page Reload Activity detected. Please avoid reloading the page.', 'danger', 7000);
    }
  }

  if(checkForEquality(getUserRoleUsingUsercode($_SESSION['usercode']), 'faculty', 'strict')) { // For Faculties 
    $isProfileEditable = getSecondsPassed($userRecord['faculty_profile_updating_timestamp']) >= 86400;

    $isUsernameEditable = checkForEquality($userRecord['faculty_has_updated_username'], 0, 'strict');
    $profileComplete = checkForEquality($userRecord['faculty_has_updated_username'], 1, 'strict');

    function canSubmitFacultyProfileForm(PDO $db, string $userCode): bool {
      $rateLimit = getUserTimestampRateLimitStatus($db, 'faculty', $userCode, 'faculty_profile_rate_limit_timestamp', 60);

      if (($rateLimit['limited'] ?? false) === true) {
        setToast('Please wait ' . max(1, (int) ($rateLimit['retry_after'] ?? 0)) . ' seconds before submitting another profile change.', 'warning', 7000);
        return false;
      }

      touchUserRateLimitTimestamp($db, 'faculty', $userCode, 'faculty_profile_rate_limit_timestamp');
      return true;
    }

    if (isset($_POST['saveFacultyProfileBtn'])) {
      $updatedName     = normalizeInput($_POST['facultyName']     ?? null);
      $updatedBio      = normalizeInput($_POST['facultyBio']      ?? null);
      $updatedUsername = normalizeInput($_POST['facultyUsername']  ?? null);
      $csrfToken       = normalizeInput($_POST['csrf_token']       ?? null);

      if (validateCsrfToken($csrfToken)) {
        unsetCsrfToken();

        if (!canSubmitFacultyProfileForm($db1, $_SESSION['usercode'])) {
          // toast already set inside canSubmitFacultyProfileForm
        }
        elseif (!$profileComplete && !validateUsername($updatedUsername)) {
          setToast('Enter a valid Username (3–16 alphanumeric characters, must contain at least one letter and one number).', 'danger', 7000);
        }
        elseif (!$profileComplete) {
          $usernameExists = checkUserRecord($db1, 'faculty_details', ['faculty_username' => $updatedUsername]);

          if (checkForEquality($usernameExists, true, 'strict')) {
            setToast('This Username has already been taken. Please try another one.', 'danger', 7000);
          }
          elseif (!validateRequiredFormFields([$updatedName])) {
            setToast('Name is required.', 'danger', 7000);
          }
          else {
            $currentAttemptForUpdatingProfileDetails = 0;
            while ($currentAttemptForUpdatingProfileDetails < 3) {
              try {
                $db1->beginTransaction();

                $db1->prepare('UPDATE faculty_details
                              SET faculty_username = :username,
                                  faculty_name     = :name,
                                  faculty_bio      = :bio
                              WHERE faculty_usercode = :usercode')
                    ->execute([
                      ':username' => $updatedUsername,
                      ':name'     => $updatedName,
                      ':bio'      => $updatedBio,
                      ':usercode' => $_SESSION['usercode'],
                    ]);

                $db1->prepare('UPDATE faculty_configurations
                              SET faculty_has_updated_username        = 1,
                                  faculty_has_updated_account_profile = 1
                              WHERE faculty_usercode = :usercode')
                    ->execute([':usercode' => $_SESSION['usercode']]);

                $db1->prepare('UPDATE faculty_timestamps
                              SET faculty_profile_updating_timestamp = :ts
                              WHERE faculty_usercode = :usercode')
                    ->execute([
                      ':ts'      => getCurrentTimestamp(),
                      ':usercode'=> $_SESSION['usercode'],
                    ]);

                if ($db1->commit()) {
                  setToast('Profile saved successfully.', 'success', 7000);
                  redirectTo('./', 0);
                  break;
                }
              }
              catch (PDOException $ex) {
                if ($db1->inTransaction()) $db1->rollBack();
                if (!isRetryablePdoException($ex)) {
                  setToast('Error saving profile. Contact Admin.', 'danger', 7000);
                  logAppError($db2, $_SESSION['usercode'], getCurrentURL(), 'DATABASE', 'Faculty first-time profile save error: ' . $ex->getMessage());
                  break;
                }
                $currentAttemptForUpdatingProfileDetails++;
                sleep(5);
              }
            }
            if ($currentAttemptForUpdatingProfileDetails >= 3) setToast('Error saving profile. Contact Admin.', 'danger', 7000);
          }
        }
        else {
          if (!$isProfileEditable) {
            setToast('Profile Details can only be changed once per day.', 'danger', 7000);
          }
          elseif (!validateRequiredFormFields([$updatedName])) {
            setToast('Name is required.', 'danger', 7000);
          }
          else {
            $currentAttemptForUpdatingProfileDetails = 0;
            while ($currentAttemptForUpdatingProfileDetails < 3) {
              try {
                $db1->beginTransaction();

                $db1->prepare('UPDATE faculty_details
                              SET faculty_name = :name,
                                  faculty_bio  = :bio
                              WHERE faculty_usercode = :usercode')
                    ->execute([
                      ':name'    => $updatedName,
                      ':bio'     => $updatedBio,
                      ':usercode'=> $_SESSION['usercode'],
                    ]);

                // Mark profile as updated (idempotent)
                $db1->prepare('UPDATE faculty_configurations
                              SET faculty_has_updated_account_profile = 1
                              WHERE faculty_usercode = :usercode')
                    ->execute([':usercode' => $_SESSION['usercode']]);

                $db1->prepare('UPDATE faculty_timestamps
                              SET faculty_profile_updating_timestamp = :ts
                              WHERE faculty_usercode = :usercode')
                    ->execute([
                      ':ts'      => getCurrentTimestamp(),
                      ':usercode'=> $_SESSION['usercode'],
                    ]);

                if ($db1->commit()) {
                  setToast('Profile updated successfully.', 'success', 7000);
                  redirectTo('./', 0);
                  break;
                }
              }
              catch (PDOException $ex) {
                if ($db1->inTransaction()) $db1->rollBack();
                if (!isRetryablePdoException($ex)) {
                  setToast('Error updating profile. Contact Admin.', 'danger', 7000);
                  logAppError($db2, $_SESSION['usercode'], getCurrentURL(), 'DATABASE', 'Faculty profile update error: ' . $ex->getMessage());
                  break;
                }
                $currentAttemptForUpdatingProfileDetails++;
                sleep(5);
              }
            }
            if ($currentAttemptForUpdatingProfileDetails >= 3) setToast('Error updating profile. Contact Admin.', 'danger', 7000);
          }
        }
      }
      else setToast('Page Reload Activity detected. Please avoid reloading the page.', 'danger', 7000);
    }

    elseif (isset($_POST['saveConfigurations'])) {
      $csrfToken = normalizeInput($_POST['csrf_token'] ?? null);

      if (validateCsrfToken($csrfToken)) {
        unsetCsrfToken();

        if (!canSubmitFacultyProfileForm($db1, $_SESSION['usercode'])) {
          // toast already set
        }
        else {
          $emailOptIn = isset($_POST['emailConfiguration']) ? 1 : 0;

          $currentAttemptForUpdatingEmailPreference = 0;
          while ($currentAttemptForUpdatingEmailPreference < 3) {
            try {
              $db1->prepare('UPDATE faculty_configurations
                            SET faculty_has_opted_email_communication = :opt
                            WHERE faculty_usercode = :usercode
                            LIMIT 1')
                  ->execute([
                    ':opt'     => $emailOptIn,
                    ':usercode'=> $_SESSION['usercode'],
                  ]);

              setToast('Email Communication Preference saved successfully.', 'success', 7000);
              redirectTo('./', 0);
              break;
            }
            catch (PDOException $ex) {
              if (!isRetryablePdoException($ex)) {
                setToast('Error updating Email Preference. Contact Admin.', 'danger', 7000);
                logAppError($db2, $_SESSION['usercode'], getCurrentURL(), 'DATABASE', 'Faculty email preference error: ' . $ex->getMessage());
                break;
              }
              $currentAttemptForUpdatingEmailPreference++;
              sleep(5);
            }
          }
          if ($currentAttemptForUpdatingEmailPreference >= 3) setToast('Error updating Email Preference. Contact Admin.', 'danger', 7000);
        }
      }
      else setToast('Page Reload Activity detected. Please avoid reloading the page.', 'danger', 7000);
    }
  }

  if(checkForEquality(getUserRoleUsingUsercode($_SESSION['usercode']), 'admin', 'strict')) { // For Admins 
    function canSubmitAdminPreferencesForm(PDO $db, string $userCode): bool {
      $rateLimit = getUserTimestampRateLimitStatus($db, 'admin', $userCode, 'admin_password_change_rate_limit_timestamp', 60);

      if (($rateLimit['limited'] ?? false) === true) {
        setToast('Please wait ' . max(1, (int) ($rateLimit['retry_after'] ?? 0)) . ' seconds before submitting again.', 'warning', 7000);
        return false;
      }

      touchUserRateLimitTimestamp($db, 'admin', $userCode, 'admin_password_change_rate_limit_timestamp');
      return true;
    }

    if (isset($_POST['saveConfigurations'])) {
      $csrfToken = normalizeInput($_POST['csrf_token'] ?? null);

      if (validateCsrfToken($csrfToken)) {
        unsetCsrfToken();

        if (!canSubmitAdminPreferencesForm($db1, $_SESSION['usercode'])) {
          // toast already set
        }
        else {
          $emailOptIn = isset($_POST['emailConfiguration']) ? 1 : 0;

          $currentAttemptForUpdatingEmailPreference = 0;
          while ($currentAttemptForUpdatingEmailPreference < 3) {
            try {
              $db1->prepare('UPDATE admin_details
                            SET admin_has_opted_email_communication = :opt
                            WHERE admin_usercode = :usercode
                            LIMIT 1')
                  ->execute([
                    ':opt'     => $emailOptIn,
                    ':usercode'=> $_SESSION['usercode'],
                  ]);

              setToast('Email Communication Preference saved successfully.', 'success', 7000);
              redirectTo('./', 0);
              break;
            }
            catch (PDOException $ex) {
              if (!isRetryablePdoException($ex)) {
                setToast('Error updating Email Preference. Contact Super-Admin.', 'danger', 7000);
                logAppError($db2, $_SESSION['usercode'], getCurrentURL(), 'DATABASE', 'Admin email preference error: ' . $ex->getMessage());
                break;
              }
              $currentAttemptForUpdatingEmailPreference++;
              sleep(5);
            }
          }
          if ($currentAttemptForUpdatingEmailPreference >= 3) setToast('Error updating Email Preference. Contact Super-Admin.', 'danger', 7000);
        }
      }
      else setToast('Page Reload Activity detected. Please avoid reloading the page.', 'danger', 7000);
    }
  }

  if (isset($_POST['revokeSession'])) {
    $csrfToken = normalizeInput($_POST['csrf_token'] ?? null);
    $targetSessionID = normalizeInput($_POST['target_session_id'] ?? null);

    if (validateCsrfToken($csrfToken)) {
      unsetCsrfToken();

      if ($targetSessionID === ($_SESSION['sessionID'] ?? null)) {
        setToast('Use the Logout page to end your current session.', 'warning', 7000);
      }
      else {
        removeRememberMeDevice($db1, $db2, $currentUserRole, $_SESSION['usercode'], $targetSessionID);
        setToast('Session revoked successfully.', 'success', 7000);
      }
      redirectTo('./', 0);
    }
    else setToast('Page Reload Activity detected. Please avoid reloading the page.', 'danger', 7000);
  }

  $activeSessions = fetchActiveSessions($db1, $currentUserRole, $_SESSION['usercode']);

  function getDeviceIcon(string $deviceType): string
  {
      return match (strtolower($deviceType)) {
          'mobile', 'phone'   => 'mobile-3',
          'tablet'            => 'tablet',
          'laptop'            => 'computer',
          default             => 'monitor',
      };
  }

  function formatRelativeTime(string $timestamp, bool $isFuture = false): string
  {
      $diff = $isFuture
          ? strtotime($timestamp) - time()
          : time() - strtotime($timestamp);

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
          $count = intdiv($diff, $seconds);
          if ($count >= 1) {
              $unitLabel = $count === 1 ? $label : $label . 's';
              return $isFuture ? "in {$count} {$unitLabel}" : "{$count} {$unitLabel} ago";
          }
      }

      return $isFuture ? 'soon' : 'just now';
  }

  $currentSessionId = $_SESSION['sessionID'] ?? null;

  usort($activeSessions, function ($a, $b) use ($currentSessionId) {
      $aIsCurrent = checkForEquality($a['session_id'], $currentSessionId, 'strict');
      $bIsCurrent = checkForEquality($b['session_id'], $currentSessionId, 'strict');
      if ($aIsCurrent !== $bIsCurrent) {
          return $bIsCurrent <=> $aIsCurrent;
      }
      return strtotime($b['created_at']) <=> strtotime($a['created_at']);
  });

  $currentSessionId   = $_SESSION['sessionID'] ?? null;
  $otherSessionsExist = count(array_filter(
      $activeSessions,
      fn ($s) => !checkForEquality($s['session_id'], $currentSessionId, 'strict')
  )) > 0;

  if (isset($_POST['revokeAllOtherSessions'])) {
    $csrfToken = normalizeInput($_POST['csrf_token'] ?? null);
    if (validateCsrfToken($csrfToken)) {
      unsetCsrfToken();
      foreach (fetchActiveSessions($db1, $currentUserRole, $_SESSION['usercode']) as $session) {
        if (!checkForEquality($session['session_id'], $_SESSION['sessionID'] ?? null, 'strict')) {
          removeRememberMeDevice($db1, $db2, $currentUserRole, $_SESSION['usercode'], $session['session_id']);
        }
      }
      setToast('Signed out of all other sessions.', 'success', 7000);
    } else {
      setToast('Page Reload Activity detected. Please avoid reloading the page.', 'danger', 7000);
    }
    redirectTo('./', 0);
}
?>

<?php // Headers 
  $page_title = "Profile | Career Institute";
  
  require_once '../components/accounts/header.php'; 
  
  $breadcrumb_url_1 = '../dashboard/';
  $breadcrumb_title_1 = 'Dashboard';

  $breadcrumb_url_active = './';
  $breadcrumb_title_active = 'Account Profile';
  
  require_once '../components/breadcrumb.php';
?>

<?php if(checkForEquality(getUserRoleUsingUsercode($_SESSION['usercode']), 'student', 'strict')): ?>
  <section class="flex-grow-1 justify-content-center">
    <!-- STUDENT: TOP HEADER FOR SMALL SCREENS -->
    <header class="bg-dark pt-9 pb-11 d-md-none">
      <div class="container-lg px-7">
        <div class="d-flex flex-column">
          <div class="col">
            <h1 class="fw-bold text-white mb-2">Account Settings</h1>
            <p class="fs-lg text-white text-opacity-75 mb-0">
              Settings for <span class="text-white fw-bold"><?php echo escapeOutput($_SESSION['email'] ?? null); ?></span>
            </p>
          </div>
          <div class="col-auto mt-7">
            <a class="btn btn-primary rounded-pill text-white" href="../dashboard/">Back to Dashboard</a>
          </div>
        </div>
      </div>
    </header>

    <!-- STUDENT: TOP HEADER FOR LARGE SCREENS -->
    <header class="bg-dark pt-9 pb-11 d-none d-md-block">
      <div class="container-lg">
        <div class="row align-items-center">
          <div class="col">
            <h1 class="fw-bold text-white mb-2">Account Settings</h1>
            <p class="fs-lg text-white text-opacity-75 mb-0">
              Settings for <span class="text-white fw-bold"><?php echo escapeOutput($_SESSION['email'] ?? null); ?></span>
            </p>
          </div>
          <div class="col-auto">
            <a class="btn btn-primary rounded-pill text-white" href="../dashboard/">Back to Dashboard</a>
          </div>
        </div>
      </div>
    </header>

    <main class="py-8 py-md-11 px-5 px-lg-0 my-md-n6">
      <div class="container-lg">
        <div class="row">

        <!-- STUDENT: SIDENAV - ONLY VISIBLE WHEN PROFILE IS COMPLETE -->
          <?php if ($profileComplete): ?>
            <div class="col-12 col-lg-3 d-lg-block">
              <div class="card card-bleed shadow-light-lg">
                <div class="collapse d-md-block" id="sidenavCollapse">
                  <div class="card-body">
                    <h6 class="fw-bold text-uppercase mb-3">Account</h6>
                    <ul class="card-list list text-gray-700 mb-6">
                      <li class="list-item active">
                        <a class="list-link text-reset" href="#basic" data-scroll='{"offset": 0}'>Basic Information</a>
                      </li>
                      <li class="list-item">
                        <a class="list-link text-reset" href="#additional" data-scroll='{"offset": 0}'>Additional Information</a>
                      </li>
                      <li class="list-item">
                        <a class="list-link text-reset" href="#communication" data-scroll='{"offset": 0}'>Communication Preferences</a>
                      </li>
                      <li class="list-item">
                        <a class="list-link text-reset" href="#sessions" data-scroll='{"offset": 0}'>Active Sessions</a>
                      </li>
                    </ul>
                  </div>
                </div>
              </div>
            </div>
          <?php endif; ?>

          <div class="col-12 <?php echo $profileComplete ? 'col-lg-9' : ''; ?>">
            <!-- STUDENT: FIRST-TIME SETUP NOTICE -->
            <?php if (!$profileComplete): ?>
              <div class="alert alert-primary mb-5" role="alert">
                <strong>Welcome!</strong> Please complete your profile before continuing.
                Your <strong>Username can only be set once</strong> and cannot be changed later. Choose carefully.
              </div>
            <?php endif; ?>

            <!-- STUDENT: BASIC INFORMATION -->
            <div class="card card-border border-primary card-border-xl shadow-light-lg mb-5" id="basic">
              <div class="card-header"><h4 class="mb-0">Basic Information</h4></div>
              <div class="card-body">
                <div class="row">
                  <div class="col-12 col-md-6">
                    <div class="form-group">
                      <label class="form-label" for="usercode">Student Usercode</label>
                      <input class="form-control bg-body" type="text" id="usercode"
                            value="<?php echo escapeOutput($userRecord['student_usercode'] ?? ''); ?>" disabled />
                    </div>
                  </div>
                  <div class="col-12 col-md-6">
                    <div class="form-group">
                      <label class="form-label" for="email">Student Email</label>
                      <input class="form-control bg-body" type="text" id="email"
                            value="<?php echo escapeOutput($userRecord['student_email'] ?? ''); ?>" disabled />
                    </div>
                  </div>
                  <div class="col-12 col-md-6">
                    <div class="form-group">
                      <label class="form-label" for="usernameDisplay">Student Username</label>
                      <input class="form-control bg-body" type="text" id="usernameDisplay"
                            value="<?php echo isset($userRecord['student_username']) ? escapeOutput($userRecord['student_username']) : 'Not set yet'; ?>" disabled />
                    </div>
                  </div>
                  <div class="col-12 col-md-6">
                    <div class="form-group">
                      <label class="form-label" for="createdAt">Account Created at</label>
                      <input class="form-control bg-body" type="text" id="createdAt"
                            value="<?php echo escapeOutput($userRecord['student_account_creation_timestamp'] ?? ''); ?>" disabled />
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- STUDENT: ADDITIONAL INFORMATION -->
            <div class="card card-border border-primary card-border-xl shadow-light-lg mb-5" id="additional">
              <div class="card-header">
                <h4 class="mb-0">Additional Information</h4>
                <?php if ($profileComplete): ?>
                  <span class="text-muted small">
                    <?php if ($isProfileEditable): ?>
                      <span class="text-success"><span class="material-symbols-outlined" style="position: relative; top: 7px;">check</span> Editing is available now.</span>
                    <?php else: ?>
                      <span class="text-primary"><span class="material-symbols-outlined" style="position: relative; top: 7px;">info</span> Profile can be edited again after 24 hours.</span>
                    <?php endif; ?>
                  </span>
                <?php endif; ?>
              </div>
              <div class="card-body">
                <form method="POST" action="./" id="studentProfileForm">

                  <?php if (!$profileComplete): ?>
                    <div class="row mb-3">
                      <div class="col-12 col-md-6">
                        <div class="form-group">
                          <label class="form-label" for="updatedUsername">
                            Username <span class="text-danger">*</span>
                            <span class="badge bg-warning text-dark ms-2">One-time only</span>
                          </label>
                          <input class="form-control" id="updatedUsername" type="text" name="updatedUsername"
                                placeholder="Choose your username carefully" required />
                          <div class="form-text text-muted mt-1">
                            <ul class="mb-0">
                              <li>3–16 characters long.</li>
                              <li>Letters and numbers only — no symbols.</li>
                              <li>Must contain at least one letter and one number.</li>
                              <li class="text-danger fw-semibold">This cannot be changed after saving.</li>
                            </ul>
                          </div>
                        </div>
                      </div>
                    </div>
                  <?php endif; ?>

                  <div class="row">
                    <div class="col-12 col-md-6">
                      <div class="form-group">
                        <label class="form-label" for="fatherName">Father's Name <span class="text-danger">*</span></label>
                        <input class="form-control" id="fatherName" type="text" name="fatherName"
                              value="<?php echo escapeOutput($userRecord['student_father_name'] ?? ''); ?>"
                              placeholder="Enter your Father's Name"
                              <?php echo ($profileComplete && !$isProfileEditable) ? 'disabled' : 'required'; ?> />
                      </div>
                    </div>
                    <div class="col-12 col-md-6">
                      <div class="form-group">
                        <label class="form-label" for="guardianName">Guardian's Name <span class="text-danger">*</span></label>
                        <input class="form-control" id="guardianName" type="text" name="guardianName"
                              value="<?php echo escapeOutput($userRecord['student_guardian_name'] ?? ''); ?>"
                              placeholder="Enter your Guardian's Name"
                              <?php echo ($profileComplete && !$isProfileEditable) ? 'disabled' : 'required'; ?> />
                      </div>
                    </div>
                  </div>

                  <?php if (!$isBatchEditable): ?>
                    <div class="row">
                      <div class="col-auto">
                        <div class="form-group">
                          <button id="batchBtn" class="btn btn-primary dropdown-toggle mb-3" type="button" disabled>
                            <?php echo isset($userRecord['student_batch_details']) ? prettyPrintClassCode(escapeOutput($userRecord['student_batch_details'])) : 'Select Your Batch Details'; ?>
                          </button>
                          <input type="hidden" name="batchDetails" value="<?php echo escapeOutput($userRecord['student_batch_details'] ?? ''); ?>" />
                        </div>
                      </div>
                    </div>

                  <?php else: ?>
                    <div class="row">
                      <div class="col-auto">
                        <div class="form-group">
                          <p class="form-label">Board of Education <?php echo $profileComplete ? '<span class="text-primary">(Batch Details can be changed now)</span>' : ''; ?></p>
                          <button id="boardBtn" class="btn btn-primary dropdown-toggle mb-3" type="button" data-bs-toggle="dropdown" aria-expanded="false">Select Board of Education</button>
                          <ul class="dropdown-menu" id="boardMenu">
                            <li><a class="dropdown-item board-option" data-value="CBSE" href="#">CBSE</a></li>
                            <li><a class="dropdown-item board-option" data-value="BSEB" href="#">BSEB</a></li>
                            <li><a class="dropdown-item board-option" data-value="ICSE" href="#">ICSE</a></li>
                          </ul>
                          <input type="hidden" name="boardDetails" id="boardInput">
                        </div>
                      </div>
                      <div class="col-auto">
                        <div class="form-group">
                          <p class="form-label">Batch Details <span class="text-danger">*</span></p>
                          <button id="batchBtn" class="btn btn-primary dropdown-toggle mb-3" type="button" data-bs-toggle="dropdown" aria-expanded="false" disabled aria-disabled="true">Select Your Batch Details</button>
                          <ul class="dropdown-menu" id="batchMenu"></ul>
                          <input type="hidden" name="batchDetails" id="batchInput">
                        </div>
                      </div>

                      <?php
                        $array_batchlist = retrieveActiveBatchlist($db2);
                        $batches = array_values(json_decode($array_batchlist["value"], true));
                        $prettyMap = [];
                        foreach ($batches as $code) { $prettyMap[$code] = prettyPrintClassCode($code); }
                        $js_batches = json_encode($batches, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
                        $js_pretty  = json_encode($prettyMap, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
                      ?>
                      <script>
                        const ALL_BATCHES = <?php echo $js_batches; ?>;
                        const PRETTY_BATCH_MAP = <?php echo $js_pretty; ?>;

                        function populateBatchMenu(filtered) {
                          const menu = document.getElementById('batchMenu');
                          menu.innerHTML = '';
                          if (!filtered.length) {
                            const li = document.createElement('li');
                            li.innerHTML = '<span class="dropdown-item-text">No batches available for selected board</span>';
                            menu.appendChild(li);
                            return;
                          }
                          filtered.forEach(code => {
                            const pretty = PRETTY_BATCH_MAP[code] || code;
                            const li = document.createElement('li');
                            li.innerHTML = `<a class="dropdown-item batch-option" data-value="${String(code)}" href="#">${String(pretty)}</a>`;
                            menu.appendChild(li);
                          });
                        }

                        document.querySelectorAll('.board-option').forEach(item => {
                          item.addEventListener('click', e => {
                            e.preventDefault();
                            const board = item.getAttribute('data-value').trim();
                            document.getElementById('boardInput').value = board;
                            document.getElementById('boardBtn').innerText = board;
                            const filtered = ALL_BATCHES.filter(code => String(code).includes(board));
                            populateBatchMenu(filtered);
                            const batchBtn = document.getElementById('batchBtn');
                            if (filtered.length) {
                              batchBtn.removeAttribute('disabled');
                              batchBtn.setAttribute('aria-disabled', 'false');
                            } else {
                              batchBtn.setAttribute('disabled', '');
                              batchBtn.setAttribute('aria-disabled', 'true');
                            }
                          });
                        });

                        document.getElementById('batchMenu').addEventListener('click', e => {
                          const target = e.target;
                          if (target && target.classList.contains('batch-option')) {
                            e.preventDefault();
                            const code = target.getAttribute('data-value').trim();
                            const pretty = PRETTY_BATCH_MAP[code] || code;
                            document.getElementById('batchInput').value = code;
                            document.getElementById('batchBtn').innerText = pretty;
                          }
                        });
                      </script>
                    </div>
                  <?php endif; ?>

                  <div class="row">
                    <div class="col-12 col-md-6">
                      <div class="form-group">
                        <label class="form-label" for="schoolName">School Name <span class="text-danger">*</span></label>
                        <input class="form-control" id="schoolName" type="text" name="schoolName"
                              value="<?php echo escapeOutput($userRecord['student_school_name'] ?? ''); ?>"
                              placeholder="Enter your School Name"
                              <?php echo ($profileComplete && !$isProfileEditable) ? 'disabled' : 'required'; ?> />
                      </div>
                    </div>
                    <div class="col-12 col-md-6">
                      <div class="form-group">
                        <label class="form-label" for="studentBio">Student Bio</label>
                        <input class="form-control" id="studentBio" type="text" name="studentBio"
                              value="<?php echo escapeOutput(decodeOutput($userRecord['student_bio'] ?? '')); ?>"
                              placeholder="Enter something about you ..."
                              <?php echo ($profileComplete && !$isProfileEditable) ? 'disabled' : ''; ?> />
                      </div>
                    </div>
                  </div>

                  <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generateCsrfToken()); ?>" />
                  <?php echo $profileAdditionalInfoFormStatus ?? null; ?>

                  <?php if (!$profileComplete): ?>
                    <button class="mt-7 btn btn-sm btn-warning rounded-pill text-dark" type="button" onclick="confirmFirstTimeSave()">
                      Save Profile &amp; Set Username
                    </button>
                    <button id="realSubmitBtn" class="d-none" type="submit" name="saveAdditionalDetails"></button>
                  <?php elseif ($isProfileEditable): ?>
                    <button class="mt-7 btn btn-sm btn-warning rounded-pill text-dark" type="submit" name="saveAdditionalDetails">
                      Save Details
                    </button>
                  <?php else: ?>
                    <button class="mt-7 btn btn-sm btn-secondary rounded-pill" type="button" disabled>
                      Save Details (available after 24 hours)
                    </button>
                  <?php endif; ?>
                </form>
              </div>
            </div>

            <!-- STUDENT: COMMUNICATION PREFERENCES -->
            <?php if ($profileComplete): ?>
              <div class="card card-border border-primary card-border-xl shadow-light-lg mb-5" id="communication">
                <div class="card-header"><h4 class="mb-0">Communication Preferences</h4></div>
                <div class="card-body">
                  <form method="POST" action="./">
                    <div class="list-group-item">
                      <div class="row align-items-center">
                        <div class="col">
                          <p class="mb-3">E-Mail Notifications on <span class="text-primary"><?php echo escapeOutput($_SESSION['email'] ?? ''); ?></span></p>
                          <small class="text-gray-700">You will receieve promotional messages/advertisements along with important security notifications regarding your account.</small>
                        </div>
                        <div class="col-auto">
                          <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="emailNotifications" name="emailConfiguration"
                                  <?php echo (isset($userRecord['student_has_opted_email_communication']) && $userRecord['student_has_opted_email_communication'] === 1) ? 'checked' : ''; ?> />
                          </div>
                        </div>
                      </div>
                      <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generateCsrfToken()); ?>" />
                      <?php echo $profileConfigurationFormStatus ?? null; ?>
                      <button class="btn btn-sm btn-warning rounded-pill text-dark mt-5" type="submit" name="saveConfigurations">Save Configurations</button>
                    </div>
                  </form>
                </div>
              </div>
            <?php endif; ?>

            <!-- STUDENT: ACTIVE SESSIONS -->
            <div class="card card-border border-primary card-border-xl shadow-light-lg mb-5" id="sessions">

              <div class="card-header d-flex justify-content-between align-items-center">
                <div>
                  <h4 class="mb-0">Active Sessions</h4>
                  <small class="text-muted"><?php echo count($activeSessions); ?> device<?php echo count($activeSessions) === 1 ? '' : 's'; ?> signed in</small>
                </div>
                <?php if ($otherSessionsExist): ?>
                  <form method="POST" action="./" onsubmit="return confirm('Sign out every other session? You\'ll stay signed in on this device.');">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generateCsrfToken()); ?>">
                    <button class="btn btn-sm btn-outline-danger" type="submit" name="revokeAllOtherSessions">
                      <i class="ti ti-logout me-1"></i>Sign out other sessions
                    </button>
                  </form>
                <?php endif; ?>
              </div>

              <div class="card-body p-0">
                <?php if (empty($activeSessions)): ?>
                  <div class="text-center text-muted py-4">
                    <i class="ti ti-device-desktop-off d-block mb-2" style="font-size: 1.5rem;"></i>
                    No active sessions found.
                  </div>
                <?php else: ?>
                  <?php foreach ($activeSessions as $session): ?>
                    <?php
                      $isCurrent     = checkForEquality($session['session_id'], $currentSessionId, 'strict');
                      $secondsToExpiry = strtotime($session['expires_at']) - time();
                      $expiringSoon  = $secondsToExpiry > 0 && $secondsToExpiry < 86400;
                      $icon          = getDeviceIcon($session['device_type']);
                    ?>
                    <div class="d-flex align-items-center gap-3 px-4 py-3 <?php echo $isCurrent ? 'bg-success bg-opacity-10' : ''; ?> border-bottom">

                      <div class="d-flex align-items-center justify-content-center rounded-circle bg-light flex-shrink-0"
                          style="width: 38px; height: 38px;">
                        <span class="material-symbols-outlined <?php echo $isCurrent ? 'text-success' : 'text-muted'; ?>">
                          <?php echo escapeOutput($icon); ?>
                        </span>
                      </div>

                      <div class="flex-grow-1 min-width-0">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                          <strong><?php echo escapeOutput($session['browser']); ?> on <?php echo escapeOutput($session['platform']); ?></strong>
                          <?php if ($isCurrent): ?>
                            <span class="badge bg-success">This device</span>
                          <?php endif; ?>
                        </div>
                        <small class="text-muted d-block mt-1">
                          <i class="ti ti-map-pin"></i>
                          <?php echo escapeOutput($session['location'] ?? $session['ip_address']); ?>
                          &nbsp;·&nbsp;
                          <?php echo $isCurrent ? 'Active now' : 'Last active ' . escapeOutput(formatRelativeTime($session['created_at'])); ?>
                          &nbsp;·&nbsp;
                          <?php if ($expiringSoon): ?>
                            <span class="text-warning">Expires <?php echo escapeOutput(formatRelativeTime($session['expires_at'], true)); ?></span>
                          <?php else: ?>
                            <?php echo ((int) $session['remember_me'] === 1)
                                ? 'Remembered · expires ' . escapeOutput(formatRelativeTime($session['expires_at'], true))
                                : 'This session only'; ?>
                          <?php endif; ?>
                        </small>
                      </div>

                      <?php if (!$isCurrent): ?>
                        <form method="POST" action="./" class="flex-shrink-0"
                              onsubmit="return confirm('Sign out this device? It will need to log in again.');">
                          <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generateCsrfToken()); ?>">
                          <input type="hidden" name="target_session_id" value="<?php echo escapeOutput($session['session_id']); ?>">
                          <button class="btn btn-sm btn-outline-danger" type="submit" name="revokeSession">Revoke</button>
                        </form>
                      <?php endif; ?>

                    </div>
                  <?php endforeach; ?>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>
      </div>
    </main>
  </section>

  <?php if (!$profileComplete): ?>
    <script type="text/javascript">
      function confirmFirstTimeSave() {
        const username = document.getElementById('updatedUsername')?.value?.trim();
        if (!username) { alert('Please enter a username before saving.'); return; }
        const confirmed = confirm(
          'You are about to set your username to "' + username + '".\n\nThis CANNOT be changed once saved.\n\nAre you sure you want to continue?'
        );
        if (confirmed) document.getElementById('realSubmitBtn').click();
      }
    </script>
    
  <?php endif; ?>

<?php elseif(checkForEquality(getUserRoleUsingUsercode($_SESSION['usercode']), 'faculty', 'strict')): ?>
  <section class="flex-grow-1 justify-content-center">
    <!-- FACULTY: TOP HEADER FOR SMALL SCREENS -->
    <header class="bg-dark pt-9 pb-11 d-md-none">
      <div class="container-lg px-7">
        <div class="d-flex flex-column">
          <div class="col">
            <h1 class="fw-bold text-white mb-2">Account Settings</h1>
            <p class="fs-lg text-white text-opacity-75 mb-0">
              Settings for <span class="text-white fw-bold"><?php echo escapeOutput($_SESSION['email']); ?></span>
            </p>
          </div>
          <div class="col-auto mt-7">
            <a class="btn btn-primary rounded-pill text-white" href="../../dashboard/">Back to Dashboard</a>
          </div>
        </div>
      </div>
    </header>

    <!-- FACULTY: TOP HEADER FOR LARGE SCREENS -->
    <header class="bg-dark pt-9 pb-11 d-none d-md-block">
      <div class="container-lg">
        <div class="row align-items-center">
          <div class="col">
            <h1 class="fw-bold text-white mb-2">Account Settings</h1>
            <p class="fs-lg text-white text-opacity-75 mb-0">
              Settings for <span class="text-white fw-bold"><?php echo escapeOutput($_SESSION['email']); ?></span>
            </p>
          </div>
          <div class="col-auto">
            <a class="btn btn-primary rounded-pill text-white" href="../../dashboard/">Back to Dashboard</a>
          </div>
        </div>
      </div>
    </header>

    <main class="py-8 py-md-11 px-5 px-lg-0 my-md-n6">
      <div class="container-lg">
        <div class="row">

          <!-- FACULTY: SIDENAV - ONLY VISIBLE WHEN PROFILE IS COMPLETE -->
          <?php if ($profileComplete): ?>
            <div class="col-12 col-lg-3 d-lg-block">
              <div class="card card-bleed shadow-light-lg">
                <div class="collapse d-md-block" id="sidenavCollapse">
                  <div class="card-body">
                    <h6 class="fw-bold text-uppercase mb-3">Account</h6>
                    <ul class="card-list list text-gray-700 mb-6">
                      <li class="list-item active">
                        <a class="list-link text-reset" href="#basic" data-scroll='{"offset": 0}'>Basic Information</a>
                      </li>
                      <li class="list-item">
                        <a class="list-link text-reset" href="#additional" data-scroll='{"offset": 0}'>Additional Information</a>
                      </li>
                      <li class="list-item">
                        <a class="list-link text-reset" href="#batches" data-scroll='{"offset": 0}'>Assigned Batches</a>
                      </li>
                      <li class="list-item">
                        <a class="list-link text-reset" href="#communication" data-scroll='{"offset": 0}'>Communication Preferences</a>
                      </li>
                      <li class="list-item">
                        <a class="list-link text-reset" href="#sessions" data-scroll='{"offset": 0}'>Active Sessions</a>
                      </li>
                    </ul>
                  </div>
                </div>
              </div>
            </div>
          <?php endif; ?>

          <div class="col-12 <?php echo $profileComplete ? 'col-lg-9' : ''; ?>">
            <!-- FACULTY: FIRST-TIME SETUP NOTICE -->
            <?php if (!$profileComplete): ?>
              <div class="alert alert-warning mb-5" role="alert">
                <strong>Welcome!</strong> Please complete your profile before continuing.
                Your <strong>Username can only be set once</strong> and cannot be changed later. Choose carefully.
              </div>
            <?php endif; ?>

            <!-- FACULTY: BASIC INFORMATION -->
            <div class="card card-border border-primary card-border-xl shadow-light-lg mb-5" id="basic">
              <div class="card-header">
                <h4 class="mb-0">Basic Information</h4>
              </div>
              <div class="card-body">
                <div class="row">
                  <div class="col-12 col-md-6">
                    <div class="form-group">
                      <label class="form-label">Faculty Usercode</label>
                      <input class="form-control bg-body" type="text"
                            value="<?php echo escapeOutput($userRecord['faculty_usercode'] ?? ''); ?>" disabled />
                    </div>
                  </div>
                  <div class="col-12 col-md-6">
                    <div class="form-group">
                      <label class="form-label">Associated Email</label>
                      <input class="form-control bg-body" type="text"
                            value="<?php echo escapeOutput($userRecord['faculty_email'] ?? ''); ?>" disabled />
                    </div>
                  </div>
                  <div class="col-12 col-md-6">
                    <div class="form-group">
                      <label class="form-label">Username</label>
                      <input class="form-control bg-body" type="text"
                            value="<?php echo escapeOutput($userRecord['faculty_username'] ?? ($profileComplete ? '—' : 'Not set yet')); ?>"
                            disabled />
                    </div>
                  </div>
                  <div class="col-12 col-md-6">
                    <div class="form-group">
                      <label class="form-label">Account Created at</label>
                      <input class="form-control bg-body" type="text"
                            value="<?php echo escapeOutput($userRecord['faculty_account_creation_timestamp'] ?? ''); ?>" disabled />
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- FACULTY: ADDITIONAL INFORMATION -->
            <div class="card card-border border-primary card-border-xl shadow-light-lg mb-5" id="additional">
              <div class="card-header">
                <h4 class="mb-0">Additional Information</h4>
                <?php if ($profileComplete): ?>
                  <span class="text-muted small">
                    <?php if ($isProfileEditable): ?>
                      <span class="text-success">
                        <span class="material-symbols-outlined"
                              style="position: relative; top: 7px;">check</span> 
                        Editing is available now.
                      </span>
                    <?php else: ?>
                      <span class="text-primary">
                        <span class="material-symbols-outlined" 
                              style="position: relative; top: 7px;">info</span>
                        Profile can be edited again after 24 hours.
                      </span>
                    <?php endif; ?>
                  </span>
                <?php endif; ?>
              </div>
              <div class="card-body">
                <form method="POST" action="./" id="facultyProfileForm">

                  <!-- USERNAME FIELD - VISIBLE DURING INITIAL SETUP ONLY -->
                  <?php if (!$profileComplete): ?>
                    <div class="row mb-3">
                      <div class="col-12 col-md-6">
                        <div class="form-group">
                          <label class="form-label" for="facultyUsername">
                            Username <span class="text-danger">*</span>
                            <span class="badge bg-warning text-dark ms-2">One-time only</span>
                          </label>
                          <input class="form-control"
                                id="facultyUsername"
                                type="text"
                                name="facultyUsername"
                                placeholder="Choose your username carefully"
                                required />
                          <div class="form-text text-muted mt-1">
                            <ul class="mb-0">
                              <li>3–16 characters long.</li>
                              <li>Letters and numbers only — no symbols.</li>
                              <li>Must contain at least one letter and one number.</li>
                              <li class="text-danger fw-semibold">This cannot be changed after saving.</li>
                            </ul>
                          </div>
                        </div>
                      </div>
                    </div>
                  <?php endif; ?>

                  <div class="row">
                    <div class="col-12 col-md-6">
                      <div class="form-group">
                        <label class="form-label" for="facultyName">
                          Full Name <span class="text-danger">*</span>
                        </label>
                        <input class="form-control"
                              id="facultyName"
                              type="text"
                              name="facultyName"
                              value="<?php echo escapeOutput($userRecord['faculty_name'] ?? ''); ?>"
                              placeholder="Enter your full name"
                              <?php echo ($profileComplete && !$isProfileEditable) ? 'disabled' : 'required'; ?> />
                      </div>
                    </div>
                    <div class="col-12 col-md-6">
                      <div class="form-group">
                        <label class="form-label" for="facultyBio">Bio</label>
                        <input class="form-control"
                              id="facultyBio"
                              type="text"
                              name="facultyBio"
                              value="<?php echo escapeOutput(decodeOutput($userRecord['faculty_bio'] ?? '')); ?>"
                              placeholder="Tell students something about yourself…"
                              <?php echo ($profileComplete && !$isProfileEditable) ? 'disabled' : ''; ?> />
                      </div>
                    </div>
                  </div>

                  <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generateCsrfToken()); ?>" />

                  <?php if (!$profileComplete): ?>
                    <button class="btn btn-sm btn-warning rounded-pill text-dark"
                            type="button"
                            onclick="confirmFirstTimeSave()">
                      Save Profile &amp; Set Username
                    </button>
                  <?php elseif ($isProfileEditable): ?>
                    <button class="btn btn-sm btn-warning rounded-pill text-dark mt-4"
                            type="submit"
                            name="saveFacultyProfileBtn">
                      Save Details
                    </button>
                  <?php else: ?>
                    <button class="btn btn-sm btn-secondary rounded-pill mt-4" type="button" disabled>
                      Save Details (available after 24 hours)
                    </button>
                  <?php endif; ?>

                  <!-- JAVASCRIPT ALERT BEFORE SUBMITTING -->
                  <?php if (!$profileComplete): ?>
                    <button id="realSubmitBtn" class="d-none" type="submit" name="saveFacultyProfileBtn"></button>
                  <?php endif; ?>
                </form>
              </div>
            </div>

            <!-- FACULTY: ASSIGNED BATCHES -->
            <?php if ($profileComplete): ?>
              <div class="card card-border border-primary card-border-xl shadow-light-lg mb-5" id="batches">
                <div class="card-header">
                  <h4 class="mb-0">Assigned Batches</h4>
                  <span class="text-muted small">Managed by admins — contact an admin to make changes.</span>
                </div>
                <div class="card-body">
                  <?php
                    $rawBatchList = $userRecord['faculty_batch_subject_map'] ?? '[]';
                    $batchList    = json_decode($rawBatchList, true);
                  ?>
                  <?php if (empty($batchList)): ?>
                    <p class="text-muted mb-0">No batches have been assigned yet.</p>
                  <?php else: ?>
                    <div class="table-responsive">
                      <table class="table table-hover table-sm align-middle mb-0">
                        <thead class="table-dark">
                          <tr>
                            <th scope="col">S. No.</th>
                            <th scope="col">Batch</th>
                            <th scope="col">Subject</th>
                          </tr>
                        </thead>
                        <tbody>
                          <?php foreach ($batchList as $index => $pair): ?>
                          <tr>
                            <td><?php echo $index + 1; ?></td>
                            <td><code><?php echo escapeOutput(prettyPrintClassCode($pair['batch'] ?? '')); ?></code></td>
                            <td><?php echo escapeOutput($pair['subject'] ?? '—'); ?></td>
                          </tr>
                          <?php endforeach; ?>
                        </tbody>
                      </table>
                    </div>
                  <?php endif; ?>
                </div>
              </div>
            <?php endif; ?>

            <!-- FACULTY: COMMUNICATION PREFERENCES -->
            <?php if ($profileComplete): ?>
              <div class="card card-border border-primary card-border-xl shadow-light-lg mb-5" id="communication">
                <div class="card-header">
                  <h4 class="mb-0">Communication Preferences</h4>
                </div>
                <div class="card-body">
                  <form method="POST" action="./">
                    <div class="list-group-item">
                      <div class="row align-items-center">
                        <div class="col">
                          <p class="mb-3">
                            E-Mail Notifications on
                            <span class="text-primary"><?php echo escapeOutput($_SESSION['email'] ?? ''); ?></span>
                          </p>
                          <small class="text-gray-700">
                            You will receive important security notifications and platform announcements for your account.
                          </small>
                        </div>
                        <div class="col-auto">
                          <div class="form-check form-switch">
                            <input class="form-check-input"
                                  type="checkbox"
                                  role="switch"
                                  id="emailNotifications"
                                  name="emailConfiguration"
                                  <?php echo (isset($userRecord['faculty_has_opted_email_communication']) && $userRecord['faculty_has_opted_email_communication'] === 1) ? 'checked' : ''; ?> />
                          </div>
                        </div>
                      </div>
                      <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generateCsrfToken()); ?>" />
                      <button class="btn btn-sm btn-warning rounded-pill text-dark mt-5"
                              type="submit"
                              name="saveConfigurations">
                        Save Configurations
                      </button>
                    </div>
                  </form>
                </div>
              </div>
            <?php endif; ?>

            <!-- FACULTY: ACTIVE SESSIONS -->
            <div class="card card-border border-primary card-border-xl shadow-light-lg mb-5" id="sessions">
              <div class="card-header"><h4 class="mb-0">Active Sessions</h4></div>
              <div class="card-body">
                <?php foreach ($activeSessions as $session): ?>
                  <?php $isCurrent = checkForEquality($session['session_id'], $_SESSION['sessionID'] ?? null, 'strict'); ?>
                  <div class="list-group-item d-flex justify-content-between align-items-center mb-2">
                    <div>
                      <strong><?php echo escapeOutput($session['browser']); ?> on <?php echo escapeOutput($session['platform']); ?></strong>
                      <?php if ($isCurrent): ?><span class="badge bg-success ms-2">This device</span><?php endif; ?>
                      <br>
                      <small class="text-muted">
                        <?php echo escapeOutput($session['device_type']); ?> ·
                        <?php echo escapeOutput($session['ip_address']); ?> ·
                        Created <?php echo escapeOutput(formatTimestampForDisplay($session['created_at'])); ?> ·
                        Expires <?php echo escapeOutput(formatTimestampForDisplay($session['expires_at'])); ?>
                        <?php echo ((int) $session['remember_me'] === 1) ? ' · Remembered' : ' · This session only'; ?>
                      </small>
                    </div>
                    <?php if (!$isCurrent): ?>
                      <form method="POST" action="./">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generateCsrfToken()); ?>">
                        <input type="hidden" name="target_session_id" value="<?php echo escapeOutput($session['session_id']); ?>">
                        <button class="btn btn-sm btn-outline-danger" type="submit" name="revokeSession">Revoke</button>
                      </form>
                    <?php endif; ?>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          </div>
        </div>
      </div>
    </main>
  </section>

  <?php if (!$profileComplete): ?>
    <script type="text/javascript">
      function confirmFirstTimeSave() {
        const username = document.getElementById('facultyUsername')?.value?.trim();
        if (!username) {
          alert('Please enter a username before saving.');
          return;
        }
        const confirmed = confirm(
          'You are about to set your username to "' + username + '".\n\n' +
          'This CANNOT be changed once saved.\n\n' +
          'Are you sure you want to continue?'
        );
        if (confirmed) {
          document.getElementById('realSubmitBtn').click();
        }
      }
    </script>

  <?php endif; ?>

<?php elseif(checkForEquality(getUserRoleUsingUsercode($_SESSION['usercode']), 'admin', 'strict')): ?>
  <section class="flex-grow-1 justify-content-center">
    <!-- FOR SMALL SCREENS -->
    <header class="bg-dark pt-9 pb-11 d-md-none">
      <div class="container-lg px-7">
        <div class="d-flex flex-column">
          <div class="col">
            <h1 class="fw-bold text-white mb-2">Account Settings</h1>
            <p class="fs-lg text-white text-opacity-75 mb-0">
              Settings for <span class="text-white fw-bold"><?php echo escapeOutput($_SESSION['email'] ?? ''); ?></span>
            </p>
          </div>
          <div class="col-auto mt-7">
            <a class="btn btn-primary rounded-pill text-white" href="../../dashboard/">Back to Dashboard</a>
          </div>
        </div>
      </div>
    </header>

    <!-- FOR LARGE SCREENS -->
    <header class="bg-dark pt-9 pb-11 d-none d-md-block">
      <div class="container-lg">
        <div class="row align-items-center">
          <div class="col">
            <h1 class="fw-bold text-white mb-2">Account Settings</h1>
            <p class="fs-lg text-white text-opacity-75 mb-0">
              Settings for <span class="text-white fw-bold"><?php echo escapeOutput($_SESSION['email'] ?? ''); ?></span>
            </p>
          </div>
          <div class="col-auto">
            <a class="btn btn-primary rounded-pill text-white" href="../../dashboard/">Back to Dashboard</a>
          </div>
        </div>
      </div>
    </header>

    <main class="py-8 py-md-11 px-5 px-lg-0 my-md-n6">
      <div class="container-lg">
        <div class="row">

          <!-- ADMIN: SIDENAV -->
          <div class="col-12 col-lg-3 d-lg-block">
            <div class="card card-bleed shadow-light-lg">
              <div class="collapse d-md-block" id="sidenavCollapse">
                <div class="card-body">
                  <h6 class="fw-bold text-uppercase mb-3">Account</h6>
                  <ul class="card-list list text-gray-700 mb-6">
                    <li class="list-item active">
                      <a class="list-link text-reset" href="#basic" data-scroll='{"offset": 0}'>Basic Information</a>
                    </li>
                    <li class="list-item">
                      <a class="list-link text-reset" href="#communication" data-scroll='{"offset": 0}'>Communication Preferences</a>
                    </li>
                  </ul>
                  <div class="alert alert-info p-3 mb-0" role="alert" style="font-size: 0.8rem;">
                    Admin profile fields are managed at the system level. Contact the super-admin to request changes.
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div class="col-12 col-lg-9">

            <!-- ADMIN: BASIC INFORMATION -->
            <div class="card card-border border-primary card-border-xl shadow-light-lg mb-5" id="basic">
              <div class="card-header d-flex align-items-center gap-2">
                <h4 class="mb-0">Basic Information</h4>
                <span class="badge bg-secondary">Read-only</span>
              </div>
              <div class="card-body">
                <div class="row">
                  <div class="col-12 col-md-6">
                    <div class="form-group">
                      <label class="form-label">Admin Usercode</label>
                      <input class="form-control bg-body" type="text"
                            value="<?php echo escapeOutput($userRecord['admin_usercode'] ?? ''); ?>" disabled />
                    </div>
                  </div>
                  <div class="col-12 col-md-6">
                    <div class="form-group">
                      <label class="form-label">Associated Email</label>
                      <input class="form-control bg-body" type="text"
                            value="<?php echo escapeOutput($userRecord['admin_email'] ?? ''); ?>" disabled />
                    </div>
                  </div>
                  <div class="col-12 col-md-6">
                    <div class="form-group">
                      <label class="form-label">Username</label>
                      <input class="form-control bg-body" type="text"
                            value="<?php echo escapeOutput($userRecord['admin_username'] ?? ''); ?>" disabled />
                    </div>
                  </div>
                  <div class="col-12 col-md-6">
                    <div class="form-group">
                      <label class="form-label">Full Name</label>
                      <input class="form-control bg-body" type="text"
                            value="<?php echo escapeOutput($userRecord['admin_name'] ?? ''); ?>" disabled />
                    </div>
                  </div>
                  <div class="col-12">
                    <div class="form-group">
                      <label class="form-label">Bio</label>
                      <input class="form-control bg-body" type="text"
                            value="<?php echo escapeOutput(decodeOutput($userRecord['admin_bio'] ?? '')); ?>" disabled />
                    </div>
                  </div>
                </div>
                <p class="text-muted small mt-3 mb-0">
                  To update any of the above details, contact the super-admin or open a support ticket.
                </p>
              </div>
            </div>

            <!-- ADMIN: COMMUNICATION PREFERENCES -->
            <div class="card card-border border-primary card-border-xl shadow-light-lg mb-5" id="communication">
              <div class="card-header">
                <h4 class="mb-0">Communication Preferences</h4>
              </div>
              <div class="card-body">
                <form method="POST" action="./">
                  <div class="list-group-item">
                    <div class="row align-items-center">
                      <div class="col">
                        <p class="mb-3">
                          E-Mail Notifications on
                          <span class="text-primary"><?php echo escapeOutput($_SESSION['email'] ?? ''); ?></span>
                        </p>
                        <small class="text-gray-700">
                          You will receive important security notifications and platform announcements for your account.
                        </small>
                      </div>
                      <div class="col-auto">
                        <div class="form-check form-switch">
                          <input class="form-check-input"
                                type="checkbox"
                                role="switch"
                                id="emailNotifications"
                                name="emailConfiguration"
                                <?php echo (isset($userRecord['admin_has_opted_email_communication']) && $userRecord['admin_has_opted_email_communication'] === 1) ? 'checked' : ''; ?> />
                        </div>
                      </div>
                    </div>
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generateCsrfToken()); ?>" />
                    <button class="btn btn-sm btn-warning rounded-pill text-dark mt-5"
                            type="submit"
                            name="saveConfigurations">
                      Save Configurations
                    </button>
                  </div>
                </form>
              </div>
            </div>

            <!-- ADMIN: ACTIVE SESSIONS -->
            <div class="card card-border border-primary card-border-xl shadow-light-lg mb-5" id="sessions">
              <div class="card-header"><h4 class="mb-0">Active Sessions</h4></div>
              <div class="card-body">
                <?php foreach ($activeSessions as $session): ?>
                  <?php $isCurrent = checkForEquality($session['session_id'], $_SESSION['sessionID'] ?? null, 'strict'); ?>
                  <div class="list-group-item d-flex justify-content-between align-items-center mb-2">
                    <div>
                      <strong><?php echo escapeOutput($session['browser']); ?> on <?php echo escapeOutput($session['platform']); ?></strong>
                      <?php if ($isCurrent): ?><span class="badge bg-success ms-2">This device</span><?php endif; ?>
                      <br>
                      <small class="text-muted">
                        <?php echo escapeOutput($session['device_type']); ?> ·
                        <?php echo escapeOutput($session['ip_address']); ?> ·
                        Created <?php echo escapeOutput(formatTimestampForDisplay($session['created_at'])); ?> ·
                        Expires <?php echo escapeOutput(formatTimestampForDisplay($session['expires_at'])); ?>
                        <?php echo ((int) $session['remember_me'] === 1) ? ' · Remembered' : ' · This session only'; ?>
                      </small>
                    </div>
                    <?php if (!$isCurrent): ?>
                      <form method="POST" action="./">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generateCsrfToken()); ?>">
                        <input type="hidden" name="target_session_id" value="<?php echo escapeOutput($session['session_id']); ?>">
                        <button class="btn btn-sm btn-outline-danger" type="submit" name="revokeSession">Revoke</button>
                      </form>
                    <?php endif; ?>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          </div>
        </div>
      </div>
    </main>
  </section>

<?php endif; ?>

<?php require_once __DIR__ . '/../components/accounts/footer.php'; ?>