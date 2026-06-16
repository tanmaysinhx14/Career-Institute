<?php
  require __DIR__ . '/../bootstrap.php';

  $bootstrapData = bootstrapAccounts([
    'require_login' => true,
    'required_roles' => ['student', 'faculty', 'admin']
  ]);

  extract($bootstrapData, EXTR_OVERWRITE);
?>

<?php // Backend for Student Profile 
  if(checkForEquality(getUserRoleUsingUsercode($_SESSION['usercode']), 'student', 'strict')) {
    $isProfileEditable = getSecondsPassed($userRecord['student_profile_updating_timestamp']) >= 86400;
    $isBatchEditable = isEligibleForBatchChange($userRecord['student_batch_updating_timestamp']);

    function canSubmitStudentProfileForm(PDO $db, string $userCode): bool {
      $rateLimit = getUserTimestampRateLimitStatus($db, 'student', $userCode, 'student_profile_rate_limit_timestamp', 60);

      if (($rateLimit['limited'] ?? false) === true) {
        setToast('Please wait ' . max(1, (int) ($rateLimit['retry_after'] ?? 0)) . ' seconds before submitting another profile change.', 'warning', 7000);
        return false;
      }

      touchUserRateLimitTimestamp($db, 'student', $userCode, 'student_profile_rate_limit_timestamp');
      return true;
    }

    if (isset($_POST['saveUpdatedUsernameBtn'])) {
      $updatedUsername = normalizeInput($_POST['updatedUsername'] ?? null);
      $csrfToken       = normalizeInput($_POST['csrf_token'] ?? null);
      if(validateCsrfToken($csrfToken)) {
        unsetCsrfToken();

        if (!canSubmitStudentProfileForm($db1, $_SESSION['usercode'])) {
        }
        elseif (validateUsername($updatedUsername)) { // Username Validation Successful
          $usernameCheckStatus = checkUserRecord($db1, 'student_details', ['student_username' => $updatedUsername]);

          if(checkForEquality($usernameCheckStatus, true, 'strict')) { // Username Already Exists
            setToast('This Username has already been taken. Please try another one.', 'danger', 7000);
          }
          else { // Unique Username Found
            $currentAttemptForInsertingStudentUsername = 0;
            $maxRetriesForInsertingStudentUsername = 3;
            while ($currentAttemptForInsertingStudentUsername < $maxRetriesForInsertingStudentUsername) {
              try {
                $db1->beginTransaction();

                $STMT_updateUsernameInStudentDetails = 'UPDATE student_details 
                                                        SET student_username = :student_username
                                                        WHERE student_usercode = :student_usercode';
                $insert_usernameInStudentDetails = $db1->prepare($STMT_updateUsernameInStudentDetails);

                $insert_usernameInStudentDetails->bindValue(':student_username', $updatedUsername, PDO::PARAM_STR);
                $insert_usernameInStudentDetails->bindValue(':student_usercode', $_SESSION['usercode'], PDO::PARAM_STR);

                $insert_usernameInStudentDetails->execute();



                $STMT_updateUsernameInStudentConfigurations = 'UPDATE student_configurations 
                                                              SET student_has_updated_username = :student_has_updated_username
                                                              WHERE student_usercode = :student_usercode';
                $insert_usernameInStudentConfigurations = $db1->prepare($STMT_updateUsernameInStudentConfigurations);

                $insert_usernameInStudentConfigurations->bindValue(':student_has_updated_username', 1, PDO::PARAM_BOOL);
                $insert_usernameInStudentConfigurations->bindValue(':student_usercode', $_SESSION['usercode'], PDO::PARAM_STR);

                $insert_usernameInStudentConfigurations->execute();

                if($db1->commit()) {
                  setToast('Username Updated Successfully. Changes will reflect soon.', 'success', 7000);
                  redirectTo('./', 0); // Refresh the page
                  break; // Success
                }
              }
              catch(PDOException $ex) {
                if ($db1->inTransaction()) {
                  $db1->rollBack();
                }

                if(!isRetryablePdoException($ex)) {
                  setToast('Error occured while Updating Username. Contact Admin.', 'danger', 7000);

                  logAppError($db2, $_SESSION['usercode'], getCurrentURL(), 'DATABASE', 'Error occured while Updating Username: ' . $ex->getMessage());

                  break;
                }
                $currentAttemptForInsertingStudentUsername++;
                sleep(5);
              }
            }
            if ($currentAttemptForInsertingStudentUsername >= $maxRetriesForInsertingStudentUsername) {
              setToast('Error occured while Updating Username. Contact Admin.', 'danger', 7000);
            }
          }
        }
        else { // Username Validation Failed
          setToast('Enter Username according to the Instructions provided.', 'danger', 7000);
        }
      }
      else setToast('Page Reload Activity detected. Please avoid reloading the page.', 'danger', 7000);
    }

    elseif (isset($_POST['saveAdditionalDetails'])) {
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
        elseif($isProfileEditable) {
          if (validateRequiredFormFields([$updatedFatherName, $updatedGuardianName, $batchDetails, $updatedSchoolName])) {
            $currentTimestamp = getCurrentTimestamp();

            $currentAttemptForUpdatingStudentDetails = 0;
            $maxRetriesForUpdatingStudentDetails = 3;
            while ($currentAttemptForUpdatingStudentDetails < $maxRetriesForUpdatingStudentDetails) {
              try {
                $db1->beginTransaction();

                if ($isBatchEditable) { // Student Eligible for Batch Change
                  $STMT_updateStudentDetails = 'UPDATE student_details 
                                                SET student_father_name       = :student_father_name,
                                                    student_guardian_name     = :student_guardian_name,
                                                    student_batch_details     = :student_batch_details,
                                                    student_school_name       = :student_school_name,
                                                    student_bio              = :student_bio
                                                WHERE student_usercode = :student_usercode';
                }
                else { // Student not eligible for Batch Change
                  $STMT_updateStudentDetails = 'UPDATE student_details 
                                                SET student_father_name       = :student_father_name,
                                                    student_guardian_name     = :student_guardian_name,
                                                    student_school_name       = :student_school_name,
                                                    student_bio              = :student_bio
                                                WHERE student_usercode = :student_usercode';
                }

                
                $update_studentDetails = $db1->prepare($STMT_updateStudentDetails);

                $update_studentDetails->bindValue(':student_father_name',     $updatedFatherName,    PDO::PARAM_STR);
                $update_studentDetails->bindValue(':student_guardian_name',   $updatedGuardianName,  PDO::PARAM_STR);
                if ($isBatchEditable) { // Student Eligible for Batch Change
                  $update_studentDetails->bindValue(':student_batch_details', $batchDetails,         PDO::PARAM_STR);
                }
                $update_studentDetails->bindValue(':student_school_name',     $updatedSchoolName,    PDO::PARAM_STR);
                $update_studentDetails->bindValue(':student_bio',             $updatedStudentBio,    PDO::PARAM_STR);
                $update_studentDetails->bindValue(':student_usercode',        $_SESSION['usercode'], PDO::PARAM_STR);

                $update_studentDetails->execute();


                // User Profile has been updated before. No need to change configurations.
                if (checkForEquality($userRecord['student_has_updated_account_profile'], 0, 'strict')) {
                  $STMT_updateStudentConfiguration = 'UPDATE student_configurations 
                                                      SET student_has_updated_account_profile = :student_has_updated_account_profile
                                                      WHERE student_usercode = :student_usercode';
                  $update_studentConfiguration = $db1->prepare($STMT_updateStudentConfiguration);

                  $update_studentConfiguration->bindValue(':student_has_updated_account_profile', 1, PDO::PARAM_INT);
                  $update_studentConfiguration->bindValue(':student_usercode', $_SESSION['usercode'], PDO::PARAM_STR);

                  $update_studentConfiguration->execute();
                }



                $STMT_uploadProfileUpdationTimestamp = 'UPDATE student_timestamps
                                                        SET student_profile_updating_timestamp = :student_profile_updating_timestamp
                                                        WHERE student_usercode = :student_usercode';
                $uploadProfileUpdationTimestamp = $db1->prepare($STMT_uploadProfileUpdationTimestamp);

                $uploadProfileUpdationTimestamp->bindValue(':student_profile_updating_timestamp', $currentTimestamp, PDO::PARAM_STR);
                $uploadProfileUpdationTimestamp->bindValue(':student_usercode', $_SESSION['usercode'], PDO::PARAM_STR);

                $uploadProfileUpdationTimestamp->execute();


                if ($db1->commit()) { // Success
                  setToast('Profile Details updated successfully.', 'success', 7000);

                  redirectTo('./', 0);
                  break;
                }
              }
              catch (PDOException $ex) {
                if($db1->inTransaction()) {
                  $db1->rollBack();
                }

                if(!isRetryablePdoException($ex)) {
                  setToast('Error occured while Updating Additional Details. Contact Admin.', 'danger', 7000);

                  logAppError($db2, $_SESSION['usercode'], getCurrentURL(), 'DATABASE', 'Error occured while Updating Additional Details: ' . $ex->getMessage());

                  break;
                }
                $currentAttemptForUpdatingStudentDetails++;
                sleep(5);
              }
            }
            if($currentAttemptForUpdatingStudentDetails >= $maxRetriesForUpdatingStudentDetails) {
              setToast('Error occured while Updating Additional Details. Contact Admin.', 'danger', 7000);
            }
          }
          else { // Required Fields are empty
            setToast('One or more required fields are empty!', 'danger', 7000);
          }
        }
        else { // Profile Change Cooldown
          setToast('Profile Details can be changed again after 1 day!', 'danger', 7000);
        }
      }
      else setToast('Page Reload Activity detected. Please avoid reloading the page.', 'danger', 7000);
    }

    elseif (isset($_POST['saveConfigurations'])) {
      $csrfToken           = normalizeInput($_POST['csrf_token'] ?? null);

      if(validateCsrfToken($csrfToken)) {
        unsetCsrfToken();

        if (!canSubmitStudentProfileForm($db1, $_SESSION['usercode'])) {
          return;
        }

        $STMT_updateStudentEmailPreference = 'UPDATE student_configurations
                                              SET student_has_opted_email_communication = :student_has_opted_email_communication
                                              WHERE student_usercode = :student_usercode
                                              LIMIT 1';

        $updateStudentEmailPreference = $db1->prepare($STMT_updateStudentEmailPreference);

        if(isset($_POST['emailConfiguration'])) {
          $updateStudentEmailPreference->bindValue(':student_has_opted_email_communication', 1, PDO::PARAM_INT);
        }
        else {
          $updateStudentEmailPreference->bindValue(':student_has_opted_email_communication', 0, PDO::PARAM_INT);
        }
        
        $updateStudentEmailPreference->bindValue(':student_usercode', $_SESSION['usercode'], PDO::PARAM_STR);

        $currentAttemptForUpdatingEmailPreference = 0;
        $maxRetriesForUpdatingEmailPreference = 3;

        while($currentAttemptForUpdatingEmailPreference < $maxRetriesForUpdatingEmailPreference) {
          try {
            if($updateStudentEmailPreference->execute()) {
              setToast('Email Communication Preference saved successfully.', 'success', 7000);
              redirectTo('./', 0); // Refresh the page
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
          $currentAttemptForUpdatingEmailPreference++;
          sleep(5);
        }
        if($currentAttemptForUpdatingEmailPreference >= $maxRetriesForUpdatingEmailPreference) {
          setToast('Error occured while updating Email Preference. Contact Admin.', 'danger', 7000);
        }
      }
      else setToast('Page Reload Activity detected. Please avoid reloading the page.', 'danger', 7000);
    }
  }
?>

<?php  // Backend for Faculty Profile
  if(checkForEquality(getUserRoleUsingUsercode($_SESSION['usercode']), 'faculty', 'strict')) {
    /*
    * Faculty profile has two edit windows:
    *   - Username    : one-time only (faculty_has_updated_username = 0 → editable once)
    *   - Profile info: once per 24 hours (faculty_profile_updating_timestamp)
    *
    * faculty_batch_list is a read-only JSON array managed by admins; shown as a table.
    *
    * Tables touched:
    *   faculty_details        – faculty_username, faculty_name, faculty_bio
    *   faculty_configurations – faculty_has_updated_username, faculty_has_updated_account_profile,
    *                            faculty_has_opted_email_communication
    *   faculty_timestamps     – faculty_profile_updating_timestamp, faculty_profile_rate_limit_timestamp
    */

    $isProfileEditable = getSecondsPassed($userRecord['faculty_profile_updating_timestamp']) >= 86400;

    // Username is editable only once (merged into the additional-info form).
    $isUsernameEditable = checkForEquality($userRecord['faculty_has_updated_username'], 0, 'strict');

    // Once both username AND profile have been set at least once, we show the full settings page.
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

    // ─── Save Additional Details (name, bio, and optionally username if first time) ─────────────────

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
          // First-time submission: check username uniqueness
          $usernameExists = checkUserRecord($db1, 'faculty_details', ['faculty_username' => $updatedUsername]);

          if (checkForEquality($usernameExists, true, 'strict')) {
            setToast('This Username has already been taken. Please try another one.', 'danger', 7000);
          }
          elseif (!validateRequiredFormFields([$updatedName])) {
            setToast('Name is required.', 'danger', 7000);
          }
          else {
            // Persist: username + profile in one transaction
            $attempt = 0;
            while ($attempt < 3) {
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
                $attempt++;
                sleep(5);
              }
            }
            if ($attempt >= 3) setToast('Error saving profile. Contact Admin.', 'danger', 7000);
          }
        }
        else {
          // Subsequent edits – profile only (username is locked)
          if (!$isProfileEditable) {
            setToast('Profile Details can only be changed once per day.', 'danger', 7000);
          }
          elseif (!validateRequiredFormFields([$updatedName])) {
            setToast('Name is required.', 'danger', 7000);
          }
          else {
            $attempt = 0;
            while ($attempt < 3) {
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
                $attempt++;
                sleep(5);
              }
            }
            if ($attempt >= 3) setToast('Error updating profile. Contact Admin.', 'danger', 7000);
          }
        }
      }
      else setToast('Page Reload Activity detected. Please avoid reloading the page.', 'danger', 7000);
    }

    // ─── Save Communication Preferences ──────────────────────────────────────────────────────────────

    elseif (isset($_POST['saveConfigurations'])) {
      $csrfToken = normalizeInput($_POST['csrf_token'] ?? null);

      if (validateCsrfToken($csrfToken)) {
        unsetCsrfToken();

        if (!canSubmitFacultyProfileForm($db1, $_SESSION['usercode'])) {
          // toast already set
        }
        else {
          $emailOptIn = isset($_POST['emailConfiguration']) ? 1 : 0;

          $attempt = 0;
          while ($attempt < 3) {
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
              $attempt++;
              sleep(5);
            }
          }
          if ($attempt >= 3) setToast('Error updating Email Preference. Contact Admin.', 'danger', 7000);
        }
      }
      else setToast('Page Reload Activity detected. Please avoid reloading the page.', 'danger', 7000);
    }
  }
?>

<?php // Backend for Admin Profile
  /*
   * Admin profile page is intentionally minimal:
   *   - All identity fields (usercode, email, username, name, bio) are read-only.
   *   - Admins do not self-manage their profile through this interface; changes
   *     are made at the database / super-admin level.
   *   - Communication preferences (email opt-in) remain user-configurable.
   *
   * Tables touched:
   *   admin_details      – read only
   *   admin_timestamps   – read only
   *
   * No profile-updating timestamps exist for admin; the preferences form is
   * rate-limited via admin_password_change_rate_limit_timestamp as a proxy
   * (or you may add a dedicated column; adjust the helper call below accordingly).
   */

  function canSubmitAdminPreferencesForm(PDO $db, string $userCode): bool {
    /*
     * Admins share the password-change rate-limit column in admin_timestamps.
     * If you add a dedicated `admin_profile_rate_limit_timestamp` column, swap
     * the column name below to that value.
     */
    $rateLimit = getUserTimestampRateLimitStatus($db, 'admin', $userCode, 'admin_password_change_rate_limit_timestamp', 60);

    if (($rateLimit['limited'] ?? false) === true) {
      setToast('Please wait ' . max(1, (int) ($rateLimit['retry_after'] ?? 0)) . ' seconds before submitting again.', 'warning', 7000);
      return false;
    }

    touchUserRateLimitTimestamp($db, 'admin', $userCode, 'admin_password_change_rate_limit_timestamp');
    return true;
  }

  // ─── Save Communication Preferences ──────────────────────────────────────

  if (isset($_POST['saveConfigurations'])) {
    $csrfToken = normalizeInput($_POST['csrf_token'] ?? null);

    if (validateCsrfToken($csrfToken)) {
      unsetCsrfToken();

      if (!canSubmitAdminPreferencesForm($db1, $_SESSION['usercode'])) {
        // toast already set
      }
      else {
        /*
         * NOTE: If your admin_details table does not yet have an
         * `admin_has_opted_email_communication` column, add it:
         *
         *   ALTER TABLE `admin_details`
         *     ADD COLUMN `admin_has_opted_email_communication` TINYINT(1) NOT NULL DEFAULT 1;
         *
         * The form will silently skip the UPDATE if the column doesn't exist;
         * catch the PDOException and log it below.
         */
        $emailOptIn = isset($_POST['emailConfiguration']) ? 1 : 0;

        $attempt = 0;
        while ($attempt < 3) {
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
            $attempt++;
            sleep(5);
          }
        }
        if ($attempt >= 3) setToast('Error updating Email Preference. Contact Super-Admin.', 'danger', 7000);
      }
    }
    else setToast('Page Reload Activity detected. Please avoid reloading the page.', 'danger', 7000);
  }
?>

<?php // Headers 
  $page_title = "Profile | careerinstitute.co.in";
  
  require_once '../components/header.php'; 
  
  $breadcrumb_url_1 = '../dashboard/';
  $breadcrumb_title_1 = 'Dashboard';

  $breadcrumb_url_active = './';
  $breadcrumb_title_active = 'Account Profile';
  
  require_once '../components/breadcrumb.php';
?>

<?php if(checkForEquality(getUserRoleUsingUsercode($_SESSION['usercode']), 'student', 'strict')): ?>
  <!-- USERNAME ENTERING FORM -->
  <?php if(checkForEquality($userRecord['student_has_updated_username'], 0, 'strict')): ?>
    <section class="flex-grow-1 justify-content-center">
      <!-- FOR SMALL SCREENS -->  
      <header class="bg-dark pt-9 pb-11 d-md-none">
        <div class="container-lg px-7">
          <div class="d-flex flex-column">
            <div class="col">
              <h1 class="fw-bold text-white mb-2">
                Account Settings
              </h1>
              <p class="fs-lg text-white text-opacity-75 mb-0">
                Settings for <span class="text-white fw-bold"><?php echo escapeOutput($_SESSION['email'] ?? null); ?></span>
              </p>
            </div>
            <div class="col-auto mt-7">
              <a class="btn btn-primary rounded-pill text-white" href="../dashboard/">
                Back to Dashboard
              </a>
            </div>
          </div>
        </div>
      </header>

      <!-- FOR LARGE SCREENS -->
      <header class="bg-dark pt-9 pb-11 d-none d-md-block">
        <div class="container-lg">
          <div class="row align-items-center">
            <div class="col">
              <h1 class="fw-bold text-white mb-2">
                Account Settings
              </h1>
              <p class="fs-lg text-white text-opacity-75 mb-0">
                Settings for <span class="text-white fw-bold"><?php echo escapeOutput($_SESSION['email'] ?? null); ?></span>
              </p>
            </div>
            <div class="col-auto">
              <a class="btn btn-primary rounded-pill text-white" href="../dashboard/">
                Back to Dashboard
              </a>
            </div>
          </div>
        </div>
      </header>

      <main class="py-8 py-md-11 px-5 px-lg-0 my-md-n6">
        <div class="container-lg">
          <div class="row">
            <div class="col-12">
              <div class="card card-bleed shadow-light-lg mb-6">
                <div class="card-body mb-5">
                  <div class="row align-items-center">
                    <div class="col">
                      <h3 class="fw-bold">Update your Username <text class="text-danger">*</text></h3>
                    </div>
                  </div>
                  <form method="POST" action="./">
                    <input class="form-control bg-body my-5" 
                          type="text" 
                          id="updatedUsername" 
                          name="updatedUsername"
                          placeholder="Enter your Username here." />
                    <div id="updatedUsername" class="form-text">
                      <ul>
                        <li class="text-gray-700">Username must be 3–16 characters long.</li>
                        <li class="text-gray-700">Username must contain only letters and numbers. No Symbols are allowed.</li>
                        <li class="text-gray-700">Username must include at least one letter and one number character.</li>
                      </ul>
                    </div>
                    <input type="hidden" 
                          name="csrf_token" 
                          value="<?php echo htmlspecialchars(generateCsrfToken()); ?>">

                    <div class="col-12 col-sm-auto">
                      <button class="mt-7 btn btn-sm bg-primary rounded-pill text-white" 
                              name="saveUpdatedUsernameBtn"
                              type="submit">Save your Preference</button>
                    </div>
                  </form>
                </div>
              </div>
            </div>
          </div>
        </div>
      </main>
    </section>

  <!-- FIRST TIME PROFILE UPDATING -->
  <?php elseif(checkForEquality($userRecord['student_has_updated_username'], 1, 'strict')): ?>
    <section class="flex-grow-1 justify-content-center">  
      <!-- FOR SMALL SCREENS -->  
      <header class="bg-dark pt-9 pb-11 d-md-none">
        <div class="container-lg px-7">
          <div class="d-flex flex-column">
            <div class="col">
              <h1 class="fw-bold text-white mb-2">
                Account Settings
              </h1>
              <p class="fs-lg text-white text-opacity-75 mb-0">
                Settings for <span class="text-white fw-bold"><?php echo escapeOutput($_SESSION['email'] ?? null); ?></span>
              </p>
            </div>
            <div class="col-auto mt-7">
              <a class="btn btn-primary rounded-pill text-white" href="../dashboard/">
                Back to Dashboard
              </a>
            </div>
          </div>
        </div>
      </header>

      <!-- FOR LARGE SCREENS -->
      <header class="bg-dark pt-9 pb-11 d-none d-md-block">
        <div class="container-lg">
          <div class="row align-items-center">
            <div class="col">
              <h1 class="fw-bold text-white mb-2">
                Account Settings
              </h1>
              <p class="fs-lg text-white text-opacity-75 mb-0">
                Settings for <span class="text-white fw-bold"><?php echo escapeOutput($_SESSION['email'] ?? null); ?></span>
              </p>
            </div>
            <div class="col-auto">
              <a class="btn btn-primary rounded-pill text-white" href="../dashboard/">
                Back to Dashboard
              </a>
            </div>
          </div>
        </div>
      </header>

      <main class="py-8 py-md-11 px-5 px-lg-0 my-md-n6">
        <div class="container-lg">
          <div class="row">

            <div class="col-12 col-lg-3 d-lg-block">
              <div class="card card-bleed shadow-light-lg">
                <div class="collapse d-md-block" id="sidenavCollapse">
                  <div class="card-body">
                    <h6 class="fw-bold text-uppercase mb-3">
                      Account
                    </h6>
                    <ul class="card-list list text-gray-700 mb-6">
                      <li class="list-item active">
                        <a class="list-link text-reset" href="#basic" data-scroll='{"offset": 0}'>
                          Basic Information
                        </a>
                      </li>
                      <li class="list-item">
                        <a class="list-link text-reset" href="#additional" data-scroll='{"offset": 0}'>
                          Additional Information
                        </a>
                      </li>
                      <li class="list-item">
                        <a class="list-link text-reset" href="#communication" data-scroll='{"offset": 0}'>
                          Communication Preferences
                        </a>
                      </li>
                    </ul>
                  </div>
                </div>
              </div>
            </div>

            <div class="col-12 col-lg-9">
              <!-- BASIC INFORMATION -->
              <div class="card card-border border-primary card-border-xl shadow-light-lg mb-5" id="basic">
                <div class="card-header">
                  <h4 class="mb-0">Basic Information</h4>
                </div>
                <div class="card-body">
                  <div class="row">
                    <div class="col-12 col-md-6">
                      <div class="form-group">
                        <label class="form-label" for="usercode">Student Usercode</label>
                        <input class="form-control bg-body" 
                              type="text" 
                              id="usercode" 
                              value="<?php echo isset($userRecord['student_usercode']) ? escapeOutput($userRecord['student_usercode']) : null; ?>" 
                              disabled />
                      </div>
                    </div>
                    <div class="col-12 col-md-6">
                      <div class="form-group">
                        <label class="form-label" for="email">Student Email</label>
                        <input class="form-control bg-body" 
                              type="text" 
                              id="email" 
                              value="<?php echo isset($userRecord['student_email']) ? escapeOutput($userRecord['student_email']) : null; ?>" 
                              disabled />
                      </div>
                    </div>
                    <div class="col-12 col-md-6">
                      <div class="form-group">
                        <label class="form-label" for="username">Student Username</label>
                        <input class="form-control bg-body" 
                              type="text" 
                              id="username" 
                              value="<?php echo isset($userRecord['student_username']) ? escapeOutput($userRecord['student_username']) : null; ?>" 
                              disabled />
                      </div>
                    </div>
                    <div class="col-12 col-md-6">
                      <div class="form-group">
                        <label class="form-label" for="username">Account Created at: </label>
                        <input class="form-control bg-body" 
                              type="text" 
                              id="username" 
                              value="<?php echo isset($userRecord['student_account_creation_timestamp']) ? escapeOutput($userRecord['student_account_creation_timestamp']) : null; ?>" 
                              disabled />
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <!-- ADDITIONAL DETAILS -->
              <div class="card card-border border-primary card-border-xl shadow-light-lg mb-5" id="additional">
                <div class="card-header">
                  <h4 class="mb-0">Basic Information</h4>
                  <span>(Batch details can be edited every 24 hours)</span>
                </div>
                <div class="card-body">
                  <form method="POST" action="./">
                    <div class="row">
                      <div class="col-12 col-md-6">
                        <div class="form-group">
                          <label class="form-label" for="fatherName">Father's Name <text class="text-danger">*</text></label>
                          <input class="form-control"
                                  id="fatherName"
                                  type="text"
                                  name="fatherName"
                                  value="<?php echo isset($userRecord['student_father_name']) ? escapeOutput($userRecord['student_father_name']) : ''; ?>"
                                  placeholder="Enter your Father's Name" 
                                  <?php echo $isProfileEditable ? 'required' : 'disabled'; ?> />
                        </div>
                      </div>
                      <div class="col-12 col-md-6">
                        <div class="form-group">
                          <label class="form-label" for="guardianName">Guardian's Name <text class="text-danger">*</text></label>
                          <input class="form-control" 
                                  id="guardianName" 
                                  type="text" 
                                  name="guardianName"
                                  value="<?php echo isset($userRecord['student_guardian_name']) ? escapeOutput($userRecord['student_guardian_name']) : ''; ?>"
                                  placeholder="Enter your Guardian's Name" 
                                  <?php echo $isProfileEditable ? 'required' : 'disabled'; ?> />
                        </div>
                      </div>
                    </div>

                    <?php if (!$isBatchEditable): ?>
                      <div class="row">
                        <div class="col-auto">
                          <div class="form-group">
                            <button id="batchBtn" 
                                  class="btn btn-primary dropdown-toggle mb-3" 
                                  type="button"
                                  data-bs-toggle="dropdown" 
                                  aria-expanded="false" 
                                  disabled>
                              <?php echo isset($userRecord['student_batch_details']) ? prettyPrintClassCode(escapeOutput($userRecord['student_batch_details'])) : 'Select Your Batch Details'; ?> 
                            </button>

                            <input type="hidden" 
                                name="batchDetails" 
                                value="<?php echo escapeOutput($userRecord['student_batch_details']) ?? null;  ?>"
                            />
                          </div>
                        </div>
                      </div>

                    <?php else: ?>
                      <div class="row">
                        <div class="col-auto">
                          <div class="form-group">
                            <p class="form-label">Board of Education <span class="text-primary"> (Batch Details can be changed now)</span></p>
                            <button id="boardBtn" class="btn btn-primary dropdown-toggle mb-3" type="button" data-bs-toggle="dropdown" aria-expanded="false"
                                    <?php echo $isBatchEditable ? '' : 'disabled'; ?>>
                              Select Board of Education
                            </button>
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
                            <button id="batchBtn" class="btn btn-primary dropdown-toggle mb-3" type="button" data-bs-toggle="dropdown" aria-expanded="false" disabled aria-disabled="true"
                                    <?php echo $isBatchEditable ? '' : 'disabled'; ?>>
                              Select Your Batch Details
                            </button>
                            <ul class="dropdown-menu" id="batchMenu"></ul>
                            <input type="hidden" name="batchDetails" id="batchInput">
                          </div>
                        </div>
                        <!-- SCRIPTS FOR BATCH ADJUSTMENT -->
                        <?php
                          $array_batchlist = retrieveActiveBatchlist($db2);
                          $batches = json_decode($array_batchlist["value"], true);
                          $batches = array_values($batches);
                          $prettyMap = [];
                          foreach ($batches as $code) {
                              $prettyMap[$code] = prettyPrintClassCode($code);
                          }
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
                        <div class="col mb-4 mb-lg-0">
                          <div class="mb-4 mb-lg-0">
                            <label class="form-label" for="schoolName">School Name <text class="text-danger">*</text></label>
                            <input class="form-control" 
                                  id="schoolName" 
                                  type="text" 
                                  name="schoolName"
                                  value="<?php echo isset($userRecord['student_school_name']) ? escapeOutput($userRecord['student_school_name']) : ''; ?>"
                                  placeholder="Enter your School Name" 
                                  <?php echo $isProfileEditable ? 'required' : 'disabled'; ?> />
                          </div>
                        </div>
                      </div>
                      <div class="col-12 col-md-6">
                        <div class="col mb-4 mb-lg-0">
                          <div class="mb-4 mb-lg-0">
                            <label class="form-label" for="studentBio">Student Bio</label>
                            <input class="form-control" 
                                  id="studentBio" 
                                  type="text" 
                                  name="studentBio"
                                  value="<?php echo isset($userRecord['student_bio']) ? escapeOutput(decodeOutput($userRecord['student_bio'])) : ''; ?>"
                                  placeholder="Enter something about you ..."
                                  <?php echo $isProfileEditable ? '' : 'disabled'; ?> />
                          </div>
                        </div>
                      </div>
                    </div>
                    <input type="hidden" 
                          name="csrf_token" 
                          value="<?php echo htmlspecialchars(generateCsrfToken()); ?>" 
                    />
                        <br>
                    <?php echo $profileAdditionalInfoFormStatus ?? null; ?>
                    <button class="btn btn-sm btn-warning rounded-pill text-dark" 
                              type="submit"
                              name="saveAdditionalDetails" 
                              <?php echo $isProfileEditable ? '' : 'disabled'; ?>>
                      Save Details
                    </button>
                  </form>
                </div>
              </div>
              
              <!-- COMMUNICATION PREFERENCES -->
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
                            <text class="text-primary">
                              <?php echo isset($_SESSION['email']) ? escapeOutput($_SESSION['email']) : null; ?> 
                            </text>
                          </p>
                          <small class="text-gray-700">
                            You will receieve promotional messages/advertisements along with important security notifications regarding your account.
                          </small>
                        </div>
                        <div class="col-auto">
                          <div class="form-check form-switch">
                            <input class="form-check-input" 
                                  type="checkbox" 
                                  role="switch" 
                                  id="emailNotifications" 
                                  name="emailConfiguration"
                                  <?php echo isset($userRecord['student_has_opted_email_communication']) && $userRecord['student_has_opted_email_communication'] === 1 ? 'checked' : ''; ?>
                            />
                          </div>
                        </div>
                      </div>
                      <input type="hidden" 
                            name="csrf_token" 
                            value="<?php echo htmlspecialchars(generateCsrfToken()); ?>" 
                      />
                      <?php echo $profileConfigurationFormStatus ?? null; ?>
                      <button class="btn btn-sm btn-warning rounded-pill text-dark mt-5" 
                              type="submit"
                              name="saveConfigurations">
                        Save Configurations
                      </button>
                    </div>
                  </form>
                </div>
              </div>
            </div>
          </div>
        </div>
      </main>
    </section>

  <?php endif; ?>

<?php elseif(checkForEquality(getUserRoleUsingUsercode($_SESSION['usercode']), 'faculty', 'strict')): ?>
  <?php
    // ── Helper: shared dark header ────────────────────────────────────────────
    function renderPageHeader(string $email): void { ?>
      <!-- FOR SMALL SCREENS -->
      <header class="bg-dark pt-9 pb-11 d-md-none">
        <div class="container-lg px-7">
          <div class="d-flex flex-column">
            <div class="col">
              <h1 class="fw-bold text-white mb-2">Account Settings</h1>
              <p class="fs-lg text-white text-opacity-75 mb-0">
                Settings for <span class="text-white fw-bold"><?php echo escapeOutput($email); ?></span>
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
                Settings for <span class="text-white fw-bold"><?php echo escapeOutput($email); ?></span>
              </p>
            </div>
            <div class="col-auto">
              <a class="btn btn-primary rounded-pill text-white" href="../../dashboard/">Back to Dashboard</a>
            </div>
          </div>
        </div>
      </header>
    <?php }
  ?>

  <section class="flex-grow-1 justify-content-center">
    <?php renderPageHeader($_SESSION['email'] ?? ''); ?>

    <main class="py-8 py-md-11 px-5 px-lg-0 my-md-n6">
      <div class="container-lg">
        <div class="row">

          <!-- SIDENAV - ONLY VISIBLE WHEN PROFILE IS COMPLETE -->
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
                    </ul>
                  </div>
                </div>
              </div>
            </div>
          <?php endif; ?>

          <div class="col-12 <?php echo $profileComplete ? 'col-lg-9' : ''; ?>">

            <!-- FIRST-TIME SETUP NOTICE -->
            <?php if (!$profileComplete): ?>
            <div class="alert alert-warning mb-5" role="alert">
              <strong>Welcome!</strong> Please complete your profile before continuing.
              Your <strong>Username can only be set once</strong> and cannot be changed later. Choose carefully.
            </div>
            <?php endif; ?>

            <!-- BASIC INFORMATION -->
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

            <!-- ADDITIONAL INFORMATION -->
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

            <!-- ASSIGNED BATCHES -->
            <?php if ($profileComplete): ?>
            <div class="card card-border border-primary card-border-xl shadow-light-lg mb-5" id="batches">
              <div class="card-header">
                <h4 class="mb-0">Assigned Batches</h4>
                <span class="text-muted small">Managed by admins — contact an admin to make changes.</span>
              </div>
              <div class="card-body">
                <?php
                  $rawBatchList = $userRecord['faculty_batch_list'] ?? '[]';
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
                          <th scope="col">Batch Code</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php foreach ($batchList as $index => $batchCode): ?>
                        <tr>
                          <td><?php echo $index + 1; ?></td>
                          <td><code><?php echo escapeOutput(prettyPrintClassCode($batchCode)); ?></code></td>
                        </tr>
                        <?php endforeach; ?>
                      </tbody>
                    </table>
                  </div>
                <?php endif; ?>
              </div>
            </div>
            <?php endif; ?>

            <!-- COMMUNICATION PREFERENCES -->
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
  <section>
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

          <!-- Sidenav -->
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

            <!-- ─── BASIC INFORMATION (all read-only) ─────────────────────── -->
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

            <!-- ─── COMMUNICATION PREFERENCES ──────────────────────────────── -->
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

          </div>
        </div>
      </div>
    </main>
  </section>

<?php endif; ?>

<?php require_once '../components/footer.php'; ?>