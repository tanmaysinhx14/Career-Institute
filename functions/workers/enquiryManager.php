<?php
  /**
   * Submit a new enquiry record.
   *
   * @param PDO $db1
   * @param PDO $db2
   * @param string $type
   * @param string $category
   * @param string $meta
   * @return void
   */
  function submitEnquiryRecord(PDO $db1, PDO $db2, string $type, string $category, string $meta): void {
    $maxAttemptsForSubmittingEnquiry = 3;

    for ($currentAttemptForSubmittingEnquiry = 1; $currentAttemptForSubmittingEnquiry <= $maxAttemptsForSubmittingEnquiry; $currentAttemptForSubmittingEnquiry++) {
      try {
        $STMT_submitEnquiry = 'INSERT INTO enquiry_details (enquiry_type, enquiry_category, enquiry_metadata, enquiry_timestamp)
                              VALUES (:t, :c, :m, :ts)';
        $submitEnquiry = $db1->prepare(query: $STMT_submitEnquiry);
        $submitEnquiry->bindValue(param: ':t', value: $type);
        $submitEnquiry->bindValue(param: ':c', value: $category);
        $submitEnquiry->bindValue(param: ':m', value: $meta);
        $submitEnquiry->bindValue(param: ':ts', value: getCurrentTimestamp());
        $submitEnquiry->execute();

        setToast(message: 'Enquiry submitted successfully!', type: 'success');
        return;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_ENQR_DB_W_001,
            usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
            userRole: getUserRoleUsingUsercode(usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null),
            url: getCurrentURL(),
            detail: 'Error inserting Enquiry Record: ' . $ex->getMessage()
          );
          setToast(message: ERR_ENQR_DB_W_001['public_msg'], type: 'danger', errorCode: ERR_ENQR_DB_W_001['code']);
          return;
        }
      }

      if ($currentAttemptForSubmittingEnquiry === $maxAttemptsForSubmittingEnquiry) {
        logAppError(
          db2: $db2,
          errorCode: ERR_ENQR_DB_W_002,
          usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
          userRole: getUserRoleUsingUsercode(usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null),
          url: getCurrentURL(),
          detail: 'Error inserting Enquiry Record: Max retry attempts exhausted.'
        );
        setToast(message: ERR_ENQR_DB_W_002['public_msg'], type: 'danger', errorCode: ERR_ENQR_DB_W_002['code']);
        return;
      }
      sleep(seconds: 2 ** $currentAttemptForSubmittingEnquiry);
    }
  }

  /**
   * Update an existing enquiry record.
   *
   * @param PDO $db1
   * @param PDO $db2
   * @param int $editId
   * @param string $editType
   * @param string $editCat
   * @param string $meta
   * @return void
   */
  function updateEnquiryRecord(PDO $db1, PDO $db2, int $editId, string $editType, string $editCat, string $meta): void {
    $maxAttemptsForUpdatingEnquiry = 3;

    for ($currentAttemptForUpdatingEnquiry = 1; $currentAttemptForUpdatingEnquiry <= $maxAttemptsForUpdatingEnquiry; $currentAttemptForUpdatingEnquiry++) {
      try {
        $STMT_updateEnquiry = 'UPDATE enquiry_details
                              SET enquiry_type = :t, enquiry_category = :c, enquiry_metadata = :m
                              WHERE enquiry_id = :id
                              LIMIT 1';
        $updateEnquiry = $db1->prepare(query: $STMT_updateEnquiry);
        $updateEnquiry->bindValue(param: ':t', value: $editType);
        $updateEnquiry->bindValue(param: ':c', value: $editCat);
        $updateEnquiry->bindValue(param: ':m', value: $meta);
        $updateEnquiry->bindValue(param: ':id', value: $editId, type: PDO::PARAM_INT);
        $updateEnquiry->execute();

        setToast(message: 'Enquiry updated successfully.', type: 'success');
        return;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_ENQR_DB_W_003,
            usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
            userRole: getUserRoleUsingUsercode(usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null),
            url: getCurrentURL(),
            detail: 'Error updating enquiry record: ' . $ex->getMessage()
          );
          setToast(message: ERR_ENQR_DB_W_003['public_msg'], type: 'danger', errorCode: ERR_ENQR_DB_W_003['code']);
          return;
        }
      }

      if ($currentAttemptForUpdatingEnquiry === $maxAttemptsForUpdatingEnquiry) {
        logAppError(
          db2: $db2,
          errorCode: ERR_ENQR_DB_W_004,
          usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
          userRole: getUserRoleUsingUsercode(usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null),
          url: getCurrentURL(),
          detail: 'Error updating enquiry record: Max retry attempts exhausted.'
        );
        setToast(message: ERR_ENQR_DB_W_004['public_msg'], type: 'danger', errorCode: ERR_ENQR_DB_W_004['code']);
        return;
      }

      sleep(seconds: 2 ** $currentAttemptForUpdatingEnquiry);
    }
  }

  /**
   * Delete an enquiry record.
   *
   * @param PDO $db1
   * @param PDO $db2
   * @param int $deleteId
   * @return void
   */
  function deleteEnquiryRecord(PDO $db1, PDO $db2, int $deleteId): void {
    $maxAttemptsForDeletingEnquiry = 3;

    for ($currentAttemptForDeletingEnquiry = 1; $currentAttemptForDeletingEnquiry <= $maxAttemptsForDeletingEnquiry; $currentAttemptForDeletingEnquiry++) {
      try {
        $STMT_deleteEnquiry = 'DELETE FROM enquiry_details
                              WHERE enquiry_id = :id
                              LIMIT 1';
        $deleteEnquiry = $db1->prepare(query: $STMT_deleteEnquiry);
        $deleteEnquiry->bindValue(param: ':id', value: $deleteId, type: PDO::PARAM_INT);
        $deleteEnquiry->execute();

        setToast(message: 'Enquiry deleted successfully.', type: 'success');
        return;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_ENQR_DB_W_005,
            usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
            userRole: getUserRoleUsingUsercode(usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null),
            url: getCurrentURL(),
            detail: 'Error deleting enquiry record: ' . $ex->getMessage()
          );
          setToast(message: ERR_ENQR_DB_W_005['public_msg'], type: 'danger', errorCode: ERR_ENQR_DB_W_005['code']);
          return;
        }
      }

      if ($currentAttemptForDeletingEnquiry === $maxAttemptsForDeletingEnquiry) {
        logAppError(
          db2: $db2,
          errorCode: ERR_ENQR_DB_W_006,
          usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
          userRole: getUserRoleUsingUsercode(usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null),
          url: getCurrentURL(),
          detail: 'Error deleting enquiry record: Max retry attempts exhausted.'
        );
        setToast(message: ERR_ENQR_DB_W_006['public_msg'], type: 'danger', errorCode: ERR_ENQR_DB_W_006['code']);
        return;
      }

      sleep(seconds: 2 ** $currentAttemptForDeletingEnquiry);
    }
  }

  /**
   * Toggle an enquiry reviewed status.
   *
   * @param PDO $db1
   * @param PDO $db2
   * @param int $toggleId
   * @param int $newStatus
   * @return void
   */
  function toggleEnquiryReviewedStatus(PDO $db1, PDO $db2, int $toggleId, int $newStatus): void {
    $maxAttemptsForTogglingEnquiryReviewedStatus = 3;

    for ($currentAttemptForTogglingEnquiryReviewedStatus = 1; $currentAttemptForTogglingEnquiryReviewedStatus <= $maxAttemptsForTogglingEnquiryReviewedStatus; $currentAttemptForTogglingEnquiryReviewedStatus++) {
      try {
        $STMT_toggleEnquiryReviewedStatus = 'UPDATE enquiry_details
                                            SET enquiry_has_been_previewed = :s
                                            WHERE enquiry_id = :id
                                            LIMIT 1';
        $toggleEnquiryReviewedStatus = $db1->prepare(query: $STMT_toggleEnquiryReviewedStatus);
        $toggleEnquiryReviewedStatus->bindValue(param: ':s', value: $newStatus, type: PDO::PARAM_INT);
        $toggleEnquiryReviewedStatus->bindValue(param: ':id', value: $toggleId, type: PDO::PARAM_INT);
        $toggleEnquiryReviewedStatus->execute();

        setToast(message: 'Status updated.', type: 'success');
        return;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_ENQR_DB_W_007,
            usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
            userRole: getUserRoleUsingUsercode(usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null),
            url: getCurrentURL(),
            detail: 'Error updating enquiry status: ' . $ex->getMessage()
          );
          setToast(message: ERR_ENQR_DB_W_007['public_msg'], type: 'danger', errorCode: ERR_ENQR_DB_W_007['code']);
          return;
        }
      }

      if ($currentAttemptForTogglingEnquiryReviewedStatus === $maxAttemptsForTogglingEnquiryReviewedStatus) {
        logAppError(
          db2: $db2,
          errorCode: ERR_ENQR_DB_W_008,
          usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
          userRole: getUserRoleUsingUsercode(usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null),
          url: getCurrentURL(),
          detail: 'Error updating enquiry status: Max retry attempts exhausted.'
        );
        setToast(message: ERR_ENQR_DB_W_008['public_msg'], type: 'danger', errorCode: ERR_ENQR_DB_W_008['code']);
        return;
      }

      sleep(seconds: 2 ** $currentAttemptForTogglingEnquiryReviewedStatus);
    }
  }

  /**
   * Fetch all enquiry records.
   *
   * @param PDO $db1
   * @param PDO $db2
   * @return array
   */
  function fetchEnquiryRecords(PDO $db1, PDO $db2): array {
    $maxAttemptsForFetchingEnquiryRecords = 3;

    for ($currentAttemptForFetchingEnquiryRecords = 1; $currentAttemptForFetchingEnquiryRecords <= $maxAttemptsForFetchingEnquiryRecords; $currentAttemptForFetchingEnquiryRecords++) {
      try {
        $STMT_fetchEnquiryRecords = 'SELECT *
                                    FROM enquiry_details
                                    ORDER BY enquiry_timestamp DESC';
        $fetchEnquiryRecords = $db1->query(query: $STMT_fetchEnquiryRecords);

        return $fetchEnquiryRecords->fetchAll(mode: PDO::FETCH_ASSOC) ?: [];
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_ENQR_DB_R_001,
            usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
            userRole: getUserRoleUsingUsercode(usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null),
            url: getCurrentURL(),
            detail: 'Error fetching Enquiry Records: ' . $ex->getMessage()
          );
          setToast(message: ERR_ENQR_DB_R_001['public_msg'], type: 'danger', errorCode: ERR_ENQR_DB_R_001['code']);
          return [];
        }
      }

      if ($currentAttemptForFetchingEnquiryRecords === $maxAttemptsForFetchingEnquiryRecords) {
        logAppError(
          db2: $db2,
          errorCode: ERR_ENQR_DB_R_002,
          usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
          userRole: getUserRoleUsingUsercode(usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null),
          url: getCurrentURL(),
          detail: 'Error fetching Enquiry Records: ' . $ex->getMessage()
        );
        setToast(message: ERR_ENQR_DB_R_002['public_msg'], type: 'danger', errorCode: ERR_ENQR_DB_R_002['code']);
        return [];
      }

      sleep(seconds: 2 ** $currentAttemptForFetchingEnquiryRecords);
    }

    return [];
  }
