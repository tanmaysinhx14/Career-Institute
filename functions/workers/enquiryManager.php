<?php
  /**
   * Submit a new enquiry record.
   *
   * @param PDO $db1
   * @param PDO $db2
   * @param string $type
   * @param string $category
   * @param string $meta
   * @param string $currentUsercode
   * @return void
   */
  function submitEnquiryRecord(PDO $db1, PDO $db2, string $type, string $category, string $meta, string $currentUsercode): void {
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

        setToast(message: 'Enquiry submitted successfully!', type: 'success', duration: 5000);
        return;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          setToast(message: ERR_ENQR_DB_W_001['public_msg'], type: 'danger', duration: 6000, errorCode: ERR_ENQR_DB_W_001['code']);
          logAppError(
            db: $db2,
            errorCode: ERR_ENQR_DB_W_001,
            usercode: $currentUsercode,
            userRole: !is_null(value: $currentUsercode) ? getUserRoleUsingUsercode(usercode: $currentUsercode) : null,
            url: getCurrentURL(),
            detail: $ex->getMessage()
          );
          return;
        }
      }

      if ($currentAttemptForSubmittingEnquiry === $maxAttemptsForSubmittingEnquiry) {
        setToast(message: ERR_ENQR_DB_W_001['public_msg'], type: 'danger', duration: 6000, errorCode: ERR_ENQR_DB_W_001['code']);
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
   * @param string $currentUsercode
   * @return void
   */
  function updateEnquiryRecord(PDO $db1, PDO $db2, int $editId, string $editType, string $editCat, string $meta, string $currentUsercode): void {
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

        setToast(message: 'Enquiry updated successfully.', type: 'success', duration: 5000);
        return;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          setToast(message: ERR_ENQR_DB_W_002['public_msg'], type: 'danger', duration: 6000, errorCode: ERR_ENQR_DB_W_002['code']);
          logAppError(
            db: $db2,
            errorCode: ERR_ENQR_DB_W_002,
            usercode: $currentUsercode,
            userRole: !is_null(value: $currentUsercode) ? getUserRoleUsingUsercode(usercode: $currentUsercode) : null,
            url: getCurrentURL(),
            detail: $ex->getMessage()
          );
          return;
        }
      }

      if ($currentAttemptForUpdatingEnquiry === $maxAttemptsForUpdatingEnquiry) {
        setToast(message: ERR_ENQR_DB_W_002['public_msg'], type: 'danger', duration: 6000, errorCode: ERR_ENQR_DB_W_002['code']);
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
   * @param string $currentUsercode
   * @return void
   */
  function deleteEnquiryRecord(PDO $db1, PDO $db2, int $deleteId, string $currentUsercode): void {
    $maxAttemptsForDeletingEnquiry = 3;

    for ($currentAttemptForDeletingEnquiry = 1; $currentAttemptForDeletingEnquiry <= $maxAttemptsForDeletingEnquiry; $currentAttemptForDeletingEnquiry++) {
      try {
        $STMT_deleteEnquiry = 'DELETE FROM enquiry_details
                              WHERE enquiry_id = :id
                              LIMIT 1';
        $deleteEnquiry = $db1->prepare(query: $STMT_deleteEnquiry);
        $deleteEnquiry->bindValue(param: ':id', value: $deleteId, type: PDO::PARAM_INT);
        $deleteEnquiry->execute();

        setToast(message: 'Enquiry deleted successfully.', type: 'success', duration: 5000);
        return;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          setToast(message: ERR_ENQR_DB_W_003['public_msg'], type: 'danger', duration: 6000, errorCode: ERR_ENQR_DB_W_003['code']);
          logAppError(
            db: $db2,
            errorCode: ERR_ENQR_DB_W_003,
            usercode: $currentUsercode,
            userRole: !is_null(value: $currentUsercode) ? getUserRoleUsingUsercode(usercode: $currentUsercode) : null,
            url: getCurrentURL(),
            detail: $ex->getMessage()
          );
          return;
        }
      }

      if ($currentAttemptForDeletingEnquiry === $maxAttemptsForDeletingEnquiry) {
        setToast(message: ERR_ENQR_DB_W_003['public_msg'], type: 'danger', duration: 6000, errorCode: ERR_ENQR_DB_W_003['code']);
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
   * @param string $currentUsercode
   * @return void
   */
  function toggleEnquiryReviewedStatus(PDO $db1, PDO $db2, int $toggleId, int $newStatus, string $currentUsercode): void {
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

        setToast(message: 'Status updated.', type: 'success', duration: 4000);
        return;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          setToast(message: ERR_ENQR_DB_W_004['public_msg'], type: 'danger', duration: 6000, errorCode: ERR_ENQR_DB_W_004['code']);
          logAppError(
            db: $db2,
            errorCode: ERR_ENQR_DB_W_004,
            usercode: $currentUsercode,
            userRole: !is_null(value: $currentUsercode) ? getUserRoleUsingUsercode(usercode: $currentUsercode) : null,
            url: getCurrentURL(),
            detail: $ex->getMessage()
          );
          return;
        }
      }

      if ($currentAttemptForTogglingEnquiryReviewedStatus === $maxAttemptsForTogglingEnquiryReviewedStatus) {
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
   * @param string $currentUsercode
   * @return array
   */
  function fetchEnquiryRecords(PDO $db1, PDO $db2, string $currentUsercode): array {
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
            db: $db2,
            errorCode: ERR_ENQR_DB_R_001,
            usercode: $currentUsercode,
            userRole: !is_null(value: $currentUsercode) ? getUserRoleUsingUsercode(usercode: $currentUsercode) : null,
            url: getCurrentURL(),
            detail: 'Error fetching Enquiry Records: ' . $ex->getMessage()
          );
          return [];
        }
      }

      if ($currentAttemptForFetchingEnquiryRecords === $maxAttemptsForFetchingEnquiryRecords) {
        return [];
      }

      sleep(seconds: 2 ** $currentAttemptForFetchingEnquiryRecords);
    }

    return [];
  }
