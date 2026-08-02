<?php // Bootstrapper + Page Worker Integration
  require __DIR__ . '/../bootstrap.php';

  $bootstrapData = bootstrapAccounts(
    options: [
      'require_login' => true,
      'required_roles' => ['admin'], // Admin only
    ]
  );

  extract(array: $bootstrapData);

  require __DIR__ . '/../functions/workers/notifications.php';
?>

<?php // Backend for Notification Manager
  $activeBatchesRaw  = retrieveActiveBatchlist(db2: $db2);
  $activeBatchList   = json_decode(json: $activeBatchesRaw['value'] ?? '[]', associative: true) ?: [];

  // Create Notifications
  if (isset($_POST['createNotificationBtn'])) {
    $notificationHeading    = normalizeInput(value: $_POST['notification_heading']          ?? '');
    $notificationSubheading = normalizeInput(value: $_POST['notification_subheading']       ?? '');
    $notificationExpiry     = normalizeInput(value: $_POST['notification_expire_timestamp'] ?? '');
    $notificationRole       = normalizeInput(value: $_POST['notification_user_role']        ?? '');

    $rawBatches = ($notificationRole === 'student' && isset($_POST['notification_batches']) && is_array(value: $_POST['notification_batches'])) ? $_POST['notification_batches'] : [];
    $rawPairs = array_map(callback: fn($b) => ['batch' => $b, 'subject' => 'NA'], array: $rawBatches);
    $validPairs = buildValidPairs(rawPairs: $rawPairs, activeBatchlist: $activeBatchList, activeSubjects: ['NA']);
    $batches = array_column(array: $validPairs, column_key: 'batch');

    $batchValue = ($notificationRole === 'student') ? json_encode(value: $batches) : json_encode(value: []);
    $csrfTokenValue  = normalizeInput(value: $_POST['csrf_token'] ?? '');

    if (validateCSRFToken(token: $csrfTokenValue)) { // CSRF Validation
      unsetCsrfToken(token: $csrfTokenValue);

      $isValidNotification = true;

      if (!validateDoublyCappedRequiredText(text: $notificationHeading)) {
        setToast(message: 'Notification Heading cannot be empty.', type: 'danger');
        $isValidNotification = false;
      }
      if ($isValidNotification && !validateDoublyCappedRequiredText(text: $notificationSubheading)) {
        setToast(message: 'Notification Subheading cannot be empty.', type: 'danger');
        $isValidNotification = false;
      }
      if ($isValidNotification && !validateDatetimeLocalFormat(datetime: $notificationExpiry)) {
        setToast(message: 'Please select a valid expiry date and time.', type: 'danger');
        $isValidNotification = false;
      }
      if ($isValidNotification && !in_array(needle: $notificationRole, haystack: ['faculty', 'student'], strict: true)) {
        setToast(message: 'Please select a valid target role.', type: 'danger');
        $isValidNotification = false;
      }
      if ($isValidNotification && $notificationRole === 'student' && empty($batches)) {
        setToast(message: 'Please select at least one batch for student notifications.', type: 'danger');
        $isValidNotification = false;
      }

      if ($isValidNotification) {
        // Creates a notification record for the selected audience.
        createNotificationRecord(
          db2: $db2,
          notificationHeading: $notificationHeading,
          notificationSubheading: $notificationSubheading,
          notificationExpiry: $notificationExpiry,
          notificationRole: $notificationRole,
          batchValue: $batchValue
        );
      }
    }
    else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
    redirectTo(url: './');
  }

  // Edit Notifications
  if (isset($_POST['editNotificationBtn'])) {
    $notificationEditID      = (int) ($_POST['edit_notification_id'] ?? 0);
    $notificationHeading     = normalizeInput(value: $_POST['edit_notification_heading'] ?? '');
    $notificationSubheading  = normalizeInput(value: $_POST['edit_notification_subheading'] ?? '');
    $notificationExpiry      = normalizeInput(value: $_POST['edit_notification_expire_timestamp'] ?? '');
    $notificationRole        = normalizeInput(value: $_POST['edit_notification_user_role'] ?? '');

    $rawEditBatches = ($notificationRole === 'student' && isset($_POST['edit_notification_batches']) && is_array(value: $_POST['edit_notification_batches'])) ? $_POST['edit_notification_batches'] : [];
    $rawEditPairs = array_map(callback: fn($b) => ['batch' => $b, 'subject' => 'NA'], array: $rawEditBatches);
    $validEditPairs = buildValidPairs(rawPairs: $rawEditPairs, activeBatchlist: $activeBatchList, activeSubjects: ['NA']);
    $notificationBatches = array_column(array: $validEditPairs, column_key: 'batch');

    $batchValue  = ($notificationRole === 'student') ? json_encode(value: $notificationBatches) : json_encode(value: []);
    $csrfTokenValue   = normalizeInput(value: $_POST['csrf_token'] ?? '');

    if (validateCSRFToken(token: $csrfTokenValue)) { // CSRF Validation
      unsetCsrfToken(token: $csrfTokenValue);

      $isValidNotification = true;

      if (!validateNonZeroInteger(value: $notificationEditID)) {
        setToast(message: 'Invalid notification record.', type: 'danger');
        $isValidNotification = false;
      }
      if ($isValidNotification && !validateDoublyCappedRequiredText(text: $notificationHeading)) {
        setToast(message: 'Notification Heading cannot be empty.', type: 'danger');
        $isValidNotification = false;
      }
      if ($isValidNotification && !validateDoublyCappedRequiredText(text: $notificationSubheading)) {
        setToast(message: 'Notification Subheading cannot be empty.', type: 'danger');
        $isValidNotification = false;
      }
      if ($isValidNotification && !validateDatetimeLocalFormat(datetime: $notificationExpiry)) {
        setToast(message: 'Please select a valid expiry date and time.', type: 'danger');
        $isValidNotification = false;
      }
      if ($isValidNotification && !in_array(needle: $notificationRole, haystack: ['faculty', 'student'], strict: true)) {
        setToast(message: 'Please select a valid target role.', type: 'danger');
        $isValidNotification = false;
      }
      if ($isValidNotification && $notificationRole === 'student' && empty($notificationBatches)) {
        setToast(message: 'Please select at least one batch for student notifications.', type: 'danger');
        $isValidNotification = false;
      }

      if ($isValidNotification) {
        // Updates the selected notification record.
        updateNotificationRecord(
          db2: $db2,
          notificationEditID: $notificationEditID,
          notificationHeading: $notificationHeading,
          notificationSubheading: $notificationSubheading,
          notificationExpiry: $notificationExpiry,
          notificationRole: $notificationRole,
          batchValue: $batchValue
        );
      }
    }
    else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
    redirectTo(url: './');
  }

  // Delete Notifications
  if (isset($_POST['deleteNotificationBtn'])) {
    $notificationDeleteID  = (int) ($_POST['delete_notification_id'] ?? 0);
    $csrfTokenValue = isset($_POST['csrf_token']) ? normalizeInput(value: $_POST['csrf_token']) : null;

    if (validateCSRFToken(token: $csrfTokenValue)) { // CSRF Validation
      unsetCsrfToken(token: $csrfTokenValue);

      if (validateNonZeroInteger(value: $notificationDeleteID)) {// Deletes the selected notification record.
        deleteNotificationRecord(
          db2: $db2,
          notificationDeleteID: $notificationDeleteID
        );
      }
      else setToast(message: 'Invalid notification record.', type: 'danger');
    }
    else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
    redirectTo(url: './');
  }

  // Fetches notification records for admin display.
  $notificationRecords = fetchNotificationRecords(db2: $db2, currentUsercode: $_SESSION['usercode'] ?? null);
  $csrfTokenValue = generateCsrfToken();
?>

<?php // Headers
  $page_title = "Notification Manager | Career Institute";
  require_once '../components/accounts/header.php'; 

  $breadcrumb_url_1   = '../dashboard/';
  $breadcrumb_title_1 = 'Dashboard';

  $breadcrumb_url_active   = './';
  $breadcrumb_title_active = 'Notification Manager';

  require_once '../components/breadcrumb.php';
?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<section class="flex-grow-1 justify-content-start">
  <div class="container-xxl d-flex flex-column">

    <div class="row g-4 align-items-start justify-content-center">
      <div class="col-12 px-8 py-8">
        <div class="row mb-5">
          <div class="col-12">
            <h2 class="fw-bold mb-1">Notification Manager</h2>
            <p class="text-body-secondary mb-0">Create and manage notifications for faculty and student batches.</p>
          </div>
        </div>

        <div class="row g-4">
          <!-- LEFT: Records Table -->
          <div class="col-12 col-xl-8">
            <div class="card border shadow-lg">
              <div class="card-header py-3">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                  <div>
                    <h3 class="mb-0 fw-semibold">Notification Records</h3>
                    <small class="text-body-secondary">All active and scheduled notifications</small>
                  </div>
                  <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2 fs-sm" id="notifCountBadge">
                    <?php echo count(value: $notificationRecords); ?> <?php echo count(value: $notificationRecords) === 1 ? 'Record' : 'Records'; ?>
                  </span>
                </div>

                <?php if (!empty($notificationRecords)): ?>
                  <div class="position-relative form-group">
                    <span class="material-symbols-outlined position-absolute text-body-tertiary"
                          style="top:50%;right:1rem;transform:translateY(-50%);font-size:1.1rem;pointer-events:none;">search</span>
                    <label class="form-label visually-hidden" for="notifSearchInput"></label>
                    <input
                      type="search"
                      id="notifSearchInput"
                      class="form-control form-control-sm ps-5"
                      placeholder="Search by heading or subheading…"
                      autocomplete="off" />

                  </div>
                <?php endif; ?>
              </div>

              <div class="card-body p-0">
                <?php if (empty($notificationRecords)): ?>
                  <div class="text-center py-7 px-4">
                    <span class="material-symbols-outlined text-body-tertiary mb-3" style="font-size:3rem;">notifications_off</span>
                    <p class="fw-semibold mb-1">No Notifications Found</p>
                    <p class="text-body-secondary fs-sm mb-0">Use the form on the right to create the first notification.</p>
                  </div>

                <?php else: ?>
                  <div class="table-responsive">
                    <table class="table table-striped table-hover align-start mb-0" id="notifTable">
                      <thead class="table-light">
                        <tr>
                          <th class="ps-4 pe-0 py-3 fw-semibold text-body-secondary text-uppercase fs-xs">Notification</th>
                          <th class="py-3 fw-semibold text-body-secondary text-uppercase fs-xs">Target</th>
                          <th class="px-0 py-3 fw-semibold text-body-secondary text-uppercase fs-xs">Expires</th>
                          <th class="pe-4 py-3 fw-semibold text-body-secondary text-uppercase fs-xs">Actions</th>
                        </tr>
                      </thead>
                      <tbody id="notifTableBody">
                        <?php foreach ($notificationRecords as $record):
                          $notifId         = (int) ($record['id'] ?? 0);
                          $displayHeading  = escapeOutput(value: $record['notification_heading'] ?? '—');
                          $displaySub      = escapeOutput(value: $record['notification_subheading'] ?? '—');
                          $displayExpiry   = escapeOutput(value: $record['notification_expire_timestamp'] ?? '—');
                          $displayRole     = escapeOutput(value: $record['notification_user_role'] ?? '—');
                          $rawBatches      = json_decode(json: $record['notification_batch_value'] ?? '[]', associative: true) ?: [];
                          $batchLabels     = array_map(callback: 'formatBatchLabel', array: $rawBatches);
                          $isExpired       = !empty($record['notification_expire_timestamp']) && strtotime(datetime: $record['notification_expire_timestamp']) < time();
                          $batchDataAttr   = escapeOutput(value: json_encode(value: $rawBatches));
                        ?>
                        <tr data-search-heading="<?php echo strtolower(string: $displayHeading); ?>"
                            data-search-sub="<?php echo strtolower(string: $displaySub); ?>">
                          <td class="ps-4 pe-0 py-3">
                            <div class="fw-semibold lh-sm"><?php echo $displayHeading; ?></div>
                            <div class="text-body-secondary fs-xs mt-1"><?php echo $displaySub; ?></div>
                          </td>
                          <td class="py-3">
                            <?php if ($displayRole === 'faculty'): ?>
                              <span class="badge bg-info-subtle text-info rounded-pill px-3">Faculty</span>
                            <?php else: ?>
                              <div>
                                <span class="badge bg-secondary-subtle text-secondary rounded-pill px-3 mb-1">Students</span>
                                <?php if (!empty($batchLabels)): ?>
                                  <div class="fs-xs text-body-tertiary"><?php echo implode(separator: ', ', array: array_map(callback: 'escapeOutput', array: $batchLabels)); ?></div>
                                <?php endif; ?>
                              </div>
                            <?php endif; ?>
                          </td>
                          <td class="px-0 py-3">
                            <span class="<?php echo $isExpired ? 'text-danger' : 'text-body-secondary'; ?> fs-xs">
                              <?php echo $displayExpiry; ?>
                              <?php if ($isExpired): ?>
                                <span class="badge bg-danger-subtle text-danger rounded-pill px-2 ms-1">Expired</span>
                              <?php endif; ?>
                            </span>
                          </td>
                          <td class="pe-4 py-3">
                            <div class="d-flex flex-column align-items-center gap-2">
                              <button type="button"
                                      class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-1 px-3 py-1"
                                      data-action="open-edit-modal"
                                      data-id="<?php echo $notifId; ?>"
                                      data-heading="<?php echo $displayHeading; ?>"
                                      data-sub="<?php echo $displaySub; ?>"
                                      data-expiry="<?php echo $displayExpiry; ?>"
                                      data-role="<?php echo $displayRole; ?>"
                                      data-batches="<?php echo $batchDataAttr; ?>"
                                      title="Edit this notification">
                                <svg width="13" height="13" fill="currentColor" viewBox="0 0 16 16">
                                  <path d="M12.854.146a.5.5 0 0 0-.707 0L10.5 1.793 14.207 5.5l1.647-1.646a.5.5 0 0 0 0-.708zm.646 6.061L9.793 2.5 3.293 9H3.5a.5.5 0 0 1 .5.5v.5h.5a.5.5 0 0 1 .5.5v.5h.5a.5.5 0 0 1 .5.5v.5h.5a.5.5 0 0 1 .5.5v.207zm-7.468 7.468A.5.5 0 0 1 6 13.5V13h-.5a.5.5 0 0 1-.5-.5V12h-.5a.5.5 0 0 1-.5-.5V11h-.5a.5.5 0 0 1-.5-.5V10h-.5a.5.5 0 0 1-.175-.032l-.179.178a.5.5 0 0 0-.11.168l-2 5a.5.5 0 0 0 .65.65l5-2a.5.5 0 0 0 .168-.11z"/>
                                </svg>
                                Edit
                              </button>
                              <button
                                type="button"
                                class="btn btn-sm btn-outline-danger d-flex align-items-center gap-1 px-3 py-1"
                                data-action="open-delete-modal"
                                data-id="<?php echo $notifId; ?>"
                                data-heading="<?php echo $displayHeading; ?>"
                                title="Delete this notification">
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

                    <div id="noSearchResults" class="text-center py-7 px-4 d-none">
                      <span class="material-symbols-outlined text-body-tertiary mb-3" style="font-size:3rem;">search_off</span>
                      <p class="fw-semibold mb-1">No Results Found</p>
                      <p class="text-body-secondary fs-sm mb-0">No notification matches your search query.</p>
                    </div>
                  </div>
                <?php endif; ?>
              </div>
            </div>
          </div>

          <!-- RIGHT: Create Form -->
          <div class="col-12 col-xl-4">
            <form class="d-flex flex-column gap-4" method="POST" action="./">

              <div class="card border shadow-lg">
                <div class="card-header py-3">
                  <h4 class="mb-0 fw-semibold">New Notification</h4>
                  <small class="text-body-secondary">Fill in the details to publish a notification</small>
                </div>
                <div class="card-body p-4 d-flex flex-column gap-3">

                  <div class="form-floating">
                    <input
                      class="form-control"
                      id="notification_heading"
                      type="text"
                      name="notification_heading"
                      placeholder="Enter notification heading..."
                      minlength="1"
                      maxlength="255"
                      pattern="^[a-zA-Z0-9 \-:,.&()'!#/?+]{1,255}$"
                      title="Notification Heading must be between 1 and 255 characters"
                      value="<?php echo escapeOutput(value: $_POST['notification_heading'] ?? ''); ?>"
                      required />
                    <label class="form-label" for="notification_heading">
                      Notification Heading
                      <span class="text-danger">*</span>
                    </label>
                  </div>

                  <div class="form-floating">
                    <textarea class="form-control"
                              id="notification_subheading"
                              name="notification_subheading"
                              style="height: 80px"
                              minlength="1"
                              maxlength="255"
                              title="Upto 255 characters long. Only alphanumeric and basic punctuation allowed."
                              placeholder="Enter notification subheading..."
                              required><?php echo escapeOutput(value: $_POST['notification_subheading'] ?? ''); ?></textarea>
                    <label class="form-label" for="notification_subheading">
                      Notification Subheading
                      <span class="text-danger">*</span>
                    </label>
                  </div>

                  <div class="form-floating">
                    <input
                      class="form-control"
                      id="notification_expire_timestamp"
                      type="text"
                      name="notification_expire_timestamp"
                      placeholder="DD - MM - YYYY HH:MM"
                      pattern="^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$"
                      title="Format required: YYYY-MM-DD HH:MM"
                      value="<?php echo escapeOutput(value: $_POST['notification_expire_timestamp'] ?? ''); ?>"
                      required />
                    <label class="form-label" for="notification_expire_timestamp">
                      Notification Expiry Timestamp
                      <span class="text-danger">*</span>
                    </label>
                  </div>

                  <div class="form-floating">
                    <select class="form-select"
                            id="notification_user_role"
                            name="notification_user_role"
                            data-action="toggle-batch-section"
                            data-prefix="create"
                            required>
                      <option value="" disabled <?php echo empty($_POST['notification_user_role']) ? 'selected' : ''; ?>>Select role…</option>
                      <option value="faculty" <?php echo escapeOutput(value: (($_POST['notification_user_role'] ?? '') === 'faculty') ? 'selected' : ''); ?>>Faculty</option>
                      <option value="student" <?php echo escapeOutput(value: (($_POST['notification_user_role'] ?? '') === 'student') ? 'selected' : ''); ?>>Student</option>
                    </select>
                    <label class="form-label" for="notification_user_role">
                      Notification Target Role
                      <span class="text-danger">*</span>
                    </label>
                  </div>

                  <!-- Batch selector (student only) -->
                  <div id="create_batch_section" class="<?php echo (($_POST['notification_user_role'] ?? '') === 'student') ? '' : 'd-none'; ?>">
                    <span class="fw-semibold fs-sm mb-2">Target Batches</span>
                    <?php if (!empty($activeBatchList)): ?>
                      <div class="border rounded-3 p-3 d-flex flex-column gap-2" style="max-height:200px;overflow-y:auto;">
                        <?php foreach ($activeBatchList as $batchCode): ?>
                          <div class="form-check">
                            <input
                              class="form-check-input"
                              type="checkbox"
                              name="notification_batches[]"
                              id="create_batch_<?php echo escapeOutput(value: $batchCode); ?>"
                              value="<?php echo escapeOutput(value: $batchCode); ?>"
                              <?php echo (isset($_POST['notification_batches']) && in_array(needle: $batchCode, haystack: $_POST['notification_batches'])) ? 'checked' : ''; ?> />
                            <label class="form-check-label" for="create_batch_<?php echo escapeOutput(value: $batchCode); ?>">
                              <?php echo escapeOutput(value: formatBatchLabel(code: $batchCode)); ?>
                            </label>
                          </div>
                        <?php endforeach; ?>
                      </div>
                      <div class="d-flex gap-2 mt-2">
                        <button
                          type="button"
                          class="btn btn-link btn-sm p-0 fs-xs text-decoration-none"
                          data-action="toggle-all-batches"
                          data-prefix="create"
                          data-state="true">
                          Select All
                        </button>
                        <span class="text-body-tertiary fs-xs">·</span>
                        <button
                          type="button"
                          class="btn btn-link btn-sm p-0 fs-xs text-decoration-none"
                          data-action="toggle-all-batches"
                          data-prefix="create"
                          data-state="false">
                          Deselect All
                        </button>
                      </div>
                    <?php else: ?>
                      <div class="text-body-secondary fs-sm border rounded-3 p-3">
                        <span class="material-symbols-outlined align-middle" style="font-size:1rem;">info</span>
                        No active batches found. Please activate batches from the App Configurator first.
                      </div>
                    <?php endif; ?>
                  </div>

                </div>
              </div>

              <input type="hidden" name="csrf_token" value="<?= escapeOutput(value: $csrfTokenValue); ?>">

              <button class="btn btn-primary rounded-pill w-100" name="createNotificationBtn" type="submit">
                Publish Notification
              </button>

            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- EDIT DIALOG -->
<dialog class="ci-dialog" id="editNotifDialog" aria-labelledby="editNotifDialogTitle">
  <form method="POST" action="./">
    <div class="ci-dialog__header">
      <div>
        <h5 class="fw-semibold mb-0" id="editNotifDialogTitle">Edit Notification</h5>
        <small class="text-body-secondary">Changes are saved immediately on submit.</small>
      </div>
      <button
        type="button"
        class="ci-dialog__close"
        data-action="close-dialog"
        data-target="editNotifDialog"
        aria-label="Close"></button>
    </div>
    <div class="ci-dialog__body d-flex flex-column gap-3">

      <input type="hidden" name="edit_notification_id" id="edit_notification_id">

      <div>
        <div class="form-floating">
          <input
            class="form-control"
            id="edit_notification_heading"
            type="text"
            name="edit_notification_heading"
            placeholder="Heading"
            minlength="1"
            maxlength="255"
            pattern="^[a-zA-Z0-9 \-:,.&()'!#/?+]{1,255}$"
            title="Notification Heading must be between 1 and 255 characters"
            required />
          <label class="form-label" for="edit_notification_heading">Heading</label>
        </div>
      </div>

      <div>
        <div class="form-floating">
          <textarea
            class="form-control"
            id="edit_notification_subheading"
            name="edit_notification_subheading"
            placeholder="Subheading"
            style="height: 80px"
            maxlength="255"></textarea>
          <label class="form-label" for="edit_notification_subheading">Subheading</label>
        </div>
      </div>

      <div>
        <div class="form-floating">
          <textarea
            class="form-control"
            id="edit_notification_subheading"
            name="edit_notification_subheading"
            placeholder="Subheading"
            style="height: 80px"
            maxlength="255"></textarea>
          <label class="form-label" for="edit_notification_subheading">Subheading</label>
        </div>
      </div>

      <div>
        <div class="form-floating">
          <select
            class="form-select"
            id="edit_notification_user_role"
            name="edit_notification_user_role"
            data-action="toggle-batch-section"
            data-prefix="edit"
            required>
            <option value="faculty">Faculty</option>
            <option value="student">Student</option>
          </select>
          <label class="form-label" for="edit_notification_user_role">Target Role</label>
        </div>
      </div>

      <div id="edit_batch_section" class="d-none">
        <label class="form-label">Target Batches</label>
        <?php if (!empty($activeBatchList)): ?>
          <div class="border rounded-3 p-3 d-flex flex-column gap-2" style="max-height:200px;overflow-y:auto;" id="edit_batch_list">
            <?php foreach ($activeBatchList as $batchCode): ?>
              <div class="form-check">
                <input
                  class="form-check-input edit-batch-check"
                  type="checkbox"
                  name="edit_notification_batches[]"
                  id="create_batch_<?php echo escapeOutput(value: $batchCode); ?>"
                  value="<?php echo escapeOutput(value: $batchCode); ?>">
                <label class="form-check-label" for="create_batch_<?php echo escapeOutput(value: $batchCode); ?>">
                  <?php echo escapeOutput(value: formatBatchLabel(code: $batchCode)); ?>
                </label>
              </div>
            <?php endforeach; ?>
          </div>
          <div class="d-flex gap-2 mt-2">
            <button
              type="button"
              class="btn btn-link btn-sm p-0 fs-xs text-decoration-none"
              data-action="toggle-all-batches"
              data-prefix="edit"
              data-state="true">
              Select All
            </button>
            <span class="text-body-tertiary fs-xs">·</span>
            <button
              type="button"
              class="btn btn-link btn-sm p-0 fs-xs text-decoration-none"
              data-action="toggle-all-batches"
              data-prefix="edit"
              data-state="false">
              Deselect All
            </button>
          </div>
        <?php else: ?>
          <div class="text-body-secondary fs-sm border rounded-3 p-3">
            No active batches available.
          </div>
        <?php endif; ?>
      </div>

    </div>
    <div class="ci-dialog__footer">
      <button
        type="button"
        class="btn btn-outline-secondary rounded-pill px-4"
        data-action="close-dialog"
        data-target="editNotifDialog">
        Cancel
      </button>
      <input type="hidden" name="csrf_token" value="<?= escapeOutput(value: $csrfTokenValue); ?>">
      <button
        type="submit"
        name="editNotificationBtn"
        class="btn btn-primary rounded-pill px-4">
        Save Changes
      </button>
    </div>
  </form>
</dialog>

<!-- DELETE DIALOG -->
<dialog class="ci-dialog ci-dialog--sm" id="deleteNotifDialog" aria-labelledby="deleteNotifDialogTitle">
  <form method="POST" action="./">
    <div class="ci-dialog__header">
      <h5 class="fw-semibold mb-0" id="deleteNotifDialogTitle">Delete Notification</h5>
      <button
        type="button"
        class="ci-dialog__close"
        data-action="close-dialog"
        data-target="deleteNotifDialog"
        aria-label="Close"></button>
    </div>
    <div class="ci-dialog__body">
      <p class="mb-1">Are you sure you want to delete the notification</p>
      <p class="fw-semibold mb-3" id="delete_notif_heading_display">—</p>
      <p class="text-danger fs-sm mb-0 d-flex align-items-start gap-1">
        <span class="material-symbols-outlined mt-1" style="font-size:1rem;">warning</span>
        This action is permanent and cannot be undone.
      </p>
      <input type="hidden" name="delete_notification_id" id="delete_notification_id">
    </div>
    <div class="ci-dialog__footer">
      <button
        type="button"
        class="btn btn-outline-secondary rounded-pill px-4"
        data-action="close-dialog"
        data-target="deleteNotifDialog">
        Cancel
      </button>
      <input type="hidden" name="csrf_token" value="<?= escapeOutput(value: $csrfTokenValue); ?>">
      <button
        type="submit"
        name="deleteNotificationBtn"
        class="btn btn-danger rounded-pill px-4">
        Delete
      </button>
    </div>
  </form>
</dialog>

<script type="text/javascript" src="../library/js/utils.js" nonce="<?= escapeOutput(value: CSP_NONCE); ?>"></script>

<script type="text/javascript" nonce="<?= escapeOutput(value: CSP_NONCE); ?>">
  document.addEventListener('DOMContentLoaded', function() {
    flatpickr("#notification_expire_timestamp", {
      enableTime: true,
      dateFormat: "Y-m-d\\TH:i",   // The format sent to the backend (matches your regex pattern)
      altInput: true,              // Creates a hidden input for backend, shows formatted input to user
      altFormat: "d-m-Y  H:i",  // The visual format the user sees
      time_24hr: true,
      allowInput: true             // Allows users to type directly into the field
    });
  });
</script>

<script type="text/javascript" nonce="<?= escapeOutput(value: CSP_NONCE); ?>">

  document.addEventListener('change', function(e) {
    const batchToggle = e.target.closest('[data-action="toggle-batch-section"]');
    if (batchToggle) {
      const prefix = batchToggle.getAttribute('data-prefix');
      const role = batchToggle.value;
      const section = document.getElementById(prefix + '_batch_section');
      if (section) {
        role === 'student' ? section.classList.remove('d-none') : section.classList.add('d-none');
      }
    }
  });

  document.addEventListener('click', function(e) {
    const toggleAllBtn = e.target.closest('[data-action="toggle-all-batches"]');
    if (toggleAllBtn) {
      const prefix = toggleAllBtn.getAttribute('data-prefix');
      const state = toggleAllBtn.getAttribute('data-state') === 'true';
      const checks = prefix === 'edit'
        ? document.querySelectorAll('.edit-batch-check')
        : document.querySelectorAll('[name="notification_batches[]"]');
      checks.forEach(c => c.checked = state);
      return;
    }

    const editModalBtn = e.target.closest('[data-action="open-edit-modal"]');
    if (editModalBtn) {
      const { id, heading, sub, expiry, role, batches } = editModalBtn.dataset;

      document.getElementById('edit_notification_id').value                = id;
      document.getElementById('edit_notification_heading').value           = heading;
      document.getElementById('edit_notification_subheading').value        = sub;
      document.getElementById('edit_notification_expire_timestamp').value = expiry;
      document.getElementById('edit_notification_user_role').value        = role;

      const section = document.getElementById('edit_batch_section');
      if (section) {
        role === 'student' ? section.classList.remove('d-none') : section.classList.add('d-none');
      }

      const selectedBatches = JSON.parse(batches || '[]');
      document.querySelectorAll('.edit-batch-check').forEach(function (chk) {
        chk.checked = selectedBatches.includes(chk.value);
      });

      if (typeof openDialog === 'function') {
        openDialog('editNotifDialog');
      } else {
        const dialog = document.getElementById('editNotifDialog');
        if (dialog instanceof HTMLDialogElement) dialog.showModal();
      }
      return;
    }

    const deleteModalBtn = e.target.closest('[data-action="open-delete-modal"]');
    if (deleteModalBtn) {
      const { id, heading } = deleteModalBtn.dataset;
      document.getElementById('delete_notification_id').value = id;
      document.getElementById('delete_notif_heading_display').textContent = heading + '?';

      if (typeof openDialog === 'function') {
        openDialog('deleteNotifDialog');
      } else {
        const dialog = document.getElementById('deleteNotifDialog');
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
      inputId:      'notifSearchInput',
      tableBodyId:  'notifTableBody',
      noResultsId:  'noSearchResults',
      badgeId:      'notifCountBadge',
      total:        <?php echo count(value: $notificationRecords); ?>,
      searchAttrs:  ['searchHeading', 'searchSub'],
      singularLabel: 'Record',
      pluralLabel:   'Records',
    });
  }
</script>

<script type="text/javascript" src="https://cdn.jsdelivr.net/npm/flatpickr" nonce="<?= escapeOutput(value: CSP_NONCE); ?>"></script>

<?php require_once __DIR__ . '/../components/accounts/footer.php'; ?>
