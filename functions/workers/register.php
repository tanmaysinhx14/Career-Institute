<?php
  /**
   * @param string $enteredEmail
   * @param string $enteredNewPassword
   * @param string $enteredConfirmPassword
   * @param PDO|null $db2
   * @param string $enteredBatch
   * @param string $enteredName
   * @param string $enteredFatherName
   * @return bool
   */
  function checkRegistrationFormFieldsValidation(string $enteredEmail, string $enteredNewPassword, string $enteredConfirmPassword, ?PDO $db2, string $enteredBatch, string $enteredName, string $enteredFatherName): bool {
    return validateEmail(email: $enteredEmail) && validatePassword(password: $enteredNewPassword) && validatePassword(password: $enteredConfirmPassword) && checkForEquality(value1: $enteredNewPassword, value2: $enteredConfirmPassword, equalityType: 'strict') && validateBatch(db: $db2, batchToCheck: $enteredBatch) && validateRequiredFormFields(fields: [$enteredName, $enteredFatherName]);
  }

  /**
   * @param PDO|null $db1
   * @param string $enteredEmail
   * @return bool
   */
  function checkForDuplicateAccounts(?PDO $db1, string $enteredEmail): bool {
    return !checkUserRecord(db: $db1, table: 'approval_users', conditions: ['approval_email' => $enteredEmail]) && !checkUserRecord(db: $db1, table: 'student_details', conditions: ['student_email' => $enteredEmail]);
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

        return true;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          setToast(message: ERR_REGS_DB_W_001['public_msg'], type: 'danger', errorCode: ERR_REGS_DB_W_001['code']);
          logAppError(
            db: $db2,
            errorCode: ERR_REGS_DB_W_001,
            usercode: null,
            userRole: null,
            url: getCurrentURL(),
            detail: 'Error occurred while Registering Student: ' . $ex->getMessage()
          );
          return false;
        }
      }

      if ($currentAttemptForLoggingApprovalUser === $maxAttemptsForLoggingApprovalUser) {
        setToast(message: ERR_REGS_DB_W_001['public_msg'], type: 'danger', errorCode: ERR_REGS_DB_W_001['code']);
        return false;
      }

      sleep(seconds: 2 ** $currentAttemptForLoggingApprovalUser);
    }

    return false;
  }

  /**
   * Send the registration activation email.
   *
   * @param PDO $db2
   * @param string $enteredEmail
   * @param string $mailBody
   * @param string $mailAltBody
   * @return void
   */
  function sendRegistrationActivationMail(PDO $db2, string $enteredEmail, string $mailBody, string $mailAltBody): void {
    $mail = createConfiguredMailer(db: $db2, usercode: null);

    try {
      $mail->addAddress(address: $enteredEmail);
    }
    catch (Exception $ex) {
      logAppError(
        db: $db2,
        errorCode: ERR_REGS_ML_P_001,
        usercode: null,
        userRole: null,
        url: getCurrentURL(),
        detail: 'Error occurred while Registering Student: ' . $ex->getMessage()
      );
      setToast(message: ERR_REGS_ML_P_001['public_msg'], type: 'danger', errorCode: ERR_REGS_ML_P_001['code']);
      return;
    }

    $mail->isHTML();
    $mail->Subject = 'Account Creation Successful | Career Institute';
    $mail->Body = $mailBody;
    $mail->AltBody = $mailAltBody;

    $maxAttemptsForSendingRegistrationMail = 3;

    for ($currentAttemptForSendingRegistrationMail = 1; $currentAttemptForSendingRegistrationMail <= $maxAttemptsForSendingRegistrationMail; $currentAttemptForSendingRegistrationMail++) {
      try {
        if ($mail->send()) {
          return;
        }
      }
      catch (Exception $ex) {
        if (!isRetryableSmtpFailure(mail: $mail)) {
          logAppError(
            db: $db2,
            errorCode: ERR_REGS_ML_S_001,
            usercode: null,
            userRole: null,
            url: getCurrentURL(),
            detail: 'Error occurred while Sending Activation Mail: ' . $ex->getMessage()
          );
          return;
        }
      }

      if ($currentAttemptForSendingRegistrationMail === $maxAttemptsForSendingRegistrationMail) {
        return;
      }

      sleep(seconds: 2 ** $currentAttemptForSendingRegistrationMail);
    }
  }
