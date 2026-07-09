<?php
  /**
   * @param mixed $value
   * @return string|null
   */
  function ciNullableString(mixed $value): ?string {
    $value = trim(string: (string)($value ?? ''));
    return $value === '' ? null : $value;
  }

  /**
   * @param PDOStatement $stmt
   * @param string $parameter
   * @param string|null $value
   * @return void
   */
  function ciBindNullableString(PDOStatement $stmt, string $parameter, ?string $value): void {
    $stmt->bindValue(param: $parameter, value: $value, type: is_null(value: $value) ? PDO::PARAM_NULL : PDO::PARAM_STR);
  }

  /** Fetch student records for user management.
   * @param PDO $db
   * @param PDO $db2
   * @return array
   */
  function fetchStudentRecords(PDO $db, PDO $db2): array {
    $maxRetriesForFetchingStudentRecords = 3;
    for ($currentAttemptForFetchingStudentRecords = 1;
         $currentAttemptForFetchingStudentRecords <= $maxRetriesForFetchingStudentRecords;
         $currentAttemptForFetchingStudentRecords++) {
      try {
        $fetchStudentRecords = $db->query(
          query: 'SELECT sd.student_id,
                    sd.student_usercode,
                    sd.student_email,
                    sd.student_username,
                    sd.student_name,
                    sd.student_father_name,
                    sd.student_guardian_name,
                    sd.student_batch_details,
                    sd.student_school_name,
                    sd.student_bio,
                    sc.student_current_active_session,
                    sc.student_account_activation_status,
                    sc.student_has_updated_username,
                    sc.student_has_updated_account_profile,
                    sc.student_has_opted_email_communication,
                    sc.student_malpractice_counter,
                    st.student_account_creation_timestamp,
                    st.student_last_login_timestamp,
                    st.student_last_OTP_request_timestamp,
                    st.student_last_email_request_timestamp,
                    st.student_batch_updating_timestamp,
                    st.student_profile_updating_timestamp,
                    st.student_account_deactivation_timestamp
            FROM student_details sd
            LEFT JOIN student_configurations sc
              ON sd.student_id = sc.student_id
            LEFT JOIN student_timestamps st
              ON sd.student_id = st.student_id
            ORDER BY sd.student_id DESC');

        return $fetchStudentRecords->fetchAll(mode: PDO::FETCH_ASSOC) ?: [];
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_USRM_DB_R_001,
            usercode: $_SESSION['usercode'] ?? null,
            userRole: $_SESSION['role'] ?? null,
            url: getCurrentURL(),
            detail: 'Error fetching student records: ' . $ex->getMessage()
          );
          setToast(message: ERR_USRM_DB_R_001['public_msg'], type: 'danger', errorCode: ERR_USRM_DB_R_001['code']);
          return [];
        }
      }
      if ($currentAttemptForFetchingStudentRecords === $maxRetriesForFetchingStudentRecords) {
        logAppError(
          db2: $db2,
          errorCode: ERR_USRM_DB_R_002,
          usercode: $_SESSION['usercode'] ?? null,
          userRole: $_SESSION['role'] ?? null,
          url: getCurrentURL(),
          detail: 'Error fetching student records: Max retry attempts exhausted.'
        );
        setToast(message: ERR_USRM_DB_R_002['public_msg'], type: 'danger', errorCode: ERR_USRM_DB_R_002['code']);
        return [];
      }
      sleep(seconds: 2 ** $currentAttemptForFetchingStudentRecords);
    }
    return []; // Defense for Return Type
  }

  /** Fetch faculty records for user management.
   * @param PDO $db
   * @param PDO $db2
   * @return array
   */
  function fetchFacultyRecords(PDO $db, PDO $db2): array {
    $maxRetriesForFetchingFacultyRecords = 3;
    for ($currentAttemptForFetchingFacultyRecords = 1;
         $currentAttemptForFetchingFacultyRecords <= $maxRetriesForFetchingFacultyRecords;
         $currentAttemptForFetchingFacultyRecords++) {
      try {
        $fetchFacultyRecords = $db->query(
          query: 'SELECT fd.faculty_id,
                    fd.faculty_usercode,
                    fd.faculty_email,
                    fd.faculty_username,
                    fd.faculty_name,
                    fd.faculty_bio,
                    fc.faculty_current_active_session,
                    fc.faculty_account_activation_status,
                    fc.faculty_batch_subject_map,
                    fc.faculty_has_updated_username,
                    fc.faculty_has_updated_account_profile,
                    fc.faculty_has_opted_email_communication,
                    ft.faculty_account_activation_timestamp,
                    ft.faculty_account_creation_timestamp,
                    ft.faculty_last_login_timestamp,
                    ft.faculty_last_OTP_request_timestamp,
                    ft.faculty_last_email_request_timestamp
            FROM faculty_details fd
            LEFT JOIN faculty_configurations fc
              ON fd.faculty_id = fc.faculty_id
            LEFT JOIN faculty_timestamps ft
              ON fd.faculty_id = ft.faculty_id
            ORDER BY fd.faculty_id DESC');

        return $fetchFacultyRecords->fetchAll(mode: PDO::FETCH_ASSOC) ?: [];
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_USRM_DB_R_003,
            usercode: $_SESSION['usercode'] ?? null,
            userRole: $_SESSION['role'] ?? null,
            url: getCurrentURL(),
            detail: 'Error fetching faculty records: ' . $ex->getMessage()
          );
          setToast(message: ERR_USRM_DB_R_003['public_msg'], type: 'danger', errorCode: ERR_USRM_DB_R_003['code']);
          return [];
        }
      }
      if ($currentAttemptForFetchingFacultyRecords === $maxRetriesForFetchingFacultyRecords) {
        logAppError(
          db2: $db2,
          errorCode: ERR_USRM_DB_R_004,
          usercode: $_SESSION['usercode'] ?? null,
          userRole: $_SESSION['role'] ?? null,
          url: getCurrentURL(),
          detail: 'Error fetching faculty records: Max retry attempts exhausted.'
        );
        setToast(message: ERR_USRM_DB_R_004['public_msg'], type: 'danger', errorCode: ERR_USRM_DB_R_004['code']);
        return [];
      }
      sleep(seconds: 2 ** $currentAttemptForFetchingFacultyRecords);
    }
    return []; // Defense for Return Type
  }

  /** Fetch administrator records for user management.
   * @param PDO $db
   * @param PDO $db2
   * @return array
   */
  function fetchAdminRecords(PDO $db, PDO $db2): array {
    $maxRetriesForFetchingAdminRecords = 3;
    for ($currentAttemptForFetchingAdminRecords = 1;
         $currentAttemptForFetchingAdminRecords <= $maxRetriesForFetchingAdminRecords;
         $currentAttemptForFetchingAdminRecords++) {
      try {
        $fetchAdminRecords = $db->query(
          query: 'SELECT admin_id,
                    admin_usercode,
                    admin_email,
                    admin_username,
                    admin_name,
                    admin_bio,
                    admin_current_active_session
            FROM admin_details
            ORDER BY admin_id DESC');

        return $fetchAdminRecords->fetchAll(mode: PDO::FETCH_ASSOC) ?: [];
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_USRM_DB_R_005,
            usercode: $_SESSION['usercode'] ?? null,
            userRole: $_SESSION['role'] ?? null,
            url: getCurrentURL(),
            detail: 'Error fetching administrator records: ' . $ex->getMessage()
          );
          setToast(message: ERR_USRM_DB_R_005['public_msg'], type: 'danger', errorCode: ERR_USRM_DB_R_005['code']);
          return [];
        }
      }
      if ($currentAttemptForFetchingAdminRecords === $maxRetriesForFetchingAdminRecords) {
        logAppError(
          db2: $db2,
          errorCode: ERR_USRM_DB_R_006,
          usercode: $_SESSION['usercode'] ?? null,
          userRole: $_SESSION['role'] ?? null,
          url: getCurrentURL(),
          detail: 'Error fetching administrator records: Max retry attempts exhausted.'
        );
        setToast(message: ERR_USRM_DB_R_006['public_msg'], type: 'danger', errorCode: ERR_USRM_DB_R_006['code']);
        return [];
      }
      sleep(seconds: 2 ** $currentAttemptForFetchingAdminRecords);
    }
    return [];
  }

  /** Check whether another student record uses an email.
   * @param PDO $db1
   * @param string $email
   * @param int $studentId
   * @param PDO $db2
   * @return bool
   */
  function studentEmailExists(PDO $db1, string $email, int $studentId, PDO $db2): bool {
    $maxRetriesForCheckingStudentEmailRecord = 3;
    for ($currentAttemptForCheckingStudentEmailRecord = 1;
         $currentAttemptForCheckingStudentEmailRecord <= $maxRetriesForCheckingStudentEmailRecord;
         $currentAttemptForCheckingStudentEmailRecord++) {
      try {
        $checkForStudentEmailExistence = $db1->prepare(
          query: 'SELECT student_id 
                  FROM student_details 
                  WHERE student_email = :email 
                    AND student_id != :id 
                  LIMIT 1'
        );
        $checkForStudentEmailExistence->bindValue(param: ':email', value: $email);
        $checkForStudentEmailExistence->bindValue(param: ':id', value: $studentId, type: PDO::PARAM_INT);
        $checkForStudentEmailExistence->execute();

        return $checkForStudentEmailExistence->fetchColumn() !== false;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_USRM_DB_R_007,
            usercode: $_SESSION['usercode'] ?? null,
            userRole: $_SESSION['role'] ?? null,
            url: getCurrentURL(),
            detail: 'Error fetching student email record: ' . $ex->getMessage()
          );
          setToast(message: ERR_USRM_DB_R_007['public_msg'], type: 'danger', errorCode: ERR_USRM_DB_R_007['code']);
          return false;
        }
      }
      if ($currentAttemptForCheckingStudentEmailRecord === $maxRetriesForCheckingStudentEmailRecord) {
        logAppError(
          db2: $db2,
          errorCode: ERR_USRM_DB_R_008,
          usercode: $_SESSION['usercode'] ?? null,
          userRole: $_SESSION['role'] ?? null,
          url: getCurrentURL(),
          detail: 'Error fetching student email record: Max retry attempts exhausted.'
        );
        setToast(message: ERR_USRM_DB_R_008['public_msg'], type: 'danger', errorCode: ERR_USRM_DB_R_008['code']);
        return false;
      }
      sleep(seconds: 2 ** $currentAttemptForCheckingStudentEmailRecord);
    }
    return false; // Defense for Return Type
  }

  /** Check whether another student record uses a username.
   * @param PDO $db1
   * @param string $username
   * @param int $studentId
   * @param PDO $db2
   * @return bool
   */
  function studentUsernameExists(PDO $db1, string $username, int $studentId, PDO $db2): bool {
    $maxRetriesForCheckingStudentUsernameRecord = 3;
    for ($currentAttemptForCheckingStudentUsernameRecord = 1;
         $currentAttemptForCheckingStudentUsernameRecord <= $maxRetriesForCheckingStudentUsernameRecord;
         $currentAttemptForCheckingStudentUsernameRecord++) {
      try {
        $checkForStudentUsernameExistence = $db1->prepare(
          query: 'SELECT student_id 
                  FROM student_details 
                  WHERE student_username = :username 
                    AND student_id != :id 
                  LIMIT 1'
        );
        $checkForStudentUsernameExistence->bindValue(param: ':username', value: $username);
        $checkForStudentUsernameExistence->bindValue(param: ':id', value: $studentId, type: PDO::PARAM_INT);
        $checkForStudentUsernameExistence->execute();

        return $checkForStudentUsernameExistence->fetchColumn() !== false;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_USRM_DB_R_009,
            usercode: $_SESSION['usercode'] ?? null,
            userRole: $_SESSION['role'] ?? null,
            url: getCurrentURL(),
            detail: 'Error fetching student username record: ' . $ex->getMessage()
          );
          setToast(message: ERR_USRM_DB_R_009['public_msg'], type: 'danger', errorCode: ERR_USRM_DB_R_009['code']);
          return false;
        }
      }
      if ($currentAttemptForCheckingStudentUsernameRecord === $maxRetriesForCheckingStudentUsernameRecord) {
        logAppError(
          db2: $db2,
          errorCode: ERR_USRM_DB_R_010,
          usercode: $_SESSION['usercode'] ?? null,
          userRole: $_SESSION['role'] ?? null,
          url: getCurrentURL(),
          detail: 'Error fetching student username record: Max retry attempts exhausted.'
        );
        setToast(message: ERR_USRM_DB_R_010['public_msg'], type: 'danger', errorCode: ERR_USRM_DB_R_010['code']);
        return false;
      }
      sleep(seconds: 2 ** $currentAttemptForCheckingStudentUsernameRecord);
    }
    return false; // Defense for Return Type
  }

  /** Check whether another faculty record uses an email.
   * @param PDO $db1
   * @param string $email
   * @param int $facultyId
   * @param PDO $db2
   * @return bool
   */
  function facultyEmailExists(PDO $db1, string $email, int $facultyId, PDO $db2): bool {
    $maxRetriesForCheckingFacultyEmailRecord = 3;
    for ($currentAttemptForCheckingFacultyEmailRecord = 1;
      $currentAttemptForCheckingFacultyEmailRecord <= $maxRetriesForCheckingFacultyEmailRecord;
      $currentAttemptForCheckingFacultyEmailRecord++) {
      try {
        $checkForFacultyEmailExistence = $db1->prepare(
          query: 'SELECT faculty_id 
              FROM faculty_details 
              WHERE faculty_email = :email 
                AND faculty_id != :id 
              LIMIT 1'
        );
        $checkForFacultyEmailExistence->bindValue(param: ':email', value: $email);
        $checkForFacultyEmailExistence->bindValue(param: ':id', value: $facultyId, type: PDO::PARAM_INT);
        $checkForFacultyEmailExistence->execute();

        return $checkForFacultyEmailExistence->fetchColumn() !== false;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_USRM_DB_R_011,
            usercode: $_SESSION['usercode'] ?? null,
            userRole: $_SESSION['role'] ?? null,
            url: getCurrentURL(),
            detail: 'Error fetching faculty email record: ' . $ex->getMessage()
          );
          setToast(message: ERR_USRM_DB_R_011['public_msg'], type: 'danger', errorCode: ERR_USRM_DB_R_011['code']);
          return false;
        }
      }
      if ($currentAttemptForCheckingFacultyEmailRecord === $maxRetriesForCheckingFacultyEmailRecord) {
        logAppError(
          db2: $db2,
          errorCode: ERR_USRM_DB_R_012,
          usercode: $_SESSION['usercode'] ?? null,
          userRole: $_SESSION['role'] ?? null,
          url: getCurrentURL(),
          detail: 'Error fetching faculty email record: Max retry attempts exhausted.'
        );
        setToast(message: ERR_USRM_DB_R_012['public_msg'], type: 'danger', errorCode: ERR_USRM_DB_R_012['code']);
        return false;
      }
      sleep(seconds: 2 ** $currentAttemptForCheckingFacultyEmailRecord);
    }
    return false; // Defense for Return Type
  }

  /** Check whether another faculty record uses a username.
   * @param PDO $db1
   * @param string $username
   * @param int $facultyId
   * @param PDO $db2
   * @return bool
   */
  function facultyUsernameExists(PDO $db1, string $username, int $facultyId, PDO $db2): bool {
    $maxRetriesForCheckingFacultyUsernameRecord = 3;
    for ($currentAttemptForCheckingFacultyUsernameRecord = 1;
      $currentAttemptForCheckingFacultyUsernameRecord <= $maxRetriesForCheckingFacultyUsernameRecord;
      $currentAttemptForCheckingFacultyUsernameRecord++) {
      try {
        $checkFacultyUsernameExistence = $db1->prepare(
          query: 'SELECT faculty_id 
              FROM faculty_details 
              WHERE faculty_username = :username 
                AND faculty_id != :id 
              LIMIT 1'
        );
        $checkFacultyUsernameExistence->bindValue(param: ':username', value: $username);
        $checkFacultyUsernameExistence->bindValue(param: ':id', value: $facultyId, type: PDO::PARAM_INT);
        $checkFacultyUsernameExistence->execute();

        return $checkFacultyUsernameExistence->fetchColumn() !== false;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_USRM_DB_R_013,
            usercode: $_SESSION['usercode'] ?? null,
            userRole: $_SESSION['role'] ?? null,
            url: getCurrentURL(),
            detail: 'Error fetching faculty username record: ' . $ex->getMessage()
          );
          setToast(message: ERR_USRM_DB_R_013['public_msg'], type: 'danger', errorCode: ERR_USRM_DB_R_013['code']);
          return false;
        }
      }
      if ($currentAttemptForCheckingFacultyUsernameRecord === $maxRetriesForCheckingFacultyUsernameRecord) {
        logAppError(
          db2: $db2,
          errorCode: ERR_USRM_DB_R_014,
          usercode: $_SESSION['usercode'] ?? null,
          userRole: $_SESSION['role'] ?? null,
          url: getCurrentURL(),
          detail: 'Error fetching faculty username record: Max retry attempts exhausted.'
        );
        setToast(message: ERR_USRM_DB_R_014['public_msg'], type: 'danger', errorCode: ERR_USRM_DB_R_014['code']);
        return false;
      }
      sleep(seconds: 2 ** $currentAttemptForCheckingFacultyUsernameRecord);
    }
    return false; // Defense for Return Type
  }

  /** Fetch a usercode for a selected record.
   * @param PDO $db
   * @param PDO $db2
   * @param string $table
   * @param string $idColumn
   * @param string $usercodeColumn
   * @param int $id
   * @return string|null
   */
  function fetchUsercodeById(PDO $db, PDO $db2, string $table, string $idColumn, string $usercodeColumn, int $id): ?string {
    $maxRetriesForFetchingUsercode = 3;
    for ($currentAttemptForFetchingUsercode = 1;
         $currentAttemptForFetchingUsercode <= $maxRetriesForFetchingUsercode;
         $currentAttemptForFetchingUsercode++) {
      try {
        $fetchUsercodeByID = $db->prepare(query: "SELECT $usercodeColumn FROM $table WHERE $idColumn = :id LIMIT 1");
        $fetchUsercodeByID->bindValue(param: ':id', value: $id, type: PDO::PARAM_INT);
        $fetchUsercodeByID->execute();

        $usercode = $fetchUsercodeByID->fetchColumn();
        return is_string(value: $usercode) && $usercode !== '' ? $usercode : null;
      }
      catch (PDOException $ex) {
        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_USRM_DB_R_015,
            usercode: $_SESSION['usercode'] ?? null,
            userRole: $_SESSION['role'] ?? null,
            url: getCurrentURL(),
            detail: 'Error fetching a managed usercode: ' . $ex->getMessage()
          );
          setToast(message: ERR_USRM_DB_R_015['public_msg'], type: 'danger', errorCode: ERR_USRM_DB_R_015['code']);
          return null;
        }
      }
      if ($currentAttemptForFetchingUsercode === $maxRetriesForFetchingUsercode) {
        logAppError(
          db2: $db2,
          errorCode: ERR_USRM_DB_R_016,
          usercode: $_SESSION['usercode'] ?? null,
          userRole: $_SESSION['role'] ?? null,
          url: getCurrentURL(),
          detail: 'Error fetching a managed usercode: Max retry attempts exhausted.'
        );
        setToast(message: ERR_USRM_DB_R_016['public_msg'], type: 'danger', errorCode: ERR_USRM_DB_R_016['code']);
        return null;
      }
      sleep(seconds: 2 ** $currentAttemptForFetchingUsercode);
    }
    return null; // Defense for Return Type
  }

  /**Update an existing student record across multiple tables.
   * @param PDO $db1
   * @param PDO $db2
   * @param int $studentId
   * @param string $studentEmail
   * @param string|null $studentUsername
   * @param string $studentName
   * @param string|null $studentFatherName
   * @param string|null $studentGuardianName
   * @param string|null $studentBatchDetails
   * @param string|null $studentSchoolName
   * @param string|null $studentBio
   * @param int $activationStatus
   * @param int $emailPreference
   * @param int $malpracticeCounter
   * @return void
   */
  function updateStudentRecord(PDO $db1, PDO $db2, int $studentId, string $studentEmail, ?string $studentUsername, string $studentName, ?string $studentFatherName, ?string $studentGuardianName, ?string $studentBatchDetails, ?string $studentSchoolName, ?string $studentBio, int $activationStatus, int $emailPreference, int $malpracticeCounter): void {
    $maxRetriesForUpdatingStudentRecord = 3;

    for ($currentAttemptForUpdatingStudentRecord = 1;
         $currentAttemptForUpdatingStudentRecord <= $maxRetriesForUpdatingStudentRecord;
         $currentAttemptForUpdatingStudentRecord++) {
      try {
        $db1->beginTransaction();

        $updateDetails = $db1->prepare(
          query: 'UPDATE student_details
                  SET student_email = :email,
                      student_username = :username,
                      student_name = :name,
                      student_father_name = :fatherName,
                      student_guardian_name = :guardianName,
                      student_batch_details = :batchDetails,
                      student_school_name = :schoolName,
                      student_bio = :bio
                  WHERE student_id = :id
                  LIMIT 1'
        );
        $updateDetails->bindValue(param: ':email', value: $studentEmail);
        ciBindNullableString(stmt: $updateDetails, parameter: ':username', value: $studentUsername);
        $updateDetails->bindValue(param: ':name', value: $studentName);
        ciBindNullableString(stmt: $updateDetails, parameter: ':fatherName', value: $studentFatherName);
        ciBindNullableString(stmt: $updateDetails, parameter: ':guardianName', value: $studentGuardianName);
        ciBindNullableString(stmt: $updateDetails, parameter: ':batchDetails', value: $studentBatchDetails);
        ciBindNullableString(stmt: $updateDetails, parameter: ':schoolName', value: $studentSchoolName);
        ciBindNullableString(stmt: $updateDetails, parameter: ':bio', value: $studentBio);
        $updateDetails->bindValue(param: ':id', value: $studentId, type: PDO::PARAM_INT);
        $updateDetails->execute();

        $updateConfig = $db1->prepare(
          query: 'UPDATE student_configurations
                  SET student_email = :email,
                      student_account_activation_status = :activationStatus,
                      student_has_opted_email_communication = :emailPreference,
                      student_malpractice_counter = :malpracticeCounter
                  WHERE student_id = :id
                  LIMIT 1'
        );
        $updateConfig->bindValue(param: ':email', value: $studentEmail);
        $updateConfig->bindValue(param: ':activationStatus', value: $activationStatus, type: PDO::PARAM_INT);
        $updateConfig->bindValue(param: ':emailPreference', value: $emailPreference, type: PDO::PARAM_INT);
        $updateConfig->bindValue(param: ':malpracticeCounter', value: $malpracticeCounter, type: PDO::PARAM_INT);
        $updateConfig->bindValue(param: ':id', value: $studentId, type: PDO::PARAM_INT);
        $updateConfig->execute();

        $updateTimestamps = $db1->prepare(
          query: 'UPDATE student_timestamps
                  SET student_email = :email,
                      student_profile_updating_timestamp = :profileUpdatedAt
                  WHERE student_id = :id
                  LIMIT 1'
        );
        $updateTimestamps->bindValue(param: ':email', value: $studentEmail);
        $updateTimestamps->bindValue(param: ':profileUpdatedAt', value: getCurrentTimestamp());
        $updateTimestamps->bindValue(param: ':id', value: $studentId, type: PDO::PARAM_INT);
        $updateTimestamps->execute();

        $updateDeviceDetails = $db1->prepare(
          query: 'UPDATE student_devicedetails
                  SET student_email = :email
                  WHERE student_id = :id'
        );
        $updateDeviceDetails->bindValue(param: ':email', value: $studentEmail);
        $updateDeviceDetails->bindValue(param: ':id', value: $studentId, type: PDO::PARAM_INT);
        $updateDeviceDetails->execute();

        $db1->commit();
        setToast(message: 'Student record updated successfully.', type: 'success');
        redirectTo(url: './?view=students');
        // Redirect To Function is equivalent of using return; statement
      }
      catch (PDOException $ex) {
        if ($db1->inTransaction()) {
          $db1->rollBack();
        }

        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_USRM_DB_T_001,
            usercode: $_SESSION['usercode'] ?? null,
            userRole: $_SESSION['role'] ?? null,
            url: getCurrentURL(),
            detail: 'Error updating student record: ' . $ex->getMessage()
          );
          setToast(message: ERR_USRM_DB_T_001['public_msg'], type: 'danger', errorCode: ERR_USRM_DB_T_001['code']);
          return;
        }
      }
      if ($currentAttemptForUpdatingStudentRecord === $maxRetriesForUpdatingStudentRecord) {
        logAppError(
          db2: $db2,
          errorCode: ERR_USRM_DB_T_002,
          usercode: $_SESSION['usercode'] ?? null,
          userRole: $_SESSION['role'] ?? null,
          url: getCurrentURL(),
          detail: 'Error updating student record: Max retry attempts exhausted.'
        );
        setToast(message: ERR_USRM_DB_T_002['public_msg'], type: 'danger', errorCode: ERR_USRM_DB_T_002['code']);
        return;
      }

      sleep(seconds: 2 ** $currentAttemptForUpdatingStudentRecord);
    }
  }

  /** Update an existing faculty record across multiple tables.
   * @param PDO $db1
   * @param PDO $db2
   * @param int $facultyId
   * @param string $facultyEmail
   * @param string|null $facultyUsername
   * @param string $facultyName
   * @param string|null $facultyBio
   * @param int $activationStatus
   * @param int $emailPreference
   * @param string $editBatchValue
   * @return void
   */
  function updateFacultyRecord(PDO $db1, PDO $db2, int $facultyId, string $facultyEmail, ?string $facultyUsername, string $facultyName, ?string $facultyBio, int $activationStatus, int $emailPreference, string $editBatchValue): void {
    $maxRetriesForUpdatingFacultyRecord = 3;

    for ($currentAttemptForUpdatingFacultyRecord = 1;
         $currentAttemptForUpdatingFacultyRecord <= $maxRetriesForUpdatingFacultyRecord;
         $currentAttemptForUpdatingFacultyRecord++) {
      try {
        $db1->beginTransaction();

        $updateDetails = $db1->prepare(
          query: 'UPDATE faculty_details
                  SET faculty_email = :email,
                      faculty_username = :username,
                      faculty_name = :name,
                      faculty_bio = :bio
                  WHERE faculty_id = :id
                  LIMIT 1'
        );
        $updateDetails->bindValue(param: ':email', value: $facultyEmail);
        ciBindNullableString(stmt: $updateDetails, parameter: ':username', value: $facultyUsername);
        $updateDetails->bindValue(param: ':name', value: $facultyName);
        ciBindNullableString(stmt: $updateDetails, parameter: ':bio', value: $facultyBio);
        $updateDetails->bindValue(param: ':id', value: $facultyId, type: PDO::PARAM_INT);
        $updateDetails->execute();

        $updateConfig = $db1->prepare(
          query: 'UPDATE faculty_configurations
                  SET faculty_email = :email,
                      faculty_account_activation_status = :activationStatus,
                      faculty_has_opted_email_communication = :emailPreference,
                      faculty_batch_subject_map = :batchSubjectMap
                  WHERE faculty_id = :id
                  LIMIT 1'
        );
        $updateConfig->bindValue(param: ':email', value: $facultyEmail);
        $updateConfig->bindValue(param: ':activationStatus', value: $activationStatus, type: PDO::PARAM_INT);
        $updateConfig->bindValue(param: ':emailPreference', value: $emailPreference, type: PDO::PARAM_INT);
        $updateConfig->bindValue(param: ':batchSubjectMap', value: $editBatchValue);
        $updateConfig->bindValue(param: ':id', value: $facultyId, type: PDO::PARAM_INT);
        $updateConfig->execute();

        $updateTimestamps = $db1->prepare(
          query: 'UPDATE faculty_timestamps
                  SET faculty_email = :email
                  WHERE faculty_id = :id
                  LIMIT 1'
        );
        $updateTimestamps->bindValue(param: ':email', value: $facultyEmail);
        $updateTimestamps->bindValue(param: ':id', value: $facultyId, type: PDO::PARAM_INT);
        $updateTimestamps->execute();

        $updateDeviceDetails = $db1->prepare(
          query: 'UPDATE faculty_devicedetails
                  SET faculty_email = :email
                  WHERE faculty_id = :id'
        );
        $updateDeviceDetails->bindValue(param: ':email', value: $facultyEmail);
        $updateDeviceDetails->bindValue(param: ':id', value: $facultyId, type: PDO::PARAM_INT);
        $updateDeviceDetails->execute();

        $db1->commit();
        setToast(message: 'Faculty record updated successfully.', type: 'success');
        redirectTo(url: './?view=faculty');
        // Redirect To Function is equivalent of using return; statement
      }
      catch (PDOException $ex) {
        if ($db1->inTransaction()) {
          $db1->rollBack();
        }

        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db2: $db2,
            errorCode: ERR_USRM_DB_T_003,
            usercode: $_SESSION['usercode'] ?? null,
            userRole: $_SESSION['role'] ?? null,
            url: getCurrentURL(),
            detail: 'Error updating faculty record: ' . $ex->getMessage()
          );
          setToast(message: ERR_USRM_DB_T_003['public_msg'], type: 'danger', errorCode: ERR_USRM_DB_T_003['code']);
          return;
        }
      }
      if ($currentAttemptForUpdatingFacultyRecord === $maxRetriesForUpdatingFacultyRecord) {
        logAppError(
          db2: $db2,
          errorCode: ERR_USRM_DB_T_004,
          usercode: $_SESSION['usercode'] ?? null,
          userRole: $_SESSION['role'] ?? null,
          url: getCurrentURL(),
          detail: 'Error updating faculty record: Max retry attempts exhausted.'
        );
        setToast(message: ERR_USRM_DB_T_004['public_msg'], type: 'danger', errorCode: ERR_USRM_DB_T_004['code']);
        return;
      }

      sleep(seconds: 2 ** $currentAttemptForUpdatingFacultyRecord);
    }
  }