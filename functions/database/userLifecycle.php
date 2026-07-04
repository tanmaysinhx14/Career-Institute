<?php
  /**
   * Purge every reference to a user (student or faculty) across DB1 and DB2.
   * Single source of truth for account deletion — replaces the two divergent
   * deletion paths in userManager.php and deleteDeactivatedUsers.php.
   *
   * @param PDO $db1
   * @param PDO $db2
   * @param string $role 'student' | 'faculty'
   * @param string $usercode
   * @return bool
   */
  function purgeUserEverywhere(PDO $db1, PDO $db2, string $role, string $usercode): bool {
    $roleMap = getRoleDatabaseMap(userRole: $role);
    if (is_null(value: $roleMap) || $usercode === '') {
      return false;
    }

    $db1Tables = [$roleMap['device_table'], $roleMap['config_table'], $roleMap['timestamps_table']];

    $db2Statements = match ($role) {
      'student' => ['DELETE FROM test_scores WHERE student_usercode = :usercode', 'DELETE FROM email_records WHERE email_usercode = :usercode', 'DELETE FROM app_errorLog WHERE error_usercode = :usercode',],
      'faculty' => ['DELETE FROM class_records WHERE faculty_usercode = :usercode', 'DELETE FROM class_record_payments WHERE faculty_usercode = :usercode OR paid_by_usercode = :usercode', 'DELETE FROM email_records WHERE email_usercode = :usercode', 'DELETE FROM app_errorLog WHERE error_usercode = :usercode',],
      default   => [],
    };

    $maxAttemptsForPurgingUser = 3;

    for ($currentAttemptForPurgingUser = 1; $currentAttemptForPurgingUser <= $maxAttemptsForPurgingUser; $currentAttemptForPurgingUser++) {
      $db1Started = false;
      $db2Started = false;

      try {
        $db1->beginTransaction();
        $db1Started = true;

        foreach ($db1Tables as $table) {
          $stmt = $db1->prepare(query: "DELETE FROM `$table` WHERE `{$roleMap['usercode_column']}` = :usercode");
          $stmt->bindValue(param: ':usercode', value: $usercode);
          $stmt->execute();
        }

        $stmt = $db1->prepare(query: "DELETE FROM `{$roleMap['details_table']}` WHERE `{$roleMap['usercode_column']}` = :usercode LIMIT 1");
        $stmt->bindValue(param: ':usercode', value: $usercode);
        $stmt->execute();

        // DB2 is a separate connection/engine — cannot join the DB1 transaction.
        // Committed only after DB1 succeeds; on DB2 failure, DB1 is rolled back too,
        // so a partial purge never becomes visible.
        if (!empty($db2Statements)) {
          $db2->beginTransaction();
          $db2Started = true;

          foreach ($db2Statements as $sql) {
            $stmt = $db2->prepare(query: $sql);
            $stmt->bindValue(param: ':usercode', value: $usercode);
            $stmt->execute();
          }
        }

        if ($db2Started) {
          $db2->commit();
        }
        $db1->commit();

        return true;
      }
      catch (PDOException $ex) {
        if ($db2Started && $db2->inTransaction()) {
          $db2->rollBack();
        }
        if ($db1Started && $db1->inTransaction()) {
          $db1->rollBack();
        }

        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2, errorCode: ERR_FUNC_DB_T_001, usercode: $usercode, userRole: $role, url: getCurrentURL(), detail: 'purgeUserEverywhere failed for ' . $role . ': ' . $ex->getMessage());
          return false;
        }
      }
      if ($currentAttemptForPurgingUser === $maxAttemptsForPurgingUser) {
        logAppError(
          db2: $db2, errorCode: ERR_FUNC_DB_T_002, usercode: $usercode, userRole: $role, url: getCurrentURL(), detail: 'purgeUserEverywhere retries exhausted for ' . $role);
        return false;
      }

      sleep(seconds: 2 ** $currentAttemptForPurgingUser);
    }
    return false; // Defense for Return Type
  }