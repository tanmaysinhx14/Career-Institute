<?php
  /** Fetch notification records for admin display.
   * @param PDO $db2
   * @param string|null $currentUsercode
   * @return array
   */
  function fetchNotificationRecords(PDO $db2, ?string $currentUsercode): array {
    $maxAttemptsForFetchingNotificationRecords = 3;
    for ($currentAttemptForFetchingNotificationRecords = 1;
         $currentAttemptForFetchingNotificationRecords <= $maxAttemptsForFetchingNotificationRecords;
         $currentAttemptForFetchingNotificationRecords++) {
      try {
        $fetchNotificationRecords = $db2->query(
          query: 'SELECT id,
                         notification_heading,
                         notification_subheading,
                         notification_expire_timestamp,
                         notification_user_role,
                         notification_batch_value
                  FROM notification_records
                  ORDER BY id DESC'
        );
        return $fetchNotificationRecords->fetchAll(mode: PDO::FETCH_ASSOC) ?: [];
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_NOTF_DB_R_001,
            usercode: $currentUsercode,
            userRole: !is_null(value: $currentUsercode) ? getUserRoleUsingUsercode(usercode: $currentUsercode) : null,
            url: getCurrentURL(),
            detail: 'Error fetching notification records: ' . $ex->getMessage()
          );
          setToast(message: ERR_NOTF_DB_R_001['public_msg'], type: 'danger', errorCode: ERR_NOTF_DB_R_001['code']);
          return [];
        }
      }

      if ($currentAttemptForFetchingNotificationRecords === $maxAttemptsForFetchingNotificationRecords) {
        logAppError(
          db2: $db2,
          errorCode: ERR_NOTF_DB_R_002,
          usercode: $currentUsercode,
          userRole: !is_null(value: $currentUsercode) ? getUserRoleUsingUsercode(usercode: $currentUsercode) : null,
          url: getCurrentURL(),
          detail: 'Error fetching notification records: Max retry attempts exhausted.'
        );
        setToast(message: ERR_NOTF_DB_R_002['public_msg'], type: 'danger', errorCode: ERR_NOTF_DB_R_002['code']);
        return [];
      }
      sleep(seconds: 2 ** $currentAttemptForFetchingNotificationRecords);
    }

    return []; // Defense for Return Type
  }

  /** Create a notification record.
   * @param PDO $db2
   * @param string $notificationHeading
   * @param string $notificationSubheading
   * @param string $notificationExpiry
   * @param string $notificationRole
   * @param string $batchValue
   * @return void
   */
  function createNotificationRecord(PDO $db2, string $notificationHeading, string $notificationSubheading, string $notificationExpiry, string $notificationRole, string $batchValue): void {
    $maxAttemptsForInsertingNotificationRecord = 3;

    for ($currentAttemptForInsertingNotificationRecord = 1; $currentAttemptForInsertingNotificationRecord <= $maxAttemptsForInsertingNotificationRecord; $currentAttemptForInsertingNotificationRecord++) {
      try {
        $STMT_insertNotificationRecord = 'INSERT INTO notification_records (notification_heading, notification_subheading, notification_expire_timestamp, notification_user_role, notification_batch_value)
                                                                    VALUES (:heading, :subheading, :expiry, :role, :batches)';
        $insertNotificationRecord = $db2->prepare(query: $STMT_insertNotificationRecord);
        $insertNotificationRecord->bindValue(param: ':heading', value: $notificationHeading);
        $insertNotificationRecord->bindValue(param: ':subheading', value: $notificationSubheading);
        $insertNotificationRecord->bindValue(param: ':expiry', value: $notificationExpiry);
        $insertNotificationRecord->bindValue(param: ':role', value: $notificationRole);
        $insertNotificationRecord->bindValue(param: ':batches', value: $batchValue);
        $insertNotificationRecord->execute();

        setToast(message: 'Notification created successfully.', type: 'success');
        return;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_NOTF_DB_W_001,
            usercode: $_SESSION['usercode'] ?? null,
            userRole: $_SESSION['role'] ?? null,
            url: getCurrentURL(),
            detail: 'Error creating notification: ' . $ex->getMessage()
          );
          setToast(message: ERR_NOTF_DB_W_001['public_msg'], type: 'danger', errorCode: ERR_NOTF_DB_W_001['code']);
          return;
        }
      }

      if ($currentAttemptForInsertingNotificationRecord === $maxAttemptsForInsertingNotificationRecord) {
        logAppError(
          db2: $db2,
          errorCode: ERR_NOTF_DB_W_002,
          usercode: $_SESSION['usercode'] ?? null,
          userRole: $_SESSION['role'] ?? null,
          url: getCurrentURL(),
          detail: 'Error creating notification: Max retry attempts exhausted.'
        );
        setToast(message: ERR_NOTF_DB_W_002['public_msg'], type: 'danger', errorCode: ERR_NOTF_DB_W_002['code']);
        return;
      }
      sleep(seconds: 2 ** $currentAttemptForInsertingNotificationRecord);
    }
  }

  /** Update a notification record.
   * @param PDO $db2
   * @param int $notificationEditID
   * @param string $notificationHeading
   * @param string $notificationSubheading
   * @param string $notificationExpiry
   * @param string $notificationRole
   * @param string $batchValue
   * @return void
   */
  function updateNotificationRecord(PDO $db2, int $notificationEditID, string $notificationHeading, string $notificationSubheading, string $notificationExpiry, string $notificationRole, string $batchValue): void {
    $maxAttemptsForUpdatingNotificationRecord = 3;

    for ($currentAttemptForUpdatingNotificationRecord = 1; $currentAttemptForUpdatingNotificationRecord <= $maxAttemptsForUpdatingNotificationRecord; $currentAttemptForUpdatingNotificationRecord++) {
      try {
        $STMT_updateNotificationRecord = 'UPDATE notification_records
                          SET notification_heading = :heading,
                              notification_subheading = :subheading,
                              notification_expire_timestamp = :expiry,
                              notification_user_role = :role,
                              notification_batch_value = :batches
                          WHERE id = :id
                          LIMIT 1';
        $updateNotificationRecord = $db2->prepare(query: $STMT_updateNotificationRecord);
        $updateNotificationRecord->bindValue(param: ':heading', value: $notificationHeading);
        $updateNotificationRecord->bindValue(param: ':subheading', value: $notificationSubheading);
        $updateNotificationRecord->bindValue(param: ':expiry', value: $notificationExpiry);
        $updateNotificationRecord->bindValue(param: ':role', value: $notificationRole);
        $updateNotificationRecord->bindValue(param: ':batches', value: $batchValue);
        $updateNotificationRecord->bindValue(param: ':id', value: $notificationEditID, type: PDO::PARAM_INT);
        $updateNotificationRecord->execute();

        setToast(message: 'Notification updated successfully.', type: 'success');
        return;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_NOTF_DB_W_003,
            usercode: $_SESSION['usercode'] ?? null,
            userRole: $_SESSION['role'] ?? null,
            url: getCurrentURL(),
            detail: 'Error updating notification: ' . $ex->getMessage()
          );
          setToast(message: ERR_NOTF_DB_W_003['public_msg'], type: 'danger', errorCode: ERR_NOTF_DB_W_003['code']);
          return;
        }
      }

      if ($currentAttemptForUpdatingNotificationRecord === $maxAttemptsForUpdatingNotificationRecord) {
        logAppError(
          db2: $db2,
          errorCode: ERR_NOTF_DB_W_004,
          usercode: $_SESSION['usercode'] ?? null,
          userRole: $_SESSION['role'] ?? null,
          url: getCurrentURL(),
          detail: 'Error updating notification: Max retry attempts exhausted.'
        );
        setToast(message: ERR_NOTF_DB_W_004['public_msg'], type: 'danger', errorCode: ERR_NOTF_DB_W_004['code']);
        return;
      }

      sleep(seconds: 2 ** $currentAttemptForUpdatingNotificationRecord);
    }
  }

  /** Delete a notification record.
   * @param PDO $db2
   * @param int $notificationDeleteID
   * @return void
   */
  function deleteNotificationRecord(PDO $db2, int $notificationDeleteID): void {
    $maxAttemptsForDeletingNotificationRecord = 3;

    for ($currentAttemptForDeletingNotificationRecord = 1; $currentAttemptForDeletingNotificationRecord <= $maxAttemptsForDeletingNotificationRecord; $currentAttemptForDeletingNotificationRecord++) {
      try {
        $STMT_deleteNotificationRecord = 'DELETE FROM notification_records WHERE id = :id LIMIT 1';
        $deleteNotificationRecord = $db2->prepare(query: $STMT_deleteNotificationRecord);
        $deleteNotificationRecord->bindValue(param: ':id', value: $notificationDeleteID, type: PDO::PARAM_INT);
        $deleteNotificationRecord->execute();

        setToast(message: 'Notification deleted successfully.', type: 'success');
        return;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_NOTF_DB_W_005,
            usercode: $_SESSION['usercode'] ?? null,
            userRole: $_SESSION['role'] ?? null,
            url: getCurrentURL(),
            detail: 'Error deleting notification: ' . $ex->getMessage()
          );
          setToast(message: ERR_NOTF_DB_W_005['public_msg'], type: 'danger', errorCode: ERR_NOTF_DB_W_005['code']);
          return;
        }
      }

      if ($currentAttemptForDeletingNotificationRecord === $maxAttemptsForDeletingNotificationRecord) {
        logAppError(
          db2: $db2,
          errorCode: ERR_NOTF_DB_W_006,
          usercode: $_SESSION['usercode'] ?? null,
          userRole: $_SESSION['role'] ?? null,
          url: getCurrentURL(),
          detail: 'Error deleting notification: Max retry attempts exhausted.'
        );
        setToast(message: ERR_NOTF_DB_W_006['public_msg'], type: 'danger', errorCode: ERR_NOTF_DB_W_006['code']);
        return;
      }
      sleep(seconds: 2 ** $currentAttemptForDeletingNotificationRecord);
    }
  }