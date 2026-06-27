<?php
  /**
   * @param PDO $db
   * @param array $activeBatchlist
   * @return void
   */
  function updateActiveBatchlist(PDO $db, array $activeBatchlist): void {
    $maxAttemptsForUpdatingActiveBatchlist = 3;

    for ($currentAttemptForUpdatingActiveBatchlist = 1;
         $currentAttemptForUpdatingActiveBatchlist <= $maxAttemptsForUpdatingActiveBatchlist;
         $currentAttemptForUpdatingActiveBatchlist++) {
      try {
        $updateActiveBatchlist = $db->prepare(
          query: 'UPDATE app_configurations
                  SET value = :value
                  WHERE parameter = :parameter'
        );
        $updateActiveBatchlist->bindValue(param: ':value', value: json_encode(value: $activeBatchlist));
        $updateActiveBatchlist->bindValue(param: ':parameter', value: 'active_batchlist');

        $updateActiveBatchlist->execute();

        setToast(message: 'Batchlist Updated Successfully.', type: 'success');
        return;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          setToast(message: ERR_CFGR_DB_W_001['public_msg'], type: 'danger', errorCode: ERR_CFGR_DB_W_001['code']);
          logAppError(
            db: $db,
            errorCode: ERR_CFGR_DB_W_001,
            usercode: $_SESSION['usercode'],
            userRole: getUserRoleUsingUsercode(usercode: $_SESSION['usercode']),
            url: getCurrentURL(),
            detail: 'Error occurred while Updating Batchlist: ' . $ex->getMessage()
          );
          return;
        }
      }

      if ($currentAttemptForUpdatingActiveBatchlist === $maxAttemptsForUpdatingActiveBatchlist) {
        return;
      }

      sleep(seconds: 2 ** $currentAttemptForUpdatingActiveBatchlist);
    }
  }

  /**
   * @param PDO $db
   * @param string $newStatus
   * @return void
   */
  function updateAppStatus(PDO $db, string $newStatus): void {
    $maxAttemptsForUpdatingAppStatus = 3;

    for ($currentAttemptForUpdatingAppStatus = 1;
      $currentAttemptForUpdatingAppStatus <= $maxAttemptsForUpdatingAppStatus;
      $currentAttemptForUpdatingAppStatus++) {
      try {
        $STMT_updateAppStatus = 'UPDATE app_configurations
                               SET value = :value
                               WHERE parameter = :parameter';

        $updateAppStatus = $db->prepare(query: $STMT_updateAppStatus);
        $updateAppStatus->bindValue(param: ':value', value: $newStatus);
        $updateAppStatus->bindValue(param: ':parameter', value: 'app_status');
        $updateAppStatus->execute();

        setToast(message: 'App Status Updated Successfully.', type: 'success');
        return;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          setToast(message: ERR_CFGR_DB_W_002['public_msg'], type: 'danger', errorCode: ERR_CFGR_DB_W_002['code']);
          logAppError(
            db: $db,
            errorCode: ERR_CFGR_DB_W_002,
            usercode: $_SESSION['usercode'],
            userRole: getUserRoleUsingUsercode(usercode: $_SESSION['usercode']),
            url: getCurrentURL(),
            detail: 'Error occurred while Updating App Status: ' . $ex->getMessage()
          );
          return;
        }
      }

      if ($currentAttemptForUpdatingAppStatus === $maxAttemptsForUpdatingAppStatus) {
        return;
      }

      sleep(seconds: 2 ** $currentAttemptForUpdatingAppStatus);
    }
  }

  /**
   * @param PDO $db
   * @param array $activeSubjectlist
   * @return void
   */
  function updateActiveSubjectList(PDO $db, array $activeSubjectlist): void {
    $maxAttemptsForUpdatingActiveSubjectList = 3;

    for ($currentAttemptForUpdatingActiveSubjectList = 1;
      $currentAttemptForUpdatingActiveSubjectList <= $maxAttemptsForUpdatingActiveSubjectList;
      $currentAttemptForUpdatingActiveSubjectList++) {
      try {
        $STMT_updateActiveSubjectList = 'UPDATE app_configurations
                                      SET value = :value
                                      WHERE parameter = :parameter';

        $updateActiveSubjectList = $db->prepare(query: $STMT_updateActiveSubjectList);
        $updateActiveSubjectList->bindValue(param: ':value', value: json_encode(value: $activeSubjectlist));
        $updateActiveSubjectList->bindValue(param: ':parameter', value: 'active_subjectlist');

        $updateActiveSubjectList->execute();

        setToast(message: 'Subject list Updated Successfully.', type: 'success');
        return;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          setToast(message: ERR_CFGR_DB_W_003['public_msg'], type: 'danger', errorCode: ERR_CFGR_DB_W_003['code']);
          logAppError(
            db: $db,
            errorCode: ERR_CFGR_DB_W_003,
            usercode: $_SESSION['usercode'],
            userRole: getUserRoleUsingUsercode(usercode: $_SESSION['usercode']),
            url: getCurrentURL(),
            detail: 'Error occurred while Updating Subject list: ' . $ex->getMessage()
          );
          return;
        }
      }

      if ($currentAttemptForUpdatingActiveSubjectList === $maxAttemptsForUpdatingActiveSubjectList) {
        return;
      }

      sleep(seconds: 2 ** $currentAttemptForUpdatingActiveSubjectList);
    }
  }

  function checkForActiveBatches(array $currentActiveBatches, string $batchToCheck): ?bool {
    foreach ($currentActiveBatches as $activeBatch) {
      if (checkForEquality(value1: $activeBatch, value2: $batchToCheck, equalityType: 'strict')) {
        return true;
      }
    }
    return false;
  }
