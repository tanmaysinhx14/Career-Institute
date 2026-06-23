<?php
  require __DIR__ . '/../bootstrap.php';

  $bootstrapData = bootstrapAccounts(options: [
    'require_login' => true,
    'required_roles' => ['admin'],
  ]);

  extract(array: $bootstrapData);
?>

<?php // Backend for Active Batchlist 
  if (isset($_POST['submitActiveBatchlist'])) {
    $csrf_token = escapeOutput(value: $_POST['csrf_token']) ?? null;
    if(validateCsrfToken(token: $csrf_token)) {
      unsetCsrfToken();

      $activeBatchlist = [];

      if (isset($_POST['CBSEOptions'])) {
        foreach ($_POST['CBSEOptions'] as $cbseOption) {
          $activeBatchlist[] = $cbseOption;
        }
      }

      if (isset($_POST['BSEBOptions'])) {
        foreach ($_POST['BSEBOptions'] as $bsebOption) {
          $activeBatchlist[] = $bsebOption;
        }
      }

      if (isset($_POST['ICSEOptions'])) {
        foreach ($_POST['ICSEOptions'] as $icseOption) {
          $activeBatchlist[] = $icseOption;
        }
      }

      $currentAttemptForUpdatingBatchlist = 0;
      $maxAttemptsForUpdatingBatchlist = 3;

      while($currentAttemptForUpdatingBatchlist < $maxAttemptsForUpdatingBatchlist) {
        try {
          $STMT_updateActiveBatchlist = "UPDATE app_configurations
                                        SET value = :value
                                        WHERE parameter = :parameter";

          $updateActiveBatchlist = $db2->prepare(query: $STMT_updateActiveBatchlist);

          $updateActiveBatchlist->bindValue(param: ':value', value: json_encode(value: $activeBatchlist));
          $updateActiveBatchlist->bindValue(param: ':parameter', value: 'active_batchlist');

          if ($updateActiveBatchlist->execute()) {
            setToast(message: 'Batchlist Updated Successfully.', type: 'success');
            break;
          }
        }
        catch (PDOException $ex) {
          if(!isRetryablePdoException(ex: $ex)) {
            setToast(message: 'Error occurred while Updating Batchlist. Contact Admin.', type: 'danger');

            logAppError(db: $db2, usercode: $_SESSION['usercode'], url: getCurrentURL(), type: 'DATABASE',
              desc: 'Error occurred while Updating Batchlist: ' . $ex->getMessage());

            break;
          }
        }
        $currentAttemptForUpdatingBatchlist++;
        sleep(seconds: 5);
      }
      if ($currentAttemptForUpdatingBatchlist >= $maxAttemptsForUpdatingBatchlist) {
        setToast(message: 'Error occurred while Updating Batchlist. Contact Admin.', type: 'danger');
      }
    }
    else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
  }

  if (isset($_POST['submitAppStatus'])) {
  $csrf_token = escapeOutput(value: $_POST['csrf_token']) ?? null;
  if (validateCsrfToken(token: $csrf_token)) {
    unsetCsrfToken();

    $newStatus = isset($_POST['appStatusToggle']) ? 'MAINTENANCE_MODE' : 'DEPLOYED_MODE';

    $currentAttempt = 0;
    $maxAttempts = 3;
    while ($currentAttempt < $maxAttempts) {
      try {
        $STMT = "UPDATE app_configurations SET value = :value WHERE parameter = :parameter";
        $stmt = $db2->prepare(query: $STMT);
        $stmt->bindValue(param: ':value', value: $newStatus);
        $stmt->bindValue(param: ':parameter', value: 'app_status');
        if ($stmt->execute()) {
          setToast(message: 'App Status Updated Successfully.', type: 'success');
          break;
        }
      } catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          setToast(message: 'Error occurred while Updating App Status. Contact Admin.', type: 'danger');
          logAppError(db: $db2, usercode: $_SESSION['usercode'], url: getCurrentURL(), type: 'DATABASE',
            desc: 'Error occurred while Updating App Status: ' . $ex->getMessage());
          break;
        }
      }
      $currentAttempt++;
      sleep(seconds: 5);
    }
    if ($currentAttempt >= $maxAttempts) {
      setToast(message: 'Error occurred while Updating App Status. Contact Admin.', type: 'danger');
    }
  } else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
  }

  if (isset($_POST['submitActiveSubjectlist'])) {
    $csrf_token = escapeOutput(value: $_POST['csrf_token']) ?? null;
    if (validateCsrfToken(token: $csrf_token)) {
      unsetCsrfToken();

      $activeSubjectlist = [];
      if (isset($_POST['SubjectOptions'])) {
        foreach ($_POST['SubjectOptions'] as $subjectOption) {
          $activeSubjectlist[] = $subjectOption;
        }
      }

      $currentAttempt = 0;
      $maxAttempts = 3;
      while ($currentAttempt < $maxAttempts) {
        try {
          $STMT = "UPDATE app_configurations SET value = :value WHERE parameter = :parameter";
          $stmt = $db2->prepare(query: $STMT);
          $stmt->bindValue(param: ':value', value: json_encode(value: $activeSubjectlist));
          $stmt->bindValue(param: ':parameter', value: 'active_subjectlist');
          if ($stmt->execute()) {
            setToast(message: 'Subject list Updated Successfully.', type: 'success');
            break;
          }
        } catch (PDOException $ex) {
          if (!isRetryablePdoException(ex: $ex)) {
            setToast(message: 'Error occurred while Updating Subject list. Contact Admin.', type: 'danger');
            logAppError(db: $db2, usercode: $_SESSION['usercode'], url: getCurrentURL(), type: 'DATABASE',
              desc: 'Error occurred while Updating Subject list: ' . $ex->getMessage());
            break;
          }
        }
        $currentAttempt++;
        sleep(seconds: 5);
      }
      if ($currentAttempt >= $maxAttempts) {
        setToast(message: 'Error occurred while Updating Subject list. Contact Admin.', type: 'danger');
      }
    }
    else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
  }

    function checkForActiveBatches(array $currentActiveBatches, string $batchToCheck): ?bool {
      foreach ($currentActiveBatches as $activeBatch) {
        if (checkForEquality(value1: $activeBatch, value2: $batchToCheck, equalityType: 'strict')) {
          return true;
        }
      }
      return false;
    }

  $currentActiveBatches  = retrieveActiveBatchlist(db: $db2);
  $currentAppStatus      = retrieveAppStatus(db: $db2);
  $currentActiveSubjects = retrieveActiveSubjectlist(db: $db2);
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
          <button type="button" class="btn btn-outline-secondary rounded-pill px-4"
                  onclick="openDialog('appStatusDialog')">
            <span class="material-symbols-outlined align-middle fs-sm"
                  style="font-size:1.1rem;">
              <?php echo $currentAppStatus['value'] === 'MAINTENANCE_MODE' ? 'build' : 'check_circle'; ?>
            </span>
            App Status:
            <?php echo $currentAppStatus['value'] === 'MAINTENANCE_MODE' ? 'Maintenance' : 'Deployed'; ?>
          </button>
          <button type="button" class="btn btn-outline-secondary rounded-pill px-4"
                  onclick="openDialog('subjectListDialog')">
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
                <label>
                  <input class="form-check-input"
                          type="checkbox"
                          name="CBSEOptions[]"
                          value="5-CBSE-NULL"
                          <?php echo checkForActiveBatches(currentActiveBatches: json_decode(json: $currentActiveBatches['value']),
                            batchToCheck: '5-CBSE-NULL') ? 'checked' : ''; ?> />
                </label>
                <label class="form-check-label" for="CBSEOptions[]">V CBSE</label>
              </div>
              <div class="form-check form-switch mt-3">
                <label>
                  <input class="form-check-input"
                          type="checkbox"
                          name="CBSEOptions[]"
                          value="6-CBSE-NULL"
                          <?php echo checkForActiveBatches(currentActiveBatches: json_decode(json: $currentActiveBatches['value']),
                            batchToCheck: '6-CBSE-NULL') ? 'checked' : ''; ?> />
                </label>
                <label class="form-check-label" for="CBSEOptions[]">VI CBSE</label>
              </div>
              <div class="form-check form-switch mt-3">
                <label>
                  <input class="form-check-input"
                          type="checkbox"
                          name="CBSEOptions[]"
                          value="7-CBSE-NULL"
                          <?php echo checkForActiveBatches(currentActiveBatches: json_decode(json: $currentActiveBatches['value']),
                            batchToCheck: '7-CBSE-NULL') ? 'checked' : ''; ?> />
                </label>
                <label class="form-check-label" for="CBSEOptions[]">VII CBSE</label>
              </div>
              <div class="form-check form-switch mt-3">
                <label>
                  <input class="form-check-input"
                          type="checkbox"
                          name="CBSEOptions[]"
                          value="8-CBSE-NULL"
                          <?php echo checkForActiveBatches(currentActiveBatches: json_decode(json: $currentActiveBatches['value']),
                            batchToCheck: '8-CBSE-NULL') ? 'checked' : ''; ?> />
                </label>
                <label class="form-check-label" for="CBSEOptions[]">VIII CBSE</label>
              </div>
              <div class="form-check form-switch mt-3">
                <label>
                  <input class="form-check-input"
                          type="checkbox"
                          name="CBSEOptions[]"
                          value="9-CBSE-NULL"
                          <?php echo checkForActiveBatches(currentActiveBatches: json_decode(json: $currentActiveBatches['value']),
                            batchToCheck: '9-CBSE-NULL') ? 'checked' : ''; ?> />
                </label>
                <label class="form-check-label" for="CBSEOptions[]">IX CBSE</label>
              </div>
            </div>

            <!-- CBSE Multiple Batch Options -->
            <hr class="m-0 mt-3">

            <!-- CBSE Xth Options -->
            <div class="form-group row row-cols-2 justify-content-center">
              <div class="col form-check form-switch mt-3">
                <label>
                  <input class="form-check-input"
                          type="checkbox"
                          name="CBSEOptions[]"
                          value="10-CBSE-NULL"
                          <?php echo checkForActiveBatches(currentActiveBatches: json_decode(json: $currentActiveBatches['value']),
                            batchToCheck: '10-CBSE-NULL') ? 'checked' : ''; ?> />
                </label>
                <label class="form-check-label" for="CBSEOptions[]">X CBSE</label>
              </div>
              <div class="col form-check form-switch mt-3">
                <label>
                  <input class="form-check-input"
                          type="checkbox"
                          name="CBSEOptions[]"
                          value="10-CBSE-D"
                          <?php echo checkForActiveBatches(currentActiveBatches: json_decode(json: $currentActiveBatches['value']),
                            batchToCheck: '10-CBSE-D') ? 'checked' : ''; ?> />
                </label>
                <label class="form-check-label">X CBSE (D)</label>
              </div>

              <div class="col form-check form-switch mt-3">
                <label>
                  <input class="form-check-input"
                          type="checkbox"
                          name="CBSEOptions[]"
                          value="10-CBSE-E"
                          <?php echo checkForActiveBatches(currentActiveBatches: json_decode(json: $currentActiveBatches['value']),
                            batchToCheck: '10-CBSE-E') ? 'checked' : ''; ?> />
                </label>
                <label class="form-check-label">X CBSE (E)</label>
              </div>

              <div class="col form-check form-switch mt-3">
                <label>
                  <input class="form-check-input"
                          type="checkbox"
                          name="CBSEOptions[]"
                          value="10-CBSE-P"
                          <?php echo checkForActiveBatches(currentActiveBatches: json_decode(json: $currentActiveBatches['value']),
                            batchToCheck: '10-CBSE-P') ? 'checked' : ''; ?> />
                </label>
                <label class="form-check-label">X CBSE (P)</label>
              </div>
            </div>

            <hr class="m-0 mt-3">

            <!-- CBSE XIth Options -->
            <div class="form-group row">
              <div class="col-auto form-check form-switch mt-3">
                <label>
                  <input class="form-check-input"
                          type="checkbox"
                          name="CBSEOptions[]"
                          value="11-CBSE-Science"
                          <?php echo checkForActiveBatches(currentActiveBatches: json_decode(json: $currentActiveBatches['value']),
                            batchToCheck: '11-CBSE-Science') ? 'checked' : ''; ?> />
                </label>
                <label class="form-check-label" for="CBSEOptions[]">XI CBSE (Science)</label>
              </div>
              <div class="col-auto form-check form-switch mt-3">
                <label>
                  <input class="form-check-input"
                          type="checkbox"
                          name="CBSEOptions[]"
                          value="11-CBSE-Arts"
                          <?php echo checkForActiveBatches(currentActiveBatches: json_decode(json: $currentActiveBatches['value']),
                            batchToCheck: '11-CBSE-Arts') ? 'checked' : ''; ?> />
                </label>
                <label class="form-check-label" for="CBSEOptions[]">XI CBSE (Arts)</label>
              </div>
            </div>

            <!-- CBSE XIIth Options -->
            <hr class="m-0 mt-3">
            <div class="form-group row">
              <div class="col-auto form-check form-switch mt-3">
                <label>
                  <input class="form-check-input"
                          type="checkbox"
                          name="CBSEOptions[]"
                          value="12-CBSE-Science"
                          <?php echo checkForActiveBatches(currentActiveBatches: json_decode(json: $currentActiveBatches['value']),
                            batchToCheck: '12-CBSE-Science') ? 'checked' : ''; ?> />
                </label>
                <label class="form-check-label" for="CBSEOptions[]">XII CBSE (Science)</label>
              </div>
              <div class="col-auto form-check form-switch mt-3">
                <label>
                  <input class="form-check-input"
                          type="checkbox"
                          name="CBSEOptions[]"
                          value="12-CBSE-Arts"
                          <?php echo checkForActiveBatches(currentActiveBatches: json_decode(json: $currentActiveBatches['value']),
                            batchToCheck: '12-CBSE-Arts') ? 'checked' : ''; ?> />
                </label>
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
                <label>
                  <input class="form-check-input"
                          type="checkbox"
                          name="BSEBOptions[]"
                          value="7-BSEB-NULL"
                          <?php echo checkForActiveBatches(currentActiveBatches: json_decode(json: $currentActiveBatches['value']),
                            batchToCheck: '7-BSEB-NULL') ? 'checked' : ''; ?> />
                </label>
                <label class="form-check-label" for="BSEBOptions[]">VII BSEB</label>
              </div>
              <div class="form-check form-switch mt-3">
                <label>
                  <input class="form-check-input"
                          type="checkbox"
                          name="BSEBOptions[]"
                          value="8-BSEB-NULL"
                          <?php echo checkForActiveBatches(currentActiveBatches: json_decode(json: $currentActiveBatches['value']),
                            batchToCheck: '8-BSEB-NULL') ? 'checked' : ''; ?> />
                </label>
                <label class="form-check-label" for="BSEBOptions[]">VIII BSEB</label>
              </div>
              <div class="form-check form-switch mt-3">
                <label>
                  <input class="form-check-input"
                          type="checkbox"
                          name="BSEBOptions[]"
                          value="9-BSEB-NULL"
                          <?php echo checkForActiveBatches(currentActiveBatches: json_decode(json: $currentActiveBatches['value']),
                            batchToCheck: '9-BSEB-NULL') ? 'checked' : ''; ?> />
                </label>
                <label class="form-check-label" for="BSEBOptions[]">IX BSEB</label>
              </div>
              <div class="form-check form-switch mt-3">
                <label>
                  <input class="form-check-input"
                          type="checkbox"
                          name="BSEBOptions[]"
                          value="10-BSEB-NULL"
                          <?php echo checkForActiveBatches(currentActiveBatches: json_decode(json: $currentActiveBatches['value']),
                            batchToCheck: '10-BSEB-NULL') ? 'checked' : ''; ?> />
                </label>
                <label class="form-check-label" for="BSEBOptions[]">X BSEB</label>
              </div>
            </div>

            <!-- BSEB XIth Options -->
            <hr class="m-0 mt-3">

            <div class="form-group row">
              <div class="col-auto form-check form-switch mt-3">
                <label>
                  <input class="form-check-input"
                          type="checkbox"
                          name="BSEBOptions[]"
                          value="11-BSEB-Science"
                          <?php echo checkForActiveBatches(currentActiveBatches: json_decode(json: $currentActiveBatches['value']),
                            batchToCheck: '11-BSEB-Science') ? 'checked' : ''; ?> />
                </label>
                <label class="form-check-label" for="BSEBOptions[]">XI BSEB (Science)</label>
              </div>
              <div class="col-auto form-check form-switch mt-3">
                <label>
                  <input class="form-check-input"
                          type="checkbox"
                          name="BSEBOptions[]"
                          value="11-BSEB-Arts"
                          <?php echo checkForActiveBatches(currentActiveBatches: json_decode(json: $currentActiveBatches['value']),
                            batchToCheck: '11-BSEB-Arts') ? 'checked' : ''; ?> />
                </label>
                <label class="form-check-label" for="BSEBOptions[]">XI BSEB (Arts)</label>
              </div>
            </div>

            <hr class="m-0 mt-3">

            <!-- BSEB XIIth Options -->
            <div class="form-group row">
              <div class="col-auto form-check form-switch mt-3">
                <label>
                  <input class="form-check-input"
                          type="checkbox"
                          name="BSEBOptions[]"
                          value="12-BSEB-Science"
                          <?php echo checkForActiveBatches(currentActiveBatches: json_decode(json: $currentActiveBatches['value']),
                            batchToCheck: '12-BSEB-Science') ? 'checked' : ''; ?> />
                </label>
                <label class="form-check-label" for="BSEBOptions[]">XII BSEB (Science)</label>
              </div>
              <div class="col-auto form-check form-switch mt-3">
                <label>
                  <input class="form-check-input"
                          type="checkbox"
                          name="BSEBOptions[]"
                          value="12-BSEB-Arts"
                          <?php echo checkForActiveBatches(currentActiveBatches: json_decode(json: $currentActiveBatches['value']),
                            batchToCheck: '12-BSEB-Arts') ? 'checked' : ''; ?> />
                </label>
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
                <label>
                  <input class="form-check-input"
                          type="checkbox"
                          name="ICSEOptions[]"
                          value="5-ICSE-NULL"
                          <?php echo checkForActiveBatches(currentActiveBatches: json_decode(json: $currentActiveBatches['value']),
                            batchToCheck: '5-ICSE-NULL') ? 'checked' : ''; ?> />
                </label>
                <label class="form-check-label" for="ICSEOptions[]">V ICSE</label>
              </div>
              <div class="form-check form-switch mt-3">
                <label>
                  <input class="form-check-input"
                          type="checkbox"
                          name="ICSEOptions[]"
                          value="6-ICSE-NULL"
                          <?php echo checkForActiveBatches(currentActiveBatches: json_decode(json: $currentActiveBatches['value']),
                            batchToCheck: '6-ICSE-NULL') ? 'checked' : ''; ?> />
                </label>
                <label class="form-check-label" for="ICSEOptions[]">VI ICSE</label>
              </div>
              <div class="form-check form-switch mt-3">
                <label>
                  <input class="form-check-input"
                          type="checkbox"
                          name="ICSEOptions[]"
                          value="7-ICSE-NULL"
                          <?php echo checkForActiveBatches(currentActiveBatches: json_decode(json: $currentActiveBatches['value']),
                            batchToCheck: '7-ICSE-NULL') ? 'checked' : ''; ?> />
                </label>
                <label class="form-check-label" for="ICSEOptions[]">VII ICSE</label>
              </div>
              <div class="form-check form-switch mt-3">
                <label>
                  <input class="form-check-input"
                          type="checkbox"
                          name="ICSEOptions[]"
                          value="8-ICSE-NULL"
                          <?php echo checkForActiveBatches(currentActiveBatches: json_decode(json: $currentActiveBatches['value']),
                            batchToCheck: '8-ICSE-NULL') ? 'checked' : ''; ?> />
                </label>
                <label class="form-check-label" for="ICSEOptions[]">VIII ICSE</label>
              </div>
              <div class="form-check form-switch mt-3">
                <label>
                  <input class="form-check-input"
                          type="checkbox"
                          name="ICSEOptions[]"
                          value="9-ICSE-NULL"
                          <?php echo checkForActiveBatches(currentActiveBatches: json_decode(json: $currentActiveBatches['value']),
                            batchToCheck: '9-ICSE-NULL') ? 'checked' : ''; ?> />
                </label>
                <label class="form-check-label" for="ICSEOptions[]">IX ICSE</label>
              </div>
              <div class="form-check form-switch mt-3">
                <label>
                  <input class="form-check-input"
                          type="checkbox"
                          name="ICSEOptions[]"
                          value="10-ICSE-NULL"
                          <?php echo checkForActiveBatches(currentActiveBatches: json_decode(json: $currentActiveBatches['value']),
                            batchToCheck: '10-ICSE-NULL') ? 'checked' : ''; ?> />
                </label>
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
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(string: generateCsrfToken()); ?>" />
      </form>

    </div>
  </div>
</section>

<!-- App Status Dialog -->
<dialog class="ci-dialog ci-dialog--sm" id="appStatusDialog" aria-labelledby="appStatusDialogTitle">
  <form method="POST" action="./">
    <div class="ci-dialog__header">
      <h5 class="fw-semibold mb-0" id="appStatusDialogTitle">App Status</h5>
      <button type="button" class="ci-dialog__close" onclick="closeDialog('appStatusDialog')" aria-label="Close"></button>
    </div>
    <div class="ci-dialog__body">
      <p class="text-body-secondary fs-sm mb-3">
        Enabling maintenance mode blocks access for all non-admin users.
      </p>
      <div class="border rounded-3 px-3 py-3">
        <input class="form-check-input me-2" type="checkbox" id="appStatusToggle" name="appStatusToggle"
               <?php echo $currentAppStatus['value'] === 'MAINTENANCE_MODE' ? 'checked' : ''; ?> />
        <label class="form-check-label fw-semibold" for="appStatusToggle">Maintenance Mode</label>
      </div>
    </div>
    <div class="ci-dialog__footer">
      <button type="button" class="btn btn-outline-secondary rounded-pill px-4" onclick="closeDialog('appStatusDialog')">Cancel</button>
      <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(string: generateCsrfToken()); ?>" />
      <button type="submit" name="submitAppStatus" class="btn btn-primary rounded-pill px-4">Save</button>
    </div>
  </form>
</dialog>

<!-- Subject List Dialog -->
<dialog class="ci-dialog" id="subjectListDialog" aria-labelledby="subjectListDialogTitle">
  <form method="POST" action="./">
    <div class="ci-dialog__header">
      <h5 class="fw-semibold mb-0" id="subjectListDialogTitle">Active Subject List</h5>
      <button type="button" class="ci-dialog__close" onclick="closeDialog('subjectListDialog')" aria-label="Close"></button>
    </div>
    <div class="ci-dialog__body">
      <div class="row row-cols-2 row-cols-md-3 g-2">
        <?php foreach ([
          "Science","Physics","Chemistry","Biology","Social Science","History","Civics",
          "Geography","Economics","English","Mathematics","Hindi","Sanskrit",
          "Political Science","Psychology","Sociology","Home Sciences"
        ] as $subject): ?>
          <div class="col form-check">
            <input class="form-check-input" type="checkbox" name="SubjectOptions[]"
                   id="subject_<?php echo str_replace(search: ' ', replace: '_', subject: $subject); ?>"
                   value="<?php echo $subject; ?>"
                   <?php echo checkForActiveBatches(currentActiveBatches: json_decode(json: $currentActiveSubjects['value']), batchToCheck: $subject) ? 'checked' : ''; ?> />
            <label class="form-check-label fs-sm" for="subject_<?php echo str_replace(search: ' ', replace: '_', subject: $subject); ?>">
              <?php echo $subject; ?>
            </label>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="ci-dialog__footer">
      <button type="button" class="btn btn-outline-secondary rounded-pill px-4" onclick="closeDialog('subjectListDialog')">Cancel</button>
      <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(string: generateCsrfToken()); ?>" />
      <button type="submit" name="submitActiveSubjectlist" class="btn btn-primary rounded-pill px-4">Save</button>
    </div>
  </form>
</dialog>

<script type="text/javascript" src="../library/js/utils.js"></script>

<?php require_once __DIR__ . '/../components/accounts/footer.php'; ?>