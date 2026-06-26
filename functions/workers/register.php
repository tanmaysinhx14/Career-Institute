<?php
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
          setToast(message: 'Error occurred while Registering User. Contact Admin.', type: 'danger');
          logAppError(db: $db2, usercode: null, url: getCurrentURL(), type: 'DATABASE', desc: 'Error occurred while Registering Student: ' . $ex->getMessage());
          return false;
        }
      }

      if ($currentAttemptForLoggingApprovalUser === $maxAttemptsForLoggingApprovalUser) {
        setToast(message: 'Error occurred while Registering User. Contact Admin.', type: 'danger');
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
   * @return bool
   */
  function sendRegistrationActivationMail(PDO $db2, string $enteredEmail, string $mailBody, string $mailAltBody): bool {
    $mail = createConfiguredMailer(db: $db2, usercode: null);

    try {
      $mail->addAddress(address: $enteredEmail);
    }
    catch (Exception $ex) {
      logAppError(db: $db2, usercode: null, url: getCurrentURL(), type: 'MAIL', desc: 'Error occurred while Registering Student: ' . $ex->getMessage());
      setToast(message: 'Error occurred while parsing email details.', type: 'danger');
      return false;
    }

    $mail->isHTML();
    $mail->Subject = 'Account Creation Successful | Career Institute';
    $mail->Body = $mailBody;
    $mail->AltBody = $mailAltBody;

    $maxAttemptsForSendingRegistrationMail = 3;

    for ($currentAttemptForSendingRegistrationMail = 1; $currentAttemptForSendingRegistrationMail <= $maxAttemptsForSendingRegistrationMail; $currentAttemptForSendingRegistrationMail++) {
      try {
        if ($mail->send()) {
          return true;
        }
      }
      catch (Exception $ex) {
        if (!isRetryableSmtpFailure(mail: $mail)) {
          logAppError(db: $db2, usercode: null, url: getCurrentURL(), type: 'MAIL', desc: 'Error occurred while Sending Activation Mail: ' . $ex->getMessage());
          return false;
        }
      }

      if ($currentAttemptForSendingRegistrationMail === $maxAttemptsForSendingRegistrationMail) {
        return false;
      }

      sleep(seconds: 2 ** $currentAttemptForSendingRegistrationMail);
    }

    return false;
  }
