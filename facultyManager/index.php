<?php
  require __DIR__ . '/../bootstrap.php';

  $bootstrapData = bootstrapAccounts(
    options: [
      'require_login' => true,
      'required_roles' => ['admin']
    ]
  );

  extract(array: $bootstrapData);

  require __DIR__ . '/../functions/workers/facultyManager.php';
?>

<?php
  $activeBatchesRaw = retrieveActiveBatchlist(db2: $db2);
  $activeBatchList = json_decode(json: $activeBatchesRaw['value'] ?? '[]', associative: true) ?: [];

  $activeSubjectsRaw = retrieveActiveSubjectlist(db2: $db2);
  $activeSubjectsList = json_decode(json: $activeSubjectsRaw['value'] ?? '[]', associative: true) ?: [];

  $facultyRecords = fetchFacultyRecords(db: $db1, db2: $db2);

  // Backend for Faculty Account Creation
  if (isset($_POST['createFacultyBtn'])) {
    $enteredName = normalizeInput(value: $_POST['faculty_name'] ?? '');
    $enteredEmail = normalizeInput(value: $_POST['faculty_email'] ?? '');
    $csrfTokenValue = isset($_POST['csrf_token']) ? normalizeInput(value: $_POST['csrf_token']) : null;

    $rawPairsJson = $_POST['faculty_batch_subject_map'] ?? '[]';
    $rawPairs = json_decode(json: $rawPairsJson, associative: true) ?: [];

    $validPairs = buildValidPairs(rawPairs: $rawPairs, activeBatchlist: $activeBatchList, activeSubjects: $activeSubjectsList);
    $batchValue = json_encode(value: $validPairs);

    if (validateCSRFToken(token: $csrfTokenValue)) { // CSRF Validation
      unsetCsrfToken(token: $csrfTokenValue);

      if (empty($validPairs)) {
        setToast(message: 'Please select at least one batch for this faculty member.', type: 'danger');
      }
      elseif (!validateName(name: $enteredName)) {
        $facultyNameValidationStatus = 'is-invalid';
        $facultyNameHelpText = buildFieldError(message: 'Please enter a valid full name (alphabets only, min. 3 characters).');

        setToast(message: 'Please enter a valid full name.', type: 'danger');
      }
      elseif (!validateEmailForRegistration(email: $enteredEmail)) {
        $facultyEmailValidationStatus = 'is-invalid';
        $facultyEmailHelpText = buildFieldError(message: 'Please enter a valid email address.');

        setToast(message: 'Please enter a valid email address.', type: 'danger');
      }
      elseif (checkUserRecord(db1: $db1, tname: 'faculty_details', conditions: ['faculty_email' => $enteredEmail], db2: $db2)) {
        $facultyEmailValidationStatus = 'is-invalid';
        $facultyEmailHelpText = buildFieldError(message: 'This email address is already associated with another faculty member.');

        setToast(message: 'The email address is already associated with another faculty member.', type: 'danger');
      }
      else {
        $generatedCode = generateReferenceCode();
        $hashedPassword = password_hash(password: $generatedCode, algo: PASSWORD_DEFAULT);
        $creationTimestamp = getCurrentTimestamp();

        insertFacultyRecords(
          db1: $db1,
          email: $enteredEmail,
          name: $enteredName,
          password: $hashedPassword,
          refCode: $generatedCode,
          batchDetails: $batchValue,
          timestamp: $creationTimestamp,
          db2: $db2
        );
      }
    }
    else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
    redirectTo(url: './');
  }

  // Backend for Faculty Account Editing (using Dialog Box)
  if (isset($_POST['editFacultyBtn'])) {
    $editId = (int)($_POST['edit_faculty_id'] ?? 0);
    $editName = normalizeInput(value: $_POST['edit_faculty_name'] ?? '');
    $editEmail = normalizeInput(value: $_POST['edit_faculty_email'] ?? '');
    $editUsername = normalizeInput(value: $_POST['edit_faculty_username'] ?? '');
    $editBio = normalizeInput(value: $_POST['edit_faculty_bio'] ?? '');
    $editActivation = (int)isset($_POST['edit_faculty_account_activation_status']);
    $csrfTokenValue = isset($_POST['csrf_token']) ? normalizeInput(value: $_POST['csrf_token']) : null;

    $rawEditPairs = json_decode(json: $_POST['edit_faculty_batch_subject_map'] ?? '[]', associative: true) ?: [];
    $editValidPairs = buildValidPairs(rawPairs: $rawEditPairs, activeBatchlist: $activeBatchList, activeSubjects: $activeSubjectsList);
    $editBatchValue = json_encode(value: $editValidPairs);

    if (validateCSRFToken(token: $csrfTokenValue)) { // CSRF Validation
      unsetCsrfToken(token: $csrfTokenValue);

      if (!validateNonZeroInteger(value: $editId)) {
        setToast(message: 'Invalid faculty record. Please try again.', type: 'danger');
      }
      elseif (!validateName($editName)) {
        setToast(message: 'Please enter a valid full name (min. 2 characters).', type: 'danger');
      }
      elseif (!validateEmailForRegistration(email: $editEmail)) {
        setToast(message: 'Please enter a valid email address.', type: 'danger');
      }
      elseif (empty($editValidPairs)) {
        setToast(message: 'Please select at least one batch and subject combination for this faculty member.', type: 'danger');
      }
      elseif (!empty($editUsername) && !validateUsername(username: $editUsername)) {
        setToast(message: 'Please enter a valid username.', type: 'danger');
      }
      elseif (!validateBioField(bio: $editBio)) {
        setToast(message: 'Please enter a valid bio.', type: 'danger');
      }
      else {
        $finalUsername = !empty($editUsername) ? $editUsername : null;
        $finalBio = !empty($editBio) ? $editBio : null;

        if (isFacultyEmailDuplicate(db: $db1, db2: $db2, email: $editEmail, excludeId: $editId)) { // Check for pre-existing email values
          setToast(message: 'This email address is already in use by another faculty member.', type: 'danger');
        }
        elseif (isFacultyUsernameDuplicate(db: $db1, db2: $db2, username: $finalUsername, excludeId: $editId)) { // Check for pre-existing username values
          setToast(message: 'This username is already taken by another faculty member.', type: 'danger');
        }
        else {
          updateFacultyRecords(
            db1: $db1,
            editId: $editId,
            editName: $editName,
            editEmail: $editEmail,
            finalUsername: $finalUsername,
            finalBio: $finalBio,
            editActivation: $editActivation,
            editBatchValue: $editBatchValue,
            db2: $db2
          );
        }
      }
    }
    else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
    redirectTo(url: './');
  }

  // Backend for Faculty Account Deletion (using Dialog Box)
  if (isset($_POST['deleteFacultyBtn'])) {
    $deleteId = (int)($_POST['delete_faculty_id'] ?? 0);
    $csrfTokenValue = isset($_POST['csrf_token']) ? normalizeInput(value: $_POST['csrf_token']) : null;

    if (validateCSRFToken(token: $csrfTokenValue)) { // CSRF Validation
      unsetCsrfToken(token: $csrfTokenValue);

      if (validateNonZeroInteger(value: $deleteId)) {
        deleteFacultyRecord(db1: $db1, db2: $db2, deleteId: $deleteId);
      }
      else setToast(message: 'Invalid faculty record. Please try again.', type: 'danger');
    }
    else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
    redirectTo(url: './');
  }

  $facultyRecords = fetchFacultyRecords(db: $db1, db2: $db2);
  $csrfTokenValue = generateCsrfToken();
?>

<?php // Headers 
  $page_title = "Faculty Records | Career Institute";

  require_once '../components/accounts/header.php';

  $breadcrumb_url_1 = '../dashboard/';
  $breadcrumb_title_1 = 'Dashboard';

  $breadcrumb_url_active = './';
  $breadcrumb_title_active = 'Faculty Records';

  require_once '../components/breadcrumb.php';
?>

<section class="flex-grow-1 justify-content-start">
  <div class="container-xxl d-flex flex-column">
    <div class="row gx-0 align-items-start justify-content-center">
      <div class="col-12 px-8 py-8">
        <div class="row mb-5">
          <div class="col-12">
            <h2 class="fw-bold mb-1">Faculty Management</h2>
            <p class="text-body-secondary mb-0">View existing faculty records and register new faculty accounts.</p>
          </div>
        </div>

        <div class="row g-4 align-items-start">
          <div class="col-12 col-lg-7 col-xl-8">
            <div class="card border shadow-lg">
              <div class="card-header py-3">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                  <div>
                    <h3 class="mb-0 fw-semibold">Faculty Records</h3>
                    <small class="text-body-secondary">All registered faculty members in the system</small>
                  </div>
                  <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2 fs-sm" id="facultyCountBadge">
                    <?php echo count(value: $facultyRecords); ?><?php echo count(value: $facultyRecords) === 1 ? ' Member' : ' Members'; ?>
                  </span>
                </div>

                <!-- Search Box-->
                <?php if (!empty($facultyRecords)): ?>
                  <div class="position-relative">
                    <span
                      class="material-symbols-outlined position-absolute text-body-tertiary"
                      style="top:50%;right:1rem;transform:translateY(-50%);font-size:1.1rem;pointer-events:none;">
                      search
                    </span>
                    <label class="form-label" for="facultySearchInput">
                      <input
                        type="search"
                        id="facultySearchInput"
                        class="form-control ps-5"
                        placeholder="Search by name or email…"
                        autocomplete="off"/>
                    </label>
                  </div>
                <?php endif; ?>

              </div>

              <div class="card-body p-0">
                <?php if (empty($facultyRecords)): ?>
                  <div class="text-center py-7 px-4">
                    <span class="material-symbols-outlined text-body-tertiary mb-3" style="font-size:3rem;">person_off</span>
                    <p class="fw-semibold mb-1">No Faculty Records Found</p>
                    <p class="text-body-secondary fs-sm mb-0">Use the form on the right to add the first faculty member.</p>
                  </div>

                <?php else: ?>
                  <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="facultyTable">
                      <thead class="table-light">
                        <tr>
                          <th class="ps-4 py-3 fw-semibold text-body-secondary text-uppercase fs-xs">Faculty</th>
                          <th class="py-3 fw-semibold text-body-secondary text-uppercase fs-xs">User Code</th>
                          <th class="py-3 fw-semibold text-body-secondary text-uppercase fs-xs text-center">Status</th>
                          <th class="pe-4 py-3 fw-semibold text-body-secondary text-uppercase fs-xs">Actions</th>
                        </tr>
                      </thead>
                      <tbody id="facultyTableBody">
                        <?php foreach ($facultyRecords as $record):
                          $facultyId = (int)($record['faculty_id'] ?? 0);
                          $displayFacultyName = escapeOutput(value: $record['faculty_name'] ?? '—');
                          $displayFacultyEmail = escapeOutput(value: $record['faculty_email'] ?? '—');
                          $displayFacultyUsercode = escapeOutput(value: $record['faculty_usercode'] ?? '—');
                          $displayFacultyUsername = escapeOutput(value: $record['faculty_username'] ?? '');
                          $displayFacultyBio = escapeOutput(value: $record['faculty_bio'] ?? '');
                          $displayReferenceCode = escapeOutput(value: $record['faculty_reference_code'] ?? '');
                          $displayBatchValue = escapeOutput(value: $record['faculty_batch_subject_map'] ?? '[]');
                          $displayCreationTs = escapeOutput(value: $record['faculty_account_creation_timestamp'] ?? '—');
                          $isActivated = (bool)($record['faculty_account_activation_status'] ?? false);
                          $hasCredentials = !empty($displayReferenceCode) && $isActivated;
                          ?>
                          <tr
                            data-search-name="<?php echo strtolower(string: $displayFacultyName); ?>"
                            data-search-email="<?php echo strtolower(string: $displayFacultyEmail); ?>">
                            <td class="ps-4 py-3">
                              <div class="d-flex align-items-center gap-3">
                                <div
                                  class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center fw-bold"
                                  style="width:38px;height:38px;font-size:.85rem;flex-shrink:0;">
                                  <?php echo strtoupper(string: substr(string: $displayFacultyName, offset: 0, length: 1) . substr(string: $displayFacultyName, offset: strpos(haystack: $displayFacultyName, needle: ' ') + 1, length: 1)); ?>
                                </div>
                                <div>
                                  <div class="fw-semibold lh-sm"><?php echo $displayFacultyName; ?></div>
                                  <div class="text-body-secondary fs-xs"><?php echo $displayFacultyEmail; ?></div>
                                </div>
                              </div>
                            </td>
                            <td class="py-3">
                              <code class="fs-xs bg-secondary-subtle px-2 py-1 rounded"><?php echo $displayFacultyUsercode; ?></code>
                            </td>
                            <td class="py-3 text-center">
                              <?php if ($isActivated): ?>
                                <span class="badge bg-success-subtle text-success rounded-pill px-3">Active</span>
                              <?php else: ?>
                                <span class="badge bg-warning-subtle text-warning rounded-pill px-3">Pending</span>
                              <?php endif; ?>
                            </td>
                            <td class="pe-4 py-3">
                              <div class="d-flex align-items-center gap-2">
                                <button
                                  type="button"
                                  class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-1 px-3"
                                  data-action="open-edit-modal"
                                  data-id="<?php echo $facultyId; ?>"
                                  data-name="<?php echo $displayFacultyName; ?>"
                                  data-email="<?php echo $displayFacultyEmail; ?>"
                                  data-username="<?php echo $displayFacultyUsername; ?>"
                                  data-bio="<?php echo $displayFacultyBio; ?>"
                                  data-activated="<?php echo $isActivated ? '1' : '0'; ?>"
                                  data-batches="<?php echo $displayBatchValue; ?>"
                                  title="Edit this faculty record">
                                  <svg width="13" height="13" fill="currentColor" viewBox="0 0 16 16">
                                    <path d="M12.854.146a.5.5 0 0 0-.707 0L10.5 1.793 14.207 5.5l1.647-1.646a.5.5 0 0 0 0-.708zm.646 6.061L9.793 2.5 3.293 9H3.5a.5.5 0 0 1 .5.5v.5h.5a.5.5 0 0 1 .5.5v.5h.5a.5.5 0 0 1 .5.5v.5h.5a.5.5 0 0 1 .5.5v.207zm-7.468 7.468A.5.5 0 0 1 6 13.5V13h-.5a.5.5 0 0 1-.5-.5V12h-.5a.5.5 0 0 1-.5-.5V11h-.5a.5.5 0 0 1-.5-.5V10h-.5a.5.5 0 0 1-.175-.032l-.179.178a.5.5 0 0 0-.11.168l-2 5a.5.5 0 0 0 .65.65l5-2a.5.5 0 0 0 .168-.11z"/>
                                  </svg>
                                  Edit
                                </button>
                                <button
                                  type="button"
                                  class="btn btn-sm btn-outline-danger d-flex align-items-center gap-1 px-3"
                                  data-action="open-delete-modal"
                                  data-id="<?php echo $facultyId; ?>"
                                  data-name="<?php echo $displayFacultyName; ?>"
                                  title="Delete this faculty record">
                                  <svg width="13" height="13" fill="currentColor" viewBox="0 0 16 16">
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

                    <!-- Empty Search State -->
                    <div id="noSearchResults" class="text-center py-7 px-4 d-none">
                      <span class="material-symbols-outlined text-body-tertiary mb-3" style="font-size:3rem;">search_off</span>
                      <p class="fw-semibold mb-1">No Results Found</p>
                      <p class="text-body-secondary fs-sm mb-0">No faculty member matches your search query.</p>
                    </div>

                  </div>

                <?php endif; ?>
              </div>
            </div>
          </div>

          <div class="col-12 col-lg-5 col-xl-4">
            <form class="d-flex flex-column gap-4" method="POST" action="./">
              <div class="card border shadow-lg">
                <div class="card-header py-3">
                  <h4 class="mb-0 fw-semibold">Basic Details</h4>
                  <small class="text-body-secondary">Faculty member's personal information</small>
                </div>
                <div class="card-body p-4">

                  <div class="mb-3">
                    <div class="form-floating">
                      <input
                        class="form-control <?php echo $facultyNameValidationStatus ?? ''; ?>"
                        id="faculty_name"
                        type="text"
                        name="faculty_name"
                        placeholder="Enter Full Name..."
                        minlength="3"
                        maxlength="255"
                        pattern="^[a-zA-Z ]+$"
                        title="Name must be 3-255 characters, containing only letters and spaces"
                        value="<?php echo escapeOutput(value: $_POST['faculty_name'] ?? ''); ?>"
                        required>
                      <label class="form-label" for="faculty_name">Full Name</label>
                    </div>
                    <div class="form-text fs-xs">
                      <?= $facultyNameHelpText ?? 'Enter the faculty member\'s full name.'; ?>
                    </div>
                  </div>

                  <div class="mb-0">
                    <div class="form-floating">
                      <input
                        class="form-control <?php echo $facultyEmailValidationStatus ?? ''; ?>"
                        id="faculty_email"
                        type="email"
                        name="faculty_email"
                        placeholder="Enter Email Address..."
                        maxlength="255"
                        pattern="^[a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{0,255}$"
                        title="Please enter a valid email address up to 255 characters"
                        value="<?php echo escapeOutput(value: $_POST['faculty_email'] ?? ''); ?>"
                        required>
                      <label class="form-label" for="faculty_email">Email Address</label>
                    </div>
                    <div class="form-text fs-xs">
                      <?= $facultyEmailHelpText ?? 'This will be used for login and communication.'; ?>
                    </div>
                  </div>

                </div>
              </div>

              <div class="card border shadow-lg">
                <div class="card-header py-3">
                  <h4 class="mb-0 fw-semibold">Assigned Batches & Subjects</h4>
                  <small class="text-body-secondary">Add a batch + subject pair, repeat for every class this faculty teaches</small>
                </div>
                <div class="card-body p-4">
                  <?php if (!empty($activeBatchList) && !empty($activeSubjectsList)): ?>
                    <div class="d-flex gap-2 mb-3">
                      <label class="col form-label" for="pickerBatch">
                        <select class="form-select form-select-sm" id="pickerBatch">
                          <option value="">Select batch...</option>
                          <?php foreach ($activeBatchList as $code): ?>
                            <option value="<?php echo escapeOutput(value: $code); ?>">
                              <?php echo escapeOutput(value: formatBatchLabel(code: $code)); ?>
                            </option>
                          <?php endforeach; ?>
                        </select>
                      </label>

                      <label class="col form-label" for="pickerSubject">
                        <select class="form-select form-select-sm" id="pickerSubject">
                          <option value="">Select subject...</option>
                          <?php foreach ($activeSubjectsList as $subj): ?>
                            <option value="<?php echo escapeOutput(value: $subj); ?>">
                              <?php echo escapeOutput(value: $subj); ?>
                            </option>
                          <?php endforeach; ?>
                        </select>
                      </label>

                      <button
                        type="button"
                        class="btn btn-sm btn-outline-primary"
                        data-action="add-batch-subject-pair"
                        data-mode="create">
                        Add
                      </button>
                    </div>
                    <div id="pairChipContainer_create" class="d-flex flex-wrap gap-2 border rounded-3 p-3" style="min-height:50px;"></div>
                    <input type="hidden" name="faculty_batch_subject_map" id="faculty_batch_subject_map">
                  <?php else: ?>
                    <div class="text-body-secondary fs-sm border rounded-3 p-3">
                      <span class="material-symbols-outlined align-middle" style="font-size:1rem;">info</span>
                      No active batches or subjects found. Configure both from the App Configurator first.
                    </div>
                  <?php endif; ?>
                </div>
              </div>

              <input type="hidden" name="csrf_token" value="<?= escapeOutput(value: $csrfTokenValue); ?>">

              <div class="d-flex align-items-start gap-2 px-1">
                <span class="material-symbols-outlined text-body-secondary mt-1" style="font-size:1rem;">info</span>
                <p class="text-body-secondary fs-sm mb-0">
                  A temporary 8-character password will be auto-generated and stored securely.
                  Use the Email or WhatsApp buttons in the records panel to share credentials with the faculty member.
                </p>
              </div>

              <button class="btn btn-primary rounded-pill w-100" name="createFacultyBtn" type="submit">
                Create Faculty Account
              </button>

            </form>
          </div>

        </div>
      </div>
    </div>
  </div>
</section>

<!-- EDITING DIALOG BOX -->
<dialog class="ci-dialog" id="editFacultyDialog" aria-labelledby="editDialogTitle">
  <form method="POST" action="./">
    <div class="ci-dialog__header">
      <div>
        <h5 class="fw-semibold mb-0" id="editDialogTitle">Edit Faculty Record</h5>
        <small class="text-body-secondary">Changes are saved immediately on submit.</small>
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

      <div class="mb-3">
        <div class="form-floating">
          <input
            class="form-control"
            id="edit_faculty_name"
            type="text"
            name="edit_faculty_name"
            placeholder="Enter Full Name..."
            minlength="3"
            maxlength="255"
            pattern="^[a-zA-Z ]+$"
            title="Name must be 3-255 characters, containing only letters and spaces"
            required>
          <label class="form-label" for="edit_faculty_name">Full Name</label>
        </div>
      </div>

      <div class="mb-3">
        <div class="form-floating">
          <input
            class="form-control"
            id="edit_faculty_email"
            type="email"
            name="edit_faculty_email"
            placeholder="Enter Email Address..."
            maxlength="255"
            pattern="^[a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{0,255}$"
            title="Please enter a valid email address up to 255 characters"
            required>
          <label class="form-label" for="edit_faculty_email">Email Address</label>
        </div>
      </div>

      <div class="mb-3">
        <div class="form-floating">
          <input
            class="form-control"
            id="edit_faculty_username"
            type="text"
            name="edit_faculty_username"
            title="Username must be 3-16 characters containing at least one letter and one number"
            placeholder="Enter Username..."/>
          <label class="form-label" for="edit_faculty_username">
            Username <span class="text-body-tertiary fw-normal">(optional)</span>
          </label>
        </div>
        <div class="form-text fs-xs">Leave blank to keep unset.</div>
      </div>

      <div class="mb-3">
        <div class="form-floating">
          <textarea
            class="form-control"
            id="edit_faculty_bio"
            name="edit_faculty_bio"
            style="height: 80px"
            maxlength="255"
            placeholder="Short bio..."></textarea>
          <label class="form-label" for="edit_faculty_bio">
            Bio <span class="text-body-tertiary fw-normal">(optional)</span>
          </label>
        </div>
      </div>

      <div class="d-flex align-items-center gap-2 border rounded-3 px-3 py-3">
        <input
          class="form-check-input mt-0 shrink-0"
          type="checkbox"
          name="edit_faculty_account_activation_status"
          id="edit_faculty_account_activation_status"/>
        <label class="form-check-label fs-sm" for="edit_faculty_account_activation_status">
          <span class="fw-semibold">Mark as Activated</span>
          <span class="d-block text-body-secondary">Activating will hide the credential sharing buttons for this member.</span>
        </label>
      </div>

      <div class="mt-3">
        <span class="fw-semibold fs-sm mb-2">Assigned Batches & Subjects</span>
        <?php if (!empty($activeBatchList) && !empty($activeSubjectsList)): ?>
          <div class="d-flex gap-2 mb-3">
            <label class="col form-label" for="editPickerBatch">
              <select class="form-select form-select-sm" id="editPickerBatch">
                <option value="">Select batch...</option>
                <?php foreach ($activeBatchList as $code): ?>
                  <option value="<?php echo escapeOutput(value: $code); ?>">
                    <?php echo escapeOutput(value: formatBatchLabel(code: $code)); ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </label>

            <label class="col form-label" for="editPickerSubject">
              <select class="form-select form-select-sm" id="editPickerSubject">
                <option value="">Select subject...</option>
                <?php foreach ($activeSubjectsList as $subj): ?>
                  <option value="<?php echo escapeOutput(value: $subj); ?>">
                    <?php echo escapeOutput(value: $subj); ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </label>

            <button
              type="button"
              class="btn btn-sm btn-outline-primary"
              data-action="add-batch-subject-pair"
              data-mode="edit">
              Add
            </button>
          </div>
          <div id="pairChipContainer_edit" class="d-flex flex-wrap gap-2 border rounded-3 p-3" style="min-height:50px;"></div>
          <input type="hidden" name="edit_faculty_batch_subject_map" id="edit_faculty_batch_subject_map">
        <?php else: ?>
          <div class="text-body-secondary fs-sm border rounded-3 p-3">No active batches/subjects available.</div>
        <?php endif; ?>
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
        name="editFacultyBtn"
        class="btn btn-primary rounded-pill px-4">
        Save Changes
      </button>
    </div>
  </form>
</dialog>

<!-- DELETION DIALOG BOX -->
<dialog class="ci-dialog ci-dialog--sm" id="deleteFacultyDialog" aria-labelledby="deleteDialogTitle">
  <form method="POST" action="./">
    <div class="ci-dialog__header">
      <h5 class="fw-semibold mb-0" id="deleteDialogTitle">Delete Faculty Record</h5>
      <button
        type="button"
        class="ci-dialog__close"
        data-action="close-dialog"
        data-target="deleteFacultyDialog"
        aria-label="Close"></button>
    </div>
    <div class="ci-dialog__body">
      <p class="mb-1">Are you sure you want to delete the record for</p>
      <p class="fw-semibold mb-3" id="delete_faculty_name_display">—</p>
      <p class="text-danger fs-sm mb-0 d-flex align-items-start gap-1">
        <span class="material-symbols-outlined mt-1" style="font-size:1rem;">warning</span>
        This will permanently remove all associated data and cannot be undone.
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
      <button type="submit" name="deleteFacultyBtn" class="btn btn-danger rounded-pill px-4">Delete</button>
    </div>
  </form>
</dialog>

<script type="text/javascript" src="../library/js/utils.js" nonce="<?= escapeOutput(value: CSP_NONCE); ?>"></script>

<script type="text/javascript" nonce="<?= escapeOutput(value: CSP_NONCE); ?>">
  const pairState = {create: [], edit: []};

  function renderChips(mode) {
    const container = document.getElementById('pairChipContainer_' + mode);
    container.innerHTML = '';
    pairState[mode].forEach((pair, idx) => {
      const chip = document.createElement('span');
      chip.className = 'badge bg-primary-subtle text-primary rounded-pill px-3 py-2 d-flex align-items-center gap-2';
      chip.innerHTML = `${formatBatchLabelJS(pair.batch)} — ${pair.subject}
      <button type="button" class="btn-close btn-close-sm" style="font-size:.6rem;" data-action="remove-pair" data-mode="${mode}" data-idx="${idx}"></button>`;
      container.appendChild(chip);
    });
    document.getElementById((mode === 'create' ? 'faculty_batch_subject_map' : 'edit_faculty_batch_subject_map')).value = JSON.stringify(pairState[mode]);
  }

  function formatBatchLabelJS(code) {
    const roman = {5: 'V', 6: 'VI', 7: 'VII', 8: 'VIII', 9: 'IX', 10: 'X', 11: 'XI', 12: 'XII'};
    const [grade, board, stream] = code.split('-');
    const g = roman[grade] || grade;
    const s = (stream && stream !== 'NULL') ? ` (${stream.charAt(0).toUpperCase() + stream.slice(1).toLowerCase()})` : '';
    return `${g} ${board}${s}`;
  }

  document.addEventListener('click', function(e) {
    const addPairBtn = e.target.closest('[data-action="add-batch-subject-pair"]');
    if (addPairBtn) {
      const mode = addPairBtn.getAttribute('data-mode');
      const batchSel = document.getElementById(mode === 'create' ? 'pickerBatch' : 'editPickerBatch');
      const subjSel = document.getElementById(mode === 'create' ? 'pickerSubject' : 'editPickerSubject');
      const batch = batchSel.value, subject = subjSel.value;

      if (!batch || !subject) return;
      const exists = pairState[mode].some(p => p.batch === batch && p.subject === subject);
      if (exists) return;

      pairState[mode].push({batch, subject});
      renderChips(mode);
      batchSel.value = '';
      subjSel.value = '';
      return;
    }

    const removePairBtn = e.target.closest('[data-action="remove-pair"]');
    if (removePairBtn) {
      const mode = removePairBtn.getAttribute('data-mode');
      const idx = parseInt(removePairBtn.getAttribute('data-idx'), 10);
      pairState[mode].splice(idx, 1);
      renderChips(mode);
      return;
    }

    const editModalBtn = e.target.closest('[data-action="open-edit-modal"]');
    if (editModalBtn) {
      const { id, name, email, username, bio, activated, batches } = editModalBtn.dataset;
      document.getElementById('edit_faculty_id').value = id;
      document.getElementById('edit_faculty_name').value = name;
      document.getElementById('edit_faculty_email').value = email;
      document.getElementById('edit_faculty_username').value = username;
      document.getElementById('edit_faculty_bio').value = bio;
      document.getElementById('edit_faculty_account_activation_status').checked = activated === '1';

      pairState.edit = JSON.parse(batches || '[]');
      renderChips('edit');

      if (typeof openDialog === 'function') {
        openDialog('editFacultyDialog');
      } else {
        const dialog = document.getElementById('editFacultyDialog');
        if (dialog instanceof HTMLDialogElement) dialog.showModal();
      }
      return;
    }

    const deleteModalBtn = e.target.closest('[data-action="open-delete-modal"]');
    if (deleteModalBtn) {
      const { id, name } = deleteModalBtn.dataset;
      document.getElementById('delete_faculty_id').value = id;
      document.getElementById('delete_faculty_name_display').textContent = name + '?';

      if (typeof openDialog === 'function') {
        openDialog('deleteFacultyDialog');
      } else {
        const dialog = document.getElementById('deleteFacultyDialog');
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

  if (typeof initLiveSearch === 'function') {
    initLiveSearch({
      inputId: 'facultySearchInput',
      tableBodyId: 'facultyTableBody',
      noResultsId: 'noSearchResults',
      badgeId: 'facultyCountBadge',
      total: <?php echo count(value: $facultyRecords); ?>,
      searchAttrs: ['searchName', 'searchEmail'],
      singularLabel: 'Member',
      pluralLabel: 'Members',
    });
  }
</script>

<?php require_once __DIR__ . '/../components/accounts/footer.php'; ?>
