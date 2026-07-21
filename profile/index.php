<?php
  require __DIR__ . '/../bootstrap.php';

  $bootstrapData = bootstrapAccounts(
    options: [
      'require_login' => true,
      'required_roles' => ['student', 'faculty', 'admin']
    ]
  );

  extract(array: $bootstrapData);

  require __DIR__ . '/../functions/workers/profile.php';
?>

<?php // Backend for Profile
  $activeBatchesRaw = retrieveActiveBatchlist(db2: $db2);
  $activeBatches = json_decode(json: $activeBatchesRaw['value'] ?? '[]', associative: true) ?: [];

  if ($currentUserRole === 'student') { // For Students
    $isProfileEditable = getSecondsPassed(inputTimestamp: $userRecord['student_profile_updating_timestamp']) >= 86400;
    $isBatchEditable = isEligibleForBatchChange(lastUpdatedAt: $userRecord['student_batch_updating_timestamp'], db2: $db2);
    $profileComplete = checkForEquality(value1: $userRecord['student_has_updated_username'], value2: 1, equalityType: 'strict');

    if (isset($_POST['saveAdditionalDetails'])) {
      $updatedUsername = normalizeInput(value: $_POST['studentUsername'] ?? null);
      $updatedFatherName = normalizeInput(value: $_POST['studentFatherName'] ?? null);
      $updatedGuardianName = normalizeInput(value: $_POST['studentGuardianName'] ?? null);
      $updatedBatchCode = normalizeInput(value: $_POST['studentBatchDetails'] ?? null);
      $updatedSchoolName = normalizeInput(value: $_POST['studentSchoolName'] ?? null);
      $updatedStudentBio = normalizeInput(value: $_POST['studentBio'] ?? null);
      $csrfTokenValue = isset($_POST['csrf_token']) ? normalizeInput(value: $_POST['csrf_token']) : null;

      if (validateCSRFToken(token: $csrfTokenValue)) { // CSRF Validation
        unsetCsrfToken(token: $csrfTokenValue);

        if (canSubmitStudentProfileForm(db1: $db1, db2: $db2, usercode: $_SESSION['usercode'])) { // Profile Rate Limiting

          if (!$profileComplete && !validateUsername(username: $updatedUsername)) {
            setToast(message: 'Enter Username according to the Instructions provided.', type: 'danger');
          }

          // student_batch_details is intentionally omitted from validation and the UPDATE query here.
          // By design, first-time users cannot modify their pre-assigned batch. Batch edits unlock only after the 24-hour cooldown.
          elseif (!$profileComplete) {
            $usernameCheckStatus =
              checkUserRecord(
                db1: $db1,
                tname: 'student_details',
                conditions: ['student_username' => $updatedUsername],
                db2: $db2
              );

            if (checkForEquality(value1: $usernameCheckStatus, value2: true, equalityType: 'strict')) {
              setToast(message: 'This Username has already been taken. Please try another one.', type: 'danger');
            }
            elseif (!validateName(name: $updatedFatherName) || !validateName(name: $updatedGuardianName)) {
              setToast(message: 'Father and guardian names must contain letters only (3–255 characters).', type: 'danger');
            }
            elseif (!validateInstitutionName(name: $updatedSchoolName)) {
              setToast(message: 'Enter a valid school name.', type: 'danger');
            }
            elseif (!validateBioField(bio: $updatedStudentBio)) {
              setToast(message: 'Bio must be 255 characters or fewer.', type: 'danger');
            }
            else {
              $currentTimestamp = getCurrentTimestamp();

              // First-Time Student Updating Profile Details (Batch Details will not be available for changing)
              createStudentProfile(
                db1: $db1,
                db2: $db2,
                updatedUsername: $updatedUsername,
                updatedFatherName: $updatedFatherName,
                updatedGuardianName: $updatedGuardianName,
                updatedSchoolName: $updatedSchoolName,
                updatedStudentBio: $updatedStudentBio,
                currentTimestamp: $currentTimestamp
              );
            }
          }

          elseif ($isProfileEditable) {
            $currentTimestamp = getCurrentTimestamp();

            $isProfileFormFieldsValidated = true;

            if (!validateName(name: $updatedFatherName)) {
              $isProfileFormFieldsValidated = false;
            }
            if ($isProfileFormFieldsValidated && !validateName(name: $updatedGuardianName)) {
              $isProfileFormFieldsValidated = false;
            }
            if ($isProfileFormFieldsValidated && $isBatchEditable && (!validateBatchCodeFormat(code: $updatedBatchCode) || !validateBatch(db2: $db2, batchToCheck: $updatedBatchCode))) {
              $isProfileFormFieldsValidated = false;
            }
            if ($isProfileFormFieldsValidated && !validateInstitutionName(name: $updatedSchoolName)) {
              $isProfileFormFieldsValidated = false;
            }
            if ($isProfileFormFieldsValidated && !validateBioField(bio: $updatedStudentBio)) {
              setToast(message: 'Bio must be 255 characters or fewer.', type: 'danger');
            }

            if (!$isProfileFormFieldsValidated) {
              setToast(message: 'One or more required fields cannot be validated!', type: 'danger');
            }
            else {
              updateStudentProfile(
                db1: $db1,
                db2: $db2,
                isBatchEditable: $isBatchEditable, // Based on this variable, batch details will be updated.
                updatedFatherName: $updatedFatherName,
                updatedGuardianName: $updatedGuardianName,
                batchDetails: $updatedBatchCode,
                updatedSchoolName: $updatedSchoolName,
                updatedStudentBio: $updatedStudentBio,
                currentTimestamp: $currentTimestamp
              );
            }
          }
          else {
            setToast(message: 'Profile Details can be changed again after 1 day!', type: 'danger');
          }
        }
      }
      else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
      redirectTo(url: './#basic');
    }

    elseif (isset($_POST['saveConfigurations'])) {
      $csrfTokenValue = isset($_POST['csrf_token']) ? normalizeInput(value: $_POST['csrf_token']) : null;
      $hasOptedEmailCommunication = isset($_POST['emailConfiguration']) ? 1 : 0;

      if (validateCSRFToken(token: $csrfTokenValue)) { // CSRF Validation
        unsetCsrfToken(token: $csrfTokenValue);

        if (canSubmitStudentProfileForm(db1: $db1, db2: $db2, usercode: $_SESSION['usercode'])) {
          updateStudentEmailPreference(
            db1: $db1,
            db2: $db2,
            hasOptedEmail: $hasOptedEmailCommunication
          );
        }
      }
      else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
      redirectTo(url: './#communication');
    }
  }

  if ($currentUserRole === 'faculty') { // For Faculties
    $isProfileEditable = getSecondsPassed(inputTimestamp: $userRecord['faculty_profile_updating_timestamp']) >= 86400;

    $isUsernameEditable = checkForEquality(value1: $userRecord['faculty_has_updated_username'], value2: 0, equalityType: 'strict');
    $profileComplete = checkForEquality(value1: $userRecord['faculty_has_updated_username'], value2: 1, equalityType: 'strict');

    if (isset($_POST['saveFacultyProfileBtn'])) {
      $updatedName = normalizeInput(value: $_POST['facultyName'] ?? null);
      $updatedBio = normalizeInput(value: $_POST['facultyBio'] ?? null);
      $updatedUsername = normalizeInput(value: $_POST['facultyUsername'] ?? null);
      $csrfTokenValue = isset($_POST['csrf_token']) ? normalizeInput(value: $_POST['csrf_token']) : null;

      if (validateCSRFToken(token: $csrfTokenValue)) { // CSRF Validation
        unsetCsrfToken(token: $csrfTokenValue);

        if (canSubmitFacultyProfileForm(db1: $db1, db2: $db2, usercode: $_SESSION['usercode'])) {
          if (!$profileComplete && !validateUsername(username: $updatedUsername)) {
            setToast(message: 'Enter a valid Username (3–16 alphanumeric characters, must contain at least one letter and one number).', type: 'danger');
          }
          elseif (!$profileComplete) {
            if (checkUserRecord(db1: $db1, tname: 'faculty_details', conditions: ['faculty_username' => $updatedUsername], db2: $db2)) {
              setToast(message: 'This Username has already been taken. Please try another one.', type: 'danger');
            }
            elseif (!validateName(name: $updatedName)) {
              setToast(message: 'Enter a valid full name (letters only, 3–255 characters).', type: 'danger');
            }
            elseif (!validateBioField(bio: $updatedBio)) {
              setToast(message: 'Bio must be 255 characters or fewer.', type: 'danger');
            }
            else { // Faculty First-Time Profile Creation (Username was set)
              createFacultyProfile(
                db1: $db1,
                db2: $db2,
                updatedUsername: $updatedUsername,
                updatedName: $updatedName,
                updatedBio: $updatedBio,
              );
            }
          }
          else {
            if (!$isProfileEditable) {
              setToast(message: 'Profile Details can only be changed once per day.', type: 'danger');
            }
            elseif (!validateName(name: $updatedName)) {
              setToast(message: 'Enter a valid full name (letters only, 3–255 characters).', type: 'danger');
            }
            elseif (!validateBioField(bio: $updatedBio)) {
              setToast(message: 'Bio must be 255 characters or fewer.', type: 'danger');
            }
            else { // Regular Profile Updating
              updateFacultyProfile(
                db1: $db1,
                db2: $db2,
                updatedName: $updatedName,
                updatedBio: $updatedBio,
              );
            }
          }
        }
      }
      else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
      redirectTo(url: './#basic');
    }

    elseif (isset($_POST['saveConfigurations'])) {
      $csrfTokenValue = isset($_POST['csrf_token']) ? normalizeInput(value: $_POST['csrf_token']) : null;

      if (validateCSRFToken(token: $csrfTokenValue)) { // CSRF Validation
        unsetCsrfToken(token: $csrfTokenValue);

        if (canSubmitFacultyProfileForm(db1: $db1, db2: $db2, usercode: $_SESSION['usercode'])) {
          $hasOptedEmailCommunication = isset($_POST['emailConfiguration']) ? 1 : 0;

          updateFacultyEmailPreference(
            db1: $db1,
            db2: $db2,
            hasOptedEmail: $hasOptedEmailCommunication,
          );
        }
      }
      else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
      redirectTo(url: './#communication');
    }
  }

  if ($currentUserRole === 'admin') { // For Admins
    if (isset($_POST['saveConfigurations'])) {
      $csrfTokenValue = isset($_POST['csrf_token']) ? normalizeInput(value: $_POST['csrf_token']) : null;

      if (validateCSRFToken(token: $csrfTokenValue)) { // CSRF Validation
        unsetCsrfToken(token: $csrfTokenValue);

        if (canSubmitAdminPreferencesForm(db1: $db1, db2: $db2, usercode: $_SESSION['usercode'])) {
          $hasOptedEmailCommunication = isset($_POST['emailConfiguration']) ? 1 : 0;

          updateAdminEmailPreference(
            db1: $db1,
            db2: $db2,
            hasOptedEmail: $hasOptedEmailCommunication,
          );
        }
      }
      else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
      redirectTo(url: './#communication');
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
        removeRememberMeDevice(db1: $db1, db2: $db2, role: $currentUserRole, usercode: $_SESSION['usercode'], sessionID: $targetSessionID);
        setToast(message: 'Session revoked successfully.', type: 'success');
      }
      redirectTo(url: './#sessions');
    }
    else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
    redirectTo(url: './#sessions');
  }

  if (isset($_POST['revokeAllOtherSessions'])) {
    $csrfTokenValue = isset($_POST['csrf_token']) ? normalizeInput(value: $_POST['csrf_token']) : null;
    if (validateCSRFToken(token: $csrfTokenValue)) { // CSRF Validation
      unsetCsrfToken(token: $csrfTokenValue);
      foreach (fetchActiveSessions(db: $db1, db2: $db2, role: $currentUserRole, usercode: $_SESSION['usercode']) as $session) {
        if (!checkForEquality(value1: $session['session_id'], value2: $_SESSION['sessionID'] ?? null, equalityType: 'strict')) {
          removeRememberMeDevice(db1: $db1, db2: $db2, role: $currentUserRole, usercode: $_SESSION['usercode'], sessionID: $session['session_id']);
        }
      }
      setToast(message: 'Signed out of all other sessions.', type: 'success');
    }
    else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
    redirectTo(url: './#sessions');
  }

  $csrfTokenValue = generateCsrfToken();
?>

<?php // Backend for Active Sessions Displaying
  $activeSessions = fetchActiveSessions(db: $db1, db2: $db2, role: $currentUserRole, usercode: $_SESSION['usercode']);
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

<?php if ($currentUserRole === 'student'): ?>
  <section class="flex-grow-1 justify-content-center">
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

          <div class="col-12 <?= $profileComplete ? 'col-lg-9' : '' ?>">
            <!-- STUDENT: FIRST-TIME SETUP NOTICE -->
            <?php if (!$profileComplete): ?>
              <div class="alert bg-success-subtle border-0 border-start border-success border-5 mb-5" role="alert">
                <strong>Welcome!</strong>
                Complete the form below to finish your profile setup.
                Your
                <strong>Username can only be set once</strong>
                — choose carefully.
              </div>

            <?php endif; ?>

            <!-- STUDENT: BASIC INFORMATION -->
            <div class="card border-start border-end border-primary-subtle border-3 shadow-light-lg mb-5" id="basic">
              <div class="card-header bg-primary-subtle">
                <h4 class="mb-0">Basic Information</h4>
              </div>
              <div class="card-body">
                <div class="row">
                  <div class="col-12 col-md-6">
                    <div class="form-group">
                      <label class="form-label" for="usercode">Student Usercode</label>
                      <input
                        class="form-control bg-secondary-subtle"
                        type="text"
                        id="usercode"
                        title="Usercode cannot be changed."
                        value="<?= escapeOutput(value: $userRecord['student_usercode'] ?? '') ?>" 
                        disabled />
                    </div>
                  </div>
                  <div class="col-12 col-md-6">
                    <div class="form-group">
                      <label class="form-label" for="email">Student Email</label>
                      <input
                        class="form-control bg-secondary-subtle"
                        type="text"
                        id="email"
                        value="<?= escapeOutput(value: $userRecord['student_email'] ?? '') ?>" 
                        disabled />
                      <div class="form-text fs-xs">For changing Email Address, contact Admin.</div>
                    </div>
                  </div>
                  <div class="col-12 col-md-6">
                    <div class="form-group">
                      <label class="form-label" for="username">Student Username</label>
                      <input
                        class="form-control bg-secondary-subtle"
                        type="text"
                        id="username"
                        title="Username cannot be changed."
                        value="<?php echo escapeOutput(value: $userRecord['student_username'] ?? 'Not set yet') ?>" 
                        disabled />
                    </div>
                  </div>
                  <div class="col-12 col-md-6">
                    <div class="form-group">
                      <label class="form-label" for="createdAt">Account Created at</label>
                      <input
                        class="form-control bg-secondary-subtle"
                        type="text"
                        id="createdAt"
                        value="<?= escapeOutput(value: $userRecord['student_account_creation_timestamp'] ?? '') ?>" 
                        disabled />
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- STUDENT: ADDITIONAL INFORMATION -->
            <div class="card border-start border-end border-primary-subtle border-3 shadow-light-lg mb-5" id="additional">
              <div class="card-header bg-primary-subtle">
                <h4 class="mb-0">
                  <?= $profileComplete ? 'Additional Information' : 'Profile Setup' ?>
                </h4>
                <?php if ($profileComplete): ?>
                <span class="text-muted small">
                  <span class="text-primary">
                    <?php if ($isProfileEditable): ?>
                      <span class="material-symbols-outlined" style="position: relative; top: 7px;">check</span>
                      Editing is available now.
                    <?php else: ?>
                      <span class="material-symbols-outlined" style="position: relative; top: 7px;">info</span>
                      Profile can be edited again after 24 hours.
                    <?php endif; ?>
                  </span>
                  <?php endif; ?>
              </div>
              <div class="card-body">
                <form method="POST" action="./" id="studentProfileForm">

                  <!-- USERNAME: Editable on First-Time Setup. Locked thereafter. -->
                  <div class="row mb-4">
                    <div class="col-12 col-md-6">
                      <div class="form-group">
                        <label class="form-label" for="studentUsername">
                          <?php if (!$profileComplete): ?>
                            <span class="col">Username
                              <span class="text-danger">*</span>
                            </span>
                            <span class="col-auto badge bg-danger rounded-pill ms-2 fs-sm">One-time only</span>
                          <?php else: ?>
                            Username
                          <?php endif; ?>
                        </label>
                        <?php if (!$profileComplete): ?>
                          <input
                            class="form-control"
                            id="studentUsername"
                            type="text"
                            name="studentUsername"
                            placeholder="Choose your username carefully"
                            minlength="3"
                            maxlength="16"
                            pattern="^(?=.*[A-Za-z])(?=.*[0-9])[A-Za-z0-9]{3,16}$"
                            title="Username must be 3-16 characters containing at least one letter and one number"
                            required>
                          <div class="form-text fs-xs text-muted mt-1">
                            <ul class="mb-0">
                              <li>3–16 characters long.</li>
                              <li>Letters and numbers only allowed — no symbols.</li>
                              <li>Must contain at least one letter and one number.</li>
                              <li class="text-danger fw-semibold">Username cannot be changed after saving.</li>
                            </ul>
                          </div>
                        <?php else: ?>
                          <label class="form-label" for="username"></label>
                          <input
                            class="form-control bg-secondary-subtle"
                            type="text"
                            id="username"
                            value="<?= escapeOutput(value: $userRecord['student_username'] ?? '') ?>"
                            disabled />
                          <div class="form-text fs-xs text-muted mt-1">Username is permanent and cannot be changed.</div>
                        <?php endif; ?>
                      </div>
                    </div>
                  </div>

                  <!-- FATHER / GUARDIAN -->
                  <div class="row">
                    <div class="col-12 col-md-6">
                      <div class="form-group">
                        <label class="form-label" for="studentFatherName">
                          Father's Name
                          <span class="text-danger">*</span>
                        </label>
                        <input
                          class="form-control"
                          id="studentFatherName"
                          type="text"
                          name="studentFatherName"
                          placeholder="Enter your Father's Name"
                          minlength="3"
                          maxlength="255"
                          pattern="^[a-zA-Z ]+$"
                          title="Father Name must be 3-255 characters, containing only letters and spaces"
                          value="<?= escapeOutput(value: $userRecord['student_father_name'] ?? '') ?>"
                          <?= ($profileComplete && !$isProfileEditable) ? 'disabled' : 'required' ?> />
                      </div>
                    </div>
                    <div class="col-12 col-md-6">
                      <div class="form-group">
                        <label class="form-label" for="studentGuardianName">
                          Guardian's Name
                          <span class="text-danger">*</span>
                        </label>
                        <input
                          class="form-control"
                          id="studentGuardianName"
                          type="text"
                          name="studentGuardianName"
                          value="<?= escapeOutput(value: $userRecord['student_guardian_name'] ?? '') ?>"
                          placeholder="Enter your Guardian's Name"
                          minlength="3"
                          maxlength="255"
                          pattern="^[a-zA-Z ]+$"
                          title="Guardian Name must be 3-255 characters, containing only letters and spaces"
                          <?= ($profileComplete && !$isProfileEditable) ? 'disabled' : 'required' ?> />
                      </div>
                    </div>
                  </div>

                  <!-- BATCH SELECTION -->
                  <?php if (!$isBatchEditable): ?>
                    <div class="row">
                      <div class="col-auto">
                        <div class="form-group">
                          <label class="form-label" for="batchBtn">Batch Details</label>
                          <input
                            class="form-control bg-primary-subtle"
                            id="batchBtn"
                            type="text"
                            name="studentBatchDetails"
                            value="<?= prettyPrintClassCode(code: escapeOutput(value: $userRecord['student_batch_details'] ?? '')); ?>"
                            placeholder="Batch Details can be changed only once per year."
                            disabled />
                        </div>
                      </div>
                    </div>

                  <?php else: ?>
                    <div class="row">
                      <div class="col-auto">
                        <div class="form-group">
                          <p class="form-label">
                            Board of Education
                            <?= $profileComplete ? '<span class="text-primary">(Batch Details can be changed now)</span>' : '' ?>
                          </p>
                          <button
                            id="boardBtn" class="btn btn-primary dropdown-toggle mb-3" type="button"
                            data-bs-toggle="dropdown" aria-expanded="false">
                            Select Board of Education
                          </button>
                          <ul class="dropdown-menu" id="boardMenu">
                            <li>
                              <a class="dropdown-item board-option" data-value="CBSE" href="#">CBSE</a>
                            </li>
                            <li>
                              <a class="dropdown-item board-option" data-value="BSEB" href="#">BSEB</a>
                            </li>
                            <li>
                              <a class="dropdown-item board-option" data-value="ICSE" href="#">ICSE</a>
                            </li>
                          </ul>
                          <input type="hidden" name="boardDetails" id="boardInput">
                        </div>
                      </div>
                      <div class="col-auto">
                        <div class="form-group">
                          <p class="form-label">Batch Details
                            <span class="text-danger">*</span>
                          </p>
                          <button
                            id="batchBtn" class="btn btn-primary dropdown-toggle mb-3" type="button"
                            data-bs-toggle="dropdown" aria-expanded="false"
                            disabled aria-disabled="true">
                            Select Your Batch Details
                          </button>
                          <ul class="dropdown-menu" id="batchMenu"></ul>
                          <input type="hidden" name="studentBatchDetails" id="batchInput">
                        </div>
                      </div>

                      <?php
                        $array_batchlist = retrieveActiveBatchlist(db2: $db2);
                        $batches = array_values(array: json_decode(json: $array_batchlist["value"], associative: true));
                        $prettyMap = [];
                        foreach ($batches as $code) {
                          $prettyMap[$code] = prettyPrintClassCode(code: $code);
                        }
                        $js_batches = json_encode(value: $batches, flags: JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
                        $js_pretty = json_encode(value: $prettyMap, flags: JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
                      ?>
                      <script type="text/javascript" nonce="<?= escapeOutput(value: CSP_NONCE); ?>">
                        const ALL_BATCHES = <?= $js_batches ?>;
                        const PRETTY_BATCH_MAP = <?= $js_pretty ?>;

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
                      </script>
                    </div>

                  <?php endif; ?>

                  <!-- SCHOOL / BIO -->
                  <div class="row">
                    <div class="col-12 col-md-6">
                      <div class="form-group">
                        <label class="form-label" for="studentSchoolName">
                          School Name
                          <span class="text-danger">*</span>
                        </label>
                        <input
                          class="form-control"
                          id="studentSchoolName"
                          type="text"
                          name="studentSchoolName"
                          value="<?= escapeOutput(value: $userRecord['student_school_name'] ?? '') ?>"
                          placeholder="Enter your School Name"
                          minlength="1"
                          maxlength="255"
                          pattern="^[a-zA-Z0-9 .,'&\-()]{1,255}$"
                          title="Institution name must be 1-255 characters, alphanumeric with common punctuation"
                          <?= ($profileComplete && !$isProfileEditable) ? 'disabled' : 'required' ?> />
                      </div>
                    </div>
                    <div class="col-12 col-md-6">
                      <div class="form-group">
                        <label class="form-label" for="studentBio">
                          Student Bio
                          <span class="badge badge-sm px-2 py-1 ms-1 bg-primary-desat rounded-pill fs-xs">Optional</span>
                        </label>
                        <input
                          class="form-control"
                          id="studentBio"
                          type="text"
                          name="studentBio"
                          placeholder="Enter something about you ..."
                          maxlength="255"
                          pattern="^[a-zA-Z0-9 \-:,.&()'#!/?+]{0,255}$"
                          title="Student Bio must be up to 255 characters"
                          value="<?= escapeOutput(value: $userRecord['student_bio'] ?? '') ?>"
                          <?= ($profileComplete && !$isProfileEditable) ? 'disabled' : '' ?> />
                      </div>
                    </div>
                  </div>

                  <input type="hidden" name="csrf_token" value="<?= escapeOutput(value: $csrfTokenValue); ?>">
                  <?= $profileAdditionalInfoFormStatus ?? '' ?>

                  <?php if (!$profileComplete): ?>
                    <button
                      class="mt-7 btn btn-sm btn-primary rounded-pill"
                      type="button"
                      data-action="confirm-first-time-save">
                      Save Profile &amp; Set Username
                    </button>
                    <button id="realSubmitBtn" class="d-none" type="submit" name="saveAdditionalDetails"></button>

                  <?php elseif ($isProfileEditable): ?>
                    <button
                      class="mt-7 btn btn-sm btn-warning rounded-pill text-dark"
                      type="submit"
                      name="saveAdditionalDetails">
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
              <div class="card border-start border-end border-primary-subtle border-3 shadow-light-lg mb-5" id="communication">
                <div class="card-header bg-primary-subtle">
                  <h4 class="mb-0">Communication Preferences</h4>
                </div>
                <div class="card-body">
                  <form method="POST" action="./">
                    <div class="list-group-item">
                      <div class="row align-items-center">
                        <div class="col">
                          <p class="mb-3">E-Mail Notifications on
                            <span class="text-primary"><?= escapeOutput(value: $_SESSION['email'] ?? '') ?></span>
                          </p>
                          <small class="text-gray-700">You will receive promotional messages/advertisements along with important security notifications regarding your account.</small>
                        </div>
                        <div class="col-auto">
                          <div class="form-check form-switch">
                            <label class="form-label visually-hidden" for="emailNotifications"></label>
                            <input
                              class="form-check-input"
                              type="checkbox"
                              role="switch"
                              id="emailNotifications"
                              name="emailConfiguration"
                              <?= (isset($userRecord['student_has_opted_email_communication']) && $userRecord['student_has_opted_email_communication'] === 1) ? 'checked' : '' ?> />
                          </div>
                        </div>
                      </div>
                      <input type="hidden" name="csrf_token" value="<?= escapeOutput(value: $csrfTokenValue); ?>">
                      <?= $profileConfigurationFormStatus ?? '' ?>
                      <button class="btn btn-sm btn-warning rounded-pill text-dark mt-5" type="submit" name="saveConfigurations">Save Configurations</button>
                    </div>
                  </form>
                </div>
              </div>
            <?php endif; ?>

            <!-- STUDENT: ACTIVE SESSIONS -->
            <div class="card border-start border-end border-primary-subtle border-3 shadow-light-lg mb-5" id="sessions">
              <div class="card-header bg-primary-subtle d-flex justify-content-between align-items-center">
                <div class="col">
                  <h4 class="mb-0">Active Sessions</h4>
                  <small class="text-muted">
                    <?= count(value: $activeSessions) ?> device<?= count(value: $activeSessions) === 1 ? '' : 's' ?> signed in
                  </small>
                </div>
                <?php if ($otherSessionsExist): ?>
                  <form
                    method="POST"
                    action="./"
                    data-action="confirm-submit"
                    data-confirm-message="Sign out every other session? You'll stay signed in on this device."
                    class="col-auto">
                    <input type="hidden" name="csrf_token" value="<?= escapeOutput(value: $csrfTokenValue); ?>">
                    <button class="btn btn-sm btn-danger d-flex align-items-center" type="submit" name="revokeAllOtherSessions">
                      <span class="material-symbols-outlined me-2">logout</span>
                      Sign out other sessions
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
                    $isCurrent = checkForEquality(value1: $session['session_id'], value2: $currentSessionId, equalityType: 'strict');
                    $secondsToExpiry = strtotime(datetime: $session['expires_at']) - time();
                    $expiringSoon = $secondsToExpiry > 0 && $secondsToExpiry < 86400;
                    $icon = getDeviceIcon(deviceType: $session['device_type']);
                    ?>
                    <div class="d-flex align-items-center gap-3 px-4 py-3 <?= $isCurrent ? 'bg-success bg-opacity-10' : '' ?> border-bottom">

                      <div
                        class="d-flex align-items-center justify-content-center rounded-circle bg-light flex-shrink-0"
                        style="width: 38px; height: 38px;">
                        <span class="material-symbols-outlined <?= $isCurrent ? 'text-success' : 'text-muted' ?>">
                          <?= escapeOutput(value: $icon) ?>
                        </span>
                      </div>

                      <div class="flex-grow-1 min-width-0">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                          <strong><?= escapeOutput(value: $session['browser']) ?> on <?= escapeOutput(value: $session['platform']) ?></strong>
                          <?php if ($isCurrent): ?>
                            <span class="badge bg-success">This device</span>
                          <?php endif; ?>
                        </div>
                        <small class="text-muted d-block mt-1">
                          <i class="ti ti-map-pin"></i>
                          <?= escapeOutput(value: $session['location'] ?? $session['ip_address']) ?>
                          &nbsp;·&nbsp;
                          <?= $isCurrent ? 'Active now' : 'Last active ' . escapeOutput(value: formatRelativeTime(timestamp: $session['created_at'])) ?>
                          &nbsp;·&nbsp;
                          <?php if ($expiringSoon): ?>
                            <span class="text-warning">Expires <?= escapeOutput(value: formatRelativeTime(timestamp: $session['expires_at'], isFuture: true)) ?></span>
                          <?php else: ?>
                            <?= ((int)$session['remember_me'] === 1) ? 'Remembered · expires ' . escapeOutput(value: formatRelativeTime(timestamp: $session['expires_at'], isFuture: true)) : 'This session only' ?>
                          <?php endif; ?>
                        </small>
                      </div>

                      <?php if (!$isCurrent): ?>
                        <form
                          method="POST" action="./" class="flex-shrink-0"
                          data-action="confirm-submit"
                          data-confirm-message="Sign out this device? It will need to log in again.">
                          <input type="hidden" name="csrf_token" value="<?= escapeOutput(value: $csrfTokenValue); ?>">
                          <input type="hidden" name="target_session_id" value="<?= escapeOutput(value: $session['session_id']) ?>">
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
    <script type="text/javascript" nonce="<?= escapeOutput(value: CSP_NONCE); ?>">
      function confirmFirstTimeSave() {
        const input = document.getElementById('studentUsername');

        const username =
          input instanceof HTMLInputElement
            ? input.value.trim()
            : '';
        if (!username) {
          alert('Please enter a username before saving.');
          return;
        }
        const confirmed = confirm(
          'You are about to set your username to "' + username + '".\n\nThis CANNOT be changed once saved.\n\nAre you sure you want to continue?'
        );

        if (confirmed) {
          const btn = document.getElementById('realSubmitBtn');
          if (btn instanceof HTMLButtonElement) {
            btn.click();
          }

        }
      }
    </script>

  <?php endif; ?>

<?php elseif ($currentUserRole === 'faculty'): ?>
  <section class="flex-grow-1 justify-content-center">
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

          <div class="col-12 <?= $profileComplete ? 'col-lg-9' : '' ?>">
            <!-- FACULTY: FIRST-TIME SETUP NOTICE -->
            <?php if (!$profileComplete): ?>
              <div class="alert bg-success-subtle border-0 border-start border-success border-5 mb-5" role="alert">
                <strong>Welcome!</strong>
                Please complete your profile before continuing.
                Your
                <strong>Username can only be set once</strong>
                and cannot be changed later. Choose carefully.
              </div>
            <?php endif; ?>

            <!-- FACULTY: BASIC INFORMATION -->
            <div class="card border-start border-end border-primary-subtle border-3 shadow-light-lg mb-5" id="basic">
              <div class="card-header bg-primary-subtle">
                <h4 class="mb-0">Basic Information</h4>
              </div>
              <div class="card-body">
                <div class="row">
                  <div class="col-12 col-md-6">
                    <div class="form-group">
                      <label class="form-label" for="usercode">Faculty Usercode</label>
                      <input
                        class="form-control bg-body"
                        type="text"
                        id="usercode"
                        value="<?= escapeOutput(value: $userRecord['faculty_usercode'] ?? '') ?>"
                        disabled />
                    </div>
                  </div>
                  <div class="col-12 col-md-6">
                    <div class="form-group">
                      <label class="form-label" for="email">Associated Email</label>
                      <input
                        class="form-control bg-body"
                        type="text"
                        id="email"
                        value="<?= escapeOutput(value: $userRecord['faculty_email'] ?? '') ?>"
                        disabled />
                    </div>
                  </div>
                  <div class="col-12 col-md-6">
                    <div class="form-group">
                      <label class="form-label" for="username">Username</label>
                      <input
                        class="form-control bg-body"
                        type="text"
                        id="username"
                        value="<?= escapeOutput(value: $userRecord['faculty_username'] ?? ($profileComplete ? '—' : 'Not set yet')) ?>"
                        disabled />
                    </div>
                  </div>
                  <div class="col-12 col-md-6">
                    <div class="form-group">
                      <label class="form-label" for="createdAt">Account Created at</label>
                      <input
                        class="form-control bg-body"
                        type="text"
                        id="createdAt"
                        value="<?= escapeOutput(value: $userRecord['faculty_account_creation_timestamp'] ?? '') ?>"
                        disabled />
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- FACULTY: ADDITIONAL INFORMATION -->
            <div class="card border-start border-end border-primary-subtle border-3 shadow-light-lg mb-5" id="additional">
              <div class="card-header bg-primary-subtle">
                <h4 class="mb-0">Additional Information</h4>
                <?php if ($profileComplete): ?>
                  <span class="text-muted small">
                    <span class="text-primary">
                      <?php if ($isProfileEditable): ?>
                        <span class="material-symbols-outlined" style="position: relative; top: 7px;">check</span>
                        Editing is available now.
                      <?php else: ?>
                        <span class="material-symbols-outlined" style="position: relative; top: 7px;">info</span>
                        Profile can be edited again after 24 hours.
                      <?php endif; ?>
                    </span>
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
                            Username
                            <span class="text-danger">*</span>
                            <span class="badge bg-warning text-dark ms-2">One-time only</span>
                          </label>
                          <input
                            class="form-control"
                            id="facultyUsername"
                            type="text"
                            name="facultyUsername"
                            placeholder="Choose your username carefully"
                            minlength="3"
                            maxlength="16"
                            pattern="^(?=.*[A-Za-z])(?=.*[0-9])[A-Za-z0-9]{3,16}$"
                            title="Username must be 3-16 characters containing at least one letter and one number"
                            required>
                          <div class="form-text fs-xs text-muted mt-1">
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
                          Full Name
                          <span class="text-danger">*</span>
                        </label>
                        <input
                          class="form-control"
                          id="facultyName"
                          type="text"
                          name="facultyName"
                          placeholder="Enter your full name"
                          value="<?= escapeOutput(value: $userRecord['faculty_name'] ?? '') ?>"
                          minlength="3"
                          maxlength="255"
                          pattern="^[a-zA-Z ]+$"
                          title="Name must be 3-255 characters, containing only letters and spaces"
                          <?= ($profileComplete && !$isProfileEditable) ? 'disabled' : 'required' ?> />
                      </div>
                    </div>
                    <div class="col-12 col-md-6">
                      <div class="form-group">
                        <label class="form-label" for="facultyBio">Bio</label>
                        <input
                          class="form-control"
                          id="facultyBio"
                          type="text"
                          name="facultyBio"
                          placeholder="Tell students something about yourself…"
                          maxlength="255"
                          pattern="^[a-zA-Z0-9 \-:,.&()'#!/?+]{0,255}$"
                          title="Bio must be up to 255 characters"
                          value="<?= escapeOutput(value: $userRecord['faculty_bio'] ?? '') ?>"
                          <?= ($profileComplete && !$isProfileEditable) ? 'disabled' : '' ?> />
                      </div>
                    </div>
                  </div>

                  <input type="hidden" name="csrf_token" value="<?= escapeOutput(value: $csrfTokenValue); ?>">

                  <?php if (!$profileComplete): ?>
                    <button
                      class="btn btn-sm btn-warning rounded-pill text-dark"
                      type="button"
                      data-action="confirm-first-time-save">
                      Save Profile &amp; Set Username
                    </button>
                  <?php elseif ($isProfileEditable): ?>
                    <button
                      class="btn btn-sm btn-warning rounded-pill text-dark mt-4"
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
              <div class="card border-start border-end border-primary-subtle border-3 shadow-light-lg mb-5" id="batches">
                <div class="card-header bg-primary-subtle">
                  <h4 class="mb-0">Assigned Batches</h4>
                  <span class="text-secondary small">Managed by admins — contact an admin to make changes.</span>
                </div>
                <div class="card-body">
                  <?php
                    $rawBatchList = $userRecord['faculty_batch_subject_map'] ?? '[]';
                    $batchList = json_decode(json: $rawBatchList, associative: true);
                  ?>
                  <?php if (empty($batchList)): ?>
                    <p class="text-muted mb-0">No batches have been assigned yet.</p>

                  <?php else: ?>
                    <div class="table-responsive">
                      <table class="table table-hover table-sm table-striped align-middle text-center mb-0">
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
                              <td><?= $index + 1 ?></td>
                              <td>
                                <code><?= escapeOutput(value: prettyPrintClassCode(code: $pair['batch'] ?? '')) ?></code>
                              </td>
                              <td><?= escapeOutput(value: $pair['subject'] ?? '—') ?></td>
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
              <div class="card border-start border-end border-primary-subtle border-3 shadow-light-lg mb-5" id="communication">
                <div class="card-header bg-primary-subtle">
                  <h4 class="mb-0">Communication Preferences</h4>
                </div>
                <div class="card-body">
                  <form method="POST" action="./">
                    <div class="list-group-item">
                      <div class="row align-items-center">
                        <div class="col">
                          <p class="mb-3">
                            E-Mail Notifications on
                            <span class="text-primary"><?= escapeOutput(value: $_SESSION['email'] ?? '') ?></span>
                          </p>
                          <small class="text-gray-700">
                            You will receive important security notifications and platform announcements for your account.
                          </small>
                        </div>
                        <div class="col-auto">
                          <div class="form-check form-switch">
                            <input
                              class="form-check-input"
                              type="checkbox"
                              role="switch"
                              id="emailNotifications"
                              name="emailConfiguration"
                              <?= (isset($userRecord['faculty_has_opted_email_communication']) && $userRecord['faculty_has_opted_email_communication'] === 1) ? 'checked' : '' ?> />
                          </div>
                        </div>
                      </div>
                      <input type="hidden" name="csrf_token" value="<?= escapeOutput(value: $csrfTokenValue); ?>">
                      <button
                        class="btn btn-sm btn-warning rounded-pill text-dark mt-5"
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
            <div class="card border-start border-end border-primary-subtle border-3 shadow-light-lg mb-5" id="sessions">
              <div class="card-header bg-primary-subtle d-flex justify-content-between align-items-center">
                <div class="col">
                  <h4 class="mb-0">Active Sessions</h4>
                  <small class="text-muted">
                    <?= count(value: $activeSessions) ?> device<?= count(value: $activeSessions) === 1 ? '' : 's' ?> signed in
                  </small>
                </div>
                <?php if ($otherSessionsExist): ?>
                  <form
                    method="POST"
                    action="./"
                    data-action="confirm-submit"
                    data-confirm-message="Sign out every other session? You'll stay signed in on this device."
                    class="col-auto">
                    <input type="hidden" name="csrf_token" value="<?= escapeOutput(value: $csrfTokenValue); ?>">
                    <button class="btn btn-sm btn-danger d-flex align-items-center" type="submit" name="revokeAllOtherSessions">
                      <span class="material-symbols-outlined me-2">logout</span>
                      Sign out other sessions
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
                    $isCurrent = checkForEquality(value1: $session['session_id'], value2: $currentSessionId, equalityType: 'strict');
                    $secondsToExpiry = strtotime(datetime: $session['expires_at']) - time();
                    $expiringSoon = $secondsToExpiry > 0 && $secondsToExpiry < 86400;
                    $icon = getDeviceIcon(deviceType: $session['device_type']);
                    ?>
                    <div class="d-flex align-items-center gap-3 px-4 py-3 <?= $isCurrent ? 'bg-success bg-opacity-10' : '' ?> border-bottom">

                      <div
                        class="d-flex align-items-center justify-content-center rounded-circle bg-light flex-shrink-0"
                        style="width: 38px; height: 38px;">
                        <span class="material-symbols-outlined <?= $isCurrent ? 'text-success' : 'text-muted' ?>">
                          <?= escapeOutput(value: $icon) ?>
                        </span>
                      </div>

                      <div class="flex-grow-1 min-width-0">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                          <strong><?= escapeOutput(value: $session['browser']) ?> on <?= escapeOutput(value: $session['platform']) ?></strong>
                          <?php if ($isCurrent): ?>
                            <span class="badge bg-success">This device</span>
                          <?php endif; ?>
                        </div>
                        <small class="text-muted d-block mt-1">
                          <i class="ti ti-map-pin"></i>
                          <?= escapeOutput(value: $session['location'] ?? $session['ip_address']) ?>
                          &nbsp;·&nbsp;
                          <?= $isCurrent ? 'Active now' : 'Last active ' . escapeOutput(value: formatRelativeTime(timestamp: $session['created_at'])) ?>
                          &nbsp;·&nbsp;
                          <?php if ($expiringSoon): ?>
                            <span class="text-warning">Expires <?= escapeOutput(value: formatRelativeTime(timestamp: $session['expires_at'], isFuture: true)) ?></span>
                          <?php else: ?>
                            <?= ((int)$session['remember_me'] === 1) ? 'Remembered · expires ' . escapeOutput(value: formatRelativeTime(timestamp: $session['expires_at'], isFuture: true)) : 'This session only' ?>
                          <?php endif; ?>
                        </small>
                      </div>

                      <?php if (!$isCurrent): ?>
                        <form
                          method="POST" action="./" class="flex-shrink-0"
                          data-action="confirm-submit"
                          data-confirm-message="Sign out this device? It will need to log in again.">
                          <input type="hidden" name="csrf_token" value="<?= escapeOutput(value: $csrfTokenValue); ?>">
                          <input type="hidden" name="target_session_id" value="<?= escapeOutput(value: $session['session_id']) ?>">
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
    <script type="text/javascript" nonce="<?= escapeOutput(value: CSP_NONCE); ?>">
      function confirmFirstTimeSave() {
        const input = document.getElementById('facultyUsername');

        const username =
          input instanceof HTMLInputElement
            ? input.value.trim()
            : '';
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
          const btn = document.getElementById('realSubmitBtn');
          if (btn instanceof HTMLButtonElement) {
            btn.click();
          }
        }
      }
    </script>

  <?php endif; ?>

<?php elseif ($currentUserRole === 'admin'): ?>
  <section class="flex-grow-1 justify-content-center">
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
                    <li class="list-item">
                      <a class="list-link text-reset" href="#sessions" data-scroll='{"offset": 0}'>Active Sessions</a>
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
            <div class="card border-start border-end border-primary-subtle border-3 shadow-light-lg mb-5" id="basic">
              <div class="card-header bg-primary-subtle d-flex align-items-center gap-2">
                <h4 class="mb-0">Basic Information</h4>
                <span class="badge bg-secondary">Read-only</span>
              </div>
              <div class="card-body">
                <div class="row">
                  <div class="col-12 col-md-6">
                    <div class="form-group">
                      <label class="form-label" for="usercode">Admin Usercode</label>
                      <input
                        class="form-control bg-body"
                        type="text"
                        id="usercode"
                        value="<?= escapeOutput(value: $userRecord['admin_usercode'] ?? '') ?>"
                        disabled />
                    </div>
                  </div>
                  <div class="col-12 col-md-6">
                    <div class="form-group">
                      <label class="form-label" for="email">Associated Email</label>
                        <input
                          class="form-control bg-body"
                          type="text"
                          id="email"
                          value="<?= escapeOutput(value: $userRecord['admin_email'] ?? '') ?>"
                          disabled />
                    </div>
                  </div>
                  <div class="col-12 col-md-6">
                    <div class="form-group">
                      <label class="form-label" for="username">Username</label>
                        <input
                          class="form-control bg-body"
                          type="text"
                          id="username"
                          value="<?= escapeOutput(value: $userRecord['admin_username'] ?? '') ?>"
                          disabled />
                    </div>
                  </div>
                  <div class="col-12 col-md-6">
                    <div class="form-group">
                      <label class="form-label" for="name">Full Name</label>
                      <input
                        class="form-control bg-body"
                        type="text"
                        id="name"
                        value="<?= escapeOutput(value: $userRecord['admin_name'] ?? '') ?>" disabled />
                    </div>
                  </div>
                  <div class="col-12">
                    <div class="form-group">
                      <label class="form-label" for="bio">Bio</label>
                      <input
                        class="form-control bg-body"
                        type="text"
                        id="bio"
                        value="<?= escapeOutput(value: $userRecord['admin_bio'] ?? '') ?>"
                        disabled />
                    </div>
                  </div>
                </div>
                <p class="text-muted small mt-3 mb-0">
                  To update any of the above details, contact the super-admin or open a support ticket.
                </p>
              </div>
            </div>

            <!-- ADMIN: COMMUNICATION PREFERENCES -->
            <div class="card border-start border-end border-primary-subtle border-3 shadow-light-lg mb-5" id="communication">
              <div class="card-header bg-primary-subtle d-flex align-items-center gap-2">
                <h4 class="mb-0">Communication Preferences</h4>
              </div>
              <div class="card-body">
                <form method="POST" action="./">
                  <div class="list-group-item">
                    <div class="row align-items-center">
                      <div class="col">
                        <p class="mb-3">
                          E-Mail Notifications on
                          <span class="text-primary"><?= escapeOutput(value: $_SESSION['email'] ?? '') ?></span>
                        </p>
                        <small class="text-gray-700">
                          You will receive important security notifications and platform announcements for your account.
                        </small>
                      </div>
                      <div class="col-auto">
                        <div class="form-check form-switch">
                          <input
                            class="form-check-input"
                            type="checkbox"
                            role="switch"
                            id="emailNotifications"
                            name="emailConfiguration"
                            <?= (isset($userRecord['admin_has_opted_email_communication']) && $userRecord['admin_has_opted_email_communication'] === 1) ? 'checked' : '' ?> />
                        </div>
                      </div>
                    </div>
                    <input type="hidden" name="csrf_token" value="<?= escapeOutput(value: $csrfTokenValue); ?>">
                    <button
                      class="btn btn-sm btn-warning rounded-pill text-dark mt-5"
                      type="submit"
                      name="saveConfigurations">
                      Save Configurations
                    </button>
                  </div>
                </form>
              </div>
            </div>

            <!-- ADMIN: ACTIVE SESSIONS -->
            <div class="card border-start border-end border-primary-subtle border-3 shadow-light-lg mb-5" id="sessions">
              <div class="card-header bg-primary-subtle d-flex justify-content-between align-items-center">
                <div class="col">
                  <h4 class="mb-0">Active Sessions</h4>
                  <small class="text-muted">
                    <?= count(value: $activeSessions) ?> device<?= count(value: $activeSessions) === 1 ? '' : 's' ?> signed in
                  </small>
                </div>
                <?php if ($otherSessionsExist): ?>
                  <form
                    method="POST"
                    action="./"
                    data-action="confirm-submit"
                    data-confirm-message="Sign out every other session? You'll stay signed in on this device."
                    class="col-auto">
                    <input type="hidden" name="csrf_token" value="<?= escapeOutput(value: $csrfTokenValue); ?>">
                    <button class="btn btn-sm btn-danger d-flex align-items-center" type="submit" name="revokeAllOtherSessions">
                      <span class="material-symbols-outlined me-2">logout</span>
                      Sign out other sessions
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
                    $isCurrent = checkForEquality(value1: $session['session_id'], value2: $currentSessionId, equalityType: 'strict');
                    $secondsToExpiry = strtotime(datetime: $session['expires_at']) - time();
                    $expiringSoon = $secondsToExpiry > 0 && $secondsToExpiry < 86400;
                    $icon = getDeviceIcon(deviceType: $session['device_type']);
                    ?>
                    <div class="d-flex align-items-center gap-3 px-4 py-3 <?= $isCurrent ? 'bg-success bg-opacity-10' : '' ?> border-bottom">

                      <div
                        class="d-flex align-items-center justify-content-center rounded-circle bg-light flex-shrink-0"
                        style="width: 38px; height: 38px;">
                        <span class="material-symbols-outlined <?= $isCurrent ? 'text-success' : 'text-muted' ?>">
                          <?= escapeOutput(value: $icon) ?>
                        </span>
                      </div>

                      <div class="flex-grow-1 min-width-0">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                          <strong><?= escapeOutput(value: $session['browser']) ?> on <?= escapeOutput(value: $session['platform']) ?></strong>
                          <?php if ($isCurrent): ?>
                            <span class="badge bg-success">This device</span>
                          <?php endif; ?>
                        </div>
                        <small class="text-muted d-block mt-1">
                          <i class="ti ti-map-pin"></i>
                          <?= escapeOutput(value: $session['location'] ?? $session['ip_address']) ?>
                          &nbsp;·&nbsp;
                          <?= $isCurrent ? 'Active now' : 'Last active ' . escapeOutput(value: formatRelativeTime(timestamp: $session['created_at'])) ?>
                          &nbsp;·&nbsp;
                          <?php if ($expiringSoon): ?>
                            <span class="text-warning">Expires <?= escapeOutput(value: formatRelativeTime(timestamp: $session['expires_at'], isFuture: true)) ?></span>
                          <?php else: ?>
                            <?= ((int)$session['remember_me'] === 1) ? 'Remembered · expires ' . escapeOutput(value: formatRelativeTime(timestamp: $session['expires_at'], isFuture: true)) : 'This session only' ?>
                          <?php endif; ?>
                        </small>
                      </div>

                      <?php if (!$isCurrent): ?>
                        <form
                          method="POST" action="./" class="flex-shrink-0"
                          data-action="confirm-submit"
                          data-confirm-message="Sign out this device? It will need to log in again.">
                          <input type="hidden" name="csrf_token" value="<?= escapeOutput(value: $csrfTokenValue); ?>">
                          <input type="hidden" name="target_session_id" value="<?= escapeOutput(value: $session['session_id']) ?>">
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

<?php endif; ?>

<script type="text/javascript" nonce="<?= escapeOutput(value: CSP_NONCE); ?>">
  document.addEventListener('click', function(e) {
    const firstTimeSaveBtn = e.target.closest('[data-action="confirm-first-time-save"]');
    if (firstTimeSaveBtn) {
      const input = document.getElementById('studentUsername') || document.getElementById('facultyUsername');
      const username = input instanceof HTMLInputElement ? input.value.trim() : '';

      if (!username) {
        alert('Please enter a username before saving.');
        return;
      }

      const confirmed = confirm(
        'You are about to set your username to "' + username + '".\n\nThis CANNOT be changed once saved.\n\nAre you sure you want to continue?'
      );

      if (confirmed) {
        const btn = document.getElementById('realSubmitBtn');
        if (btn instanceof HTMLButtonElement) {
          btn.click();
        }
      }
      return;
    }

    const boardOption = e.target.closest('.board-option');
    if (boardOption) {
      e.preventDefault();
      const board = boardOption.getAttribute('data-value').trim();
      const boardInput = document.getElementById('boardInput');
      const boardBtn = document.getElementById('boardBtn');

      if (boardInput && boardBtn) {
        boardInput.value = board;
        boardBtn.innerText = board;

        if (typeof ALL_BATCHES !== 'undefined' && typeof populateBatchMenu === 'function') {
          const filtered = ALL_BATCHES.filter(code => String(code).includes(board));
          populateBatchMenu(filtered);
          const batchBtn = document.getElementById('batchBtn');
          if (batchBtn) {
            if (filtered.length) {
              batchBtn.removeAttribute('disabled');
              batchBtn.setAttribute('aria-disabled', 'false');
            } else {
              batchBtn.setAttribute('disabled', '');
              batchBtn.setAttribute('aria-disabled', 'true');
            }
          }
        }
      }
      return;
    }

    const batchOption = e.target.closest('.batch-option');
    if (batchOption) {
      e.preventDefault();
      const code = batchOption.getAttribute('data-value').trim();
      const batchInput = document.getElementById('batchInput');
      const batchBtn = document.getElementById('batchBtn');

      if (batchInput && batchBtn) {
        const pretty = (typeof PRETTY_BATCH_MAP !== 'undefined' && PRETTY_BATCH_MAP[code]) ? PRETTY_BATCH_MAP[code] : code;
        batchInput.value = code;
        batchBtn.innerText = pretty;
      }
    }
  });

  document.addEventListener('submit', function(e) {
    const confirmForm = e.target.closest('form[data-action="confirm-submit"]');
    if (confirmForm) {
      const message = confirmForm.getAttribute('data-confirm-message');
      if (message && !confirm(message)) {
        e.preventDefault();
      }
    }
  });
</script>

<?php require_once __DIR__ . '/../components/accounts/footer.php'; ?>