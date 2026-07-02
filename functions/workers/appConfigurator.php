<?php
  /**
   * @param PDO $db2
   * @param array $activeBatchlist
   * @return void
   */
  function updateActiveBatchlist(PDO $db2, array $activeBatchlist): void {
    $maxAttemptsForUpdatingActiveBatchlist = 3;

    for ($currentAttemptForUpdatingActiveBatchlist = 1;
         $currentAttemptForUpdatingActiveBatchlist <= $maxAttemptsForUpdatingActiveBatchlist;
         $currentAttemptForUpdatingActiveBatchlist++) {
      try {
        $updateActiveBatchlist = $db2->prepare(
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
          logAppError(
            db2: $db2,
            errorCode: ERR_CFGR_DB_W_001,
            usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
            userRole: !empty($_SESSION['usercode']) ? getUserRoleUsingUsercode(usercode: $_SESSION['usercode']) : null,
            url: getCurrentURL(),
            detail: 'Error updating Active Batchlist: ' . $ex->getMessage()
          );
          setToast(message: ERR_CFGR_DB_W_001['public_msg'], type: 'danger', errorCode: ERR_CFGR_DB_W_001['code']);
          return;
        }
      }

      if ($currentAttemptForUpdatingActiveBatchlist === $maxAttemptsForUpdatingActiveBatchlist) {
        logAppError(
          db2: $db2,
          errorCode: ERR_CFGR_DB_W_002,
          usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
          userRole: !empty($_SESSION['usercode']) ? getUserRoleUsingUsercode(usercode: $_SESSION['usercode']) : null,
          url: getCurrentURL(),
          detail: 'Error updating Active Batchlist: Max retry attempts exhausted.'
        );
        setToast(message: ERR_CFGR_DB_W_002['public_msg'], type: 'danger', errorCode: ERR_CFGR_DB_W_002['code']);
        return;
      }

      sleep(seconds: 2 ** $currentAttemptForUpdatingActiveBatchlist);
    }
  }

  /**
   * @param PDO $db2
   * @param string $newStatus
   * @return void
   */
  function updateAppStatus(PDO $db2, string $newStatus): void {
    $maxAttemptsForUpdatingAppStatus = 3;

    for ($currentAttemptForUpdatingAppStatus = 1;
      $currentAttemptForUpdatingAppStatus <= $maxAttemptsForUpdatingAppStatus;
      $currentAttemptForUpdatingAppStatus++) {
      try {
        $STMT_updateAppStatus = 'UPDATE app_configurations
                               SET value = :value
                               WHERE parameter = :parameter';

        $updateAppStatus = $db2->prepare(query: $STMT_updateAppStatus);
        $updateAppStatus->bindValue(param: ':value', value: $newStatus);
        $updateAppStatus->bindValue(param: ':parameter', value: 'app_status');
        $updateAppStatus->execute();

        setToast(message: 'App Status Updated Successfully.', type: 'success');
        return;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_CFGR_DB_W_003,
            usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
            userRole: !empty($_SESSION['usercode']) ? getUserRoleUsingUsercode(usercode: $_SESSION['usercode']) : null,
            url: getCurrentURL(),
            detail: 'Error updating App Status: ' . $ex->getMessage()
          );
          setToast(message: ERR_CFGR_DB_W_003['public_msg'], type: 'danger', errorCode: ERR_CFGR_DB_W_003['code']);
          return;
        }
      }

      if ($currentAttemptForUpdatingAppStatus === $maxAttemptsForUpdatingAppStatus) {
        logAppError(
          db2: $db2,
          errorCode: ERR_CFGR_DB_W_004,
          usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
          userRole: !empty($_SESSION['usercode']) ? getUserRoleUsingUsercode(usercode: $_SESSION['usercode']) : null,
          url: getCurrentURL(),
          detail: 'Error updating App Status: Max retry attempts exhausted.'
        );
        setToast(message: ERR_CFGR_DB_W_004['public_msg'], type: 'danger', errorCode: ERR_CFGR_DB_W_004['code']);
        return;
      }

      sleep(seconds: 2 ** $currentAttemptForUpdatingAppStatus);
    }
  }

  /**
   * @param PDO $db2
   * @param array $activeSubjectlist
   * @return void
   */
  function updateActiveSubjectList(PDO $db2, array $activeSubjectlist): void {
    $maxAttemptsForUpdatingActiveSubjectList = 3;

    for ($currentAttemptForUpdatingActiveSubjectList = 1;
      $currentAttemptForUpdatingActiveSubjectList <= $maxAttemptsForUpdatingActiveSubjectList;
      $currentAttemptForUpdatingActiveSubjectList++) {
      try {
        $STMT_updateActiveSubjectList = 'UPDATE app_configurations
                                      SET value = :value
                                      WHERE parameter = :parameter';

        $updateActiveSubjectList = $db2->prepare(query: $STMT_updateActiveSubjectList);
        $updateActiveSubjectList->bindValue(param: ':value', value: json_encode(value: $activeSubjectlist));
        $updateActiveSubjectList->bindValue(param: ':parameter', value: 'active_subjectlist');

        $updateActiveSubjectList->execute();

        setToast(message: 'Subject list Updated Successfully.', type: 'success');
        return;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_CFGR_DB_W_005,
            usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
            userRole: !empty($_SESSION['usercode']) ? getUserRoleUsingUsercode(usercode: $_SESSION['usercode']) : null,
            url: getCurrentURL(),
            detail: 'Error updating Subjectlist: ' . $ex->getMessage()
          );
          setToast(message: ERR_CFGR_DB_W_005['public_msg'], type: 'danger', errorCode: ERR_CFGR_DB_W_005['code']);
          return;
        }
      }

      if ($currentAttemptForUpdatingActiveSubjectList === $maxAttemptsForUpdatingActiveSubjectList) {
        logAppError(
          db2: $db2,
          errorCode: ERR_CFGR_DB_W_006,
          usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
          userRole: !empty($_SESSION['usercode']) ? getUserRoleUsingUsercode(usercode: $_SESSION['usercode']) : null,
          url: getCurrentURL(),
          detail: 'Error occurred while Updating Subjectlist: Max retry attempts exhausted.'
        );
        setToast(message: ERR_CFGR_DB_W_006['public_msg'], type: 'danger', errorCode: ERR_CFGR_DB_W_006['code']);
        return;
      }

      sleep(seconds: 2 ** $currentAttemptForUpdatingActiveSubjectList);
    }
  }

  /**
   * @param array $currentActiveBatches
   * @param string $batchToCheck
   * @return bool|null
   */
  function checkForActiveBatches(array $currentActiveBatches, string $batchToCheck): ?bool {
    foreach ($currentActiveBatches as $activeBatch) {
      if (checkForEquality(value1: $activeBatch, value2: $batchToCheck, equalityType: 'strict')) {
        return true;
      }
    }
    return false;
  }
