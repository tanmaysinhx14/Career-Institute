<?php // Bootstrapper + Page Worker Integration
  require __DIR__ . '/../bootstrap.php';

  $bootstrapData = bootstrapAccounts(
    options: ['require_login' => true, 'required_roles' => ['admin']]);

  extract(
    array: $bootstrapData);

  require __DIR__ . '/../functions/workers/appConfigurator.php';
?>

<?php // Backend for App Configurator
  $currentActiveBatches = retrieveActiveBatchlist(
    db2: $db2);
  $currentAppStatus = retrieveAppStatus(
    db2: $db2);
  $currentActiveSubjects = retrieveActiveSubjectlist(
    db2: $db2);

  if (isset($_POST['submitActiveBatchlist'])) {
    $csrfTokenValue = isset($_POST['csrf_token']) ? normalizeInput(
      value: $_POST['csrf_token']) : null;

    if (validateCSRFToken(
      token: $csrfTokenValue)) {
      unsetCsrfToken(
        token: $csrfTokenValue);

      $activeBatchlist = [];
      $invalidBatchDetected = false;

      $boardOptions = ['CBSEOptions', 'BSEBOptions', 'ICSEOptions'];

      foreach ($boardOptions as $board) {
        if (isset($_POST[$board]) && is_array(
            value: $_POST[$board])) {
          foreach ($_POST[$board] as $option) {
            $normalizedOption = normalizeInput(
              $option);

            if (validateBatchCodeFormat(
              code: $normalizedOption)) {
              $activeBatchlist[] = $normalizedOption;
            }
            else {
              $invalidBatchDetected = true;
            }
          }
        }
      }

      updateActiveBatchlist(
        db2: $db2, activeBatchlist: $activeBatchlist);

      if ($invalidBatchDetected) {
        setToast(
          message: 'One or more invalid batch codes were rejected.', type: 'warning');
      }
    }
    else {
      setToast(
        message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
    }
    redirectTo(
      url: './');
  }

  if (isset($_POST['submitAppStatus'])) {
    $csrfTokenValue = isset($_POST['csrf_token']) ? normalizeInput(
      value: $_POST['csrf_token']) : null;

    if (validateCSRFToken(
      token: $csrfTokenValue)) { // CSRF Validation
      unsetCsrfToken(
        token: $csrfTokenValue);

      $newStatus = isset($_POST['appStatusToggle']) ? 'MAINTENANCE_MODE' : 'DEPLOYED_MODE';

      // Updates App Status
      updateAppStatus(
        db2: $db2, newStatus: $newStatus);
    }
    else {
      setToast(
        message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
    }
    redirectTo(
      url: './');
  }

  if (isset($_POST['submitActiveSubjectlist'])) {
    $csrfTokenValue = isset($_POST['csrf_token']) ? normalizeInput(
      value: $_POST['csrf_token']) : null;

    if (validateCSRFToken(
      token: $csrfTokenValue)) {
      unsetCsrfToken(
        token: $csrfTokenValue);

      $activeSubjectlist = [];
      if (isset($_POST['SubjectOptions']) && is_array(
          value: $_POST['SubjectOptions'])) {
        // Hardcoded subject array.
        $allowedSubjects = ["Science", "Physics", "Chemistry", "Biology", "Social Science", "History", "Civics", "Geography", "Economics", "English", "Mathematics", "Hindi", "Sanskrit", "Political Science", "Psychology", "Sociology", "Home Sciences"]; // Populate with more options if required

        foreach ($_POST['SubjectOptions'] as $subjectOption) {
          $normalizedOption = normalizeInput(
            $subjectOption);
          if (in_array(
            needle: $normalizedOption, haystack: $allowedSubjects, strict: true)) {
            $activeSubjectlist[] = $normalizedOption;
          }
        }
      }

      updateActiveSubjectList(
        db2: $db2, activeSubjectlist: $activeSubjectlist);
    }
    else {
      setToast(
        message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
    }
    redirectTo(
      url: './');
  }

  $csrfTokenValue = generateCsrfToken();
?>

<?php // Headers 
  $page_title = "App Configurator | Career Institute";

  require_once '../components/accounts/header.php';

  $breadcrumb_url_1 = '../dashboard/';
  $breadcrumb_title_1 = 'Dashboard';

  $breadcrumb_url_active = './';
  $breadcrumb_title_active = 'App Configurator';

  require_once '../components/breadcrumb.php';
?>

  <section class="flex-grow-1 justify-content-center">
    <div class="container-xxl d-flex flex-column">
      <div class="row gx-0 align-items-center justify-content-center px-8 py-8">
        <div class="d-flex align-items-start justify-content-between flex-wrap gap-3 mb-6">
          <div>
            <h2 class="fw-bold mb-1">App Configurator</h2>
            <p class="text-body-secondary mb-0">Select the active batches for your institute.</p>
          </div>
          <div class="d-flex gap-2 flex-wrap">
            <button
              type="button"
              class="btn btn-outline-secondary rounded-pill px-4"
              data-action="open-dialog"
              data-dialog-id="appStatusDialog">
              <span
                class="material-symbols-outlined align-middle fs-sm"
                style="font-size:1.1rem;">
                <?php echo escapeOutput(
                  value: $currentAppStatus['value'] === 'MAINTENANCE_MODE' ? 'build' : 'check_circle'); ?>
              </span>
              App Status:
              <?php echo escapeOutput(
                value: $currentAppStatus['value'] === 'MAINTENANCE_MODE' ? 'Maintenance' : 'Deployed'); ?>
            </button>
            <button
              type="button"
              class="btn btn-outline-secondary rounded-pill px-4"
              data-action="open-dialog"
              data-dialog-id="subjectListDialog">
              <span class="material-symbols-outlined align-middle fs-sm" style="font-size:1.1rem;">book</span>
              Manage Subjects
            </button>
          </div>
        </div>

        <form method="POST" action="./" class="w-100">
          <div class="d-flex flex-wrap gap-3">
            <!-- CBSE Batch Options -->
            <div class="card col px-8 py-8 bg-white shadow-lg rounded-3">
              <div class="display-4 text-center fw-bold mb-7">
                CBSE
              </div>

              <!-- CBSE Single Batch Options -->
              <div class="form-group row">
                <div class="form-check form-switch mt-3">
                  <input
                    class="form-check-input"
                    type="checkbox"
                    name="CBSEOptions[]"
                    id="CBSEOptions[]"
                    value="5-CBSE-NULL"
                    <?php echo checkForActiveBatches(
                      currentActiveBatches: json_decode(
                        json: $currentActiveBatches['value']), batchToCheck: '5-CBSE-NULL') ? 'checked' : ''; ?> />
                  <label class="form-check-label" for="CBSEOptions[]">V CBSE</label>
                </div>
                <div class="form-check form-switch mt-3">
                  <input
                    class="form-check-input"
                    type="checkbox"
                    name="CBSEOptions[]"
                    id="CBSEOptions[]"
                    value="6-CBSE-NULL"
                    <?php echo checkForActiveBatches(
                      currentActiveBatches: json_decode(
                        json: $currentActiveBatches['value']), batchToCheck: '6-CBSE-NULL') ? 'checked' : ''; ?> />
                  <label class="form-check-label" for="CBSEOptions[]">VI CBSE</label>
                </div>
                <div class="form-check form-switch mt-3">
                  <input
                    class="form-check-input"
                    type="checkbox"
                    name="CBSEOptions[]"
                    id="CBSEOptions[]"
                    value="7-CBSE-NULL"
                    <?php echo checkForActiveBatches(
                      currentActiveBatches: json_decode(
                        json: $currentActiveBatches['value']), batchToCheck: '7-CBSE-NULL') ? 'checked' : ''; ?> />
                  <label class="form-check-label" for="CBSEOptions[]">VII CBSE</label>
                </div>
                <div class="form-check form-switch mt-3">
                  <input
                    class="form-check-input"
                    type="checkbox"
                    name="CBSEOptions[]"
                    id="CBSEOptions[]"
                    value="8-CBSE-NULL"
                    <?php echo checkForActiveBatches(
                      currentActiveBatches: json_decode(
                        json: $currentActiveBatches['value']), batchToCheck: '8-CBSE-NULL') ? 'checked' : ''; ?> />
                  <label class="form-check-label" for="CBSEOptions[]">VIII CBSE</label>
                </div>
                <div class="form-check form-switch mt-3">
                  <input
                    class="form-check-input"
                    type="checkbox"
                    name="CBSEOptions[]"
                    id="CBSEOptions[]"
                    value="9-CBSE-NULL"
                    <?php echo checkForActiveBatches(
                      currentActiveBatches: json_decode(
                        json: $currentActiveBatches['value']), batchToCheck: '9-CBSE-NULL') ? 'checked' : ''; ?> />
                  <label class="form-check-label" for="CBSEOptions[]">IX CBSE</label>
                </div>
              </div>

              <!-- CBSE Multiple Batch Options -->
              <hr class="m-0 mt-3">

              <!-- CBSE Xth Options -->
              <div class="form-group row row-cols-2 justify-content-center">
                <div class="col form-check form-switch mt-3">
                  <input
                    class="form-check-input"
                    type="checkbox"
                    name="CBSEOptions[]"
                    id="CBSEOptions[]"
                    value="10-CBSE-NULL"
                    <?php echo checkForActiveBatches(
                      currentActiveBatches: json_decode(
                        json: $currentActiveBatches['value']), batchToCheck: '10-CBSE-NULL') ? 'checked' : ''; ?> />
                  <label class="form-check-label" for="CBSEOptions[]">X CBSE</label>
                </div>
                <div class="col form-check form-switch mt-3">
                  <input
                    class="form-check-input"
                    type="checkbox"
                    name="CBSEOptions[]"
                    id="CBSEOptions[]"
                    value="10-CBSE-D"
                    <?php echo checkForActiveBatches(
                      currentActiveBatches: json_decode(
                        json: $currentActiveBatches['value']), batchToCheck: '10-CBSE-D') ? 'checked' : ''; ?> />
                  <label class="form-check-label" for="CBSEOptions[]">X CBSE (D)</label>
                </div>

                <div class="col form-check form-switch mt-3">
                  <input
                    class="form-check-input"
                    type="checkbox"
                    name="CBSEOptions[]"
                    id="CBSEOptions[]"
                    value="10-CBSE-E"
                    <?php echo checkForActiveBatches(
                      currentActiveBatches: json_decode(
                        json: $currentActiveBatches['value']), batchToCheck: '10-CBSE-E') ? 'checked' : ''; ?> />
                  <label class="form-check-label" for="CBSEOptions[]">X CBSE (E)</label>
                </div>

                <div class="col form-check form-switch mt-3">
                  <input
                    class="form-check-input"
                    type="checkbox"
                    name="CBSEOptions[]"
                    id="CBSEOptions[]"
                    value="10-CBSE-P"
                    <?php echo checkForActiveBatches(
                      currentActiveBatches: json_decode(
                        json: $currentActiveBatches['value']), batchToCheck: '10-CBSE-P') ? 'checked' : ''; ?> />
                  <label class="form-check-label" for="CBSEOptions[]">X CBSE (P)</label>
                </div>
              </div>

              <hr class="m-0 mt-3">

              <!-- CBSE XIth Options -->
              <div class="form-group row">
                <div class="col-auto form-check form-switch mt-3">
                  <input
                    class="form-check-input"
                    type="checkbox"
                    name="CBSEOptions[]"
                    id="CBSEOptions[]"
                    value="11-CBSE-Science"
                    <?php echo checkForActiveBatches(
                      currentActiveBatches: json_decode(
                        json: $currentActiveBatches['value']), batchToCheck: '11-CBSE-Science') ? 'checked' : ''; ?> />
                  <label class="form-check-label" for="CBSEOptions[]">XI CBSE (Science)</label>
                </div>
                <div class="col-auto form-check form-switch mt-3">
                  <input
                    class="form-check-input"
                    type="checkbox"
                    name="CBSEOptions[]"
                    id="CBSEOptions[]"
                    value="11-CBSE-Arts"
                    <?php echo checkForActiveBatches(
                      currentActiveBatches: json_decode(
                        json: $currentActiveBatches['value']), batchToCheck: '11-CBSE-Arts') ? 'checked' : ''; ?> />
                  <label class="form-check-label" for="CBSEOptions[]">XI CBSE (Arts)</label>
                </div>
              </div>

              <!-- CBSE XIIth Options -->
              <hr class="m-0 mt-3">
              <div class="form-group row">
                <div class="col-auto form-check form-switch mt-3">
                  <input
                    class="form-check-input"
                    type="checkbox"
                    name="CBSEOptions[]"
                    id="CBSEOptions[]"
                    value="12-CBSE-Science"
                    <?php echo checkForActiveBatches(
                      currentActiveBatches: json_decode(
                        json: $currentActiveBatches['value']), batchToCheck: '12-CBSE-Science') ? 'checked' : ''; ?> />
                  <label class="form-check-label" for="CBSEOptions[]">XII CBSE (Science)</label>
                </div>
                <div class="col-auto form-check form-switch mt-3">
                  <input
                    class="form-check-input"
                    type="checkbox"
                    name="CBSEOptions[]"
                    id="CBSEOptions[]"
                    value="12-CBSE-Arts"
                    <?php echo checkForActiveBatches(
                      currentActiveBatches: json_decode(
                        json: $currentActiveBatches['value']), batchToCheck: '12-CBSE-Arts') ? 'checked' : ''; ?> />
                  <label class="form-check-label" for="CBSEOptions[]">XII CBSE (Arts)</label>
                </div>
              </div>
            </div>

            <!-- BSEB Batch Options -->
            <div class="card col px-8 py-8 bg-white shadow-lg rounded-3">
              <div class="display-4 text-center fw-bold mb-7">
                BSEB
              </div>

              <!-- BSEB Single Batch Options -->
              <div class="form-group row">
                <div class="form-check form-switch mt-3">
                  <input
                    class="form-check-input"
                    type="checkbox"
                    name="BSEBOptions[]"
                    id="BSEBOptions[]"
                    value="7-BSEB-NULL"
                    <?php echo checkForActiveBatches(
                      currentActiveBatches: json_decode(
                        json: $currentActiveBatches['value']), batchToCheck: '7-BSEB-NULL') ? 'checked' : ''; ?> />
                  <label class="form-check-label" for="BSEBOptions[]">VII BSEB</label>
                </div>
                <div class="form-check form-switch mt-3">
                  <input
                    class="form-check-input"
                    type="checkbox"
                    name="BSEBOptions[]"
                    id="BSEBOptions[]"
                    value="8-BSEB-NULL"
                    <?php echo checkForActiveBatches(
                      currentActiveBatches: json_decode(
                        json: $currentActiveBatches['value']), batchToCheck: '8-BSEB-NULL') ? 'checked' : ''; ?> />
                  <label class="form-check-label" for="BSEBOptions[]">VIII BSEB</label>
                </div>
                <div class="form-check form-switch mt-3">
                  <input
                    class="form-check-input"
                    type="checkbox"
                    name="BSEBOptions[]"
                    id="BSEBOptions[]"
                    value="9-BSEB-NULL"
                    <?php echo checkForActiveBatches(
                      currentActiveBatches: json_decode(
                        json: $currentActiveBatches['value']), batchToCheck: '9-BSEB-NULL') ? 'checked' : ''; ?> />
                  <label class="form-check-label" for="BSEBOptions[]">IX BSEB</label>
                </div>
                <div class="form-check form-switch mt-3">
                  <input
                    class="form-check-input"
                    type="checkbox"
                    name="BSEBOptions[]"
                    id="BSEBOptions[]"
                    value="10-BSEB-NULL"
                    <?php echo checkForActiveBatches(
                      currentActiveBatches: json_decode(
                        json: $currentActiveBatches['value']), batchToCheck: '10-BSEB-NULL') ? 'checked' : ''; ?> />
                  <label class="form-check-label" for="BSEBOptions[]">X BSEB</label>
                </div>
              </div>

              <!-- BSEB XIth Options -->
              <hr class="m-0 mt-3">

              <div class="form-group row">
                <div class="col-auto form-check form-switch mt-3">
                  <input
                    class="form-check-input"
                    type="checkbox"
                    name="BSEBOptions[]"
                    id="BSEBOptions[]"
                    value="11-BSEB-Science"
                    <?php echo checkForActiveBatches(
                      currentActiveBatches: json_decode(
                        json: $currentActiveBatches['value']), batchToCheck: '11-BSEB-Science') ? 'checked' : ''; ?> />
                  <label class="form-check-label" for="BSEBOptions[]">XI BSEB (Science)</label>
                </div>
                <div class="col-auto form-check form-switch mt-3">
                  <input
                    class="form-check-input"
                    type="checkbox"
                    name="BSEBOptions[]"
                    id="BSEBOptions[]"
                    value="11-BSEB-Arts"
                    <?php echo checkForActiveBatches(
                      currentActiveBatches: json_decode(
                        json: $currentActiveBatches['value']), batchToCheck: '11-BSEB-Arts') ? 'checked' : ''; ?> />
                  <label class="form-check-label" for="BSEBOptions[]">XI BSEB (Arts)</label>
                </div>
              </div>

              <hr class="m-0 mt-3">

              <!-- BSEB XIIth Options -->
              <div class="form-group row">
                <div class="col-auto form-check form-switch mt-3">
                  <input
                    class="form-check-input"
                    type="checkbox"
                    name="BSEBOptions[]"
                    id="BSEBOptions[]"
                    value="12-BSEB-Science"
                    <?php echo checkForActiveBatches(
                      currentActiveBatches: json_decode(
                        json: $currentActiveBatches['value']), batchToCheck: '12-BSEB-Science') ? 'checked' : ''; ?> />
                  <label class="form-check-label" for="BSEBOptions[]">XII BSEB (Science)</label>
                </div>
                <div class="col-auto form-check form-switch mt-3">
                  <input
                    class="form-check-input"
                    type="checkbox"
                    name="BSEBOptions[]"
                    id="BSEBOptions[]"
                    value="12-BSEB-Arts"
                    <?php echo checkForActiveBatches(
                      currentActiveBatches: json_decode(
                        json: $currentActiveBatches['value']), batchToCheck: '12-BSEB-Arts') ? 'checked' : ''; ?> />
                  <label class="form-check-label" for="BSEBOptions[]">XI BSEB (Arts)</label>
                </div>
              </div>
            </div>

            <!-- ICSE Batch Options -->
            <div class="card col px-8 py-8 bg-white shadow-lg rounded-3">
              <div class="display-4 text-center fw-bold mb-7">
                ICSE
              </div>

              <!-- ICSE Single Batch Options -->
              <div class="form-group row">
                <div class="form-check form-switch mt-3">
                  <input
                    class="form-check-input"
                    type="checkbox"
                    name="ICSEOptions[]"
                    id="ICSEOptions[]"
                    value="5-ICSE-NULL"
                    <?php echo checkForActiveBatches(
                      currentActiveBatches: json_decode(
                        json: $currentActiveBatches['value']), batchToCheck: '5-ICSE-NULL') ? 'checked' : ''; ?> />
                  <label class="form-check-label" for="ICSEOptions[]">V ICSE</label>
                </div>
                <div class="form-check form-switch mt-3">
                  <input
                    class="form-check-input"
                    type="checkbox"
                    name="ICSEOptions[]"
                    id="ICSEOptions[]"
                    value="6-ICSE-NULL"
                    <?php echo checkForActiveBatches(
                      currentActiveBatches: json_decode(
                        json: $currentActiveBatches['value']), batchToCheck: '6-ICSE-NULL') ? 'checked' : ''; ?> />
                  <label class="form-check-label" for="ICSEOptions[]">VI ICSE</label>
                </div>
                <div class="form-check form-switch mt-3">
                  <input
                    class="form-check-input"
                    type="checkbox"
                    name="ICSEOptions[]"
                    id="ICSEOptions[]"
                    value="7-ICSE-NULL"
                    <?php echo checkForActiveBatches(
                      currentActiveBatches: json_decode(
                        json: $currentActiveBatches['value']), batchToCheck: '7-ICSE-NULL') ? 'checked' : ''; ?> />
                  <label class="form-check-label" for="ICSEOptions[]">VII ICSE</label>
                </div>
                <div class="form-check form-switch mt-3">
                  <input
                    class="form-check-input"
                    type="checkbox"
                    name="ICSEOptions[]"
                    id="ICSEOptions[]"
                    value="8-ICSE-NULL"
                    <?php echo checkForActiveBatches(
                      currentActiveBatches: json_decode(
                        json: $currentActiveBatches['value']), batchToCheck: '8-ICSE-NULL') ? 'checked' : ''; ?> />
                  <label class="form-check-label" for="ICSEOptions[]">VIII ICSE</label>
                </div>
                <div class="form-check form-switch mt-3">
                  <input
                    class="form-check-input"
                    type="checkbox"
                    name="ICSEOptions[]"
                    id="ICSEOptions[]"
                    value="9-ICSE-NULL"
                    <?php echo checkForActiveBatches(
                      currentActiveBatches: json_decode(
                        json: $currentActiveBatches['value']), batchToCheck: '9-ICSE-NULL') ? 'checked' : ''; ?> />
                  <label class="form-check-label" for="ICSEOptions[]">IX ICSE</label>
                </div>
                <div class="form-check form-switch mt-3">
                  <input
                    class="form-check-input"
                    type="checkbox"
                    name="ICSEOptions[]"
                    id="ICSEOptions[]"
                    value="10-ICSE-NULL"
                    <?php echo checkForActiveBatches(
                      currentActiveBatches: json_decode(
                        json: $currentActiveBatches['value']), batchToCheck: '10-ICSE-NULL') ? 'checked' : ''; ?> />
                  <label class="form-check-label" for="ICSEOptions[]">X ICSE</label>
                </div>
              </div>
            </div>
          </div>
          <div class="d-flex justify-content-end mt-6">
            <button type="submit" name="submitActiveBatchlist" class="btn btn-primary rounded-pill px-4">
              Update Active Batchlist
            </button>
          </div>
          <input
            type="hidden" name="csrf_token" value="<?= escapeOutput(
            value: $csrfTokenValue); ?>"/>
        </form>

      </div>
    </div>
  </section>

  <!-- App Status Dialog -->
  <dialog class="ci-dialog ci-dialog--sm" id="appStatusDialog" aria-labelledby="appStatusDialogTitle">
    <form method="POST" action="./">
      <div class="ci-dialog__header">
        <h5 class="fw-semibold mb-0" id="appStatusDialogTitle">App Status</h5>
        <button
          type="button"
          class="ci-dialog__close"
          data-action="close-dialog"
          data-dialog-id="appStatusDialog"
          aria-label="Close"></button>
      </div>
      <div class="ci-dialog__body">
        <p class="text-body-secondary fs-sm mb-3">
          Enabling maintenance mode blocks access for all non-admin users.
        </p>
        <div class="border rounded-3 px-3 py-3">
          <input
            class="form-check-input me-2" type="checkbox" id="appStatusToggle" name="appStatusToggle"
            <?php echo escapeOutput(
              value: $currentAppStatus['value'] === 'MAINTENANCE_MODE' ? 'checked' : ''); ?> />
          <label class="form-check-label" for="appStatusToggle">Maintenance Mode</label>
        </div>
      </div>
      <div class="ci-dialog__footer">
        <button
          type="button"
          class="btn btn-outline-secondary rounded-pill px-4"
          data-action="close-dialog"
          data-dialog-id="appStatusDialog">Cancel
        </button>
        <input
          type="hidden" name="csrf_token" value="<?= escapeOutput(
          value: $csrfTokenValue); ?>"/>
        <button type="submit" name="submitAppStatus" class="btn btn-primary rounded-pill px-4">Save</button>
      </div>
    </form>
  </dialog>

  <!-- Subject List Dialog -->
  <dialog class="ci-dialog" id="subjectListDialog" aria-labelledby="subjectListDialogTitle">
    <form method="POST" action="./">
      <div class="ci-dialog__header">
        <h5 class="fw-semibold mb-0" id="subjectListDialogTitle">Active Subject List</h5>
        <button
          type="button"
          class="ci-dialog__close"
          data-action="close-dialog"
          data-dialog-id="subjectListDialog"
          aria-label="Close"></button>
      </div>
      <div class="ci-dialog__body">
        <div class="row row-cols-2 row-cols-md-3 g-2">
          <?php foreach (["Science", "Physics", "Chemistry", "Biology", "Social Science", "History", "Civics", "Geography", "Economics", "English", "Mathematics", "Hindi", "Sanskrit", "Political Science", "Psychology", "Sociology", "Home Sciences"] as $subject): ?>
            <div class="col form-check">
              <label
                class="form-check-label" for="subject_<?php echo escapeOutput(
                  value: str_replace(
                    search: ' ', replace: '_', subject: $subject)); ?>"></label>
              <input
                class="form-check-input" type="checkbox" name="SubjectOptions[]"
                id="subject_<?php echo escapeOutput(
                  value: str_replace(
                    search: ' ', replace: '_', subject: $subject)); ?>"
                value="<?php echo escapeOutput(
                  value: $subject); ?>"
                <?php echo checkForActiveBatches(
                  currentActiveBatches: json_decode(
                    json: $currentActiveSubjects['value']), batchToCheck: $subject) ? 'checked' : ''; ?> />
            </div>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="ci-dialog__footer">
        <button
          type="button"
          class="btn btn-outline-secondary rounded-pill px-4"
          data-action="close-dialog"
          data-dialog-id="subjectListDialog">Cancel
        </button>
        <input
          type="hidden" name="csrf_token" value="<?= escapeOutput(
          value: $csrfTokenValue); ?>"/>
        <button type="submit" name="submitActiveSubjectlist" class="btn btn-primary rounded-pill px-4">Save</button>
      </div>
    </form>
  </dialog>

  <script
    type="text/javascript" src="../library/js/utils.js" nonce="<?= escapeOutput(
    value: CSP_NONCE); ?>"></script>

  <script
    type="text/javascript" nonce="<?= escapeOutput(
    value: CSP_NONCE); ?>">
    document.addEventListener('click', function (event) {
      const target = event.target.closest('[data-action]');
      if (!target) return;

      if (target.dataset.action === 'open-dialog') {
        if (typeof openDialog === 'function') openDialog(target.dataset.dialogId);
      } else if (target.dataset.action === 'close-dialog') {
        if (typeof closeDialog === 'function') closeDialog(target.dataset.dialogId);
      }
    });
  </script>

<?php require_once __DIR__ . '/../components/accounts/footer.php'; ?>