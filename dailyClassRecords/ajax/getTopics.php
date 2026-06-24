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
    $stmt = $db1->prepare(
      query: 'SELECT faculty_batch_subject_map 
              FROM faculty_configurations 
              WHERE faculty_usercode = :uc 
              LIMIT 1'
    );
    $stmt->bindValue(param: ':uc', value: $currentUsercode);
    $stmt->execute();
    $row = $stmt->fetch(mode: PDO::FETCH_ASSOC);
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
    $STMT = 'SELECT DISTINCT topic
               FROM class_records
               WHERE faculty_usercode = :uc
                 AND batch_code       = :batch
                 AND subject          = :subj
                 AND chapter          = :chap
               ORDER BY record_timestamp DESC
               LIMIT 15';
    $fetch = $db2->prepare(query: $STMT);
    $fetch->bindValue(param: ':uc', value: $currentUsercode);
    $fetch->bindValue(param: ':batch', value: $batchCode);
    $fetch->bindValue(param: ':subj', value: $subject);
    $fetch->bindValue(param: ':chap', value: $chapter);
    $fetch->execute();

    echo json_encode(value: $fetch->fetchAll(mode: PDO::FETCH_COLUMN));
  }
  catch (PDOException) {
    echo json_encode(value: []);
  }