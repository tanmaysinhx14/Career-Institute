<?php
  /**
   * @param string $enteredEmail
   * @param string $enteredNewPassword
   * @param string $enteredConfirmPassword
   * @param PDO $db2
   * @param string $enteredBatch
   * @param string $enteredName
   * @param string $enteredFatherName
   * @return bool
   */
  function checkRegistrationFormFieldsValidation(string $enteredEmail, string $enteredNewPassword, string $enteredConfirmPassword, PDO $db2, string $enteredBatch, string $enteredName, string $enteredFatherName): bool {
    return validateEmail(email: $enteredEmail)
              &&
           validatePassword(password: $enteredNewPassword)
              &&
           validatePassword(password: $enteredConfirmPassword)
              &&
           checkForEquality(value1: $enteredNewPassword, value2: $enteredConfirmPassword, equalityType: 'strict')
              &&
           validateBatch(db2: $db2, batchToCheck: $enteredBatch)
              &&
           validateRequiredFormFields(fields: [$enteredName, $enteredFatherName]);
  }

  /**
   * @param PDO $db1
   * @param string $enteredEmail
   * @param PDO $db2
   * @return bool
   */
  function checkForDuplicateAccounts(PDO $db1, string $enteredEmail, PDO $db2): bool {
    return !checkUserRecord(db1: $db1, tname: 'approval_users', conditions: ['approval_email' => $enteredEmail], db2: $db2)
              &&
           !checkUserRecord(db1: $db1, tname: 'student_details', conditions: ['student_email' => $enteredEmail], db2: $db2);
  }

  /**
   * Insert a student registration approval request.
   *
   * @param PDO $db1
   * @param PDO $db2
   * @param string $enteredEmail
   * @param string $hashedPassword
   * @param string $generatedCode
   * @param string $enteredName
   * @param string $enteredFatherName
   * @param string $enteredBatch
   * @param string $registrationIpAddress
   * @param string $approvalTimestamp
   * @return bool
   */
    function logApprovalUser(PDO $db1, PDO $db2, string $enteredEmail, string $hashedPassword, string $generatedCode, string $enteredName, string $enteredFatherName, string $enteredBatch, string $registrationIpAddress, string $approvalTimestamp): bool {
      $maxAttemptsForLoggingApprovalUser = 3;

      for ($currentAttemptForLoggingApprovalUser = 1; $currentAttemptForLoggingApprovalUser <= $maxAttemptsForLoggingApprovalUser; $currentAttemptForLoggingApprovalUser++) {
        try {
          $db1->beginTransaction();

          $STMT_logApprovalUser = 'INSERT INTO approval_users
                                    (approval_email, approval_password, approval_code, approval_name, approval_father_name, approval_batch_details, approval_IP_address, approval_timestamp)
                                  VALUES
                                    (:approval_email, :approval_password, :approval_code, :approval_name, :approval_father_name, :approval_batch_details, :approval_IP_address, :approval_timestamp)';
          $logApprovalUser = $db1->prepare(query: $STMT_logApprovalUser);
          $logApprovalUser->bindValue(param: ':approval_email', value: $enteredEmail);
          $logApprovalUser->bindValue(param: ':approval_password', value: $hashedPassword);
          $logApprovalUser->bindValue(param: ':approval_code', value: $generatedCode);
          $logApprovalUser->bindValue(param: ':approval_name', value: $enteredName);
          $logApprovalUser->bindValue(param: ':approval_father_name', value: $enteredFatherName);
          $logApprovalUser->bindValue(param: ':approval_batch_details', value: $enteredBatch);
          $logApprovalUser->bindValue(param: ':approval_IP_address', value: $registrationIpAddress);
          $logApprovalUser->bindValue(param: ':approval_timestamp', value: $approvalTimestamp);
          $logApprovalUser->execute();

          $isRegistrationEmailQueued = queueStudentRegistrationEmail(db2: $db2, usercode: $generatedCode, email: $enteredEmail, refCode: $generatedCode);

          if (!$isRegistrationEmailQueued) {
            $db1->rollBack();

            if ($currentAttemptForLoggingApprovalUser === $maxAttemptsForLoggingApprovalUser) {
              logAppError(
                db2: $db2, 
                errorCode: ERR_REGS_ML_S_001, 
                usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
                userRole: !empty($_SESSION['usercode']) ? getUserRoleUsingUsercode(usercode: $_SESSION['usercode']) : null,
                url: getCurrentURL(), 
                detail: 'Failed to queue student registration email.'
              );
              setToast(message: ERR_REGS_ML_S_001['public_msg'], type: 'danger', errorCode: ERR_REGS_ML_S_001['code']);
              return false;
            }

            sleep(seconds: 2 ** $currentAttemptForLoggingApprovalUser);
            continue;
          }

          $db1->commit();
          return true;

        } catch (PDOException $ex) {
          if ($db1->inTransaction()) {
            $db1->rollBack();
          }

          if (!isRetryablePdoException(ex: $ex)) {
            logAppError(
              db2: $db2,
              errorCode: ERR_REGS_DB_W_001,
              usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
              userRole: !empty($_SESSION['usercode']) ? getUserRoleUsingUsercode(usercode: $_SESSION['usercode']) : null,
              url: getCurrentURL(),
              detail: 'Error occurred while Registering Student: ' . $ex->getMessage())
            ;
            setToast(message: ERR_REGS_DB_W_001['public_msg'], type: 'danger', errorCode: ERR_REGS_DB_W_001['code']);
            return false;
          }
        }

        if ($currentAttemptForLoggingApprovalUser === $maxAttemptsForLoggingApprovalUser) {
          logAppError(
            db2: $db2, 
            errorCode: ERR_REGS_DB_W_002, 
            usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
            userRole: !empty($_SESSION['usercode']) ? getUserRoleUsingUsercode(usercode: $_SESSION['usercode']) : null,
            url: getCurrentURL(), 
            detail: 'Error occurred while Registering Student: Max retry attempts exhausted.'
          );
          setToast(message: ERR_REGS_DB_W_002['public_msg'], type: 'danger', errorCode: ERR_REGS_DB_W_002['code']);
          return false;
        }

        sleep(seconds: 2 ** $currentAttemptForLoggingApprovalUser);
      }

      return false;
    }
