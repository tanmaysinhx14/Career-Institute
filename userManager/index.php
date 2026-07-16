<?php
  require __DIR__ . '/../bootstrap.php';

  $bootstrapData = bootstrapAccounts(
    options: [
      'require_login' => true,
      'required_roles' => ['admin']
    ]
  );

  extract(array: $bootstrapData);

  require __DIR__ . '/../functions/workers/userManager.php';
?>

<?php
  $allowedParameter = ['student', 'faculty', 'admin', null];
  $viewParameter = $_GET['view'] ?? null;

  if (!in_array(needle: $viewParameter, haystack: $allowedParameter, strict: true)) {
    redirectTo(url: './');
    // Redirect To Function is equivalent of using exit; statement
  }

  $batchListConfig = retrieveActiveBatchlist(db2: $db2);
  $activeBatchList = json_decode(json: (string)($batchListConfig['value'] ?? '[]'), associative: true);

  $retrieveMalpracticeThreshold = retrieveMalpracticeThreshold(db2: $db2);

  if (!is_array(value: $activeBatchList)) {
    $activeBatchList = [];
  }

  if (isset($_POST['viewUserBtn'])) {
    $selectedUserRole = normalizeInput(value: $_POST['user_role'] ?? null);

    switch ($selectedUserRole) {
      case 'student':
        redirectTo(url: './?view=student');
      // Redirect To Function is equivalent of using break; statement
      case 'faculty':
        redirectTo(url: './?view=faculty');
      // Redirect To Function is equivalent of using break; statement
      case 'admin':
        redirectTo(url: './?view=admin');
      // Redirect To Function is equivalent of using break; statement
      default:
        redirectTo(url: './');
      // Redirect To Function is equivalent of using break; statement
    }
  }

  if (isset($_POST['editStudentRecord'])) {
    $csrfTokenValue = isset($_POST['csrf_token']) ? normalizeInput(value: $_POST['csrf_token']) : null;

    if (validateCSRFToken(token: $csrfTokenValue)) { // CSRF Validation
      unsetCsrfToken(token: $csrfTokenValue);

      $studentId           = (int)($_POST['edit_student_id']                              ?? 0);
      $studentName         = normalizeInput(value: $_POST['edit_student_name']            ?? null);
      $studentEmail        = normalizeInput(value: $_POST['edit_student_email']           ?? null);
      $studentUsername     = normalizeInput(value: $_POST['edit_student_username']        ?? null);
      $studentFatherName   = normalizeInput(value: $_POST['edit_student_father_name']     ?? null);
      $studentGuardianName = normalizeInput(value: $_POST['edit_student_guardian_name']   ?? null);
      $studentBatchDetails = normalizeInput(value: $_POST['edit_student_batch_details']   ?? null);
      $studentSchoolName   = normalizeInput(value: $_POST['edit_student_school_name']     ?? null);
      $studentBio          = normalizeInput(value: $_POST['edit_student_bio']             ?? null);
      $activationStatus    = isset($_POST['edit_student_account_activation_status'])      ? 1 : 0;
      $emailPreference     = isset($_POST['edit_student_has_opted_email_communication'])  ? 1 : 0;
      $malpracticeCounter  = max(0, min($retrieveMalpracticeThreshold, (int)($_POST['edit_student_malpractice_counter'] ?? 0)));

      $isValid = true;

      if (!validateNonZeroInteger(value: $studentId)) {
        setToast(message: 'Student record cannot be validated. Please try again.', type: 'danger');
        $isValid = false;
      }

      if ($isValid && !validateName(name: $studentName)) {
        setToast(message: 'Invalid Student Name entered.', type: 'danger');
        $isValid = false;
      }

      if ($isValid && !validateEmailForRegistration(email: $studentEmail)) {
        setToast(message: 'Invalid Student Email entered.', type: 'danger');
        $isValid = false;
      }

      // Check for Username validation if username field was not empty
      if ($isValid && !empty($studentUsername) && !validateUsername(username: $studentUsername)) {
        setToast(message: 'Invalid Student Username entered.', type: 'danger');
        $isValid = false;
      }

      if ($isValid &&
          !validateBatchCodeFormat(code: $studentBatchDetails) ||
          !in_array(needle: $studentBatchDetails, haystack: $activeBatchList, strict: true)) {
        setToast(message: 'Batch chosen is either inactive or invalid.', type: 'danger');
        $isValid = false;
      }

      if ($isValid && !validateName(name: $studentFatherName)) {
        setToast(message: 'Invalid Student Father Name entered.', type: 'danger');
        $isValid = false;
      }

      if ($isValid && !validateName(name: $studentGuardianName)) {
        setToast(message: 'Invalid Student Guardian Names entered.', type: 'danger');
        $isValid = false;
      }

      if ($isValid && !validateInstitutionName(name: $studentSchoolName)) {
        setToast(message: 'Invalid School Name entered.', type: 'danger');
        $isValid = false;
      }
      if ($isValid && !validateBioField(bio: $studentBio)) {
        setToast(message: 'Invalid Student Bio entered.', type: 'danger');
        $isValid = false;
      }

      if ($isValid && studentEmailExists(db1: $db1, email: $studentEmail, studentId: $studentId, db2: $db2)) {
        setToast(message: 'This email address is already used by another student.', type: 'danger');
        $isValid = false;
      }

      if ($isValid && studentUsernameExists(db1: $db1, username: $studentUsername, studentId: $studentId, db2: $db2)) {
        setToast(message: 'This username is already used by another student.', type: 'danger');
        $isValid = false;
      }

      if ($isValid) {
        updateStudentRecord(
          db1: $db1,
          db2: $db2,
          studentId: $studentId,
          studentEmail: $studentEmail,
          studentUsername: $studentUsername,
          studentName: $studentName,
          studentFatherName: $studentFatherName,
          studentGuardianName: $studentGuardianName,
          studentBatchDetails: $studentBatchDetails,
          studentSchoolName: $studentSchoolName,
          studentBio: $studentBio,
          activationStatus: $activationStatus,
          emailPreference: $emailPreference,
          malpracticeCounter: $malpracticeCounter
        );
      }
    }
    else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
  }

  if (isset($_POST['editFacultyRecord'])) {
    $csrfTokenValue = isset($_POST['csrf_token']) ? normalizeInput(value: $_POST['csrf_token']) : null;

    if (validateCSRFToken(token: $csrfTokenValue)) { // CSRF Validation
      unsetCsrfToken(token: $csrfTokenValue);

      $facultyId        = (int)($_POST['edit_faculty_id']                             ?? 0);
      $facultyName      = normalizeInput(value: $_POST['edit_faculty_name']           ?? null);
      $facultyEmail     = normalizeInput(value: $_POST['edit_faculty_email']          ?? null);
      $facultyUsername  = normalizeInput(value: $_POST['edit_faculty_username']       ?? null);
      $facultyBio       = normalizeInput(value: $_POST['edit_faculty_bio']            ?? null);
      $activationStatus = isset($_POST['edit_faculty_account_activation_status'])     ? 1 : 0;
      $emailPreference  = isset($_POST['edit_faculty_has_opted_email_communication']) ? 1 : 0;

      $rawEditPairs = json_decode(json: $_POST['edit_faculty_batch_subject_map'] ?? '[]', associative: true) ?: [];
      $activeSubjectsRaw = retrieveActiveSubjectlist(db2: $db2);
      $activeSubjectsList = json_decode(json: $activeSubjectsRaw['value'] ?? '[]', associative: true) ?: [];

      $editPairs = [];
      $editSeen = [];
      foreach ($rawEditPairs as $pair) {
        $b = normalizeInput(value: $pair['batch'] ?? null);
        $s = normalizeInput(value: $pair['subject'] ?? null);
        $pairKey = $b . '|' . $s;
        if (in_array(needle: $b, haystack: $activeBatchList, strict: true) && in_array(needle: $s, haystack: $activeSubjectsList, strict: true) && !isset($editSeen[$pairKey])) {
          $editSeen[$pairKey] = true;
          $editPairs[] = ['batch' => $b, 'subject' => $s];
        }
      }
      $editBatchValue = json_encode(value: $editPairs);

      $isValid = true;

      if (!validateNonZeroInteger(value: $facultyId)) {
        setToast(message: 'Student Record cannot be validated. Please try again.', type: 'danger');
      }
      if ($isValid && !validateName(name: $facultyName)) {
        setToast(message: 'Invalid Faculty Name entered.', type: 'danger');
        $isValid = false;
      }

      if ($isValid && !validateEmailForRegistration(email: $facultyEmail)) {
        setToast(message: 'Invalid Faculty Email entered.', type: 'danger');
        $isValid = false;
      }

      if ($isValid && !empty($facultyUsername) && !validateUsername(username: $facultyUsername)) {
        setToast(message: 'Invalid Faculty Username entered.', type: 'danger');
        $isValid = false;
      }

      if ($isValid && !validateBioField(bio: $facultyBio)) {
        setToast(message: 'Invalid Faculty Bio entered.', type: 'danger');
        $isValid = false;
      }

      if ($isValid && empty($editPairs)) {
        setToast(message: 'Please select at least one batch for this faculty member.', type: 'danger');
        $isValid = false;
      }

      if ($isValid && facultyEmailExists(db1: $db1, email: $facultyEmail, facultyId: $facultyId, db2: $db2)) {
        setToast(message: 'This email address is already used by another faculty member.', type: 'danger');
        $isValid = false;
      }

      if ($isValid && !empty($facultyUsername) && facultyUsernameExists(db1: $db1, username: $facultyUsername, facultyId: $facultyId, db2: $db2)) {
        setToast(message: 'This username is already used by another faculty member.', type: 'danger');
        $isValid = false;
      }

      if ($isValid) {
        updateFacultyRecord(
          db1: $db1,
          db2: $db2,
          facultyId: $facultyId,
          facultyEmail: $facultyEmail,
          facultyUsername: $facultyUsername,
          facultyName: $facultyName,
          facultyBio: $facultyBio,
          activationStatus: $activationStatus,
          emailPreference: $emailPreference,
          editBatchValue: $editBatchValue
        );
      }
    }
    else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
  }

  if (isset($_POST['deleteStudentRecord'])) {
    $csrfTokenValue = isset($_POST['csrf_token']) ? normalizeInput(value: $_POST['csrf_token']) : null;

    if (validateCSRFToken(token: $csrfTokenValue)) { // CSRF Validation
      unsetCsrfToken(token: $csrfTokenValue);

      $studentId = (int)($_POST['delete_student_id'] ?? 0);
      $studentUsercode = validateNonZeroInteger(value: $studentId) ? fetchUsercodeById(db: $db1, db2: $db2, table: 'student_details', idColumn: 'student_id', usercodeColumn: 'student_usercode', id: $studentId) : null;

      if (empty($studentUsercode)) {
        setToast(message: 'Invalid student record. Please try again.', type: 'danger');
      }
      else {
        if (purgeUserEverywhere(db1: $db1, db2: $db2, role: 'student', usercode: $studentUsercode)) {
          setToast(message: 'Student record deleted successfully.', type: 'success');
          redirectTo(url: './?view=student');
        }
        else { // User Cleanup Function automatically logs failure message. No need to log another message here.
          setToast(message: ERR_USRM_DB_W_001['public_msg'], type: 'danger', errorCode: ERR_USRM_DB_W_001['code']);
        }
      }
    }
    else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
  }

  if (isset($_POST['deleteFacultyRecord'])) {
    $csrfTokenValue = isset($_POST['csrf_token']) ? normalizeInput(value: $_POST['csrf_token']) : null;

    if (validateCSRFToken(token: $csrfTokenValue)) {
      unsetCsrfToken(token: $csrfTokenValue);
      $facultyId = (int)($_POST['delete_faculty_id'] ?? 0);
      $facultyUsercode = validateNonZeroInteger(value: $facultyId) ? fetchUsercodeById(db: $db1, db2: $db2, table: 'faculty_details', idColumn: 'faculty_id', usercodeColumn: 'faculty_usercode', id: $facultyId) : null;

      if (is_null(value: $facultyUsercode)) {
        setToast(message: 'Invalid faculty record. Please try again.', type: 'danger');
      }
      else {
        if (purgeUserEverywhere(db1: $db1, db2: $db2, role: 'faculty', usercode: $facultyUsercode)) {
          setToast(message: 'Faculty record deleted successfully.', type: 'success');
          redirectTo(url: './?view=faculty');
        }
        else {
          setToast(message: ERR_USRM_DB_W_002['public_msg'], type: 'danger', errorCode: ERR_USRM_DB_W_002['code']);
        }
      }
    }
    else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
  }

  $fetchedRecords = [];
  $activeRecordRole = null;
  $pageHeading = 'User Records';
  $pageSubheading = 'Choose a record type to inspect account data.';

  if (checkForEquality(value1: $viewParameter, value2: 'student', equalityType: 'strict')) {
    $fetchedRecords = fetchStudentRecords(db: $db1, db2: $db2);
    $activeRecordRole = 'student';
    $pageHeading = 'Student Records';
    $pageSubheading = 'View, edit, or delete registered student accounts.';
  }
  elseif (checkForEquality(value1: $viewParameter, value2: 'faculty', equalityType: 'strict')) {
    $fetchedRecords = fetchFacultyRecords(db: $db1, db2: $db2);
    $activeRecordRole = 'faculty';
    $pageHeading = 'Faculty Records';
    $pageSubheading = 'View, edit, or delete registered faculty accounts.';
  }
  elseif (checkForEquality(value1: $viewParameter, value2: 'admin', equalityType: 'strict')) {
    $fetchedRecords = fetchAdminRecords(db: $db1, db2: $db2);
    $activeRecordRole = 'admin';
    $pageHeading = 'Admin Records';
    $pageSubheading = 'View registered administrator accounts.';
  }

  $csrfTokenValue = generateCsrfToken();
?>

<?php // Headers
  $page_title = "View Users List | Career Institute";

  require_once '../components/accounts/header.php';

  $breadcrumb_url_1 = '../dashboard/';
  $breadcrumb_title_1 = 'Dashboard';

  $breadcrumb_url_active = './';
  $breadcrumb_title_active = 'View Users List';

  require_once '../components/breadcrumb.php';
?>

  <link rel="stylesheet" type="text/css" href="./userManager.css">

  <section class="flex-grow-1 justify-content-start">
    <div class="container-xxl d-flex flex-column">
      <div class="row gx-0 align-items-start justify-content-center">
        <div class="col-12 px-8 py-8">
          <div class="d-flex align-items-start justify-content-between flex-wrap gap-3 mb-6">
            <div>
              <h2 class="fw-bold mb-1"><?php echo escapeOutput(value: $pageHeading); ?></h2>
              <p class="text-body-secondary mb-0"><?php echo escapeOutput(value: $pageSubheading); ?></p>
            </div>
            <?php if (!is_null(value: $viewParameter)): ?>
              <a class="btn btn-outline-secondary rounded-pill px-4" href="./">Change List</a>
            <?php endif; ?>
          </div>

          <form
            method="POST"
            action="./"
            class="mb-8 <?php echo ($viewParameter) ? 'd-none' : 'd-block'; ?>">
            <div class="d-flex row justify-content-center align-items-center mb-10">
              <div class="col form-group mb-7">
                <label class="form-label" for="userRoleSelector">Select User Role</label>
                <select
                  class="form-select form-select-lg"
                  name="user_role"
                  id="userRoleSelector"
                  required>
                  <option value="" selected disabled>Choose User Role</option>
                  <option value="student">Students</option>
                  <option value="faculty">Faculty</option>
                  <option value="admin">Admin</option>
                </select>
              </div>
              <div class="col">
                <input type="hidden" name="csrf_token" value="<?= escapeOutput(value: $csrfTokenValue); ?>">
                <button
                  class="btn btn-primary btn-sm rounded-pill"
                  type="submit"
                  name="viewUserBtn">View User List
                </button>
              </div>
            </div>
          </form>

          <?php if (!is_null(value: $viewParameter)): ?>
            <?php if (!empty($fetchedRecords)): ?>
              <div
                class="mb-4 d-flex align-items-center gap-3 flex-wrap"
                style="max-width: 500px;">
                <div class="position-relative flex-grow-1">
                  <span
                    class="material-symbols-outlined position-absolute text-body-tertiary"
                    style="top:50%;
                         right:1rem;
                         transform:translateY(-50%);
                         font-size:1.5rem;
                         pointer-events:none;">
                    search
                  </span>
                  <label class="form-label" for="recordSearchInput">
                    <input
                      type="search"
                      id="recordSearchInput"
                      class="form-control form-control-lg ps-5"
                      placeholder="Search by name, email, or user code..."
                      autocomplete="off"/>
                  </label>
                </div>
                <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2 fs-sm" id="recordCountBadge">
                  <?php echo count(value: $fetchedRecords); ?> Record(s)
                </span>
              </div>

              <div class="table-responsive">
                <table class="table table-bordered table-striped table-sm align-middle text-center" id="recordTable">
                  <thead class="table-primary">
                    <tr>
                      <?php if ($activeRecordRole === 'student'): ?>
                        <th>Student</th>
                        <th>User Code</th>
                        <th>Batch</th>
                        <th>Account Status</th>
                        <th>Email Updates</th>
                        <th>Actions</th>
                      <?php elseif ($activeRecordRole === 'faculty'): ?>
                        <th>Faculty</th>
                        <th>User Code</th>
                        <th>Status</th>
                        <th>Email Updates</th>
                        <th>Actions</th>
                      <?php else: ?>
                        <th>Admin</th>
                        <th>User Code</th>
                        <th>Current Session</th>
                        <th>Actions</th>
                      <?php endif; ?>
                    </tr>
                  </thead>
                  <tbody id="recordTableBody">
                    <?php foreach ($fetchedRecords as $record): ?>
                      <?php
                        $displayName = $activeRecordRole === 'student' ? ($record['student_name'] ?? '') : ($activeRecordRole === 'faculty' ? ($record['faculty_name'] ?? '') : ($record['admin_name'] ?? ''));
                        $displayEmail = $activeRecordRole === 'student' ? ($record['student_email'] ?? '') : ($activeRecordRole === 'faculty' ? ($record['faculty_email'] ?? '') : ($record['admin_email'] ?? ''));
                        $displayUsercode = $activeRecordRole === 'student' ? ($record['student_usercode'] ?? '') : ($activeRecordRole === 'faculty' ? ($record['faculty_usercode'] ?? '') : ($record['admin_usercode'] ?? ''));
                        $searchName = strtolower(string: (string)$displayName);
                        $searchEmail = strtolower(string: (string)$displayEmail);
                        $searchUsercode = strtolower(string: (string)$displayUsercode);
                      ?>
                      <tr
                        data-search-name="<?php echo escapeOutput(value: $searchName); ?>"
                        data-search-email="<?php echo escapeOutput(value: $searchEmail); ?>"
                        data-search-usercode="<?php echo escapeOutput(value: $searchUsercode); ?>">
                        <?php if ($activeRecordRole === 'student'): ?>
                          <td class="text-start">
                            <div class="fw-semibold">
                              <?php echo escapeOutput(value: $displayName ?: 'Unnamed Student'); ?>
                            </div>
                            <div class="text-body-secondary fs-sm">
                              <?php echo escapeOutput(value: $displayEmail); ?>
                            </div>
                          </td>
                          <td>
                            <code class="fs-sm">
                              <?php echo escapeOutput(value: $displayUsercode); ?>
                            </code>
                          </td>
                          <td><?php echo escapeOutput(value: prettyPrintClassCode(code: $record['student_batch_details'] ?? '')); ?></td>
                          <td>
                            <?php if ((int)($record['student_account_activation_status'] ?? 0) === 1): ?>
                              <span class="badge bg-success-subtle text-success rounded-pill px-3">Active</span>
                            <?php else: ?>
                              <span class="badge bg-warning-subtle text-danger rounded-pill px-3">Inactive</span>
                            <?php endif; ?>
                          </td>
                          <td>
                            <?php if ((int)($record['student_has_opted_email_communication'] ?? 0) === 1): ?>
                              <span class="badge bg-success-subtle text-success rounded-pill px-3">Active</span>
                            <?php else: ?>
                              <span class="badge bg-warning-subtle text-danger rounded-pill px-3">Inactive</span>
                            <?php endif; ?>
                          </td>
                          <td>
                            <div class="d-flex align-items-center justify-content-center gap-2 flex-wrap">
                              <button
                                type="button"
                                class="btn btn-outline-primary btn-sm rounded-pill px-3 py-1"
                                data-role="student"
                                data-action="open-view-record-dialog"
                                data-id="<?php echo escapeOutput(value: $record['student_id'] ?? ''); ?>"
                                data-usercode="<?php echo escapeOutput(value: $record['student_usercode'] ?? ''); ?>"
                                data-email="<?php echo escapeOutput(value: $record['student_email'] ?? ''); ?>"
                                data-username="<?php echo escapeOutput(value: $record['student_username'] ?? ''); ?>"
                                data-name="<?php echo escapeOutput(value: $record['student_name'] ?? ''); ?>"
                                data-father-name="<?php echo escapeOutput(value: $record['student_father_name'] ?? ''); ?>"
                                data-guardian-name="<?php echo escapeOutput(value: $record['student_guardian_name'] ?? ''); ?>"
                                data-batch-details="<?php echo escapeOutput(value: $record['student_batch_details'] ?? ''); ?>"
                                data-school-name="<?php echo escapeOutput(value: $record['student_school_name'] ?? ''); ?>"
                                data-bio="<?php echo escapeOutput(value: $record['student_bio'] ?? ''); ?>"
                                data-activation-status="<?php echo escapeOutput(value: $record['student_account_activation_status'] ?? ''); ?>"
                                data-updated-username="<?php echo escapeOutput(value: $record['student_has_updated_username'] ?? ''); ?>"
                                data-updated-profile="<?php echo escapeOutput(value: $record['student_has_updated_account_profile'] ?? ''); ?>"
                                data-opted-email="<?php echo escapeOutput(value: $record['student_has_opted_email_communication'] ?? ''); ?>"
                                data-malpractice-counter="<?php echo escapeOutput(value: $record['student_malpractice_counter'] ?? ''); ?>"
                                data-ts-creation="<?php echo escapeOutput(value: $record['student_account_creation_timestamp'] ?? ''); ?>"
                                data-ts-login="<?php echo escapeOutput(value: $record['student_last_login_timestamp'] ?? ''); ?>"
                                data-ts-otp="<?php echo escapeOutput(value: $record['student_last_OTP_request_timestamp'] ?? ''); ?>"
                                data-ts-email="<?php echo escapeOutput(value: $record['student_last_email_request_timestamp'] ?? ''); ?>"
                                data-ts-batch="<?php echo escapeOutput(value: $record['student_batch_updating_timestamp'] ?? ''); ?>"
                                data-ts-profile="<?php echo escapeOutput(value: $record['student_profile_updating_timestamp'] ?? ''); ?>"
                                data-ts-deactivation="<?php echo escapeOutput(value: $record['student_account_deactivation_timestamp'] ?? ''); ?>">
                                View
                              </button>
                              <button
                                type="button"
                                class="btn btn-outline-secondary btn-sm rounded-pill px-3 py-1"
                                data-action="open-edit-student-dialog"
                                data-id="<?php echo escapeOutput(value: $record['student_id'] ?? ''); ?>"
                                data-name="<?php echo escapeOutput(value: $record['student_name'] ?? ''); ?>"
                                data-email="<?php echo escapeOutput(value: $record['student_email'] ?? ''); ?>"
                                data-username="<?php echo escapeOutput(value: $record['student_username'] ?? ''); ?>"
                                data-father-name="<?php echo escapeOutput(value: $record['student_father_name'] ?? ''); ?>"
                                data-guardian-name="<?php echo escapeOutput(value: $record['student_guardian_name'] ?? ''); ?>"
                                data-batch-details="<?php echo escapeOutput(value: $record['student_batch_details'] ?? ''); ?>"
                                data-school-name="<?php echo escapeOutput(value: $record['student_school_name'] ?? ''); ?>"
                                data-bio="<?php echo escapeOutput(value: $record['student_bio'] ?? ''); ?>"
                                data-malpractice-counter="<?php echo escapeOutput(value: $record['student_malpractice_counter'] ?? ''); ?>"
                                data-activation-status="<?php echo escapeOutput(value: $record['student_account_activation_status'] ?? ''); ?>"
                                data-opted-email="<?php echo escapeOutput(value: $record['student_has_opted_email_communication'] ?? ''); ?>">
                                Edit
                              </button>
                              <button
                                type="button"
                                class="btn btn-outline-danger btn-sm rounded-pill px-3 py-1"
                                data-id="<?php echo (int)($record['student_id'] ?? 0); ?>"
                                data-name="<?php echo escapeOutput(value: $displayName ?: $displayUsercode); ?>"
                                data-action="open-delete-student-dialog">
                                Delete
                              </button>
                            </div>
                          </td>

                        <?php elseif ($activeRecordRole === 'faculty'): ?>
                          <td class="text-start">
                            <div class="fw-semibold"><?php echo escapeOutput(value: $displayName ?: 'Unnamed Faculty'); ?></div>
                            <div class="text-body-secondary fs-sm"><?php echo escapeOutput(value: $displayEmail); ?></div>
                          </td>
                          <td>
                            <code class="fs-sm"><?php echo escapeOutput(value: $displayUsercode); ?></code>
                          </td>
                          <td>
                            <?php if ((int)($record['faculty_account_activation_status'] ?? 0) === 1): ?>
                              <span class="badge bg-success-subtle text-success rounded-pill px-3">Active</span>
                            <?php else: ?>
                              <span class="badge bg-warning-subtle text-warning rounded-pill px-3">Pending</span>
                            <?php endif; ?>
                          </td>
                          <td>
                            <?php if ((int)($record['faculty_has_opted_email_communication'] ?? 0) === 1): ?>
                              <span class="badge bg-primary-subtle text-primary rounded-pill px-3">Enabled</span>
                            <?php else: ?>
                              <span class="badge bg-secondary-subtle text-secondary rounded-pill px-3">Disabled</span>
                            <?php endif; ?>
                          </td>
                          <td>
                            <div class="d-flex align-items-center justify-content-center gap-2 flex-wrap">
                              <button
                                type="button"
                                class="btn btn-outline-primary btn-sm rounded-pill px-3 py-1"
                                data-role="faculty"
                                data-action="open-view-record-dialog"
                                data-id="<?php echo escapeOutput(value: $record['faculty_id'] ?? ''); ?>"
                                data-usercode="<?php echo escapeOutput(value: $record['faculty_usercode'] ?? ''); ?>"
                                data-email="<?php echo escapeOutput(value: $record['faculty_email'] ?? ''); ?>"
                                data-username="<?php echo escapeOutput(value: $record['faculty_username'] ?? ''); ?>"
                                data-name="<?php echo escapeOutput(value: $record['faculty_name'] ?? ''); ?>"
                                data-bio="<?php echo escapeOutput(value: $record['faculty_bio'] ?? ''); ?>"
                                data-activation-status="<?php echo escapeOutput(value: $record['faculty_account_activation_status'] ?? ''); ?>"
                                data-batches="<?php echo escapeOutput(value: $record['faculty_batch_subject_map'] ?? ''); ?>"
                                data-updated-username="<?php echo escapeOutput(value: $record['faculty_has_updated_username'] ?? ''); ?>"
                                data-updated-profile="<?php echo escapeOutput(value: $record['faculty_has_updated_account_profile'] ?? ''); ?>"
                                data-opted-email="<?php echo escapeOutput(value: $record['faculty_has_opted_email_communication'] ?? ''); ?>"
                                data-ts-activation="<?php echo escapeOutput(value: $record['faculty_account_activation_timestamp'] ?? ''); ?>"
                                data-ts-creation="<?php echo escapeOutput(value: $record['faculty_account_creation_timestamp'] ?? ''); ?>"
                                data-ts-login="<?php echo escapeOutput(value: $record['faculty_last_login_timestamp'] ?? ''); ?>"
                                data-ts-otp="<?php echo escapeOutput(value: $record['faculty_last_OTP_request_timestamp'] ?? ''); ?>"
                                data-ts-email="<?php echo escapeOutput(value: $record['faculty_last_email_request_timestamp'] ?? ''); ?>">
                                View
                              </button>
                              <button
                                type="button"
                                class="btn btn-outline-secondary btn-sm rounded-pill px-3 py-1"
                                data-action="open-edit-faculty-dialog"
                                data-id="<?php echo escapeOutput(value: $record['faculty_id'] ?? ''); ?>"
                                data-name="<?php echo escapeOutput(value: $record['faculty_name'] ?? ''); ?>"
                                data-email="<?php echo escapeOutput(value: $record['faculty_email'] ?? ''); ?>"
                                data-username="<?php echo escapeOutput(value: $record['faculty_username'] ?? ''); ?>"
                                data-bio="<?php echo escapeOutput(value: $record['faculty_bio'] ?? ''); ?>"
                                data-activation-status="<?php echo escapeOutput(value: $record['faculty_account_activation_status'] ?? ''); ?>"
                                data-opted-email="<?php echo escapeOutput(value: $record['faculty_has_opted_email_communication'] ?? ''); ?>"
                                data-batches="<?php echo escapeOutput(value: $record['faculty_batch_subject_map'] ?? '[]'); ?>">
                                Edit
                              </button>
                              <button
                                type="button"
                                class="btn btn-outline-danger btn-sm rounded-pill px-3 py-1"
                                data-id="<?php echo (int)($record['faculty_id'] ?? 0); ?>"
                                data-name="<?php echo escapeOutput(value: $displayName ?: $displayUsercode); ?>"
                                data-action="open-delete-faculty-dialog">
                                Delete
                              </button>
                            </div>
                          </td>
                        <?php else: ?>
                          <td class="text-start">
                            <div class="fw-semibold"><?php echo escapeOutput(value: $displayName ?: 'Unnamed Admin'); ?></div>
                            <div class="text-body-secondary fs-sm"><?php echo escapeOutput(value: $displayEmail); ?></div>
                          </td>
                          <td>
                            <code class="fs-sm"><?php echo escapeOutput(value: $displayUsercode); ?></code>
                          </td>
                          <td>
                            <button
                              type="button"
                              class="btn btn-outline-primary btn-sm rounded-pill px-3 py-1"
                              data-role="admin"
                              data-action="open-view-record-dialog"
                              data-id="<?php echo escapeOutput(value: $record['admin_id'] ?? ''); ?>"
                              data-usercode="<?php echo escapeOutput(value: $record['admin_usercode'] ?? ''); ?>"
                              data-email="<?php echo escapeOutput(value: $record['admin_email'] ?? ''); ?>"
                              data-username="<?php echo escapeOutput(value: $record['admin_username'] ?? ''); ?>"
                              data-name="<?php echo escapeOutput(value: $record['admin_name'] ?? ''); ?>"
                              data-bio="<?php echo escapeOutput(value: $record['admin_bio'] ?? ''); ?>">
                              View
                            </button>
                          </td>
                        <?php endif; ?>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>

                <div id="noRecordResults" class="text-center py-6 d-none">
                  <span class="material-symbols-outlined text-body-tertiary mb-2" style="font-size:2.5rem;">search_off</span>
                  <p class="fw-semibold mb-1">No Results Found</p>
                  <p class="text-body-secondary fs-sm mb-0">No record matches your search query.</p>
                </div>
              </div>
            <?php else: ?>
              <div class="text-center py-7">
                <span class="material-symbols-outlined text-body-tertiary mb-3" style="font-size:3rem;">inbox</span>
                <p class="fw-semibold mb-1">No Records Found</p>
                <p class="text-body-secondary fs-sm mb-0">There are no records available for this list.</p>
              </div>
            <?php endif; ?>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </section>

  <dialog class="ci-dialog" id="viewRecordDialog" aria-labelledby="viewRecordDialogTitle">
    <div class="ci-dialog__header">
      <div>
        <h5 class="fw-semibold mb-0" id="viewRecordDialogTitle">Record Details</h5>
        <small class="text-body-secondary" id="viewRecordDialogSubtitle"></small>
      </div>
      <button type="button" class="ci-dialog__close" data-action="close-dialog" data-target="viewRecordDialog" aria-label="Close"></button>
    </div>
    <div class="ci-dialog__body">
      <div class="ci-record-grid" id="viewRecordGrid"></div>
    </div>
    <div class="ci-dialog__footer">
      <button
        type="button"
        class="btn btn-outline-secondary rounded-pill px-4"
        data-action="close-dialog"
        data-target="viewRecordDialog">
        Close
      </button>
    </div>
  </dialog>

  <dialog class="ci-dialog" id="editStudentDialog" aria-labelledby="editStudentDialogTitle">
    <form method="POST" action="./?view=student">
      <div class="ci-dialog__header">
        <div>
          <h5 class="fw-semibold mb-0" id="editStudentDialogTitle">Edit Student Record</h5>
          <small class="text-body-secondary">Updates apply to details, configuration, and timestamp email references.</small>
        </div>
        <button
          type="button"
          class="ci-dialog__close"
          data-action="close-dialog"
          data-target="editStudentDialog"
          aria-label="Close"></button>
      </div>
      <div class="ci-dialog__body">
        <input type="hidden" name="edit_student_id" id="edit_student_id">

        <div class="row g-3">
          <div class="col-12 col-md-6">
            <label class="form-label fw-semibold fs-sm mb-1" for="edit_student_name">
              Full Name
              <span class="text-danger">*</span>
            </label>
            <input
              class="form-control"
              id="edit_student_name"
              name="edit_student_name"
              type="text"
              minlength="3"
              maxlength="255"
              pattern="^[a-zA-Z ]+$"
              title="Student Name must be 3-255 characters, containing only letters and spaces"
              required>
          </div>
          <div class="col-12 col-md-6">
            <label class="form-label fw-semibold fs-sm mb-1" for="edit_student_email">
              Email
              <span class="text-danger">*</span>
            </label>
            <input
              class="form-control"
              id="edit_student_email"
              name="edit_student_email"
              type="email"
              maxlength="255"
              pattern="^[a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{0,255}$"
              title="Please enter a valid email address up to 255 characters"
              required>
          </div>
          <div class="col-12 col-md-6">
            <label class="form-label fw-semibold fs-sm mb-1" for="edit_student_username">
              Username
              <span class="badge badge-sm px-2 py-1 ms-1 bg-primary-desat rounded-pill fs-xs">Optional</span>
            </label>
            <input
              class="form-control"
              id="edit_student_username"
              name="edit_student_username"
              type="text"
              placeholder="Enter a username..."
              maxlength="16"
              title="Username must be 3-16 characters containing at least one letter and one number">
          </div>
          <div class="col-12 col-md-6">
            <label class="form-label fw-semibold fs-sm mb-1" for="edit_student_batch_details">
              Batch
              <span class="text-danger">*</span>
            </label>
            <select class="form-select" id="edit_student_batch_details" name="edit_student_batch_details">
              <option value="" disabled selected>No Batch Selected</option>
              <?php foreach ($activeBatchList as $batch): ?>
                <option value="<?php echo escapeOutput(value: $batch); ?>"><?php echo escapeOutput(value: prettyPrintClassCode(code: $batch)); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-12 col-md-6">
            <label class="form-label fw-semibold fs-sm mb-1" for="edit_student_father_name">
              Father Name
              <span class="text-danger">*</span>
            </label>
            <input
              class="form-control"
              id="edit_student_father_name"
              name="edit_student_father_name"
              type="text"
              minlength="3"
              maxlength="255"
              pattern="^[a-zA-Z ]+$"
              title="Name must be 3-255 characters, containing only letters and spaces"
              required>
          </div>
          <div class="col-12 col-md-6">
            <label class="form-label fw-semibold fs-sm mb-1" for="edit_student_guardian_name">
              Guardian Name
              <span class="text-danger">*</span>
            </label>
            <input
              class="form-control"
              id="edit_student_guardian_name"
              name="edit_student_guardian_name"
              type="text"
              minlength="3"
              maxlength="255"
              pattern="^[a-zA-Z ]+$"
              title="Name must be 3-255 characters, containing only letters and spaces"
              required>
          </div>
          <div class="col-12">
            <label class="form-label fw-semibold fs-sm mb-1" for="edit_student_school_name">
              School Name
              <span class="text-danger">*</span>
            </label>
            <input
              class="form-control"
              id="edit_student_school_name"
              name="edit_student_school_name"
              type="text"
              minlength="1"
              maxlength="255"
              pattern="^[a-zA-Z0-9 .,'&\-()]{1,255}$"
              title="Institution name must be 1-255 characters, alphanumeric with common punctuation"
              required>
          </div>
          <div class="col-12">
            <label class="form-label fw-semibold fs-sm mb-1" for="edit_student_bio">
              Bio
              <span class="badge badge-sm px-2 py-1 ms-1 bg-primary-desat rounded-pill fs-xs">Optional</span>
            </label>
            <textarea class="form-control" id="edit_student_bio" name="edit_student_bio" rows="2" maxlength="255"></textarea>
          </div>
          <div class="col-12 col-md-6">
            <label class="form-label fw-semibold fs-sm mb-1" for="edit_student_malpractice_counter">
              Malpractice Counter
              <span class="text-danger">*</span>
            </label>
            <input
              class="form-control"
              id="edit_student_malpractice_counter"
              name="edit_student_malpractice_counter"
              type="number"
              min="0"
              max="<?= $retrieveMalpracticeThreshold ?? 3; ?>"
              step="1"
              required>
          </div>
        </div>

        <div class="row g-3 mt-2">
          <?php
            $studentToggles = ['edit_student_account_activation_status' => 'Account Activated', 'edit_student_has_opted_email_communication' => 'Email Communication',];
          ?>
          <?php foreach ($studentToggles as $toggleId => $toggleLabel): ?>
            <div class="col-12 col-md-6">
              <div class="border rounded-3 px-3 py-3 h-100">
                <input
                  class="form-check-input me-2"
                  type="checkbox"
                  id="<?php echo $toggleId; ?>"
                  name="<?php echo $toggleId; ?>">
                <label class="form-check-label fs-sm fw-semibold" for="<?php echo $toggleId; ?>"><?php echo $toggleLabel; ?></label>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="ci-dialog__footer">
        <button
          type="button"
          class="btn btn-outline-secondary rounded-pill px-4"
          data-action="close-dialog"
          data-target="editStudentDialog">
          Cancel
        </button>
        <input type="hidden" name="csrf_token" value="<?= escapeOutput(value: $csrfTokenValue); ?>">
        <button
          type="submit"
          name="editStudentRecord"
          class="btn btn-primary rounded-pill px-4">
          Save Changes
        </button>
      </div>
    </form>
  </dialog>

  <dialog class="ci-dialog" id="editFacultyDialog" aria-labelledby="editFacultyDialogTitle">
    <form method="POST" action="./?view=faculty">
      <div class="ci-dialog__header">
        <div>
          <h5 class="fw-semibold mb-0" id="editFacultyDialogTitle">Edit Faculty Record</h5>
          <small class="text-body-secondary">Updates apply to details, configuration, and timestamp email references.</small>
        </div>
        <button
          type="button"
          class="ci-dialog__close"
          data-action="close-dialog"
          data-target="editFacultyDialog"
          aria-label="Close"></button>
      </div>
      <div class="ci-dialog__body">
        <input type="hidden" name="edit_faculty_id" id="edit_faculty_id">

        <div class="row g-3">
          <div class="col-12 col-md-6">
            <label class="form-label fw-semibold fs-sm mb-1" for="edit_faculty_name">
              Full Name
              <span class="text-danger">*</span>
            </label>
            <input
              class="form-control"
              id="edit_faculty_name"
              name="edit_faculty_name"
              type="text"
              minlength="3"
              maxlength="255"
              pattern="^[a-zA-Z ]+$"
              title="Faculty Name must be 3-255 characters, containing only letters and spaces"
              required>
          </div>
          <div class="col-12 col-md-6">
            <label class="form-label fw-semibold fs-sm mb-1" for="edit_faculty_email">
              Email
              <span class="text-danger">*</span>
            </label>
            <input
              class="form-control"
              id="edit_faculty_email"
              name="edit_faculty_email"
              type="email"
              maxlength="255"
              pattern="^[a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{0,255}$"
              title="Please enter a valid email address up to 255 characters"
              required>
          </div>
          <div class="col-12 col-md-6">
            <label class="form-label fw-semibold fs-sm mb-1" for="edit_faculty_username">
              Username
              <span class="badge badge-sm px-2 py-1 ms-1 bg-primary-desat rounded-pill fs-xs">Optional</span>
            </label>
            <input
              class="form-control"
              id="edit_faculty_username"
              name="edit_faculty_username"
              type="text"
              maxlength="16"
              title="Username must be 3-16 characters containing at least one letter and one number"
              placeholder="Enter a username...">
          </div>
          <div class="col-12">
            <label class="form-label fw-semibold fs-sm mb-1" for="edit_faculty_bio">
              Bio
              <span class="badge badge-sm px-2 py-1 ms-1 bg-primary-desat rounded-pill fs-xs">Optional</span>
            </label>
            <textarea class="form-control" id="edit_faculty_bio" name="edit_faculty_bio" rows="2" maxlength="255"></textarea>
          </div>
        </div>

        <div class="row g-3 mt-2">
          <?php
            $facultyToggles = ['edit_faculty_account_activation_status' => 'Account Activated', 'edit_faculty_has_opted_email_communication' => 'Email Communication',];
          ?>
          <?php foreach ($facultyToggles as $toggleId => $toggleLabel): ?>
            <div class="col-12 col-md-6">
              <div class="border rounded-3 px-3 py-3 h-100">
                <input
                  class="form-check-input me-2"
                  type="checkbox"
                  id="<?php echo $toggleId; ?>"
                  name="<?php echo $toggleId; ?>">
                <label class="form-check-label fs-sm fw-semibold" for="<?php echo $toggleId; ?>"><?php echo $toggleLabel; ?></label>
              </div>
            </div>
          <?php endforeach; ?>

          <div class="col-12">
            <label class="form-label fw-semibold fs-sm mb-2">
              Assigned Batches & Subjects
              <span class="text-danger">*</span>
            </label>
            <?php
              $activeSubjectsRaw = retrieveActiveSubjectlist(db2: $db2);
              $activeSubjectsList = json_decode(json: $activeSubjectsRaw['value'] ?? '[]', associative: true) ?: [];
            ?>
            <?php if (!empty($activeBatchList) && !empty($activeSubjectsList)): ?>
              <div class="d-flex gap-2 mb-3">
                <label for="umPickerBatch" class="col">
                  <select class="form-select form-select-sm" id="umPickerBatch">
                    <option value="">Select batch...</option>
                    <?php foreach ($activeBatchList as $batchCode): ?>
                      <option value="<?php echo escapeOutput(value: $batchCode); ?>">
                        <?php echo escapeOutput(value: prettyPrintClassCode(code: $batchCode)); ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </label>
                <label for="umPickerSubject" class="col">
                  <select class="form-select form-select-sm" id="umPickerSubject">
                    <option value="">Select subject...</option>
                    <?php foreach ($activeSubjectsList as $subj): ?>
                      <option value="<?php echo escapeOutput(value: $subj); ?>"><?php echo escapeOutput(value: $subj); ?></option>
                    <?php endforeach; ?>
                  </select>
                </label>
                <button
                  type="button"
                  class="btn btn-sm btn-outline-primary"
                  data-action="add-um-pair">
                  Add
                </button>
              </div>
              <div id="umChipContainer" class="d-flex flex-wrap gap-2 border rounded-3 p-3" style="min-height:50px;"></div>
              <input type="hidden" name="edit_faculty_batch_subject_map" id="edit_faculty_batch_subject_map">
            <?php else: ?>
              <div class="text-body-secondary fs-sm border rounded-3 p-3">
                <span class="material-symbols-outlined align-middle" style="font-size:1rem;">info</span>
                No active batches or subjects available.
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
      <div class="ci-dialog__footer">
        <button
          type="button"
          class="btn btn-outline-secondary rounded-pill px-4"
          data-action="close-dialog"
          data-target="editFacultyDialog">
          Cancel
        </button>
        <input type="hidden" name="csrf_token" value="<?= escapeOutput(value: $csrfTokenValue); ?>">
        <button
          type="submit"
          name="editFacultyRecord"
          class="btn btn-primary rounded-pill px-4">
          Save Changes
        </button>
      </div>
    </form>
  </dialog>

  <dialog class="ci-dialog ci-dialog--sm" id="deleteStudentDialog" aria-labelledby="deleteStudentDialogTitle">
    <form method="POST" action="./?view=student">
      <div class="ci-dialog__header">
        <h5 class="fw-semibold mb-0" id="deleteStudentDialogTitle">Delete Student Record</h5>
        <button
          type="button"
          class="ci-dialog__close"
          data-action="close-dialog"
          data-target="deleteStudentDialog"
          aria-label="Close"></button>
      </div>
      <div class="ci-dialog__body">
        <p class="mb-1">Are you sure you want to delete the record for</p>
        <p class="fw-semibold mb-3" id="delete_student_name_display">-</p>
        <p class="text-danger fs-sm mb-0 d-flex align-items-start gap-1">
          <span class="material-symbols-outlined mt-1" style="font-size:1rem;">warning</span>
          This permanently removes the student account, device sessions, timestamps, attendance rows, queued email rows, and related error logs.
        </p>
        <input type="hidden" name="delete_student_id" id="delete_student_id">
      </div>
      <div class="ci-dialog__footer">
        <button
          type="button"
          class="btn btn-outline-secondary rounded-pill px-4"
          data-action="close-dialog"
          data-target="deleteStudentDialog">
          Cancel
        </button>
        <input type="hidden" name="csrf_token" value="<?= escapeOutput(value: $csrfTokenValue); ?>">
        <button
          type="submit"
          name="deleteStudentRecord"
          class="btn btn-danger rounded-pill px-4">
          Delete
        </button>
      </div>
    </form>
  </dialog>

  <dialog class="ci-dialog ci-dialog--sm" id="deleteFacultyDialog" aria-labelledby="deleteFacultyDialogTitle">
    <form method="POST" action="./?view=faculty">
      <div class="ci-dialog__header">
        <h5 class="fw-semibold mb-0" id="deleteFacultyDialogTitle">Delete Faculty Record</h5>
        <button
          type="button"
          class="ci-dialog__close"
          data-action="close-dialog"
          data-target="deleteFacultyDialog"
          aria-label="Close"></button>
      </div>
      <div class="ci-dialog__body">
        <p class="mb-1">Are you sure you want to delete the record for</p>
        <p class="fw-semibold mb-3" id="delete_faculty_name_display">-</p>
        <p class="text-danger fs-sm mb-0 d-flex align-items-start gap-1">
          <span class="material-symbols-outlined mt-1" style="font-size:1rem;">warning</span>
          This permanently removes the faculty account, device sessions, timestamps, queued email rows, and related error logs.
        </p>
        <input type="hidden" name="delete_faculty_id" id="delete_faculty_id">
      </div>
      <div class="ci-dialog__footer">
        <button
          type="button"
          class="btn btn-outline-secondary rounded-pill px-4"
          data-action="close-dialog"
          data-target="deleteFacultyDialog">
          Cancel
        </button>
        <input type="hidden" name="csrf_token" value="<?= escapeOutput(value: $csrfTokenValue); ?>">
        <button
          type="submit"
          name="deleteFacultyRecord"
          class="btn btn-danger rounded-pill px-4">
          Delete
        </button>
      </div>
    </form>
  </dialog>

  <script type="text/javascript" src="../library/js/utils.js" nonce="<?= escapeOutput(value: CSP_NONCE); ?>"></script>

  <script type="text/javascript" nonce="<?= escapeOutput(value: CSP_NONCE); ?>">
    const recordLabels = {
      student_id: 'Student ID',
      student_usercode: 'Student User Code',
      student_email: 'Student Email',
      student_username: 'Student Username',
      student_name: 'Student Name',
      student_father_name: 'Father Name',
      student_guardian_name: 'Guardian Name',
      student_batch_details: 'Batch Details',
      student_school_name: 'School Name',
      student_bio: 'Bio',
      student_account_activation_status: 'Account Activated',
      student_has_updated_username: 'Username Updated',
      student_has_updated_account_profile: 'Profile Updated',
      student_has_opted_email_communication: 'Email Communication',
      student_malpractice_counter: 'Malpractice Counter',
      student_account_creation_timestamp: 'Account Creation Timestamp',
      student_last_login_timestamp: 'Last Login Timestamp',
      student_last_OTP_request_timestamp: 'Last OTP Request Timestamp',
      student_last_email_request_timestamp: 'Last Email Request Timestamp',
      student_batch_updating_timestamp: 'Batch Updating Timestamp',
      student_profile_updating_timestamp: 'Profile Updating Timestamp',
      student_account_deactivation_timestamp: 'Account Deactivation Timestamp',
      faculty_id: 'Faculty ID',
      faculty_usercode: 'Faculty User Code',
      faculty_email: 'Faculty Email',
      faculty_username: 'Faculty Username',
      faculty_name: 'Faculty Name',
      faculty_bio: 'Bio',
      faculty_account_activation_status: 'Account Activated',
      faculty_batch_subject_map: 'Assigned Batches & Subjects',
      faculty_has_updated_username: 'Username Updated',
      faculty_has_updated_account_profile: 'Profile Updated',
      faculty_has_opted_email_communication: 'Email Communication',
      faculty_account_activation_timestamp: 'Account Activation Timestamp',
      faculty_account_creation_timestamp: 'Account Creation Timestamp',
      faculty_last_login_timestamp: 'Last Login Timestamp',
      faculty_last_OTP_request_timestamp: 'Last OTP Request Timestamp',
      faculty_last_email_request_timestamp: 'Last Email Request Timestamp',
      admin_id: 'Admin ID',
      admin_usercode: 'Admin User Code',
      admin_email: 'Admin Email',
      admin_username: 'Admin Username',
      admin_name: 'Admin Name',
      admin_bio: 'Bio',
    };

    const booleanRecordKeys = new Set([
      'student_account_activation_status',
      'student_has_updated_username',
      'student_has_updated_account_profile',
      'student_has_opted_email_communication',
      'faculty_account_activation_status',
      'faculty_has_updated_username',
      'faculty_has_updated_account_profile',
      'faculty_has_opted_email_communication'
    ]);

    const nullableRecordKeys = new Set([
      'student_username', 'student_bio',
      'faculty_username', 'faculty_bio',
      'admin_username', 'admin_bio',
    ]);

    const pairState = {create: [], edit: []};

    function setValue(id, value) {
      const element = document.getElementById(id);
      if (element) element.value = value ?? '';
    }

    function setChecked(id, value) {
      const element = document.getElementById(id);
      if (element) element.checked = String(value ?? '0') === '1';
    }

    function ensureSelectOption(selectId, value) {
      const select = document.getElementById(selectId);
      if (!select || !value) return;

      if (select instanceof HTMLSelectElement) {
        const hasOption = Array.from(select.options).some(function (option) {
          return option.value === String(value);
        });

        if (!hasOption) {
          const option = document.createElement('option');
          option.value = String(value);
          option.textContent = String(value) + ' (inactive)';
          select.appendChild(option);
        }
      }
    }

    function prettyPrintClassCode(code) {
      const parts = String(code || '').trim().split('-');

      if (parts.length < 2) return String(code || '');

      const cls = parts[0];
      const board = parts[1];
      const stream = parts[2];

      if (!stream || stream.toUpperCase() === 'NULL') {
        return `${cls} ${board}`;
      }

      return `${cls} ${board} (${stream})`;
    }

    function formatRecordValue(key, value) {
      if (value === null || value === undefined || value === '') {
        return nullableRecordKeys.has(key) ? null : '-';
      }

      if (booleanRecordKeys.has(key) && String(value) === '1') return 'Yes';
      if (booleanRecordKeys.has(key) && String(value) === '0') return 'No';

      if (key === 'student_bio' || key === 'faculty_bio' || key === 'admin_bio') {
        return value;
      }

      if (key === 'faculty_batch_subject_map') {
        try {
          const pairs = JSON.parse(value || '[]');
          if (!Array.isArray(pairs) || pairs.length === 0) return '-';

          return pairs
            .map(p => `${prettyPrintClassCode(p.batch)} — ${p.subject}`)
            .join(', ');
        } catch {
          return value;
        }
      }

      if (key === 'student_batch_details') {
        return prettyPrintClassCode(value);
      }

      return String(value);
    }

    function renderUmChips(mode) {
      const container = document.getElementById('umChipContainer');
      if (!container) return;
      container.innerHTML = '';
      pairState[mode].forEach((pair, idx) => {
        const chip = document.createElement('span');
        chip.className = 'badge bg-primary-subtle text-primary rounded-pill px-3 py-2 d-flex align-items-center gap-2';
        chip.innerHTML = `${prettyPrintClassCode(pair.batch)} — ${pair.subject}
        <button type="button" class="btn-close btn-close-sm" style="font-size:.6rem;" data-action="remove-um-pair" data-idx="${idx}"></button>`;
        container.appendChild(chip);
      });
      document.getElementById('edit_faculty_batch_subject_map').value = JSON.stringify(pairState[mode]);
    }

    document.addEventListener('click', function(e) {
      const actionBtn = e.target.closest('[data-action]');
      if (!actionBtn) return;

      const action = actionBtn.getAttribute('data-action');

      if (action === 'open-view-record-dialog') {
        const role = actionBtn.dataset.role || 'user';
        const ds = actionBtn.dataset;
        let record = {};

        if (role === 'student') {
          record = {
            student_id: ds.id,
            student_usercode: ds.usercode,
            student_email: ds.email,
            student_username: ds.username,
            student_name: ds.name,
            student_father_name: ds.fatherName,
            student_guardian_name: ds.guardianName,
            student_batch_details: ds.batchDetails,
            student_school_name: ds.schoolName,
            student_bio: ds.bio,
            student_account_activation_status: ds.activationStatus,
            student_has_updated_username: ds.updatedUsername,
            student_has_updated_account_profile: ds.updatedProfile,
            student_has_opted_email_communication: ds.optedEmail,
            student_malpractice_counter: ds.malpracticeCounter,
            student_account_creation_timestamp: ds.tsCreation,
            student_last_login_timestamp: ds.tsLogin,
            student_last_OTP_request_timestamp: ds.tsOtp,
            student_last_email_request_timestamp: ds.tsEmail,
            student_batch_updating_timestamp: ds.tsBatch,
            student_profile_updating_timestamp: ds.tsProfile,
            student_account_deactivation_timestamp: ds.tsDeactivation
          };
        } else if (role === 'faculty') {
          record = {
            faculty_id: ds.id,
            faculty_usercode: ds.usercode,
            faculty_email: ds.email,
            faculty_username: ds.username,
            faculty_name: ds.name,
            faculty_bio: ds.bio,
            faculty_account_activation_status: ds.activationStatus,
            faculty_batch_subject_map: ds.batches,
            faculty_has_updated_username: ds.updatedUsername,
            faculty_has_updated_account_profile: ds.updatedProfile,
            faculty_has_opted_email_communication: ds.optedEmail,
            faculty_account_activation_timestamp: ds.tsActivation,
            faculty_account_creation_timestamp: ds.tsCreation,
            faculty_last_login_timestamp: ds.tsLogin,
            faculty_last_OTP_request_timestamp: ds.tsOtp,
            faculty_last_email_request_timestamp: ds.tsEmail
          };
        } else if (role === 'admin') {
          record = {
            admin_id: ds.id,
            admin_usercode: ds.usercode,
            admin_email: ds.email,
            admin_username: ds.username,
            admin_name: ds.name,
            admin_bio: ds.bio
          };
        }

        const grid = document.getElementById('viewRecordGrid');
        const title = document.getElementById('viewRecordDialogTitle');
        const subtitle = document.getElementById('viewRecordDialogSubtitle');
        const name = record[role + '_name'] || record[role + '_username'] || record[role + '_usercode'] || 'Record Details';
        const email = record[role + '_email'] || '';

        title.textContent = name;
        subtitle.textContent = email;
        grid.innerHTML = '';

        Object.keys(record).forEach(function (key) {
          const field = document.createElement('div');
          field.className = 'ci-record-field';

          const label = document.createElement('div');
          label.className = 'ci-record-field__label';
          label.textContent = recordLabels[key] || key.replaceAll('_', ' ');

          const value = document.createElement('div');
          value.className = 'ci-record-field__value';

          const displayValue = formatRecordValue(key, record[key]);

          if (displayValue === null) {
            value.innerHTML = '<span class="text-body-secondary fst-italic">Not Set</span>';
          } else {
            value.textContent = displayValue;
          }

          field.append(label, value);
          grid.appendChild(field);
        });

        if (typeof openDialog === 'function') openDialog('viewRecordDialog');
        return;
      }

      if (action === 'open-edit-student-dialog') {
        const { id, name, email, username, fatherName, guardianName, batchDetails, schoolName, bio, malpracticeCounter, activationStatus, optedEmail } = actionBtn.dataset;

        setValue('edit_student_id', id);
        setValue('edit_student_name', name);
        setValue('edit_student_email', email);
        setValue('edit_student_username', username);
        setValue('edit_student_father_name', fatherName);
        setValue('edit_student_guardian_name', guardianName);
        ensureSelectOption('edit_student_batch_details', batchDetails);
        setValue('edit_student_batch_details', batchDetails);
        setValue('edit_student_school_name', schoolName);
        setValue('edit_student_bio', bio);
        setValue('edit_student_malpractice_counter', malpracticeCounter);
        setChecked('edit_student_account_activation_status', activationStatus);
        setChecked('edit_student_has_opted_email_communication', optedEmail);

        if (typeof openDialog === 'function') openDialog('editStudentDialog');
        return;
      }

      if (action === 'open-edit-faculty-dialog') {
        const { id, name, email, username, bio, activationStatus, optedEmail, batches } = actionBtn.dataset;

        setValue('edit_faculty_id', id);
        setValue('edit_faculty_name', name);
        setValue('edit_faculty_email', email);
        setValue('edit_faculty_username', username);
        setValue('edit_faculty_bio', bio);
        setChecked('edit_faculty_account_activation_status', activationStatus);
        setChecked('edit_faculty_has_opted_email_communication', optedEmail);

        pairState.edit = JSON.parse(batches || '[]');
        renderUmChips('edit');

        if (typeof openDialog === 'function') openDialog('editFacultyDialog');
        return;
      }

      if (action === 'open-delete-student-dialog') {
        setValue('delete_student_id', actionBtn.dataset.id);
        document.getElementById('delete_student_name_display').textContent = (actionBtn.dataset.name || 'this student') + '?';
        if (typeof openDialog === 'function') openDialog('deleteStudentDialog');
        return;
      }

      if (action === 'open-delete-faculty-dialog') {
        setValue('delete_faculty_id', actionBtn.dataset.id);
        document.getElementById('delete_faculty_name_display').textContent = (actionBtn.dataset.name || 'this faculty member') + '?';
        if (typeof openDialog === 'function') openDialog('deleteFacultyDialog');
        return;
      }

      if (action === 'add-um-pair') {
        const batchSel = document.getElementById('umPickerBatch');
        const subjSel = document.getElementById('umPickerSubject');
        const batch = batchSel.value, subject = subjSel.value;
        if (!batch || !subject) return;
        const exists = pairState.edit.some(p => p.batch === batch && p.subject === subject);
        if (exists) return;
        pairState.edit.push({batch, subject});
        renderUmChips('edit');
        batchSel.value = '';
        subjSel.value = '';
        return;
      }

      if (action === 'remove-um-pair') {
        const idx = parseInt(actionBtn.getAttribute('data-idx'), 10);
        pairState.edit.splice(idx, 1);
        renderUmChips('edit');
        return;
      }

      if (action === 'close-dialog') {
        const target = actionBtn.getAttribute('data-target');
        if (typeof closeDialog === 'function') {
          closeDialog(target);
        } else {
          const dialog = document.getElementById(target);
          if (dialog instanceof HTMLDialogElement) dialog.close();
        }
      }
    });

    if (typeof initLiveSearch === 'function') {
      initLiveSearch({
        inputId: 'recordSearchInput',
        tableBodyId: 'recordTableBody',
        noResultsId: 'noRecordResults',
        badgeId: 'recordCountBadge',
        total: <?php echo count(value: $fetchedRecords); ?>,
        searchAttrs: ['searchName', 'searchEmail', 'searchUsercode'],
      });
    }
  </script>

<?php require_once __DIR__ . '/../components/accounts/footer.php'; ?>