<?php
require __DIR__ . '/../bootstrap.php';

$bootstrapData = bootstrapAccounts(options: [
  'require_login'  => true,
  'required_roles' => ['faculty', 'admin'],
]);

extract(array: $bootstrapData);

$currentUsercode = $_SESSION['usercode'];
$isFaculty       = str_starts_with(haystack: $currentUsercode, needle: 'CI-FC');
$isAdmin         = str_starts_with(haystack: $currentUsercode, needle: 'CI-AD');
?>

<?php // ── Shared Helpers ──────────────────────────────────────────────────────

function dcrFormatBatchLabel(string $code): string {
  [$grade, $board, $stream] = array_pad(array: explode(separator: '-', string: $code, limit: 3), length: 3, value: 'NULL');
  $roman = ['5'=>'V','6'=>'VI','7'=>'VII','8'=>'VIII','9'=>'IX','10'=>'X','11'=>'XI','12'=>'XII'];
  $g = $roman[$grade] ?? $grade;
  $s = ($stream && $stream !== 'NULL') ? ' (' . ucfirst(string: strtolower(string: $stream)) . ')' : '';
  return "$g $board$s";
}

function dcrBuildValidPairs(array $raw, array $activeBatches, array $activeSubjects): array {
  $valid = []; $seen = [];
  foreach ($raw as $pair) {
    $b = htmlspecialchars(string: $pair['batch']   ?? '', flags: ENT_QUOTES, encoding: 'UTF-8');
    $s = htmlspecialchars(string: $pair['subject'] ?? '', flags: ENT_QUOTES, encoding: 'UTF-8');
    $k = "$b|$s";
    if (in_array(needle: $b, haystack: $activeBatches, strict: true)
      && in_array(needle: $s, haystack: $activeSubjects, strict: true)
      && !isset($seen[$k])) {
      $seen[$k] = true;
      $valid[]  = ['batch' => $b, 'subject' => $s];
    }
  }
  return $valid;
}

function dcrGenuinenessScore(int $wordCount): array {
  if ($wordCount >= 60) return ['label' => 'Detailed', 'class' => 'bg-success-subtle text-success'];
  if ($wordCount >= 25) return ['label' => 'Good',     'class' => 'bg-primary-subtle text-primary'];
  if ($wordCount >= 10) return ['label' => 'Brief',    'class' => 'bg-warning-subtle text-warning'];
  return                       ['label' => 'Very Low', 'class' => 'bg-danger-subtle text-danger'];
}
?>

<?php // ── Bootstrap Active Lists ───────────────────────────────────────────────

$activeBatchesRaw  = retrieveActiveBatchlist(db: $db2);
$activeBatches     = json_decode(json: $activeBatchesRaw['value']  ?? '[]', associative: true) ?: [];

$activeSubjectsRaw = retrieveActiveSubjectlist(db: $db2);
$activeSubjects    = json_decode(json: $activeSubjectsRaw['value'] ?? '[]', associative: true) ?: [];

// Faculty assigned pairs (needed for form rendering + submission validation)
$assignedPairs = [];
if ($isFaculty) {
  try {
    $STMT_fetchPairs = 'SELECT faculty_batch_subject_map
                          FROM faculty_configurations
                          WHERE faculty_usercode = :uc
                          LIMIT 1';
    $fetchPairs = $db1->prepare(query: $STMT_fetchPairs);
    $fetchPairs->bindValue(param: ':uc', value: $currentUsercode);
    $fetchPairs->execute();
    $pairsRow = $fetchPairs->fetch(mode: PDO::FETCH_ASSOC);
    $rawPairs = json_decode(json: $pairsRow['faculty_batch_subject_map'] ?? '[]', associative: true) ?: [];
    $assignedPairs = dcrBuildValidPairs(raw: $rawPairs, activeBatches: $activeBatches, activeSubjects: $activeSubjects);
  } catch (PDOException) {
    $assignedPairs = [];
  }
}
?>

<?php // ── Backend: Add Record (Faculty) ──────────────────────────────────────

if (isset($_POST['submitClassRecord']) && $isFaculty) {
  $csrfToken = escapeOutput(value: $_POST['csrf_token']) ?? null;

  if (validateCsrfToken(token: $csrfToken)) {
    unsetCsrfToken();

    $submittedBatch   = escapeOutput(value: $_POST['batch_code']  ?? '') ?? '';
    $submittedSubject = escapeOutput(value: $_POST['subject']     ?? '') ?? '';
    $chapter          = escapeOutput(value: $_POST['chapter']     ?? '') ?? '';
    $topic            = escapeOutput(value: $_POST['topic']       ?? '') ?? '';
    $description      = escapeOutput(value: $_POST['description'] ?? '') ?? '';

    // Pair gate — mirrors buildValidPairs() server-side enforcement
    $pairValid = false;
    foreach ($assignedPairs as $pair) {
      if ($pair['batch'] === $submittedBatch && $pair['subject'] === $submittedSubject) {
        $pairValid = true;
        break;
      }
    }

    if (!$pairValid) {
      setToast(message: 'Invalid batch-subject pair. Submit only for your assigned batches.', type: 'danger');
    } elseif (strlen(string: trim(string: $chapter)) < 2) {
      setToast(message: 'Chapter name must be at least 2 characters.', type: 'danger');
    } elseif (strlen(string: trim(string: $topic)) < 2) {
      setToast(message: 'Topic name must be at least 2 characters.', type: 'danger');
    } else {
      $wordCount = $description ? str_word_count(string: trim(string: $description)) : 0;
      $descValue = trim(string: $description) ?: null;

      $attempt = 0; $maxAttempts = 3;
      while ($attempt < $maxAttempts) {
        try {
          $STMT_insert = 'INSERT INTO class_records
                              (faculty_usercode, batch_code, subject, chapter, topic, description, word_count)
                            VALUES
                              (:uc, :batch, :subj, :chap, :topic, :desc, :wc)';
          $insert = $db2->prepare(query: $STMT_insert);
          $insert->bindValue(param: ':uc',    value: $currentUsercode);
          $insert->bindValue(param: ':batch', value: $submittedBatch);
          $insert->bindValue(param: ':subj',  value: $submittedSubject);
          $insert->bindValue(param: ':chap',  value: $chapter);
          $insert->bindValue(param: ':topic', value: $topic);
          $insert->bindValue(param: ':desc',  value: $descValue, type: $descValue ? PDO::PARAM_STR : PDO::PARAM_NULL);
          $insert->bindValue(param: ':wc',    value: $wordCount, type: PDO::PARAM_INT);

          if ($insert->execute()) {
            setToast(message: 'Class record submitted successfully.', type: 'success');
            break;
          }
        } catch (PDOException $ex) {
          if (!isRetryablePdoException(ex: $ex)) {
            setToast(message: 'Error saving record. Contact Admin.', type: 'danger');
            logAppError(db: $db2, usercode: $currentUsercode, url: getCurrentURL(),
              type: 'DATABASE', desc: 'Error inserting class_record: ' . $ex->getMessage());
            break;
          }
        }
        $attempt++;
        sleep(seconds: 3);
      }
      if ($attempt >= $maxAttempts) {
        setToast(message: 'Failed to save record after multiple attempts. Try again later.', type: 'danger');
      }
    }
  } else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
}
?>

<?php // ── Backend: Delete Record ─────────────────────────────────────────────

if (isset($_POST['deleteClassRecord'])) {
  $csrfToken = escapeOutput(value: $_POST['csrf_token']) ?? null;

  if (validateCsrfToken(token: $csrfToken)) {
    unsetCsrfToken();

    $deleteId = (int) (escapeOutput(value: $_POST['record_id']) ?? 0);

    if ($deleteId <= 0) {
      setToast(message: 'Invalid record ID.', type: 'danger');
    } else {
      // Faculty scoped to their own records; admin unrestricted
      $STMT_delete = $isAdmin
        ? 'DELETE FROM class_records WHERE record_id = :id LIMIT 1'
        : 'DELETE FROM class_records WHERE record_id = :id AND faculty_usercode = :uc LIMIT 1';

      $attempt = 0; $maxAttempts = 3;
      while ($attempt < $maxAttempts) {
        try {
          $delete = $db2->prepare(query: $STMT_delete);
          $delete->bindValue(param: ':id', value: $deleteId, type: PDO::PARAM_INT);
          if ($isFaculty) $delete->bindValue(param: ':uc', value: $currentUsercode);
          $delete->execute();

          if ($delete->rowCount() > 0) {
            setToast(message: 'Record deleted successfully.', type: 'success');
          } else {
            setToast(message: 'Record not found or permission denied.', type: 'danger');
          }
          break;
        } catch (PDOException $ex) {
          if (!isRetryablePdoException(ex: $ex)) {
            setToast(message: 'Error deleting record. Contact Admin.', type: 'danger');
            logAppError(db: $db2, usercode: $currentUsercode, url: getCurrentURL(),
              type: 'DATABASE', desc: 'Error deleting class_record: ' . $ex->getMessage());
            break;
          }
        }
        $attempt++;
        sleep(seconds: 3);
      }
      if ($attempt >= $maxAttempts) {
        setToast(message: 'Failed to delete record after multiple attempts.', type: 'danger');
      }
    }
  } else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
}
?>

<?php // ── Data Fetch: Faculty View ────────────────────────────────────────────

$myRecords    = [];
$facultyStats = ['total_classes' => 0, 'active_batches' => 0, 'total_chapters' => 0, 'teaching_days' => 0];

if ($isFaculty) {
  try {
    $STMT_myRecords = 'SELECT * FROM class_records
                         WHERE faculty_usercode = :uc
                         ORDER BY record_timestamp DESC
                         LIMIT 500';
    $fetchMyRecords = $db2->prepare(query: $STMT_myRecords);
    $fetchMyRecords->bindValue(param: ':uc', value: $currentUsercode);
    $fetchMyRecords->execute();
    $myRecords = $fetchMyRecords->fetchAll(mode: PDO::FETCH_ASSOC) ?: [];
  } catch (PDOException) {}

  try {
    $STMT_stats = 'SELECT COUNT(*)                              AS total_classes,
                            COUNT(DISTINCT batch_code)            AS active_batches,
                            COUNT(DISTINCT chapter)               AS total_chapters,
                            COUNT(DISTINCT DATE(record_timestamp)) AS teaching_days
                     FROM class_records
                     WHERE faculty_usercode = :uc';
    $fetchStats = $db2->prepare(query: $STMT_stats);
    $fetchStats->bindValue(param: ':uc', value: $currentUsercode);
    $fetchStats->execute();
    $facultyStats = $fetchStats->fetch(mode: PDO::FETCH_ASSOC) ?: $facultyStats;
  } catch (PDOException) {}
}
?>

<?php // ── Data Fetch: Admin View ──────────────────────────────────────────────

$allRecords    = [];
$facultyNameMap = [];
$adminStats    = ['total_classes' => 0, 'active_faculty' => 0, 'batches_covered' => 0, 'avg_word_count' => 0];
$chartFaculty  = [];
$chartBatch    = [];
$chartTimeline = [];
$chartQuality  = ['<10' => 0, '10-29' => 0, '30-59' => 0, '60-99' => 0, '100+' => 0];

if ($isAdmin) {
  // Faculty name map from DB1
  try {
    $fetchFacultyNames = $db1->query(query: 'SELECT faculty_usercode, faculty_name FROM faculty_details');
    foreach ($fetchFacultyNames->fetchAll(mode: PDO::FETCH_ASSOC) as $row) {
      $facultyNameMap[$row['faculty_usercode']] = $row['faculty_name'];
    }
  } catch (PDOException) {}

  // All records from DB2
  try {
    $fetchAll = $db2->query(query: 'SELECT * FROM class_records ORDER BY record_timestamp DESC LIMIT 2000');
    $allRecords = $fetchAll->fetchAll(mode: PDO::FETCH_ASSOC) ?: [];
  } catch (PDOException) {}

  // Build timeline skeleton (last 30 days)
  $now = new DateTime();
  for ($i = 29; $i >= 0; $i--) {
    $chartTimeline[(clone $now)->modify(modifier: "-{$i} days")->format(format: 'Y-m-d')] = 0;
  }

  $totalWords = 0;
  foreach ($allRecords as &$record) {
    $record['faculty_name'] = $facultyNameMap[$record['faculty_usercode']] ?? $record['faculty_usercode'];

    $fname = $record['faculty_name'];
    $chartFaculty[$fname] = ($chartFaculty[$fname] ?? 0) + 1;

    $blabel = dcrFormatBatchLabel(code: $record['batch_code']);
    $chartBatch[$blabel] = ($chartBatch[$blabel] ?? 0) + 1;

    $day = date(format: 'Y-m-d', timestamp: strtotime(datetime: $record['record_timestamp']));
    if (isset($chartTimeline[$day])) $chartTimeline[$day]++;

    $wc = (int)($record['word_count'] ?? 0);
    $totalWords += $wc;
    if      ($wc < 10)  $chartQuality['<10']++;
    elseif  ($wc < 30)  $chartQuality['10-29']++;
    elseif  ($wc < 60)  $chartQuality['30-59']++;
    elseif  ($wc < 100) $chartQuality['60-99']++;
    else                $chartQuality['100+']++;
  }
  unset($record);

  arsort(array: $chartFaculty);
  arsort(array: $chartBatch);

  $adminStats['total_classes']   = count(value: $allRecords);
  $adminStats['active_faculty']  = count(value: array_unique(array: array_column(array: $allRecords, column_key: 'faculty_usercode')));
  $adminStats['batches_covered'] = count(value: array_unique(array: array_column(array: $allRecords, column_key: 'batch_code')));
  $adminStats['avg_word_count']  = $adminStats['total_classes'] > 0
    ? round(num: $totalWords / $adminStats['total_classes'], precision: 1)
    : 0;
}

$csrfTokenValue = htmlspecialchars(string: generateCsrfToken(), flags: ENT_QUOTES, encoding: 'UTF-8');
?>

<?php // ── Page Headers ────────────────────────────────────────────────────────
$page_title = "Daily Class Records | Career Institute";

require_once '../components/accounts/header.php';

$breadcrumb_url_1    = '../dashboard/';
$breadcrumb_title_1  = 'Dashboard';

$breadcrumb_url_active   = './';
$breadcrumb_title_active = 'Daily Class Records';

require_once '../components/breadcrumb.php';
?>

<?php if ($isFaculty): // ════════════════════════════════════════════════════════
  // FACULTY VIEW
  // ════════════════════════════════════════════════════════
  ?>
  <section class="flex-grow-1 justify-content-start">
    <div class="container-xxl d-flex flex-column">
      <div class="row gx-0 align-items-start justify-content-center">
        <div class="col-12 px-8 py-8">

          <!-- Header -->
          <div class="row mb-5">
            <div class="col-12">
              <h2 class="fw-bold mb-1">Daily Class Records</h2>
              <p class="text-body-secondary mb-0">Log your class activity and track your teaching history.</p>
            </div>
          </div>

          <!-- Stat Cards -->
          <div class="row g-4 mb-6">
            <?php
            $statCards = [
              ['icon' => 'class',           'label' => 'Total Classes',    'value' => $facultyStats['total_classes']],
              ['icon' => 'menu_book',       'label' => 'Chapters Covered', 'value' => $facultyStats['total_chapters']],
              ['icon' => 'calendar_today',  'label' => 'Teaching Days',    'value' => $facultyStats['teaching_days']],
              ['icon' => 'groups',          'label' => 'Active Batches',   'value' => $facultyStats['active_batches']],
            ];
            foreach ($statCards as $card):
              ?>
              <div class="col-6 col-md-3">
                <div class="card border shadow-sm h-100">
                  <div class="card-body d-flex align-items-center gap-3 px-4 py-4">
                    <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center"
                         style="width:44px;height:44px;flex-shrink:0;">
                      <span class="material-symbols-outlined" style="font-size:1.25rem;"><?php echo $card['icon']; ?></span>
                    </div>
                    <div>
                      <div class="fs-4 fw-bold lh-sm"><?php echo (int)$card['value']; ?></div>
                      <div class="text-body-secondary fs-xs"><?php echo $card['label']; ?></div>
                    </div>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>

          <!-- Main Row: Table + Form -->
          <div class="row g-4 align-items-start">

            <!-- Left: Records Table -->
            <div class="col-12 col-lg-8">
              <div class="card border shadow-lg">
                <div class="card-header py-3">
                  <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                    <div>
                      <h3 class="mb-0 fw-semibold">My Records</h3>
                      <small class="text-body-secondary">Your submitted class entries</small>
                    </div>
                    <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2 fs-sm" id="recordCountBadge">
                    <?php echo count(value: $myRecords); ?> <?php echo count(value: $myRecords) === 1 ? 'Entry' : 'Entries'; ?>
                  </span>
                  </div>

                  <?php if (!empty($myRecords)): ?>
                    <!-- Filter Row -->
                    <div class="d-flex gap-2 flex-wrap">
                      <div class="flex-grow-1 position-relative">
                      <span class="material-symbols-outlined position-absolute text-body-tertiary"
                            style="top:50%;left:.75rem;transform:translateY(-50%);font-size:1rem;pointer-events:none;">search</span>
                        <label for="recordSearchInput">
                          <input type="search"
                                 id="recordSearchInput"
                                 class="form-control ps-5 form-control-sm"
                                 placeholder="Search chapter, topic, batch…"
                                 autocomplete="off" />
                        </label>
                      </div>
                      <label for="recordBatchFilter">
                        <select id="recordBatchFilter" class="form-select form-select-sm" style="max-width:180px;">
                          <option value="">All Batches</option>
                          <?php
                          $uniqueBatches = array_unique(array: array_column(array: $myRecords, column_key: 'batch_code'));
                          foreach ($uniqueBatches as $ub):
                            ?>
                            <option value="<?php echo htmlspecialchars(string: $ub, flags: ENT_QUOTES, encoding: 'UTF-8'); ?>">
                              <?php echo htmlspecialchars(string: dcrFormatBatchLabel(code: $ub), flags: ENT_QUOTES, encoding: 'UTF-8'); ?>
                            </option>
                          <?php endforeach; ?>
                        </select>
                      </label>
                    </div>
                  <?php endif; ?>
                </div>

                <div class="card-body p-0">
                  <?php if (empty($myRecords)): ?>
                    <div class="text-center py-7 px-4">
                      <span class="material-symbols-outlined text-body-tertiary mb-3" style="font-size:3rem;">edit_note</span>
                      <p class="fw-semibold mb-1">No Records Yet</p>
                      <p class="text-body-secondary fs-sm mb-0">Use the form on the right to submit your first class entry.</p>
                    </div>
                  <?php else: ?>
                    <div class="table-responsive">
                      <table class="table table-hover align-middle mb-0" id="recordsTable">
                        <thead class="table-light">
                        <tr>
                          <th class="ps-4 py-3 fw-semibold text-body-secondary text-uppercase fs-xs">Batch / Subject</th>
                          <th class="py-3 fw-semibold text-body-secondary text-uppercase fs-xs">Chapter / Topic</th>
                          <th class="py-3 fw-semibold text-body-secondary text-uppercase fs-xs text-center">Quality</th>
                          <th class="py-3 fw-semibold text-body-secondary text-uppercase fs-xs">Date</th>
                          <th class="pe-4 py-3 fw-semibold text-body-secondary text-uppercase fs-xs">Action</th>
                        </tr>
                        </thead>
                        <tbody id="recordsTableBody">
                        <?php foreach ($myRecords as $record):
                          $displayBatch   = htmlspecialchars(string: dcrFormatBatchLabel(code: $record['batch_code']), flags: ENT_QUOTES, encoding: 'UTF-8');
                          $displaySubject = htmlspecialchars(string: $record['subject'],     flags: ENT_QUOTES, encoding: 'UTF-8');
                          $displayChapter = htmlspecialchars(string: $record['chapter'],     flags: ENT_QUOTES, encoding: 'UTF-8');
                          $displayTopic   = htmlspecialchars(string: $record['topic'],       flags: ENT_QUOTES, encoding: 'UTF-8');
                          $displayDesc    = htmlspecialchars(string: $record['description'] ?? '', flags: ENT_QUOTES, encoding: 'UTF-8');
                          $displayDate    = date(format: 'd M Y, h:i A', timestamp: strtotime(datetime: $record['record_timestamp']));
                          $score          = dcrGenuinenessScore(wordCount: (int)$record['word_count']);
                          $recordId       = (int)$record['record_id'];
                          ?>
                          <tr data-search-chapter="<?php echo strtolower(string: $displayChapter); ?>"
                              data-search-topic="<?php echo strtolower(string: $displayTopic); ?>"
                              data-search-batch="<?php echo strtolower(string: $displayBatch); ?>"
                              data-batch-code="<?php echo htmlspecialchars(string: $record['batch_code'], flags: ENT_QUOTES, encoding: 'UTF-8'); ?>">
                            <td class="ps-4 py-3">
                              <div class="fw-semibold lh-sm"><?php echo $displayBatch; ?></div>
                              <div class="text-body-secondary fs-xs"><?php echo $displaySubject; ?></div>
                            </td>
                            <td class="py-3">
                              <div class="fw-semibold lh-sm"><?php echo $displayChapter; ?></div>
                              <div class="text-body-secondary fs-xs"><?php echo $displayTopic; ?></div>
                            </td>
                            <td class="py-3 text-center">
                              <span class="badge rounded-pill px-3 <?php echo $score['class']; ?>">
                                <?php echo $score['label']; ?>
                              </span>
                            </td>
                            <td class="py-3">
                              <div class="fs-sm"><?php echo $displayDate; ?></div>
                              <div class="text-body-tertiary fs-xs"><?php echo (int)$record['word_count']; ?> words</div>
                            </td>
                            <td class="pe-4 py-3">
                              <div class="d-flex gap-2">
                                <?php if (!empty($displayDesc)): ?>
                                  <button type="button"
                                          class="btn btn-sm btn-outline-secondary px-2"
                                          onclick="openDescModal('<?php echo addslashes(string: $displayDesc); ?>', '<?php echo $displayChapter; ?>', '<?php echo $displayTopic; ?>')"
                                          title="View description">
                                    <span class="material-symbols-outlined" style="font-size:.95rem;vertical-align:middle;">visibility</span>
                                  </button>
                                <?php endif; ?>
                                <button type="button"
                                        class="btn btn-sm btn-outline-danger px-2"
                                        onclick="openDeleteModal(<?php echo $recordId; ?>, '<?php echo $displayChapter; ?>')"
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

                <div class="card border shadow-lg">
                  <div class="card-header py-3">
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

                      <!-- Batch + Subject Pair -->
                      <div>
                        <label class="form-label fw-semibold fs-sm mb-1" for="pair_select">Batch & Subject</label>
                        <select class="form-select" id="pair_select" required>
                          <option value="">Select batch and subject…</option>
                          <?php foreach ($assignedPairs as $pair): ?>
                            <option value="<?php echo htmlspecialchars(string: $pair['batch'], flags: ENT_QUOTES, encoding: 'UTF-8'); ?>||<?php echo htmlspecialchars(string: $pair['subject'], flags: ENT_QUOTES, encoding: 'UTF-8'); ?>">
                              <?php echo htmlspecialchars(string: dcrFormatBatchLabel(code: $pair['batch']), flags: ENT_QUOTES, encoding: 'UTF-8'); ?>
                              — <?php echo htmlspecialchars(string: $pair['subject'], flags: ENT_QUOTES, encoding: 'UTF-8'); ?>
                            </option>
                          <?php endforeach; ?>
                        </select>
                        <!-- Hidden fields populated by JS on pair change -->
                        <input type="hidden" name="batch_code" id="batch_code_input">
                        <input type="hidden" name="subject"    id="subject_input">
                      </div>

                      <!-- Chapter (datalist — allows new entries) -->
                      <div>
                        <label class="form-label fw-semibold fs-sm mb-1" for="chapter_input">Chapter</label>
                        <input class="form-control"
                               type="text"
                               id="chapter_input"
                               name="chapter"
                               list="chapter_datalist"
                               placeholder="Enter or select chapter…"
                               autocomplete="off"
                               required />
                        <datalist id="chapter_datalist"></datalist>
                        <div class="form-text">Start typing — recent chapters will appear.</div>
                      </div>

                      <!-- Topic (datalist — depends on chapter) -->
                      <div>
                        <label class="form-label fw-semibold fs-sm mb-1" for="topic_input">Topic</label>
                        <input class="form-control"
                               type="text"
                               id="topic_input"
                               name="topic"
                               list="topic_datalist"
                               placeholder="Enter or select topic…"
                               autocomplete="off"
                               required />
                        <datalist id="topic_datalist"></datalist>
                        <div class="form-text">Topics from the same chapter will appear after you fill in Chapter.</div>
                      </div>

                      <!-- Description -->
                      <div>
                        <label class="form-label fw-semibold fs-sm mb-1" for="description_input">
                          Class Description
                          <span class="text-body-tertiary fw-normal">(optional)</span>
                        </label>
                        <textarea class="form-control"
                                  id="description_input"
                                  name="description"
                                  rows="4"
                                  maxlength="3000"
                                  placeholder="Briefly describe what was covered, key points discussed, homework assigned…"></textarea>
                        <div class="d-flex justify-content-between mt-1">
                          <div class="form-text">Detailed descriptions improve your quality score.</div>
                          <small class="text-body-tertiary" id="wordCounter">0 words</small>
                        </div>
                      </div>

                    <?php endif; ?>

                  </div>
                </div>

                <?php if (!empty($assignedPairs)): ?>
                  <input type="hidden" name="csrf_token" value="<?php echo $csrfTokenValue; ?>">
                  <button class="btn btn-primary rounded-pill w-100" name="submitClassRecord" type="submit">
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

<?php elseif ($isAdmin): // ══════════════════════════════════════════════════════
  // ADMIN VIEW
  // ══════════════════════════════════════════════════════
  ?>
  <section class="flex-grow-1 justify-content-start">
    <div class="container-xxl d-flex flex-column">
      <div class="row gx-0 align-items-start justify-content-center">
        <div class="col-12 px-8 py-8">

          <!-- Header -->
          <div class="row mb-5">
            <div class="col-12">
              <h2 class="fw-bold mb-1">Class Records Dashboard</h2>
              <p class="text-body-secondary mb-0">Monitor class activity and entry quality across all faculty members.</p>
            </div>
          </div>

          <!-- Admin Stat Cards -->
          <div class="row g-4 mb-6">
            <?php
            $adminStatCards = [
              ['icon' => 'class',         'label' => 'Total Classes Logged', 'value' => number_format(num: $adminStats['total_classes'])],
              ['icon' => 'person',        'label' => 'Active Faculty',        'value' => $adminStats['active_faculty']],
              ['icon' => 'groups',        'label' => 'Batches Covered',       'value' => $adminStats['batches_covered']],
              ['icon' => 'spellcheck',    'label' => 'Avg. Word Count',       'value' => $adminStats['avg_word_count']],
            ];
            foreach ($adminStatCards as $card):
              ?>
              <div class="col-6 col-md-3">
                <div class="card border shadow-sm h-100">
                  <div class="card-body d-flex align-items-center gap-3 px-4 py-4">
                    <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center"
                         style="width:44px;height:44px;flex-shrink:0;">
                      <span class="material-symbols-outlined" style="font-size:1.25rem;"><?php echo $card['icon']; ?></span>
                    </div>
                    <div>
                      <div class="fs-4 fw-bold lh-sm"><?php echo $card['value']; ?></div>
                      <div class="text-body-secondary fs-xs"><?php echo $card['label']; ?></div>
                    </div>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>

          <!-- Charts Row 1: Faculty Bar + Batch Donut -->
          <div class="row g-4 mb-4">
            <div class="col-12 col-lg-7">
              <div class="card border shadow-sm h-100">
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
            <div class="col-12 col-lg-5">
              <div class="card border shadow-sm h-100">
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
          </div>

          <!-- Charts Row 2: Timeline + Quality -->
          <div class="row g-4 mb-6">
            <div class="col-12 col-lg-8">
              <div class="card border shadow-sm h-100">
                <div class="card-header py-3">
                  <h5 class="mb-0 fw-semibold">Class Activity — Last 30 Days</h5>
                  <small class="text-body-secondary">Number of entries submitted per day</small>
                </div>
                <div class="card-body px-4 py-4" style="min-height:230px;">
                  <canvas id="chartTimeline"></canvas>
                </div>
              </div>
            </div>
            <div class="col-12 col-lg-4">
              <div class="card border shadow-sm h-100">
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

          <!-- Full Records Table -->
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
                    <?php echo count(value: $allRecords); ?> <?php echo count(value: $allRecords) === 1 ? 'Entry' : 'Entries'; ?>
                  </span>
                  </div>

                  <?php if (!empty($allRecords)): ?>
                    <div class="d-flex gap-2 flex-wrap">
                      <div class="flex-grow-1 position-relative">
                      <span class="material-symbols-outlined position-absolute text-body-tertiary"
                            style="top:50%;left:.75rem;transform:translateY(-50%);font-size:1rem;pointer-events:none;">search</span>
                        <label for="adminSearchInput">
                          <input type="search"
                                 id="adminSearchInput"
                                 class="form-control ps-5 form-control-sm"
                                 placeholder="Search faculty, batch, chapter, topic…"
                                 autocomplete="off" />
                        </label>
                      </div>
                      <label for="adminFacultyFilter">
                        <select id="adminFacultyFilter" class="form-select form-select-sm" style="max-width:200px;">
                          <option value="">All Faculty</option>
                          <?php foreach (array_unique(array: array_column(array: $allRecords, column_key: 'faculty_usercode')) as $uc): ?>
                            <option value="<?php echo htmlspecialchars(string: $uc, flags: ENT_QUOTES, encoding: 'UTF-8'); ?>">
                              <?php echo htmlspecialchars(string: $facultyNameMap[$uc] ?? $uc, flags: ENT_QUOTES, encoding: 'UTF-8'); ?>
                            </option>
                          <?php endforeach; ?>
                        </select>
                      </label>
                      <label for="adminQualityFilter">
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
                      <table class="table table-hover align-middle mb-0" id="adminRecordsTable">
                        <thead class="table-light">
                        <tr>
                          <th class="ps-4 py-3 fw-semibold text-body-secondary text-uppercase fs-xs">Faculty</th>
                          <th class="py-3 fw-semibold text-body-secondary text-uppercase fs-xs">Batch / Subject</th>
                          <th class="py-3 fw-semibold text-body-secondary text-uppercase fs-xs">Chapter / Topic</th>
                          <th class="py-3 fw-semibold text-body-secondary text-uppercase fs-xs">Description</th>
                          <th class="py-3 fw-semibold text-body-secondary text-uppercase fs-xs text-center">Quality</th>
                          <th class="py-3 fw-semibold text-body-secondary text-uppercase fs-xs">Timestamp</th>
                          <th class="pe-4 py-3 fw-semibold text-body-secondary text-uppercase fs-xs">Action</th>
                        </tr>
                        </thead>
                        <tbody id="adminRecordsTableBody">
                        <?php foreach ($allRecords as $record):
                          $displayFacultyName = htmlspecialchars(string: $record['faculty_name'],       flags: ENT_QUOTES, encoding: 'UTF-8');
                          $displayFacultyUc   = htmlspecialchars(string: $record['faculty_usercode'],   flags: ENT_QUOTES, encoding: 'UTF-8');
                          $displayBatch       = htmlspecialchars(string: dcrFormatBatchLabel(code: $record['batch_code']), flags: ENT_QUOTES, encoding: 'UTF-8');
                          $displaySubject     = htmlspecialchars(string: $record['subject'],            flags: ENT_QUOTES, encoding: 'UTF-8');
                          $displayChapter     = htmlspecialchars(string: $record['chapter'],            flags: ENT_QUOTES, encoding: 'UTF-8');
                          $displayTopic       = htmlspecialchars(string: $record['topic'],              flags: ENT_QUOTES, encoding: 'UTF-8');
                          $displayDesc        = htmlspecialchars(string: $record['description'] ?? '',  flags: ENT_QUOTES, encoding: 'UTF-8');
                          $displayTs          = date(format: 'd M Y, h:i A', timestamp: strtotime(datetime: $record['record_timestamp']));
                          $score              = dcrGenuinenessScore(wordCount: (int)$record['word_count']);
                          $recordId           = (int)$record['record_id'];
                          ?>
                          <tr data-search-faculty="<?php echo strtolower(string: $displayFacultyName); ?>"
                              data-search-chapter="<?php echo strtolower(string: $displayChapter); ?>"
                              data-search-topic="<?php echo strtolower(string: $displayTopic); ?>"
                              data-search-batch="<?php echo strtolower(string: $displayBatch); ?>"
                              data-faculty-uc="<?php echo $displayFacultyUc; ?>"
                              data-quality="<?php echo $score['label']; ?>">
                            <td class="ps-4 py-3">
                              <div class="d-flex align-items-center gap-2">
                                <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center fw-bold"
                                     style="width:34px;height:34px;font-size:.8rem;flex-shrink:0;">
                                  <?php echo strtoupper(string: substr(string: $record['faculty_name'] ?? '?', offset: 0, length: 1)); ?>
                                </div>
                                <div>
                                  <div class="fw-semibold lh-sm fs-sm"><?php echo $displayFacultyName; ?></div>
                                  <code class="fs-xs text-body-tertiary"><?php echo $displayFacultyUc; ?></code>
                                </div>
                              </div>
                            </td>
                            <td class="py-3">
                              <div class="fw-semibold lh-sm fs-sm"><?php echo $displayBatch; ?></div>
                              <div class="text-body-secondary fs-xs"><?php echo $displaySubject; ?></div>
                            </td>
                            <td class="py-3">
                              <div class="fw-semibold lh-sm fs-sm"><?php echo $displayChapter; ?></div>
                              <div class="text-body-secondary fs-xs"><?php echo $displayTopic; ?></div>
                            </td>
                            <td class="py-3" style="max-width:200px;">
                              <?php if (!empty($displayDesc)): ?>
                                <p class="mb-0 fs-xs text-body-secondary text-truncate" style="max-width:200px;"
                                   title="<?php echo $displayDesc; ?>">
                                  <?php echo $displayDesc; ?>
                                </p>
                                <button type="button"
                                        class="btn btn-link btn-sm p-0 fs-xs"
                                        onclick="openDescModal('<?php echo addslashes(string: $displayDesc); ?>', '<?php echo $displayChapter; ?>', '<?php echo $displayTopic; ?>')">
                                  View full
                                </button>
                              <?php else: ?>
                                <span class="text-body-tertiary fst-italic fs-xs">—</span>
                              <?php endif; ?>
                            </td>
                            <td class="py-3 text-center">
                              <span class="badge rounded-pill px-3 <?php echo $score['class']; ?>">
                                <?php echo $score['label']; ?>
                              </span>
                              <div class="text-body-tertiary fs-xs mt-1"><?php echo (int)$record['word_count']; ?> words</div>
                            </td>
                            <td class="py-3">
                              <div class="fs-xs"><?php echo $displayTs; ?></div>
                            </td>
                            <td class="pe-4 py-3">
                              <button type="button"
                                      class="btn btn-sm btn-outline-danger px-2"
                                      onclick="openDeleteModal(<?php echo $recordId; ?>, '<?php echo $displayChapter; ?>')"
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

        </div>
      </div>
    </div>
  </section>
<?php endif; // end role branching ?>


  <!-- Description View Dialog (shared, faculty + admin) -->
  <dialog class="ci-dialog" id="descViewDialog" aria-labelledby="descViewTitle">
    <div class="ci-dialog__header">
      <div>
        <h5 class="fw-semibold mb-0" id="descViewTitle">Class Description</h5>
        <small class="text-body-secondary" id="descViewSubtitle"></small>
      </div>
      <button type="button" class="ci-dialog__close" onclick="closeDialog('descViewDialog')" aria-label="Close"></button>
    </div>
    <div class="ci-dialog__body">
      <p class="mb-0" id="descViewBody" style="white-space:pre-wrap;line-height:1.7;"></p>
    </div>
    <div class="ci-dialog__footer">
      <button type="button" class="btn btn-outline-secondary rounded-pill px-4" onclick="closeDialog('descViewDialog')">Close</button>
    </div>
  </dialog>

  <!-- Delete Confirm Dialog (shared) -->
  <dialog class="ci-dialog ci-dialog--sm" id="deleteRecordDialog" aria-labelledby="deleteRecordTitle">
    <form method="POST" action="./">
      <div class="ci-dialog__header">
        <h5 class="fw-semibold mb-0" id="deleteRecordTitle">Delete Record</h5>
        <button type="button" class="ci-dialog__close" onclick="closeDialog('deleteRecordDialog')" aria-label="Close"></button>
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
        <button type="button" class="btn btn-outline-secondary rounded-pill px-4" onclick="closeDialog('deleteRecordDialog')">Cancel</button>
        <input type="hidden" name="csrf_token" value="<?php echo $csrfTokenValue; ?>">
        <button type="submit" name="deleteClassRecord" class="btn btn-danger rounded-pill px-4">Delete</button>
      </div>
    </form>
  </dialog>

  <script src="/library/js/chart.js" type="text/javascript"></script>
  <script type="text/javascript" src="../library/js/utils.js"></script>

  <script type="text/javascript">
    // ── Shared ────────────────────────────────────────────────────────────────────

    function openDescModal(desc, chapter, topic) {
      document.getElementById('descViewTitle').textContent  = chapter;
      document.getElementById('descViewSubtitle').textContent = topic;
      document.getElementById('descViewBody').textContent   = desc;
      openDialog('descViewDialog');
    }

    function openDeleteModal(id, chapter) {
      document.getElementById('deleteRecordIdInput').value          = id;
      document.getElementById('deleteRecordChapterDisplay').textContent = chapter + '?';
      openDialog('deleteRecordDialog');
    }

    <?php if ($isFaculty): ?>
    // ── Faculty: AJAX for chapter/topic datalists ─────────────────────────────────

    const batchInput   = document.getElementById('batch_code_input');
    const subjectInput = document.getElementById('subject_input');
    const pairSelect   = document.getElementById('pair_select');
    const chapterInput = document.getElementById('chapter_input');
    const topicInput   = document.getElementById('topic_input');
    const chapterList  = document.getElementById('chapter_datalist');
    const topicList    = document.getElementById('topic_datalist');

    function populateDatalist(datalist, items) {
      datalist.innerHTML = '';
      items.forEach(item => {
        const opt = document.createElement('option');
        opt.value = item;
        datalist.appendChild(opt);
      });
    }

    async function fetchChapters(batchCode, subject) {
      if (!batchCode || !subject) return;
      try {
        const params = new URLSearchParams({ batch_code: batchCode, subject });
        const res    = await fetch(`./ajax/getChapters.php?${params}`);
        if (res.ok) populateDatalist(chapterList, await res.json());
      } catch {}
    }

    async function fetchTopics(batchCode, subject, chapter) {
      if (!batchCode || !subject || !chapter) return;
      try {
        const params = new URLSearchParams({ batch_code: batchCode, subject, chapter });
        const res    = await fetch(`./ajax/getTopics.php?${params}`);
        if (res.ok) populateDatalist(topicList, await res.json());
      } catch {}
    }

    pairSelect.addEventListener('change', () => {
      const [batch, subject] = pairSelect.value.split('||');
      batchInput.value   = batch   || '';
      subjectInput.value = subject || '';
      chapterInput.value = '';
      topicInput.value   = '';
      chapterList.innerHTML = '';
      topicList.innerHTML   = '';
      if (batch && subject) fetchChapters(batch, subject);
    });

    chapterInput.addEventListener('change', () => {
      const [batch, subject] = pairSelect.value.split('||');
      topicInput.value = '';
      topicList.innerHTML = '';
      if (chapterInput.value.trim()) fetchTopics(batch, subject, chapterInput.value.trim());
    });

    // Word counter for description textarea
    const descTextarea  = document.getElementById('description_input');
    const wordCounter   = document.getElementById('wordCounter');
    descTextarea.addEventListener('input', () => {
      const words = descTextarea.value.trim() ? descTextarea.value.trim().split(/\s+/).length : 0;
      wordCounter.textContent = `${words} word${words !== 1 ? 's' : ''}`;
    });

    // Faculty table: live search + batch filter
    (function initFacultyFilter() {
      const searchInput  = document.getElementById('recordSearchInput');
      const batchFilter  = document.getElementById('recordBatchFilter');
      const tableBody    = document.getElementById('recordsTableBody');
      const noResults    = document.getElementById('noRecordResults');
      const badge        = document.getElementById('recordCountBadge');
      if (!tableBody) return;

      const total = tableBody ? tableBody.querySelectorAll('tr').length : 0;

      function applyFilters() {
        const query   = (searchInput?.value || '').toLowerCase();
        const batchVal = batchFilter?.value || '';
        const rows    = tableBody.querySelectorAll('tr');
        let visible   = 0;

        rows.forEach(row => {
          const matchSearch = !query ||
            (row.dataset.searchChapter || '').includes(query) ||
            (row.dataset.searchTopic   || '').includes(query) ||
            (row.dataset.searchBatch   || '').includes(query);
          const matchBatch  = !batchVal || row.dataset.batchCode === batchVal;
          const show        = matchSearch && matchBatch;
          row.classList.toggle('d-none', !show);
          if (show) visible++;
        });

        noResults?.classList.toggle('d-none', visible > 0);
        if (badge) badge.textContent = `${visible} ${visible === 1 ? 'Entry' : 'Entries'}`;
      }

      searchInput?.addEventListener('input', applyFilters);
      batchFilter?.addEventListener('change', applyFilters);
    })();

    <?php elseif ($isAdmin): ?>
    // ── Admin: Charts ─────────────────────────────────────────────────────────────

    const chartDefaults = {
      font: { family: "'Inter', sans-serif", size: 12 },
      color: '#6c757d',
    };
    Chart.defaults.font = chartDefaults.font;
    Chart.defaults.color = chartDefaults.color;

    const palette = [
      '#0d6efd','#198754','#ffc107','#dc3545','#0dcaf0',
      '#6f42c1','#fd7e14','#20c997','#6610f2','#d63384',
    ];

    // ── Bar: Classes per Faculty ──
    <?php if (!empty($chartFaculty)): ?>
    new Chart(document.getElementById('chartFacultyBar'), {
      type: 'bar',
      data: {
        labels: <?php echo json_encode(value: array_keys(array: $chartFaculty)); ?>,
        datasets: [{
          label: 'Classes',
          data:  <?php echo json_encode(value: array_values(array: $chartFaculty)); ?>,
          backgroundColor: palette[0] + '33',
          borderColor:     palette[0],
          borderWidth: 2,
          borderRadius: 6,
        }]
      },
      options: {
        indexAxis: 'y',
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
          x: { beginAtZero: true, ticks: { stepSize: 1 }, grid: { color: '#f1f3f5' } },
          y: { grid: { display: false } },
        }
      }
    });
    <?php endif; ?>

    // ── Donut: Classes per Batch ──
    <?php if (!empty($chartBatch)): ?>
    new Chart(document.getElementById('chartBatchDonut'), {
      type: 'doughnut',
      data: {
        labels: <?php echo json_encode(value: array_keys(array: $chartBatch)); ?>,
        datasets: [{
          data:            <?php echo json_encode(value: array_values(array: $chartBatch)); ?>,
          backgroundColor: palette.map(c => c + 'cc'),
          borderColor:     palette,
          borderWidth: 2,
        }]
      },
      options: {
        responsive: true,
        cutout: '65%',
        plugins: {
          legend: { position: 'bottom', labels: { boxWidth: 12, padding: 16 } }
        }
      }
    });
    <?php endif; ?>

    // ── Line: Timeline ──
    new Chart(document.getElementById('chartTimeline'), {
      type: 'line',
      data: {
        labels: <?php echo json_encode(value: array_keys(array: $chartTimeline)); ?>,
        datasets: [{
          label: 'Classes Logged',
          data:  <?php echo json_encode(value: array_values(array: $chartTimeline)); ?>,
          borderColor:     palette[0],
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
        plugins: { legend: { display: false } },
        scales: {
          x: {
            grid: { display: false },
            ticks: {
              maxTicksLimit: 7,
              callback: function(val, idx) {
                return this.getLabelForValue(val).slice(5); // show MM-DD
              }
            }
          },
          y: { beginAtZero: true, ticks: { stepSize: 1 }, grid: { color: '#f1f3f5' } }
        }
      }
    });

    // ── Bar: Quality Distribution ──
    <?php if ($adminStats['total_classes'] > 0): ?>
    new Chart(document.getElementById('chartQuality'), {
      type: 'bar',
      data: {
        labels: <?php echo json_encode(value: array_keys(array: $chartQuality)); ?>,
        datasets: [{
          label: 'Entries',
          data:  <?php echo json_encode(value: array_values(array: $chartQuality)); ?>,
          backgroundColor: [
            palette[3] + 'cc',   // <10   — danger
            palette[2] + 'cc',   // 10-29 — warning
            palette[0] + 'cc',   // 30-59 — primary
            palette[1] + 'cc',   // 60-99 — success
            palette[1],          // 100+  — success solid
          ],
          borderRadius: 6,
        }]
      },
      options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
          x: { grid: { display: false } },
          y: { beginAtZero: true, ticks: { stepSize: 1 }, grid: { color: '#f1f3f5' } }
        }
      }
    });
    <?php endif; ?>

    // ── Admin table: multi-filter ──
    (function initAdminFilter() {
      const searchInput   = document.getElementById('adminSearchInput');
      const facultyFilter = document.getElementById('adminFacultyFilter');
      const qualityFilter = document.getElementById('adminQualityFilter');
      const tableBody     = document.getElementById('adminRecordsTableBody');
      const noResults     = document.getElementById('adminNoResults');
      const badge         = document.getElementById('adminRecordCountBadge');
      if (!tableBody) return;

      function applyFilters() {
        const query    = (searchInput?.value   || '').toLowerCase();
        const faculty  = facultyFilter?.value  || '';
        const quality  = qualityFilter?.value  || '';
        const rows     = tableBody.querySelectorAll('tr');
        let visible    = 0;

        rows.forEach(row => {
          const matchSearch = !query ||
            (row.dataset.searchFaculty  || '').includes(query) ||
            (row.dataset.searchChapter  || '').includes(query) ||
            (row.dataset.searchTopic    || '').includes(query) ||
            (row.dataset.searchBatch    || '').includes(query);
          const matchFaculty = !faculty || row.dataset.facultyUc === faculty;
          const matchQuality = !quality || row.dataset.quality   === quality;
          const show = matchSearch && matchFaculty && matchQuality;
          row.classList.toggle('d-none', !show);
          if (show) visible++;
        });

        noResults?.classList.toggle('d-none', visible > 0);
        if (badge) badge.textContent = `${visible} ${visible === 1 ? 'Entry' : 'Entries'}`;
      }

      searchInput?.addEventListener('input',  applyFilters);
      facultyFilter?.addEventListener('change', applyFilters);
      qualityFilter?.addEventListener('change', applyFilters);
    })();

    <?php endif; ?>
  </script>

<?php require_once __DIR__ . '/../components/accounts/footer.php'; ?>