<?php
  require __DIR__ . '/../bootstrap.php';

  $bootstrapData = bootstrapAccounts(
    options: ['require_login' => true, 'required_roles' => ['admin']]);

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
    $enteredName = escapeOutput(value: $_POST['faculty_name']) ?? null;
    $enteredEmail = escapeOutput(value: $_POST['faculty_email']) ?? null;
    $csrfToken = escapeOutput(value: $_POST['csrf_token']) ?? null;
    $rawPairsJson = $_POST['faculty_batch_subject_map'] ?? '[]';
    $rawPairs = json_decode(json: $rawPairsJson, associative: true) ?: [];

    $validPairs = buildValidPairs(rawPairs: $rawPairs, activeBatchlist: $activeBatchList, activeSubjects: $activeSubjectsList);
    $batchValue = json_encode(value: $validPairs);

    if (validateCSRFToken(token: $csrfToken)) { // CSRF Validation
      unsetCsrfToken();

      if (empty($validPairs)) {
        setToast(message: 'Please select at least one batch for this faculty member.', type: 'danger');
      }
      elseif (!validateEmail(email: $enteredEmail)) {
        $facultyEmailValidationStatus = 'is-invalid';
        $facultyEmailHelpText = buildFieldError(message: 'Please enter a valid email address.');
      }
      elseif (checkUserRecord(db1: $db1, tname: 'faculty_details', conditions: ['faculty_email' => $enteredEmail], db2: $db2)) {
        $facultyEmailValidationStatus = 'is-invalid';
        $facultyEmailHelpText = buildFieldError(message: 'This email address is already associated with another faculty member.');
      }
      else {
        $generatedCode = generateReferenceCode();
        $hashedPassword = password_hash(password: $generatedCode, algo: PASSWORD_DEFAULT);
        $creationTimestamp = getCurrentTimestamp();
        insertFacultyRecords(db1: $db1, email: $enteredEmail, name: $enteredName, password: $hashedPassword, refCode: $generatedCode, batchDetails: $batchValue, timestamp: $creationTimestamp, db2: $db2);
      }
    }
    else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
  }

  // Backend for Faculty Account Editing (using Dialog Box)
  if (isset($_POST['editFacultyBtn'])) {
    $editId = (int)(escapeOutput(value: $_POST['edit_faculty_id']) ?? 0);
    $editName = escapeOutput(value: $_POST['edit_faculty_name']) ?? null;
    $editEmail = escapeOutput(value: $_POST['edit_faculty_email']) ?? null;
    $editUsername = escapeOutput(value: $_POST['edit_faculty_username']) ?? null;
    $editBio = escapeOutput(value: $_POST['edit_faculty_bio']) ?? null;
    $editActivation = (int)isset($_POST['edit_faculty_account_activation_status']);
    $csrfToken = escapeOutput(value: $_POST['csrf_token']) ?? null;

    $rawEditPairs = json_decode(json: $_POST['edit_faculty_batch_subject_map'] ?? '[]', associative: true) ?: [];
    $editValidPairs = buildValidPairs(rawPairs: $rawEditPairs, activeBatchlist: $activeBatchList, activeSubjects: $activeSubjectsList);
    $editBatchValue = json_encode(value: $editValidPairs);

    if (validateCSRFToken(token: $csrfToken)) { // CSRF Validation
      unsetCsrfToken();

      if ($editId <= 0) {
        setToast(message: 'Invalid faculty record. Please try again.', type: 'danger');
      }
      elseif ((empty($editName) || strlen(string: $editName) < 2)) {
        setToast(message: 'Please enter a valid full name (min. 2 characters).', type: 'danger');
      }
      elseif (!validateEmail(email: $editEmail)) {
        setToast(message: 'Please enter a valid email address.', type: 'danger');
      }
      elseif (empty($editValidPairs)) {
        setToast(message: 'Please select at least one batch and subject combination for this faculty member.', type: 'danger');
      }
      elseif ($editUsername !== '' && !validateUsername(username: $editUsername)) {
        setToast(message: 'Please enter a valid username.', type: 'danger');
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
          updateFacultyRecords(db1: $db1, editId: $editId, editName: $editName, editEmail: $editEmail, finalUsername: $finalUsername, finalBio: $finalBio, editActivation: $editActivation, editBatchValue: $editBatchValue, db2: $db2);
        }
      }
    }
    else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
  }

  // Backend for Faculty Account Deletion (using Dialog Box)
  if (isset($_POST['deleteFacultyBtn'])) {
    $deleteId = (int)(escapeOutput(value: $_POST['delete_faculty_id']) ?? null);
    $csrfToken = escapeOutput(value: $_POST['csrf_token']) ?? null;

    if (validateCSRFToken(token: $csrfToken)) { // CSRF Validation
      unsetCsrfToken();

      if (!is_null(value: $deleteId)) {
        deleteFacultyRecord(db1: $db1, db2: $db2, deleteId: $deleteId);
      }
      else setToast(message: 'Invalid faculty record. Please try again.', type: 'danger');
    }
    else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
  }

  $facultyRecords = fetchFacultyRecords(db: $db1, db2: $db2);
  $csrfTokenValue = htmlspecialchars(string: generateCsrfToken(), flags: ENT_QUOTES, encoding: 'UTF-8');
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
                      <label for="facultySearchInput">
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
                            <th class="py-3 fw-semibold text-body-secondary text-uppercase fs-xs">Share Credentials</th>
                            <th class="pe-4 py-3 fw-semibold text-body-secondary text-uppercase fs-xs">Actions</th>
                          </tr>
                        </thead>
                        <tbody id="facultyTableBody">
                          <?php foreach ($facultyRecords as $record):
                            $facultyId = (int)($record['faculty_id'] ?? 0);
                            $displayFacultyName = htmlspecialchars(string: $record['faculty_name'] ?? '—', flags: ENT_QUOTES, encoding: 'UTF-8');
                            $displayFacultyEmail = htmlspecialchars(string: $record['faculty_email'] ?? '—', flags: ENT_QUOTES, encoding: 'UTF-8');
                            $displayFacultyUsercode = htmlspecialchars(string: $record['faculty_usercode'] ?? '—', flags: ENT_QUOTES, encoding: 'UTF-8');
                            $displayFacultyUsername = htmlspecialchars(string: $record['faculty_username'] ?? '', flags: ENT_QUOTES, encoding: 'UTF-8');
                            $displayFacultyBio = htmlspecialchars_decode(string: $record['faculty_bio'] ?? '', flags: ENT_QUOTES);
                            $displayReferenceCode = htmlspecialchars(string: $record['faculty_reference_code'] ?? '', flags: ENT_QUOTES, encoding: 'UTF-8');
                            $displayBatchValue = htmlspecialchars(string: $record['faculty_batch_subject_map'] ?? '[]', flags: ENT_QUOTES, encoding: 'UTF-8');
                            $displayCreationTs = htmlspecialchars(string: $record['faculty_account_creation_timestamp'] ?? '—', flags: ENT_QUOTES, encoding: 'UTF-8');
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
                                    <?php echo strtoupper(string: substr(string: $record['faculty_name'] ?? '?', offset: 0, length: 1)); ?>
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
                              <td class="py-3">
                                <?php if ($hasCredentials): ?>
                                  <div class="d-flex align-items-center gap-2">
                                    <button
                                      type="button"
                                      class="btn btn-sm d-flex align-items-center gap-1 p-1"
                                      onclick="shareViaEmail(this)"
                                      data-name="<?php echo $displayFacultyName; ?>"
                                      data-email="<?php echo $displayFacultyEmail; ?>"
                                      data-usercode="<?php echo $displayFacultyUsercode; ?>"
                                      data-refcode="<?php echo $displayReferenceCode; ?>"
                                      data-batches="<?php echo $displayBatchValue; ?>"
                                      title="Send credentials via Email">
                                      <svg height="36" width="36" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" fill="#000000">
                                        <g>
                                          <path d="M13.025 17H3.707l5.963-5.963L12 12.83l2.33-1.794 1.603 1.603a5.463 5.463 0 0 1 1.004-.41l-1.808-1.808L21 5.9v6.72a5.514 5.514 0 0 1 1 .64V5.5A1.504 1.504 0 0 0 20.5 4h-17A1.504 1.504 0 0 0 2 5.5v11A1.5 1.5 0 0 0 3.5 18h9.525c-.015-.165-.025-.331-.025-.5s.01-.335.025-.5zM3 16.293V5.901l5.871 4.52zM20.5 5c.009 0 .016.005.025.005L12 11.57 3.475 5.005c.009 0 .016-.005.025-.005zm-2 8a4.505 4.505 0 0 0-4.5 4.5 4.403 4.403 0 0 0 .05.5 4.49 4.49 0 0 0 4.45 4h.5v-1h-.5a3.495 3.495 0 0 1-3.45-3 3.455 3.455 0 0 1-.05-.5 3.498 3.498 0 0 1 5.947-2.5H20v.513A2.476 2.476 0 0 0 18.5 15a2.5 2.5 0 1 0 1.733 4.295A1.497 1.497 0 0 0 23 18.5v-1a4.555 4.555 0 0 0-4.5-4.5zm0 6a1.498 1.498 0 0 1-1.408-1 1.483 1.483 0 0 1-.092-.5 1.5 1.5 0 0 1 3 0 1.483 1.483 0 0 1-.092.5 1.498 1.498 0 0 1-1.408 1zm3.5-.5a.5.5 0 0 1-1 0v-3.447a3.639 3.639 0 0 1 1 2.447z"></path>
                                          <path fill="none" d="M0 0h24v24H0z"></path>
                                        </g>
                                      </svg>
                                    </button>
                                    <button
                                      type="button"
                                      class="btn btn-sm d-flex align-items-center gap-1 p-1"
                                      onclick="shareViaWhatsApp(this)"
                                      data-name="<?php echo $displayFacultyName; ?>"
                                      data-email="<?php echo $displayFacultyEmail; ?>"
                                      data-usercode="<?php echo $displayFacultyUsercode; ?>"
                                      data-refcode="<?php echo $displayReferenceCode; ?>"
                                      data-batches="<?php echo $displayBatchValue; ?>"
                                      title="Send credentials via WhatsApp">
                                      <svg height="36" width="36" xmlns="http://www.w3.org/2000/svg" aria-label="WhatsApp" role="img" viewBox="0 0 512 512" fill="#000000">
                                        <g id="SVGRepo_bgCarrier" stroke-width="0"></g>
                                        <g id="SVGRepo_tracerCarrier" stroke-linecap="round" stroke-linejoin="round"></g>
                                        <g id="SVGRepo_iconCarrier">
                                          <rect width="512" height="512" rx="15%" fill="#25d366"></rect>
                                          <path fill="#25d366" stroke="#ffffff" stroke-width="26" d="M123 393l14-65a138 138 0 1150 47z"></path>
                                          <path fill="#ffffff" d="M308 273c-3-2-6-3-9 1l-12 16c-3 2-5 3-9 1-15-8-36-17-54-47-1-4 1-6 3-8l9-14c2-2 1-4 0-6l-12-29c-3-8-6-7-9-7h-8c-2 0-6 1-10 5-22 22-13 53 3 73 3 4 23 40 66 59 32 14 39 12 48 10 11-1 22-10 27-19 1-3 6-16 2-18"></path>
                                        </g>
                                      </svg>
                                  </div>

                                <?php else: ?>
                                  <span class="text-body-tertiary fst-italic fs-sm">—</span>

                                <?php endif; ?>
                              </td>
                              <td class="pe-4 py-3">
                                <div class="d-flex align-items-center gap-2">
                                  <button
                                    type="button"
                                    class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-1 px-3"
                                    onclick="openEditModal(this)"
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
                                    onclick="openDeleteModal(this)"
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
                      <label class="visually-hidden" for="faculty_name">Full Name</label>
                      <input
                        class="form-control <?php echo $facultyNameValidationStatus ?? null; ?>"
                        id="faculty_name"
                        type="text"
                        name="faculty_name"
                        placeholder="Enter Full Name..."
                        value="<?php echo htmlspecialchars(string: $_POST['faculty_name'] ?? '', flags: ENT_QUOTES, encoding: 'UTF-8'); ?>"
                        required/>
                      <div class="form-text">
                        <?php echo $facultyNameHelpText ?? 'Enter the faculty member\'s full name.'; ?>
                      </div>
                    </div>

                    <div class="mb-0">
                      <label class="visually-hidden" for="faculty_email">Email Address</label>
                      <input
                        class="form-control <?php echo $facultyEmailValidationStatus ?? null; ?>"
                        id="faculty_email"
                        type="email"
                        name="faculty_email"
                        placeholder="Enter Email Address..."
                        value="<?php echo htmlspecialchars(string: $_POST['faculty_email'] ?? '', flags: ENT_QUOTES, encoding: 'UTF-8'); ?>"
                        required/>
                      <div class="form-text">
                        <?php echo $facultyEmailHelpText ?? 'This will be used for login and communication.'; ?>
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
                        <label for="pickerBatch" class="col">
                          <select class="form-select form-select-sm" id="pickerBatch">
                            <option value="">Select batch...</option>
                            <?php foreach ($activeBatchList as $code): ?>
                              <option value="<?php echo htmlspecialchars(string: $code, flags: ENT_QUOTES, encoding: 'UTF-8'); ?>">
                                <?php echo htmlspecialchars(string: formatBatchLabel(code: $code), flags: ENT_QUOTES, encoding: 'UTF-8'); ?>
                              </option>
                            <?php endforeach; ?>
                          </select>
                        </label>

                        <label for="pickerSubject" class="col">
                          <select class="form-select form-select-sm" id="pickerSubject">
                            <option value="">Select subject...</option>
                            <?php foreach ($activeSubjectsList as $subj): ?>
                              <option value="<?php echo htmlspecialchars(string: $subj, flags: ENT_QUOTES, encoding: 'UTF-8'); ?>">
                                <?php echo htmlspecialchars(string: $subj, flags: ENT_QUOTES, encoding: 'UTF-8'); ?>
                              </option>
                            <?php endforeach; ?>
                          </select>
                        </label>

                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="addBatchSubjectPair('create')">Add</button>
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

                <input type="hidden" name="csrf_token" value="<?php echo $csrfTokenValue; ?>">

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
        <button type="button" class="ci-dialog__close" onclick="closeDialog('editFacultyDialog')" aria-label="Close"></button>
      </div>
      <div class="ci-dialog__body">

        <input type="hidden" name="edit_faculty_id" id="edit_faculty_id">

        <div class="mb-3">
          <label class="form-label fw-semibold fs-sm mb-1" for="edit_faculty_name">Full Name</label>
          <input
            class="form-control"
            id="edit_faculty_name"
            type="text"
            name="edit_faculty_name"
            placeholder="Enter Full Name..."
            required/>
        </div>

        <div class="mb-3">
          <label class="form-label fw-semibold fs-sm mb-1" for="edit_faculty_email">Email Address</label>
          <input
            class="form-control"
            id="edit_faculty_email"
            type="email"
            name="edit_faculty_email"
            placeholder="Enter Email Address..."
            required/>
        </div>

        <div class="mb-3">
          <label class="form-label fw-semibold fs-sm mb-1" for="edit_faculty_username">
            Username
            <span class="text-body-tertiary fw-normal">(optional)</span>
          </label>
          <input
            class="form-control"
            id="edit_faculty_username"
            type="text"
            name="edit_faculty_username"
            placeholder="Enter Username..."/>
          <div class="form-text">Leave blank to keep unset.</div>
        </div>

        <div class="mb-3">
          <label class="form-label fw-semibold fs-sm mb-1" for="edit_faculty_bio">
            Bio
            <span class="text-body-tertiary fw-normal">(optional)</span>
          </label>
          <textarea
            class="form-control"
            id="edit_faculty_bio"
            name="edit_faculty_bio"
            rows="2"
            maxlength="255"
            placeholder="Short bio..."></textarea>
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
          <label class="form-label fw-semibold fs-sm mb-2">Assigned Batches & Subjects</label>
          <?php if (!empty($activeBatchList) && !empty($activeSubjectsList)): ?>
            <div class="d-flex gap-2 mb-3">
              <label for="editPickerBatch" class="col">
                <select class="form-select form-select-sm" id="editPickerBatch">
                  <option value="">Select batch...</option>
                  <?php foreach ($activeBatchList as $code): ?>
                    <option value="<?php echo htmlspecialchars(string: $code, flags: ENT_QUOTES, encoding: 'UTF-8'); ?>">
                      <?php echo htmlspecialchars(string: formatBatchLabel(code: $code), flags: ENT_QUOTES, encoding: 'UTF-8'); ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </label>

              <label for="editPickerSubject" class="col">
                <select class="form-select form-select-sm" id="editPickerSubject">
                  <option value="">Select subject...</option>
                  <?php foreach ($activeSubjectsList as $subj): ?>
                    <option value="<?php echo htmlspecialchars(string: $subj, flags: ENT_QUOTES, encoding: 'UTF-8'); ?>">
                      <?php echo htmlspecialchars(string: $subj, flags: ENT_QUOTES, encoding: 'UTF-8'); ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </label>

              <button type="button" class="btn btn-sm btn-outline-primary" onclick="addBatchSubjectPair('edit')">Add</button>
            </div>
            <div id="pairChipContainer_edit" class="d-flex flex-wrap gap-2 border rounded-3 p-3" style="min-height:50px;"></div>
            <input type="hidden" name="edit_faculty_batch_subject_map" id="edit_faculty_batch_subject_map">
          <?php else: ?>
            <div class="text-body-secondary fs-sm border rounded-3 p-3">No active batches/subjects available.</div>
          <?php endif; ?>
        </div>
      </div>
      <div class="ci-dialog__footer">
        <button type="button" class="btn btn-outline-secondary rounded-pill px-4" onclick="closeDialog('editFacultyDialog')">Cancel</button>
        <input type="hidden" name="csrf_token" value="<?php echo $csrfTokenValue; ?>">
        <button type="submit" name="editFacultyBtn" class="btn btn-primary rounded-pill px-4">Save Changes</button>
      </div>
    </form>
  </dialog>

  <!-- DELETION DIALOG BOX -->
  <dialog class="ci-dialog ci-dialog--sm" id="deleteFacultyDialog" aria-labelledby="deleteDialogTitle">
    <form method="POST" action="./">
      <div class="ci-dialog__header">
        <h5 class="fw-semibold mb-0" id="deleteDialogTitle">Delete Faculty Record</h5>
        <button type="button" class="ci-dialog__close" onclick="closeDialog('deleteFacultyDialog')" aria-label="Close"></button>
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
        <button type="button" class="btn btn-outline-secondary rounded-pill px-4" onclick="closeDialog('deleteFacultyDialog')">Cancel</button>
        <input type="hidden" name="csrf_token" value="<?php echo $csrfTokenValue; ?>">
        <button type="submit" name="deleteFacultyBtn" class="btn btn-danger rounded-pill px-4">Delete</button>
      </div>
    </form>
  </dialog>

  <script type="text/javascript" src="../library/js/utils.js"></script>

  <script type="text/javascript">
    // Credential sharing
    function buildCredentialMessage(name, email, usercode, refCode) {
      return `Dear ${name},\n\nYour faculty account at Career Institute has been created successfully. Please find your login credentials below.\n\nLogin Details:\n  Email Address : ${email}\n  Temporary Password : ${refCode}\n  User Code : ${usercode}\n\nPlease log in at your earliest convenience and change your password from the account settings.\n\nBest regards,\nCareer Institute`;
    }

    function shareViaEmail(btn) {
      const {
        name,
        email,
        usercode,
        refcode
      } = btn.dataset;
      const subject = encodeURIComponent('Your Career Institute Faculty Account — Login Credentials');
      const body = encodeURIComponent(buildCredentialMessage(name, email, usercode, refcode));
      window.location.href = `mailto:${email}?subject=${subject}&body=${body}`;
    }

    function shareViaWhatsApp(btn) {
      const {
        name,
        email,
        usercode,
        refcode
      } = btn.dataset;
      const text = encodeURIComponent(buildCredentialMessage(name, email, usercode, refcode));
      window.open(`https://wa.me/?text=${text}`, '_blank');
    }

    function htmlspecialchars_decode(string, quote_style = 'ENT_COMPAT') {
      if (!string) return '';

      let str = string;

      str = str.replace(/&amp;/g, '&'); // decode first layer

      str = str.replace(/&lt;/g, '<')
        .replace(/&gt;/g, '>');

      if (quote_style !== 'ENT_NOQUOTES') {
        str = str.replace(/&quot;/g, '"');
      }

      if (quote_style === 'ENT_QUOTES') {
        str = str.replace(/&#0*39;/g, "'");
      }

      return str;
    }

    const pairState = {create: [], edit: []};

    function renderChips(mode) {
      const container = document.getElementById('pairChipContainer_' + mode);
      container.innerHTML = '';
      pairState[mode].forEach((pair, idx) => {
        const chip = document.createElement('span');
        chip.className = 'badge bg-primary-subtle text-primary rounded-pill px-3 py-2 d-flex align-items-center gap-2';
        chip.innerHTML = `${formatBatchLabelJS(pair.batch)} — ${pair.subject}
        <button type="button" class="btn-close btn-close-sm" style="font-size:.6rem;" onclick="removePair('${mode}', ${idx})"></button>`;
        container.appendChild(chip);
      });
      document.getElementById((mode === 'create' ? 'faculty_batch_subject_map' : 'edit_faculty_batch_subject_map')).value = JSON.stringify(pairState[mode]);
    }

    // Edit dialog
    function openEditModal(btn) {
      const {
        id,
        name,
        email,
        username,
        bio,
        activated,
        batches
      } = btn.dataset;
      document.getElementById('edit_faculty_id').value = id;
      document.getElementById('edit_faculty_name').value = name;
      document.getElementById('edit_faculty_email').value = email;
      document.getElementById('edit_faculty_username').value = username;
      document.getElementById('edit_faculty_bio').value = htmlspecialchars_decode(bio);
      document.getElementById('edit_faculty_account_activation_status').checked = activated === '1';

      pairState.edit = JSON.parse(batches || '[]');
      renderChips('edit');

      openDialog('editFacultyDialog');
    }

    // Delete dialog
    function openDeleteModal(btn) {
      const {
        id,
        name
      } = btn.dataset;
      document.getElementById('delete_faculty_id').value = id;
      document.getElementById('delete_faculty_name_display').textContent = name + '?';
      openDialog('deleteFacultyDialog');
    }

    function addBatchSubjectPair(mode) {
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
    }

    function removePair(mode, idx) {
      pairState[mode].splice(idx, 1);
      renderChips(mode);
    }

    // crude client-side label formatter mirroring PHP's formatBatchLabel()
    function formatBatchLabelJS(code) {
      const roman = {5: 'V', 6: 'VI', 7: 'VII', 8: 'VIII', 9: 'IX', 10: 'X', 11: 'XI', 12: 'XII'};
      const [grade, board, stream] = code.split('-');
      const g = roman[grade] || grade;
      const s = (stream && stream !== 'NULL') ? ` (${stream.charAt(0).toUpperCase() + stream.slice(1).toLowerCase()})` : '';
      return `${g} ${board}${s}`;
    }

    // Live search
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
  </script>

<?php require_once __DIR__ . '/../components/accounts/footer.php'; ?>
