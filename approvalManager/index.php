<?php // Bootstrapper + Page Worker Integration
  require __DIR__ . '/../bootstrap.php';

  $bootstrapData = bootstrapAccounts(
    options: [
      'require_login' => true,
      'required_roles' => ['admin'] // Admin only
    ]
  );

  extract(array: $bootstrapData);

  require __DIR__ . '/../functions/workers/approvalManager.php';
?>

<?php // Backend for Approvals
  $approvalRecords = fetchApprovalRecords(db1: $db1, db2: $db2); // By Default, Display Approval List

  // Approve Button Logic
  if (isset($_POST['approveStudentRecord'])) {
    $approvedEmail = isset($_POST['approved_email']) ? normalizeInput(value: $_POST['approved_email']) : null;
    $csrfTokenValue = isset($_POST['csrf_token']) ? normalizeInput(value: $_POST['csrf_token']) : null;

    if (validateCSRFToken(token: $csrfTokenValue)) { // CSRF Validation
      unsetCsrfToken(token: $csrfTokenValue);

      $fetchedUserRecord = null;

      if (validateEmail($approvedEmail)) {
        foreach ($approvalRecords as $record) {
          if ($record['approval_email'] === $approvedEmail) {
            $fetchedUserRecord = $record;
            break;
          }
        }

        if (is_null(value: $fetchedUserRecord)) {
          setToast(message: 'User not found.', type: 'danger');
        }
        else {
          $approvedName                         = $fetchedUserRecord['approval_name'];
          $approvedPassword                     = $fetchedUserRecord['approval_password'];
          $approvedFatherName                   = $fetchedUserRecord['approval_father_name'];
          $approvedBatchDetails                 = $fetchedUserRecord['approval_batch_details'];
          $approvedEmailCommunicationPreference = $fetchedUserRecord['approval_opted_email_communication'];

          // Inserts Approval User Record into Students Table
          approveStudentRecord(
            db1: $db1,
            approvedEmail: $approvedEmail,
            approvedName: $approvedName,
            approvedPassword: $approvedPassword,
            approvedFatherName: $approvedFatherName,
            approvedBatchDetails: $approvedBatchDetails,
            hasOptedEmailCommunication: $approvedEmailCommunicationPreference,
            db2: $db2
          );
        }
      }
      else setToast(message: 'Student to be approved could not be validated. Please try again.', type: 'danger');
    }
    else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
    redirectTo(url: './');
  }

  // Deletion Button Logic
  if (isset($_POST['deleteApprovalRecord'])) {
    $deleteEmail = isset($_POST['delete_email']) ? normalizeInput(value: $_POST['delete_email']) : null;
    $csrfTokenValue = isset($_POST['csrf_token']) ? normalizeInput(value: $_POST['csrf_token']) : null;

    if (validateCSRFToken(token: $csrfTokenValue)) { // CSRF Validation
      unsetCsrfToken(token: $csrfTokenValue);

      if (validateEmail($deleteEmail)) { // Deletes Approval User Record
        deleteApprovalUser(db1: $db1, deleteEmail: $deleteEmail, db2: $db2);
      }
      else setToast(message: 'Student to be deleted could not be validated. Please try again.', type: 'danger');
    }
    else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
    redirectTo(url: './');
  }

  $approvalRecords = fetchApprovalRecords(db1: $db1, db2: $db2);
  $csrfTokenValue = generateCsrfToken();
?>

<?php // Headers
  $page_title = "Approvals | Career Institute";

  require_once '../components/accounts/header.php';

  $breadcrumb_url_1 = '../dashboard/';
  $breadcrumb_title_1 = 'Dashboard';
  $breadcrumb_url_active = './';
  $breadcrumb_title_active = 'Approvals';

  require_once '../components/breadcrumb.php';
?>

  <section class="flex-grow-1 justify-content-start">
    <div class="container-xxl d-flex flex-column">
      <div class="row gx-0 align-items-center justify-content-center">
        <div class="col-12 px-8 py-8">

          <div class="mb-6">
            <h2 class="fw-bold mb-1">Pending Approvals</h2>
            <p class="text-body-secondary mb-0">Review and approve student registration requests.</p>
          </div>

          <?php if (!empty($approvalRecords)): ?>

            <!-- Search Box -->
            <div class="mb-4 d-flex align-items-center gap-3">
              <div class="position-relative form-group mb-0" style="max-width:420px;">
                <span
                  class="material-symbols-outlined position-absolute text-body-tertiary"
                  style="top:50%;right:.75rem;transform:translateY(-50%);font-size:1.1rem;pointer-events:none;">
                  search
                </span>
                <label class="form-label visually-hidden" for="approvalSearchInput"></label>
                <input
                  type="search"
                  id="approvalSearchInput"
                  class="form-control form-control-sm ps-5"
                  placeholder="Search by name or email…"
                  autocomplete="off"/>
              </div>
              <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2 fs-sm" id="approvalCountBadge">
                <?php echo count(value: $approvalRecords); ?> Pending
              </span>
            </div>

            <?php
            $excludedColumns = ['approval_password', 'approval_IP_address', 'approval_rate_limiting_timestamp'];

            $columns = array_filter(
              array: array_keys(array: $approvalRecords[0]), callback: fn($col) => !in_array(needle: $col, haystack: $excludedColumns, strict: true));
            ?>

            <!-- Table -->
            <div class="table-responsive">
              <table class="table table-hover table-striped table-sm align-start text-center" id="approvalTable">

                <!-- THEAD -->
                <thead class="table-dark">
                  <tr>
                    <?php foreach ($columns as $column): ?>
                      <th>
                        <?php
                          if ($column === 'approval_opted_email_communication') {
                            echo 'Email Pref.';
                          } else {
                            echo escapeOutput(
                              value: ucwords(string: str_replace(search: '_', replace: ' ', subject: preg_replace(pattern: '/^approval_/', replacement: '', subject: $column)))
                            );
                          }
                        ?>
                      </th>
                    <?php endforeach; ?>
                    <th>Actions</th>
                  </tr>
                </thead>

                <!-- TBODY -->
                <tbody id="approvalTableBody">
                  <?php foreach ($approvalRecords as $record):
                    $rowEmail = $record['approval_email'] ?? '';
                    $rowName = $record['approval_name'] ?? '';
                    ?>
                    <tr
                      data-search-email="<?php echo escapeOutput(value: strtolower(string: $rowEmail)); ?>"
                      data-search-name="<?php echo escapeOutput(value: strtolower(string: $rowName)); ?>">

                      <?php foreach ($columns as $column): ?>
                        <td class="align-middle">
                          <?php
                            if (checkForEquality(value1: $column, value2: 'approval_batch_details', equalityType: 'strict')) {
                              echo escapeOutput(value: prettyPrintClassCode(code: $record[$column] ?? ''));
                            }
                            elseif (checkForEquality(value1: $column, value2: 'approval_opted_email_communication', equalityType: 'strict')) {
                              if (!empty($record[$column])) {
                                echo '<span class="badge bg-success-subtle text-success rounded-pill px-2 py-1 fs-xs">Opted</span>';
                              } else {
                                echo '<span class="text-body-tertiary">—</span>';
                              }
                            }
                            else {
                              echo escapeOutput(value: (string)($record[$column] ?? ''));
                            }
                          ?>
                        </td>
                      <?php endforeach; ?>

                      <!-- Actions column remains unchanged... -->
                      <td class="align-middle">
                        <div class="d-flex align-items-center justify-content-center gap-2">

                          <!-- Approve -->
                          <form method="POST" class="d-inline mb-0">
                            <input type="hidden" name="approved_email" value="<?php echo escapeOutput(value: $rowEmail); ?>">
                            <input type="hidden" name="csrf_token" value="<?= escapeOutput(value: $csrfTokenValue); ?>">
                            <button
                              type="submit"
                              name="approveStudentRecord"
                              class="btn btn-success btn-sm rounded-3 px-3 py-1">
                              Approve
                            </button>
                          </form>

                          <!-- Delete -->
                          <button type="button"
                                  class="btn btn-outline-danger btn-sm rounded-3 px-3 py-1"
                                  data-action="open-delete-dialog"
                                  data-email="<?php echo escapeOutput(value: $rowEmail); ?>"
                                  data-name="<?php echo escapeOutput(value: $rowName); ?>">
                            Delete
                          </button>

                        </div>
                      </td>

                    </tr>
                  <?php endforeach; ?>
                </tbody>

              </table>

              <!-- Empty search state -->
              <div id="noApprovalResults" class="text-center py-6 d-none">
                <span class="material-symbols-outlined text-body-tertiary mb-2" style="font-size:2.5rem;">search_off</span>
                <p class="fw-semibold mb-1">No Results Found</p>
                <p class="text-body-secondary fs-sm mb-0">No pending request matches your search query.</p>
              </div>

            </div>

          <?php else: ?>
            <div class="text-center py-7">
              <span class="material-symbols-outlined text-body-tertiary mb-3" style="font-size:3rem;">inbox</span>
              <p class="fw-semibold mb-1">No Pending Approvals</p>
              <p class="text-body-secondary fs-sm mb-0">All student requests have been processed.</p>
            </div>
          <?php endif; ?>

        </div>
      </div>
    </div>
  </section>

  <dialog class="ci-dialog" id="deleteApprovalDialog" aria-labelledby="deleteApprovalDialogTitle">
    <form method="POST" action="./">
      <div class="ci-dialog__header">
        <h5 class="fw-semibold mb-0" id="deleteApprovalDialogTitle">Delete Approval Request</h5>
        <button type="button"
                class="ci-dialog__close"
                data-action="close-dialog"
                data-dialog-id="deleteApprovalDialog"
                aria-label="Close"></button>
      </div>
      <div class="ci-dialog__body">
        <p class="mb-1">Are you sure you want to delete the request for</p>
        <p class="fw-semibold mb-3" id="deleteApprovalNameDisplay">—</p>
        <p class="text-danger fs-sm mb-0 d-flex align-items-start gap-1">
          <span class="material-symbols-outlined mt-1" style="font-size:1rem;">warning</span>
          This will permanently remove the request. The student will need to re-apply.
        </p>
        <input type="hidden" name="delete_email" id="deleteApprovalEmail">
      </div>
      <div class="ci-dialog__footer">
        <button type="button"
                class="btn btn-outline-secondary rounded-pill px-4"
                data-action="close-dialog"
                data-dialog-id="deleteApprovalDialog">
          Cancel
        </button>
        <input type="hidden" name="csrf_token" value="<?= escapeOutput(value: $csrfTokenValue); ?>">
        <button
          type="submit"
          name="deleteApprovalRecord"
          class="btn btn-danger rounded-pill px-4">
          Delete
        </button>
      </div>
    </form>
  </dialog>

  <script type="text/javascript" src="../library/js/utils.js" nonce="<?= escapeOutput(value: CSP_NONCE); ?>"></script>

  <script type="text/javascript" nonce="<?= escapeOutput(value: CSP_NONCE); ?>">
    document.addEventListener('click', function(event) {
      const target = event.target.closest('[data-action]');
      if (!target) return;

      if (target.dataset.action === 'open-delete-dialog') {
        document.getElementById('deleteApprovalEmail').value = target.dataset.email;
        document.getElementById('deleteApprovalNameDisplay').textContent = target.dataset.name + '?';
        if (typeof openDialog === 'function') openDialog('deleteApprovalDialog');
      } else if (target.dataset.action === 'close-dialog') {
        if (typeof closeDialog === 'function') closeDialog(target.dataset.dialogId);
      }
    });

    initLiveSearch({
      inputId: 'approvalSearchInput',
      tableBodyId: 'approvalTableBody',
      noResultsId: 'noApprovalResults',
      badgeId: 'approvalCountBadge',
      total:        <?php echo count(value: $approvalRecords); ?>,
      searchAttrs: ['searchEmail', 'searchName'],
      singularLabel: 'Pending',
      pluralLabel: 'Pending',
    });
  </script>

<?php require_once __DIR__ . '/../components/accounts/footer.php'; ?>