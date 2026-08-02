<?php // Bootstrapper + Page Worker Integration
  require __DIR__ . '/../bootstrap.php';

  $bootstrapData = bootstrapAccounts(
    options: [
      'require_login' => true,
      'required_roles' => ['admin'] // Admin only
    ]
  );

  extract(array: $bootstrapData);

  require __DIR__ . '/../functions/workers/enquiryManager.php';
?>

<?php // Backend for Enquiry Manager
  $enquirySchemas = [
    'student_institute' => ['student_name', 'guardian_name', 'batch_details', 'subjects_interested', 'student_address', 'student_mobile_number'],
    'student_tuition'   => ['student_name', 'guardian_name', 'batch_details', 'subjects_interested', 'preferred_timing_slots', 'tuition_fee_range', 'teacher_gender_preference', 'student_address', 'student_mobile_number'],
    'faculty_institute' => ['faculty_name', 'faculty_last_qualification', 'faculty_experience', 'classes_interested', 'subjects_interested', 'preferred_timing_slots', 'minimum_tuition_fee', 'teacher_gender'],
    'faculty_tuition'   => ['faculty_name', 'faculty_last_qualification', 'faculty_experience', 'classes_interested', 'subjects_interested', 'preferred_timing_slots', 'minimum_tuition_fee', 'teacher_gender']
  ];

  if (isset($_POST['submitEnquiryBtn'])) {
    $type           = normalizeInput(value: $_POST['enquiry_type'] ?? '');
    $category       = normalizeInput(value: $_POST['enquiry_category'] ?? '');
    $csrfTokenValue = isset($_POST['csrf_token']) ? normalizeInput(value: $_POST['csrf_token']) : null;

    $enquiryRateLimitKey = 'enquiry_submission';
    $enquiryRateLimitIdentity = buildRequestRateLimitIdentity(extra: $enquiryRateLimitKey);

    if (validateCSRFToken(token: $csrfTokenValue)) { // CSRF Validation
      unsetCsrfToken(token: $csrfTokenValue);

      $enquiryRateLimitStatus = getDatabaseRateLimitStatus(db2: $db2, actionKey: $enquiryRateLimitKey, identityHash: $enquiryRateLimitIdentity, windowSeconds: 3600, blockSeconds: 1800);

      if (($enquiryRateLimitStatus['limited'] ?? false) === true) {
        $retryAfter = max(1, (int)($enquiryRateLimitStatus['retry_after'] ?? 0));
        $retryAfterMinutes = max(1, (int)ceil(num: $retryAfter / 60));

        setToast(message: 'Too many enquiry requests. Please wait about ' . $retryAfterMinutes . ' minutes before trying again.', type: 'danger');
      }
      else {
        $schemaKey = $type . '_' . $category;
        $allowedKeys = $enquirySchemas[$schemaKey] ?? [];

        if (empty($allowedKeys)) {
          registerDatabaseRateLimitFailure(db2: $db2, actionKey: $enquiryRateLimitKey, identityHash: $enquiryRateLimitIdentity, windowSeconds: 3600, blockSeconds: 1800);
          setToast(message: 'Invalid enquiry type/category.', type: 'danger');
        }
        else {
          $data = [];
          foreach ($allowedKeys as $key) {
            $data[$key] = normalizeInput(value: $_POST[$key] ?? ''); // Explicitly truncating first 255 characters of each field.
          }

          $isValidEnquiry = true;

          if (isset($data['student_mobile_number']) && !validateMobileNumber(number: $data['student_mobile_number'])) {
            setToast(message: 'Enter a valid 10-digit Indian mobile number.', type: 'danger');
            $isValidEnquiry = false;
          }
          if (isset($data['faculty_experience']) && !validateNonZeroInteger(value: $data['faculty_experience'])) {
            setToast(message: 'Invalid Experience Duration.', type: 'danger');
            $isValidEnquiry = false;
          }
          if (isset($data['minimum_tuition_fee']) && !validateNonZeroInteger(value: $data['minimum_tuition_fee'])) {
            setToast(message: 'Minimum fee cannot be zero.', type: 'danger');
            $isValidEnquiry = false;
          }

          if ($isValidEnquiry) {
            $meta = json_encode(value: $data, flags: JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if (validateHigherCappedRequiredText(text: $meta, max: 5000)) {
              registerDatabaseRateLimitFailure(db2: $db2, actionKey: $enquiryRateLimitKey, identityHash: $enquiryRateLimitIdentity, windowSeconds: 3600, blockSeconds: 1800);
              setToast(message: 'Enquiry data exceeds the maximum allowed size.', type: 'danger');
            }
            else {
              submitEnquiryRecord(
                db1: $db1,
                db2: $db2,
                type: $type,
                category: $category,
                meta: $meta
              );
              clearDatabaseRateLimit(db2: $db2, actionKey: $enquiryRateLimitKey, identityHash: $enquiryRateLimitIdentity);
            }
          }
          else {
            registerDatabaseRateLimitFailure(db2: $db2, actionKey: $enquiryRateLimitKey, identityHash: $enquiryRateLimitIdentity, windowSeconds: 3600, blockSeconds: 1800);
          }
        }
      }
    }
    else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
    redirectTo(url: './');
  }

  if (isset($_POST['editEnquiryBtn'])) {
    $editId = (int)($_POST['edit_enquiry_id'] ?? 0);
    $editType = normalizeInput(value: $_POST['edit_enquiry_type'] ?? '');
    $editCat = normalizeInput(value: $_POST['edit_enquiry_category'] ?? '');
    $csrfTokenValue = isset($_POST['csrf_token']) ? normalizeInput(value: $_POST['csrf_token']) : null;

    if (validateCSRFToken(token: $csrfTokenValue)) { // CSRF Validation
      unsetCsrfToken(token: $csrfTokenValue);
      $schemaKey = $editType . '_' . $editCat;
      $allowedKeys = $enquirySchemas[$schemaKey] ?? [];

      if (empty($allowedKeys)) {
        setToast(message: 'Invalid enquiry type/category.', type: 'danger');
      }
      else {
        $data = [];
        foreach ($allowedKeys as $key) {
          $data[$key] = normalizeInput(value: $_POST[$key] ?? ''); // Explicitly truncating first 255 characters of each field.
        }

        $meta = json_encode(value: $data, flags: JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if (validateHigherCappedRequiredText(text: $meta, max: 5000)) {
          setToast(message: 'Enquiry data exceeds the maximum allowed size.', type: 'danger');
        }
        else {
          updateEnquiryRecord(
            db1: $db1,
            db2: $db2,
            editId: $editId,
            editType: $editType,
            editCat: $editCat,
            meta: $meta
          );
        }
      }
    }
    else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
    redirectTo(url: './');
  }

  if (isset($_POST['toggleReviewedBtn'])) {
    $toggleId = (int)($_POST['toggle_enquiry_id'] ?? 0);
    $newStatus = (int)($_POST['toggle_status'] ?? 0);
    $csrfTokenValue = isset($_POST['csrf_token']) ? normalizeInput(value: $_POST['csrf_token']) : null;

    if (validateCSRFToken(token: $csrfTokenValue)) {
      unsetCsrfToken(token: $csrfTokenValue);
      toggleEnquiryReviewedStatus(db1: $db1, db2: $db2, toggleId: $toggleId, newStatus: $newStatus);
    }
    else setToast(message: 'Page reload detected. Please avoid reloading.', type: 'danger');
    redirectTo(url: './');
  }

  if (isset($_POST['deleteEnquiryBtn'])) {
    $deleteId = (int)($_POST['delete_enquiry_id'] ?? 0);
    $csrfTokenValue = isset($_POST['csrf_token']) ? normalizeInput(value: $_POST['csrf_token']) : null;

    if (validateCSRFToken(token: $csrfTokenValue)) {
      unsetCsrfToken(token: $csrfTokenValue);
      deleteEnquiryRecord(db1: $db1, db2: $db2, deleteId: $deleteId);
    }
    else setToast(message: 'Page reload detected. Please avoid reloading.', type: 'danger');
    redirectTo(url: './');
  }

  $enquiryRecords = fetchEnquiryRecords(db1: $db1, db2: $db2);
  $csrfTokenValue = generateCsrfToken();
?>

<?php
  $page_title = "Enquiry Manager | Career Institute";
  require_once '../components/accounts/header.php';

  $breadcrumb_url_1 = '../dashboard/';
  $breadcrumb_title_1 = 'Dashboard';
  $breadcrumb_url_active = './';
  $breadcrumb_title_active = 'Enquiry Manager';
  require_once '../components/breadcrumb.php';
?>

<section class="flex-grow-1 justify-content-start">
  <div class="container-xxl d-flex flex-column">
    <div class="row gx-0 align-items-start justify-content-center">
      <div class="col-12 px-8 py-8">

        <div class="row mb-5">
          <div class="col-12">
            <h2 class="fw-bold mb-1">Enquiry Manager</h2>
            <p class="text-body-secondary mb-0">Submit new enquiries and manage existing records.</p>
          </div>
        </div>

        <div class="row g-4 align-items-start">

          <!-- LEFT PANEL: ENQUIRY FORM -->
          <div class="col-12 col-lg-5 col-xl-4">
            <form class="d-flex flex-column gap-4" method="POST" action="./">
              <div class="card border shadow-lg">
                <div class="card-header py-3">
                  <h4 class="mb-0 fw-semibold">Enquiry Type</h4>
                  <small class="text-body-secondary">Select role and category first</small>
                </div>
                <div class="card-body p-4 d-flex flex-column gap-3">
                  <div class="form-floating">
                    <select class="form-select" name="enquiry_type" id="enquiryType" required>
                      <option value="" selected disabled>Choose Role</option>
                      <option value="student">Student</option>
                      <option value="faculty">Faculty</option>
                    </select>
                    <label class="form-label" for="enquiryType">
                      Role
                      <span class="text-danger">*</span>
                    </label>
                  </div>
                  <div class="form-floating">
                    <select class="form-select" name="enquiry_category" id="enquiryCategory" required>
                      <option value="" selected disabled>Choose Category</option>
                      <option value="institute">Institute</option>
                      <option value="tuition">Home Tuition</option>
                    </select>
                    <label class="form-label" for="enquiryCategory">
                      Category
                      <span class="text-danger">*</span>
                    </label>
                  </div>
                </div>
              </div>

              <div class="card border shadow-lg d-none" id="enquiryFieldsCard">
                <div class="card-header py-3">
                  <h4 class="mb-0 fw-semibold" id="enquiryFieldsTitle">Details</h4>
                  <small class="text-body-secondary">Fill in the enquiry information</small>
                </div>
                <div class="card-body p-4">

                  <!-- STUDENT + INSTITUTE -->
                  <div id="student-institute" class="d-none">
                    <div class="mb-3">
                      <div class="form-floating">
                        <input
                          type="text"
                          class="form-control"
                          id="studentNameInput"
                          name="student_name"
                          placeholder="Student Full Name"
                          autocomplete="name"
                          minlength="3"
                          maxlength="255"
                          pattern="^[a-zA-Z ]+$"
                          title="Name must be 3-255 characters, containing only letters and spaces"
                          required>
                        <label class="form-label" for="studentNameInput">
                          Student Full Name
                          <span class="text-danger">*</span>
                        </label>
                      </div>
                      <div class="form-text fs-xs">Enter the student's full name.</div>
                    </div>
                    <div class="mb-3">
                      <div class="form-floating">
                        <input
                          type="text"
                          class="form-control"
                          id="guardianNameInput"
                          name="guardian_name"
                          placeholder="Guardian Full Name"
                          autocomplete="name"
                          minlength="3"
                          maxlength="255"
                          pattern="^[a-zA-Z ]+$"
                          title="Name must be 3-255 characters, containing only letters and spaces"
                          required>
                        <label class="form-label" for="guardianNameInput">
                          Guardian Full Name
                          <span class="text-danger">*</span>
                        </label>
                      </div>
                      <div class="form-text fs-xs">Enter the guardian's full name.</div>
                    </div>
                    <div class="mb-3">
                      <div class="form-floating">
                        <input
                          type="text"
                          class="form-control"
                          id="batchDetailsInput"
                          name="batch_details"
                          placeholder="Batch (e.g., Grade 5 CBSE)"
                          minlength="1"
                          maxlength="255"
                          pattern="^[a-zA-Z0-9 \-:,.&()'!#/?+]{0,255}$"
                          title="Batch Details must be up to 255 characters"
                          required>
                        <label class="form-label" for="batchDetailsInput">
                          Batch (e.g., Grade 5 CBSE)
                          <span class="text-danger">*</span>
                        </label>
                      </div>
                      <div class="form-text fs-xs">Enter the student's batch details.</div>
                    </div>
                    <div class="mb-3">
                      <div class="form-floating">
                        <input
                          type="text"
                          class="form-control"
                          id="subjectsInterestedInput"
                          name="subjects_interested"
                          placeholder="Subjects (e.g., Maths, Science)"
                          minlength="1"
                          maxlength="255"
                          pattern="^[a-zA-Z0-9 \-:,.&()'!#/?+]{0,255}$"
                          title="Interested Subjects must be up to 255 characters"
                          required>
                        <label class="form-label" for="subjectsInterestedInput">
                          Subjects (e.g., Maths, Science)
                          <span class="text-danger">*</span>
                        </label>
                      </div>
                      <div class="form-text fs-xs">Subjects of interest.</div>
                    </div>
                    <div class="mb-3">
                      <div class="form-floating">
                        <input
                          type="text"
                          class="form-control"
                          id="studentAddressInput"
                          name="student_address"
                          placeholder="Student Address"
                          autocomplete="street-address"
                          minlength="1"
                          maxlength="255"
                          pattern="^[a-zA-Z0-9 \-:,.&()'!#/?+]{0,255}$"
                          title="Street Address must be up to 255 characters"
                          required>
                        <label class="form-label" for="studentAddressInput">
                          Student Address
                          <span class="text-danger">*</span>
                        </label>
                      </div>
                      <div class="form-text fs-xs">Full residential address.</div>
                    </div>
                    <div class="mb-0">
                      <div class="form-floating">
                        <input
                          type="tel"
                          class="form-control"
                          id="studentMobileNumberInput"
                          name="student_mobile_number"
                          placeholder="Mobile Number"
                          inputmode="numeric"
                          minlength="10"
                          maxlength="10"
                          pattern="^[6-9]\d{9}$"
                          title="Must be a 10-digit Indian mobile number starting with 6, 7, 8, or 9"
                          autocomplete="tel"
                          required>
                        <label class="form-label" for="studentMobileNumberInput">
                          Mobile Number
                          <span class="text-danger">*</span>
                        </label>
                      </div>
                      <div class="form-text fs-xs">10-digit contact number.</div>
                    </div>
                  </div>

                  <!-- STUDENT + TUITION -->
                  <div id="student-tuition" class="d-none">
                    <div class="mb-3">
                      <div class="form-floating">
                        <input
                          type="text"
                          class="form-control"
                          id="tuitionStudentNameInput"
                          name="student_name"
                          placeholder="Student Full Name"
                          autocomplete="name"
                          minlength="3"
                          maxlength="255"
                          pattern="^[a-zA-Z ]+$"
                          title="Name must be 3-255 characters, containing only letters and spaces"
                          required>
                        <label class="form-label" for="tuitionStudentNameInput">
                          Student Full Name
                          <span class="text-danger">*</span>
                        </label>
                      </div>
                      <div class="form-text fs-xs">Enter the student's full name.</div>
                    </div>
                    <div class="mb-3">
                      <div class="form-floating">
                        <input
                          type="text"
                          class="form-control"
                          id="tuitionGuardianNameInput"
                          name="guardian_name"
                          placeholder="Guardian Full Name"
                          autocomplete="name"
                          minlength="3"
                          maxlength="255"
                          pattern="^[a-zA-Z ]+$"
                          title="Name must be 3-255 characters, containing only letters and spaces"
                          required>
                        <label class="form-label" for="tuitionGuardianNameInput">
                          Guardian Full Name
                          <span class="text-danger">*</span>
                        </label>
                      </div>
                      <div class="form-text fs-xs">Enter the guardian's full name.</div>
                    </div>
                    <div class="mb-3">
                      <div class="form-floating">
                        <input
                          type="text"
                          class="form-control"
                          id="tuitionBatchDetailsInput"
                          name="batch_details"
                          placeholder="Batch (e.g., Grade 5 CBSE)"
                          minlength="1"
                          maxlength="255"
                          pattern="^[a-zA-Z0-9 \-:,.&()'!#/?+]{0,255}$"
                          title="Batch Details must be up to 255 characters"
                          required>
                        <label class="form-label" for="tuitionBatchDetailsInput">
                          Batch (e.g., Grade 5 CBSE)
                          <span class="text-danger">*</span>
                        </label>
                      </div>
                      <div class="form-text fs-xs">Enter the student's batch details.</div>
                    </div>
                    <div class="mb-3">
                      <div class="form-floating">
                        <input
                          type="text"
                          class="form-control"
                          id="tuitionSubjectsInterestedInput"
                          name="subjects_interested"
                          placeholder="Subjects (e.g., Maths, Science)"
                          minlength="1"
                          maxlength="255"
                          pattern="^[a-zA-Z0-9 \-:,.&()'!#/?+]{0,255}$"
                          title="Interested Subjects must be up to 255 characters"
                          required>
                        <label class="form-label" for="tuitionSubjectsInterestedInput">
                          Subjects (e.g., Maths, Science)
                          <span class="text-danger">*</span>
                        </label>
                      </div>
                      <div class="form-text fs-xs">Subjects of interest.</div>
                    </div>
                    <div class="mb-3">
                      <div class="form-floating">
                        <input
                          type="text"
                          class="form-control"
                          id="tuitionPreferredTimingSlotsInput"
                          name="preferred_timing_slots"
                          placeholder="Time Slots (e.g., 6–8 p.m.)"
                          minlength="1"
                          maxlength="255"
                          pattern="^[a-zA-Z0-9 \-:,.&()'!#/?+]{0,255}$"
                          title="Time Slots must be up to 255 characters"
                          required>
                        <label class="form-label" for="tuitionPreferredTimingSlotsInput">
                          Time Slots (e.g., 6–8 p.m.)
                          <span class="text-danger">*</span>
                        </label>
                      </div>
                      <div class="form-text fs-xs">Preferred tuition time slots.</div>
                    </div>
                    <div class="mb-3">
                      <div class="form-floating">
                        <input
                          type="text"
                          class="form-control"
                          id="tuitionFeeRangeInput"
                          name="tuition_fee_range"
                          minlength="1"
                          maxlength="255"
                          pattern="^[a-zA-Z0-9 \-:,.&()'!#/?+]{1,255}$"
                          title="Upto 255 characters long. Only alphanumeric and basic punctuation allowed."
                          placeholder="Fee Range (e.g.,₹3,000–₹10,000)"
                          required>
                        <label class="form-label" for="tuitionFeeRangeInput">
                          Fee Range (e.g.,₹3,000–₹10,000)
                          <span class="text-danger">*</span>
                        </label>
                      </div>
                      <div class="form-text fs-xs">Preferred tuition fee range.</div>
                    </div>
                    <div class="mb-3">
                      <div class="form-floating">
                        <input
                          type="text"
                          class="form-control"
                          id="tuitionTeacherGenderPreferenceInput"
                          name="teacher_gender_preference"
                          placeholder="Teacher Gender Preference"
                          minlength="1"
                          maxlength="255"
                          pattern="^[a-zA-Z0-9 \-:,.&()'!#/?+]{1,255}$"
                          title="Gender Preference must be between 1 and 255 characters"
                          required>
                        <label class="form-label" for="tuitionTeacherGenderPreferenceInput">
                          Teacher Gender Preference
                          <span class="text-danger">*</span>
                        </label>
                      </div>
                      <div class="form-text fs-xs">Preferred teacher gender.</div>
                    </div>
                    <div class="mb-3">
                      <div class="form-floating">
                        <input
                          type="text"
                          class="form-control"
                          id="tuitionStudentAddressInput"
                          name="student_address"
                          placeholder="Student Address"
                          autocomplete="street-address"
                          minlength="1"
                          maxlength="255"
                          pattern="^[a-zA-Z0-9 \-:,.&()'!#/?+]{1,255}$"
                          title="Street Address must be between 1 and 255 characters"
                          required>
                        <label class="form-label" for="tuitionStudentAddressInput">
                          Student Address
                          <span class="text-danger">*</span>
                        </label>
                      </div>
                      <div class="form-text fs-xs">Full residential address.</div>
                    </div>
                    <div class="mb-0">
                      <div class="form-floating">
                        <input
                          type="tel"
                          class="form-control"
                          id="tuitionStudentMobileNumberInput"
                          name="student_mobile_number"
                          placeholder="Mobile Number"
                          inputmode="numeric"
                          minlength="10"
                          maxlength="10"
                          pattern="^[6-9]\d{9}$"
                          title="Must be a 10-digit Indian mobile number starting with 6, 7, 8, or 9"
                          autocomplete="tel"
                          required>
                        <label class="form-label" for="tuitionStudentMobileNumberInput">
                          Mobile Number
                          <span class="text-danger">*</span>
                        </label>
                      </div>
                      <div class="form-text fs-xs">10-digit contact number.</div>
                    </div>
                  </div>

                  <!-- FACULTY + INSTITUTE -->
                  <div id="faculty-institute" class="d-none">
                    <div class="mb-3">
                      <div class="form-floating">
                        <input
                          type="text"
                          class="form-control"
                          id="facultyNameInput"
                          name="faculty_name"
                          placeholder="Faculty Full Name"
                          autocomplete="name"
                          minlength="3"
                          maxlength="255"
                          pattern="^[a-zA-Z ]+$"
                          title="Name must be 3-255 characters, containing only letters and spaces"
                          required>
                        <label class="form-label" for="facultyNameInput">
                          Faculty Full Name
                          <span class="text-danger">*</span>
                        </label>
                      </div>
                      <div class="form-text fs-xs">Enter the faculty member's full name.</div>
                    </div>
                    <div class="mb-3">
                      <div class="form-floating">
                        <input
                          type="text"
                          class="form-control"
                          id="facultyLastQualificationInput"
                          name="faculty_last_qualification"
                          placeholder="Highest Qualification"
                          minlength="1"
                          maxlength="255"
                          pattern="^[a-zA-Z0-9 \-:,.&()'!#/?+]{1,255}$"
                          title="Last Qualification must be between 1 and 255 characters"
                          required>
                        <label class="form-label" for="facultyLastQualificationInput">
                          Highest Qualification
                          <span class="text-danger">*</span>
                        </label>
                      </div>
                      <div class="form-text fs-xs">Faculty member's highest qualification.</div>
                    </div>
                    <div class="mb-3">
                      <div class="form-floating">
                        <input
                          type="number"
                          class="form-control"
                          id="facultyExperienceInput"
                          name="faculty_experience"
                          placeholder="Experience (Years)"
                          min="1"
                          title="Faculty Experience must be an integer greater than zero"
                          required>
                        <label class="form-label" for="facultyExperienceInput">
                          Experience (Years)
                          <span class="text-danger">*</span>
                        </label>
                      </div>
                      <div class="form-text fs-xs">Teaching experience in years.</div>
                    </div>
                    <div class="mb-3">
                      <div class="form-floating">
                        <input
                          type="text"
                          class="form-control"
                          id="facultyClassesInterestedInput"
                          name="classes_interested"
                          placeholder="Classes (e.g., Grade 6–8)"
                          minlength="1"
                          maxlength="255"
                          pattern="^[a-zA-Z0-9 \-:,.&()'!#/?+]{1,255}$"
                          title="Classes Interested must be between 1 and 255 characters"
                          required>
                        <label class="form-label" for="facultyClassesInterestedInput">
                          Classes (e.g., Grade 6–8)
                          <span class="text-danger">*</span>
                        </label>
                      </div>
                      <div class="form-text fs-xs">Classes the faculty wishes to teach.</div>
                    </div>
                    <div class="mb-3">
                      <div class="form-floating">
                        <input
                          type="text"
                          class="form-control"
                          id="facultySubjectsInterestedInput"
                          name="subjects_interested"
                          placeholder="Subjects (e.g., Maths, Science)"
                          minlength="1"
                          maxlength="255"
                          pattern="^[a-zA-Z0-9 \-:,.&()'!#/?+]{1,255}$"
                          title="Interested Subjects must be between 1 and 255 characters"
                          required>
                        <label class="form-label" for="facultySubjectsInterestedInput">
                          Subjects (e.g., Maths, Science)
                          <span class="text-danger">*</span>
                        </label>
                      </div>
                      <div class="form-text fs-xs">Subjects the faculty wishes to teach.</div>
                    </div>
                    <div class="mb-3">
                      <div class="form-floating">
                        <input
                          type="text"
                          class="form-control"
                          id="facultyPreferredTimingSlotsInput"
                          name="preferred_timing_slots"
                          placeholder="Time Slots (e.g., 6–8 p.m.)"
                          minlength="1"
                          maxlength="255"
                          pattern="^[a-zA-Z0-9 \-:,.&()'!#/?+]{1,255}$"
                          title="Time Slots must be between 1 and 255 characters"
                          required>
                        <label class="form-label" for="facultyPreferredTimingSlotsInput">
                          Time Slots (e.g., 6–8 p.m.)
                          <span class="text-danger">*</span>
                        </label>
                      </div>
                      <div class="form-text fs-xs">Preferred teaching time slots.</div>
                    </div>
                    <div class="mb-3">
                      <div class="form-floating">
                        <input
                          type="number"
                          class="form-control"
                          id="facultyMinimumTuitionFeeInput"
                          name="minimum_tuition_fee"
                          placeholder="Minimum Fee (₹)"
                          min="1"
                          title="Minimum Tuition Fee must be an integer greater than zero"
                          required>
                        <label class="form-label" for="facultyMinimumTuitionFeeInput">
                          Minimum Fee (₹)
                          <span class="text-danger">*</span>
                        </label>
                      </div>
                      <div class="form-text fs-xs">Minimum tuition fee expected.</div>
                    </div>
                    <div class="mb-0">
                      <div class="form-floating">
                        <input
                          type="text"
                          class="form-control"
                          id="facultyTeacherGenderInput"
                          name="teacher_gender"
                          placeholder="Gender (e.g., Male, Female)"
                          required>
                        <label class="form-label" for="facultyTeacherGenderInput">
                          Gender (e.g., Male, Female)
                          <span class="text-danger">*</span>
                        </label>
                      </div>
                      <div class="form-text fs-xs">Faculty member's gender.</div>
                    </div>
                  </div>

                  <!-- FACULTY + TUITION -->
                  <div id="faculty-tuition" class="d-none">
                    <div class="mb-3">
                      <div class="form-floating">
                        <input
                          type="text"
                          class="form-control"
                          id="facultyTuitionNameInput"
                          name="faculty_name"
                          placeholder="Faculty Full Name"
                          autocomplete="name"
                          minlength="3"
                          maxlength="255"
                          pattern="^[a-zA-Z ]+$"
                          title="Name must be 3-255 characters, containing only letters and spaces"
                          required>
                        <label class="form-label" for="facultyTuitionNameInput">
                          Faculty Full Name
                          <span class="text-danger">*</span>
                        </label>
                      </div>
                      <div class="form-text fs-xs">Enter the faculty member's full name.</div>
                    </div>
                    <div class="mb-3">
                      <div class="form-floating">
                        <input
                          type="text"
                          class="form-control"
                          id="facultyTuitionLastQualificationInput"
                          name="faculty_last_qualification"
                          placeholder="Highest Qualification"
                          minlength="1"
                          maxlength="255"
                          pattern="^[a-zA-Z0-9 \-:,.&()'!#/?+]{1,255}$"
                          title="Highest Qualification must be between 1 and 255 characters"
                          required>
                        <label class="form-label" for="facultyTuitionLastQualificationInput">
                          Highest Qualification
                          <span class="text-danger">*</span>
                        </label>
                      </div>
                      <div class="form-text fs-xs">Faculty member's highest qualification.</div>
                    </div>
                    <div class="mb-3">
                      <div class="form-floating">
                        <input
                          type="number"
                          class="form-control"
                          id="facultyTuitionExperienceInput"
                          name="faculty_experience"
                          placeholder="Experience (Years)"
                          min="1"
                          title="Faculty Experience must be an integer greater than 1 year"
                          required>
                        <label class="form-label" for="facultyTuitionExperienceInput">
                          Experience (Years)
                          <span class="text-danger">*</span>
                        </label>
                      </div>
                      <div class="form-text fs-xs">Teaching experience in years.</div>
                    </div>
                    <div class="mb-3">
                      <div class="form-floating">
                        <input
                          type="text"
                          class="form-control"
                          id="facultyTuitionClassesInterestedInput"
                          name="classes_interested"
                          placeholder="Classes (e.g.,Grade 6–8)"
                          minlength="1"
                          maxlength="255"
                          pattern="^[a-zA-Z0-9 \-:,.&()'!#/?+]{1,255}$"
                          title="Classes Interested must be between 1 and 255 characters"
                          required>
                        <label class="form-label" for="facultyTuitionClassesInterestedInput">
                          Classes (e.g.,Grade 6–8)
                          <span class="text-danger">*</span>
                        </label>
                      </div>
                      <div class="form-text fs-xs">Classes the faculty wishes to teach.</div>
                    </div>
                    <div class="mb-3">
                      <div class="form-floating">
                        <input
                          type="text"
                          class="form-control"
                          id="facultyTuitionSubjectsInterestedInput"
                          name="subjects_interested"
                          placeholder="Subjects (e.g., Maths, Science)"
                          minlength="1"
                          maxlength="255"
                          pattern="^[a-zA-Z0-9 \-:,.&()'!#/?+]{1,255}$"
                          title="Interested Subjects must be between 1 and 255 characters"
                          required>
                        <label class="form-label" for="facultyTuitionSubjectsInterestedInput">
                          Subjects (e.g., Maths, Science)
                          <span class="text-danger">*</span>
                        </label>
                      </div>
                      <div class="form-text fs-xs">Subjects the faculty wishes to teach.</div>
                    </div>
                    <div class="mb-3">
                      <div class="form-floating">
                        <input
                          type="text"
                          class="form-control"
                          id="facultyTuitionPreferredTimingSlotsInput"
                          name="preferred_timing_slots"
                          placeholder="Time Slots(e.g., 6–8 p.m.)"
                          minlength="1"
                          maxlength="255"
                          pattern="^[a-zA-Z0-9 \-:,.&()'!#/?+]{1,255}$"
                          title="Time Slots must be between 1 and 255 characters"
                          required>
                        <label class="form-label" for="facultyTuitionPreferredTimingSlotsInput">
                          Time Slots(e.g., 6–8 p.m.)
                          <span class="text-danger">*</span>
                        </label>
                      </div>
                      <div class="form-text fs-xs">Preferred teaching time slots.</div>
                    </div>
                    <div class="mb-3">
                      <div class="form-floating">
                        <input
                          type="number"
                          class="form-control"
                          id="facultyTuitionMinimumFeeInput"
                          name="minimum_tuition_fee"
                          placeholder="Minimum Fee (₹)"
                          min="1"
                          title="Minimum Fee must be an integer greater than 0"
                          required>
                        <label class="form-label" for="facultyTuitionMinimumFeeInput">
                          Minimum Fee (₹)
                          <span class="text-danger">*</span>
                        </label>
                      </div>
                      <div class="form-text fs-xs">Minimum tuition fee expected.</div>
                    </div>
                    <div class="mb-0">
                      <div class="form-floating">
                        <input
                          type="text"
                          class="form-control"
                          id="facultyTuitionTeacherGenderInput"
                          name="teacher_gender"
                          placeholder="Gender (e.g.,Male, Female)"
                          minlength="1"
                          maxlength="255"
                          pattern="^[a-zA-Z0-9 \-:,.&()'!#/?+]{1,255}$"
                          title="Gender Preference must be between 1 and 255 characters"
                          required>
                        <label class="form-label" for="facultyTuitionTeacherGenderInput">
                          Gender (e.g.,Male, Female)
                          <span class="text-danger">*</span>
                        </label>
                      </div>
                      <div class="form-text fs-xs">Faculty member's gender.</div>
                    </div>
                  </div>

                </div>
              </div>

              <input type="hidden" name="csrf_token" value="<?= escapeOutput(value: $csrfTokenValue); ?>">
              <button class="btn btn-primary rounded-pill w-100 d-none" name="submitEnquiryBtn" type="submit" id="submitEnquiryBtn">
                Submit Enquiry
              </button>
            </form>
          </div>

          <!-- RIGHT PANEL: RECORDS DISPLAY -->
          <div class="col-12 col-lg-7 col-xl-8">
            <div class="card border shadow-lg">
              <div class="card-header py-3">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                  <div>
                    <h3 class="mb-0 fw-semibold">Enquiry Records</h3>
                    <small class="text-body-secondary">All submitted enquiry entries</small>
                  </div>
                  <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2 fs-sm" id="enquiryCountBadge">
                    <?php echo count(value: $enquiryRecords); ?><?php echo count(value: $enquiryRecords) === 1 ? 'Record' : 'Records'; ?>
                  </span>
                </div>

                <?php if (!empty($enquiryRecords)): ?>
                  <div class="d-flex flex-wrap gap-2">
                    <label class="form-label visually-hidden" for="filterType"></label>
                    <select class="form-select form-select-sm w-auto" id="filterType">
                      <option value="">All Roles</option>
                      <option value="student">Student</option>
                      <option value="faculty">Faculty</option>
                    </select>

                    <label class="form-label visually-hidden" for="filterCategory"></label>
                    <select class="form-select form-select-sm w-auto" id="filterCategory">
                      <option value="">All Categories</option>
                      <option value="institute">Institute</option>
                      <option value="tuition">Tuition</option>
                    </select>

                    <label class="form-label visually-hidden" for="filterStatus"></label>
                    <select class="form-select form-select-sm w-auto" id="filterStatus">
                      <option value="">All Status</option>
                      <option value="0">New</option>
                      <option value="1">Reviewed</option>
                    </select>

                    <label class="form-label visually-hidden" for="enquirySearchInput"></label>
                    <input
                      type="search" id="enquirySearchInput"
                      class="form-control form-control-sm"
                      placeholder="Search by name…"
                      autocomplete="off"
                      style="min-width:160px;">
                  </div>

                <?php endif; ?>
              </div>

              <div class="card-body p-0">
                <?php if (empty($enquiryRecords)): ?>
                  <div class="text-center py-7 px-4">
                    <span class="material-symbols-outlined text-body-tertiary mb-3" style="font-size:3rem;">inbox</span>
                    <p class="fw-semibold mb-1">No Enquiries Yet</p>
                    <p class="text-body-secondary fs-sm mb-0">Use the form on the left to submit the first enquiry.</p>
                  </div>
                <?php else: ?>
                  <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="enquiryTable">
                      <thead class="table-light">
                        <tr>
                          <th class="ps-4 py-3 fw-semibold text-body-secondary text-uppercase fs-xs">#</th>
                          <th class="py-3 fw-semibold text-body-secondary text-uppercase fs-xs">Name</th>
                          <th class="py-3 fw-semibold text-body-secondary text-uppercase fs-xs">Type</th>
                          <th class="py-3 fw-semibold text-body-secondary text-uppercase fs-xs">Submitted On</th>
                          <th class="py-3 fw-semibold text-body-secondary text-uppercase fs-xs text-center">Status</th>
                          <th class="pe-4 py-3 fw-semibold text-body-secondary text-uppercase fs-xs">Actions</th>
                        </tr>
                      </thead>
                      <tbody id="enquiryTableBody">
                        <?php foreach ($enquiryRecords as $index => $record):
                          $meta = json_decode(json: $record['enquiry_metadata'], associative: true) ?? [];
                          $displayName = escapeOutput(value: $meta['student_name'] ?? $meta['faculty_name'] ?? '—');
                          $displayType = escapeOutput(value: $record['enquiry_type'] ?? '—');
                          $displayCat = escapeOutput(value: $record['enquiry_category'] ?? '—');
                          $displayTs = escapeOutput(value: $record['enquiry_timestamp'] ?? '—');
                          $isReviewed = (bool)($record['enquiry_has_been_previewed'] ?? false);
                          $enquiryId = (int)$record['enquiry_id'];
                          $metaJson = escapeOutput(value: json_encode(value: $meta));
                          ?>
                          <tr
                            data-type="<?php echo $displayType; ?>"
                            data-category="<?php echo $displayCat; ?>"
                            data-status="<?php echo $isReviewed ? '1' : '0'; ?>"
                            data-search-name="<?php echo strtolower(string: strip_tags(string: $displayName)); ?>">

                            <td class="ps-4 py-3 text-body-secondary fs-sm"><?php echo $index + 1; ?></td>

                            <td class="py-3">
                              <div class="d-flex align-items-center gap-3">
                                <div
                                  class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center fw-bold flex-shrink-0"
                                  style="width:36px;height:36px;font-size:.8rem;">
                                  <?php echo strtoupper(string: substr(string: strip_tags(string: $displayName), offset: 0, length: 1)); ?>
                                </div>
                                <span class="fw-semibold lh-sm"><?php echo $displayName; ?></span>
                              </div>
                            </td>

                            <td class="py-3">
                              <span class="badge bg-info-subtle text-info rounded-pill px-2"><?php echo ucfirst(string: $displayType); ?></span>
                              <span class="badge bg-secondary-subtle text-secondary rounded-pill px-2 ms-1"><?php echo ucfirst(string: $displayCat); ?></span>
                            </td>

                            <td class="py-3 fs-sm text-body-secondary"><?php echo $displayTs; ?></td>

                            <td class="py-3 text-center">
                              <?php if ($isReviewed): ?>
                                <span class="badge bg-success-subtle text-success rounded-pill px-3">Reviewed</span>
                              <?php else: ?>
                                <span class="badge bg-warning-subtle text-warning rounded-pill px-3">New</span>
                              <?php endif; ?>
                            </td>

                            <td class="pe-4 py-3">
                              <div class="d-flex align-items-center gap-2 flex-wrap">

                                <button
                                  type="button"
                                  class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-1 px-3"
                                  data-action="open-edit-modal"
                                  data-id="<?php echo $enquiryId; ?>"
                                  data-type="<?php echo $displayType; ?>"
                                  data-category="<?php echo $displayCat; ?>"
                                  data-meta="<?php echo $metaJson; ?>">
                                  <svg width="12" height="12" fill="currentColor" viewBox="0 0 16 16">
                                    <path d="M12.854.146a.5.5 0 0 0-.707 0L10.5 1.793 14.207 5.5l1.647-1.646a.5.5 0 0 0 0-.708zm.646 6.061L9.793 2.5 3.293 9H3.5a.5.5 0 0 1 .5.5v.5h.5a.5.5 0 0 1 .5.5v.5h.5a.5.5 0 0 1 .5.5v.5h.5a.5.5 0 0 1 .5.5v.207zm-7.468 7.468A.5.5 0 0 1 6 13.5V13h-.5a.5.5 0 0 1-.5-.5V12h-.5a.5.5 0 0 1-.5-.5V11h-.5a.5.5 0 0 1-.5-.5V10h-.5a.5.5 0 0 1-.175-.032l-.179.178a.5.5 0 0 0-.11.168l-2 5a.5.5 0 0 0 .65.65l5-2a.5.5 0 0 0 .168-.11z"/>
                                  </svg>
                                  Edit
                                </button>

                                <form method="POST" action="./" class="d-inline">
                                  <input type="hidden" name="toggle_enquiry_id" value="<?php echo $enquiryId; ?>">
                                  <input type="hidden" name="toggle_status" value="<?php echo $isReviewed ? '0' : '1'; ?>">
                                  <input type="hidden" name="csrf_token" value="<?= escapeOutput(value: $csrfTokenValue); ?>">
                                  <button
                                    type="submit" name="toggleReviewedBtn"
                                    class="btn btn-sm <?php echo $isReviewed ? 'btn-outline-warning' : 'btn-outline-success'; ?> px-3">
                                    <?php echo $isReviewed ? 'Unmark' : 'Review'; ?>
                                  </button>
                                </form>

                                <button
                                  type="button"
                                  class="btn btn-sm btn-outline-danger d-flex align-items-center gap-1 px-3"
                                  data-action="open-delete-modal"
                                  data-id="<?php echo $enquiryId; ?>"
                                  data-name="<?php echo $displayName; ?>">
                                  <svg width="12" height="12" fill="currentColor" viewBox="0 0 16 16">
                                    <path d="M5.5 5.5A.5.5 0 0 1 6 6v6a.5.5 0 0 1-1 0V6a.5.5 0 0 1 .5-.5m2.5 0a.5.5 0 0 1 .5.5v6a.5.5 0 0 1-1 0V6a.5.5 0 0 1 .5-.5m3 .5a.5.5 0 0 0-1 0v6a.5.5 0 0 0 1 0z"/>
                                    <path d="M14.5 3a1 1 0 0 1-1 1H13v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V4h-.5a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1H6a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1h3.5a1 1 0 0 1 1 1zM4.118 4 4 4.059V13a1 1 0 0 0 1 1h6a1 1 0 0 0 1-1V4.059L11.882 4zM2.5 3h11V2h-11z"/>
                                  </svg>
                                  Delete
                                </button>

                              </div>
                            </td>
                          </tr>
                        <?php endforeach; ?>
                      </tbody>
                    </table>

                    <div id="noEnquiryResults" class="text-center py-7 px-4 d-none">
                      <span class="material-symbols-outlined text-body-tertiary mb-3" style="font-size:3rem;">search_off</span>
                      <p class="fw-semibold mb-1">No Results Found</p>
                      <p class="text-body-secondary fs-sm mb-0">Try adjusting your filters or search query.</p>
                    </div>
                  </div>
                <?php endif; ?>
              </div>
            </div>
          </div>

        </div>
      </div>
    </div>
  </div>
</section>

<!-- EDIT DIALOG -->
<dialog class="ci-dialog" id="editEnquiryDialog" aria-labelledby="editEnquiryDialogTitle">
  <form method="POST" action="./">
    <div class="ci-dialog__header">
      <div>
        <h5 class="fw-semibold mb-0" id="editEnquiryDialogTitle">Edit Enquiry</h5>
        <small class="text-body-secondary">
          <span id="edit_type_badge" class="badge bg-info-subtle text-info rounded-pill"></span>
          <span id="edit_category_badge" class="badge bg-secondary-subtle text-secondary rounded-pill ms-1"></span>
        </small>
      </div>
      <button
        type="button"
        class="ci-dialog__close"
        data-action="close-dialog"
        data-target="editEnquiryDialog"
        aria-label="Close"></button>
    </div>
    <div class="ci-dialog__body">
      <input type="hidden" name="edit_enquiry_id" id="edit_enquiry_id">
      <input type="hidden" name="edit_enquiry_type" id="edit_enquiry_type">
      <input type="hidden" name="edit_enquiry_category" id="edit_enquiry_category">
      <div id="editFieldsContainer"></div>
    </div>
    <div class="ci-dialog__footer">
      <button
        type="button"
        class="btn btn-outline-secondary rounded-pill px-4"
        data-action="close-dialog"
        data-target="editEnquiryDialog">
        Cancel
      </button>
      <input type="hidden" name="csrf_token" value="<?= escapeOutput(value: $csrfTokenValue); ?>">
      <button
        type="submit"
        name="editEnquiryBtn"
        class="btn btn-primary rounded-pill px-4">
        Save Changes
      </button>
    </div>
  </form>
</dialog>

<!-- DELETE DIALOG -->
<dialog class="ci-dialog ci-dialog--sm" id="deleteEnquiryDialog" aria-labelledby="deleteEnquiryDialogTitle">
  <form method="POST" action="./">
    <div class="ci-dialog__header">
      <h5 class="fw-semibold mb-0" id="deleteEnquiryDialogTitle">Delete Enquiry</h5>
      <button
        type="button"
        class="ci-dialog__close"
        data-action="close-dialog"
        data-target="deleteEnquiryDialog"
        aria-label="Close"></button>
    </div>
    <div class="ci-dialog__body">
      <p class="mb-1">Are you sure you want to delete the enquiry for</p>
      <p class="fw-semibold mb-3" id="delete_enquiry_name_display">—</p>
      <p class="text-danger fs-sm mb-0 d-flex align-items-start gap-1">
        <span class="material-symbols-outlined mt-1" style="font-size:1rem;">warning</span>
        This is permanent and cannot be undone.
      </p>
      <input type="hidden" name="delete_enquiry_id" id="delete_enquiry_id">
    </div>
    <div class="ci-dialog__footer">
      <button
        type="button"
        class="btn btn-outline-secondary rounded-pill px-4"
        data-action="close-dialog"
        data-target="deleteEnquiryDialog">
        Cancel
      </button>
      <input type="hidden" name="csrf_token" value="<?= escapeOutput(value: $csrfTokenValue); ?>">
      <button
        type="submit"
        name="deleteEnquiryBtn"
        class="btn btn-danger rounded-pill px-4">
        Delete
      </button>
    </div>
  </form>
</dialog>

<script type="text/javascript" src="../library/js/utils.js" nonce="<?= escapeOutput(value: CSP_NONCE); ?>"></script>
<script type="text/javascript" nonce="<?= escapeOutput(value: CSP_NONCE); ?>">
  // Form visibility
  const enquiryTypeInput = document.getElementById('enquiryType');
  const enquiryCategoryInput = document.getElementById('enquiryCategory');
  const enquiryFieldsCard = document.getElementById('enquiryFieldsCard');
  const submitEnquiryBtn = document.getElementById('submitEnquiryBtn');
  const allSubForms = document.querySelectorAll('#student-institute, #student-tuition, #faculty-institute, #faculty-tuition');
  const formTitles = {
    'student-institute': 'Student – Institute Enquiry',
    'student-tuition': 'Student – Tuition Enquiry',
    'faculty-institute': 'Faculty – Institute Enquiry',
    'faculty-tuition': 'Faculty – Tuition Enquiry',
  };

  function updateFormVisibility() {
    const role = enquiryTypeInput.value;
    const category = enquiryCategoryInput.value;

    enquiryFieldsCard.classList.add('d-none');
    submitEnquiryBtn.classList.add('d-none');
    allSubForms.forEach(f => {
      f.classList.add('d-none');
      f.querySelectorAll('input').forEach(i => i.disabled = true);
    });

    if (role && category) {
      const formId = `${role}-${category}`;
      const targetForm = document.getElementById(formId);
      if (targetForm) {
        document.getElementById('enquiryFieldsTitle').textContent = formTitles[formId] || 'Details';
        enquiryFieldsCard.classList.remove('d-none');
        submitEnquiryBtn.classList.remove('d-none');
        targetForm.classList.remove('d-none');
        targetForm.querySelectorAll('input').forEach(i => i.disabled = false);
      }
    }
  }

  enquiryTypeInput.addEventListener('change', updateFormVisibility);
  enquiryCategoryInput.addEventListener('change', updateFormVisibility);

  function escapeHtml(str) {
    return String(str ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;');
  }

  document.addEventListener('click', function(e) {
    const editModalBtn = e.target.closest('[data-action="open-edit-modal"]');
    if (editModalBtn) {
      const {id, type, category, meta} = editModalBtn.dataset;

      document.getElementById('edit_enquiry_id').value = id;
      document.getElementById('edit_enquiry_type').value = type;
      document.getElementById('edit_enquiry_category').value = category;
      document.getElementById('edit_type_badge').textContent = type.charAt(0).toUpperCase() + type.slice(1);
      document.getElementById('edit_category_badge').textContent = category.charAt(0).toUpperCase() + category.slice(1);

      const metadata = JSON.parse(meta || '{}');
      const container = document.getElementById('editFieldsContainer');
      const skip = ['enquiry_type', 'enquiry_category'];

      container.innerHTML = Object.entries(metadata)
        .filter(([key]) => !skip.includes(key))
        .map(([key, value]) => {
          const label = key.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
          const inputType = /mobile|phone/.test(key) ? 'tel' : (/experience|fee/.test(key) ? 'number' : 'text');
          return `<div class="mb-3">
            <label class="form-label">${escapeHtml(label)}</label>
            <input class="form-control" type="${inputType}" name="${escapeHtml(key)}" value="${escapeHtml(value)}">
          </div>`;
        }).join('');

      if (typeof openDialog === 'function') {
        openDialog('editEnquiryDialog');
      } else {
        const dialog = document.getElementById('editEnquiryDialog');
        if (dialog instanceof HTMLDialogElement) dialog.showModal();
      }
      return;
    }

    const deleteModalBtn = e.target.closest('[data-action="open-delete-modal"]');
    if (deleteModalBtn) {
      const {id, name} = deleteModalBtn.dataset;
      document.getElementById('delete_enquiry_id').value = id;
      document.getElementById('delete_enquiry_name_display').textContent = name + '?';

      if (typeof openDialog === 'function') {
        openDialog('deleteEnquiryDialog');
      } else {
        const dialog = document.getElementById('deleteEnquiryDialog');
        if (dialog instanceof HTMLDialogElement) dialog.showModal();
      }
      return;
    }

    const closeBtn = e.target.closest('[data-action="close-dialog"]');
    if (closeBtn) {
      const targetId = closeBtn.getAttribute('data-target');
      if (typeof closeDialog === 'function') {
        closeDialog(targetId);
      } else {
        const dialog = document.getElementById(targetId);
        if (dialog instanceof HTMLDialogElement) dialog.close();
      }
    }
  });

  // Filtering
  function applyFilters() {
    /** @type {HTMLSelectElement} */
    const filterType = document.getElementById('filterType');

    /** @type {HTMLSelectElement} */
    const filterCategory = document.getElementById('filterCategory');

    /** @type {HTMLSelectElement} */
    const filterStatus = document.getElementById('filterStatus');

    /** @type {HTMLInputElement} */
    const enquirySearchInput = document.getElementById('enquirySearchInput');

    const typeVal = filterType.value;
    const catVal = filterCategory.value;
    const statusVal = filterStatus.value;
    const searchVal = enquirySearchInput.value.toLowerCase().trim();
    const rows = document.querySelectorAll('#enquiryTableBody tr');
    let visible = 0;

    rows.forEach(row => {
      const show = (!typeVal || row.dataset.type === typeVal)
        && (!catVal || row.dataset.category === catVal)
        && (!statusVal || row.dataset.status === statusVal)
        && (!searchVal || (row.dataset.searchName || '').includes(searchVal));
      row.style.display = show ? '' : 'none';
      if (show) visible++;
    });

    const total = rows.length;
    const badge = document.getElementById('enquiryCountBadge');
    if (badge) badge.textContent = `${visible} / ${total} ${total === 1 ? 'Record' : 'Records'}`;

    const noResults = document.getElementById('noEnquiryResults');
    if (noResults) noResults.classList.toggle('d-none', visible > 0);
  }

  ['filterType', 'filterCategory', 'filterStatus'].forEach(id => {
    document.getElementById(id)?.addEventListener('change', applyFilters);
  });
  document.getElementById('enquirySearchInput')?.addEventListener('input', applyFilters);
</script>

<?php require_once __DIR__ . '/../components/accounts/footer.php'; ?>
