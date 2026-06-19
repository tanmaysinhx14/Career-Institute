<?php
# Checks if a string is a valid SQL identifier (alphanumeric and underscore only).
# Identifiers are column names.
function isValidSqlIdentifier(string $identifier): bool
{
  return (bool) preg_match('/^[A-Za-z0-9_]+$/', $identifier);
}

# Maps a PHP value to its corresponding PDO parameter type for safe binding in prepared statements.
function getPdoParamType(mixed $value): int
{
  return match (gettype($value)) {
    'boolean' => PDO::PARAM_BOOL,
    'integer' => PDO::PARAM_INT,
    'NULL'    => PDO::PARAM_NULL,
    default   => PDO::PARAM_STR,
  };
}

# Checks if a record exists in a table matching given conditions; returns false on invalid input or query failure.
function checkUserRecord(PDO $db, string $table, array $conditions): bool
{
  if (!isValidSqlIdentifier($table) || $conditions === []) {
    return false;
  }

  $queryParts = [];

  foreach ($conditions as $column => $value) {
    if (!isValidSqlIdentifier((string) $column)) {
      return false;
    }

    $queryParts[] = $value === null
    ? "`{$column}` IS NULL"
    : "`{$column}` = :{$column}";
  }

  $STMT_fetchUserRecord = "SELECT 1 FROM `{$table}` WHERE " . implode(' AND ', $queryParts) . " LIMIT 1";

  $maxRetriesForCheckingUserRecord = 3;
  for ($currentAttemptForCheckingUserRecord = 0; 
        $currentAttemptForCheckingUserRecord < $maxRetriesForCheckingUserRecord; 
        $currentAttemptForCheckingUserRecord++) {
    try {
      $fetchUserRecord = $db->prepare($STMT_fetchUserRecord);

      foreach ($conditions as $key => $value) {
        if (!is_null($value)) {
          $fetchUserRecord->bindValue(':' . $key, $value, getPdoParamType($value));
        }
      }

      $fetchUserRecord->execute();
      return $fetchUserRecord->fetchColumn() !== false;
    }
    catch(PDOException $ex) {
      if(!isRetryablePdoException($ex) || ($currentAttemptForCheckingUserRecord === $maxRetriesForCheckingUserRecord - 1)) {
        return false;
      }
      
      sleep(5);
    }
  }

  return false;
}

# Fetches a single user record from a table based on a column value; returns null on invalid input or query failure.
function fetchUserRecord(PDO $db, string $tname, string $cname, mixed $cvalue): ?array
{
  if (!isValidSqlIdentifier($tname) || !isValidSqlIdentifier($cname)) {
    return null;
  }

  $currentAttemptForFetchingUserRecord = 0;
  $maxRetriesForFetchingUserRecord = 3;

  for (
    $currentAttemptForFetchingUserRecord = 0;
    $currentAttemptForFetchingUserRecord < $maxRetriesForFetchingUserRecord;
    $currentAttemptForFetchingUserRecord++
  ) {
    try {
      $STMT_fetchUserRecord  = $db->prepare("SELECT * FROM `{$tname}` WHERE `{$cname}` = :cvalue LIMIT 1");
      $STMT_fetchUserRecord->bindValue(':cvalue', $cvalue, getPdoParamType($cvalue));
      $STMT_fetchUserRecord->execute();

      $userRecord = $STMT_fetchUserRecord->fetch(PDO::FETCH_ASSOC);
      return $userRecord ?: null;
    } catch (PDOException $ex) {
      if (!isRetryablePdoException($ex) || ($currentAttemptForFetchingUserRecord >= $maxRetriesForFetchingUserRecord)) {
        return null;
      }

      sleep(5);
    }
  }

  return null;
}

# Fetches a matching record from multiple tables and merges non-empty fields; retries on transient DB errors, returns null if none found or invalid input.
function fetchUserRecordsFromMultipleTables(PDO $db, array $tables, array $criteria): ?array
{
  if ($criteria === []) {
    return null;
  }

  $maxRetriesForFetchingUserRecords = 3;
  $mergedUserRecord = [];

  foreach ($tables as $table) {
    if (!isValidSqlIdentifier((string) $table)) {
      continue;
    }

    $currentAttemptForFetchingUserRecords = 0;

    while ($currentAttemptForFetchingUserRecords < $maxRetriesForFetchingUserRecords) {
      try {
        $whereParts = [];

        foreach ($criteria as $column => $value) {
          if (!isValidSqlIdentifier((string) $column)) {
            return null;
          }

          $whereParts[] = $value === null
            ? "`{$column}` IS NULL"
            : "`{$column}` = :{$column}";
        }

        $STMT_fetchUserRecord = "SELECT * FROM `$table` WHERE " . implode(' AND ', $whereParts) . " LIMIT 1";
        $fetchUserRecord = $db->prepare($STMT_fetchUserRecord);

        foreach ($criteria as $column => $value) {
          if ($value === null) {
            continue;
          }

          $fetchUserRecord->bindValue(':' . $column, $value, getPdoParamType($value));
        }

        $fetchUserRecord->execute();
        $row = $fetchUserRecord->fetch(PDO::FETCH_ASSOC);

        if ($row !== false) {
          foreach ($row as $column => $value) {
            if (!array_key_exists($column, $mergedUserRecord) || is_null($mergedUserRecord[$column]) || checkForEquality($mergedUserRecord[$column], '', 'strict')) {
              $mergedUserRecord[$column] = $value;
            }
          }
        }

        break;
      } catch (PDOException $ex) {
        $currentAttemptForFetchingUserRecords++;

        if (!isRetryablePdoException($ex) || ($currentAttemptForFetchingUserRecords >= $maxRetriesForFetchingUserRecords)) {
          break;
        }

        sleep(5);
      }
    }
  }

  return $mergedUserRecord !== [] ? $mergedUserRecord : null;
}

# Retrieves a user record by role and lookup column with retry logic; returns null on failure or if not found.
function fetchUserRecordByRoleAndLookup(PDO $db, string $role, string $lookupColumn, mixed $lookupValue, bool $composite = true): ?array
{
  $roleMap = getRoleDatabaseMap($role);

  if (is_null($roleMap) || !isValidSqlIdentifier($lookupColumn)) {
    return null;
  }

  if ($composite) {
    return fetchUserRecordsFromMultipleTables($db, getTableArray($role), [$lookupColumn => $lookupValue]);
  } else {
    return fetchUserRecord($db, $roleMap['details_table'], $lookupColumn, $lookupValue);
  }
}

# Retrieves the 'ACTIVE_BATCHLIST' configuration with retry logic; returns null on failure or if not found.
function retrieveActiveBatchlist(PDO $db): ?array
{
  $currentAttemptForRetrieveActiveBatchlist = 0;
  $maxRetriesForRetrieveActiveBatchlist = 3;

  while ($currentAttemptForRetrieveActiveBatchlist < $maxRetriesForRetrieveActiveBatchlist) {
    try {
      $retrieveActiveBatchlist  = $db->prepare(
        "SELECT * FROM app_configurations 
              WHERE parameter = :parameter 
              LIMIT 1"
      );
      $retrieveActiveBatchlist->bindValue(':parameter', 'active_batchlist', PDO::PARAM_STR);
      $retrieveActiveBatchlist->execute();

      $result = $retrieveActiveBatchlist->fetch(PDO::FETCH_ASSOC);
      return $result ?: null;
    } catch (PDOException $ex) {
      if (!isRetryablePdoException($ex) || ($currentAttemptForRetrieveActiveBatchlist >= $maxRetriesForRetrieveActiveBatchlist)) {
        return null;
      }
    }

    $currentAttemptForRetrieveActiveBatchlist++;
    sleep(5);
  }

  return null;
}

# Retrieves the 'APP_STATUS' configuration with retry logic; returns null on failure or if not found.
function retrieveAppStatus(PDO $db): ?array
{
  $currentAttemptForRetrieveAppStatus = 0;
  $maxRetriesForRetrieveAppStatus = 3;

  while ($currentAttemptForRetrieveAppStatus < $maxRetriesForRetrieveAppStatus) {
    try {
      $retrieveAppStatus  = $db->prepare(
        "SELECT * FROM app_configurations 
              WHERE parameter = :parameter 
              LIMIT 1"
      );
      $retrieveAppStatus->bindValue(':parameter', 'app_status', PDO::PARAM_STR);
      $retrieveAppStatus->execute();

      $result = $retrieveAppStatus->fetch(PDO::FETCH_ASSOC);
      return $result ?: null;
    } catch (PDOException $ex) {
      if (!isRetryablePdoException($ex) || ($currentAttemptForRetrieveAppStatus >= $maxRetriesForRetrieveAppStatus)) {
        return null;
      }
    }

    $currentAttemptForRetrieveAppStatus++;
    sleep(5);
  }

  return null;
}

# Retrieves the 'ACTIVE_SUBJECTLIST' configuration with retry logic; returns null on failure or if not found.
function retrieveActiveSubjectlist(PDO $db): ?array
{
  $currentAttemptForRetrieveActiveSubjectlist = 0;
  $maxRetriesForRetrieveActiveSubjectlist = 3;

  while ($currentAttemptForRetrieveActiveSubjectlist < $maxRetriesForRetrieveActiveSubjectlist) {
    try {
      $retrieveActiveSubjectlist  = $db->prepare(
        "SELECT * FROM app_configurations 
              WHERE parameter = :parameter 
              LIMIT 1"
      );
      $retrieveActiveSubjectlist->bindValue(':parameter', 'active_subjectlist', PDO::PARAM_STR);
      $retrieveActiveSubjectlist->execute();

      $result = $retrieveActiveSubjectlist->fetch(PDO::FETCH_ASSOC);
      return $result ?: null;
    } catch (PDOException $ex) {
      if (!isRetryablePdoException($ex) || ($currentAttemptForRetrieveActiveSubjectlist >= $maxRetriesForRetrieveActiveSubjectlist)) {
        return null;
      }
    }

    $currentAttemptForRetrieveActiveSubjectlist++;
    sleep(5);
  }

  return null;
}
?>