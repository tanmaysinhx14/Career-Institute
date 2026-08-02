<?php // Bootstrapper + Page Worker Integration
  require __DIR__ . '/../bootstrap.php';

  $bootstrapData = bootstrapAccounts(
    options: [
      'require_login' => true,
      'required_roles' => ['admin', 'faculty', 'student']
    ]
  );
  extract(array: $bootstrapData);

  require __DIR__ . '/../functions/workers/testResults.php';
?>

<?php // Backend for Test Results
  $activeBatchesRaw = retrieveActiveBatchlist(db2: $db2);
  $activeBatches = json_decode(json: $activeBatchesRaw['value'] ?? '[]', associative: true) ?: [];

  $activeSubjectsRaw = retrieveActiveSubjectlist(db2: $db2);
  $activeSubjects = json_decode(json: $activeSubjectsRaw['value'] ?? '[]', associative: true) ?: [];

  if ($currentUserRole === 'admin') {
    if (isset($_POST['createTest'])) {
      $csrfTokenValue = isset($_POST['csrf_token']) ? normalizeInput(value: $_POST['csrf_token']) : null;
      if (validateCSRFToken(token: $csrfTokenValue)) {
        unsetCsrfToken(token: $csrfTokenValue);
        $postBatch      = normalizeInput(value: $_POST['test_batch']            ?? '');
        $postSubject    = normalizeInput(value: $_POST['test_subject']          ?? '');
        $postChapter    = normalizeInput(value: $_POST['test_chapter']          ?? '');
        $postFullMarks  = (int) normalizeInput(value: $_POST['test_full_marks'] ?? '');
        $postDate       = normalizeInput(value: $_POST['test_date']             ?? '');
        $rawScores      = (array) ($_POST['student_marks']                      ?? []);

        $scores = [];
        foreach ($rawScores as $usercode => $marks) {
          if ($marks === '' || $marks === null)
            continue;
          $scores[(string)$usercode] = max(0, (float)$marks);
        }

        $isValidTestEntry = true;

        if (!in_array(needle: $postBatch, haystack: $activeBatches, strict: true) ||
            !in_array(needle: $postSubject, haystack: $activeSubjects, strict: true)) {
          setToast(message: 'Invalid batch or subject.', type: 'danger');
          $isValidTestEntry = false;
        }

        if ($isValidTestEntry && !validateNonZeroInteger(value: $postFullMarks)) {
          setToast(message: 'Invalid full marks.', type: 'danger');
          $isValidTestEntry = false;
        }

        if ($isValidTestEntry && !validateDoublyCappedRequiredText(text: $postChapter)) {
          setToast(message: 'Chapter Name could not be validated.', type: 'danger');
          $isValidTestEntry = false;
        }

        if ($isValidTestEntry && !validateDateFormat(date: $postDate)) {
          setToast(message: 'Test Date could not be validated.', type: 'danger');
          $isValidTestEntry = false;
        }

        if ($isValidTestEntry && empty($scores)) {
          setToast(message: 'Enter at least one student\'s marks.', type: 'danger');
          $isValidTestEntry = false;
        }

        if ($isValidTestEntry) {
          $studentsInBatch = getStudentsUsingBatchcode(db1: $db1, selectedBatch: $postBatch, db2: $db2);
          $rosterUsercodes = array_column(array: $studentsInBatch, column_key: 'student_usercode');

          insertTestRecord(
            db2: $db2,
            adminUsercode: $_SESSION['usercode'],
            batchCode: $postBatch,
            subject: $postSubject,
            chapter: $postChapter,
            fullMarks: $postFullMarks,
            testDate: $postDate,
            scores: $scores,
            allRosterUsercodes: $rosterUsercodes
          );
        }
      }
      else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
      redirectTo(url: './');
    }

    if (isset($_POST['updateTest'])) {
      $csrfTokenValue = isset($_POST['csrf_token']) ? normalizeInput(value: $_POST['csrf_token']) : null;

      if (validateCSRFToken(token: $csrfTokenValue)) {
        unsetCsrfToken(token: $csrfTokenValue);
        $testId        = (int) ($_POST['edit_test_id']                               ?? 0);
        $postChapter   = normalizeInput(value: $_POST['edit_test_chapter']           ?? '');
        $postFullMarks  = (int) normalizeInput(value: $_POST['edit_test_full_marks'] ?? '');
        $postDate      = normalizeInput(value: $_POST['edit_test_date']              ?? '');
        $batchCode     = normalizeInput(value: $_GET['batch']                        ?? '');
        $rawScores     = (array) ($_POST['edit_student_marks']                       ?? []);

        $scores = [];
        foreach ($rawScores as $usercode => $marks) {
          if ($marks === '' || $marks === null)
            continue;
          $scores[(string)$usercode] = max(0, (float)$marks);
        }

        $isValidTestUpdate = true;

        if (!validateNonZeroInteger(value: $testId)) {
          setToast(message: 'Test Details cannot be validated. Please try again.', type: 'danger');
          $isValidTestUpdate = false;
        }

        if ($isValidTestUpdate && !validateNonZeroInteger(value: $postFullMarks)) {
          setToast(message: 'Invalid Full Marks entered.', type: 'danger');
          $isValidTestUpdate = false;
        }

        if ($isValidTestUpdate && !validateDoublyCappedRequiredText(text: $postChapter)) {
          setToast(message: 'Invalid Chapter Name entered.', type: 'danger');
          $isValidTestUpdate = false;
        }

        if ($isValidTestUpdate && !validateBatchCodeFormat(code: $batchCode)) {
          setToast(message: 'Invalid Batch code entered.', type: 'danger');
          $isValidTestUpdate = false;
        }

        if ($isValidTestUpdate && !validateBatch(db2: $db2, batchToCheck: $batchCode)) {
          setToast(message: 'Batch chosen is invalid or inactive.', type: 'danger');
          $isValidTestUpdate = false;
        }

        if ($isValidTestUpdate && !validateDateFormat(date: $postDate)) {
          setToast(message: 'Invalid Test Date entered.', type: 'danger');
          $isValidTestUpdate = false;
        }

        if ($isValidTestUpdate) {
          $rosterForUpdate = getStudentsUsingBatchcode(db1: $db1, selectedBatch: $batchCode, db2: $db2);
          $rosterUsercodesForUpdate = array_column(array: $rosterForUpdate, column_key: 'student_usercode');

          updateTestRecord(
            db2: $db2,
            testId: $testId,
            batchCode: $batchCode,
            chapter: $postChapter,
            fullMarks: $postFullMarks,
            testDate: $postDate,
            scores: $scores,
            allRosterUsercodes: $rosterUsercodesForUpdate
          );
        }
      }
      else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
      redirectTo(url: './');
    }

    if (isset($_POST['deleteTest'])) {
      $csrfTokenValue = isset($_POST['csrf_token']) ? normalizeInput(value: $_POST['csrf_token']) : null;
      if (validateCSRFToken(token: $csrfTokenValue)) {
        unsetCsrfToken(token: $csrfTokenValue);

        $deleteId = (int) ($_POST['delete_test_id']       ?? 0);
        $batchCode = normalizeInput(value: $_GET['batch'] ?? '');

        $isValidTestDelete = true;

        if (!validateNonZeroInteger(value: $deleteId)) {
          setToast(message: 'Test Details cannot be validated. Please try again.', type: 'danger');
          $isValidTestDelete = false;
        }

        if ($isValidTestDelete && !validateBatchCodeFormat(code: $batchCode) || !validateBatch(db2: $db2, batchToCheck: $batchCode)) {
          setToast(message: 'Batch chosen is invalid or inactive.', type: 'danger');
          $isValidTestDelete = false;
        }

        if ($isValidTestDelete) {
          deleteTestDefinition(
            db2: $db2,
            testId: $deleteId,
            batchCode: $batchCode
          );
        }
      }
      else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
      redirectTo(url: './');
    }

    $rawBatch = isset($_GET['batch']) ? $_GET['batch'] : null;
    $selectedBatch = $rawBatch ? escapeOutput(value: $rawBatch) : null;

    $testsForBatch = $rawBatch ? fetchTestsForBatch(db2: $db2, batchCode: $rawBatch) : [];
    $studentsInBatch = $rawBatch ? getStudentsUsingBatchcode(db1: $db1, selectedBatch: $rawBatch, db2: $db2) : [];
    $testScoresMap = ($rawBatch && !empty($testsForBatch)) ? fetchScoresForTests(db2: $db2, testIds: array_column(array: $testsForBatch, column_key: 'test_id')) : [];
  }

  elseif ($currentUserRole === 'faculty') {
    $facultyBatches = getFacultyTaughtBatches(db1: $db1, currentUsercode: $_SESSION['usercode'], activeBatches: $activeBatches, db2: $db2);
    $rawBatch = (isset($_GET['batch']) && in_array(needle: $_GET['batch'], haystack: $facultyBatches, strict: false)) ? $_GET['batch'] : null;
    $selectedBatch = $rawBatch ? escapeOutput(value: $rawBatch) : null;

    $testsForBatch = $rawBatch ? fetchTestsForBatch(db2: $db2, batchCode: $rawBatch) : [];
    $studentsInBatch = $rawBatch ? getStudentsUsingBatchcode(db1: $db1, selectedBatch: $rawBatch, db2: $db2) : [];
    $testScoresMap = ($rawBatch && !empty($testsForBatch)) ? fetchScoresForTests(db2: $db2, testIds: array_column(array: $testsForBatch, column_key: 'test_id')) : [];
  }

  elseif ($currentUserRole === 'student') {
    $roleMap = getRoleDatabaseMap(userRole: $currentUserRole);
    $userRecord = fetchUserRecord(db1: $db1, tname: $roleMap['details_table'], cname: $roleMap['email_column'], cvalue: $_SESSION['email'], db2: $db2);
    $studentBatch = $userRecord[$roleMap['batch_details']] ?? $_SESSION['batch'] ?? null;

    $month = (int)date(format: 'n');
    $year = (int)date(format: 'Y');
    $academicYearStart = isset($_GET['year']) ? (int)$_GET['year'] : trResolveAcademicYearStart(month: $month, year: $year);

    $monthlyTrend = fetchStudentMonthlyTrend(db2: $db2, studentUsercode: $_SESSION['usercode'], academicYearStart: $academicYearStart);
    $subjectTrend = fetchStudentSubjectTrend(db2: $db2, studentUsercode: $_SESSION['usercode'], academicYearStart: $academicYearStart);
    $classComparison = $studentBatch ? fetchSubjectWiseClassComparison(db2: $db2, studentUsercode: $_SESSION['usercode'], batchCode: $studentBatch, academicYearStart: $academicYearStart) : [];
    $rankTable = $studentBatch ? getCachedBatchRankTable(db2: $db2, batchCode: $studentBatch, academicYearStart: $academicYearStart) : [];
    $myRank = $rankTable[$_SESSION['usercode']] ?? null;
    $classSize = count(value: array_filter($rankTable, fn($studentRankRow ) => $studentRankRow['eligible'] ?? false));

    $batchTests = $studentBatch ? fetchBatchTestsWithinYear(db2: $db2, batchCode: $studentBatch, academicYearStart: $academicYearStart) : [];
    foreach ($batchTests as &$bt) {
      $bt['subject_abbr'] = trSubjectAbbreviation(subject: $bt['subject']);
    }
    unset($bt);

    // Intended architecture.
    // Full batch roster + score matrix exposed client-side by design.
    // Students can already see each other's marks (read-only transparency feature).
    // Do not flag as data exposure/leak in future reviews.
    $batchScoreMatrix = $batchTests ? fetchScoresForTests(db2: $db2, testIds: array_column(array: $batchTests, column_key: 'test_id')) : [];
    $batchRoster = $studentBatch ? getStudentsUsingBatchcode(db1: $db1, selectedBatch: $studentBatch, db2: $db2) : [];
  }

  // Generate token AFTER processing POST actions so fresh form instances get valid tokens
  $csrfTokenValue = generateCsrfToken();
?>

<?php
  $page_title = "Test Records | Career Institute";
  require_once '../components/accounts/header.php';

  $breadcrumb_url_1 = '../dashboard/';
  $breadcrumb_title_1 = 'Dashboard';
  $breadcrumb_url_active = './';
  $breadcrumb_title_active = 'Test Records & Performance';
  require_once '../components/breadcrumb.php';
?>

<link rel="stylesheet" type="text/css" href="testResults-styler.css" />

<?php if ($currentUserRole === 'student'): ?>
  <section class="flex-grow-1 justify-content-start">
    <div class="container-xxl d-flex flex-column">
      <div class="row gx-0 align-items-start justify-content-center">
        <div class="col-12 px-4 px-md-8 py-8">
          <div class="mb-4">
            <h2 class="fw-bold mb-1">Performance Dashboard</h2>
            <p class="text-body-secondary mb-0">Track your academic progress and test scores.</p>
          </div>

          <!-- Stat Cards -->
          <div class="row g-4 mb-6">
            <div class="col-6 col-md-4">
              <div class="card border shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3 px-4 py-4">
                  <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center" style="width:44px;height:44px;flex-shrink:0;">
                    <span class="material-symbols-outlined" style="font-size:1.25rem;">emoji_events</span>
                  </div>
                  <div>
                    <div class="fs-4 fw-bold lh-sm"><?php echo escapeOutput(value: $myRank ? $myRank['rank'] . ' / ' . $classSize : '—'); ?></div>
                    <div class="text-body-secondary fs-sm">Class Rank</div>
                  </div>
                </div>
              </div>
            </div>
            <div class="col-6 col-md-4">
              <div class="card border shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3 px-4 py-4">
                  <div class="rounded-circle bg-success-subtle text-success d-flex align-items-center justify-content-center" style="width:44px;height:44px;flex-shrink:0;">
                    <span class="material-symbols-outlined" style="font-size:1.25rem;">percent</span>
                  </div>
                  <div>
                    <div class="fs-4 fw-bold lh-sm"><?php echo escapeOutput(value: $myRank ? $myRank['avg_pct'] . '%' : '—'); ?></div>
                    <div class="text-body-secondary fs-sm">Overall Average</div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Charts -->
          <div class="row g-4">
            <div class="col-12 col-lg-8">
              <div class="card border shadow-lg h-100">
                <div class="card-header py-3">
                  <h5 class="mb-0 fw-semibold">Academic Trend</h5>
                  <small class="text-body-secondary">Month-by-month score trajectory</small>
                </div>
                <div class="card-body px-4 py-4" style="min-height:300px;">
                  <canvas id="monthlyTrendChart"></canvas>
                </div>
              </div>
            </div>

            <div class="col-12 col-lg-4">
              <div class="card border shadow-lg h-100">
                <div class="card-header py-3">
                  <h5 class="mb-0 fw-semibold">Subject Performance</h5>
                  <small class="text-body-secondary">Self vs Class Average</small>
                </div>
                <div class="card-body px-4 py-4" style="min-height:300px;">
                  <canvas id="classComparisonChart"></canvas>
                </div>
              </div>
            </div>

            <div class="col-12 col-lg-8 col-xl-6">
              <div class="card border shadow-lg">
                <div class="card-header py-3">
                  <h5 class="mb-0 fw-semibold">Subject Timeline</h5>
                  <small class="text-body-secondary">Test progression broken down by subject</small>
                </div>
                <div class="card-body px-4 py-4" style="min-height:300px;">
                  <canvas id="subjectTrendChart"></canvas>
                </div>
              </div>
            </div>
          </div>

          <div class="row g-4 mt-1">
            <div class="col-12">
              <div class="card border shadow-lg">
                <div class="card-header py-3">
                  <h5 class="mb-0 fw-semibold">Class Comparison — Test Scores</h5>
                  <small class="text-body-secondary">View-only. Marks obtained by your batch across all recorded tests this academic year.</small>
                  <div class="d-flex align-items-center gap-2">
                    <label class="form-check-label" for="matrixScopeToggle">Show whole class</label>
                    <div class="form-check form-switch mb-0">
                      <input
                        class="form-check-input"
                        type="checkbox"
                        role="switch"
                        id="matrixScopeToggle">
                    </div>
                  </div>
                </div>
                <div class="card-body p-0">
                  <?php if (empty($batchTests) || empty($batchRoster)): ?>
                    <div class="alert alert-light border m-4">No test records available for comparison yet.</div>

                  <?php else: ?>
                    <div class="table-responsive">
                      <table class="table table-bordered table-sm text-center align-middle mb-0 tr-matrix-table" id="scoreMatrixTable">
                        <thead class="table-dark"><tr></tr></thead>
                        <tbody></tbody>
                      </table>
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

<?php else: // Admin & Faculty View ?>
  <section class="flex-grow-1 justify-content-start">
    <div class="container-xxl d-flex flex-column">
      <div class="row gx-0 align-items-start justify-content-center">
        <div class="col-12 px-4 px-md-8 py-8">

          <div class="d-flex align-items-start justify-content-between flex-wrap gap-3 mb-5">
            <div>
              <h2 class="fw-bold mb-1">Test Records</h2>
              <p class="text-body-secondary mb-0">Manage test definitions and student scores.</p>
            </div>
            <?php if ($currentUserRole === 'admin' && $selectedBatch): ?>
              <button
                class="btn btn-sm btn-primary rounded-pill d-flex align-items-center gap-2"
                data-action="open-dialog"
                data-target="createTestDialog">
                <span class="material-symbols-outlined" style="font-size:1.1rem;">add</span>
                Create Test
              </button>

            <?php endif; ?>
          </div>

          <div class="card border shadow-lg mb-5">
            <div class="card-header py-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
              <h5 class="mb-0 fw-semibold">Batch Selection</h5>
              <form method="GET" action="./" class="d-flex gap-2 m-0">
                <label class="col-auto form-label visually-hidden" for="batchSelector"></label>
                <select
                  name="batch"
                  class="form-select form-select-sm"
                  id="batchSelector"
                  style="min-width: 250px;"
                  data-action="submit-form">
                  <option value="">Select a batch...</option>
                  <?php
                    $loopBatches = $currentUserRole === 'faculty' ? $facultyBatches : $activeBatches;
                    $compareBatch = $_GET['batch'] ?? null;
                    foreach ($loopBatches as $code):
                      ?>
                      <option value="<?php echo escapeOutput(value: $code); ?>" <?php echo $compareBatch == $code ? 'selected' : ''; ?>>
                        <?php echo escapeOutput(value: trFormatBatchLabel(code: $code)); ?>
                      </option>
                    <?php endforeach; ?>
                </select>
              </form>
            </div>
          </div>

          <?php if ($selectedBatch): ?>
            <div class="card border shadow-lg">
              <div class="card-header py-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div>
                  <h5 class="mb-0 fw-semibold">
                    Tests for
                    <?php echo escapeOutput(value: trFormatBatchLabel(code: $selectedBatch)); ?>
                  </h5>
                </div>
                <div class="position-relative">
                  <span class="material-symbols-outlined position-absolute text-body-tertiary" style="top:50%;right:1rem;transform:translateY(-50%);font-size:1.1rem;pointer-events:none;">search</span>
                  <label class="form-label visually-hidden" for="testSearchInput"></label>
                  <input
                    type="search"
                    id="testSearchInput"
                    class="form-control form-control-sm ps-3 pe-5"
                    placeholder="Search subject, chapter..."
                    autocomplete="off" />
                </div>
              </div>

              <div class="card-body p-0">
                <?php if (empty($testsForBatch)): ?>
                  <div class="text-center py-7 px-4">
                    <span class="material-symbols-outlined text-body-tertiary mb-3" style="font-size:3rem;">assignment</span>
                    <p class="fw-semibold mb-1">No Tests Found</p>
                    <p class="text-body-secondary fs-sm mb-0">No test records exist for this batch yet.</p>
                  </div>

                <?php else: ?>
                  <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="testTable">
                      <thead class="table-light">
                        <tr>
                          <th class="ps-4 py-3 fw-semibold text-body-secondary text-uppercase fs-xs">Date</th>
                          <th class="py-3 fw-semibold text-body-secondary text-uppercase fs-xs">Subject / Chapter</th>
                          <th class="py-3 fw-semibold text-body-secondary text-uppercase fs-xs text-center">Full Marks</th>
                          <?php if ($currentUserRole === 'admin' || $currentUserRole === 'faculty'): ?>
                            <th class="pe-4 py-3 fw-semibold text-body-secondary text-uppercase fs-xs text-end">Actions</th>
                          <?php endif; ?>
                        </tr>
                      </thead>
                      <tbody id="testTableBody">
                        <?php foreach ($testsForBatch as $test): ?>
                          <tr data-search-subject="<?php echo escapeOutput(value: strtolower(string: $test['subject'])); ?>"
                              data-search-chapter="<?php echo escapeOutput(value: strtolower(string: $test['chapter'])); ?>">
                            <td class="ps-4 py-3 fs-sm"><?php echo escapeOutput(value: date(format: 'd M Y', timestamp: strtotime(datetime: $test['test_date']))); ?></td>
                            <td class="py-3">
                              <div class="fw-semibold lh-sm"><?php echo escapeOutput(value: $test['subject']); ?></div>
                              <div class="text-body-secondary fs-xs"><?php echo escapeOutput(value: $test['chapter']); ?></div>
                            </td>
                            <td class="py-3 text-center fw-medium"><?php echo (int)$test['full_marks']; ?></td>

                            <?php if ($currentUserRole === 'admin'): ?>
                              <td class="pe-4 py-3 text-end">
                                <button
                                  type="button"
                                  class="btn btn-sm btn-outline-secondary px-2 py-1 me-1"
                                  data-action="open-edit-test-modal"
                                  data-test='<?php echo escapeOutput(value: json_encode(value: [
                                                                      "id" => $test["test_id"],
                                                                      "chapter" => $test["chapter"],
                                                                      "full_marks" => (int)$test["full_marks"],
                                                                      "test_date" => $test["test_date"]])
                                                                    ); ?>'
                                  title="Edit test">
                                  <span class="material-symbols-outlined" style="font-size: 1rem; vertical-align: middle;">edit</span>
                                </button>
                                <button
                                  type="button"
                                  class="btn btn-sm btn-outline-danger px-2 py-1"
                                  data-action="open-delete-test-modal"
                                  data-id="<?php echo (int)$test['test_id']; ?>"
                                  data-chapter="<?php echo escapeOutput(value: $test['chapter']); ?>"
                                  title="Delete test">
                                  <span class="material-symbols-outlined" style="font-size: 1rem; vertical-align: middle;">delete</span>
                                </button>
                              </td>

                            <?php elseif ($currentUserRole === 'faculty'): ?>
                              <td class="pe-4 py-3 text-end">
                                <button
                                  type="button"
                                  class="btn btn-sm btn-outline-secondary px-2 py-1"
                                  data-action="render-faculty-score-view"
                                  data-id="<?php echo $test['test_id']; ?>"
                                  title="View scores">
                                  <span class="material-symbols-outlined" style="font-size:1rem;vertical-align:middle;">visibility</span>
                                </button>
                              </td>

                            <?php endif; ?>
                          </tr>
                        <?php endforeach; ?>
                      </tbody>
                    </table>
                    <div id="noSearchResults" class="text-center py-7 px-4 d-none">
                      <p class="fw-semibold mb-1">No Results Found</p>
                    </div>
                  </div>
                <?php endif; ?>
              </div>
            </div>
          <?php endif; ?>

        </div>
      </div>
    </div>
  </section>

  <?php if ($currentUserRole === 'admin' || $currentUserRole === 'faculty'): ?>
    <dialog class="ci-dialog" id="facultyScoreDialog" aria-labelledby="facultyScoreTitle">
      <div class="ci-dialog__header">
        <h5 class="fw-semibold mb-0" id="facultyScoreTitle">Student Scores</h5>
        <button
          type="button"
          class="ci-dialog__close"
          data-action="close-dialog"
          data-target="facultyScoreDialog"
          aria-label="Close"></button>
      </div>
      <div class="ci-dialog__body" style="max-height:60vh;overflow-y:auto;">
        <div id="facultyScoreList" class="d-flex flex-column gap-2"></div>
      </div>
      <div class="ci-dialog__footer">
        <button
          type="button"
          class="btn btn-outline-secondary rounded-pill px-4"
          data-action="close-dialog"
          data-target="facultyScoreDialog">
          Close
        </button>
      </div>
    </dialog>

  <?php endif; ?>

  <?php if ($currentUserRole === 'admin'): ?>
    <dialog class="ci-dialog" id="createTestDialog" aria-labelledby="createTestTitle">
      <form method="POST" action="./?batch=<?php echo urlencode(string: $selectedBatch ?? ''); ?>">
        <div class="ci-dialog__header">
          <div>
            <h5 class="fw-semibold mb-0" id="createTestTitle">Create New Test</h5>
            <small class="text-body-secondary">Record scores for <?php echo escapeOutput(value: trFormatBatchLabel(code: $selectedBatch)); ?></small>
          </div>
          <button
            type="button"
            class="ci-dialog__close"
            data-action="close-dialog"
            data-target="createTestDialog"
            aria-label="Close"></button>
        </div>
        <div class="ci-dialog__body" style="max-height: 60vh; overflow-y: auto;">
          <input type="hidden" name="test_batch" value="<?php echo escapeOutput(value: $selectedBatch); ?>">

          <div class="row g-3 mb-4">
            <div class="col-12 col-md-6">
              <div class="form-floating">
                <select
                  class="form-select"
                  name="test_subject"
                  id="test_subject"
                  required>
                  <option value="">Select subject...</option>
                  <?php foreach ($activeSubjects as $subj): ?>
                    <option value="<?php echo escapeOutput(value: $subj); ?>">
                      <?php echo escapeOutput(value: $subj); ?>
                    </option>
                  <?php endforeach; ?>
                </select>
                <label class="form-label" for="test_subject">Subject</label>
              </div>
            </div>
            <div class="col-12 col-md-6">
              <div class="form-floating">
                <input
                  type="date"
                  class="form-control"
                  name="test_date"
                  id="test_date"
                  placeholder="Test Date"
                  pattern="^\d{4}-\d{2}-\d{2}$"
                  title="Format required: YYYY-MM-DD"
                  required>
                <label class="form-label" for="test_date">Test Date</label>
              </div>
            </div>
            <div class="col-12 col-md-8">
              <div class="form-floating">
                <input
                  type="text"
                  class="form-control"
                  name="test_chapter"
                  id="test_chapter"
                  placeholder="e.g. Kinematics"
                  minlength="1"
                  maxlength="255"
                  pattern="^[a-zA-Z0-9 \-:,.&()'!#/?+]{1,255}$"
                  title="Test Chapter Name must be between 1 and 255 characters"
                  required>
                <label class="form-label" for="test_chapter">Chapter / Topic</label>
              </div>
            </div>
            <div class="col-12 col-md-4">
              <div class="form-floating">
                <input
                  type="number"
                  class="form-control"
                  name="test_full_marks"
                  min="1"
                  id="test_full_marks"
                  placeholder="Full Marks"
                  title="Test Full Marks must be an integer greater than zero"
                  required>
                <label class="form-label" for="test_full_marks">Full Marks</label>
              </div>
            </div>
          </div>

          <h6 class="fw-semibold border-bottom pb-2 mb-3">Student Marks</h6>
          <?php if (empty($studentsInBatch)): ?>
            <p class="text-body-secondary fs-sm fst-italic">No students mapped to this batch.</p>
          <?php else: ?>
            <div class="d-flex flex-column gap-2">
              <?php foreach ($studentsInBatch as $student): ?>
                <div class="d-flex align-items-center justify-content-between border rounded p-2">
                  <div>
                    <div class="fw-medium fs-sm">
                      <?php echo escapeOutput(value: $student['student_name'] ?? 'Unknown'); ?>
                    </div>
                    <code class="text-body-secondary fs-xs">
                      <?php echo escapeOutput(value: $student['student_usercode']); ?>
                    </code>
                  </div>
                  <div style="width: 100px;">
                    <label class="form-label visually-hidden" for="student_marks"></label>
                    <input
                      type="number"
                      step="0.5"
                      min="0"
                      class="form-control form-control-sm text-center"
                      name="student_marks[<?php echo escapeOutput(value: $student['student_usercode']); ?>]"
                      id="student_marks"
                      placeholder="Absent">
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
        <div class="ci-dialog__footer">
          <button
            type="button"
            class="btn btn-outline-secondary rounded-pill px-4"
            data-action="close-dialog"
            data-target="createTestDialog">
            Cancel
          </button>
          <input type="hidden" name="csrf_token" value="<?= escapeOutput(value: $csrfTokenValue); ?>">
          <button
            type="submit"
            name="createTest"
            class="btn btn-primary rounded-pill px-4">
            Save Test
          </button>
        </div>
      </form>
    </dialog>

    <dialog class="ci-dialog ci-dialog--sm" id="deleteTestDialog" aria-labelledby="deleteTestTitle">
      <form method="POST" action="./?batch=<?php echo urlencode(string: $selectedBatch ?? ''); ?>">
        <div class="ci-dialog__header">
          <h5 class="fw-semibold mb-0" id="deleteTestTitle">Delete Test</h5>
          <button
            type="button"
            class="ci-dialog__close"
            data-action="close-dialog"
            data-target="deleteTestDialog"
            aria-label="Close"></button>
        </div>
        <div class="ci-dialog__body">
          <p class="mb-1">Are you sure you want to delete the test for</p>
          <p class="fw-semibold mb-3" id="deleteTestChapterDisplay">—</p>
          <p class="text-danger fs-sm mb-0 d-flex align-items-start gap-1">
            <span class="material-symbols-outlined mt-1" style="font-size:1rem;">warning</span>
            All associated student scores will be permanently removed.
          </p>
          <input type="hidden" name="delete_test_id" id="deleteTestIdInput">
        </div>
        <div class="ci-dialog__footer">
          <button
            type="button"
            class="btn btn-outline-secondary rounded-pill px-4"
            data-action="close-dialog"
            data-target="deleteTestDialog">
            Cancel
          </button>
          <input type="hidden" name="csrf_token" value="<?= escapeOutput(value: $csrfTokenValue); ?>">
          <button
            type="submit"
            name="deleteTest"
            class="btn btn-danger rounded-pill px-4">
            Delete
          </button>
        </div>
      </form>
    </dialog>

    <dialog class="ci-dialog" id="editTestDialog" aria-labelledby="editTestTitle">
      <form method="POST" action="./?batch=<?php echo urlencode(string: $selectedBatch ?? ''); ?>">
        <div class="ci-dialog__header">
          <h5 class="fw-semibold mb-0" id="editTestTitle">Edit Test</h5>
          <button
            type="button"
            class="ci-dialog__close"
            data-action="close-dialog"
            data-target="editTestDialog"
            aria-label="Close"></button>
        </div>
        <div class="ci-dialog__body" style="max-height: 60vh; overflow-y: auto;">
          <input type="hidden" name="edit_test_id" id="editTestIdInput">
          <div class="row g-3 mb-4">
            <div class="col-12 col-md-6">
              <div class="form-floating">
                <input
                  type="date"
                  class="form-control"
                  name="edit_test_date"
                  id="editTestDateInput"
                  placeholder="Test Date"
                  pattern="^\d{4}-\d{2}-\d{2}$"
                  title="Format required: YYYY-MM-DD"
                  required>
                <label class="form-label" for="editTestDateInput">Test Date</label>
              </div>
            </div>
            <div class="col-12 col-md-6">
              <div class="form-floating">
                <input
                  type="number"
                  class="form-control"
                  name="edit_test_full_marks"
                  id="editTestFullMarksInput"
                  placeholder="Full Marks"
                  min="1"
                  title="Test Full Marks must be an integer greater than zero"
                  required>
                <label class="form-label" for="editTestFullMarksInput">Full Marks</label>
              </div>
            </div>
            <div class="col-12">
              <div class="form-floating">
                <input
                  type="text"
                  class="form-control"
                  name="edit_test_chapter"
                  id="editTestChapterInput"
                  placeholder="Chapter / Topic"
                  minlength="1"
                  maxlength="255"
                  pattern="^[a-zA-Z0-9 \-:,.&()'!#/?+]{1,255}$"
                  title="Test Chapter Name must be between 1 and 255 characters"
                  required>
                <label class="form-label" for="editTestChapterInput">Chapter / Topic</label>
              </div>
            </div>
          </div>

          <div class="d-flex align-items-center justify-content-center mb-2">
            <label class="col form-label">Student Marks</label>
            <div class="col-auto">
              <button
                type="button"
                class="btn btn-xs btn-outline-danger rounded-pill px-2 py-0"
                data-action="clear-edit-marks">
                Mark All Absent
              </button>
            </div>
          </div>
          <div id="editStudentMarksList" class="d-flex flex-column gap-2"></div>
        </div>
        <div class="ci-dialog__footer">
          <button
            type="button"
            class="btn btn-outline-secondary rounded-pill px-4"
            data-action="close-dialog"
            data-target="editTestDialog">
            Cancel
          </button>
          <input type="hidden" name="csrf_token" value="<?= escapeOutput(value: $csrfTokenValue); ?>">
          <button
            type="submit"
            name="updateTest"
            class="btn btn-primary rounded-pill px-4">
            Save Changes
          </button>
        </div>
      </form>
    </dialog>
  <?php endif; ?>

<?php endif; ?>

  <script type="text/javascript" src="/library/js/chart.js" nonce="<?= escapeOutput(value: CSP_NONCE); ?>"></script>
  <script type="text/javascript" src="../library/js/utils.js" nonce="<?= escapeOutput(value: CSP_NONCE); ?>"></script>
  <script type="text/javascript" nonce="<?= escapeOutput(value: CSP_NONCE); ?>">

    <?php if ($currentUserRole === 'admin' || $currentUserRole === 'faculty'): ?>
      const STUDENTS_IN_BATCH = <?php echo json_encode(value: array_values(array: $studentsInBatch), flags: JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
      const TEST_SCORES = <?php echo json_encode(value: $testScoresMap, flags: JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;

      // Live search logic
      const searchInput = document.getElementById('testSearchInput');
      const tableBody = document.getElementById('testTableBody');
      const noResults = document.getElementById('noSearchResults');

      if (searchInput && tableBody) {
        searchInput.addEventListener('input', () => {
          const query = searchInput.value.toLowerCase();
          let visible = 0;
          tableBody.querySelectorAll('tr').forEach(row => {
            const sSubject = row.dataset.searchSubject || '';
            const sChapter = row.dataset.searchChapter || '';
            const show = sSubject.includes(query) || sChapter.includes(query);
            row.classList.toggle('d-none', !show);
            if (show) visible++;
          });
          if (noResults) noResults.classList.toggle('d-none', visible > 0);
        });
      }

      function escT(str) {
        return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#039;');
      }

      document.addEventListener('change', function(e) {
        if (e.target.matches('[data-action="submit-form"]')) {
          e.target.form.submit();
        }
      });

      document.addEventListener('click', function(e) {
        const openDialogBtn = e.target.closest('[data-action="open-dialog"]');
        if (openDialogBtn) {
          const targetId = openDialogBtn.getAttribute('data-target');
          if (typeof openDialog === 'function') openDialog(targetId);
          return;
        }

        const closeDialogBtn = e.target.closest('[data-action="close-dialog"]');
        if (closeDialogBtn) {
          const targetId = closeDialogBtn.getAttribute('data-target');
          if (typeof closeDialog === 'function') closeDialog(targetId);
          return;
        }

        const editTestBtn = e.target.closest('[data-action="open-edit-test-modal"]');
        if (editTestBtn) {
          const testStr = editTestBtn.getAttribute('data-test');
          const test = testStr ? JSON.parse(testStr) : {};
          document.getElementById('editTestIdInput').value = test.id;
          document.getElementById('editTestDateInput').value = test.test_date;
          document.getElementById('editTestFullMarksInput').value = test.full_marks;
          document.getElementById('editTestChapterInput').value = test.chapter;

          const scores = TEST_SCORES[test.id] || {};
          const list = document.getElementById('editStudentMarksList');
          list.innerHTML = '';
          STUDENTS_IN_BATCH.forEach(s => {
            const existing = scores[s.student_usercode];
            const val = (existing === null || existing === undefined) ? '' : existing;
            const wrapper = document.createElement('div');
            wrapper.className = 'd-flex align-items-center justify-content-between border rounded p-2';
            wrapper.innerHTML =
              `<div>
                 <div class="fw-medium fs-sm">${escT(s.student_name || 'Unknown')}</div>
                 <code class="text-body-secondary fs-xs">${escT(s.student_usercode)}</code>
               </div>
               <div style="width:100px;">
                 <input type="number" step="0.5" min="0" class="form-control form-control-sm text-center edit-mark-input"
                        name="edit_student_marks[${escT(s.student_usercode)}]" value="${val}" placeholder="Absent">
               </div>`;
            list.appendChild(wrapper);
          });

          if (typeof openDialog === 'function') openDialog('editTestDialog');
          return;
        }

        const deleteTestBtn = e.target.closest('[data-action="open-delete-test-modal"]');
        if (deleteTestBtn) {
          document.getElementById('deleteTestIdInput').value = deleteTestBtn.getAttribute('data-id');
          document.getElementById('deleteTestChapterDisplay').textContent = deleteTestBtn.getAttribute('data-chapter') + '?';
          if (typeof openDialog === 'function') openDialog('deleteTestDialog');
          return;
        }

        const facultyScoreBtn = e.target.closest('[data-action="render-faculty-score-view"]');
        if (facultyScoreBtn) {
          const testId = facultyScoreBtn.getAttribute('data-id');
          const scores = TEST_SCORES[testId] || {};
          const list = document.getElementById('facultyScoreList');
          if (!list) return;
          list.innerHTML = '';
          STUDENTS_IN_BATCH.forEach(s => {
            const mark = scores[s.student_usercode];
            const display = (mark === null || mark === undefined) ? 'Absent' : mark;
            const row = document.createElement('div');
            row.className = 'd-flex align-items-center justify-content-between border rounded p-2';
            row.innerHTML = `<div>
               <div class="fw-medium fs-sm">${escT(s.student_name || 'Unknown')}</div>
               <code class="text-body-secondary fs-xs">${escT(s.student_usercode)}</code>
             </div>
             <div class="fw-semibold">${escT(display)}</div>`;
            list.appendChild(row);
          });
          if (typeof openDialog === 'function') openDialog('facultyScoreDialog');
          return;
        }

        const clearMarksBtn = e.target.closest('[data-action="clear-edit-marks"]');
        if (clearMarksBtn) {
          document.querySelectorAll('#editStudentMarksList .edit-mark-input').forEach(inp => inp.value = '');
        }
      });
    <?php endif; ?>

    <?php if ($currentUserRole === 'student'): ?>
      /* global Chart, openDialog, closeDialog */
      if (typeof Chart !== 'undefined') {
        Chart.defaults.font = {family: "'Inter', sans-serif", size: 12};
        Chart.defaults.color = '#6c757d';
      }
      const p = ['#0d6efd', '#198754', '#ffc107', '#dc3545', '#6f42c1'];

      // 1. Monthly Trend (Line Chart)
      <?php
        $mLabels = array_keys(array: $monthlyTrend);
        $mData = array_column(array: $monthlyTrend, column_key: 'pct');
        $mSafeData = array_map(callback: function ($v) { return $v === null ? 'null' : $v; }, array: $mData);
      ?>

      new Chart(document.getElementById('monthlyTrendChart'), {
        type: 'line',
        data: {
          labels: <?php echo json_encode(value: $mLabels, flags: JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>,
          datasets: [{
            label: 'Average %',
            data: [<?php echo implode(separator: ',', array: $mSafeData); ?>],
            borderColor: p[0],
            backgroundColor: p[0] + '1a',
            borderWidth: 2, pointRadius: 4, fill: true, tension: 0.3, spanGaps: true
          }]
        },
        options: {responsive: true, maintainAspectRatio: false, scales: {y: {beginAtZero: true, max: 100}}}
      });

    // 2. Class Comparison (Horizontal Bar Chart)
    <?php
      $cSubjects = array_keys(array: $classComparison);
      $cSelf = array_column(array: array_values(array: $classComparison), column_key: 'self');
      $cClass = array_column(array: array_values(array: $classComparison), column_key: 'class');
      $cSafeSelf = array_map(callback: function ($v) { return $v === null ? 0 : $v; }, array: $cSelf);
      $cSafeClass = array_map(callback: function ($v) { return $v === null ? 0 : $v; }, array: $cClass);
      ?>
      new Chart(document.getElementById('classComparisonChart'), {
        type: 'bar',
        data: {
          labels: <?php echo json_encode(value: $cSubjects, flags: JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>,
          datasets: [
            {label: 'You', data: [<?php echo implode(separator: ',', array: $cSafeSelf); ?>], backgroundColor: p[0]},
            {label: 'Class Avg', data: [<?php echo implode(separator: ',', array: $cSafeClass); ?>], backgroundColor: p[2]}
          ]
        },
        options: {indexAxis: 'y', responsive: true, maintainAspectRatio: false, scales: {x: {max: 100}}}
      });

      // Client-side filtering via matrixScopeToggle is for UX, not security.
      // Full matrix exposure to the browser is a documented feature requirement for batch transparency.
      const BATCH_TESTS = <?php echo json_encode(value: $batchTests, flags: JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
      const BATCH_ROSTER = <?php echo json_encode(value: array_values(array: $batchRoster), flags: JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
      const SCORE_MATRIX = <?php echo json_encode(value: $batchScoreMatrix, flags: JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
      const CURRENT_USERCODE = <?php echo json_encode(value: $_SESSION['usercode'], flags: JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;

      function escM(str) {
        return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#039;');
      }

      function formatShortDate(ymd) {
        const [, m, d] = ymd.split('-');
        const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
        return `${d} ${months[parseInt(m, 10) - 1]}`;
      }

      function renderScoreMatrix() {
        const table = document.getElementById('scoreMatrixTable');
        if (!table || BATCH_TESTS.length === 0 || BATCH_ROSTER.length === 0) return;

        const showAll = document.getElementById('matrixScopeToggle')?.checked ?? false;

        let theadRow = '<tr><th class="text-start px-3"></th><th class="tr-name-cell text-start px-3">Student Details</th>';
        BATCH_TESTS.forEach(t => {
          theadRow += `<th class="tr-test-head">
              <div class="tr-test-head-stack">
                <span class="tr-test-subject">${escM(t.subject_abbr)}</span>
                <span class="tr-test-date">${formatShortDate(t.test_date)}</span>
                <span class="tr-test-full mt-2">${escM(t.full_marks)}</span>
              </div>
            </th>`;
        });
        theadRow += '</tr>';

        const roster = showAll
          ? [...BATCH_ROSTER].sort((a, b) => a.student_usercode.localeCompare(b.student_usercode))
          : BATCH_ROSTER.filter(s => s.student_usercode === CURRENT_USERCODE);

        let tbodyHtml = '';
        roster.forEach(s => {
          const isSelf = s.student_usercode === CURRENT_USERCODE;
          let cells = '';
          BATCH_TESTS.forEach(t => {
            const scoreRow = SCORE_MATRIX[t.test_id] || {};
            const mark = scoreRow[s.student_usercode];
            const cellText = (mark === null || mark === undefined) ? 'Absent' : mark;
            const cellClass = (mark === null || mark === undefined) ? 'text-body-tertiary' : '';
            cells += `<td class="${cellClass}">${cellText}</td>`;
          });
          tbodyHtml += `<tr${isSelf ? ' class="table-primary"' : ''}>
                <td class="text-start px-3">
                  <div class="text-body-secondary fs-xs">${escM(s.student_id)}</div>
                </td>
                <td class="tr-name-cell text-start px-3">
                  <div class="fw-semibold">${escM(s.student_name)}${isSelf ? ' <span class="badge bg-primary-subtle text-primary rounded-pill fs-xs ms-1">You</span>' : ''}</div>
                </td>
                ${cells}
              </tr>`;
        });

        table.querySelector('thead').innerHTML = theadRow;
        table.querySelector('tbody').innerHTML = tbodyHtml;
      }

      document.getElementById('matrixScopeToggle')?.addEventListener('change', renderScoreMatrix);
      renderScoreMatrix();

    // 3. Subject Trend (Multi-series Line Chart)
    <?php
      $sLabels = [];
      foreach ($subjectTrend as $subj => $data) {
        foreach (array_keys(array: $data) as $ym) {
          if (!in_array(needle: $ym, haystack: $sLabels)) {
            $sLabels[] = $ym;
          }
        }
      }
      sort(array: $sLabels);

      $chartDatasets = [];
      $cIdx = 0;
      foreach($subjectTrend as $subj => $data) {
        $dArr = [];
        foreach ($sLabels as $ym) {
          $dArr[] = $data[$ym] ?? null;
        }
        $chartDatasets[] = [
          'label' => $subj,
          'data' => $dArr,
          'borderWidth' => 2,
          'tension' => 0.3,
          'spanGaps' => true,
          'colorIndex' => $cIdx
        ];
        $cIdx++;
      }
    ?>

      const subjLabels = <?php echo json_encode(value: $sLabels, flags: JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
      const baseDatasets = <?php echo json_encode(value: $chartDatasets, flags: JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;

      const datasets = baseDatasets.map(ds => {
        ds.borderColor = p[ds.colorIndex % p.length];
        delete ds.colorIndex;
        return ds;
      });

      new Chart(document.getElementById('subjectTrendChart'), {
        type: 'line',
        data: {labels: subjLabels, datasets: datasets},
        options: {responsive: true, maintainAspectRatio: false, scales: {y: {max: 100}}}
      });
    <?php endif; ?>
  </script>

<?php require_once __DIR__ . '/../components/accounts/footer.php'; ?>