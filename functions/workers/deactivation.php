<?php
  /**
   * Queue a deactivation attempt notification for the current user.
   *
   * @param PDO $db2
   * @param string $role
   * @param array $userRecord
   * @return void
   */
  function queueDeactivationAttemptNotification(PDO $db2, string $role, array $userRecord): void {
    $roleMap = getRoleDatabaseMap(userRole: $role);

    if (is_null(value: $roleMap)) {
      return;
    }

    $currentUsercode = $userRecord[$roleMap['usercode_column']] ?? null;
    $currentUserEmail = $userRecord[$roleMap['email_column']] ?? null;

    if (!is_string(value: $currentUsercode) || $currentUsercode === '' || !is_string(value: $currentUserEmail) || $currentUserEmail === '') {
      return;
    }

    try {
      if (!queueDeactivationAttemptEmail(db2: $db2, usercode: $currentUsercode, email: $currentUserEmail)) {
        logAppError(
          db2: $db2,
          errorCode: ERR_DEAC_ML_S_001,
          usercode: $currentUsercode,
          userRole: getUserRoleUsingUsercode(usercode: $currentUsercode),
          url: getCurrentURL(),
          detail: 'Unable to queue new deactivation attempt email.'
        );
      }
    }
    catch (Throwable $ex) {
      logAppError(
        db2: $db2,
        errorCode: ERR_DEAC_ML_S_002,
        usercode: $currentUsercode,
        userRole: getUserRoleUsingUsercode(usercode: $currentUsercode),
        url: getCurrentURL(),
        detail: 'Error occurred while queueing new deactivation attempt email: ' . substr(string: $ex->getMessage(), offset: 0, length: 170)
      );
    }
  }

  /**
   * Deactivate the current student account.
   *
   * @param PDO $db1
   * @param PDO $db2
   * @param string $currentUsercode
   * @param string|null $activeSessionID
   * @param array $userRecord
   * @return void
   */
  function deactivateStudentAccount(PDO $db1, PDO $db2, string $currentUsercode, ?string $activeSessionID, array $userRecord): void {
    $maxAttemptsForDeactivatingUser = 3;
    for ($currentAttemptForDeactivatingUser = 1; $currentAttemptForDeactivatingUser <= $maxAttemptsForDeactivatingUser; $currentAttemptForDeactivatingUser++) {
      try {
        $db1->beginTransaction();

        $STMT_setActivationStatus = 'UPDATE student_configurations
                                    SET student_account_activation_status = :student_account_activation_status
                                    WHERE student_usercode = :student_usercode
                                    LIMIT 1';
        $setActivationStatus = $db1->prepare(query: $STMT_setActivationStatus);
        $setActivationStatus->bindValue(param: ':student_account_activation_status', value: 0, type: PDO::PARAM_INT);
        $setActivationStatus->bindValue(param: ':student_usercode', value: $currentUsercode);
        $setActivationStatus->execute();

        $STMT_updateDeactivationTimestamp = 'UPDATE student_timestamps
                                            SET student_account_deactivation_timestamp = :student_account_deactivation_timestamp
                                            WHERE student_usercode = :student_usercode
                                            LIMIT 1';
        $updateDeactivationTimestamp = $db1->prepare(query: $STMT_updateDeactivationTimestamp);
        $updateDeactivationTimestamp->bindValue(param: ':student_account_deactivation_timestamp', value: getCurrentTimestamp());
        $updateDeactivationTimestamp->bindValue(param: ':student_usercode', value: $currentUsercode);
        $updateDeactivationTimestamp->execute();

        $db1->commit();

        $currentUserRole = getUserRoleUsingUsercode(usercode: $currentUsercode);
        queueDeactivationAttemptNotification(db2: $db2, role: $currentUserRole, userRecord: $userRecord);
        deleteRememberMeData(db1: $db1, db2: $db2, role: $currentUserRole, usercode: $currentUsercode, sessionID: $activeSessionID);
        clearAuthenticationSession(destroySession: true);
        redirectTo(url: '../login/', duration: 3);
        // Redirect To Function is equivalent of using return; statement
      }
      catch (PDOException $ex) {
        if ($db1->inTransaction()) {
          $db1->rollBack();
        }

        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_DEAC_DB_W_001,
            usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
            userRole: !empty($_SESSION['usercode']) ? getUserRoleUsingUsercode(usercode: $_SESSION['usercode']) : null,
            url: getCurrentURL(),
            detail: 'Error occurred while Deactivating User: ' . $ex->getMessage()
          );
          setToast(message: ERR_DEAC_DB_W_001['public_msg'], type: 'danger', errorCode: ERR_DEAC_DB_W_001['code']);
          return;
        }
      }

      if ($currentAttemptForDeactivatingUser === $maxAttemptsForDeactivatingUser) {
        logAppError(
          db2: $db2,
          errorCode: ERR_DEAC_DB_W_002,
          usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
          userRole: !empty($_SESSION['usercode']) ? getUserRoleUsingUsercode(usercode: $_SESSION['usercode']) : null,
          url: getCurrentURL(),
          detail: 'Error occurred while Deactivating User: Max retry attempts exhausted.'
        );
        setToast(message: ERR_DEAC_DB_W_002['public_msg'], type: 'danger', errorCode: ERR_DEAC_DB_W_002['code']);
        return;
      }

      sleep(seconds: 2 ** $currentAttemptForDeactivatingUser);
    }
  }
