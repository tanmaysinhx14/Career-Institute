<?php // Bootstrapper + Page Worker Integration
  require __DIR__ . '/../bootstrap.php';

  $bootstrapData = bootstrapAccounts(
    options: [
      'require_login' => false,
      'require_roles' => ['student', 'faculty', 'admin'],
    ]
  );

  extract(array: $bootstrapData);
?>

<?php // Backend for Routines
  function normalizeBatchCode(?string $batchCode): ?string {
    if (is_null($batchCode)) {
      return null;
    }

    $batchCode = trim(string: $batchCode);

    if (preg_match(pattern: '/^\d+-(CBSE|BSEB|ICSE)$/', subject: $batchCode)) {
      return $batchCode . '-NULL';
    }

    return $batchCode;
  }

  function getRoutineEmbedUrl(?string $batchCode): ?string {
    $batchCode = normalizeBatchCode(batchCode: $batchCode);

    $routineMap = [
      '5-CBSE-NULL' => "https://1drv.ms/x/c/2f9715c06a8aac21/UQQhrIpqwBWXIIAvEx8AAAAAAE3Rt97k_rpt5BU?em=2&wdAllowInteractivity=False&ActiveCell='CBSE'!A1&Item='CBSE'!A1%3AF34&wdInConfigurator=True&wdInConfigurator=True",
      '6-CBSE-NULL' => "https://1drv.ms/x/c/2f9715c06a8aac21/UQQhrIpqwBWXIIAvEx8AAAAAAE3Rt97k_rpt5BU?em=2&wdAllowInteractivity=False&ActiveCell='CBSE'!H1&Item='CBSE'!H1%3AM34&wdInConfigurator=True&wdInConfigurator=True",
      '7-CBSE-NULL' => "https://1drv.ms/x/c/2f9715c06a8aac21/UQQhrIpqwBWXIIAvEx8AAAAAAE3Rt97k_rpt5BU?em=2&wdAllowInteractivity=False&ActiveCell='CBSE'!O1&Item='CBSE'!O1%3AT34&wdInConfigurator=True&wdInConfigurator=True",
      '8-CBSE-NULL' => "https://1drv.ms/x/c/2f9715c06a8aac21/UQQhrIpqwBWXIIAvEx8AAAAAAE3Rt97k_rpt5BU?em=2&wdAllowInteractivity=False&ActiveCell='CBSE'!V1&Item='CBSE'!V1%3AAA34&wdInConfigurator=True&wdInConfigurator=True",
      '9-CBSE-NULL' => "https://1drv.ms/x/c/2f9715c06a8aac21/UQQhrIpqwBWXIIAvEx8AAAAAAE3Rt97k_rpt5BU?em=2&wdAllowInteractivity=False&ActiveCell='CBSE'!AC1&Item='CBSE'!AC1%3AAH34&wdInConfigurator=True&wdInConfigurator=True",
      '10-CBSE-NULL' => "https://1drv.ms/x/c/2f9715c06a8aac21/UQQhrIpqwBWXIIAvEx8AAAAAAE3Rt97k_rpt5BU?em=2&wdAllowInteractivity=False&ActiveCell='CBSE'!AQ1&Item='CBSE'!AQ1%3AAV34&wdInConfigurator=True&wdInConfigurator=True",
      '11-CBSE-Science' => "https://1drv.ms/x/c/2f9715c06a8aac21/UQQhrIpqwBWXIIAvEx8AAAAAAE3Rt97k_rpt5BU?em=2&wdAllowInteractivity=False&ActiveCell='CBSE'!BE1&Item='CBSE'!BE1%3ABJ34&wdInConfigurator=True&wdInConfigurator=True",
      '11-CBSE-Arts' => "https://1drv.ms/x/c/2f9715c06a8aac21/UQQhrIpqwBWXIIAvEx8AAAAAAE3Rt97k_rpt5BU?em=2&wdAllowInteractivity=False&ActiveCell='Bihar%20Board'!AJ1&Item='Bihar%20Board'!AJ1%3AAO34&wdInConfigurator=True&wdInConfigurator=True",
      '11-CBSE-Humanities' => "https://1drv.ms/x/c/2f9715c06a8aac21/UQQhrIpqwBWXIIAvEx8AAAAAAE3Rt97k_rpt5BU?em=2&wdAllowInteractivity=False&ActiveCell='Bihar%20Board'!AQ1&Item='Bihar%20Board'!AQ1%3AAV34&wdInConfigurator=True&wdInConfigurator=True",
      '12-CBSE-Science' => "https://1drv.ms/x/c/2f9715c06a8aac21/UQQhrIpqwBWXIIAvEx8AAAAAAE3Rt97k_rpt5BU?em=2&wdAllowInteractivity=False&ActiveCell='CBSE'!BL1&Item='CBSE'!BL1%3ABQ34&wdInConfigurator=True&wdInConfigurator=True",
      '12-CBSE-Arts' => "https://1drv.ms/x/c/2f9715c06a8aac21/UQQhrIpqwBWXIIAvEx8AAAAAAE3Rt97k_rpt5BU?em=2&wdAllowInteractivity=False&ActiveCell='Bihar%20Board'!BL1&Item='Bihar%20Board'!BL1%3ABQ34&wdInConfigurator=True&wdInConfigurator=True",
      '12-CBSE-Humanities' => "https://1drv.ms/x/c/2f9715c06a8aac21/UQQhrIpqwBWXIIAvEx8AAAAAAE3Rt97k_rpt5BU?em=2&wdAllowInteractivity=False&ActiveCell='Bihar%20Board'!AX1&Item='Bihar%20Board'!AX1%3ABC34&wdInConfigurator=True&wdInConfigurator=True",
      '7-BSEB-NULL' => "https://1drv.ms/x/c/2f9715c06a8aac21/UQQhrIpqwBWXIIAvEx8AAAAAAE3Rt97k_rpt5BU?em=2&wdAllowInteractivity=False&ActiveCell='Bihar%20Board'!A1&Item='Bihar%20Board'!A1%3AF34&wdInConfigurator=True&wdInConfigurator=True",
      '8-BSEB-NULL' => "https://1drv.ms/x/c/2f9715c06a8aac21/UQQhrIpqwBWXIIAvEx8AAAAAAE3Rt97k_rpt5BU?em=2&wdAllowInteractivity=False&ActiveCell='Bihar%20Board'!H1&Item='Bihar%20Board'!H1%3AM34&wdInConfigurator=True&wdInConfigurator=True",
      '9-BSEB-NULL' => "https://1drv.ms/x/c/2f9715c06a8aac21/UQQhrIpqwBWXIIAvEx8AAAAAAE3Rt97k_rpt5BU?em=2&wdAllowInteractivity=False&ActiveCell='Bihar%20Board'!O1&Item='Bihar%20Board'!O1%3AT34&wdInConfigurator=True&wdInConfigurator=True",
      '10-BSEB-NULL' => "https://1drv.ms/x/c/2f9715c06a8aac21/UQQhrIpqwBWXIIAvEx8AAAAAAE3Rt97k_rpt5BU?em=2&wdAllowInteractivity=False&ActiveCell='Bihar%20Board'!V1&Item='Bihar%20Board'!V1%3AAA34&wdInConfigurator=True&wdInConfigurator=True",
      '11-BSEB-Science' => "https://1drv.ms/x/c/2f9715c06a8aac21/UQQhrIpqwBWXIIAvEx8AAAAAAE3Rt97k_rpt5BU?em=2&wdAllowInteractivity=False&ActiveCell='Bihar%20Board'!AC1&Item='Bihar%20Board'!AC1%3AAH34&wdInConfigurator=True&wdInConfigurator=True",
      '11-BSEB-Arts' => "https://1drv.ms/x/c/2f9715c06a8aac21/UQQhrIpqwBWXIIAvEx8AAAAAAE3Rt97k_rpt5BU?em=2&wdAllowInteractivity=False&ActiveCell='Bihar%20Board'!AJ1&Item='Bihar%20Board'!AJ1%3AAO34&wdInConfigurator=True&wdInConfigurator=True",
      '12-BSEB-Science' => "https://1drv.ms/x/c/2f9715c06a8aac21/UQQhrIpqwBWXIIAvEx8AAAAAAE3Rt97k_rpt5BU?em=2&wdAllowInteractivity=False&ActiveCell='Bihar%20Board'!AJ1&Item='Bihar%20Board'!AJ1%3AAO34&wdInConfigurator=True&wdInConfigurator=True",
      '12-BSEB-Arts' => "https://1drv.ms/x/c/2f9715c06a8aac21/UQQhrIpqwBWXIIAvEx8AAAAAAE3Rt97k_rpt5BU?em=2&wdAllowInteractivity=False&ActiveCell='Bihar%20Board'!BL1&Item='Bihar%20Board'!BL1%3ABQ34&wdInConfigurator=True&wdInConfigurator=True",
    ];

    return !is_null(value: $batchCode) ? ($routineMap[$batchCode] ?? null) : null;
  }

  if(checkForEquality(value1: checkLoginStatus(db1: $db1, db2: $db2), value2: true, equalityType: 'strict')) { // User Logged In
    if(checkForEquality(value1: $currentUserRole, value2: 'student', equalityType: 'strict')) {
      $selectedBatch = $userRecord['student_batch_details'] ?? null;
    }
    else {
      if(checkForEquality(value1: $currentUserRole, value2: 'faculty', equalityType: 'strict')) {
        $selectedBatch = normalizeInput(value: $_GET['batch'] ?? null);

        $batchListConfig = $userRecord['faculty_batch_subject_map'] ?? null;
        $pairs = json_decode(json: (string) ($batchListConfig ?? '[]'), associative: true) ?: [];
        $activeBatchList = array_values(array: array_unique(array: array_column(array: $pairs, column_key: 'batch')));
      } 
      elseif(checkForEquality(value1: $currentUserRole, value2: 'admin', equalityType: 'strict')) {
        $selectedBatch = normalizeInput(value: $_GET['batch'] ?? null);

        $batchListConfig = retrieveActiveBatchlist(db2: $db2);
        $activeBatchList = json_decode(json: (string) ($batchListConfig['value'] ?? '[]'), associative: true);
      }

      if (!is_array(value: $activeBatchList)) {
        $activeBatchList = [];
      }
    }
  }

  else { // User Logged Out
    $selectedBatch = normalizeInput(value: $_GET['batch'] ?? null);

    $batchListConfig = retrieveActiveBatchlist(db2: $db2);
    $activeBatchList = json_decode(json: (string) ($batchListConfig['value'] ?? '[]'), associative: true);
  }

  $selectedBatch = normalizeBatchCode(batchCode: $selectedBatch);
  $selectedRoutineUrl = getRoutineEmbedUrl(batchCode: $selectedBatch);
?>

<?php // Headers
  $page_title = "Routines | Career Institute";

  require_once '../components/accounts/header.php'; 

  if(checkForEquality(value1: checkLoginStatus(db1: $db1, db2: $db2), value2: true, equalityType: 'strict')) {
    $breadcrumb_url_1 = '../dashboard/';
    $breadcrumb_title_1 = 'Dashboard';
  } 
  else {
    $breadcrumb_url_1 = '../';
    $breadcrumb_title_1 = 'Service Pages';
  }

  $breadcrumb_url_active = './';
  $breadcrumb_title_active = 'Routines';

  require_once '../components/breadcrumb.php';
?>

<?php if(checkForEquality(value1: checkLoginStatus(db1: $db1, db2: $db2), value2: true, equalityType: 'strict')): // User Logged In ?>
  <?php if(checkForEquality(value1: $currentUserRole, value2: 'admin', equalityType: 'strict')): ?>
    <section class="flex-grow-1 justify-content-start">
      <div class="container d-flex flex-column">
        <div class="row gx-0 align-items-center justify-content-center">
          <div class="col-12 col-lg-8 col-md-10 px-5 py-8">
            <p class="mb-4 display-4 fw-bold text-center">
              Routine Viewer
              <span class="fs-3 mt-3">for <?php echo escapeOutput(value: date(format: 'F') . ' ' . date(format: 'Y')); ?></span>
            </p>

            <p class="my-5 mb-7 text-gray-800 fs-lg" style="max-width:48rem;">
              Choose a batch to review its published routine. This is useful for faculty planning and admin oversight across active batches.
            </p>

            <?php if (checkForEquality(value1: $activeBatchList, value2: [], equalityType: 'strict')): ?>
              <div class="alert alert-light border text-center px-4 py-3 my-4" style="max-width:42rem;">
                <strong>No active batches are configured yet.</strong>
                Add batches from the admin panel to use the routine viewer here.
              </div>

            <div class="d-flex flex-wrap align-items-center justify-content-center w-100">
              <?php else: ?>
                <form method="GET" action="./" class="">
                  <div class="d-flex row g-3 align-items-center justify-content-between w-100 mb-5">
                    <div class="col form-group">
                      <label class="form-label" for="batchSelect">Select Batch</label>
                      <select
                        class="form-select form-select-sm"
                        id="batchSelect"
                        name="batch"
                        required>
                        <option value="" disabled <?php echo !is_null(value: $selectedBatch) ? 'selected' : ''; ?>>
                          Choose Batch for Routine Viewing
                        </option>
                        <?php foreach ($activeBatchList as $batch): ?>
                          <?php $normalizedBatch = normalizeBatchCode(batchCode: (string) $batch); ?>
                          <option value="<?php echo escapeOutput(value: (string) $normalizedBatch); ?>" <?php echo checkForEquality(value1: $selectedBatch, value2: $normalizedBatch, equalityType: 'strict') ? 'selected' : ''; ?>>
                            <?php echo escapeOutput(value: prettyPrintClassCode(code: (string) $normalizedBatch)); ?>
                          </option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                    <div class="col-12 col-md-auto">
                      <button class="btn btn-sm btn-primary rounded-pill position-relative"
                              style="top: 7px;"
                              type="submit">
                        Load Routine
                      </button>
                    </div>
                  </div>
                </form>

              <?php endif; ?>

              <?php if (!checkForEquality(value1: $selectedBatch, value2: null, equalityType: 'strict') && !checkForEquality(value1: $selectedRoutineUrl, value2: null, equalityType: 'strict')): ?>
                
                <div class="d-flex justify-content-center w-100">
                  <iframe class="my-5"
                          style="width:100%; max-width:600px; height:770px; pointer-events: none;"
                          frameborder="0"
                          src="<?php echo escapeOutput(value: $selectedRoutineUrl); ?>">
                  </iframe>
                </div>
                
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    </section>

  <?php elseif(checkForEquality(value1: $currentUserRole, value2: 'faculty', equalityType: 'strict')): ?>
    <section class="flex-grow-1 justify-content-start">
      <div class="container d-flex flex-column">
        <div class="row gx-0 align-items-center justify-content-center">
          <div class="col-12 col-lg-8 col-md-10 px-5 py-8 text-center">
            <p class="mb-4 display-4 fw-bold">
              Routine Viewer
              <span class="fs-3 mt-3">for <?php echo escapeOutput(value: date(format: 'F') . ' ' . date(format: 'Y')); ?></span>
            </p>

            <p class="my-5 mb-7 text-gray-800 fs-lg" style="max-width:48rem;">
              Choose a batch to review its published routine. This is useful for faculty planning and admin oversight across active batches.
            </p>

            <?php if (checkForEquality(value1: $activeBatchList, value2: [], equalityType: 'strict')): ?>
              <div class="alert alert-light border text-center px-4 py-3 my-4" style="max-width:42rem;">
                <strong>No active batches are configured yet.</strong>
                Add batches from the admin panel to use the routine viewer here.
              </div>

            <div class="d-flex flex-wrap align-items-center justify-content-center w-100">
              <?php else: ?>
                <form method="GET" action="./" class="mb-5 d-flex flex-column">
                  <div class="row g-3 align-items-start justify-content-center w-100">
                    <div class="col form-group">
                      <label class="form-label" for="batchSelect">Select Batch</label>
                      <select
                        class="form-select form-select-lg"
                        id="batchSelect"
                        name="batch"
                        required>
                        <option value="" disabled <?php echo is_null(value: $selectedBatch) ? 'selected' : ''; ?>>
                          Choose Batch for Routine Viewing
                        </option>
                        <?php foreach ($activeBatchList as $batch): ?>
                          <?php $normalizedBatch = normalizeBatchCode(batchCode: (string) $batch); ?>
                          <option value="<?php echo escapeOutput(value: (string) $normalizedBatch); ?>" <?php echo checkForEquality(value1: $selectedBatch, value2: $normalizedBatch, equalityType: 'strict') ? 'selected' : ''; ?>>
                            <?php echo escapeOutput(value: prettyPrintClassCode(code: (string) $normalizedBatch)); ?>
                          </option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                    <div class="col-12 col-md-auto">
                      <button class="btn btn-primary rounded-pill" type="submit">
                        Load Routine
                      </button>
                    </div>
                  </div>
                </form>

              <?php endif; ?>

              <?php if (!checkForEquality(value1: $selectedBatch, value2: null, equalityType: 'strict') && !checkForEquality(value1: $selectedRoutineUrl, value2: null, equalityType: 'strict')): ?>
                
                <div class="d-flex justify-content-center w-100">
                  <iframe class="my-5"
                          style="width:100%; max-width:600px; height:770px; pointer-events: none;"
                          frameborder="0"
                          src="<?php echo escapeOutput(value: $selectedRoutineUrl); ?>">
                  </iframe>
                </div>
                
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    </section>

  <?php elseif(checkForEquality(value1: $currentUserRole, value2: 'student', equalityType: 'strict')): ?>
    <section class="flex-grow-1 justify-content-start">
      <div class="container d-flex flex-column">
        <div class="row gx-0 align-items-start justify-content-center">
          <div class="col-12 px-5 py-8">
            <p class="my-10 mb-4 display-4 fw-bold">
              Routine of <?php echo escapeOutput(value: prettyPrintClassCode(code: (string) $selectedBatch)); ?>
              <span class="d-block fs-3 mt-3">for <?php echo escapeOutput(value: date(format: 'F') . ' ' . date(format: 'Y')); ?></span>
            </p>

            <p class="my-5 mb-7 text-gray-800 fs-lg" style="max-width:48rem;">
              Your batch routine is shown below. If the sheet takes longer than expected to load, refresh the page or report the issue.
            </p>

            <div class="my-5 mb-7 d-flex flex-wrap gap-3 align-items-center justify-content-center">
              <a class="btn btn-primary rounded-pill mx-2" href="./">
                Refresh the Page
              </a>
              <a class="btn btn-primary rounded-pill mx-2" href="../dashboard/">
                Dashboard
              </a>
              <a class="btn btn-danger rounded-pill mx-2" 
                href="https://wa.me/+919661430521?text=I%27m%20facing%20problems%20with%20the%20Routine%20Link.%20Please%20check%20for%20possible%20issues." target="_blank">
                Report an Issue
              </a>
            </div>

            <?php if (!checkForEquality(value1: $selectedBatch, value2: null, equalityType: 'strict') && !checkForEquality(value1: $selectedRoutineUrl, value2: null, equalityType: 'strict')): ?>
              <div class="d-flex justify-content-center w-100">
                <iframe class="my-5"
                        style="width:100%; max-width:600px; height:770px; pointer-events: none;"
                        frameborder="0"
                        src="<?php echo escapeOutput(value: $selectedRoutineUrl); ?>">
                </iframe>
              </div>

            <?php elseif (!checkForEquality(value1: $selectedBatch, value2: null, equalityType: 'strict')): ?>
              <div class="alert alert-light border text-center px-4 py-3 my-5" style="max-width:42rem;">
                <strong>Routine not available.</strong>
                The selected batch does not have a published routine link yet.
              </div>

            <?php endif; ?>
          </div>
        </div>
      </div>
    </section>

  <?php endif; ?>

<?php elseif(checkForEquality(value1: checkLoginStatus(db1: $db1, db2: $db2), value2: false, equalityType: 'strict')): ?>
  <section class="flex-grow-1 justify-content-start">
    <div class="container d-flex flex-column">
      <div class="row gx-0 align-items-center justify-content-center">
        <div class="col-12 col-lg-8 col-md-10 px-8 py-8">
          <p class="mb-4 display-4 fw-bold text-center">
            Routine Viewer
            <span class="fs-3 mt-3">for <?php echo escapeOutput(value: date(format: 'F') . ' ' . date(format: 'Y')); ?></span>
          </p>

          <p class="my-5 mb-7 text-gray-800 fs-lg" style="max-width:48rem;">
            Choose a batch to review its published routine. This is useful for faculty planning and admin oversight across active batches.
          </p>

          <?php if (checkForEquality(value1: $activeBatchList, value2: [], equalityType: 'strict')): ?>
            <div class="alert alert-light border text-center px-4 py-3 my-4" style="max-width:42rem;">
              <strong>No active batches are configured yet.</strong>
              Add batches from the admin panel to use the routine viewer here.
            </div>

          <div class="d-flex flex-wrap align-items-center justify-content-center w-100">
            <?php else: ?>
              <form method="GET" action="./" class="mb-5 d-flex flex-column">
                <div class="row g-3 align-items-center justify-content-between w-100">
                  <div class="col form-group">
                    <label class="form-label" for="batchSelect">Select Batch</label>
                    <select
                      class="form-select form-select-lg"
                      id="batchSelect"
                      name="batch"
                      required>
                      <option value="" disabled <?php echo is_null(value: $selectedBatch) ? 'selected' : ''; ?>>
                        Choose Batch for Routine Viewing
                      </option>
                      <?php foreach ($activeBatchList as $batch): ?>
                        <?php $normalizedBatch = normalizeBatchCode(batchCode: (string) $batch); ?>
                        <option value="<?php echo escapeOutput(value: (string) $normalizedBatch); ?>" <?php echo checkForEquality(value1: $selectedBatch, value2: $normalizedBatch, equalityType: 'strict') ? 'selected' : ''; ?>>
                          <?php echo escapeOutput(value: prettyPrintClassCode(code: (string) $normalizedBatch)); ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="col-12 col-md-auto">
                    <button class="btn btn-primary rounded-pill position-relative" 
                            style="top: 7px;"
                            type="submit">
                      Load Routine
                    </button>
                  </div>
                </div>
              </form>

            <?php endif; ?>

            <?php if (!checkForEquality(value1: $selectedBatch, value2: null, equalityType: 'strict') && !checkForEquality(value1: $selectedRoutineUrl, value2: null, equalityType: 'strict')): ?>
              
              <div class="d-flex justify-content-center w-100">
                <iframe class="my-5"
                        style="width:100%; max-width:600px; height:770px; pointer-events: none;"
                        frameborder="0"
                        src="<?php echo escapeOutput(value: $selectedRoutineUrl); ?>">
                </iframe>
              </div>
              
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Migration Notice Dialog -->
  <dialog class="ci-dialog ci-dialog--sm" id="routineMigrationDialog" aria-labelledby="routineMigrationDialogTitle">
    <div class="ci-dialog__header">
      <h4 class="fw-semibold mb-0" id="routineMigrationDialogTitle">Routines Are Moving</h4>
      <button
        type="button"
        class="ci-dialog__close"
        data-action="close-dialog"
        data-target="routineMigrationDialog"
        aria-label="Close"></button>
    </div>
    <div class="ci-dialog__body">
      <p class="text-body-secondary fs-sm mb-0">
        This Routine Viewer is moving into the account system. Soon, viewing routines will require you to be logged in with your student or faculty account. 
      </p>
      <p class="text-body-secondary fs-sm mb-0">
        Public access to this page will be discontinued. If you don't have an account yet, go to 
        <a href="/register" class="fw-bold text-decoration-underline">Register as Student</a> and create an account with us.
      </p>
    </div>
    <div class="ci-dialog__footer">
      <button
        type="button"
        class="btn btn-primary rounded-pill px-4"
        data-action="close-dialog"
        data-target="routineMigrationDialog">
        Got it
      </button>
    </div>
  </dialog>

  <script type="text/javascript" nonce="<?= escapeOutput(value: CSP_NONCE); ?>">
    document.addEventListener('DOMContentLoaded', function () {
      if (typeof openDialog === 'function') {
        openDialog('routineMigrationDialog');
      } else {
        const dialog = document.getElementById('routineMigrationDialog');
        if (dialog instanceof HTMLDialogElement) dialog.showModal();
      }
    });

    document.addEventListener('click', function(e) {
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
  </script>

<?php endif; ?>

  <script type="text/javascript" src="../library/js/utils.js" nonce="<?= escapeOutput(value: CSP_NONCE); ?>"></script>

<?php require_once __DIR__ . '/../components/accounts/footer.php'; ?>