<?php
  require __DIR__ . '/../bootstrap.php';

  $bootstrapData = bootstrapAccounts(options: [
    'require_login' => true,
    'required_roles' => ['admin'],
  ]);

  extract(array: $bootstrapData);
?>

<?php // Backend for Notification Manager
  function fetchNotificationRecords(PDO $db): array {
    try {
      $stmt = $db->query(query: 'SELECT id,
                                  notification_heading,
                                  notification_subheading,
                                  notification_expire_timestamp,
                                  notification_user_role,
                                  notification_batch_value
                          FROM notification_records
                          ORDER BY id DESC');
      return $stmt->fetchAll(mode: PDO::FETCH_ASSOC) ?: [];
    }
    catch (PDOException) { return []; }
  }

  function formatBatchLabel(string $code): string {
    [$grade, $board, $stream] = array_pad(array: explode(separator: '-', string: $code, limit: 3), length: 3, value: 'NULL');
    $roman = ['5'=>'V','6'=>'VI','7'=>'VII','8'=>'VIII','9'=>'IX','10'=>'X','11'=>'XI','12'=>'XII'];
    $gradeLabel = $roman[$grade] ?? $grade;
    $streamLabel = ($stream && $stream !== 'NULL') ? ' (' . ucfirst(string: strtolower(string: $stream)) . ')' : '';
    return $gradeLabel . ' ' . $board . $streamLabel;
  }

  $activeBatchesRaw  = retrieveActiveBatchlist(db: $db2);
  $activeBatchList   = json_decode(json: $activeBatchesRaw['value'] ?? '[]', associative: true) ?: [];

  // Create Notifications
  if (isset($_POST['createNotificationBtn'])) {
    $notificationHeading    = escapeOutput(value: $_POST['notification_heading'])          ?? null;
    $notificationSubheading = escapeOutput(value: $_POST['notification_subheading'])       ?? null;
    $notificationExpiry     = escapeOutput(value: $_POST['notification_expire_timestamp']) ?? null;
    $notificationRole       = escapeOutput(value: $_POST['notification_user_role'])        ?? null;
    $batches    = ($notificationRole === 'student' && isset($_POST['notification_batches']))
                    ? array_map(callback: 'htmlspecialchars', array: $_POST['notification_batches'])
                    : [];
    $batchValue = ($notificationRole === 'student') ? json_encode(value: $batches) : json_encode(value: []);
    $csrfToken  = escapeOutput(value: $_POST['csrf_token']) ?? null;

    if (validateCsrfToken(token: $csrfToken)) {
      unsetCsrfToken();

      $isValidNotification = true;

      if (empty($notificationHeading) || strlen(string: $notificationHeading) < 3) {
        setToast(message: 'Heading must be at least 3 characters.', type: 'danger', duration: 6000);
        $isValidNotification = false;
      }
      if ($isValidNotification && empty($notificationSubheading)) {
        setToast(message: 'Subheading cannot be empty.', type: 'danger', duration: 6000);
        $isValidNotification = false;
      }
      if ($isValidNotification && empty($notificationExpiry)) {
        setToast(message: 'Please select an expiry date and time.', type: 'danger', duration: 6000);
        $isValidNotification = false;
      }
      if ($isValidNotification && !in_array(needle: $notificationRole, haystack: ['faculty', 'student'], strict: true)) {
        setToast(message: 'Please select a valid target role.', type: 'danger', duration: 6000);
        $isValidNotification = false;
      }
      if ($isValidNotification && $notificationRole === 'student' && empty($batches)) {
        setToast(message: 'Please select at least one batch for student notifications.', type: 'danger', duration: 6000);
        $isValidNotification = false;
      }

      if ($isValidNotification) {
        $currentAttemptForInsertingNotificationRecord = 0;
        $maxRetriesForInsertingNotificationRecord     = 3;

        while ($currentAttemptForInsertingNotificationRecord < $maxRetriesForInsertingNotificationRecord) {
          try {
            $STMT_insertNotificationRecord = $db2->prepare(query: 'INSERT INTO notification_records
                                                          (notification_heading, notification_subheading, notification_expire_timestamp, notification_user_role, notification_batch_value)
                                                          VALUES (:heading, :subheading, :expiry, :role, :batches)');
            $STMT_insertNotificationRecord->bindValue(param: ':heading', value: $notificationHeading);
            $STMT_insertNotificationRecord->bindValue(param: ':subheading', value: $notificationSubheading);
            $STMT_insertNotificationRecord->bindValue(param: ':expiry', value: $notificationExpiry);
            $STMT_insertNotificationRecord->bindValue(param: ':role', value: $notificationRole);
            $STMT_insertNotificationRecord->bindValue(param: ':batches', value: $batchValue);
            $STMT_insertNotificationRecord->execute();

            setToast(message: 'Notification created successfully.', type: 'success', duration: 5000);
            break;
          }
          catch (PDOException $ex) {
            if (!isRetryablePdoException(ex: $ex)) {
              setToast(message: 'Failed to create notification. Please contact the system administrator.', type: 'danger');
              logAppError(db: $db2, usercode: null, url: getCurrentURL(), type: 'DATABASE', desc: 'Error creating notification: ' . $ex->getMessage());
              break;
            }
            $currentAttemptForInsertingNotificationRecord++;
            sleep(seconds: 3);
          }
        }
        if ($currentAttemptForInsertingNotificationRecord >= $maxRetriesForInsertingNotificationRecord) {
          setToast(message: 'Failed to create notification after multiple attempts. Please try again later.', type: 'danger');
        }
      }
    }
    else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
  }

  // Edit Notifications
  if (isset($_POST['editNotificationBtn'])) {
    $notificationEditID      = (int) (escapeOutput(value: $_POST['edit_notification_id'])          ?? 0);
    $notificationHeading     = escapeOutput(value: $_POST['edit_notification_heading'])             ?? null;
    $notificationSubheading  = escapeOutput(value: $_POST['edit_notification_subheading'])          ?? null;
    $notificationExpiry      = escapeOutput(value: $_POST['edit_notification_expire_timestamp'])    ?? null;
    $notificationRole        = escapeOutput(value: $_POST['edit_notification_user_role'])           ?? null;
    $notificationBatches     = ($notificationRole === 'student' && isset($_POST['edit_notification_batches']))
                      ? array_map(callback: 'htmlspecialchars', array: $_POST['edit_notification_batches'])
                      : [];
    $batchValue  = ($notificationRole === 'student') ? json_encode(value: $notificationBatches) : json_encode(value: []);
    $csrfToken   = escapeOutput(value: $_POST['csrf_token']) ?? null;

    if (validateCsrfToken(token: $csrfToken)) {
      unsetCsrfToken();

      $isValidNotification = true;

      if ($notificationEditID <= 0) { 
        setToast(message: 'Invalid notification record.', type: 'danger', duration: 6000);
        $isValidNotification = false; 
      }
      if ($isValidNotification && (empty($notificationHeading) || strlen(string: $notificationHeading) < 3)) {
        setToast(message: 'Heading must be at least 3 characters.', type: 'danger', duration: 6000);
        $isValidNotification = false;
      }
      if ($isValidNotification && empty($notificationSubheading)) {
        setToast(message: 'Subheading cannot be empty.', type: 'danger', duration: 6000);
        $isValidNotification = false;
      }
      if ($isValidNotification && empty($notificationExpiry)) {
        setToast(message: 'Please select an expiry date and time.', type: 'danger', duration: 6000);
        $isValidNotification = false;
      }
      if ($isValidNotification && !in_array(needle: $notificationRole, haystack: ['faculty', 'student'], strict: true)) {
        setToast(message: 'Please select a valid target role.', type: 'danger', duration: 6000);
        $isValidNotification = false;
      }
      if ($isValidNotification && $notificationRole === 'student' && empty($notificationBatches)) {
        setToast(message: 'Please select at least one batch for student notifications.', type: 'danger', duration: 6000);
        $isValidNotification = false;
      }

      if ($isValidNotification) {
        $currentAttemptForUpdatingNotificationRecord = 0;
        $maxRetriesForUpdatingNotificationRecord = 3;

        while ($currentAttemptForUpdatingNotificationRecord < $maxRetriesForUpdatingNotificationRecord) {
          try {
            $STMT_updateNotificationRecord = $db2->prepare(query: 'UPDATE notification_records
                                    SET notification_heading             = :heading,
                                        notification_subheading          = :subheading,
                                        notification_expire_timestamp    = :expiry,
                                        notification_user_role           = :role,
                                        notification_batch_value         = :batches
                                    WHERE id = :id
                                    LIMIT 1');
            $STMT_updateNotificationRecord->bindValue(param: ':heading', value: $notificationHeading);
            $STMT_updateNotificationRecord->bindValue(param: ':subheading', value: $notificationSubheading);
            $STMT_updateNotificationRecord->bindValue(param: ':expiry', value: $notificationExpiry);
            $STMT_updateNotificationRecord->bindValue(param: ':role', value: $notificationRole);
            $STMT_updateNotificationRecord->bindValue(param: ':batches', value: $batchValue);
            $STMT_updateNotificationRecord->bindValue(param: ':id', value: $notificationEditID, type: PDO::PARAM_INT);
            $STMT_updateNotificationRecord->execute();

            setToast(message: 'Notification updated successfully.', type: 'success', duration: 5000);
            break;
          }
          catch (PDOException $ex) {
            if (!isRetryablePdoException(ex: $ex)) {
              setToast(message: 'Failed to update notification. Please contact the system administrator.', type: 'danger');
              logAppError(db: $db2, usercode: null, url: getCurrentURL(), type: 'DATABASE', desc: 'Error updating notification: ' . $ex->getMessage());
              break;
            }
            $currentAttemptForUpdatingNotificationRecord++;
            sleep(seconds: 3);
          }
        }
        if ($currentAttemptForUpdatingNotificationRecord >= $maxRetriesForUpdatingNotificationRecord) {
          setToast(message: 'Failed to update notification after multiple attempts. Please try again later.', type: 'danger');
        }
      }
    }
    else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
  }

  // Delete Notifications
  if (isset($_POST['deleteNotificationBtn'])) {
    $notificationDeleteID  = (int) (escapeOutput(value: $_POST['delete_notification_id']) ?? 0);
    $csrfToken = escapeOutput(value: $_POST['csrf_token']) ?? null;

    if (validateCsrfToken(token: $csrfToken)) {
      unsetCsrfToken();

      if ($notificationDeleteID > 0) {
        $currentAttemptForDeletingNotificationRecord = 0;
        $maxRetriesForDeletingNotificationRecord = 3;

        while ($currentAttemptForDeletingNotificationRecord < $maxRetriesForDeletingNotificationRecord) {
          try {
            $STMT_deleteNotificationRecord = $db2->prepare(query: 'DELETE FROM notification_records WHERE id = :id LIMIT 1');
            $STMT_deleteNotificationRecord->bindValue(param: ':id', value: $notificationDeleteID, type: PDO::PARAM_INT);
            $STMT_deleteNotificationRecord->execute();

            setToast(message: 'Notification deleted successfully.', type: 'success', duration: 5000);
            break;
          }
          catch (PDOException $ex) {
            if (!isRetryablePdoException(ex: $ex)) {
              setToast(message: 'Failed to delete notification. Please contact the system administrator.', type: 'danger');
              logAppError(db: $db2, usercode: null, url: getCurrentURL(), type: 'DATABASE', desc: 'Error deleting notification: ' . $ex->getMessage());
              break;
            }
            $currentAttemptForDeletingNotificationRecord++;
            sleep(seconds: 3);
          }
        }
        if ($currentAttemptForDeletingNotificationRecord >= $maxRetriesForDeletingNotificationRecord) {
          setToast(message: 'Failed to delete notification after multiple attempts. Please try again later.', type: 'danger');
        }
      }
      else setToast(message: 'Invalid notification record.', type: 'danger', duration: 6000);
    }
    else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
  }

  $notificationRecords = fetchNotificationRecords(db: $db2);
  $csrfTokenValue      = htmlspecialchars(string: generateCsrfToken(), flags: ENT_QUOTES, encoding: 'UTF-8');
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
                  <div class="position-relative">
                    <span class="material-symbols-outlined position-absolute text-body-tertiary"
                          style="top:50%;right:1rem;transform:translateY(-50%);font-size:1.1rem;pointer-events:none;">search</span>
                    <label for="notifSearchInput">
                      <input type="search"
                             id="notifSearchInput"
                             class="form-control ps-5"
                             placeholder="Search by heading or subheading…"
                             autocomplete="off" />
                    </label>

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
                    <table class="table table-hover align-middle mb-0" id="notifTable">
                      <thead class="table-light">
                        <tr>
                          <th class="ps-4 py-3 fw-semibold text-body-secondary text-uppercase fs-xs">Notification</th>
                          <th class="py-3 fw-semibold text-body-secondary text-uppercase fs-xs">Target</th>
                          <th class="py-3 fw-semibold text-body-secondary text-uppercase fs-xs">Expires</th>
                          <th class="pe-4 py-3 fw-semibold text-body-secondary text-uppercase fs-xs">Actions</th>
                        </tr>
                      </thead>
                      <tbody id="notifTableBody">
                        <?php foreach ($notificationRecords as $record):
                          $notifId         = (int) ($record['id'] ?? 0);
                          $displayHeading  = escapeOutput(value: decodeOutput(value: $record['notification_heading']    ?? '—'));
                          $displaySub      = escapeOutput(value: decodeOutput(value: $record['notification_subheading'] ?? '—'));
                          $displayExpiry   = htmlspecialchars(string: $record['notification_expire_timestamp'] ?? '—', flags: ENT_QUOTES, encoding: 'UTF-8');
                          $displayRole     = htmlspecialchars(string: $record['notification_user_role']        ?? '—', flags: ENT_QUOTES, encoding: 'UTF-8');
                          $rawBatches      = json_decode(json: $record['notification_batch_value'] ?? '[]', associative: true) ?: [];
                          $batchLabels     = array_map(callback: 'formatBatchLabel', array: $rawBatches);
                          $isExpired       = !empty($displayExpiry) && strtotime(datetime: $displayExpiry) < time();
                          $batchDataAttr   = htmlspecialchars(string: json_encode(value: $rawBatches), flags: ENT_QUOTES, encoding: 'UTF-8');
                        ?>
                        <tr data-search-heading="<?php echo strtolower(string: $displayHeading); ?>"
                            data-search-sub="<?php echo strtolower(string: $displaySub); ?>">
                          <td class="ps-4 py-3">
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
                                  <div class="fs-xs text-body-tertiary"><?php echo implode(separator: ', ', array: array_map(callback: 'htmlspecialchars', array: $batchLabels)); ?></div>
                                <?php endif; ?>
                              </div>
                            <?php endif; ?>
                          </td>
                          <td class="py-3">
                            <span class="<?php echo $isExpired ? 'text-danger' : 'text-body-secondary'; ?> fs-xs">
                              <?php echo $displayExpiry; ?>
                              <?php if ($isExpired): ?>
                                <span class="badge bg-danger-subtle text-danger rounded-pill px-2 ms-1">Expired</span>
                              <?php endif; ?>
                            </span>
                          </td>
                          <td class="pe-4 py-3">
                            <div class="d-flex align-items-center gap-2">
                              <button type="button"
                                      class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-1 px-3"
                                      onclick="openEditModal(this)"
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
                              <button type="button"
                                      class="btn btn-sm btn-outline-danger d-flex align-items-center gap-1 px-3"
                                      onclick="openDeleteModal(this)"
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

                  <div>
                    <label class="form-label fw-semibold fs-sm mb-1" for="notification_heading">Heading</label>
                    <input class="form-control"
                            id="notification_heading"
                            type="text"
                            name="notification_heading"
                            placeholder="Enter notification heading..."
                            value="<?php echo htmlspecialchars(string: $_POST['notification_heading'] ?? '', flags: ENT_QUOTES, encoding: 'UTF-8'); ?>"
                            required />
                  </div>

                  <div>
                    <label class="form-label fw-semibold fs-sm mb-1" for="notification_subheading">Subheading</label>
                    <textarea class="form-control"
                              id="notification_subheading"
                              name="notification_subheading"
                              rows="2"
                              maxlength="255"
                              placeholder="Enter notification subheading..."
                              required><?php echo htmlspecialchars(string: $_POST['notification_subheading'] ?? '', flags: ENT_QUOTES, encoding: 'UTF-8'); ?></textarea>
                  </div>

                  <div>
                    <label class="form-label fw-semibold fs-sm mb-1" for="notification_expire_timestamp">Expiry Date &amp; Time</label>
                    <input class="form-control"
                            id="notification_expire_timestamp"
                            type="datetime-local"
                            name="notification_expire_timestamp"
                            value="<?php echo htmlspecialchars(string: $_POST['notification_expire_timestamp'] ?? '', flags: ENT_QUOTES, encoding: 'UTF-8'); ?>"
                            required />
                  </div>

                  <div>
                    <label class="form-label fw-semibold fs-sm mb-1" for="notification_user_role">Target Role</label>
                    <select class="form-select"
                            id="notification_user_role"
                            name="notification_user_role"
                            onchange="toggleBatchSection(this.value, 'create')"
                            required>
                      <option value="" disabled <?php echo empty($_POST['notification_user_role']) ? 'selected' : ''; ?>>Select role…</option>
                      <option value="faculty" <?php echo (($_POST['notification_user_role'] ?? '') === 'faculty') ? 'selected' : ''; ?>>Faculty</option>
                      <option value="student" <?php echo (($_POST['notification_user_role'] ?? '') === 'student') ? 'selected' : ''; ?>>Student</option>
                    </select>
                  </div>

                  <!-- Batch selector (student only) -->
                  <div id="create_batch_section" class="<?php echo (($_POST['notification_user_role'] ?? '') === 'student') ? '' : 'd-none'; ?>">
                    <label class="form-label fw-semibold fs-sm mb-2">Target Batches</label>
                    <?php if (!empty($activeBatchList)): ?>
                      <div class="border rounded-3 p-3 d-flex flex-column gap-2" style="max-height:200px;overflow-y:auto;">
                        <?php foreach ($activeBatchList as $batchCode): ?>
                          <div class="form-check">
                            <input class="form-check-input"
                                    type="checkbox"
                                    name="notification_batches[]"
                                    id="create_batch_<?php echo htmlspecialchars(string: $batchCode, flags: ENT_QUOTES, encoding: 'UTF-8'); ?>"
                                    value="<?php echo htmlspecialchars(string: $batchCode, flags: ENT_QUOTES, encoding: 'UTF-8'); ?>"
                                    <?php echo (isset($_POST['notification_batches']) && in_array(needle: $batchCode, haystack: $_POST['notification_batches'])) ? 'checked' : ''; ?> />
                            <label class="form-check-label fs-sm" for="create_batch_<?php echo htmlspecialchars(string: $batchCode, flags: ENT_QUOTES, encoding: 'UTF-8'); ?>">
                              <?php echo htmlspecialchars(string: formatBatchLabel(code: $batchCode), flags: ENT_QUOTES, encoding: 'UTF-8'); ?>
                            </label>
                          </div>
                        <?php endforeach; ?>
                      </div>
                      <div class="d-flex gap-2 mt-2">
                        <button type="button" class="btn btn-link btn-sm p-0 fs-xs text-decoration-none" onclick="toggleAllBatches('create', true)">Select All</button>
                        <span class="text-body-tertiary fs-xs">·</span>
                        <button type="button" class="btn btn-link btn-sm p-0 fs-xs text-decoration-none" onclick="toggleAllBatches('create', false)">Deselect All</button>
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

              <input type="hidden" name="csrf_token" value="<?php echo $csrfTokenValue; ?>">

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
      <button type="button" class="ci-dialog__close" onclick="closeDialog('editNotifDialog')" aria-label="Close"></button>
    </div>
    <div class="ci-dialog__body d-flex flex-column gap-3">

      <input type="hidden" name="edit_notification_id" id="edit_notification_id">

      <div>
        <label class="form-label fw-semibold fs-sm mb-1" for="edit_notification_heading">Heading</label>
        <input class="form-control" id="edit_notification_heading" type="text" name="edit_notification_heading" required />
      </div>

      <div>
        <label class="form-label fw-semibold fs-sm mb-1" for="edit_notification_subheading">Subheading</label>
        <textarea class="form-control" id="edit_notification_subheading" name="edit_notification_subheading" rows="2" maxlength="255"></textarea>
      </div>

      <div>
        <label class="form-label fw-semibold fs-sm mb-1" for="edit_notification_expire_timestamp">Expiry Date &amp; Time</label>
        <input class="form-control" id="edit_notification_expire_timestamp" type="datetime-local" name="edit_notification_expire_timestamp" required />
      </div>

      <div>
        <label class="form-label fw-semibold fs-sm mb-1" for="edit_notification_user_role">Target Role</label>
        <select class="form-select" id="edit_notification_user_role" name="edit_notification_user_role"
                onchange="toggleBatchSection(this.value, 'edit')" required>
          <option value="faculty">Faculty</option>
          <option value="student">Student</option>
        </select>
      </div>

      <div id="edit_batch_section" class="d-none">
        <label class="form-label fw-semibold fs-sm mb-2">Target Batches</label>
        <?php if (!empty($activeBatchList)): ?>
          <div class="border rounded-3 p-3 d-flex flex-column gap-2" style="max-height:200px;overflow-y:auto;" id="edit_batch_list">
            <?php foreach ($activeBatchList as $batchCode): ?>
              <div class="form-check">
                <input class="form-check-input edit-batch-check"
                        type="checkbox"
                        name="edit_notification_batches[]"
                        id="edit_batch_<?php echo htmlspecialchars(string: $batchCode, flags: ENT_QUOTES, encoding: 'UTF-8'); ?>"
                        value="<?php echo htmlspecialchars(string: $batchCode, flags: ENT_QUOTES, encoding: 'UTF-8'); ?>" />
                <label class="form-check-label fs-sm" for="edit_batch_<?php echo htmlspecialchars(string: $batchCode, flags: ENT_QUOTES, encoding: 'UTF-8'); ?>">
                  <?php echo htmlspecialchars(string: formatBatchLabel(code: $batchCode), flags: ENT_QUOTES, encoding: 'UTF-8'); ?>
                </label>
              </div>
            <?php endforeach; ?>
          </div>
          <div class="d-flex gap-2 mt-2">
            <button type="button" class="btn btn-link btn-sm p-0 fs-xs text-decoration-none" onclick="toggleAllBatches('edit', true)">Select All</button>
            <span class="text-body-tertiary fs-xs">·</span>
            <button type="button" class="btn btn-link btn-sm p-0 fs-xs text-decoration-none" onclick="toggleAllBatches('edit', false)">Deselect All</button>
          </div>
        <?php else: ?>
          <div class="text-body-secondary fs-sm border rounded-3 p-3">
            No active batches available.
          </div>
        <?php endif; ?>
      </div>

    </div>
    <div class="ci-dialog__footer">
      <button type="button" class="btn btn-outline-secondary rounded-pill px-4" onclick="closeDialog('editNotifDialog')">Cancel</button>
      <input type="hidden" name="csrf_token" value="<?php echo $csrfTokenValue; ?>">
      <button type="submit" name="editNotificationBtn" class="btn btn-primary rounded-pill px-4">Save Changes</button>
    </div>
  </form>
</dialog>

<!-- DELETE DIALOG -->
<dialog class="ci-dialog ci-dialog--sm" id="deleteNotifDialog" aria-labelledby="deleteNotifDialogTitle">
  <form method="POST" action="./">
    <div class="ci-dialog__header">
      <h5 class="fw-semibold mb-0" id="deleteNotifDialogTitle">Delete Notification</h5>
      <button type="button" class="ci-dialog__close" onclick="closeDialog('deleteNotifDialog')" aria-label="Close"></button>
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
      <button type="button" class="btn btn-outline-secondary rounded-pill px-4" onclick="closeDialog('deleteNotifDialog')">Cancel</button>
      <input type="hidden" name="csrf_token" value="<?php echo $csrfTokenValue; ?>">
      <button type="submit" name="deleteNotificationBtn" class="btn btn-danger rounded-pill px-4">Delete</button>
    </div>
  </form>
</dialog>

<script type="text/javascript" src="../library/js/utils.js"></script>

<script>
  function toggleBatchSection(role, prefix) {
    const section = document.getElementById(prefix + '_batch_section');
    if (!section) return;
    role === 'student' ? section.classList.remove('d-none') : section.classList.add('d-none');
  }

  function toggleAllBatches(prefix, state) {
    const checks = prefix === 'edit'
      ? document.querySelectorAll('.edit-batch-check')
      : document.querySelectorAll('[name="notification_batches[]"]');
    checks.forEach(c => c.checked = state);
  }

  function openEditModal(btn) {
    const { id, heading, sub, expiry, role, batches } = btn.dataset;

    document.getElementById('edit_notification_id').value                  = id;
    document.getElementById('edit_notification_heading').value             = heading;
    document.getElementById('edit_notification_subheading').value         = sub;
    document.getElementById('edit_notification_expire_timestamp').value   = expiry;
    document.getElementById('edit_notification_user_role').value          = role;

    toggleBatchSection(role, 'edit');

    const selectedBatches = JSON.parse(batches || '[]');
    document.querySelectorAll('.edit-batch-check').forEach(function (chk) {
      chk.checked = selectedBatches.includes(chk.value);
    });

    openDialog('editNotifDialog');
  }

  function openDeleteModal(btn) {
    const { id, heading } = btn.dataset;
    document.getElementById('delete_notification_id').value          = id;
    document.getElementById('delete_notif_heading_display').textContent = heading + '?';
    openDialog('deleteNotifDialog');
  }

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
</script>

<?php require_once __DIR__ . '/../components/accounts/footer.php'; ?>
