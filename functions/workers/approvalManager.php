<?php
  /**
   * @param PDO $db1
   * @param PDO $db2
   * @return array
   */
  function fetchApprovalRecords(PDO $db1, PDO $db2): array {
    $maxRetriesForRetrieveApprovalRecords = 3;
    for ($currentAttemptForRetrievingApprovalRecords = 1; $currentAttemptForRetrievingApprovalRecords <= $maxRetriesForRetrieveApprovalRecords; $currentAttemptForRetrievingApprovalRecords++) {
      try {
        $retrieveApprovalsList = $db1->prepare(
          query: 'SELECT * FROM approval_users 
                  ORDER BY approval_rate_limiting_timestamp DESC');
        $retrieveApprovalsList->execute();

        return $retrieveApprovalsList->fetchAll(mode: PDO::FETCH_ASSOC);
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_APPR_DB_R_001,
            usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
            userRole: !empty($_SESSION['usercode']) ? getUserRoleUsingUsercode(usercode: $_SESSION['usercode']) : null,
            url: getCurrentURL(),
            detail: 'Error fetching Approval Records: ' . $ex->getMessage()
          );
          setToast(message: ERR_APPR_DB_R_001['public_msg'], type: 'danger', errorCode: ERR_APPR_DB_R_001['code']);
          return [];
        }
      }
      if ($currentAttemptForRetrievingApprovalRecords === $maxRetriesForRetrieveApprovalRecords) {
        logAppError(
          db2: $db2,
          errorCode: ERR_APPR_DB_R_002,
          usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
          userRole: !empty($_SESSION['usercode']) ? getUserRoleUsingUsercode(usercode: $_SESSION['usercode']) : null,
          url: getCurrentURL(),
          detail: 'Error fetching Approval Records: Max retry attempts exhausted.'
        );
        setToast(message: ERR_APPR_DB_R_002['public_msg'], type: 'danger', errorCode: ERR_APPR_DB_R_002['code']);
        return [];
      }
      sleep(seconds: 2 ** $currentAttemptForRetrievingApprovalRecords);
    }
    return []; // Defense for Return Type
  }

  /**
   * @param PDO $db1
   * @param mixed $approvedEmail
   * @param mixed $approvedName
   * @param mixed $approvedPassword
   * @param mixed $approvedFatherName
   * @param mixed $approvedBatchDetails
   * @param PDO $db2
   * @return void
   */
  function approveStudentRecord(PDO $db1, mixed $approvedEmail, mixed $approvedName, mixed $approvedPassword, mixed $approvedFatherName, mixed $approvedBatchDetails, PDO $db2): void {
    $maxAttemptsForApprovingUser = 3;

    for ($currentAttemptForApprovingUser = 1; $currentAttemptForApprovingUser <= $maxAttemptsForApprovingUser; $currentAttemptForApprovingUser++) {
      try {
        $db1->beginTransaction();

        $STMT_insertStudentDetails = 'INSERT INTO student_details (student_email, student_name, student_password, student_father_name, student_batch_details)
                                    VALUES (:student_email, :student_name, :student_password, :student_father_name, :student_batch_details)';
        $insertStudentDetails = $db1->prepare(query: $STMT_insertStudentDetails);
        $insertStudentDetails->bindValue(param: ':student_email', value: $approvedEmail);
        $insertStudentDetails->bindValue(param: ':student_name', value: $approvedName);
        $insertStudentDetails->bindValue(param: ':student_password', value: $approvedPassword);
        $insertStudentDetails->bindValue(param: ':student_father_name', value: $approvedFatherName);
        $insertStudentDetails->bindValue(param: ':student_batch_details', value: $approvedBatchDetails);
        $insertStudentDetails->execute();

        $studentID = (int)$db1->lastInsertId();
        $generatedUserCode = generateUserCode(userRole: 'student', id: $studentID);

        $STMT_updateStudentDetails = 'UPDATE student_details
                                    SET student_usercode = :student_usercode
                                    WHERE student_id = :student_id
                                    LIMIT 1';
        $updateStudentDetails = $db1->prepare(query: $STMT_updateStudentDetails);
        $updateStudentDetails->bindValue(param: ':student_usercode', value: $generatedUserCode);
        $updateStudentDetails->bindValue(param: ':student_id', value: $studentID, type: PDO::PARAM_INT);
        $updateStudentDetails->execute();

        $STMT_insertStudentConfigurations = 'INSERT INTO student_configurations (student_id, student_usercode, student_email, student_account_activation_status, student_has_updated_username, student_has_updated_account_profile, student_has_updated_password, student_has_opted_email_communication, student_malpractice_counter)
                                           VALUES (:student_id, :student_usercode, :student_email, 1, 0, 0, 1, 1, 0)';
        $insertStudentConfigurations = $db1->prepare(query: $STMT_insertStudentConfigurations);
        $insertStudentConfigurations->bindValue(param: ':student_id', value: $studentID, type: PDO::PARAM_INT);
        $insertStudentConfigurations->bindValue(param: ':student_usercode', value: $generatedUserCode);
        $insertStudentConfigurations->bindValue(param: ':student_email', value: $approvedEmail);
        $insertStudentConfigurations->execute();

        $generatedCurrentTimestamp = getCurrentTimestamp();

        $STMT_insertStudentTimestamps = 'INSERT INTO student_timestamps (student_id, student_usercode, student_email, student_account_creation_timestamp, student_batch_updating_timestamp)
                                       VALUES (:student_id, :student_usercode, :student_email, :student_account_creation_timestamp, :student_batch_updating_timestamp)';
        $insertStudentTimestamps = $db1->prepare(query: $STMT_insertStudentTimestamps);
        $insertStudentTimestamps->bindValue(param: ':student_id', value: $studentID, type: PDO::PARAM_INT);
        $insertStudentTimestamps->bindValue(param: ':student_usercode', value: $generatedUserCode);
        $insertStudentTimestamps->bindValue(param: ':student_email', value: $approvedEmail);
        $insertStudentTimestamps->bindValue(param: ':student_account_creation_timestamp', value: $generatedCurrentTimestamp);
        $insertStudentTimestamps->bindValue(param: ':student_batch_updating_timestamp', value: $generatedCurrentTimestamp);
        $insertStudentTimestamps->execute();

        $STMT_deleteApprovalRecord = 'DELETE FROM approval_users
                                   WHERE approval_email = :approval_email
                                   LIMIT 1';
        $deleteApprovalRecord = $db1->prepare(query: $STMT_deleteApprovalRecord);
        $deleteApprovalRecord->bindValue(param: ':approval_email', value: $approvedEmail);
        $deleteApprovalRecord->execute();

        if(!queueStudentAccountCreationEmail(db2: $db2, usercode: $generatedUserCode, email: $approvedEmail)) {
          $db1->rollback();

          if ($currentAttemptForApprovingUser === $maxAttemptsForApprovingUser) {
            logAppError(
              db2: $db2,
              errorCode: ERR_APPR_ML_S_001,
              usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
              userRole: !empty($_SESSION['usercode']) ? getUserRoleUsingUsercode(usercode: $_SESSION['usercode']) : null,
              url: getCurrentURL(),
              detail: 'Approval success mail sent fails.'
            );
            setToast(message: ERR_APPR_ML_S_001['public_msg'], type: 'danger', errorCode: ERR_APPR_ML_S_001['code']);
            return;
          }
          sleep(seconds: 2 ** $currentAttemptForApprovingUser);
          continue;
        }

        $db1->commit();

        setToast(message: 'Student approved successfully.', type: 'success');
        return;
      }
      catch (PDOException $ex) {
        if ($db1->inTransaction()) $db1->rollBack();

        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_APPR_DB_W_001,
            usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
            userRole: !empty($_SESSION['usercode']) ? getUserRoleUsingUsercode(usercode: $_SESSION['usercode']) : null,
            url: getCurrentURL(),
            detail: 'Error approving student: ' . $ex->getMessage()
          );
          setToast(message: ERR_APPR_DB_W_001['public_msg'], type: 'danger', errorCode: ERR_APPR_DB_W_001['code']);
          return;
        }
      }

      if ($currentAttemptForApprovingUser === $maxAttemptsForApprovingUser) {
        logAppError(
          db2: $db2,
          errorCode: ERR_APPR_DB_W_002,
          usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
          userRole: !empty($_SESSION['usercode']) ? getUserRoleUsingUsercode(usercode: $_SESSION['usercode']) : null,
          url: getCurrentURL(),
          detail: 'Error approving student: Max retry attempts exhausted.'
        );
        setToast(message: ERR_APPR_DB_W_002['public_msg'], type: 'danger', errorCode: ERR_APPR_DB_W_002['code']);
        return;
      }

      sleep(seconds: 2 ** $currentAttemptForApprovingUser);
    }
  }

  /**
   * @param PDO $db1
   * @param string $deleteEmail
   * @param PDO $db2
   * @return void
   */
  function deleteApprovalUser(PDO $db1, string $deleteEmail, PDO $db2): void {
    $maxAttemptsForDeletingApprovalUser = 3;
    for ($currentAttemptForDeletingApprovalUser = 1; $currentAttemptForDeletingApprovalUser <= $maxAttemptsForDeletingApprovalUser; $currentAttemptForDeletingApprovalUser++) {
      try {
        $deleteApprovalUser = $db1->prepare(
          query: 'DELETE FROM approval_users
                  WHERE approval_email = :email
                  LIMIT 1'
        );
        $deleteApprovalUser->bindValue(param: ':email', value: $deleteEmail);
        $deleteApprovalUser->execute();

        if ($deleteApprovalUser->rowCount() > 0) {
          setToast(message: 'Approval request deleted successfully.', type: 'success');
        }
        else {
          setToast(message: 'Record not found or already deleted.', type: 'danger');
        }
        return;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_APPR_DB_W_003,
            usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
            userRole: !empty($_SESSION['usercode']) ? getUserRoleUsingUsercode(usercode: $_SESSION['usercode']) : null,
            url: getCurrentURL(),
            detail: 'Error deleting approval record: ' . $ex->getMessage()
          );
          setToast(message: ERR_APPR_DB_W_003['public_msg'], type: 'danger', errorCode: ERR_APPR_DB_W_003['code']);
          return;
        }
      }

      if ($currentAttemptForDeletingApprovalUser === $maxAttemptsForDeletingApprovalUser) {
        logAppError(
          db2: $db2,
          errorCode: ERR_APPR_DB_W_004,
          usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
          userRole: !empty($_SESSION['usercode']) ? getUserRoleUsingUsercode(usercode: $_SESSION['usercode']) : null,
          url: getCurrentURL(),
          detail: 'Error deleting approval record: Max retry attempts exhausted.'
        );
        setToast(message: ERR_APPR_DB_W_004['public_msg'], type: 'success', errorCode: ERR_APPR_DB_W_004['code']);
        return;
      }

      sleep(seconds: 2 ** $currentAttemptForDeletingApprovalUser);
    }
  }
