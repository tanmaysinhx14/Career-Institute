<?php
  /**
   * Runs user manager backend actions and fetches render data.
   *
   * @param PDO $db1
   * @param PDO $db2
   * @return array
   */
  function runUserManagerBackend(PDO $db1, PDO $db2): array {
    $batchListConfig = retrieveActiveBatchlist(db2: $db2);
    $activeBatchList = json_decode(json: (string)($batchListConfig['value'] ?? '[]'), associative: true);
    if (!is_array(value: $activeBatchList)) {
      $activeBatchList = [];
    }

    function ciEscape(mixed $value): string {
      return htmlspecialchars(string: (string)($value ?? ''), flags: ENT_QUOTES, encoding: 'UTF-8');
    }

    function ciDecode(mixed $value): string {
      return decodeOutput(value: (string)($value ?? ''));
    }

    function ciDisplay(mixed $value): string {
      return ciEscape(value: ciDecode(value: $value));
    }

    function ciNullableString(mixed $value): ?string {
      $value = trim(string: (string)($value ?? ''));
      return $value === '' ? null : $value;
    }

    function ciBindNullableString(PDOStatement $stmt, string $parameter, ?string $value): void {
      $stmt->bindValue(param: $parameter, value: $value, type: is_null(value: $value) ? PDO::PARAM_NULL : PDO::PARAM_STR);
    }

    function ciJsonForDataset(array $record): string {
      unset(
        $record['student_password'], $record['faculty_password'], $record['faculty_reference_code'], $record['admin_password'], $record['student_current_active_session'], $record['faculty_current_active_session'], $record['admin_current_active_session']);

      return htmlspecialchars(
        string: json_encode(value: $record, flags: JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP), flags: ENT_QUOTES, encoding: 'UTF-8');
    }

    /**
     * Fetch student records for user management.
     *
     * @param PDO $db
     * @param PDO $db2
     * @return array
     */
    function ciFetchStudentRecords(PDO $db, PDO $db2): array {
      $maxRetriesForFetchingStudentRecords = 3;
      for ($currentAttemptForFetchingStudentRecords = 1; $currentAttemptForFetchingStudentRecords <= $maxRetriesForFetchingStudentRecords; $currentAttemptForFetchingStudentRecords++) {
        try {
        $stmt = $db->query(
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

          return $stmt->fetchAll(mode: PDO::FETCH_ASSOC) ?: [];
        }
        catch (PDOException $ex) {
          if (!isRetryablePdoException(ex: $ex)) {
            logAppError(db2: $db2, errorCode: ERR_USRM_DB_R_001, usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null, userRole: 'admin', url: getCurrentURL(), detail: 'Error fetching student records: ' . $ex->getMessage());
            setToast(message: ERR_USRM_DB_R_001['public_msg'], type: 'danger', errorCode: ERR_USRM_DB_R_001['code']);
            return [];
          }
        }
        if ($currentAttemptForFetchingStudentRecords === $maxRetriesForFetchingStudentRecords) {
          logAppError(db2: $db2, errorCode: ERR_USRM_DB_R_002, usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null, userRole: 'admin', url: getCurrentURL(), detail: 'Error fetching student records: Max retry attempts exhausted.');
          setToast(message: ERR_USRM_DB_R_002['public_msg'], type: 'danger', errorCode: ERR_USRM_DB_R_002['code']);
          return [];
        }
        sleep(seconds: 2 ** $currentAttemptForFetchingStudentRecords);
      }
      return [];
    }

    /**
     * Fetch faculty records for user management.
     *
     * @param PDO $db
     * @param PDO $db2
     * @return array
     */
    function ciFetchFacultyRecords(PDO $db, PDO $db2): array {
      $maxRetriesForFetchingFacultyRecords = 3;
      for ($currentAttemptForFetchingFacultyRecords = 1; $currentAttemptForFetchingFacultyRecords <= $maxRetriesForFetchingFacultyRecords; $currentAttemptForFetchingFacultyRecords++) {
        try {
        $stmt = $db->query(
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

          return $stmt->fetchAll(mode: PDO::FETCH_ASSOC) ?: [];
        }
        catch (PDOException $ex) {
          if (!isRetryablePdoException(ex: $ex)) {
            logAppError(db2: $db2, errorCode: ERR_USRM_DB_R_003, usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null, userRole: 'admin', url: getCurrentURL(), detail: 'Error fetching faculty records: ' . $ex->getMessage());
            setToast(message: ERR_USRM_DB_R_003['public_msg'], type: 'danger', errorCode: ERR_USRM_DB_R_003['code']);
            return [];
          }
        }
        if ($currentAttemptForFetchingFacultyRecords === $maxRetriesForFetchingFacultyRecords) {
          logAppError(db2: $db2, errorCode: ERR_USRM_DB_R_004, usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null, userRole: 'admin', url: getCurrentURL(), detail: 'Error fetching faculty records: Max retry attempts exhausted.');
          setToast(message: ERR_USRM_DB_R_004['public_msg'], type: 'danger', errorCode: ERR_USRM_DB_R_004['code']);
          return [];
        }
        sleep(seconds: 2 ** $currentAttemptForFetchingFacultyRecords);
      }
      return [];
    }

    /**
     * Fetch administrator records for user management.
     *
     * @param PDO $db
     * @param PDO $db2
     * @return array
     */
    function ciFetchAdminRecords(PDO $db, PDO $db2): array {
      $maxRetriesForFetchingAdminRecords = 3;
      for ($currentAttemptForFetchingAdminRecords = 1; $currentAttemptForFetchingAdminRecords <= $maxRetriesForFetchingAdminRecords; $currentAttemptForFetchingAdminRecords++) {
        try {
        $stmt = $db->query(
          query: 'SELECT admin_id,
                    admin_usercode,
                    admin_email,
                    admin_username,
                    admin_name,
                    admin_bio,
                    admin_current_active_session
            FROM admin_details
            ORDER BY admin_id DESC');

          return $stmt->fetchAll(mode: PDO::FETCH_ASSOC) ?: [];
        }
        catch (PDOException $ex) {
          if (!isRetryablePdoException(ex: $ex)) {
            logAppError(db2: $db2, errorCode: ERR_USRM_DB_R_005, usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null, userRole: 'admin', url: getCurrentURL(), detail: 'Error fetching administrator records: ' . $ex->getMessage());
            setToast(message: ERR_USRM_DB_R_005['public_msg'], type: 'danger', errorCode: ERR_USRM_DB_R_005['code']);
            return [];
          }
        }
        if ($currentAttemptForFetchingAdminRecords === $maxRetriesForFetchingAdminRecords) {
          logAppError(db2: $db2, errorCode: ERR_USRM_DB_R_006, usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null, userRole: 'admin', url: getCurrentURL(), detail: 'Error fetching administrator records: Max retry attempts exhausted.');
          setToast(message: ERR_USRM_DB_R_006['public_msg'], type: 'danger', errorCode: ERR_USRM_DB_R_006['code']);
          return [];
        }
        sleep(seconds: 2 ** $currentAttemptForFetchingAdminRecords);
      }
      return [];
    }

    /**
     * Check whether another student record uses an email.
     *
     * @param PDO $db
     * @param string $email
     * @param int $studentId
     * @return bool
     */
    function ciStudentEmailExists(PDO $db, string $email, int $studentId): bool {
      $stmt = $db->prepare(query: 'SELECT student_id FROM student_details WHERE student_email = :email AND student_id != :id LIMIT 1');
      $stmt->bindValue(param: ':email', value: $email);
      $stmt->bindValue(param: ':id', value: $studentId, type: PDO::PARAM_INT);
      $stmt->execute();

      return $stmt->fetchColumn() !== false;
    }

    /**
     * Check whether another student record uses a username.
     *
     * @param PDO $db
     * @param string $username
     * @param int $studentId
     * @return bool
     */
    function ciStudentUsernameExists(PDO $db, string $username, int $studentId): bool {
      $stmt = $db->prepare(query: 'SELECT student_id FROM student_details WHERE student_username = :username AND student_id != :id LIMIT 1');
      $stmt->bindValue(param: ':username', value: $username);
      $stmt->bindValue(param: ':id', value: $studentId, type: PDO::PARAM_INT);
      $stmt->execute();

      return $stmt->fetchColumn() !== false;
    }

    /**
     * Check whether another faculty record uses an email.
     *
     * @param PDO $db
     * @param string $email
     * @param int $facultyId
     * @return bool
     */
    function ciFacultyEmailExists(PDO $db, string $email, int $facultyId): bool {
      $stmt = $db->prepare(query: 'SELECT faculty_id FROM faculty_details WHERE faculty_email = :email AND faculty_id != :id LIMIT 1');
      $stmt->bindValue(param: ':email', value: $email);
      $stmt->bindValue(param: ':id', value: $facultyId, type: PDO::PARAM_INT);
      $stmt->execute();

      return $stmt->fetchColumn() !== false;
    }

    /**
     * Check whether another faculty record uses a username.
     *
     * @param PDO $db
     * @param string $username
     * @param int $facultyId
     * @return bool
     */
    function ciFacultyUsernameExists(PDO $db, string $username, int $facultyId): bool {
      $stmt = $db->prepare(query: 'SELECT faculty_id FROM faculty_details WHERE faculty_username = :username AND faculty_id != :id LIMIT 1');
      $stmt->bindValue(param: ':username', value: $username);
      $stmt->bindValue(param: ':id', value: $facultyId, type: PDO::PARAM_INT);
      $stmt->execute();

      return $stmt->fetchColumn() !== false;
    }

    /**
     * Fetch a usercode for a selected record.
     *
     * @param PDO $db
     * @param PDO $db2
     * @param string $table
     * @param string $idColumn
     * @param string $usercodeColumn
     * @param int $id
     * @return string|null
     */
    function ciFetchUsercodeById(PDO $db, PDO $db2, string $table, string $idColumn, string $usercodeColumn, int $id): ?string {
      try {
        $stmt = $db->prepare(query: "SELECT $usercodeColumn FROM $table WHERE $idColumn = :id LIMIT 1");
        $stmt->bindValue(param: ':id', value: $id, type: PDO::PARAM_INT);
        $stmt->execute();
        $usercode = $stmt->fetchColumn();
        return is_string(value: $usercode) && $usercode !== '' ? $usercode : null;
      }
      catch (PDOException $ex) {
        logAppError(db2: $db2, errorCode: ERR_USRM_DB_R_007, usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null, userRole: 'admin', url: getCurrentURL(), detail: 'Error fetching a managed usercode: ' . $ex->getMessage());
        return null;
      }
    }

    $allowedParameter = ['student', 'faculty', 'admin', null];
    $viewParameter = $_GET['view'] ?? null;

    if (!in_array(needle: $viewParameter, haystack: $allowedParameter, strict: true)) {
      redirectTo(url: './');
      // Redirect To Function is equivalent of using exit; statement
    }

    if (isset($_POST['viewUserBtn'])) {
      $selectedUserRole = escapeOutput(value: $_POST['user_role'] ?? null);

      switch ($selectedUserRole) {
        case 'student':
          redirectTo(url: './?view=student');
        // Redirect To Function is equivalent of using break; statement
        case 'faculty':
          redirectTo(url: './?view=faculty');
        // Redirect To Function is equivalent of using break; statement
        case 'admin':
          redirectTo(url: './?view=admin');
        // Redirect To Function is equivalent of using break; statement
        default:
          redirectTo(url: './');
        // Redirect To Function is equivalent of using break; statement
      }
    }

    if (isset($_POST['editStudentRecord'])) {
      $csrfToken = escapeOutput(value: $_POST['csrf_token'] ?? null);

      if (validateCSRFToken(token: $csrfToken)) { // CSRF Validation
        unsetCsrfToken();

        $studentId = (int)($_POST['edit_student_id'] ?? 0);
        $studentName = trim(string: (string)($_POST['edit_student_name'] ?? ''));
        $studentEmail = trim(string: (string)($_POST['edit_student_email'] ?? ''));
        $studentUsername = ciNullableString(value: $_POST['edit_student_username'] ?? null);
        $studentFatherName = ciNullableString(value: $_POST['edit_student_father_name'] ?? null);
        $studentGuardianName = ciNullableString(value: $_POST['edit_student_guardian_name'] ?? null);
        $studentBatchDetails = ciNullableString(value: $_POST['edit_student_batch_details'] ?? null);
        $studentSchoolName = ciNullableString(value: $_POST['edit_student_school_name'] ?? null);
        $studentBio = ciNullableString(value: $_POST['edit_student_bio'] ?? null);
        $activationStatus = isset($_POST['edit_student_account_activation_status']) ? 1 : 0;
        $emailPreference = isset($_POST['edit_student_has_opted_email_communication']) ? 1 : 0;
        $malpracticeCounter = max(0, min(9, (int)($_POST['edit_student_malpractice_counter'] ?? 0)));

        $isValid = true;

        if ($studentId <= 0 || $studentName === '' || strlen(string: $studentName) < 2) {
          setToast(message: 'Please provide a valid student record and name.', type: 'danger');
          $isValid = false;
        }

        if ($isValid && !validateEmail(email: $studentEmail)) {
          setToast(message: 'Please provide a valid student email address.', type: 'danger');
          $isValid = false;
        }

        if (!is_null(value: $isValid && $studentUsername) && !validateUsername(username: $studentUsername)) {
          setToast(message: 'Student username must be 3-16 alphanumeric characters and include both letters and numbers.', type: 'danger');
          $isValid = false;
        }

        if ($isValid) {
          try {
            if (ciStudentEmailExists(db: $db1, email: $studentEmail, studentId: $studentId)) {
              setToast(message: 'This email address is already used by another student.', type: 'danger');
              $isValid = false;
            }
            elseif (!is_null(value: $studentUsername) && ciStudentUsernameExists(db: $db1, username: $studentUsername, studentId: $studentId)) {
              setToast(message: 'This username is already used by another student.', type: 'danger');
              $isValid = false;
            }
          }
          catch (PDOException $ex) {
            logAppError(db2: $db2, errorCode: ERR_USRM_DB_R_008, usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null, userRole: 'admin', url: getCurrentURL(), detail: 'Error validating student duplicate fields: ' . $ex->getMessage());
            setToast(message: 'Unable to validate the student record. Please try again.', type: 'danger');
            $isValid = false;
          }
        }

        if ($isValid) {
          $maxRetriesForUpdatingStudentRecord = 3;

          for ($currentAttemptForUpdatingStudentRecord = 1; $currentAttemptForUpdatingStudentRecord <= $maxRetriesForUpdatingStudentRecord; $currentAttemptForUpdatingStudentRecord++) {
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
        LIMIT 1');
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
        LIMIT 1');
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
        LIMIT 1');
              $updateTimestamps->bindValue(param: ':email', value: $studentEmail);
              $updateTimestamps->bindValue(param: ':profileUpdatedAt', value: getCurrentTimestamp());
              $updateTimestamps->bindValue(param: ':id', value: $studentId, type: PDO::PARAM_INT);
              $updateTimestamps->execute();

              $updateDeviceDetails = $db1->prepare(
                query: 'UPDATE student_devicedetails
        SET student_email = :email
        WHERE student_id = :id');
              $updateDeviceDetails->bindValue(param: ':email', value: $studentEmail);
              $updateDeviceDetails->bindValue(param: ':id', value: $studentId, type: PDO::PARAM_INT);
              $updateDeviceDetails->execute();

              $db1->commit();
              setToast(message: 'Student record updated successfully.', type: 'success');
              redirectTo(url: './?view=students');
              // Redirect To Function is equivalent of using break; statement
            }
            catch (PDOException $ex) {
              if ($db1->inTransaction()) {
                $db1->rollBack();
              }

              if (!isRetryablePdoException(ex: $ex)) {
                setToast(message: ERR_USRM_DB_W_001['public_msg'], type: 'danger', errorCode: ERR_USRM_DB_W_001['code']);
                logAppError(
                  db2: $db2,
                  errorCode: ERR_USRM_DB_W_001,
                  usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
                  userRole: getUserRoleUsingUsercode(usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null),
                  url: getCurrentURL(),
                  detail: 'Error updating student record: ' . $ex->getMessage()
                );
                break;
              }

              if ($currentAttemptForUpdatingStudentRecord === $maxRetriesForUpdatingStudentRecord) {
                setToast(message: ERR_USRM_DB_W_001['public_msg'], type: 'danger', errorCode: ERR_USRM_DB_W_001['code']);
                break;
              }

              sleep(seconds: 2 ** $currentAttemptForUpdatingStudentRecord);
            }
          }
        }
      }
      else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
    }

    if (isset($_POST['editFacultyRecord'])) {
      $csrfToken = escapeOutput(value: $_POST['csrf_token'] ?? null);

      if (validateCSRFToken(token: $csrfToken)) { // CSRF Validation
        unsetCsrfToken();

        $facultyId = (int)($_POST['edit_faculty_id'] ?? 0);
        $facultyName = trim(string: (string)($_POST['edit_faculty_name'] ?? ''));
        $facultyEmail = trim(string: (string)($_POST['edit_faculty_email'] ?? ''));
        $facultyUsername = ciNullableString(value: $_POST['edit_faculty_username'] ?? null);
        $facultyBio = ciNullableString(value: $_POST['edit_faculty_bio'] ?? null);
        $activationStatus = isset($_POST['edit_faculty_account_activation_status']) ? 1 : 0;
        $emailPreference = isset($_POST['edit_faculty_has_opted_email_communication']) ? 1 : 0;

        $rawEditPairs = json_decode(json: $_POST['edit_faculty_batch_subject_map'] ?? '[]', associative: true) ?: [];
        $activeSubjectsRaw = retrieveActiveSubjectlist(db2: $db2);
        $activeSubjectsList = json_decode(json: $activeSubjectsRaw['value'] ?? '[]', associative: true) ?: [];

        $editPairs = [];
        $editSeen = [];
        foreach ($rawEditPairs as $pair) {
          $b = htmlspecialchars(string: $pair['batch'] ?? '', flags: ENT_QUOTES, encoding: 'UTF-8');
          $s = htmlspecialchars(string: $pair['subject'] ?? '', flags: ENT_QUOTES, encoding: 'UTF-8');
          $pairKey = $b . '|' . $s;
          if (in_array(needle: $b, haystack: $activeBatchList, strict: true) && in_array(needle: $s, haystack: $activeSubjectsList, strict: true) && !isset($editSeen[$pairKey])) {
            $editSeen[$pairKey] = true;
            $editPairs[] = ['batch' => $b, 'subject' => $s];
          }
        }
        $editBatchValue = json_encode(value: $editPairs);

        $isValid = true;

        if ($facultyId <= 0 || $facultyName === '' || strlen(string: $facultyName) < 2) {
          setToast(message: 'Please provide a valid faculty record and name.', type: 'danger');
          $isValid = false;
        }

        if ($isValid && !validateEmail(email: $facultyEmail)) {
          setToast(message: 'Please provide a valid faculty email address.', type: 'danger');
          $isValid = false;
        }

        if (!is_null(value: $isValid && $facultyUsername) && !validateUsername(username: $facultyUsername)) {
          setToast(message: 'Faculty username must be 3-16 alphanumeric characters and include both letters and numbers.', type: 'danger');
          $isValid = false;
        }
        if ($isValid && empty($editPairs)) {
          setToast(message: 'Please select at least one batch for this faculty member.', type: 'danger');
          $isValid = false;
        }

        if ($isValid) {
          try {
            if (ciFacultyEmailExists(db: $db1, email: $facultyEmail, facultyId: $facultyId)) {
              setToast(message: 'This email address is already used by another faculty member.', type: 'danger');
              $isValid = false;
            }
            elseif (!is_null(value: $facultyUsername) && ciFacultyUsernameExists(db: $db1, username: $facultyUsername, facultyId: $facultyId)) {
              setToast(message: 'This username is already used by another faculty member.', type: 'danger');
              $isValid = false;
            }
          }
          catch (PDOException $ex) {
            logAppError(db2: $db2, errorCode: ERR_USRM_DB_R_009, usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null, userRole: 'admin', url: getCurrentURL(), detail: 'Error validating faculty duplicate fields: ' . $ex->getMessage());
            setToast(message: 'Unable to validate the faculty record. Please try again.', type: 'danger');
            $isValid = false;
          }
        }

        if ($isValid) {
          $maxRetriesForUpdatingFacultyRecord = 3;
          for ($currentAttemptForUpdatingFacultyRecord = 1; $currentAttemptForUpdatingFacultyRecord <= $maxRetriesForUpdatingFacultyRecord; $currentAttemptForUpdatingFacultyRecord++) {
            try {
              $db1->beginTransaction();

              $updateDetails = $db1->prepare(
                query: 'UPDATE faculty_details
        SET faculty_email = :email,
            faculty_username = :username,
            faculty_name = :name,
            faculty_bio = :bio
        WHERE faculty_id = :id
        LIMIT 1');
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
        LIMIT 1');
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
        LIMIT 1');
              $updateTimestamps->bindValue(param: ':email', value: $facultyEmail);
              $updateTimestamps->bindValue(param: ':id', value: $facultyId, type: PDO::PARAM_INT);
              $updateTimestamps->execute();

              $updateDeviceDetails = $db1->prepare(
                query: 'UPDATE faculty_devicedetails
        SET faculty_email = :email
        WHERE faculty_id = :id');
              $updateDeviceDetails->bindValue(param: ':email', value: $facultyEmail);
              $updateDeviceDetails->bindValue(param: ':id', value: $facultyId, type: PDO::PARAM_INT);
              $updateDeviceDetails->execute();

              $db1->commit();
              setToast(message: 'Faculty record updated successfully.', type: 'success');
              redirectTo(url: './?view=faculty');
              // Redirect To Function is equivalent of using break; statement
            }
            catch (PDOException $ex) {
              if ($db1->inTransaction()) {
                $db1->rollBack();
              }

              if (!isRetryablePdoException(ex: $ex)) {
                setToast(message: ERR_USRM_DB_W_002['public_msg'], type: 'danger', errorCode: ERR_USRM_DB_W_002['code']);
                logAppError(
                  db2: $db2,
                  errorCode: ERR_USRM_DB_W_002,
                  usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null,
                  userRole: getUserRoleUsingUsercode(usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null),
                  url: getCurrentURL(),
                  detail: 'Error updating faculty record: ' . $ex->getMessage()
                );
                break;
              }

              if ($currentAttemptForUpdatingFacultyRecord === $maxRetriesForUpdatingFacultyRecord) {
                setToast(message: ERR_USRM_DB_W_002['public_msg'], type: 'danger', errorCode: ERR_USRM_DB_W_002['code']);
                break;
              }

              sleep(seconds: 2 ** $currentAttemptForUpdatingFacultyRecord);
            }
          }
        }
      }
      else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
    }

    if (isset($_POST['deleteStudentRecord'])) {
      $csrfToken = escapeOutput(value: $_POST['csrf_token'] ?? null);

      if (validateCSRFToken(token: $csrfToken)) { // CSRF Validation
        unsetCsrfToken();

        $studentId = (int)($_POST['delete_student_id'] ?? 0);
        $studentUsercode = $studentId > 0 ? ciFetchUsercodeById(db: $db1, db2: $db2, table: 'student_details', idColumn: 'student_id', usercodeColumn: 'student_usercode', id: $studentId) : null;

        if (is_null(value: $studentUsercode)) {
          setToast(message: 'Invalid student record. Please try again.', type: 'danger');
        }
        else {
          $maxRetriesForDeletingStudentRecord = 3;

          for ($currentAttemptForDeletingStudentRecord = 1; $currentAttemptForDeletingStudentRecord <= $maxRetriesForDeletingStudentRecord; $currentAttemptForDeletingStudentRecord++) {
            $db2TransactionStarted = false;

            try {
              $db1->beginTransaction();

              if ($db2 instanceof PDO) {
                $db2->beginTransaction();
                $db2TransactionStarted = true;

                foreach ([
                  'DELETE FROM email_records WHERE email_usercode = :usercode',
                  'DELETE FROM app_errorLog WHERE error_usercode = :usercode',
                  'DELETE FROM test_scores WHERE student_usercode = :usercode'
                ] as $sql) {
                  $stmt = $db2->prepare(query: $sql);
                  $stmt->bindValue(param: ':usercode', value: $studentUsercode);
                  $stmt->execute();
                }
              }

              foreach (['student_devicedetails', 'student_configurations', 'student_timestamps'] as $table) {
                $stmt = $db1->prepare(
                  query: "DELETE FROM $table
                WHERE student_usercode = :usercode");
                $stmt->bindValue(param: ':usercode', value: $studentUsercode);
                $stmt->execute();
              }

              $deleteDetails = $db1->prepare(
                query: 'DELETE FROM student_details 
              WHERE student_usercode = :usercode 
              LIMIT 1');
              $deleteDetails->bindValue(param: ':usercode', value: $studentUsercode);
              $deleteDetails->execute();

              if ($db2TransactionStarted) {
                $db2->commit();
              }

              $db1->commit();
              setToast(message: 'Student record deleted successfully.', type: 'success');
              redirectTo(url: './?view=students');

              // Redirect To Function is equivalent of using break; statement
            }
            catch (PDOException $ex) {
              if ($db1->inTransaction()) {
                $db1->rollBack();
              }
              if ($db2TransactionStarted && $db2 instanceof PDO && $db2->inTransaction()) {
                $db2->rollBack();
              }

              if (!isRetryablePdoException(ex: $ex)) {
                setToast(message: ERR_USRM_DB_W_003['public_msg'], type: 'danger', errorCode: ERR_USRM_DB_W_003['code']);
                logAppError(
                  db2: $db2,
                  errorCode: ERR_USRM_DB_W_003,
                  usercode: $studentUsercode,
                  userRole: !empty($_SESSION['usercode']) ? getUserRoleUsingUsercode(usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null) : null,
                  url: getCurrentURL(),
                  detail: 'Error deleting student record: ' . $ex->getMessage()
                );
                break;
              }

              if ($currentAttemptForDeletingStudentRecord === $maxRetriesForDeletingStudentRecord) {
                setToast(message: ERR_USRM_DB_W_003['public_msg'], type: 'danger', errorCode: ERR_USRM_DB_W_003['code']);
                break;
              }

              sleep(seconds: 2 ** $currentAttemptForDeletingStudentRecord);
            }
          }
        }
      }
      else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
    }

    if (isset($_POST['deleteFacultyRecord'])) {
      $csrfToken = escapeOutput(value: $_POST['csrf_token'] ?? null);

      if (validateCSRFToken(token: $csrfToken)) { // CSRF Validation
        unsetCsrfToken();

        $facultyId = (int)($_POST['delete_faculty_id'] ?? 0);
        $facultyUsercode = $facultyId > 0 ? ciFetchUsercodeById(db: $db1, db2: $db2, table: 'faculty_details', idColumn: 'faculty_id', usercodeColumn: 'faculty_usercode', id: $facultyId) : null;

        if (is_null(value: $facultyUsercode)) {
          setToast(message: 'Invalid faculty record. Please try again.', type: 'danger');
        }
        else {
          $maxRetriesForDeletingFacultyRecord = 3;

          for ($currentAttemptForDeletingFacultyRecord = 1; $currentAttemptForDeletingFacultyRecord <= $maxRetriesForDeletingFacultyRecord; $currentAttemptForDeletingFacultyRecord++) {
            $db2TransactionStarted = false;

            try {
              $db1->beginTransaction();

              if ($db2 instanceof PDO) {
                $db2->beginTransaction();
                $db2TransactionStarted = true;

                foreach (['DELETE FROM email_records WHERE email_usercode = :usercode', 'DELETE FROM app_errorLog WHERE error_usercode = :usercode'] as $sql) {
                  $stmt = $db2->prepare(query: $sql);
                  $stmt->bindValue(param: ':usercode', value: $facultyUsercode);
                  $stmt->execute();
                }
              }

              foreach (['faculty_devicedetails', 'faculty_configurations', 'faculty_timestamps'] as $table) {
                $stmt = $db1->prepare(query: "DELETE FROM $table WHERE faculty_usercode = :usercode");
                $stmt->bindValue(param: ':usercode', value: $facultyUsercode);
                $stmt->execute();
              }

              $deleteDetails = $db1->prepare(query: 'DELETE FROM faculty_details WHERE faculty_usercode = :usercode LIMIT 1');
              $deleteDetails->bindValue(param: ':usercode', value: $facultyUsercode);
              $deleteDetails->execute();

              if ($db2TransactionStarted) {
                $db2->commit();
              }

              $db1->commit();
              setToast(message: 'Faculty record deleted successfully.', type: 'success');
              redirectTo(url: './?view=faculty');
              // Redirect To Function is equivalent of using break; statement
            }
            catch (PDOException $ex) {
              if ($db1->inTransaction()) {
                $db1->rollBack();
              }
              if ($db2TransactionStarted && $db2 instanceof PDO && $db2->inTransaction()) {
                $db2->rollBack();
              }

              if (!isRetryablePdoException(ex: $ex)) {
                setToast(message: ERR_USRM_DB_W_004['public_msg'], type: 'danger', errorCode: ERR_USRM_DB_W_004['code']);
                logAppError(
                  db2: $db2,
                  errorCode: ERR_USRM_DB_W_004,
                  usercode: $facultyUsercode,
                  userRole: !empty($_SESSION['usercode']) ? getUserRoleUsingUsercode(usercode: !empty($_SESSION['usercode']) ? $_SESSION['usercode'] : null) : null,
                  url: getCurrentURL(),
                  detail: 'Error deleting faculty record: ' . $ex->getMessage()
                );
                break;
              }

              if ($currentAttemptForDeletingFacultyRecord === $maxRetriesForDeletingFacultyRecord) {
                setToast(message: ERR_USRM_DB_W_004['public_msg'], type: 'danger', errorCode: ERR_USRM_DB_W_004['code']);
                break;
              }

              sleep(seconds: 2 ** $currentAttemptForDeletingFacultyRecord);
            }
          }
        }
      }
      else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
    }

    $fetchedRecords = [];
    $activeRecordRole = null;
    $pageHeading = 'User Records';
    $pageSubheading = 'Choose a record type to inspect account data.';

    if (checkForEquality(value1: $viewParameter, value2: 'student', equalityType: 'strict')) {
      $fetchedRecords = ciFetchStudentRecords(db: $db1, db2: $db2);
      $activeRecordRole = 'student';
      $pageHeading = 'Student Records';
      $pageSubheading = 'View, edit, or delete registered student accounts.';
    }
    elseif (checkForEquality(value1: $viewParameter, value2: 'faculty', equalityType: 'strict')) {
      $fetchedRecords = ciFetchFacultyRecords(db: $db1, db2: $db2);
      $activeRecordRole = 'faculty';
      $pageHeading = 'Faculty Records';
      $pageSubheading = 'View, edit, or delete registered faculty accounts.';
    }
    elseif (checkForEquality(value1: $viewParameter, value2: 'admin', equalityType: 'strict')) {
      $fetchedRecords = ciFetchAdminRecords(db: $db1, db2: $db2);
      $activeRecordRole = 'admin';
      $pageHeading = 'Admin Records';
      $pageSubheading = 'View registered administrator accounts.';
    }

    $csrfTokenValue = htmlspecialchars(string: generateCsrfToken(), flags: ENT_QUOTES, encoding: 'UTF-8');

    return get_defined_vars();
  }
