<?php
  /** Maps a PHP value to its corresponding PDO parameter type for safe binding in prepared statements.
   * @param mixed $value
   * @return int
   */
  function getPdoParamType(mixed $value): int {
    return match (gettype(value: $value)) {
      'boolean' => PDO::PARAM_BOOL,
      'integer' => PDO::PARAM_INT,
      'NULL'    => PDO::PARAM_NULL,
      default   => PDO::PARAM_STR,
    };
  }

  /** Checks if a record exists in a table matching given conditions; returns false on invalid input or query failure.
   * @param PDO $db1
   * @param string $tname
   * @param array $conditions
   * @param PDO $db2
   * @return bool
   */
  function checkUserRecord(PDO $db1, string $tname, array $conditions, PDO $db2): bool {
    if (!isValidSqlIdentifier(identifier: $tname) || $conditions === []) {
      return false;
    }

    $queryParts = [];

    foreach ($conditions as $column => $value) {
      if (!isValidSqlIdentifier(identifier: (string)$column)) {
        return false;
      }

      $queryParts[] = is_null(value: $value) ? "`$column` IS NULL" : "`$column` = :$column";
    }

    $STMT_fetchUserRecord = "SELECT 1 FROM `$tname` WHERE " . implode(separator: ' AND ', array: $queryParts) . " LIMIT 1";

    $maxRetriesForCheckingUserRecord = 3;
    for ($currentAttemptForCheckingUserRecord = 1; $currentAttemptForCheckingUserRecord <= $maxRetriesForCheckingUserRecord; $currentAttemptForCheckingUserRecord++) {
      try {
        $fetchUserRecord = $db1->prepare(query: $STMT_fetchUserRecord);

        foreach ($conditions as $key => $value) {
          if (!is_null(value: $value)) {
            $fetchUserRecord->bindValue(param: ':' . $key, value: $value, type: getPdoParamType(value: $value));
          }
        }

        $fetchUserRecord->execute();
        return $fetchUserRecord->fetchColumn() !== false;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_FUNC_DB_R_007,
            usercode: $_SESSION['usercode'] ?? null,
            userRole: $_SESSION['role'] ?? null,
            url: getCurrentURL(),
            detail: 'Error checking user record: ' . $ex->getMessage(),
          );
          return false;
        }
      }
      if ($currentAttemptForCheckingUserRecord === $maxRetriesForCheckingUserRecord) {
        logAppError(
          db2: $db2,
          errorCode: ERR_FUNC_DB_R_008,
          usercode: $_SESSION['usercode'] ?? null,
          userRole: $_SESSION['role'] ?? null,
          url: getCurrentURL(),
          detail: 'Error checking user record: Max retry attempts exhausted'
        );
        return false;
      }
      sleep(seconds: 2 ** $currentAttemptForCheckingUserRecord);
    }
    return false; // Defense for Return Type
  }

  /** Fetches a single user record from a table based on a column value; returns null on invalid input or query failure.
   * @param PDO $db1
   * @param string $tname
   * @param string $cname
   * @param mixed $cvalue
   * @param PDO $db2
   * @return array|null
   */
  function fetchUserRecord(PDO $db1, string $tname, string $cname, mixed $cvalue, PDO $db2): ?array {
    if (!isValidSqlIdentifier(identifier: $tname) || !isValidSqlIdentifier(identifier: $cname)) {
      return null;
    }

    $maxRetriesForFetchingUserRecord = 3;
    for ($currentAttemptForFetchingUserRecord = 1; $currentAttemptForFetchingUserRecord <= $maxRetriesForFetchingUserRecord; $currentAttemptForFetchingUserRecord++) {
      try {
        $STMT_fetchUserRecord = $db1->prepare(query: "SELECT * FROM `$tname` WHERE `$cname` = :cvalue LIMIT 1");
        $STMT_fetchUserRecord->bindValue(param: ':cvalue', value: $cvalue, type: getPdoParamType(value: $cvalue));
        $STMT_fetchUserRecord->execute();

        $userRecord = $STMT_fetchUserRecord->fetch(mode: PDO::FETCH_ASSOC);
        return $userRecord ?: null;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_FUNC_DB_R_009,
            usercode: $_SESSION['usercode'] ?? null,
            userRole: $_SESSION['role'] ?? null,
            url: getCurrentURL(),
            detail: 'Error fetching user record: ' . $ex->getMessage(),
          );
          return null;
        }
      }
      if ($currentAttemptForFetchingUserRecord === $maxRetriesForFetchingUserRecord){
        logAppError(
          db2: $db2,
          errorCode: ERR_FUNC_DB_R_010,
          usercode: $_SESSION['usercode'] ?? null,
          userRole: $_SESSION['role'] ?? null,
          url: getCurrentURL(),
          detail: 'Error fetching user record: Max retry attempts exhausted.',
        );
        return null;
      }
      sleep(seconds: 2 ** $currentAttemptForFetchingUserRecord);
    }

    return null; // Defense for Return Type
  }

  /** Fetches a matching record from multiple tables and merges non-empty fields; retries on transient DB errors, returns null if none found or invalid input.
   * @param PDO $db1
   * @param array $tnames
   * @param array $criteria
   * @param PDO $db2
   * @return array|null
   */
  function fetchUserRecordsFromMultipleTables(PDO $db1, array $tnames, array $criteria, PDO $db2): ?array {
    if ($criteria === []) {
      return null;
    }

    $mergedUserRecord = [];

    foreach ($tnames as $tname) {
      if (!isValidSqlIdentifier(identifier: (string)$tname)) {
        continue;
      }

      $maxRetriesForFetchingUserRecords = 3;
      for ($currentAttemptForFetchingUserRecords = 1; $currentAttemptForFetchingUserRecords <= $maxRetriesForFetchingUserRecords; $currentAttemptForFetchingUserRecords++) {
        try {
          $whereParts = [];

          foreach ($criteria as $column => $value) {
            if (!isValidSqlIdentifier(identifier: (string)$column)) {
              return null;
            }

            $whereParts[] = is_null(value: $value) ? "`$column` IS NULL" : "`$column` = :$column";
          }

          $fetchUserRecord = $db1->prepare(
            query: "SELECT * FROM `$tname` WHERE " . implode(separator: ' AND ', array: $whereParts) . " LIMIT 1");

          foreach ($criteria as $column => $value) {
            if (is_null(value: $value)) {
              continue;
            }

            $fetchUserRecord->bindValue(param: ':' . $column, value: $value, type: getPdoParamType(value: $value));
          }

          $fetchUserRecord->execute();
          $row = $fetchUserRecord->fetch(mode: PDO::FETCH_ASSOC);

          if ($row !== false) {
            foreach ($row as $column => $value) {
              if (!array_key_exists(key: $column, array: $mergedUserRecord) || is_null(value: $mergedUserRecord[$column]) || checkForEquality(value1: $mergedUserRecord[$column], value2: '', equalityType: 'strict')) {
                $mergedUserRecord[$column] = $value;
              }
            }
          }

          break;
        }
        catch (PDOException $ex) {
          if (!isRetryablePdoException(ex: $ex)) {
            logAppError(
              db2: $db2,
              errorCode: ERR_FUNC_DB_R_011,
              usercode: $_SESSION['usercode'] ?? null,
              userRole: $_SESSION['role'] ?? null,
              url: getCurrentURL(),
              detail: 'Error fetching multiple user records: ' . $ex->getMessage(),
            );
            break;
          }
        }
        if ($currentAttemptForFetchingUserRecords === $maxRetriesForFetchingUserRecords) {
          logAppError(
            db2: $db2,
            errorCode: ERR_FUNC_DB_R_012,
            usercode: $_SESSION['usercode'] ?? null,
            userRole: $_SESSION['role'] ?? null,
            url: getCurrentURL(),
            detail: 'Error fetching multiple user records: Max retry attempts exhausted.',
          );
          break;
        }
        sleep(seconds: 2 ** $currentAttemptForFetchingUserRecords);
      }
    }

    return $mergedUserRecord !== [] ? $mergedUserRecord : null; // Defense for Return Type
  }

  /** Retrieves a user record by role and lookup column with retry logic; returns null on failure or if not found.
   ** Parameter 'Composite' set as true fetches all user data by merging (JOIN) different table data against a common column value
   ** Parameter 'Composite' set as false only fetches user data from details table.
   * @param PDO $db1
   * @param string $role
   * @param string $lookupColumn
   * @param mixed $lookupValue
   * @param PDO $db2
   * @param bool $composite
   * @return array|null
   */
  function fetchUserRecordByRoleAndLookup(PDO $db1, string $role, string $lookupColumn, mixed $lookupValue, PDO $db2, bool $composite = true): ?array {
    $roleMap = getRoleDatabaseMap(userRole: $role);

    if (is_null(value: $roleMap) || !isValidSqlIdentifier(identifier: $lookupColumn)) {
      return null;
    }

    if ($composite) {
      return fetchUserRecordsFromMultipleTables(db1: $db1, tnames: getTableArray(userRole: $role), criteria: [$lookupColumn => $lookupValue], db2: $db2);
    }
    else {
      return fetchUserRecord(db1: $db1, tname: $roleMap['details_table'], cname: $lookupColumn, cvalue: $lookupValue, db2: $db2);
    }
  }

  /**
   * @param PDO $db2
   * @return array|null
   */
  function retrieveActiveBatchlist(PDO $db2): ?array {
    $maxRetriesForRetrieveActiveBatchlist = 3;
    for ($currentAttemptForRetrieveActiveBatchlist = 1;
         $currentAttemptForRetrieveActiveBatchlist <= $maxRetriesForRetrieveActiveBatchlist;
         $currentAttemptForRetrieveActiveBatchlist++) {
      try {
        $retrieveActiveBatchlist = $db2->prepare(
          query: "SELECT * FROM app_configurations 
                  WHERE parameter = :parameter 
                  LIMIT 1");
        $retrieveActiveBatchlist->bindValue(param: ':parameter', value: 'active_batchlist');
        $retrieveActiveBatchlist->execute();

        $result = $retrieveActiveBatchlist->fetch(mode: PDO::FETCH_ASSOC);
        return $result ?: null;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_FUNC_DB_R_013,
            usercode: $_SESSION['usercode'] ?? null,
            userRole: $_SESSION['role'] ?? null,
            url: getCurrentURL(),
            detail: 'Failed to retrieve active batchlist: ' . $ex->getMessage()
          );
          setToast(message: ERR_FUNC_DB_R_013['public_msg'], type: 'danger', errorCode: ERR_FUNC_DB_R_013['code']);
          return null;
        }
      }
      if ($currentAttemptForRetrieveActiveBatchlist === $maxRetriesForRetrieveActiveBatchlist) {
        logAppError(
          db2: $db2,
          errorCode: ERR_FUNC_DB_R_014,
          usercode: $_SESSION['usercode'] ?? null,
          userRole: $_SESSION['role'] ?? null,
          url: getCurrentURL(),
          detail: 'Failed to retrieve active batchlist: ' . $ex->getMessage()
        );
        setToast(message: ERR_FUNC_DB_R_014['public_msg'], type: 'danger', errorCode: ERR_FUNC_DB_R_014['code']);
        break;
      }

      sleep(seconds: 2 ** $currentAttemptForRetrieveActiveBatchlist);
    }
    return null; // Defense for Return Type
  }

  /**
   * @param PDO $db2
   * @return array|null
   */
  function retrieveActiveSubjectlist(PDO $db2): ?array {
    $maxRetriesForRetrieveActiveSubjectlist = 3;
    for ($currentAttemptForRetrieveActiveSubjectlist = 1;
         $currentAttemptForRetrieveActiveSubjectlist <= $maxRetriesForRetrieveActiveSubjectlist;
         $currentAttemptForRetrieveActiveSubjectlist++) {
      try {
        $retrieveActiveSubjectlist = $db2->prepare(
          query: "SELECT * FROM app_configurations 
                  WHERE parameter = :parameter 
                  LIMIT 1"
        );
        $retrieveActiveSubjectlist->bindValue(param: ':parameter', value: 'active_subjectlist');
        $retrieveActiveSubjectlist->execute();

        $result = $retrieveActiveSubjectlist->fetch(mode: PDO::FETCH_ASSOC);
        return $result ?: null;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_FUNC_DB_R_015,
            usercode: $_SESSION['usercode'] ?? null,
            userRole: $_SESSION['role'] ?? null,
            url: getCurrentURL(),
            detail: 'Failed to retrieve active subjectlist: ' . $ex->getMessage()
          );
          setToast(message: ERR_FUNC_DB_R_015['public_msg'], type: 'danger', errorCode: ERR_FUNC_DB_R_015['code']);
          return null;
        }
      }
      if ($currentAttemptForRetrieveActiveSubjectlist === $maxRetriesForRetrieveActiveSubjectlist) {
        logAppError(
          db2: $db2,
          errorCode: ERR_FUNC_DB_R_016,
          usercode: $_SESSION['usercode'] ?? null,
          userRole: $_SESSION['role'] ?? null,
          url: getCurrentURL(),
          detail: 'Failed to retrieve active subjectlist: Max retry attempts exhausted.'
        );
        setToast(message: ERR_FUNC_DB_R_016['public_msg'], type: 'danger', errorCode: ERR_FUNC_DB_R_016['code']);
        break;
      }

      sleep(seconds: 2 ** $currentAttemptForRetrieveActiveSubjectlist);
    }

    return null;
  }

  /**
   * @param PDO $db2
   * @return int
   */
  function retrieveMalpracticeThreshold(PDO $db2): int {
    $default = 3;
    $maxRetriesForRetrievingMalpracticeThreshold = 3;

    for ($currentAttemptForRetrievingMalpracticeThreshold = 1;
      $currentAttemptForRetrievingMalpracticeThreshold <= $maxRetriesForRetrievingMalpracticeThreshold;
      $currentAttemptForRetrievingMalpracticeThreshold++) {
      try {
        $retrieveMalpracticeThreshold = $db2->prepare(
          query: "SELECT value FROM app_configurations
                  WHERE parameter = :parameter
                  LIMIT 1"
        );
        $retrieveMalpracticeThreshold->bindValue(param: ':parameter', value: 'malpractice_threshold');
        $retrieveMalpracticeThreshold->execute();

        $value = $retrieveMalpracticeThreshold->fetchColumn();
        return (is_string(value: $value) && ctype_digit(text: $value) && (int)$value > 0) ? (int)$value : $default;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_FUNC_DB_R_017,
            usercode: $_SESSION['usercode'] ?? null,
            userRole: $_SESSION['role'] ?? null,
            url: getCurrentURL(),
            detail: 'Failed to retrieve malpractice threshold: ' . $ex->getMessage()
          );
          return $default;
        }

        if ($currentAttemptForRetrievingMalpracticeThreshold === $maxRetriesForRetrievingMalpracticeThreshold) {
          logAppError(
            db2: $db2,
            errorCode: ERR_FUNC_DB_R_018,
            usercode: $_SESSION['usercode'] ?? null,
            userRole: $_SESSION['role'] ?? null,
            url: getCurrentURL(),
            detail: 'Failed to retrieve malpractice threshold: Max retry attempts exhausted.'
          );
          return $default;
        }

        sleep(seconds: 2 ** $currentAttemptForRetrievingMalpracticeThreshold);
      }
    }

    return $default;
  }

  /** Checks the status of the application by querying the app_configurations table.
   * @param PDO $db2
   * @return array|null
   */
  function retrieveAppStatus(PDO $db2): ?array {
    $maxRetriesForCheckingAppStatus = 3;
    for ($currentAttemptForCheckingAppStatus = 1;
         $currentAttemptForCheckingAppStatus <= $maxRetriesForCheckingAppStatus;
         $currentAttemptForCheckingAppStatus++) {
      try {
        $checkAppStatus = $db2->prepare(
          query: "SELECT * FROM app_configurations 
                WHERE parameter = :parameter");

        $checkAppStatus->bindValue(param: ':parameter', value: 'app_status');
        $checkAppStatus->execute();

        return $checkAppStatus->fetch(mode: PDO::FETCH_ASSOC) ?: null;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_FUNC_DB_R_019,
            usercode: $_SESSION['usercode'] ?? null,
            userRole: $_SESSION['role'] ?? null,
            url: getCurrentURL(),
            detail: 'App status check failed: ' . $ex->getMessage()
          );
          setToast(message: ERR_FUNC_DB_R_019['public_msg'], type: 'danger', errorCode: ERR_FUNC_DB_R_019['code']);
          return null;
        }
      }
      if ($currentAttemptForCheckingAppStatus === $maxRetriesForCheckingAppStatus) {
        logAppError(
          db2: $db2,
          errorCode: ERR_FUNC_DB_R_020,
          usercode: $_SESSION['usercode'] ?? null,
          userRole: $_SESSION['role'] ?? null,
          url: getCurrentURL(),
          detail: 'App status check failed: Max retry attempts exhausted.'
        );
        setToast(message: ERR_FUNC_DB_R_020['public_msg'], type: 'danger', errorCode: ERR_FUNC_DB_R_020['code']);
        break;
      }

      sleep(seconds: 2 ** $currentAttemptForCheckingAppStatus);
    }
    return null;
  }

  /**
   * @param PDO $db1
   * @param string $selectedBatch
   * @param PDO $db2
   * @return array
   */
  function getStudentsUsingBatchcode(PDO $db1, string $selectedBatch, PDO $db2): array {
    $maxAttemptsForFetchingStudentsList = 3;

    for ($currentAttemptForFetchingStudentsList = 1;
      $currentAttemptForFetchingStudentsList <= $maxAttemptsForFetchingStudentsList;
      $currentAttemptForFetchingStudentsList++) {
      try {
        $STMT_fetchStudentListUsingBatchCode = $db1->prepare(
          query: 'SELECT student_id, student_usercode, student_name 
                FROM student_details 
                WHERE student_batch_details = :b 
                ORDER BY student_name'
        );
        $STMT_fetchStudentListUsingBatchCode->bindValue(param: ':b', value: $selectedBatch);
        $STMT_fetchStudentListUsingBatchCode->execute();

        return $STMT_fetchStudentListUsingBatchCode->fetchAll(mode: PDO::FETCH_ASSOC);
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_FUNC_DB_R_021,
            usercode: $_SESSION['usercode'] ?? null,
            userRole: $_SESSION['role'] ?? null,
            url: getCurrentURL(),
            detail: 'Error fetching Student Records: ' . $ex->getMessage()
          );
          return [];
        }

        if ($currentAttemptForFetchingStudentsList === $maxAttemptsForFetchingStudentsList) {
          logAppError(
            db2: $db2,
            errorCode: ERR_FUNC_DB_R_022,
            usercode: $_SESSION['usercode'] ?? null,
            userRole: $_SESSION['role'] ?? null,
            url: getCurrentURL(),
            detail: 'Error updating App Status: Max retry attempts exhausted.'
          );
          break;
        }
        sleep(seconds: 2 ** $currentAttemptForFetchingStudentsList);
      }
    }
    return []; // Defense for Return Type
  }