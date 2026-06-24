<?php
  require __DIR__ . '/../bootstrap.php';

  $bootstrapData = bootstrapAccounts(options: ['require_login' => true, 'required_roles' => ['faculty', 'admin']]);

  extract(array: $bootstrapData);

  switch (getUserRoleUsingUsercode($_SESSION['usercode'])) {
    case 'faculty':
      $isFaculty = true;
      $isAdmin = false;
      break;
    case 'admin':
      $isFaculty = false;
      $isAdmin = true;
      break;
  }
  $currentUsercode = $_SESSION['usercode'];
  $isFaculty = str_starts_with(haystack: $currentUsercode, needle: 'CI-FC');
  $isAdmin = str_starts_with(haystack: $currentUsercode, needle: 'CI-AD');
?>

<?php // Daily Class Records: Shared Helpers
  function dcrFormatBatchLabel(string $code): string {
    [$grade, $board, $stream] = array_pad(array: explode(separator: '-', string: $code, limit: 3), length: 3, value: 'NULL');
    $roman = ['5' => 'V', '6' => 'VI', '7' => 'VII', '8' => 'VIII', '9' => 'IX', '10' => 'X', '11' => 'XI', '12' => 'XII'];
    $g = $roman[$grade] ?? $grade;
    $s = ($stream && $stream !== 'NULL') ? ' (' . ucfirst(string: strtolower(string: $stream)) . ')' : '';
    return "$g $board$s";
  }

  function dcrBuildValidPairs(array $raw, array $activeBatches, array $activeSubjects): array {
    $valid = [];
    $seen = [];
    foreach ($raw as $pair) {
      $b = htmlspecialchars(string: $pair['batch'] ?? '', flags: ENT_QUOTES, encoding: 'UTF-8');
      $s = htmlspecialchars(string: $pair['subject'] ?? '', flags: ENT_QUOTES, encoding: 'UTF-8');
      $k = "$b|$s";
      if (in_array(needle: $b, haystack: $activeBatches, strict: true) && in_array(needle: $s, haystack: $activeSubjects, strict: true) && !isset($seen[$k])) {
        $seen[$k] = true;
        $valid[] = ['batch' => $b, 'subject' => $s];
      }
    }
    return $valid;
  }

  function dcrGenuinenessScore(int $wordCount): array {
    if ($wordCount >= 60) {
      return ['label' => 'Detailed', 'class' => 'bg-success-subtle text-success'];
    }
    if ($wordCount >= 25) {
      return ['label' => 'Good', 'class' => 'bg-primary-subtle text-primary'];
    }
    if ($wordCount >= 10) {
      return ['label' => 'Brief', 'class' => 'bg-secondary-subtle text-dark'];
    }
    return ['label' => 'Very Low', 'class' => 'bg-danger-subtle text-danger'];
  }

?>

<?php // Faculty Valid Pairs Builder: Batch + Subject
  $activeBatchesRaw = retrieveActiveBatchlist(db: $db2);
  $activeBatches = json_decode(json: $activeBatchesRaw['value'] ?? '[]', associative: true) ?: [];

  $activeSubjectsRaw = retrieveActiveSubjectlist(db: $db2);
  $activeSubjects = json_decode(json: $activeSubjectsRaw['value'] ?? '[]', associative: true) ?: [];

  // Faculty Assigned Pairs (For Form Rendering + Submission Validation)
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
    }
    catch (PDOException) {
      $assignedPairs = [];
    }
  }
?>

<?php // Daily Class Records: Adding Records by Faculty
  if (isset($_POST['submitClassRecord']) && $isFaculty) {
    $csrfToken = escapeOutput(value: $_POST['csrf_token']) ?? null;

    if (validateCsrfToken(token: $csrfToken)) {
      unsetCsrfToken();

      $submittedBatch = escapeOutput(value: $_POST['batch_code'] ?? '') ?? '';
      $submittedSubject = escapeOutput(value: $_POST['subject'] ?? '') ?? '';
      $chapter = escapeOutput(value: $_POST['chapter'] ?? '') ?? '';
      $topic = escapeOutput(value: $_POST['topic'] ?? '') ?? '';
      $description = escapeOutput(value: $_POST['description'] ?? '') ?? '';

      $pairValid = false;
      foreach ($assignedPairs as $pair) {
        if ($pair['batch'] === $submittedBatch && $pair['subject'] === $submittedSubject) {
          $pairValid = true;
          break;
        }
      }

      if (!$pairValid) {
        setToast(message: 'Invalid batch-subject pair. Submit only for your assigned batches.', type: 'danger');
      }
      elseif (strlen(string: trim(string: $chapter)) < 2) {
        setToast(message: 'Chapter name must be at least 2 characters.', type: 'danger');
      }
      elseif (strlen(string: trim(string: $topic)) < 2) {
        setToast(message: 'Topic name must be at least 2 characters.', type: 'danger');
      }
      else {
        $wordCount = $description ? str_word_count(string: trim(string: $description)) : 0;
        $descValue = trim(string: $description) ?: null;

        $currentAttemptForInsertingClassRecord = 0;
        $maxAttemptsForInsertingClassRecord = 3;
        while ($currentAttemptForInsertingClassRecord < $maxAttemptsForInsertingClassRecord) {
          try {
            $STMT_insertClassRecord = 'INSERT INTO class_records (faculty_usercode, batch_code, subject, chapter, topic, description, word_count)
                                       VALUES (:uc, :batch, :subj, :chap, :topic, :desc, :wc)';
            $insertClassRecord = $db2->prepare(query: $STMT_insertClassRecord);
            $insertClassRecord->bindValue(param: ':uc', value: $currentUsercode);
            $insertClassRecord->bindValue(param: ':batch', value: $submittedBatch);
            $insertClassRecord->bindValue(param: ':subj', value: $submittedSubject);
            $insertClassRecord->bindValue(param: ':chap', value: $chapter);
            $insertClassRecord->bindValue(param: ':topic', value: $topic);
            $insertClassRecord->bindValue(param: ':desc', value: $descValue, type: $descValue ? PDO::PARAM_STR : PDO::PARAM_NULL);
            $insertClassRecord->bindValue(param: ':wc', value: $wordCount, type: PDO::PARAM_INT);

            if ($insertClassRecord->execute()) {
              setToast(message: 'Class record submitted successfully.', type: 'success');
              break;
            }
          }
          catch (PDOException $ex) {
            if (!isRetryablePdoException(ex: $ex)) {
              setToast(message: 'Error saving record. Contact Admin.', type: 'danger');
              logAppError(db: $db2, usercode: $currentUsercode, url: getCurrentURL(), type: 'DATABASE', desc: 'Error inserting class_record: ' . $ex->getMessage());
              break;
            }
          }
          $currentAttemptForInsertingClassRecord++;
          sleep(seconds: 3);
        }
        if ($currentAttemptForInsertingClassRecord >= $maxAttemptsForInsertingClassRecord) {
          setToast(message: 'Failed to save record after multiple attempts. Try again later.', type: 'danger');
        }
      }
    }
    else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
  }
?>

<?php // Daily Class Records: Delete Records by Admin + Faculty
  if (isset($_POST['deleteClassRecord'])) {
    $csrfToken = escapeOutput(value: $_POST['csrf_token']) ?? null;

    if (validateCsrfToken(token: $csrfToken)) {
      unsetCsrfToken();

      $deleteId = (int)(escapeOutput(value: $_POST['record_id']) ?? 0);

      if ($deleteId <= 0) {
        setToast(message: 'Invalid record ID.', type: 'danger');
      }
      else {
        # Faculty Members are scoped to delete their own records.
        # Admin Members have unrestricted access.
        $STMT_deleteClassRecords = $isAdmin ? 'DELETE FROM class_records WHERE record_id = :id LIMIT 1' : 'DELETE FROM class_records WHERE record_id = :id AND faculty_usercode = :uc LIMIT 1';

        $currentAttemptForDeletingClassRecord = 0;
        $maxAttemptsForDeletingClassRecord = 3;
        while ($currentAttemptForDeletingClassRecord < $maxAttemptsForDeletingClassRecord) {
          try {
            $deleteClassRecord = $db2->prepare(query: $STMT_deleteClassRecords);
            $deleteClassRecord->bindValue(param: ':id', value: $deleteId, type: PDO::PARAM_INT);
            if ($isFaculty) {
              $deleteClassRecord->bindValue(param: ':uc', value: $currentUsercode);
            }
            $deleteClassRecord->execute();

            if ($deleteClassRecord->rowCount() > 0) {
              setToast(message: 'Record deleted successfully.', type: 'success');
            }
            else {
              setToast(message: 'Record not found or permission denied.', type: 'danger');
            }
            break;
          }
          catch (PDOException $ex) {
            if (!isRetryablePdoException(ex: $ex)) {
              setToast(message: 'Error deleting record. Contact Admin.', type: 'danger');
              logAppError(db: $db2, usercode: $currentUsercode, url: getCurrentURL(), type: 'DATABASE', desc: 'Error deleting class_record: ' . $ex->getMessage());
              break;
            }
          }
          $currentAttemptForDeletingClassRecord++;
          sleep(seconds: 3);
        }
        if ($currentAttemptForDeletingClassRecord >= $maxAttemptsForDeletingClassRecord) {
          setToast(message: 'Failed to delete record after multiple attempts.', type: 'danger');
        }
      }
    }
    else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
  }
?>

<?php // Daily Clas Records: Marking Class Records as Paid
  if (isset($_POST['markRecordsPaid']) && $isAdmin) {
    $csrfToken = escapeOutput(value: $_POST['csrf_token']) ?? null;

    if (validateCsrfToken(token: $csrfToken)) {
      unsetCsrfToken();

      $payFacUc = escapeOutput(value: $_POST['pay_faculty_uc'] ?? '') ?? '';
      $payFrom = escapeOutput(value: $_POST['pay_from'] ?? '') ?? '';
      $payTo = escapeOutput(value: $_POST['pay_to'] ?? '') ?? '';
      $payNotes = trim(string: escapeOutput(value: $_POST['pay_notes'] ?? '') ?? '');

      $dateValid = preg_match(pattern: '/^\d{4}-\d{2}-\d{2}$/', subject: $payFrom) && preg_match(pattern: '/^\d{4}-\d{2}-\d{2}$/', subject: $payTo) && $payFrom <= $payTo;

      if (empty($payFacUc) || !$dateValid) {
        setToast(message: 'Invalid faculty or date range.', type: 'danger');
      }
      else {
        $currentAttemptForFetchingClassRecords = 0;
        $maxAttemptsForFetchingClass = 3;
        while ($currentAttemptForFetchingClassRecords < $maxAttemptsForFetchingClass) {
          try {
            $fetchClassRecords = $db2->prepare(query: 'SELECT record_id FROM class_records
                      WHERE faculty_usercode = :uc
                      AND DATE(record_timestamp) 
                      BETWEEN :from AND :to
                      AND payment_ref IS NULL');
            $fetchClassRecords->bindValue(param: ':uc', value: $payFacUc);
            $fetchClassRecords->bindValue(param: ':from', value: $payFrom);
            $fetchClassRecords->bindValue(param: ':to', value: $payTo);
            $fetchClassRecords->execute();
            $fetchedClassRecords = $fetchClassRecords->fetchAll(mode: PDO::FETCH_COLUMN) ?: [];

            if (empty($fetchedClassRecords)) {
              setToast(message: 'No unpaid records found for this period.', type: 'warning');
              break;
            }

            try {
              $payReference = 'PAY' . date(format: 'ymd') . strtoupper(string: substr(string: bin2hex(string: random_bytes(length: 4)), offset: 0, length: 7));

              $placeholders = implode(separator: ',', array: array_fill(start_index: 0, count: count(value: $fetchedClassRecords), value: '?'));

              $db2->beginTransaction();

              $updateClassRecordsPaymentHistory = $db2->prepare(query: "UPDATE class_records 
                        SET payment_ref = ?
                        WHERE record_id IN ($placeholders) 
                        AND payment_ref IS NULL");
              $updateClassRecordsPaymentHistory->execute([$payReference, ...$fetchedClassRecords]);

              $insertClassRecordsPaymentHistory = $db2->prepare(query: 'INSERT INTO class_record_payments (payment_ref, faculty_usercode, paid_by_usercode, period_from, period_to, record_count, notes)
                        VALUES (?, ?, ?, ?, ?, ?, ?)');
              $insertClassRecordsPaymentHistory->execute([$payReference, $payFacUc, $currentUsercode, $payFrom, $payTo, count(value: $fetchedClassRecords), $payNotes ?: null,]);

              $db2->commit();

              setToast(message: count(value: $fetchedClassRecords) . ' record(s) marked as paid. Ref: ' . $payReference, type: 'success');
              break;
            }
            catch (Exception $ex) {
              logAppError(db: $db2, usercode: $currentUsercode, url: getCurrentURL(), type: 'SERVER', desc: 'Error generating Payment Reference Code: ' . $ex->getMessage());
            }
          }
          catch (PDOException $ex) {
            if ($db2->inTransaction()) {
              $db2->rollBack();
            }
            if (!isRetryablePdoException(ex: $ex)) {
              setToast(message: 'Error processing payment. Contact Admin.', type: 'danger');
              logAppError(db: $db2, usercode: $currentUsercode, url: getCurrentURL(), type: 'DATABASE', desc: 'Error marking paid: ' . $ex->getMessage());
              break;
            }
          }
          $currentAttemptForFetchingClassRecords++;
          sleep(seconds: 2);
        }
      }

      header(header: 'Location: ./?pay_uc=' . urlencode(string: $payFacUc) . '&pay_from=' . urlencode(string: $payFrom) . '&pay_to=' . urlencode(string: $payTo) . '#paymentSection');
      exit;
    }
    else setToast(message: 'Page Reload Activity detected.', type: 'danger');
  }
?>

<?php // Daily Class Records: Data Fetch for Faculty View
  $facultyDailyClassRecords = [];
  $facultyDCRStats = ['total_classes' => 0, 'active_batches' => 0, 'total_chapters' => 0, 'teaching_days' => 0];

  if ($isFaculty) {
    try {
      $STMT_fetchFacultyClassRecords = 'SELECT * FROM class_records
                         WHERE faculty_usercode = :uc
                         ORDER BY record_timestamp DESC
                         LIMIT 500';
      $fetchFacultyClassRecords = $db2->prepare(query: $STMT_fetchFacultyClassRecords);
      $fetchFacultyClassRecords->bindValue(param: ':uc', value: $currentUsercode);
      $fetchFacultyClassRecords->execute();
      $facultyDailyClassRecords = $fetchFacultyClassRecords->fetchAll(mode: PDO::FETCH_ASSOC) ?: [];
    }
    catch (PDOException $ex) {
      logAppError(db: $db2, usercode: $currentUsercode, url: getCurrentURL(), type: 'DATABASE', desc: 'Error fetching Faculty Class Records: ' . $ex->getMessage());
    }

    try {
      $STMT_sortFacultyClassRecords = 'SELECT COUNT(*)                        AS total_classes,
                                       COUNT(DISTINCT batch_code)             AS active_batches,
                                       COUNT(DISTINCT chapter)                AS total_chapters,
                                       COUNT(DISTINCT DATE(record_timestamp)) AS teaching_days
                                       FROM class_records
                                       WHERE faculty_usercode = :uc';
      $sortFacultyClassRecords = $db2->prepare(query: $STMT_sortFacultyClassRecords);
      $sortFacultyClassRecords->bindValue(param: ':uc', value: $currentUsercode);
      $sortFacultyClassRecords->execute();
      $facultyDCRStats = $sortFacultyClassRecords->fetch(mode: PDO::FETCH_ASSOC) ?: $facultyDCRStats;
    }
    catch (PDOException $ex) {
      logAppError(db: $db2, usercode: $currentUsercode, url: getCurrentURL(), type: 'DATABASE', desc: 'Error sorting Faculty Class Records: ' . $ex->getMessage());
    }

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
    try {
      $fetchFacultyNames = $db1->query(query: 'SELECT faculty_usercode, faculty_name FROM faculty_details');
      foreach ($fetchFacultyNames->fetchAll(mode: PDO::FETCH_ASSOC) as $row) {
        $facultyNameMap[$row['faculty_usercode']] = $row['faculty_name'];
      }
    }
    catch (PDOException $ex) {
      logAppError(db: $db2, usercode: $currentUsercode, url: getCurrentURL(), type: 'DATABASE', desc: 'Error fetching Faculty User Details: ' . $ex->getMessage());
    }

    try {
      $fetchAll = $db2->query(query: 'SELECT * FROM class_records ORDER BY record_timestamp DESC LIMIT 2000');
      $allRecords = $fetchAll->fetchAll(mode: PDO::FETCH_ASSOC) ?: [];
    }
    catch (PDOException $ex) {
      logAppError(db: $db2, usercode: $currentUsercode, url: getCurrentURL(), type: 'DATABASE', desc: 'Error fetching Class Records: ' . $ex->getMessage());
    }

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
      $paymentPreviewFaculty = escapeOutput(value: $_GET['pay_uc']) ?? '';
      $paymentPreviewFrom = escapeOutput(value: $_GET['pay_from']) ?? '';
      $paymentPreviewTo = escapeOutput(value: $_GET['pay_to']) ?? '';
      $paymentPreviewFacultyName = $facultyNameMap[$paymentPreviewFaculty] ?? $paymentPreviewFaculty;

      if ($paymentPreviewFaculty && preg_match(pattern: '/^\d{4}-\d{2}-\d{2}$/', subject: $paymentPreviewFrom) && preg_match(pattern: '/^\d{4}-\d{2}-\d{2}$/', subject: $paymentPreviewTo) && $paymentPreviewFrom <= $paymentPreviewTo) {
        try {
          $fetchPaymentPreview = $db2->prepare(query: "SELECT record_id, batch_code, subject, chapter, topic, word_count, payment_ref, DATE_FORMAT(record_timestamp, '%d %b %Y, %h:%i %p') AS ts_display
                    FROM class_records
                    WHERE faculty_usercode = :uc
                    AND DATE(record_timestamp) BETWEEN :from AND :to
                    ORDER BY record_timestamp");
          $fetchPaymentPreview->bindValue(param: ':uc', value: $paymentPreviewFaculty);
          $fetchPaymentPreview->bindValue(param: ':from', value: $paymentPreviewFrom);
          $fetchPaymentPreview->bindValue(param: ':to', value: $paymentPreviewTo);
          $fetchPaymentPreview->execute();
          $paymentPreview = $fetchPaymentPreview->fetchAll(mode: PDO::FETCH_ASSOC) ?: [];

          foreach ($paymentPreview as $rec) {
            $paymentPreviewStats['total']++;
            if ($rec['payment_ref']) {
              $paymentPreviewStats['paid']++;
            }
            else $paymentPreviewStats['unpaid']++;
          }
        }
        catch (PDOException $ex) {
          logAppError(db: $db2, usercode: $currentUsercode, url: getCurrentURL(), type: 'DATABASE', desc: 'Error fetching Payment Preview: ' . $ex->getMessage());
          setToast(message: 'Error fetching Payment Preview.', type: 'error');
        }
      }
    }
  }

  $csrfTokenValue = htmlspecialchars(string: generateCsrfToken(), flags: ENT_QUOTES, encoding: 'UTF-8');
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
              <button class="btn btn-sm btn-outline-primary flex-shrink-0" id="fChartToggleBtn"
                      onclick="toggleFacultyCharts(this)" style="margin-top:.2rem">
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
                      <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center"
                           style="width:44px;height:44px;flex-shrink:0;">
                        <span class="material-symbols-outlined" style="font-size:1.25rem;"><?php echo $card['icon']; ?></span>
                      </div>
                      <div>
                        <div class="fs-4 fw-bold lh-sm"><?php echo (int)$card['value']; ?></div>
                        <div class="text-body-secondary fs-sm"><?php echo $card['label']; ?></div>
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
                      <span class="material-symbols-outlined position-absolute text-body-tertiary"
                            style="top:50%;
                                   right: 1rem;
                                   transform:translateY(-50%);
                                   font-size:1.5rem;
                                   pointer-events:none;">search</span>
                        <label for="recordSearchInput" class="w-100">
                          <input type="search"
                                 id="recordSearchInput"
                                 class="form-control form-control-sm"
                                 placeholder="Search chapter, topic, batch…"
                                 autocomplete="off"/>
                        </label>
                      </div>
                      <label for="recordBatchFilter">
                        <select id="recordBatchFilter" class="form-select form-select-sm" style="max-width:180px;">
                          <option value="">All Batches</option>
                          <?php
                            $uniqueBatches = array_unique(array: array_column(array: $facultyDailyClassRecords, column_key: 'batch_code'));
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
                            <th class="px-0 ps-4 fw-semibold text-body-secondary text-uppercase fs-sm"
                                style="min-width: 100px;">Batch / Subject</th>
                            <th class="fw-semibold text-body-secondary text-uppercase fs-sm">Chapter / Topic / Date</th>
                            <th class="px-0 fw-semibold text-body-secondary text-uppercase fs-sm text-center"
                                style="min-width: 100px;">Quality</th>
                            <th class="px-0 pe-4 fw-semibold text-body-secondary text-uppercase fs-sm" style="min-width: 40px;"></th>
                          </tr>
                        </thead>
                        <tbody id="recordsTableBody">
                        <?php foreach ($facultyDailyClassRecords as $record):
                          $displayBatch = htmlspecialchars(string: dcrFormatBatchLabel(code: $record['batch_code']), flags: ENT_QUOTES, encoding: 'UTF-8');
                          $displaySubject = htmlspecialchars(string: $record['subject'], flags: ENT_QUOTES, encoding: 'UTF-8');
                          $displayChapter = htmlspecialchars(string: $record['chapter'], flags: ENT_QUOTES, encoding: 'UTF-8');
                          $displayTopic = htmlspecialchars(string: $record['topic'], flags: ENT_QUOTES, encoding: 'UTF-8');
                          $displayDesc = htmlspecialchars(string: $record['description'] ?? '', flags: ENT_QUOTES, encoding: 'UTF-8');
                          $displayDate = date(format: 'd M Y, h:i A', timestamp: strtotime(datetime: $record['record_timestamp']));
                          $score = dcrGenuinenessScore(wordCount: (int)$record['word_count']);
                          $recordId = (int)$record['record_id'];
                          ?>
                          <tr data-search-chapter="<?php echo strtolower(string: $displayChapter); ?>"
                              data-search-topic="<?php echo strtolower(string: $displayTopic); ?>"
                              data-search-batch="<?php echo strtolower(string: $displayBatch); ?>"
                              data-batch-code="<?php echo htmlspecialchars(string: $record['batch_code'], flags: ENT_QUOTES, encoding: 'UTF-8'); ?>">
                            <td class="px-0 ps-4 py-1">
                              <div class="fw-semibold lh-sm"><?php echo $displayBatch; ?></div>
                              <div class="text-body-secondary fs-sm"><?php echo $displaySubject; ?></div>
                            </td>
                            <td class="px-0 py-1">
                              <div class="fw-semibold lh-sm"><?php echo $displayChapter; ?></div>
                              <div class="text-body-secondary fs-sm"><?php echo $displayTopic; ?></div>
                              <div class="fs-sm"><?php echo $displayDate; ?></div>
                            </td>
                            <td class="px-0 py-1 text-center">
                              <span class="badge rounded-pill px-3 <?php echo $score['class']; ?>">
                                <?php echo $score['label']; ?>
                              </span>
                              <div class="text-body-tertiary fs-sm"><?php echo (int)$record['word_count']; ?> words</div>
                            </td>
                            <td class="px-2 py-1">
                              <div class="d-flex flex-column gap-2">
                                <?php if (!empty($displayDesc)): ?>
                                  <button type="button"
                                          class="btn btn-sm btn-secondary text-white p-0"
                                          onclick="openDescModal('<?php echo addslashes(string: $displayDesc); ?>', '<?php echo $displayChapter; ?>', '<?php echo $displayTopic; ?>')"
                                          title="View description">
                                    <span class="material-symbols-outlined" style="font-size:.95rem;vertical-align:middle;">visibility</span>
                                  </button>
                                <?php endif; ?>
                                <button type="button"
                                        class="btn btn-sm btn-danger p-0"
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
                        <div class="form-group col-12 col-sm-6 col-lg-12 mb-0">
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
                          <input type="hidden" name="subject" id="subject_input">
                        </div>

                        <!-- Chapter (datalist — allows new entries) -->
                        <div class="form-group col-12 col-sm-6 col-lg-12 mb-0">
                          <label class="form-label fw-semibold fs-sm mb-1" for="chapter_input">Chapter</label>
                          <input class="form-control"
                                 type="text"
                                 id="chapter_input"
                                 name="chapter"
                                 list="chapter_datalist"
                                 placeholder="Enter or select chapter…"
                                 autocomplete="off"
                                 required/>
                          <datalist id="chapter_datalist"></datalist>
                          <div class="form-text">Start typing — recent chapters will appear.</div>
                        </div>
                      </div>

                      <!-- Topic (datalist — depends on chapter) -->
                      <div class="form-group">
                        <label class="form-label fw-semibold fs-sm mb-1" for="topic_input">Topic</label>
                        <input class="form-control"
                               type="text"
                               id="topic_input"
                               name="topic"
                               list="topic_datalist"
                               placeholder="Enter or select topic…"
                               autocomplete="off"
                               required/>
                        <datalist id="topic_datalist"></datalist>
                        <div class="form-text">Topics from the same chapter will appear after you fill in Chapter.</div>
                      </div>

                      <!-- Description -->
                      <div class="form-group">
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
                          <div class="text-body-tertiary" id="wordCounter">0 words</div>
                        </div>
                      </div>
                    <?php endif; ?>
                  </div>
                </div>

                <?php if (!empty($assignedPairs)): ?>
                  <input type="hidden" name="csrf_token" value="<?php echo $csrfTokenValue; ?>">
                  <button class="btn btn-primary rounded-pill"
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
              <button class="btn btn-sm btn-outline-primary flex-shrink-0"
                      id="adminChartToggleBtn"
                      onclick="toggleAdminCharts(this)"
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
                      <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center"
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
                        <span class="material-symbols-outlined position-absolute text-body-tertiary"
                              style="top:50%;
                                     right: 1rem;
                                     transform:translateY(-50%);
                                     font-size:1.5rem;
                                     pointer-events:none;">
                          search
                        </span>
                        <label for="adminSearchInput" class="w-100">
                          <input type="search"
                                 id="adminSearchInput"
                                 class="form-control ps-5 form-control-sm"
                                 placeholder="Search faculty, batch, chapter, topic…"
                                 autocomplete="off"/>
                        </label>
                      </div>
                      <label for="adminFacultyFilter" class="col">
                        <select id="adminFacultyFilter" class="form-select form-select-sm" style="max-width:200px;">
                          <option value="">All Faculty</option>
                          <?php foreach (array_unique(array: array_column(array: $allRecords, column_key: 'faculty_usercode')) as $uc): ?>
                            <option value="<?php echo htmlspecialchars(string: $uc, flags: ENT_QUOTES, encoding: 'UTF-8'); ?>">
                              <?php echo htmlspecialchars(string: $facultyNameMap[$uc] ?? $uc, flags: ENT_QUOTES, encoding: 'UTF-8'); ?>
                            </option>
                          <?php endforeach; ?>
                        </select>
                      </label>
                      <label for="adminQualityFilter" class="col">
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
                          <th class="px-0 ps-4 fw-semibold text-body-secondary text-uppercase fs-sm"
                              style="min-width: 100px;">Faculty</th>
                          <th class="px-0 fw-semibold text-body-secondary text-uppercase fs-sm">Batch /Subject</th>
                          <th class="px-0 fw-semibold text-body-secondary text-uppercase fs-sm">Chapter /Topic /Timestamp</th>
                          <th class="px-0 fw-semibold text-body-secondary text-uppercase fs-sm">Description</th>
                          <th class="px-0 fw-semibold text-body-secondary text-uppercase fs-sm text-center"
                              style="min-width: 100px;">Quality</th>
                          <th class="px-0 pe-4 fw-semibold text-body-secondary text-uppercase fs-sm"
                              style="min-width: 40px;">Action</th>
                        </tr>
                        </thead>
                        <tbody id="adminRecordsTableBody">
                        <?php foreach ($allRecords as $record):
                          $displayFacultyName = htmlspecialchars(string: $record['faculty_name'], flags: ENT_QUOTES, encoding: 'UTF-8');
                          $displayFacultyUc = htmlspecialchars(string: $record['faculty_usercode'], flags: ENT_QUOTES, encoding: 'UTF-8');
                          $displayBatch = htmlspecialchars(string: dcrFormatBatchLabel(code: $record['batch_code']), flags: ENT_QUOTES, encoding: 'UTF-8');
                          $displaySubject = htmlspecialchars(string: $record['subject'], flags: ENT_QUOTES, encoding: 'UTF-8');
                          $displayChapter = htmlspecialchars(string: $record['chapter'], flags: ENT_QUOTES, encoding: 'UTF-8');
                          $displayTopic = htmlspecialchars(string: $record['topic'], flags: ENT_QUOTES, encoding: 'UTF-8');
                          $displayDesc = htmlspecialchars(string: $record['description'] ?? '', flags: ENT_QUOTES, encoding: 'UTF-8');
                          $displayTs = date(format: 'd M Y, h:i A', timestamp: strtotime(datetime: $record['record_timestamp']));
                          $score = dcrGenuinenessScore(wordCount: (int)$record['word_count']);
                          $recordId = (int)$record['record_id'];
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
                                  <code class="fs-sm text-body-tertiary"><?php echo $displayFacultyUc; ?></code>
                                </div>
                              </div>
                            </td>
                            <td class="py-3">
                              <div class="fw-semibold lh-sm fs-sm"><?php echo $displayBatch; ?></div>
                              <div class="text-body-secondary fs-sm"><?php echo $displaySubject; ?></div>
                            </td>
                            <td class="py-3">
                              <div class="fw-semibold lh-sm fs-sm"><?php echo $displayChapter; ?></div>
                              <div class="text-body-secondary fs-sm"><?php echo $displayTopic; ?></div>
                              <div class="fs-sm"><?php echo $displayTs; ?></div>
                            </td>
                            <td class="py-3" style="max-width:200px;">
                              <?php if (!empty($displayDesc)): ?>
                                <p class="mb-0 fs-sm text-body-secondary text-truncate" style="max-width:200px;"
                                   title="<?php echo $displayDesc; ?>">
                                  <?php echo $displayDesc; ?>
                                </p>
                                <button type="button"
                                        class="btn btn-link btn-sm p-0 fs-sm"
                                        onclick="openDescModal('<?php echo addslashes(string: $displayDesc); ?>', '<?php echo $displayChapter; ?>', '<?php echo $displayTopic; ?>')">
                                  View full
                                </button>
                              <?php else: ?>
                                <span class="text-body-tertiary fst-italic fs-sm">—</span>
                              <?php endif; ?>
                            </td>
                            <td class="py-3 text-center">
                              <span class="badge rounded-pill px-3 <?php echo $score['class']; ?>">
                                <?php echo $score['label']; ?>
                              </span>
                              <div class="text-body-tertiary fs-sm mt-1"><?php echo (int)$record['word_count']; ?> words</div>
                            </td>
                            <td class="px-2 py-1">
                              <button type="button"
                                      class="btn btn-sm btn-danger text-white px-1 py-0"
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
                    <div class="col">
                      <label class="form-label fw-semibold fs-sm mb-1" for="payFacultySelect">Faculty</label>
                      <select class="form-select" id="payFacultySelect" name="pay_uc" required>
                        <option value="">Select faculty…</option>
                        <?php foreach ($facultyNameMap as $uc => $name): ?>
                          <option value="<?php echo htmlspecialchars(string: $uc, flags: ENT_QUOTES, encoding: 'UTF-8'); ?>"
                            <?php echo $paymentPreviewFaculty === $uc ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars(string: $name, flags: ENT_QUOTES, encoding: 'UTF-8'); ?>
                          </option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                    <div class="col-auto">
                      <label class="form-label fw-semibold fs-sm mb-1" for="payFromDate">From</label>
                      <input type="date" class="form-control" id="payFromDate" name="pay_from"
                             value="<?php echo htmlspecialchars(string: $paymentPreviewFrom, flags: ENT_QUOTES, encoding: 'UTF-8'); ?>" required>
                    </div>
                    <div class="col-auto">
                      <label class="form-label fw-semibold fs-sm mb-1" for="payToDate">To</label>
                      <input type="date" class="form-control" id="payToDate" name="pay_to"
                             value="<?php echo htmlspecialchars(string: $paymentPreviewTo, flags: ENT_QUOTES, encoding: 'UTF-8'); ?>" required>
                    </div>
                    <div class="col-auto">
                      <button type="submit" class="btn btn-primary w-100">Fetch Class Records</button>
                    </div>
                  </form>

                  <?php if (!empty($paymentPreview)): ?>
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                      <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2"><?php echo $paymentPreviewStats['total']; ?> Total</span>
                      <span class="badge bg-success-subtle text-success rounded-pill px-3 py-2"><?php echo $paymentPreviewStats['paid']; ?> Paid</span>
                      <span class="badge bg-danger-subtle text-danger rounded-pill px-3 py-2"><?php echo $paymentPreviewStats['unpaid']; ?> Unpaid</span>
                      <span class="ms-auto text-body-secondary fs-sm">
                        <?php echo htmlspecialchars(string: $paymentPreviewFacultyName, flags: ENT_QUOTES, encoding: 'UTF-8'); ?>
                        &nbsp;·&nbsp; <?php echo $paymentPreviewFrom; ?> → <?php echo $paymentPreviewTo; ?>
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
                            <td class="ps-3 py-2 fs-sm"><?php echo $pvRec['ts_display']; ?></td>
                            <td class="py-2">
                              <div class="fw-semibold fs-sm"><?php echo htmlspecialchars(string: dcrFormatBatchLabel(code: $pvRec['batch_code']), flags: ENT_QUOTES, encoding: 'UTF-8'); ?></div>
                              <div class="text-body-secondary fs-sm"><?php echo htmlspecialchars(string: $pvRec['subject'], flags: ENT_QUOTES, encoding: 'UTF-8'); ?></div>
                            </td>
                            <td class="py-2">
                              <div class="fw-semibold fs-sm"><?php echo htmlspecialchars(string: $pvRec['chapter'], flags: ENT_QUOTES, encoding: 'UTF-8'); ?></div>
                              <div class="text-body-secondary fs-sm"><?php echo htmlspecialchars(string: $pvRec['topic'], flags: ENT_QUOTES, encoding: 'UTF-8'); ?></div>
                            </td>
                            <td class="py-2 text-center">
                              <span class="badge rounded-pill fs-sm px-2 <?php echo $pvScore['class']; ?>"><?php echo $pvScore['label']; ?></span>
                            </td>
                            <td class="pe-3 py-2">
                              <?php if ($pvRec['payment_ref']): ?>
                                <span class="badge bg-success-subtle text-success rounded-pill px-2 fs-sm">
                                    <span class="material-symbols-outlined align-middle" style="font-size:.7rem;vertical-align:-1px">check_circle</span>
                                    <?php echo htmlspecialchars(string: $pvRec['payment_ref'], flags: ENT_QUOTES, encoding: 'UTF-8'); ?>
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
                      <form method="POST"
                            action="./?pay_uc=<?php echo urlencode(string: $paymentPreviewFaculty); ?>&pay_from=<?php echo urlencode(string: $paymentPreviewFrom); ?>&pay_to=<?php echo urlencode(string: $paymentPreviewTo); ?>#paymentSection">
                        <input type="hidden" name="pay_faculty_uc" value="<?php echo htmlspecialchars(string: $paymentPreviewFaculty, flags: ENT_QUOTES, encoding: 'UTF-8'); ?>">
                        <input type="hidden" name="pay_from" value="<?php echo htmlspecialchars(string: $paymentPreviewFrom, flags: ENT_QUOTES, encoding: 'UTF-8'); ?>">
                        <input type="hidden" name="pay_to" value="<?php echo htmlspecialchars(string: $paymentPreviewTo, flags: ENT_QUOTES, encoding: 'UTF-8'); ?>">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrfTokenValue; ?>">
                        <div class="row g-3 align-items-end">
                          <div class="col-12 col-md-8">
                            <label class="form-label fw-semibold fs-sm mb-1" for="payNotesInput">Payment Notes (optional)</label>
                            <input type="text" class="form-control" id="payNotesInput" name="pay_notes"
                                   maxlength="255" placeholder="e.g. June 2026 salary, advance…">
                          </div>
                          <div class="col-12 col-md-4">
                            <button type="submit" name="markRecordsPaid" class="btn btn-success w-100">
                              <span class="material-symbols-outlined align-middle" style="font-size:1rem;vertical-align:-2px">payments</span>
                              Mark <?php echo $paymentPreviewStats['unpaid']; ?> Records as Paid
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
      <button type="button" class="ci-dialog__close" onclick="closeDialog('descViewDialog')" aria-label="Close"></button>
    </div>
    <div class="ci-dialog__body">
      <p class="mb-0" id="descViewBody" style="white-space:pre-wrap;line-height:1.7;"></p>
    </div>
    <div class="ci-dialog__footer">
      <button type="button" class="btn btn-outline-secondary rounded-pill px-4" onclick="closeDialog('descViewDialog')">Close</button>
    </div>
  </dialog>

  <!-- Shared Delete Confirm Dialog -->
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
  <script src="../library/js/utils.js" type="text/javascript"></script>

  <script type="text/javascript">
    /* eslint-disable */
    // noinspection JSUnresolvedFunction

    /* global openDialog, closeDialog, toggleFacultyCharts, toggleAdminCharts */

    // Shared Functions
    function openDescModal(desc, chapter, topic) {
      document.getElementById('descViewTitle').textContent = chapter;
      document.getElementById('descViewSubtitle').textContent = topic;
      document.getElementById('descViewBody').textContent = desc;
      openDialog('descViewDialog');
    }

    function openDeleteModal(id, chapter) {
      document.getElementById('deleteRecordIdInput').value = id;
      document.getElementById('deleteRecordChapterDisplay').textContent = chapter + '?';
      openDialog('deleteRecordDialog');
    }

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
          labels: <?php echo json_encode(value: array_keys(array: $fChartTimeline)); ?>,
          datasets: [{
            label: 'Classes',
            data:            <?php echo json_encode(value: array_values(array: $fChartTimeline)); ?>,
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
          labels: <?php echo json_encode(value: array_keys(array: $fChartSubject)); ?>,
          datasets: [{
            data: <?php echo json_encode(value: array_values(array: $fChartSubject)); ?>,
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
          labels: <?php echo json_encode(value: array_keys(array: $fChartBatch)); ?>,
          datasets: [{
            data: <?php echo json_encode(value: array_values(array: $fChartBatch)); ?>,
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
          labels: <?php echo json_encode(value: array_keys(array: $fChartQuality)); ?>,
          datasets: [{
            data: <?php echo json_encode(value: array_values(array: $fChartQuality)); ?>,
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

    function toggleFacultyCharts(btn) {
      const section = document.getElementById('fChartsSection');
      if (!section) return;
      let hidden;
      if (section.classList.contains('d-none')) {
        section.classList.remove('d-none');
        hidden = false;
      } else {
        section.classList.add('d-none');
        hidden = true;
      }
      document.getElementById('fChartToggleLbl').textContent = hidden ? 'Charts' : 'Hide';
      btn.classList.toggle('btn-outline-primary', hidden);
      btn.classList.toggle('btn-primary', !hidden);
    }

    <?php elseif ($isAdmin): // Admin Charts ?>
    function toggleAdminCharts(btn) {
      const section = document.getElementById('adminChartsSection');
      if (!section) return;
      let hidden;
      if (section.classList.contains('d-none')) {
        section.classList.remove('d-none');
        hidden = false;
      } else {
        section.classList.add('d-none');
        hidden = true;
      }
      document.getElementById('adminChartToggleLbl').textContent = hidden ? 'Charts' : 'Hide Charts';
      btn.classList.toggle('btn-outline-primary', hidden);
      btn.classList.toggle('btn-primary', !hidden);
    }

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
        labels: <?php echo json_encode(value: array_keys(array: $chartFaculty)); ?>,
        datasets: [{
          label: 'Classes',
          data:  <?php echo json_encode(value: array_values(array: $chartFaculty)); ?>,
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
        labels: <?php echo json_encode(value: array_keys(array: $chartBatch)); ?>,
        datasets: [{
          data:            <?php echo json_encode(value: array_values(array: $chartBatch)); ?>,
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
        labels: <?php echo json_encode(value: array_keys(array: $chartTimeline)); ?>,
        datasets: [{
          label: 'Classes Logged',
          data:  <?php echo json_encode(value: array_values(array: $chartTimeline)); ?>,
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
        labels: <?php echo json_encode(value: array_keys(array: $chartQuality)); ?>,
        datasets: [{
          label: 'Entries',
          data:  <?php echo json_encode(value: array_values(array: $chartQuality)); ?>,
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