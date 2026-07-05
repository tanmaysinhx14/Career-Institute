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
      'student' => [
        ['query' => 'DELETE FROM test_scores WHERE student_usercode = :usercode', 'params' => [':usercode']],
        ['query' => 'DELETE FROM email_records WHERE email_usercode = :usercode', 'params' => [':usercode']],
        ['query' => 'DELETE FROM app_errorLog WHERE error_usercode = :usercode', 'params' => [':usercode']],
      ],
      'faculty' => [
        ['query' => 'DELETE FROM class_records WHERE faculty_usercode = :usercode', 'params' => [':usercode']],
        ['query' => 'DELETE FROM class_record_payments WHERE faculty_usercode = :usercode1 OR paid_by_usercode = :usercode2', 'params' => [':usercode1', ':usercode2']],
        ['query' => 'DELETE FROM email_records WHERE email_usercode = :usercode', 'params' => [':usercode']],
        ['query' => 'DELETE FROM app_errorLog WHERE error_usercode = :usercode', 'params' => [':usercode']]
      ],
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

        if (!empty($db2Statements)) {
          $db2->beginTransaction();
          $db2Started = true;

          foreach ($db2Statements as $statementData) {
            $stmt = $db2->prepare(query: $statementData['query']);
            foreach ($statementData['params'] as $paramName) {
              $stmt->bindValue(param: $paramName, value: $usercode);
            }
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
    return false;
  }
?>