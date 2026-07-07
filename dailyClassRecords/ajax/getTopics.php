<?php
  require __DIR__ . '/../../bootstrap.php';

  $bootstrapData = bootstrapAccounts(options: ['require_login' => true, 'required_roles' => ['faculty'],]);
  extract(array: $bootstrapData);

  header(header: 'Content-Type: application/json');

  $currentUsercode = $_SESSION['usercode'];
  $batchCode = escapeOutput(value: $_GET['batch_code'] ?? '') ?? '';
  $subject = escapeOutput(value: $_GET['subject'] ?? '') ?? '';
  $chapter = escapeOutput(value: $_GET['chapter'] ?? '') ?? '';

  if (empty($batchCode) || empty($subject) || empty($chapter)) {
    echo json_encode(value: []);
    exit;
  }

  // Same pair gate as getChapters
  try {
    $fetchFacultyBatchSubjectMap = $db1->prepare(
      query: 'SELECT faculty_batch_subject_map 
              FROM faculty_configurations 
              WHERE faculty_usercode = :uc 
              LIMIT 1'
    );
    $fetchFacultyBatchSubjectMap->bindValue(param: ':uc', value: $currentUsercode);
    $fetchFacultyBatchSubjectMap->execute();
    $row = $fetchFacultyBatchSubjectMap->fetch(mode: PDO::FETCH_ASSOC);
    $rawPairs = json_decode(json: $row['faculty_batch_subject_map'] ?? '[]', associative: true) ?: [];
  }
  catch (PDOException) {
    echo json_encode(value: []);
    exit;
  }

  $pairValid = false;
  foreach ($rawPairs as $pair) {
    if (($pair['batch'] ?? '') === $batchCode && ($pair['subject'] ?? '') === $subject) {
      $pairValid = true;
      break;
    }
  }

  if (!$pairValid) {
    echo json_encode(value: []);
    exit;
  }

  try {
    $fetchDistinctClassRecords = $db2->prepare(
      query: 'SELECT DISTINCT topic
              FROM class_records
              WHERE faculty_usercode = :uc
                AND batch_code       = :batch
                AND subject          = :subj
                AND chapter          = :chap
              ORDER BY record_timestamp DESC
              LIMIT 15'
    );
    $fetchDistinctClassRecords->bindValue(param: ':uc', value: $currentUsercode);
    $fetchDistinctClassRecords->bindValue(param: ':batch', value: $batchCode);
    $fetchDistinctClassRecords->bindValue(param: ':subj', value: $subject);
    $fetchDistinctClassRecords->bindValue(param: ':chap', value: $chapter);
    $fetchDistinctClassRecords->execute();

    echo json_encode(value: $fetchDistinctClassRecords->fetchAll(mode: PDO::FETCH_COLUMN));
  }
  catch (PDOException) {
    echo json_encode(value: []);
  }