<?php // Bootstrapper + Page Worker Integration
  require __DIR__ . '/../bootstrap.php';

  $bootstrapData = bootstrapAccounts(
    options: ['require_login' => true, 'required_roles' => ['faculty', 'admin']]);

  extract(array: $bootstrapData);

  require __DIR__ . '/../functions/workers/dailyClassRecords.php';
?>

<?php
  switch ($_SESSION['role']) {
    case 'faculty':
      $isFaculty = true;
      $isAdmin = false;
      break;
    case 'admin':
      $isFaculty = false;
      $isAdmin = true;
      break;
  }

  $activeBatchesRaw = retrieveActiveBatchlist(db2: $db2);
  $activeBatches = json_decode(json: $activeBatchesRaw['value'] ?? '[]', associative: true) ?: [];

  $activeSubjectsRaw = retrieveActiveSubjectlist(db2: $db2);
  $activeSubjects = json_decode(json: $activeSubjectsRaw['value'] ?? '[]', associative: true) ?: [];
?>

<?php // Faculty Valid Pairs Builder: Batch + Subject
  // Faculty Assigned Pairs (For Form Rendering + Submission Validation)
  $assignedPairs = [];

  if ($isFaculty) {
    $assignedPairs =
      getAssignedPairs(
        db1: $db1,
        currentUsercode: $_SESSION['usercode'],
        activeBatches: $activeBatches,
        activeSubjects: $activeSubjects,
        db2: $db2
      );
  }
?>

<?php // Daily Class Records: Adding Records by Faculty
  if (isset($_POST['submitClassRecord']) && $isFaculty) {
    $csrfTokenValue = isset($_POST['csrf_token']) ? normalizeInput(value: $_POST['csrf_token']) : null;

    if (validateCSRFToken(token: $csrfTokenValue)) { // CSRF Validation
      unsetCsrfToken(token: $csrfTokenValue);

      // normalizeInput() actively trims and truncates either first 'n' characters of input if maxlength attribute is explicitly mentioned or 255 characters if not mentioned.
      $submittedBatch   = normalizeInput(value: $_POST['batch_code']  ?? '');
      $submittedSubject = normalizeInput(value: $_POST['subject']     ?? '');
      $chapter          = normalizeInput(value: $_POST['chapter']     ?? '');
      $topic            = normalizeInput(value: $_POST['topic']       ?? '');
      $description      = normalizeInput(value: $_POST['description'] ?? '', maxLength: 1000);

      $isValidDCREntry = true;
      $pairValid = false;
      foreach ($assignedPairs as $pair) {
        if ($pair['batch'] === $submittedBatch && $pair['subject'] === $submittedSubject) {
          $pairValid = true;
          break;
        }
      }

      if (!$pairValid) {
        setToast(message: 'Invalid batch-subject pair. Submit only for your assigned batches.', type: 'danger');
        $isValidDCREntry = false;
      }

      if (!in_array(needle: $submittedBatch, haystack: $activeBatches, strict: true)) {
        setToast(message: 'The batch chosen is invalid or inactive.', type: 'danger');
        $isValidDCREntry = false;
      }

      if (!in_array(needle: $submittedSubject, haystack: $activeSubjects, strict: true)) {
        setToast(message: 'The subject chosen is invalid or inactive.', type: 'danger');
        $isValidDCREntry = false;
      }

      if ($isValidDCREntry && !validateDoublyCappedRequiredText(text: $chapter)) {
        setToast(message: 'Chapter name must be at least 1 character.', type: 'danger');
        $isValidDCREntry = false;
      }

      if ($isValidDCREntry && !validateDoublyCappedRequiredText(text: $topic)) {
        setToast(message: 'Topic name must be at least 1 character.', type: 'danger');
        $isValidDCREntry = false;
      }

      // Description is optional field
      if ($isValidDCREntry && !empty($description) && !validateHigherCappedRequiredText(text: $description, max: 1000)) {
        setToast(message: 'Description contains invalid characters or exceeds 1000 characters.', type: 'danger');
        $isValidDCREntry = false;
      }

      if ($isValidDCREntry) {
        $wordCount = $description ? str_word_count(string: trim(string: $description)) : 0;

        $descValue = trim(string: $description) ?: null;

        // Inserts Daily Class Records
        insertDailyClassRecord(
          db2: $db2,
          currentUsercode: $_SESSION['usercode'],
          submittedBatch: $submittedBatch,
          submittedSubject: $submittedSubject,
          chapter: $chapter,
          topic: $topic,
          descValue: $descValue,
          wordCount: $wordCount
        );
      }
    }
    else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
    redirectTo(url: './');
  }
?>

<?php // Daily Class Records: Delete Records by Admin + Faculty
  if (isset($_POST['deleteClassRecord'])) {
    $csrfTokenValue = isset($_POST['csrf_token']) ? normalizeInput(value: $_POST['csrf_token']) : null;

    if (validateCSRFToken(token: $csrfTokenValue)) { // CSRF Validation
      unsetCsrfToken(token: $csrfTokenValue);

      $deleteId = (int)($_POST['record_id'] ?? 0);

      if (!validateNonZeroInteger(value: $deleteId)) {
        setToast(message: 'Invalid record ID.', type: 'danger');
      }
      else {
        // Deletes Class Records based on Admin and Faculty permissions.
        deleteDailyClassRecord(
          db2: $db2,
          isAdmin: $isAdmin,
          isFaculty: $isFaculty,
          deleteId: $deleteId,
          currentUsercode: $_SESSION['usercode']
        );
      }
    }
    else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
    redirectTo(url: './');
  }
?>

<?php // Daily Clas Records: Marking Class Records as Paid
  if (isset($_POST['markRecordsPaid']) && $isAdmin) {
    $csrfTokenValue = isset($_POST['csrf_token']) ? normalizeInput(value: $_POST['csrf_token']) : null;

    if (validateCSRFToken(token: $csrfTokenValue)) { // CSRF Validation
      unsetCsrfToken(token: $csrfTokenValue);

      $payFacUc = normalizeInput(value: $_POST['pay_faculty_uc'] ?? '');
      $payFrom  = normalizeInput(value: $_POST['pay_from']       ?? '');
      $payTo    = normalizeInput(value: $_POST['pay_to']         ?? '');
      $payNotes = normalizeInput(value: $_POST['pay_notes']      ?? '');

      $isValidPaymentMarking = true;

      if (!validateUserCodeFormat(usercode: $payFacUc)) {
        setToast(message: 'Invalid faculty details.', type: 'danger');
        $isValidPaymentMarking = false;
      }

      if (!validateDateFormat(date: $payFrom)) {
        setToast(message: 'Invalid payment date chosen', type: 'danger');
        $isValidPaymentMarking = false;
      }

      if (!validateDateFormat(date: $payTo)) {
        setToast(message: 'Invalid payment date chosen', type: 'danger');
        $isValidPaymentMarking = false;
      }

      if ($payFrom > $payTo) {
        setToast(message: 'Invalid payment Duration', type: 'danger');
        $isValidPaymentMarking = false;
      }

      if ($isValidPaymentMarking) {
        markClassRecordsAsPaid(
          db2: $db2,
          payFacUc: $payFacUc,
          payFrom: $payFrom,
          payTo: $payTo,
          payNotes: $payNotes,
          currentUsercode: $_SESSION['usercode']
        );

        header(
          header: 'Location: ./?pay_uc=' . urlencode(string: $payFacUc) . '&pay_from=' . urlencode(string: $payFrom) . '&pay_to=' . urlencode(string: $payTo) . '#paymentSection'
        );
        exit;
      }
    }
    else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
    redirectTo(url: './');
  }
?>

<?php // Daily Class Records: Data Fetch for Faculty View
  $facultyDailyClassRecords = [];
  $facultyDCRStats = ['total_classes' => 0, 'active_batches' => 0, 'total_chapters' => 0, 'teaching_days' => 0];

  if ($isFaculty) {
    $facultyDailyClassRecords = fetchFacultyClassRecords(db2: $db2, currentUsercode: $_SESSION['usercode']);

    $facultyDCRStats = fetchFacultyDCRStats(db2: $db2, currentUsercode: $_SESSION['usercode'], facultyDCRStats: $facultyDCRStats);

    // Daily Class Records: Faculty Chart Data
    $fChartSubject = [];
    $fChartBatch = [];
    $fChartQuality = ['<10' => 0, '10-29' => 0, '30-59' => 0, '60-99' => 0, '100+' => 0];
    $fChartTimeline = [];
    $fNow = new DateTime();
    for ($i = 29; $i >= 0; $i--) {
      $fChartTimeline[(clone $fNow)->modify(modifier: "-$i days")->format(format: 'Y-m-d')] = 0;
    }

    foreach ($facultyDailyClassRecords as $rec) {
      $fChartSubject[$rec['subject']] = ($fChartSubject[$rec['subject']] ?? 0) + 1;
      $bl = dcrFormatBatchLabel(code: $rec['batch_code']);
      $fChartBatch[$bl] = ($fChartBatch[$bl] ?? 0) + 1;
      $d = substr(string: $rec['record_timestamp'], offset: 0, length: 10);
      if (isset($fChartTimeline[$d])) {
        $fChartTimeline[$d]++;
      }
      $wc = (int)$rec['word_count'];
      if ($wc < 10) {
        $fChartQuality['<10']++;
      }
      elseif ($wc < 30) {
        $fChartQuality['10-29']++;
      }
      elseif ($wc < 60) {
        $fChartQuality['30-59']++;
      }
      elseif ($wc < 100) {
        $fChartQuality['60-99']++;
      }
      else $fChartQuality['100+']++;
    }
    arsort(array: $fChartSubject);
    arsort(array: $fChartBatch);
  }
?>

<?php // Daily Class Records: Data Fetch for Admin View
  $allRecords = [];
  $facultyNameMap = [];
  $adminStats = ['total_classes' => 0, 'active_faculty' => 0, 'batches_covered' => 0, 'avg_word_count' => 0];
  $chartFaculty = [];
  $chartBatch = [];
  $chartTimeline = [];
  $chartQuality = ['<10' => 0, '10-29' => 0, '30-59' => 0, '60-99' => 0, '100+' => 0];

  if ($isAdmin) {
    // Fetches faculty usercodes mapped to faculty names for admin displays.
    $facultyNameMap = fetchFacultyNameMap(db1: $db1, db2: $db2);

    // Fetches all class records for admin review (last 2000, DESC).
    $allRecords = fetchAllClassRecords(db2: $db2);

    // Timeline Skeleton for 30 days
    $now = new DateTime();
    for ($i = 29; $i >= 0; $i--) {
      $chartTimeline[(clone $now)->modify(modifier: "-$i days")->format(format: 'Y-m-d')] = 0;
    }

    $totalWords = 0;
    foreach ($allRecords as &$record) {
      $record['faculty_name'] = $facultyNameMap[$record['faculty_usercode']] ?? $record['faculty_usercode'];

      $fname = $record['faculty_name'];
      $chartFaculty[$fname] = ($chartFaculty[$fname] ?? 0) + 1;

      $blabel = dcrFormatBatchLabel(code: $record['batch_code']);
      $chartBatch[$blabel] = ($chartBatch[$blabel] ?? 0) + 1;

      $day = date(format: 'Y-m-d', timestamp: strtotime(datetime: $record['record_timestamp']));
      if (isset($chartTimeline[$day])) {
        $chartTimeline[$day]++;
      }

      $wc = (int)($record['word_count'] ?? 0);
      $totalWords += $wc;
      if ($wc < 10) {
        $chartQuality['<10']++;
      }
      elseif ($wc < 30) {
        $chartQuality['10-29']++;
      }
      elseif ($wc < 60) {
        $chartQuality['30-59']++;
      }
      elseif ($wc < 100) {
        $chartQuality['60-99']++;
      }
      else $chartQuality['100+']++;
    }
    unset($record);

    arsort(array: $chartFaculty);
    arsort(array: $chartBatch);

    $adminStats['total_classes'] = count(value: $allRecords);
    $adminStats['active_faculty'] = count(value: array_unique(array: array_column(array: $allRecords, column_key: 'faculty_usercode')));
    $adminStats['batches_covered'] = count(value: array_unique(array: array_column(array: $allRecords, column_key: 'batch_code')));
    $adminStats['avg_word_count'] = $adminStats['total_classes'] > 0 ? round(num: $totalWords / $adminStats['total_classes'], precision: 1) : 0;

    // Daily Class Records: Admin Payment Preview
    $paymentPreview = [];
    $paymentPreviewStats = ['total' => 0, 'paid' => 0, 'unpaid' => 0];
    $paymentPreviewFaculty = $paymentPreviewFrom = $paymentPreviewTo = $paymentPreviewFacultyName = '';

    if (!empty($_GET['pay_uc']) && !empty($_GET['pay_from']) && !empty($_GET['pay_to'])) {
      $paymentPreviewFaculty = normalizeInput(value: $_GET['pay_uc']);
      $paymentPreviewFrom = normalizeInput(value: $_GET['pay_from']);
      $paymentPreviewTo = normalizeInput(value: $_GET['pay_to']);
      $paymentPreviewFacultyName = $facultyNameMap[$paymentPreviewFaculty] ?? $paymentPreviewFaculty;

      if ($paymentPreviewFaculty && validateDateFormat(date: $paymentPreviewFrom) && validateDateFormat(date: $paymentPreviewTo) && $paymentPreviewFrom <= $paymentPreviewTo) {
        // Fetches payment preview records for the selected faculty and date range.
        $paymentPreview = fetchPaymentPreviewRecords(db2: $db2, paymentPreviewFaculty: $paymentPreviewFaculty, paymentPreviewFrom: $paymentPreviewFrom, paymentPreviewTo: $paymentPreviewTo);

        foreach ($paymentPreview as $rec) {
          $paymentPreviewStats['total']++;
          if ($rec['payment_ref']) {
            $paymentPreviewStats['paid']++;
          }
          else {
            $paymentPreviewStats['unpaid']++;
          }
        }
      }
    }
  }

  $csrfTokenValue = generateCsrfToken();
?>

<?php // Headers
  $page_title = "Daily Class Records | Career Institute";

  require_once '../components/accounts/header.php';

  $breadcrumb_url_1 = '../dashboard/';
  $breadcrumb_title_1 = 'Dashboard';

  $breadcrumb_url_active = './';
  $breadcrumb_title_active = 'Daily Class Records';

  require_once '../components/breadcrumb.php';
?>

<?php if ($isFaculty): // Faculty View ?>
  <section class="flex-grow-1 justify-content-start">
    <div class="container-xxl d-flex flex-column">
      <div class="row gx-0 align-items-start justify-content-center">
        <div class="col-12 px-4 px-md-8 py-8">
          <div class="d-flex align-items-start justify-content-between gap-3 mb-4">
            <div>
              <h2 class="fw-bold mb-1">Daily Class Records</h2>
              <p class="text-body-secondary mb-0">Log your class activity and track your teaching history.</p>
            </div>
            <?php if (!empty($facultyDailyClassRecords)): ?>
              <button
                class="btn btn-sm btn-outline-primary flex-shrink-0"
                id="fChartToggleBtn"
                data-action="toggle-faculty-charts"
                style="margin-top:.2rem">
                <span class="material-symbols-outlined align-middle" style="font-size:.9rem;vertical-align:-2px">bar_chart</span>
                <span id="fChartToggleLbl">Charts</span>
              </button>
            <?php endif; ?>
          </div>

          <!-- Faculty Stat Cards -->
          <div class="row g-4 mb-6">
            <?php
              $facultyStats = [['icon' => 'class', 'label' => 'Total Classes', 'value' => $facultyDCRStats['total_classes']], ['icon' => 'menu_book', 'label' => 'Chapters Covered', 'value' => $facultyDCRStats['total_chapters']], ['icon' => 'calendar_today', 'label' => 'Teaching Days', 'value' => $facultyDCRStats['teaching_days']], ['icon' => 'groups', 'label' => 'Active Batches', 'value' => $facultyDCRStats['active_batches']],];
              foreach ($facultyStats as $card):
                ?>
                <div class="col-6 col-md-3">
                  <div class="card border shadow-sm h-100">
                    <div class="card-body d-flex align-items-center gap-3 px-4 py-4">
                      <div
                        class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center"
                        style="width:44px;height:44px;flex-shrink:0;">
                        <span class="material-symbols-outlined" style="font-size:1.25rem;">
                          <?php echo escapeOutput(value: $card['icon']); ?>
                        </span>
                      </div>
                      <div>
                        <div class="fs-4 fw-bold lh-sm"><?php echo (int)$card['value']; ?></div>
                        <div class="text-body-secondary fs-sm"><?php echo escapeOutput(value: $card['label']); ?></div>
                      </div>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
          </div>

          <!-- Charts (Toggle -> ON) -->
          <?php if (!empty($facultyDailyClassRecords)): ?>
            <div id="fChartsSection" class="d-none mb-5">
              <div class="row g-3">
                <div class="col-12 col-sm-6 col-lg-4 col-xl-3">
                  <div class="card border shadow-lg h-100">
                    <div class="card-header py-2 px-3">
                      <h6 class="mb-0 fw-semibold fs-sm">Activity — Last 30 Days</h6>
                    </div>
                    <div class="card-body px-3 py-3">
                      <canvas id="fChartTimeline" style="max-height:180px;"></canvas>
                    </div>
                  </div>
                </div>

                <?php if (!empty($fChartSubject)): ?>
                  <div class="col-12 col-sm-6 col-lg-4 col-xl-3">
                    <div class="card border shadow-lg h-100">
                      <div class="card-header py-2 px-3">
                        <h6 class="mb-0 fw-semibold fs-sm">Classes by Subject</h6>
                      </div>
                      <div class="card-body px-3 py-3">
                        <canvas id="fChartSubjectBar" style="max-height:180px;"></canvas>
                      </div>
                    </div>
                  </div>
                <?php endif; ?>

                <?php if (!empty($fChartBatch)): ?>
                  <div class="col-12 col-sm-6 col-lg-4 col-xl-3">
                    <div class="card border shadow-lg h-100">
                      <div class="card-header py-2 px-3">
                        <h6 class="mb-0 fw-semibold fs-sm">Classes by Batch</h6>
                      </div>
                      <div class="card-body px-3 py-3">
                        <canvas id="fChartBatchBar" style="max-height:180px;"></canvas>
                      </div>
                    </div>
                  </div>
                <?php endif; ?>

                <div class="col-12 col-sm-6 col-lg-4 col-xl-3">
                  <div class="card border shadow-lg">
                    <div class="card-header py-2 px-3">
                      <h6 class="mb-0 fw-semibold fs-sm">Description Quality</h6>
                    </div>
                    <div class="card-body px-3 py-3">
                      <canvas id="fChartQuality" style="max-height:180px;"></canvas>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          <?php endif; ?>

          <!-- Faculty Records Table -->
          <div class="row g-4 align-items-start">
            <div class="col-12 col-lg-8 mb-5 mb-lg-0">
              <div class="card border shadow-lg">
                <div class="card-header py-3">
                  <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                    <div>
                      <h3 class="mb-0 fw-semibold">My Records</h3>
                      <small class="text-body-secondary">Your submitted class entries</small>
                    </div>
                    <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2 fs-sm" id="recordCountBadge">
                      <?php echo count(value: $facultyDailyClassRecords); ?><?php echo count(value: $facultyDailyClassRecords) === 1 ? ' Entry' : ' Entries'; ?>
                    </span>
                  </div>

                  <?php if (!empty($facultyDailyClassRecords)): ?>
                    <div class="d-flex gap-2 flex-wrap">
                      <div class="flex-grow-1 position-relative">
                        <span
                          class="material-symbols-outlined position-absolute text-body-tertiary"
                          style="top:50%;
                                   right: 1rem;
                                   transform:translateY(-50%);
                                   font-size:1.5rem;
                                   pointer-events:none;">search
                        </span>
                        <label class="form-label w-100" for="recordSearchInput">
                          <input
                            type="search"
                            id="recordSearchInput"
                            class="form-control form-control-sm"
                            placeholder="Search chapter, topic, batch…"
                            autocomplete="off"/>
                        </label>
                      </div>
                      <label class="form-label" for="recordBatchFilter">
                        <select id="recordBatchFilter" class="form-select form-select-sm" style="max-width:180px;">
                          <option value="">All Batches</option>
                          <?php
                            $uniqueBatches = array_unique(array: array_column(array: $facultyDailyClassRecords, column_key: 'batch_code'));
                            foreach ($uniqueBatches as $ub):
                              ?>
                              <option value="<?php echo escapeOutput(value: $ub); ?>">
                                <?php echo escapeOutput(value: dcrFormatBatchLabel(code: $ub)); ?>
                              </option>
                            <?php endforeach; ?>
                        </select>
                      </label>
                    </div>
                  <?php endif; ?>
                </div>

                <div class="card-body p-0">
                  <?php if (empty($facultyDailyClassRecords)): ?>
                    <div class="text-center py-7 px-4">
                      <span class="material-symbols-outlined text-body-tertiary mb-3" style="font-size:3rem;">edit_note</span>
                      <p class="fw-semibold mb-1">No Records Yet</p>
                      <p class="text-body-secondary fs-sm mb-0">Use the form on the right to submit your first class entry.</p>
                    </div>

                  <?php else: ?>
                    <div class="table-responsive">
                      <table class="table table-sm table-hover table-striped align-middle mb-0" id="recordsTable">
                        <thead class="table-light">
                          <tr>
                            <th
                              class="px-0 ps-4 fw-semibold text-body-secondary text-uppercase fs-sm"
                              style="min-width: 100px;">Batch / Subject
                            </th>
                            <th class="fw-semibold text-body-secondary text-uppercase fs-sm">Chapter / Topic / Date</th>
                            <th
                              class="px-0 fw-semibold text-body-secondary text-uppercase fs-sm text-center"
                              style="min-width: 100px;">Quality
                            </th>
                            <th class="px-0 pe-4 fw-semibold text-body-secondary text-uppercase fs-sm" style="min-width: 40px;"></th>
                          </tr>
                        </thead>
                        <tbody id="recordsTableBody">
                          <?php foreach ($facultyDailyClassRecords as $record):
                            $displayBatch = dcrFormatBatchLabel(code: $record['batch_code']);
                            $displaySubject = $record['subject'];
                            $displayChapter = $record['chapter'];
                            $displayTopic = $record['topic'];
                            $displayDesc = $record['description'] ?? '';
                            $displayDate = date(format: 'd M Y, h:i A', timestamp: strtotime(datetime: $record['record_timestamp']));
                            $score = dcrGenuinenessScore(wordCount: (int)$record['word_count']);
                            $recordId = (int)$record['record_id'];
                            ?>
                            <tr
                              data-search-chapter="<?php echo escapeOutput(value: strtolower(string: $displayChapter)); ?>"
                              data-search-topic="<?php echo escapeOutput(value: strtolower(string: $displayTopic)); ?>"
                              data-search-batch="<?php echo escapeOutput(value: strtolower(string: $displayBatch)); ?>"
                              data-batch-code="<?php echo escapeOutput(value: $record['batch_code']); ?>">
                              <td class="px-0 ps-4 py-1">
                                <div class="fw-semibold lh-sm"><?php echo escapeOutput(value: $displayBatch); ?></div>
                                <div class="text-body-secondary fs-sm"><?php echo escapeOutput(value: $displaySubject); ?></div>
                              </td>
                              <td class="px-0 py-1">
                                <div class="fw-semibold lh-sm"><?php echo escapeOutput(value: $displayChapter); ?></div>
                                <div class="text-body-secondary fs-sm"><?php echo escapeOutput(value: $displayTopic); ?></div>
                                <div class="fs-sm"><?php echo escapeOutput(value: $displayDate); ?></div>
                              </td>
                              <td class="px-0 py-1 text-center">
                                <span class="badge rounded-pill px-3 <?php echo escapeOutput(value: $score['class']); ?>">
                                  <?php echo escapeOutput(value: $score['label']); ?>
                                </span>
                                <div class="text-body-tertiary fs-sm"><?php echo (int)$record['word_count']; ?> words</div>
                              </td>
                              <td class="px-2 py-1">
                                <div class="d-flex flex-column gap-2">
                                  <?php if (!empty($displayDesc)): ?>
                                    <button
                                      type="button"
                                      class="btn btn-sm btn-secondary text-white p-0"
                                      data-action="open-desc-modal"
                                      data-desc="<?php echo escapeOutput(value: $displayDesc); ?>"
                                      data-chapter="<?php echo escapeOutput(value: $displayChapter); ?>"
                                      data-topic="<?php echo escapeOutput(value: $displayTopic); ?>"
                                      title="View description">
                                      <span class="material-symbols-outlined" style="font-size:.95rem;vertical-align:middle;">visibility</span>
                                    </button>
                                  <?php endif; ?>
                                  <button
                                    type="button"
                                    class="btn btn-sm btn-danger p-0"
                                    data-action="open-delete-modal"
                                    data-id="<?php echo $recordId; ?>"
                                    data-chapter="<?php echo escapeOutput(value: $displayChapter); ?>"
                                    title="Delete this record">
                                    <span class="material-symbols-outlined" style="font-size:.95rem;vertical-align:middle;">delete</span>
                                  </button>
                                </div>
                              </td>
                            </tr>
                          <?php endforeach; ?>
                        </tbody>
                      </table>
                      <div id="noRecordResults" class="text-center py-7 px-4 d-none">
                        <span class="material-symbols-outlined text-body-tertiary mb-3" style="font-size:3rem;">search_off</span>
                        <p class="fw-semibold mb-1">No Results Found</p>
                        <p class="text-body-secondary fs-sm mb-0">No entries match your filter.</p>
                      </div>
                    </div>

                  <?php endif; ?>
                </div>
              </div>
            </div>

            <!-- Right: Entry Form -->
            <div class="col-12 col-lg-4">
              <form method="POST" action="./" class="d-flex flex-column gap-4">
                <div class="card border shadow-lg px-3">
                  <div class="card-header py-3 ms-n3">
                    <h4 class="mb-0 fw-semibold">Add Class Entry</h4>
                    <small class="text-body-secondary">Log what was covered in today's class</small>
                  </div>
                  <div class="card-body p-4 d-flex flex-column gap-3">
                    <?php if (empty($assignedPairs)): ?>
                      <div class="text-body-secondary fs-sm border rounded-3 p-3">
                        <span class="material-symbols-outlined align-middle" style="font-size:1rem;">info</span>
                        No batch-subject pairs assigned to your account. Contact an administrator.
                      </div>

                    <?php else: ?>
                      <div class="d-flex flex-column flex-sm-row flex-lg-column justify-content-start align-items-start gap-3">
                        <!-- Batch + Subject Pair -->
                        <div class="col-12 col-sm-6 col-lg-12 mb-3">
                          <div class="form-floating">
                            <select class="form-select <?php echo $chapterBatchValidationStatus ?? ''; ?>"
                                    id="pair_select"
                                    required>
                              <option value="" selected disabled></option>
                              <?php foreach ($assignedPairs as $pair): ?>
                                <option value="<?php echo escapeOutput(value: $pair['batch']); ?>||<?php echo escapeOutput(value: $pair['subject']); ?>">
                                  <?php echo escapeOutput(value: dcrFormatBatchLabel(code: $pair['batch'])); ?>
                                  — <?php echo escapeOutput(value: $pair['subject']); ?>
                                </option>
                              <?php endforeach; ?>
                            </select>
                            <label class="form-label" for="pair_select">
                              Batch & Subject
                              <span class="text-danger">*</span>
                            </label class="form-label fw-semibold fs-sm mb-1">
                          </div>
                          <div class="form-text fs-xs">
                            <?= $chapterBatchHelpText ?? 'Select your batch and subject details.'; ?>
                          </div>

                          <!-- Hidden fields populated by JS on pair change -->
                          <input type="hidden" name="batch_code" id="batch_code_input">
                          <input type="hidden" name="subject" id="subject_input">
                        </div>

                        <!-- Chapter (datalist — allows new entries) -->
                        <div class="col-12 col-sm-6 col-lg-12 mb-3">
                          <div class="form-floating">
                            <input
                              class="form-control <?php echo $chapterInputValidationStatus ?? ''; ?>"
                              type="text"
                              id="chapter_input"
                              name="chapter"
                              list="chapter_datalist"
                              placeholder="Enter or select chapter…"
                              autocomplete="off"
                              minlength="1"
                              maxlength="255"
                              pattern="^[a-zA-Z0-9 \-:,.&()'!#/?+]{1,255}$"
                              title="Chapter Name must be between 1 and 255 characters"
                              required>
                            <datalist id="chapter_datalist"></datalist>
                            <label class="form-label" for="chapter_input">
                              Chapter
                              <span class="text-danger">*</span>
                            </label>
                          </div>

                          <div class="form-text fs-xs">
                            <?= $chapterInputHelpText ?? 'Start typing — recent chapters will appear.' ?>
                          </div>
                        </div>
                      </div>

                      <!-- Topic (datalist — depends on chapter) -->
                      <div class="form-group mb-3">
                        <div class="form-floating">
                          <input
                            class="form-control <?php echo $chapterTopicValidationStatus ?? ''; ?>"
                            type="text"
                            id="topic_input"
                            name="topic"
                            list="topic_datalist"
                            placeholder="Enter or select topic…"
                            autocomplete="off"
                            minlength="1"
                            maxlength="255"
                            pattern="^[a-zA-Z0-9 \-:,.&()'!#/?+]{1,255}$"
                            title="Chapter Topic must be between 1 and 255 characters"
                            required>
                          <datalist id="topic_datalist"></datalist>
                          <label class="form-label" for="topic_input">
                            Topic
                            <span class="text-danger">*</span>
                          </label>
                        </div>

                        <div class="form-text fs-xs">
                          <?= $chapterTopicHelpText ?? 'Topics from the same chapter will appear after you fill in Chapter.'; ?></div>
                      </div>

                      <!-- Description -->
                      <div class="form-group">
                        <div class="form-floating">
                          <textarea
                            class="form-control <?php echo $chapterDescriptionValidationStatus ?? ''; ?>"
                            id="description_input"
                            name="description"
                            style="height: 120px;"
                            maxlength="1000"
                            placeholder="Briefly describe what was covered, key points discussed, homework assigned…"></textarea>
                          <label class="form-label" for="description_input">
                            Class Description
                            <span class="badge badge-sm px-2 py-1 ms-1 bg-primary-desat rounded-pill fs-xs">Optional</span>
                          </label>
                        </div>

                        <div class="d-flex justify-content-between mt-1">
                          <div class="form-text fs-xs">
                            <?= $chapterDescriptionHelpText ?? 'Detailed descriptions improve your quality score.'; ?>
                          </div>
                          <div class="text-body-tertiary" id="wordCounter">0 words</div>
                        </div>
                      </div>
                    <?php endif; ?>
                  </div>
                </div>

                <?php if (!empty($assignedPairs)): ?>
                  <input type="hidden" name="csrf_token" value="<?= escapeOutput(value: $csrfTokenValue); ?>">
                  <button
                    class="btn btn-primary rounded-pill"
                    name="submitClassRecord"
                    type="submit">
                    Submit Class Record
                  </button>

                <?php endif; ?>
              </form>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

<?php elseif ($isAdmin): // Admin View ?>
  <section class="flex-grow-1 justify-content-start">
    <div class="container-xxl d-flex flex-column">
      <div class="row gx-0 align-items-start justify-content-center">
        <div class="col-12 px-8 py-8">
          <div class="d-flex align-items-start justify-content-between gap-3 mb-5">
            <div>
              <h2 class="fw-bold mb-1">Class Records Dashboard</h2>
              <p class="text-body-secondary mb-0">Monitor class activity and entry quality across all faculty members.</p>
            </div>
            <?php if (!empty($allRecords)): ?>
              <button
                class="btn btn-sm btn-outline-primary flex-shrink-0"
                id="adminChartToggleBtn"
                data-action="toggle-admin-charts"
                style="margin-top:.2rem">
                <span class="material-symbols-outlined align-middle" style="font-size:.9rem;vertical-align:-2px">bar_chart</span>
                <span id="adminChartToggleLbl">Charts</span>
              </button>
            <?php endif; ?>
          </div>

          <!-- Admin Stat Cards -->
          <div class="row g-4 mb-6">
            <?php
              $adminStatCards = [['icon' => 'class', 'label' => 'Total Classes Logged', 'value' => number_format(num: $adminStats['total_classes'])], ['icon' => 'person', 'label' => 'Active Faculty', 'value' => $adminStats['active_faculty']], ['icon' => 'groups', 'label' => 'Batches Covered', 'value' => $adminStats['batches_covered']], ['icon' => 'spellcheck', 'label' => 'Avg. Word Count', 'value' => $adminStats['avg_word_count']],];
              foreach ($adminStatCards as $card):
                ?>
                <div class="col-6 col-md-3">
                  <div class="card border shadow-sm h-100">
                    <div class="card-body d-flex align-items-center gap-3 px-4 py-4">
                      <div
                        class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center"
                        style="width:44px;height:44px;flex-shrink:0;">
                        <span class="material-symbols-outlined" style="font-size:1.25rem;"><?php echo $card['icon']; ?></span>
                      </div>
                      <div>
                        <div class="fs-4 fw-bold lh-sm"><?php echo $card['value']; ?></div>
                        <div class="text-body-secondary fs-sm"><?php echo $card['label']; ?></div>
                      </div>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
          </div>

          <div id="adminChartsSection" class="d-none mb-5">
            <!-- Charts Row 1: Faculty Bar + Batch Donut -->
            <div class="row g-3">
              <div class="col-12 col-sm-6 col-lg-4 col-xl-3">
                <div class="card border shadow-lg h-100">
                  <div class="card-header py-3">
                    <h5 class="mb-0 fw-semibold">Classes per Faculty</h5>
                    <small class="text-body-secondary">Total entries submitted by each faculty member</small>
                  </div>
                  <div class="card-body px-4 py-4" style="min-height:260px;">
                    <?php if (empty($chartFaculty)): ?>
                      <div class="d-flex align-items-center justify-content-center h-100 text-body-tertiary fs-sm">No data yet.</div>
                    <?php else: ?>
                      <canvas id="chartFacultyBar"></canvas>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
              <div class="col-12 col-sm-6 col-lg-4 col-xl-3">
                <div class="card border shadow-lg h-100">
                  <div class="card-header py-3">
                    <h5 class="mb-0 fw-semibold">Classes per Batch</h5>
                    <small class="text-body-secondary">Distribution across active batches</small>
                  </div>
                  <div class="card-body d-flex align-items-center justify-content-center px-4 py-4" style="min-height:260px;">
                    <?php if (empty($chartBatch)): ?>
                      <div class="text-body-tertiary fs-sm">No data yet.</div>
                    <?php else: ?>
                      <canvas id="chartBatchDonut" style="max-height:230px;"></canvas>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
              <div class="col-12 col-sm-6 col-lg-4 col-xl-3">
                <div class="card border shadow-lg h-100">
                  <div class="card-header py-3">
                    <h5 class="mb-0 fw-semibold">Class Activity — Last 30 Days</h5>
                    <small class="text-body-secondary">Number of entries submitted per day</small>
                  </div>
                  <div class="card-body px-4 py-4" style="min-height:230px;">
                    <canvas id="chartTimeline"></canvas>
                  </div>
                </div>
              </div>
              <div class="col-12 col-sm-6 col-lg-4 col-xl-3">
                <div class="card border shadow-lg h-100">
                  <div class="card-header py-3">
                    <h5 class="mb-0 fw-semibold">Description Quality</h5>
                    <small class="text-body-secondary">Entries by word count range</small>
                  </div>
                  <div class="card-body px-4 py-4" style="min-height:230px;">
                    <?php if ($adminStats['total_classes'] === 0): ?>
                      <div class="d-flex align-items-center justify-content-center h-100 text-body-tertiary fs-sm">No data yet.</div>
                    <?php else: ?>
                      <canvas id="chartQuality"></canvas>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
            </div>

          </div>

          <!-- Admin Records Table -->
          <div class="row">
            <div class="col-12">
              <div class="card border shadow-lg">
                <div class="card-header py-3">
                  <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                    <div>
                      <h3 class="mb-0 fw-semibold">All Class Records</h3>
                      <small class="text-body-secondary">Complete log across all faculty members</small>
                    </div>
                    <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2 fs-sm" id="adminRecordCountBadge">
                      <?php echo count(value: $allRecords); ?><?php echo count(value: $allRecords) === 1 ? ' Entry' : ' Entries'; ?>
                    </span>
                  </div>

                  <?php if (!empty($allRecords)): ?>
                    <div class="d-flex gap-2 flex-wrap">
                      <div class="flex-grow-1 position-relative">
                        <span
                          class="material-symbols-outlined position-absolute text-body-tertiary"
                          style="top:50%;
                                     right: 1rem;
                                     transform:translateY(-50%);
                                     font-size:1.5rem;
                                     pointer-events:none;">
                          search
                        </span>
                        <label class="form-label w-100" for="adminSearchInput">
                          <input
                            type="search"
                            id="adminSearchInput"
                            class="form-control ps-5 form-control-sm"
                            placeholder="Search faculty, batch, chapter, topic…"
                            autocomplete="off"/>
                        </label>
                      </div>
                      <label class="form-label col" for="adminFacultyFilter">
                        <select id="adminFacultyFilter" class="form-select form-select-sm" style="max-width:200px;">
                          <option value="">All Faculty</option>
                          <?php foreach (array_unique(array: array_column(array: $allRecords, column_key: 'faculty_usercode')) as $uc): ?>
                            <option value="<?php echo escapeOutput(value: $uc); ?>">
                              <?php echo escapeOutput(value: $facultyNameMap[$uc] ?? $uc); ?>
                            </option>
                          <?php endforeach; ?>
                        </select>
                      </label>
                      <label class="form-label col" for="adminQualityFilter">
                        <select id="adminQualityFilter" class="form-select form-select-sm" style="max-width:160px;">
                          <option value="">All Quality</option>
                          <option value="Detailed">Detailed</option>
                          <option value="Good">Good</option>
                          <option value="Brief">Brief</option>
                          <option value="Very Low">Very Low</option>
                        </select>
                      </label>
                    </div>
                  <?php endif; ?>
                </div>

                <div class="card-body p-0">
                  <?php if (empty($allRecords)): ?>
                    <div class="text-center py-7 px-4">
                      <span class="material-symbols-outlined text-body-tertiary mb-3" style="font-size:3rem;">edit_note</span>
                      <p class="fw-semibold mb-1">No Class Records Yet</p>
                      <p class="text-body-secondary fs-sm mb-0">Faculty members haven't submitted any entries yet.</p>
                    </div>

                  <?php else: ?>
                    <div class="table-responsive">
                      <table class="table table-sm table-hover table-striped table-align-middle mb-0" id="adminRecordsTable">
                        <thead class="table-light">
                          <tr class="text-center">
                            <th
                              class="px-0 ps-4 fw-semibold text-body-secondary text-uppercase fs-sm"
                              style="min-width: 100px;">Faculty
                            </th>
                            <th class="px-0 fw-semibold text-body-secondary text-uppercase fs-sm">Batch /Subject</th>
                            <th class="px-0 fw-semibold text-body-secondary text-uppercase fs-sm">Chapter /Topic /Timestamp</th>
                            <th class="px-0 fw-semibold text-body-secondary text-uppercase fs-sm">Description</th>
                            <th
                              class="px-0 fw-semibold text-body-secondary text-uppercase fs-sm text-center"
                              style="min-width: 100px;">Quality
                            </th>
                            <th
                              class="px-0 pe-4 fw-semibold text-body-secondary text-uppercase fs-sm"
                              style="min-width: 40px;">Action
                            </th>
                          </tr>
                        </thead>
                        <tbody id="adminRecordsTableBody">
                          <?php foreach ($allRecords as $record):
                            $displayFacultyName = $record['faculty_name'];
                            $displayFacultyUc = $record['faculty_usercode'];
                            $displayBatch = dcrFormatBatchLabel(code: $record['batch_code']);
                            $displaySubject = $record['subject'];
                            $displayChapter = $record['chapter'];
                            $displayTopic = $record['topic'];
                            $displayDesc = $record['description'] ?? '';
                            $displayTs = date(format: 'd M Y, h:i A', timestamp: strtotime(datetime: $record['record_timestamp']));
                            $score = dcrGenuinenessScore(wordCount: (int)$record['word_count']);
                            $recordId = (int)$record['record_id'];
                            ?>
                            <tr
                              data-search-faculty="<?php echo escapeOutput(value: strtolower(string: $displayFacultyName)); ?>"
                              data-search-chapter="<?php echo escapeOutput(value: strtolower(string: $displayChapter)); ?>"
                              data-search-topic="<?php echo escapeOutput(value: strtolower(string: $displayTopic)); ?>"
                              data-search-batch="<?php echo escapeOutput(value: strtolower(string: $displayBatch)); ?>"
                              data-faculty-uc="<?php echo escapeOutput(value: $displayFacultyUc); ?>"
                              data-quality="<?php echo escapeOutput(value: $score['label']); ?>">
                              <td class="ps-4 py-3">
                                <div class="d-flex align-items-center gap-2">
                                  <div
                                    class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center fw-bold"
                                    style="width:34px;height:34px;font-size:.8rem;flex-shrink:0;">
                                    <?php echo escapeOutput(value: strtoupper(string: substr(string: $record['faculty_name'] ?? '?', offset: 0, length: 1))); ?>
                                  </div>
                                  <div>
                                    <div class="fw-semibold lh-sm fs-sm"><?php echo escapeOutput(value: $displayFacultyName); ?></div>
                                    <code class="fs-sm text-body-tertiary"><?php echo escapeOutput(value: $displayFacultyUc); ?></code>
                                  </div>
                                </div>
                              </td>
                              <td class="py-3">
                                <div class="fw-semibold lh-sm fs-sm"><?php echo escapeOutput(value: $displayBatch); ?></div>
                                <div class="text-body-secondary fs-sm"><?php echo escapeOutput(value: $displaySubject); ?></div>
                              </td>
                              <td class="py-3">
                                <div class="fw-semibold lh-sm fs-sm"><?php echo escapeOutput(value: $displayChapter); ?></div>
                                <div class="text-body-secondary fs-sm"><?php echo escapeOutput(value: $displayTopic); ?></div>
                                <div class="fs-sm"><?php echo escapeOutput(value: $displayTs); ?></div>
                              </td>
                              <td class="py-3" style="max-width:200px;">
                                <?php if (!empty($displayDesc)): ?>
                                  <p
                                    class="mb-0 fs-sm text-body-secondary text-truncate" style="max-width:200px;"
                                    title="<?php echo escapeOutput(value: $displayDesc); ?>">
                                    <?php echo escapeOutput(value: $displayDesc); ?>
                                  </p>
                                  <button
                                    type="button"
                                    class="btn btn-sm btn-secondary text-white p-0"
                                    data-action="open-desc-modal"
                                    data-desc="<?php echo escapeOutput(value: $displayDesc); ?>"
                                    data-chapter="<?php echo escapeOutput(value: $displayChapter); ?>"
                                    data-topic="<?php echo escapeOutput(value: $displayTopic); ?>"
                                    title="View Full">
                                    View full
                                  </button>
                                <?php else: ?>
                                  <span class="text-body-tertiary fst-italic fs-sm">—</span>
                                <?php endif; ?>
                              </td>
                              <td class="py-3 text-center">
                                <span class="badge rounded-pill px-3 <?php echo escapeOutput(value: $score['class']); ?>">
                                  <?php echo escapeOutput(value: $score['label']); ?>
                                </span>
                                <div class="text-body-tertiary fs-sm mt-1"><?php echo (int)$record['word_count']; ?> words</div>
                              </td>
                              <td class="px-2 py-1">
                                <button
                                  type="button"
                                  class="btn btn-sm btn-danger p-0"
                                  data-action="open-delete-modal"
                                  data-id="<?php echo $recordId; ?>"
                                  data-chapter="<?php echo escapeOutput(value: $displayChapter); ?>"
                                  title="Delete record">
                                  <span class="material-symbols-outlined" style="font-size:.95rem;vertical-align:middle;">delete</span>
                                </button>
                              </td>
                            </tr>
                          <?php endforeach; ?>
                        </tbody>
                      </table>

                      <div id="adminNoResults" class="text-center py-7 px-4 d-none">
                        <span class="material-symbols-outlined text-body-tertiary mb-3" style="font-size:3rem;">search_off</span>
                        <p class="fw-semibold mb-1">No Results Found</p>
                        <p class="text-body-secondary fs-sm mb-0">Adjust your filters to see results.</p>
                      </div>
                    </div>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          </div>

          <!-- Payment Records -->
          <div class="row mt-4" id="paymentSection">
            <div class="col-12">
              <div class="card border shadow-lg">
                <div class="card-header py-3">
                  <h3 class="mb-0 fw-semibold">Faculty Payment Records</h3>
                  <small class="text-body-secondary">Fetch records by faculty and period to process payment</small>
                </div>
                <div class="card-body px-4 py-4">

                  <form method="GET" action="#paymentSection" class="row g-3 align-items-end mb-7">
                    <div class="col-auto col-lg">
                      <label class="form-label mb-1" for="payFacultySelect">Faculty</label>
                      <select
                        class="form-select"
                        id="payFacultySelect"
                        name="pay_uc"
                        required>
                        <option value="">Select faculty…</option>
                        <?php foreach ($facultyNameMap as $uc => $name): ?>
                          <option
                            value="<?php echo escapeOutput(value: $uc); ?>"
                            <?php echo $paymentPreviewFaculty === $uc ? 'selected' : ''; ?>>
                            <?php echo escapeOutput(value: $name); ?>
                          </option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                    <div class="col-auto">
                      <div class="form-floating">
                        <input
                          type="date"
                          class="form-control"
                          id="payFromDate"
                          name="pay_from"
                          placeholder="From"
                          pattern="^\d{4}-\d{2}-\d{2}$"
                          title="Format required: YYYY-MM-DD"
                          value="<?php echo escapeOutput(value: $paymentPreviewFrom); ?>"
                          required>
                        <label class="form-label" for="payFromDate">From</label>
                      </div>
                    </div>
                    <div class="col-auto">
                      <div class="form-floating">
                        <input
                          type="date"
                          class="form-control"
                          id="payToDate"
                          name="pay_to"
                          placeholder="To"
                          pattern="^\d{4}-\d{2}-\d{2}$"
                          title="Format required: YYYY-MM-DD"
                          value="<?php echo escapeOutput(value: $paymentPreviewTo); ?>"
                          required>
                        <label class="form-label" for="payToDate">To</label>
                      </div>
                    </div>
                    <div class="col-auto">
                      <button
                        type="submit"
                        class="btn btn-primary w-100">
                        Fetch Class Records
                      </button>
                    </div>
                  </form>

                  <?php if (!empty($paymentPreview)): ?>
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                      <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2"><?php echo $paymentPreviewStats['total']; ?> Total</span>
                      <span class="badge bg-success-subtle text-success rounded-pill px-3 py-2"><?php echo $paymentPreviewStats['paid']; ?> Paid</span>
                      <span class="badge bg-danger-subtle text-danger rounded-pill px-3 py-2"><?php echo $paymentPreviewStats['unpaid']; ?> Unpaid</span>
                      <span class="ms-auto text-body-secondary fs-sm">
                        <?php echo escapeOutput(value: $paymentPreviewFacultyName); ?>
                        &nbsp;·&nbsp; <?php echo escapeOutput(value: $paymentPreviewFrom); ?> → <?php echo escapeOutput(value: $paymentPreviewTo); ?>
                      </span>
                    </div>

                    <div class="table-responsive mb-4">
                      <table class="table table-sm table-hover table-striped align-middle mb-0">
                        <thead class="table-light">
                          <tr>
                            <th class="ps-3 py-2 fw-semibold text-body-secondary text-uppercase fs-sm">Date</th>
                            <th class="py-2 fw-semibold text-body-secondary text-uppercase fs-sm">Batch / Subject</th>
                            <th class="py-2 fw-semibold text-body-secondary text-uppercase fs-sm">Chapter / Topic</th>
                            <th class="py-2 fw-semibold text-body-secondary text-uppercase fs-sm text-center">Quality</th>
                            <th class="pe-3 py-2 fw-semibold text-body-secondary text-uppercase fs-sm">Payment</th>
                          </tr>
                        </thead>
                        <tbody>
                          <?php foreach ($paymentPreview as $pvRec):
                            $pvScore = dcrGenuinenessScore(wordCount: (int)$pvRec['word_count']);
                            ?>
                            <tr>
                              <td class="ps-3 py-2 fs-sm"><?php echo escapeOutput(value: $pvRec['ts_display']); ?></td>
                              <td class="py-2">
                                <div class="fw-semibold fs-sm"><?php echo escapeOutput(value: dcrFormatBatchLabel(code: $pvRec['batch_code'])); ?></div>
                                <div class="text-body-secondary fs-sm"><?php echo escapeOutput(value: $pvRec['subject']); ?></div>
                              </td>
                              <td class="py-2">
                                <div class="fw-semibold fs-sm"><?php echo escapeOutput(value: $pvRec['chapter']); ?></div>
                                <div class="text-body-secondary fs-sm"><?php echo escapeOutput(value: $pvRec['topic']); ?></div>
                              </td>
                              <td class="py-2 text-center">
                                <span class="badge rounded-pill fs-sm px-2 <?php echo escapeOutput(value: $pvScore['class']); ?>"><?php echo escapeOutput(value: $pvScore['label']); ?></span>
                              </td>
                              <td class="pe-3 py-2">
                                <?php if ($pvRec['payment_ref']): ?>
                                  <span class="badge bg-success-subtle text-success rounded-pill px-2 fs-sm">
                                    <span class="material-symbols-outlined align-middle" style="font-size:.7rem;vertical-align:-1px">check_circle</span>
                                    <?php echo escapeOutput(value: $pvRec['payment_ref']); ?>
                                  </span>
                                <?php else: ?>
                                  <span class="badge bg-warning-subtle text-warning rounded-pill px-2 fs-sm">Unpaid</span>
                                <?php endif; ?>
                              </td>
                            </tr>
                          <?php endforeach; ?>
                        </tbody>
                      </table>
                    </div>

                    <?php if ($paymentPreviewStats['unpaid'] > 0): ?>
                      <form
                        method="POST"
                        action="./?pay_uc=<?php echo urlencode(string: $paymentPreviewFaculty); ?>&pay_from=<?php echo urlencode(string: $paymentPreviewFrom); ?>&pay_to=<?php echo urlencode(string: $paymentPreviewTo); ?>#paymentSection">
                        <input type="hidden" name="pay_faculty_uc" value="<?php echo escapeOutput(value: $paymentPreviewFaculty); ?>">
                        <input type="hidden" name="pay_from" value="<?php echo escapeOutput(value: $paymentPreviewFrom); ?>">
                        <input type="hidden" name="pay_to" value="<?php echo escapeOutput(value: $paymentPreviewTo); ?>">
                        <input type="hidden" name="csrf_token" value="<?= escapeOutput(value: $csrfTokenValue); ?>">
                        <div class="row g-3 align-items-end">
                          <div class="col-12 col-md-8">
                            <div class="form-floating">
                              <input
                                type="text"
                                class="form-control"
                                id="payNotesInput"
                                name="pay_notes"
                                placeholder="e.g. June 2026 salary, advance…"
                                maxlength="255"
                                pattern="^[a-zA-Z0-9 \-:,.&()'!#/?+]{0,255}$"
                                title="Pay Notes must be up to 255 characters">
                              <label class="form-label" for="payNotesInput">Payment Notes (optional)</label>
                            </div>
                          </div>
                          <div class="col-12 col-md-4">
                            <button type="submit" name="markRecordsPaid" class="btn btn-success w-100">
                              <span class="material-symbols-outlined align-middle" style="font-size:1rem;vertical-align:-2px">payments</span>
                              Mark <?php echo escapeOutput(value: $paymentPreviewStats['unpaid']); ?> Records as Paid
                            </button>
                          </div>
                        </div>
                      </form>
                    <?php else: ?>
                      <div class="alert bg-success-subtle text-bg-success-subtle mb-0 py-2 fs-sm">
                        <span class="material-symbols-outlined align-middle" style="font-size:1rem;vertical-align:-2px">check_circle</span>
                        All records in this period are already paid.
                      </div>
                    <?php endif; ?>

                  <?php elseif ($paymentPreviewFaculty): ?>
                    <div class="text-center py-5 text-body-tertiary fs-sm">No records found for the selected faculty and period.</div>
                  <?php endif; ?>

                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

<?php endif; ?>

<!-- Shared Description View Dialog -->
<dialog class="ci-dialog" id="descViewDialog" aria-labelledby="descViewTitle">
  <div class="ci-dialog__header">
    <div>
      <h5 class="fw-semibold mb-0" id="descViewTitle">Class Description</h5>
      <small class="text-body-secondary" id="descViewSubtitle"></small>
    </div>
    <button
      type="button"
      class="ci-dialog__close"
      data-action="close-dialog"
      data-dialog-id="descViewDialog"
      aria-label="Close"></button>
  </div>
  <div class="ci-dialog__body">
    <p class="mb-0" id="descViewBody" style="white-space:pre-wrap;line-height:1.7;"></p>
  </div>
  <div class="ci-dialog__footer">
    <button
      type="button"
      class="btn btn-outline-secondary rounded-pill px-4"
      data-action="close-dialog"
      data-dialog-id="descViewDialog">
      Close
    </button>
  </div>
</dialog>

<!-- Shared Delete Confirm Dialog -->
<dialog class="ci-dialog ci-dialog--sm" id="deleteRecordDialog" aria-labelledby="deleteRecordTitle">
  <form method="POST" action="./">
    <div class="ci-dialog__header">
      <h5 class="fw-semibold mb-0" id="deleteRecordTitle">Delete Record</h5>
      <button
        type="button"
        class="ci-dialog__close"
        data-action="close-dialog"
        data-dialog-id="deleteRecordDialog"
        aria-label="Close"></button>
    </div>
    <div class="ci-dialog__body">
      <p class="mb-1">Are you sure you want to delete the record for</p>
      <p class="fw-semibold mb-3" id="deleteRecordChapterDisplay">—</p>
      <p class="text-danger fs-sm mb-0 d-flex align-items-start gap-1">
        <span class="material-symbols-outlined mt-1" style="font-size:1rem;">warning</span>
        This action is permanent and cannot be undone.
      </p>
      <input type="hidden" name="record_id" id="deleteRecordIdInput">
    </div>
    <div class="ci-dialog__footer">
      <button
        type="button"
        class="btn btn-outline-secondary rounded-pill px-4"
        data-action="close-dialog"
        data-dialog-id="deleteRecordDialog">
        Cancel
      </button>
      <input type="hidden" name="csrf_token" value="<?= escapeOutput(value: $csrfTokenValue); ?>">
      <button type="submit" name="deleteClassRecord" class="btn btn-danger rounded-pill px-4">Delete</button>
    </div>
  </form>
</dialog>

<script type="text/javascript" src="/library/js/chart.js" nonce="<?= escapeOutput(value: CSP_NONCE); ?>"></script>
<script type="text/javascript" src="../library/js/utils.js" nonce="<?= escapeOutput(value: CSP_NONCE); ?>"></script>

<script type="text/javascript" nonce="<?= escapeOutput(value: CSP_NONCE); ?>">
  /* eslint-disable */
  // noinspection JSUnresolvedFunction

  /* global openDialog, closeDialog */

  document.addEventListener('click', function (event) {
    const btn = event.target.closest('[data-action]');
    if (!btn) return;

    const action = btn.dataset.action;

    if (action === 'open-desc-modal') {
      document.getElementById('descViewTitle').textContent = btn.dataset.chapter;
      document.getElementById('descViewSubtitle').textContent = btn.dataset.topic;
      document.getElementById('descViewBody').textContent = btn.dataset.desc;
      if (typeof openDialog === 'function') openDialog('descViewDialog');
    } else if (action === 'open-delete-modal') {
      document.getElementById('deleteRecordIdInput').value = btn.dataset.id;
      document.getElementById('deleteRecordChapterDisplay').textContent = btn.dataset.chapter + '?';
      if (typeof openDialog === 'function') openDialog('deleteRecordDialog');
    } else if (action === 'close-dialog') {
      if (typeof closeDialog === 'function') closeDialog(btn.dataset.dialogId);
    } else if (action === 'toggle-faculty-charts') {
      const section = document.getElementById('fChartsSection');
      if (!section) return;
      const hidden = !section.classList.contains('d-none');
      section.classList.toggle('d-none', hidden);
      document.getElementById('fChartToggleLbl').textContent = hidden ? 'Charts' : 'Hide';
      btn.classList.toggle('btn-outline-primary', hidden);
      btn.classList.toggle('btn-primary', !hidden);
    } else if (action === 'toggle-admin-charts') {
      const section = document.getElementById('adminChartsSection');
      if (!section) return;
      const hidden = !section.classList.contains('d-none');
      section.classList.toggle('d-none', hidden);
      document.getElementById('adminChartToggleLbl').textContent = hidden ? 'Charts' : 'Hide Charts';
      btn.classList.toggle('btn-outline-primary', hidden);
      btn.classList.toggle('btn-primary', !hidden);
    }
  });

  <?php if ($isFaculty): // Faculty Charts ?>
  /** @type {HTMLInputElement|null} */
  const batchInput = document.getElementById('batch_code_input');
  /** @type {HTMLInputElement|null} */
  const subjectInput = document.getElementById('subject_input');
  /** @type {HTMLSelectElement|null} */
  const pairSelect = document.getElementById('pair_select');
  /** @type {HTMLInputElement|null} */
  const chapterInput = document.getElementById('chapter_input');
  /** @type {HTMLInputElement|null} */
  const topicInput = document.getElementById('topic_input');
  /** @type {HTMLDataListElement|HTMLInputElement} */
  const chapterList = document.getElementById('chapter_datalist');
  /** @type {HTMLDataListElement|HTMLInputElement} */
  const topicList = document.getElementById('topic_datalist');

  function populateDatalist(datalist, items) {
    datalist.innerHTML = '';
    items.forEach(item => {
      const opt = document.createElement('option');
      opt.value = item;
      datalist.appendChild(opt);
    });
  }

  // AJAX for Chapter + Topic Datalists
  async function fetchChapters(batchCode, subject) {
    if (!batchCode || !subject) return;
    try {
      const params = new URLSearchParams({batch_code: batchCode, subject});
      const res = await fetch(`./ajax/getChapters.php?${params}`);
      if (res.ok) populateDatalist(chapterList, await res.json());
    } catch {
    }
  }

  async function fetchTopics(batchCode, subject, chapter) {
    if (!batchCode || !subject || !chapter) return;
    try {
      const params = new URLSearchParams({batch_code: batchCode, subject, chapter});
      const res = await fetch(`./ajax/getTopics.php?${params}`);
      if (res.ok) populateDatalist(topicList, await res.json());
    } catch {
    }
  }

  pairSelect.addEventListener('change', () => {
    const [batch, subject] = pairSelect.value.split('||');
    batchInput.value = batch || '';
    subjectInput.value = subject || '';
    chapterInput.value = '';
    topicInput.value = '';
    chapterList.innerHTML = '';
    topicList.innerHTML = '';
    if (batch && subject) fetchChapters(batch, subject);
  });

  chapterInput.addEventListener('change', () => {
    const [batch, subject] = pairSelect.value.split('||');
    topicInput.value = '';
    topicList.innerHTML = '';
    if (chapterInput.value.trim()) fetchTopics(batch, subject, chapterInput.value.trim());
  });

  // Word counter for DCR Description Textarea
  /** @type {HTMLInputElement} */
  const descTextarea = document.getElementById('description_input');
  const wordCounter = document.getElementById('wordCounter');
  descTextarea.addEventListener('input', () => {
    const words = descTextarea.value.trim() ? descTextarea.value.trim().split(/\s+/).length : 0;
    wordCounter.textContent = `${words} word${words !== 1 ? 's' : ''}`;
  });

  // Faculty Table: Live Search + Batch Filter
  (function initFacultyFilter() {
    /** @type {HTMLInputElement} */
    const searchInput = document.getElementById('recordSearchInput');
    /** @type {HTMLSelectElement} */
    const batchFilter = document.getElementById('recordBatchFilter');
    const tableBody = document.getElementById('recordsTableBody');
    /** @type{HTMLDivElement} */
    const noResults = document.getElementById('noRecordResults');
    const badge = document.getElementById('recordCountBadge');
    if (!tableBody) return;

    function applyFilters() {
      const query = (searchInput?.value || '').toLowerCase();
      const batchVal = batchFilter?.value || '';
      const rows = tableBody.querySelectorAll('tr');
      let visible = 0;

      rows.forEach(row => {
        const matchSearch = !query ||
          (row.dataset.searchChapter || '').includes(query) ||
          (row.dataset.searchTopic || '').includes(query) ||
          (row.dataset.searchBatch || '').includes(query);
        const matchBatch = !batchVal || row.dataset.batchCode === batchVal;
        const show = matchSearch && matchBatch;
        row.classList.toggle('d-none', !show);
        if (show) visible++;
      });

      noResults?.classList.toggle('d-none', visible > 0);
      if (badge) badge.textContent = `${visible} ${visible === 1 ? 'Entry' : 'Entries'}`;
    }

    searchInput?.addEventListener('input', applyFilters);
    batchFilter?.addEventListener('change', applyFilters);
  })();

  // Faculty Charts Initializer
  (function initFacultyCharts() {
    const p = ['#0d6efd', '#198754', '#ffc107', '#dc3545', '#0dcaf0', '#6f42c1', '#fd7e14'];
    Chart.defaults.font = {family: "'Inter', sans-serif", size: 11};
    Chart.defaults.color = '#6c757d';

    <?php if (!empty($facultyDailyClassRecords)): ?>
    new Chart(document.getElementById('fChartTimeline'), {
      type: 'line',
      data: {
        labels: <?php echo json_encode(value: array_keys(array: $fChartTimeline), flags: JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>,
        datasets: [{
          label: 'Classes',
          data:            <?php echo json_encode(value: array_values(array: $fChartTimeline), flags: JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>,
          borderColor: p[0], backgroundColor: p[0] + '1a',
          borderWidth: 2, pointRadius: 2, fill: true, tension: 0.35
        }]
      },
      options: {
        responsive: true, plugins: {legend: {display: false}},
        scales: {
          x: {
            grid: {display: false}, ticks: {
              maxTicksLimit: 6, callback(v) {
                return this.getLabelForValue(v).slice(5);
              }
            }
          },
          y: {beginAtZero: true, ticks: {stepSize: 1}, grid: {color: '#f1f3f5'}}
        }
      }
    });

    <?php if (!empty($fChartSubject)): ?>
    new Chart(document.getElementById('fChartSubjectBar'), {
      type: 'bar',
      data: {
        labels: <?php echo json_encode(value: array_keys(array: $fChartSubject), flags: JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>,
        datasets: [{
          data: <?php echo json_encode(value: array_values(array: $fChartSubject), flags: JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>,
          backgroundColor: p.map(c => c + '44'), borderColor: p, borderWidth: 2, borderRadius: 5
        }]
      },
      options: {
        indexAxis: 'y', responsive: true, plugins: {legend: {display: false}},
        scales: {x: {beginAtZero: true, ticks: {stepSize: 1}, grid: {color: '#f1f3f5'}}, y: {grid: {display: false}}}
      }
    });
    <?php endif; ?>

    <?php if (!empty($fChartBatch)): ?>
    new Chart(document.getElementById('fChartBatchBar'), {
      type: 'bar',
      data: {
        labels: <?php echo json_encode(value: array_keys(array: $fChartBatch), flags: JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>,
        datasets: [{
          data: <?php echo json_encode(value: array_values(array: $fChartBatch), flags: JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>,
          backgroundColor: p.map(c => c + '44'), borderColor: p, borderWidth: 2, borderRadius: 5
        }]
      },
      options: {
        indexAxis: 'y', responsive: true, plugins: {legend: {display: false}},
        scales: {x: {beginAtZero: true, ticks: {stepSize: 1}, grid: {color: '#f1f3f5'}}, y: {grid: {display: false}}}
      }
    });
    <?php endif; ?>

    new Chart(document.getElementById('fChartQuality'), {
      type: 'bar',
      data: {
        labels: <?php echo json_encode(value: array_keys(array: $fChartQuality), flags: JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>,
        datasets: [{
          data: <?php echo json_encode(value: array_values(array: $fChartQuality), flags: JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>,
          backgroundColor: [p[3] + 'cc', p[2] + 'cc', p[0] + 'cc', p[1] + 'cc', p[1]], borderRadius: 5
        }]
      },
      options: {
        responsive: true, plugins: {legend: {display: false}},
        scales: {x: {grid: {display: false}}, y: {beginAtZero: true, ticks: {stepSize: 1}, grid: {color: '#f1f3f5'}}}
      }
    });
    <?php endif; ?>
  })();

  <?php elseif ($isAdmin): // Admin Charts ?>
  const chartDefaults = {
    font: {family: "'Inter', sans-serif", size: 12},
    color: '#6c757d',
  };
  Chart.defaults.font = chartDefaults.font;
  Chart.defaults.color = chartDefaults.color;

  const palette = [
    '#0d6efd', '#198754', '#ffc107', '#dc3545', '#0dcaf0',
    '#6f42c1', '#fd7e14', '#20c997', '#6610f2', '#d63384',
  ];

  <?php if (!empty($chartFaculty)): // Bar Chart: Classes per Faculty ?>
  new Chart(document.getElementById('chartFacultyBar'), {
    type: 'bar',
    data: {
      labels: <?php echo json_encode(value: array_keys(array: $chartFaculty), flags: JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>,
      datasets: [{
        label: 'Classes',
        data:  <?php echo json_encode(value: array_values(array: $chartFaculty), flags: JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>,
        backgroundColor: palette[0] + '33',
        borderColor: palette[0],
        borderWidth: 2,
        borderRadius: 6,
      }]
    },
    options: {
      indexAxis: 'y',
      responsive: true,
      plugins: {legend: {display: false}},
      scales: {
        x: {beginAtZero: true, ticks: {stepSize: 1}, grid: {color: '#f1f3f5'}},
        y: {grid: {display: false}},
      }
    }
  });

  <?php endif; ?>

  <?php if (!empty($chartBatch)): // Donut Chart: Classes per Batch ──?>
  new Chart(document.getElementById('chartBatchDonut'), {
    type: 'doughnut',
    data: {
      labels: <?php echo json_encode(value: array_keys(array: $chartBatch), flags: JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>,
      datasets: [{
        data:            <?php echo json_encode(value: array_values(array: $chartBatch), flags: JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>,
        backgroundColor: palette.map(c => c + 'cc'),
        borderColor: palette,
        borderWidth: 2,
      }]
    },
    options: {
      responsive: true,
      cutout: '65%',
      plugins: {
        legend: {position: 'bottom', labels: {boxWidth: 12, padding: 16}}
      }
    }
  });
  <?php endif; ?>

  new Chart(document.getElementById('chartTimeline'), { // Line Chart: Timeline
    type: 'line',
    data: {
      labels: <?php echo json_encode(value: array_keys(array: $chartTimeline), flags: JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>,
      datasets: [{
        label: 'Classes Logged',
        data:  <?php echo json_encode(value: array_values(array: $chartTimeline), flags: JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>,
        borderColor: palette[0],
        backgroundColor: palette[0] + '1a',
        borderWidth: 2,
        pointRadius: 3,
        pointHoverRadius: 5,
        fill: true,
        tension: 0.35,
      }]
    },
    options: {
      responsive: true,
      plugins: {legend: {display: false}},
      scales: {
        x: {
          grid: {display: false},
          ticks: {
            maxTicksLimit: 7,
            callback: function (val) {
              return this.getLabelForValue(val).slice(5); // show MM-DD
            }
          }
        },
        y: {beginAtZero: true, ticks: {stepSize: 1}, grid: {color: '#f1f3f5'}}
      }
    }
  });

  <?php if ($adminStats['total_classes'] > 0): // Bar: Quality Distribution ?>
  new Chart(document.getElementById('chartQuality'), {
    type: 'bar',
    data: {
      labels: <?php echo json_encode(value: array_keys(array: $chartQuality), flags: JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>,
      datasets: [{
        label: 'Entries',
        data:  <?php echo json_encode(value: array_values(array: $chartQuality), flags: JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>,
        backgroundColor: [
          palette[3] + 'cc',   // <10   — Danger
          palette[2] + 'cc',   // 10-29 — Warning
          palette[0] + 'cc',   // 30-59 — Primary
          palette[1] + 'cc',   // 60-99 — Success
          palette[1],          // 100+  — Success Solid
        ],
        borderRadius: 6,
      }]
    },
    options: {
      responsive: true,
      plugins: {legend: {display: false}},
      scales: {
        x: {grid: {display: false}},
        y: {beginAtZero: true, ticks: {stepSize: 1}, grid: {color: '#f1f3f5'}}
      }
    }
  });
  <?php endif; ?>

  (function initAdminFilter() { // Admin Table: Multi Filter
    /** @type {HTMLInputElement} */
    const searchInput = document.getElementById('adminSearchInput');
    /** @type {HTMLSelectElement} */
    const facultyFilter = document.getElementById('adminFacultyFilter');
    /** @type {HTMLSelectElement} */
    const qualityFilter = document.getElementById('adminQualityFilter');
    const tableBody = document.getElementById('adminRecordsTableBody');
    const noResults = document.getElementById('adminNoResults');
    const badge = document.getElementById('adminRecordCountBadge');
    if (!tableBody) return;

    function applyFilters() {
      const query = (searchInput?.value || '').toLowerCase();
      const faculty = facultyFilter?.value || '';
      const quality = qualityFilter?.value || '';
      const rows = tableBody.querySelectorAll('tr');
      let visible = 0;

      rows.forEach(row => {
        const matchSearch = !query ||
          (row.dataset.searchFaculty || '').includes(query) ||
          (row.dataset.searchChapter || '').includes(query) ||
          (row.dataset.searchTopic || '').includes(query) ||
          (row.dataset.searchBatch || '').includes(query);
        const matchFaculty = !faculty || row.dataset.facultyUc === faculty;
        const matchQuality = !quality || row.dataset.quality === quality;
        const show = matchSearch && matchFaculty && matchQuality;
        row.classList.toggle('d-none', !show);
        if (show) visible++;
      });

      noResults?.classList.toggle('d-none', visible > 0);
      if (badge) badge.textContent = `${visible} ${visible === 1 ? 'Entry' : 'Entries'}`;
    }

    searchInput?.addEventListener('input', applyFilters);
    facultyFilter?.addEventListener('change', applyFilters);
    qualityFilter?.addEventListener('change', applyFilters);
  })();

  <?php endif; ?>
</script>

<?php require_once __DIR__ . '/../components/accounts/footer.php'; ?>
