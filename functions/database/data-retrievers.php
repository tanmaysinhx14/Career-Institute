<?php
  # Checks if a string is a valid SQL identifier (alphanumeric and underscore only).
  # Identifiers are column names.
  function isValidSqlIdentifier(string $identifier): bool {
    return (bool)preg_match(pattern: '/^[A-Za-z0-9_]+$/', subject: $identifier);
  }

  # Maps a PHP value to its corresponding PDO parameter type for safe binding in prepared statements.
  function getPdoParamType(mixed $value): int {
    return match (gettype(value: $value)) {
      'boolean' => PDO::PARAM_BOOL,
      'integer' => PDO::PARAM_INT,
      'NULL'    => PDO::PARAM_NULL,
      default   => PDO::PARAM_STR,
    };
  }

  # Checks if a record exists in a table matching given conditions; returns false on invalid input or query failure.
  function checkUserRecord(PDO $db, string $table, array $conditions): bool {
    if (!isValidSqlIdentifier(identifier: $table) || $conditions === []) {
      return false;
    }

    $queryParts = [];

    foreach ($conditions as $column => $value) {
      if (!isValidSqlIdentifier(identifier: (string)$column)) {
        return false;
      }

      $queryParts[] = is_null(value: $value) ? "`$column` IS NULL" : "`$column` = :$column";
    }

    $STMT_fetchUserRecord = "SELECT 1 FROM `$table` WHERE " . implode(separator: ' AND ', array: $queryParts) . " LIMIT 1";

    $maxRetriesForCheckingUserRecord = 3;
    for ($currentAttemptForCheckingUserRecord = 0; $currentAttemptForCheckingUserRecord < $maxRetriesForCheckingUserRecord; $currentAttemptForCheckingUserRecord++) {
      try {
        $fetchUserRecord = $db->prepare(query: $STMT_fetchUserRecord);

        foreach ($conditions as $key => $value) {
          if (!is_null(value: $value)) {
            $fetchUserRecord->bindValue(param: ':' . $key, value: $value, type: getPdoParamType(value: $value));
          }
        }

        $fetchUserRecord->execute();
        return $fetchUserRecord->fetchColumn() !== false;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex) || ($currentAttemptForCheckingUserRecord === $maxRetriesForCheckingUserRecord - 1)) {
          return false;
        }

        sleep(seconds: 5);
      }
    }

    return false;
  }

  # Fetches a single user record from a table based on a column value; returns null on invalid input or query failure.
  function fetchUserRecord(PDO $db, string $tname, string $cname, mixed $cvalue): ?array {
    if (!isValidSqlIdentifier(identifier: $tname) || !isValidSqlIdentifier(identifier: $cname)) {
      return null;
    }

    $maxRetriesForFetchingUserRecord = 3;
    for ($currentAttemptForFetchingUserRecord = 0; $currentAttemptForFetchingUserRecord < $maxRetriesForFetchingUserRecord; $currentAttemptForFetchingUserRecord++) {
      try {
        $STMT_fetchUserRecord = $db->prepare(query: "SELECT * FROM `$tname` WHERE `$cname` = :cvalue LIMIT 1");
        $STMT_fetchUserRecord->bindValue(param: ':cvalue', value: $cvalue, type: getPdoParamType(value: $cvalue));
        $STMT_fetchUserRecord->execute();

        $userRecord = $STMT_fetchUserRecord->fetch(mode: PDO::FETCH_ASSOC);
        return $userRecord ?: null;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex) || ($currentAttemptForFetchingUserRecord === $maxRetriesForFetchingUserRecord - 1)) {
          return null;
        }

        sleep(seconds: 5);
      }
    }

    return null;
  }

  # Fetches a matching record from multiple tables and merges non-empty fields; retries on transient DB errors, returns null if none found or invalid input.
  function fetchUserRecordsFromMultipleTables(PDO $db, array $tables, array $criteria): ?array {
    if ($criteria === []) {
      return null;
    }

    $maxRetriesForFetchingUserRecords = 3;
    $mergedUserRecord = [];

    foreach ($tables as $table) {
      if (!isValidSqlIdentifier(identifier: (string)$table)) {
        continue;
      }

      $currentAttemptForFetchingUserRecords = 0;

      while ($currentAttemptForFetchingUserRecords < $maxRetriesForFetchingUserRecords) {
        try {
          $whereParts = [];

          foreach ($criteria as $column => $value) {
            if (!isValidSqlIdentifier(identifier: (string)$column)) {
              return null;
            }

            $whereParts[] = is_null(value: $value) ? "`$column` IS NULL" : "`$column` = :$column";
          }

          $STMT_fetchUserRecord = "SELECT * FROM `$table` WHERE " . implode(separator: ' AND ', array: $whereParts) . " LIMIT 1";
          $fetchUserRecord = $db->prepare(query: $STMT_fetchUserRecord);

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
          $currentAttemptForFetchingUserRecords++;

          if (!isRetryablePdoException(ex: $ex) || ($currentAttemptForFetchingUserRecords >= $maxRetriesForFetchingUserRecords)) {
            break;
          }

          sleep(seconds: 5);
        }
      }
    }

    return $mergedUserRecord !== [] ? $mergedUserRecord : null;
  }

  # Retrieves a user record by role and lookup column with retry logic; returns null on failure or if not found.
  function fetchUserRecordByRoleAndLookup(PDO $db, string $role, string $lookupColumn, mixed $lookupValue, bool $composite = true): ?array {
    $roleMap = getRoleDatabaseMap(role: $role);

    if (is_null(value: $roleMap) || !isValidSqlIdentifier(identifier: $lookupColumn)) {
      return null;
    }

    if ($composite) {
      return fetchUserRecordsFromMultipleTables(db: $db, tables: getTableArray(userType: $role), criteria: [$lookupColumn => $lookupValue]);
    }
    else {
      return fetchUserRecord(db: $db, tname: $roleMap['details_table'], cname: $lookupColumn, cvalue: $lookupValue);
    }
  }

  # Retrieves the 'ACTIVE_BATCHLIST' configuration with retry logic; returns null on failure or if not found.
  function retrieveActiveBatchlist(PDO $db): ?array {
    $currentAttemptForRetrieveActiveBatchlist = 0;
    $maxRetriesForRetrieveActiveBatchlist = 3;

    while ($currentAttemptForRetrieveActiveBatchlist < $maxRetriesForRetrieveActiveBatchlist) {
      try {
        $retrieveActiveBatchlist = $db->prepare(
          query: "SELECT * FROM app_configurations 
              WHERE parameter = :parameter 
              LIMIT 1");
        $retrieveActiveBatchlist->bindValue(param: ':parameter', value: 'active_batchlist');
        $retrieveActiveBatchlist->execute();

        $result = $retrieveActiveBatchlist->fetch(mode: PDO::FETCH_ASSOC);
        return $result ?: null;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex) || ($currentAttemptForRetrieveActiveBatchlist >= $maxRetriesForRetrieveActiveBatchlist)) {
          return null;
        }
      }

      $currentAttemptForRetrieveActiveBatchlist++;
      sleep(seconds: 5);
    }

    return null;
  }

  # Retrieves the 'APP_STATUS' configuration with retry logic; returns null on failure or if not found.
  function retrieveAppStatus(PDO $db): ?array {
    $currentAttemptForRetrieveAppStatus = 0;
    $maxRetriesForRetrieveAppStatus = 3;

    while ($currentAttemptForRetrieveAppStatus < $maxRetriesForRetrieveAppStatus) {
      try {
        $retrieveAppStatus = $db->prepare(
          query: "SELECT * FROM app_configurations 
              WHERE parameter = :parameter 
              LIMIT 1");
        $retrieveAppStatus->bindValue(param: ':parameter', value: 'app_status');
        $retrieveAppStatus->execute();

        $result = $retrieveAppStatus->fetch(mode: PDO::FETCH_ASSOC);
        return $result ?: null;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex) || ($currentAttemptForRetrieveAppStatus >= $maxRetriesForRetrieveAppStatus)) {
          return null;
        }
      }

      $currentAttemptForRetrieveAppStatus++;
      sleep(seconds: 5);
    }

    return null;
  }

  # Retrieves the 'ACTIVE_SUBJECTLIST' configuration with retry logic; returns null on failure or if not found.
  function retrieveActiveSubjectlist(PDO $db): ?array {
    $currentAttemptForRetrieveActiveSubjectlist = 0;
    $maxRetriesForRetrieveActiveSubjectlist = 3;

    while ($currentAttemptForRetrieveActiveSubjectlist < $maxRetriesForRetrieveActiveSubjectlist) {
      try {
        $retrieveActiveSubjectlist = $db->prepare(
          query: "SELECT * FROM app_configurations 
              WHERE parameter = :parameter 
              LIMIT 1");
        $retrieveActiveSubjectlist->bindValue(param: ':parameter', value: 'active_subjectlist');
        $retrieveActiveSubjectlist->execute();

        $result = $retrieveActiveSubjectlist->fetch(mode: PDO::FETCH_ASSOC);
        return $result ?: null;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex) || ($currentAttemptForRetrieveActiveSubjectlist >= $maxRetriesForRetrieveActiveSubjectlist)) {
          return null;
        }
      }

      $currentAttemptForRetrieveActiveSubjectlist++;
      sleep(seconds: 5);
    }

    return null;
  }


  /**
   * @param PDO $db1
   * @param string $selectedBatch
   * @param PDO $db2
   * @return array
   */
  function fetchStudentsUsingBatchcode(PDO $db1, PDO $db2, string $selectedBatch): array {
    $maxAttemptsForFetchingStudentsList = 3;
    for ($currentAttemptForFetchingStudentsList = 1; $currentAttemptForFetchingStudentsList <= $maxAttemptsForFetchingStudentsList; $currentAttemptForFetchingStudentsList++) {
      try { // Get List of Enrolled Students in a Batch
        $STMT_fetchStudentListUsingBatchCode = $db1->prepare(
          query: 'SELECT student_usercode, student_name 
                  FROM student_details 
                  WHERE student_batch_details = :b 
                  ORDER BY student_name');
        $STMT_fetchStudentListUsingBatchCode->bindValue(param: ':b', value: $selectedBatch);
        $STMT_fetchStudentListUsingBatchCode->execute();

        return $STMT_fetchStudentListUsingBatchCode->fetchAll(mode: PDO::FETCH_ASSOC);
      }
      catch (PDOException) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(db: $db2, usercode: $usercode, url: getCurrentURL(), type: 'DATABASE', desc: 'Error fetching Student Records: ' . $ex->getMessage());
          setToast(message: 'Error fetching Student Records.', type: 'error');
          return [];
        }
      }
      if ($currentAttemptForFetchingStudentsList === $maxAttemptsForFetchingStudentsList) {
        return [];
      }
      sleep(seconds: 2 ** $currentAttemptForFetchingStudentsList);
    }
    return [];
  }