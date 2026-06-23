<?php
require __DIR__ . '/../bootstrap.php';

$bootstrapData = bootstrapAccounts(options: [
  'require_login' => true,
  'required_roles' => ['admin'],
]);

extract(array: $bootstrapData);
?>

<?php // Backend for User Manager
  $batchListConfig = retrieveActiveBatchlist(db: $db2);
  $activeBatchList = json_decode(json: (string) ($batchListConfig['value'] ?? '[]'), associative: true);
  if (!is_array(value: $activeBatchList)) {
    $activeBatchList = [];
  }

  function ciEscape(mixed $value): string
  {
    return htmlspecialchars(string: (string) ($value ?? ''), flags: ENT_QUOTES, encoding: 'UTF-8');
  }

  function ciDecode(mixed $value): string
  {
    return decodeOutput(value: (string) ($value ?? ''));
  }

  function ciDisplay(mixed $value): string
  {
    return ciEscape(value: ciDecode(value: $value));
  }

  function ciNullableString(mixed $value): ?string
  {
    $value = trim(string: (string) ($value ?? ''));
    return $value === '' ? null : $value;
  }

  function ciBindNullableString(PDOStatement $stmt, string $parameter, ?string $value): void
  {
    $stmt->bindValue(param: $parameter, value: $value, type: $value === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
  }

  function ciJsonForDataset(array $record): string
  {
    unset(
      $record['student_password'],
      $record['faculty_password'],
      $record['faculty_reference_code'],
      $record['admin_password'],
      $record['student_current_active_session'],
      $record['faculty_current_active_session'],
      $record['admin_current_active_session']
    );

    return htmlspecialchars(
      string: json_encode(value: $record, flags: JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP), flags: ENT_QUOTES, encoding: 'UTF-8'
    );
  }

  function ciFetchStudentRecords(PDO $db): array
  {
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
          ORDER BY sd.student_id DESC'
      );

      return $stmt->fetchAll(mode: PDO::FETCH_ASSOC) ?: [];
    } catch (PDOException) {
      return [];
    }
  }

  function ciFetchFacultyRecords(PDO $db): array
  {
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
          ORDER BY fd.faculty_id DESC'
      );

      return $stmt->fetchAll(mode: PDO::FETCH_ASSOC) ?: [];
    } catch (PDOException) {
      return [];
    }
  }

  function ciFetchAdminRecords(PDO $db): array
  {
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
          ORDER BY admin_id DESC'
      );

      return $stmt->fetchAll(mode: PDO::FETCH_ASSOC) ?: [];
    } catch (PDOException) {
      return [];
    }
  }

  function ciStudentEmailExists(PDO $db, string $email, int $studentId): bool
  {
    $stmt = $db->prepare(query: 'SELECT student_id FROM student_details WHERE student_email = :email AND student_id != :id LIMIT 1');
    $stmt->bindValue(param: ':email', value: $email);
    $stmt->bindValue(param: ':id', value: $studentId, type: PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchColumn() !== false;
  }

  function ciStudentUsernameExists(PDO $db, string $username, int $studentId): bool
  {
    $stmt = $db->prepare(query: 'SELECT student_id FROM student_details WHERE student_username = :username AND student_id != :id LIMIT 1');
    $stmt->bindValue(param: ':username', value: $username);
    $stmt->bindValue(param: ':id', value: $studentId, type: PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchColumn() !== false;
  }

  function ciFacultyEmailExists(PDO $db, string $email, int $facultyId): bool
  {
    $stmt = $db->prepare(query: 'SELECT faculty_id FROM faculty_details WHERE faculty_email = :email AND faculty_id != :id LIMIT 1');
    $stmt->bindValue(param: ':email', value: $email);
    $stmt->bindValue(param: ':id', value: $facultyId, type: PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchColumn() !== false;
  }

  function ciFacultyUsernameExists(PDO $db, string $username, int $facultyId): bool
  {
    $stmt = $db->prepare(query: 'SELECT faculty_id FROM faculty_details WHERE faculty_username = :username AND faculty_id != :id LIMIT 1');
    $stmt->bindValue(param: ':username', value: $username);
    $stmt->bindValue(param: ':id', value: $facultyId, type: PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchColumn() !== false;
  }

  function ciFetchUsercodeById(PDO $db, string $table, string $idColumn, string $usercodeColumn, int $id): ?string
  {
    $stmt = $db->prepare(query: "SELECT $usercodeColumn FROM $table WHERE $idColumn = :id LIMIT 1");
    $stmt->bindValue(param: ':id', value: $id, type: PDO::PARAM_INT);
    $stmt->execute();

    $usercode = $stmt->fetchColumn();
    return is_string(value: $usercode) && $usercode !== '' ? $usercode : null;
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

    if (validateCsrfToken(token: $csrfToken)) {
      unsetCsrfToken();

      $studentId = (int) ($_POST['edit_student_id'] ?? 0);
      $studentName = trim(string: (string) ($_POST['edit_student_name'] ?? ''));
      $studentEmail = trim(string: (string) ($_POST['edit_student_email'] ?? ''));
      $studentUsername = ciNullableString(value: $_POST['edit_student_username'] ?? null);
      $studentFatherName = ciNullableString(value: $_POST['edit_student_father_name'] ?? null);
      $studentGuardianName = ciNullableString(value: $_POST['edit_student_guardian_name'] ?? null);
      $studentBatchDetails = ciNullableString(value: $_POST['edit_student_batch_details'] ?? null);
      $studentSchoolName = ciNullableString(value: $_POST['edit_student_school_name'] ?? null);
      $studentBio = ciNullableString(value: $_POST['edit_student_bio'] ?? null);
      $activationStatus = isset($_POST['edit_student_account_activation_status']) ? 1 : 0;
      $emailPreference = isset($_POST['edit_student_has_opted_email_communication']) ? 1 : 0;
      $malpracticeCounter = max(0, min(9, (int) ($_POST['edit_student_malpractice_counter'] ?? 0)));

      $isValid = true;

      if ($studentId <= 0 || $studentName === '' || strlen(string: $studentName) < 2) {
        setToast(message: 'Please provide a valid student record and name.', type: 'danger', duration: 6000);
        $isValid = false;
      }

      if ($isValid && !validateEmail(email: $studentEmail)) {
        setToast(message: 'Please provide a valid student email address.', type: 'danger', duration: 6000);
        $isValid = false;
      }

      if ($isValid && $studentUsername !== null && !validateUsername(username: $studentUsername)) {
        setToast(message: 'Student username must be 3-16 alphanumeric characters and include both letters and numbers.', type: 'danger');
        $isValid = false;
      }

      if ($isValid) {
        try {
          if (ciStudentEmailExists(db: $db1, email: $studentEmail, studentId: $studentId)) {
            setToast(message: 'This email address is already used by another student.', type: 'danger', duration: 6000);
            $isValid = false;
          } elseif ($studentUsername !== null && ciStudentUsernameExists(db: $db1, username: $studentUsername, studentId: $studentId)) {
            setToast(message: 'This username is already used by another student.', type: 'danger', duration: 6000);
            $isValid = false;
          }
        } catch (PDOException) {
          setToast(message: 'Unable to validate the student record. Please try again.', type: 'danger', duration: 6000);
          $isValid = false;
        }
      }

      if ($isValid) {
        $attempt = 0;
        $maxRetries = 3;

        while ($attempt < $maxRetries) {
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
            setToast(message: 'Student record updated successfully.', type: 'success', duration: 5000);
            redirectTo(url: './?view=students');
            // Redirect To Function is equivalent of using break; statement
          } catch (PDOException $ex) {
            if ($db1->inTransaction()) {
              $db1->rollBack();
            }

            if (!isRetryablePdoException(ex: $ex)) {
              setToast(message: 'An error occurred while updating the student record.', type: 'danger');
              logAppError(db: $db2, usercode: null, url: getCurrentURL(), type: 'DATABASE', desc: 'Error updating student record: ' . $ex->getMessage());
              break;
            }

            $attempt++;
            sleep(seconds: 3);
          }
        }

        if ($attempt >= $maxRetries) {
          setToast(message: 'Failed to update the student record after multiple attempts.', type: 'danger');
        }
      }
    } else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
  }

  if (isset($_POST['editFacultyRecord'])) {
    $csrfToken = escapeOutput(value: $_POST['csrf_token'] ?? null);

    if (validateCsrfToken(token: $csrfToken)) {
      unsetCsrfToken();

      $facultyId = (int) ($_POST['edit_faculty_id'] ?? 0);
      $facultyName = trim(string: (string) ($_POST['edit_faculty_name'] ?? ''));
      $facultyEmail = trim(string: (string) ($_POST['edit_faculty_email'] ?? ''));
      $facultyUsername = ciNullableString(value: $_POST['edit_faculty_username'] ?? null);
      $facultyBio = ciNullableString(value: $_POST['edit_faculty_bio'] ?? null);
      $activationStatus = isset($_POST['edit_faculty_account_activation_status']) ? 1 : 0;
      $emailPreference = isset($_POST['edit_faculty_has_opted_email_communication']) ? 1 : 0;

      $rawEditPairs = json_decode(json: $_POST['edit_faculty_batch_subject_map'] ?? '[]', associative: true) ?: [];
      $activeSubjectsRaw = retrieveActiveSubjectlist(db: $db2);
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
        setToast(message: 'Please provide a valid faculty record and name.', type: 'danger', duration: 6000);
        $isValid = false;
      }

      if ($isValid && !validateEmail(email: $facultyEmail)) {
        setToast(message: 'Please provide a valid faculty email address.', type: 'danger', duration: 6000);
        $isValid = false;
      }

      if ($isValid && $facultyUsername !== null && !validateUsername(username: $facultyUsername)) {
        setToast(message: 'Faculty username must be 3-16 alphanumeric characters and include both letters and numbers.', type: 'danger');
        $isValid = false;
      }
      if ($isValid && empty($editPairs)) {
        setToast(message: 'Please select at least one batch for this faculty member.', type: 'danger', duration: 6000);
        $isValid = false;
      }

      if ($isValid) {
        try {
          if (ciFacultyEmailExists(db: $db1, email: $facultyEmail, facultyId: $facultyId)) {
            setToast(message: 'This email address is already used by another faculty member.', type: 'danger', duration: 6000);
            $isValid = false;
          } elseif ($facultyUsername !== null && ciFacultyUsernameExists(db: $db1, username: $facultyUsername, facultyId: $facultyId)) {
            setToast(message: 'This username is already used by another faculty member.', type: 'danger', duration: 6000);
            $isValid = false;
          }
        } catch (PDOException) {
          setToast(message: 'Unable to validate the faculty record. Please try again.', type: 'danger', duration: 6000);
          $isValid = false;
        }
      }

      if ($isValid) {
        $attempt = 0;
        $maxRetries = 3;

        while ($attempt < $maxRetries) {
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
            setToast(message: 'Faculty record updated successfully.', type: 'success', duration: 5000);
            redirectTo(url: './?view=faculty');
            // Redirect To Function is equivalent of using break; statement
          } catch (PDOException $ex) {
            if ($db1->inTransaction()) {
              $db1->rollBack();
            }

            if (!isRetryablePdoException(ex: $ex)) {
              setToast(message: 'An error occurred while updating the faculty record.', type: 'danger');
              logAppError(db: $db2, usercode: null, url: getCurrentURL(), type: 'DATABASE', desc: 'Error updating faculty record: ' . $ex->getMessage());
              break;
            }

            $attempt++;
            sleep(seconds: 3);
          }
        }

        if ($attempt >= $maxRetries) {
          setToast(message: 'Failed to update the faculty record after multiple attempts.', type: 'danger');
        }
      }
    } else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
  }

  if (isset($_POST['deleteStudentRecord'])) {
    $csrfToken = escapeOutput(value: $_POST['csrf_token'] ?? null);

    if (validateCsrfToken(token: $csrfToken)) {
      unsetCsrfToken();

      $studentId = (int) ($_POST['delete_student_id'] ?? 0);
      $studentUsercode = $studentId > 0
        ? ciFetchUsercodeById(db: $db1, table: 'student_details', idColumn: 'student_id', usercodeColumn: 'student_usercode', id: $studentId)
        : null;

      if ($studentUsercode === null) {
        setToast(message: 'Invalid student record. Please try again.', type: 'danger', duration: 6000);
      } else {
        $attempt = 0;
        $maxRetries = 3;

        while ($attempt < $maxRetries) {
          $db2TransactionStarted = false;

          try {
            $db1->beginTransaction();

            if ($db2 instanceof PDO) {
              $db2->beginTransaction();
              $db2TransactionStarted = true;

              foreach (['DELETE FROM email_records WHERE email_usercode = :usercode',
                  'DELETE FROM app_errorLog WHERE error_usercode = :usercode'] as $sql) {
                $stmt = $db2->prepare(query: $sql);
                $stmt->bindValue(param: ':usercode', value: $studentUsercode);
                $stmt->execute();
              }
            }

            foreach (['student_devicedetails', 'student_configurations', 'student_timestamps'] as $table) {
              $stmt = $db1->prepare(
                query: "DELETE FROM $table
                        WHERE student_usercode = :usercode"
              );
              $stmt->bindValue(param: ':usercode', value: $studentUsercode);
              $stmt->execute();
            }

            $deleteDetails = $db1->prepare(
              query: 'DELETE FROM student_details 
                      WHERE student_usercode = :usercode 
                      LIMIT 1'
            );
            $deleteDetails->bindValue(param: ':usercode', value: $studentUsercode);
            $deleteDetails->execute();

            if ($db2TransactionStarted) {
              $db2->commit();
            }

            $db1->commit();
            setToast(message: 'Student record deleted successfully.', type: 'success', duration: 5000);
            redirectTo(url: './?view=students');
            // Redirect To Function is equivalent of using break; statement
          } catch (PDOException $ex) {
            if ($db1->inTransaction()) {
              $db1->rollBack();
            }
            if ($db2TransactionStarted && $db2 instanceof PDO && $db2->inTransaction()) {
              $db2->rollBack();
            }

            if (!isRetryablePdoException(ex: $ex)) {
              setToast(message: 'An error occurred while deleting the student record.', type: 'danger');
              logAppError(db: $db2, usercode: $studentUsercode, url: getCurrentURL(), type: 'DATABASE', desc: 'Error deleting student record: ' . $ex->getMessage());
              break;
            }

            $attempt++;
            sleep(seconds: 3);
          }
        }

        if ($attempt >= $maxRetries) {
          setToast(message: 'Failed to delete the student record after multiple attempts.', type: 'danger');
        }
      }
    } else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
  }

  if (isset($_POST['deleteFacultyRecord'])) {
    $csrfToken = escapeOutput(value: $_POST['csrf_token'] ?? null);

    if (validateCsrfToken(token: $csrfToken)) {
      unsetCsrfToken();

      $facultyId = (int) ($_POST['delete_faculty_id'] ?? 0);
      $facultyUsercode = $facultyId > 0
        ? ciFetchUsercodeById(db: $db1, table: 'faculty_details', idColumn: 'faculty_id', usercodeColumn: 'faculty_usercode', id: $facultyId)
        : null;

      if ($facultyUsercode === null) {
        setToast(message: 'Invalid faculty record. Please try again.', type: 'danger', duration: 6000);
      } else {
        $attempt = 0;
        $maxRetries = 3;

        while ($attempt < $maxRetries) {
          $db2TransactionStarted = false;

          try {
            $db1->beginTransaction();

            if ($db2 instanceof PDO) {
              $db2->beginTransaction();
              $db2TransactionStarted = true;

              foreach (
                [
                  'DELETE FROM email_records WHERE email_usercode = :usercode',
                  'DELETE FROM app_errorLog WHERE error_usercode = :usercode',
                ] as $sql
              ) {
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
            setToast(message: 'Faculty record deleted successfully.', type: 'success', duration: 5000);
            redirectTo(url: './?view=faculty');
            // Redirect To Function is equivalent of using break; statement
          } catch (PDOException $ex) {
            if ($db1->inTransaction()) {
              $db1->rollBack();
            }
            if ($db2TransactionStarted && $db2 instanceof PDO && $db2->inTransaction()) {
              $db2->rollBack();
            }

            if (!isRetryablePdoException(ex: $ex)) {
              setToast(message: 'An error occurred while deleting the faculty record.', type: 'danger');
              logAppError(db: $db2, usercode: $facultyUsercode, url: getCurrentURL(), type: 'DATABASE', desc: 'Error deleting faculty record: ' . $ex->getMessage());
              break;
            }

            $attempt++;
            sleep(seconds: 3);
          }
        }

        if ($attempt >= $maxRetries) {
          setToast(message: 'Failed to delete the faculty record after multiple attempts.', type: 'danger');
        }
      }
    } else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
  }

  $fetchedRecords = [];
  $activeRecordRole = null;
  $pageHeading = 'User Records';
  $pageSubheading = 'Choose a record type to inspect account data.';

  if (checkForEquality(value1: $viewParameter, value2: 'student', equalityType: 'strict')) {
    $fetchedRecords = ciFetchStudentRecords(db: $db1);
    $activeRecordRole = 'student';
    $pageHeading = 'Student Records';
    $pageSubheading = 'View, edit, or delete registered student accounts.';
  } elseif (checkForEquality(value1: $viewParameter, value2: 'faculty', equalityType: 'strict')) {
    $fetchedRecords = ciFetchFacultyRecords(db: $db1);
    $activeRecordRole = 'faculty';
    $pageHeading = 'Faculty Records';
    $pageSubheading = 'View, edit, or delete registered faculty accounts.';
  } elseif (checkForEquality(value1: $viewParameter, value2: 'admin', equalityType: 'strict')) {
    $fetchedRecords = ciFetchAdminRecords(db: $db1);
    $activeRecordRole = 'admin';
    $pageHeading = 'Admin Records';
    $pageSubheading = 'View registered administrator accounts.';
  }

  $csrfTokenValue = htmlspecialchars(string: generateCsrfToken(), flags: ENT_QUOTES, encoding: 'UTF-8');
?>

<?php // Headers
$page_title = "View Users List | Career Institute";

require_once '../components/accounts/header.php'; 

$breadcrumb_url_1 = '../dashboard/';
$breadcrumb_title_1 = 'Dashboard';

$breadcrumb_url_active = './';
$breadcrumb_title_active = 'View Users List';

require_once '../components/breadcrumb.php';
?>

<link rel="stylesheet" type="text/css" href="./userManager.css">

<section class="flex-grow-1 justify-content-start">
  <div class="container-xxl d-flex flex-column">
    <div class="row gx-0 align-items-start justify-content-center">
      <div class="col-12 px-8 py-8">
        <div class="d-flex align-items-start justify-content-between flex-wrap gap-3 mb-6">
          <div>
            <h2 class="fw-bold mb-1"><?php echo ciEscape(value: $pageHeading); ?></h2>
            <p class="text-body-secondary mb-0"><?php echo ciEscape(value: $pageSubheading); ?></p>
          </div>
          <?php if ($viewParameter !== null): ?>
            <a class="btn btn-outline-secondary rounded-pill px-4" href="./">Change List</a>
          <?php endif; ?>
        </div>

        <form method="POST"
              action="./"
              class="mb-8 px-lg-10 <?php echo ($viewParameter) ? 'd-none' : 'd-block'; ?>">
          <div class="d-flex row justify-content-center align-items-center mb-10">
            <div class="col form-group mb-7">
              <label class="form-label fw-semibold">Select User Role</label>
              <label>
                <select class="form-select form-select-lg"
                  name="user_role"
                  required>
                  <option value="" selected disabled>Choose User Role</option>
                  <option value="student">Students</option>
                  <option value="faculty">Faculty</option>
                  <option value="admin">Admin</option>
                </select>
              </label>
            </div>
            <div class="col">
              <button class="btn btn-primary btn-sm rounded-pill"
                type="submit"
                name="viewUserBtn">View User List</button>
            </div>
          </div>
        </form>

        <?php if ($viewParameter !== null): ?>
          <?php if (!empty($fetchedRecords)): ?>
            <div class="mb-4 d-flex align-items-center gap-3 flex-wrap"
                 style="max-width: 500px;">
              <div class="position-relative flex-grow-1">
                <span class="material-symbols-outlined position-absolute text-body-tertiary"
                  style="top:50%;
                         right:1rem;
                         transform:translateY(-50%);
                         font-size:1.5rem;
                         pointer-events:none;">
                  search
                </span>
                <label for="recordSearchInput">
                  <input type="search"
                         id="recordSearchInput"
                         class="form-control form-control-lg ps-5"
                         placeholder="Search by name, email, or user code..."
                         autocomplete="off" />
                </label>
              </div>
              <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2 fs-sm" id="recordCountBadge">
                <?php echo count(value: $fetchedRecords); ?> Record(s)
              </span>
            </div>

            <div class="table-responsive">
              <table class="table table-bordered table-striped table-sm align-middle text-center" id="recordTable">
                <thead class="table-primary">
                  <tr>
                    <?php if ($activeRecordRole === 'student'): ?>
                      <th>Student</th>
                      <th>User Code</th>
                      <th>Batch</th>
                      <th>Account Status</th>
                      <th>Email Updates</th>
                      <th>Actions</th>
                    <?php elseif ($activeRecordRole === 'faculty'): ?>
                      <th>Faculty</th>
                      <th>User Code</th>
                      <th>Status</th>
                      <th>Email Updates</th>
                      <th>Actions</th>
                    <?php else: ?>
                      <th>Admin</th>
                      <th>User Code</th>
                      <th>Current Session</th>
                      <th>Actions</th>
                    <?php endif; ?>
                  </tr>
                </thead>
                <tbody id="recordTableBody">
                  <?php foreach ($fetchedRecords as $record): ?>
                    <?php
                    $displayName = $activeRecordRole === 'student'
                      ? ($record['student_name'] ?? '')
                      : ($activeRecordRole === 'faculty' ? ($record['faculty_name'] ?? '') : ($record['admin_name'] ?? ''));
                    $displayEmail = $activeRecordRole === 'student'
                      ? ($record['student_email'] ?? '')
                      : ($activeRecordRole === 'faculty' ? ($record['faculty_email'] ?? '') : ($record['admin_email'] ?? ''));
                    $displayUsercode = $activeRecordRole === 'student'
                      ? ($record['student_usercode'] ?? '')
                      : ($activeRecordRole === 'faculty' ? ($record['faculty_usercode'] ?? '') : ($record['admin_usercode'] ?? ''));
                    $searchName = strtolower(string: ciDisplay(value: $displayName));
                    $searchEmail = strtolower(string: ciDisplay(value: $displayEmail));
                    $searchUsercode = strtolower(string: ciDisplay(value: $displayUsercode));
                    ?>
                    <tr data-search-name="<?php echo $searchName; ?>"
                        data-search-email="<?php echo $searchEmail; ?>"
                        data-search-usercode="<?php echo $searchUsercode; ?>">
                      <?php if ($activeRecordRole === 'student'): ?>
                        <td class="text-start">
                          <div class="fw-semibold">
                            <?php echo ciDisplay(value: $displayName ?: 'Unnamed Student'); ?>
                          </div>
                          <div class="text-body-secondary fs-sm">
                            <?php echo ciDisplay(value: $displayEmail); ?>
                          </div>
                        </td>
                        <td>
                          <code class="fs-sm">
                            <?php echo ciDisplay(value: $displayUsercode); ?>
                          </code>
                        </td>
                        <td><?php echo ciDisplay(value: prettyPrintClassCode(code: ciDecode(value: $record['student_batch_details'] ?? ''))); ?></td>
                        <td>
                          <?php if ((int) ($record['student_account_activation_status'] ?? 0) === 1): ?>
                            <span class="badge bg-success-subtle text-success rounded-pill px-3">Active</span>
                          <?php else: ?>
                            <span class="badge bg-warning-subtle text-danger rounded-pill px-3">Inactive</span>
                          <?php endif; ?>
                        </td>
                        <td>
                          <?php if ((int) ($record['student_has_opted_email_communication'] ?? 0) === 1): ?>
                            <span class="badge bg-success-subtle text-success rounded-pill px-3">Active</span>
                          <?php else: ?>
                            <span class="badge bg-warning-subtle text-danger rounded-pill px-3">Inactive</span>
                          <?php endif; ?>
                        </td>
                        <td>
                          <div class="d-flex align-items-center justify-content-center gap-2 flex-wrap">
                            <button type="button"
                              class="btn btn-outline-primary btn-sm rounded-pill px-3 py-1"
                              data-record="<?php echo ciJsonForDataset(record: $record); ?>"
                              data-role="student"
                              onclick="openViewRecordDialog(this)">
                              View
                            </button>
                            <button type="button"
                              class="btn btn-outline-secondary btn-sm rounded-pill px-3 py-1"
                              data-record="<?php echo ciJsonForDataset(record: $record); ?>"
                              onclick="openEditStudentDialog(this)">
                              Edit
                            </button>
                            <button type="button"
                              class="btn btn-outline-danger btn-sm rounded-pill px-3 py-1"
                              data-id="<?php echo (int) ($record['student_id'] ?? 0); ?>"
                              data-name="<?php echo ciDisplay(value: $displayName ?: $displayUsercode); ?>"
                              onclick="openDeleteStudentDialog(this)">
                              Delete
                            </button>
                          </div>
                        </td>
                      <?php elseif ($activeRecordRole === 'faculty'): ?>
                        <td class="text-start">
                          <div class="fw-semibold"><?php echo ciDisplay(value: $displayName ?: 'Unnamed Faculty'); ?></div>
                          <div class="text-body-secondary fs-sm"><?php echo ciDisplay(value: $displayEmail); ?></div>
                        </td>
                        <td><code class="fs-sm"><?php echo ciDisplay(value: $displayUsercode); ?></code></td>
                        <td>
                          <?php if ((int) ($record['faculty_account_activation_status'] ?? 0) === 1): ?>
                            <span class="badge bg-success-subtle text-success rounded-pill px-3">Active</span>
                          <?php else: ?>
                            <span class="badge bg-warning-subtle text-warning rounded-pill px-3">Pending</span>
                          <?php endif; ?>
                        </td>
                        <td>
                          <?php if ((int) ($record['faculty_has_opted_email_communication'] ?? 0) === 1): ?>
                            <span class="badge bg-primary-subtle text-primary rounded-pill px-3">Enabled</span>
                          <?php else: ?>
                            <span class="badge bg-secondary-subtle text-secondary rounded-pill px-3">Disabled</span>
                          <?php endif; ?>
                        </td>
                        <td>
                          <div class="d-flex align-items-center justify-content-center gap-2 flex-wrap">
                            <button type="button"
                              class="btn btn-outline-primary btn-sm rounded-pill px-3 py-1"
                              data-record="<?php echo ciJsonForDataset(record: $record); ?>"
                              data-role="faculty"
                              onclick="openViewRecordDialog(this)">
                              View
                            </button>
                            <button type="button"
                              class="btn btn-outline-secondary btn-sm rounded-pill px-3 py-1"
                              data-record="<?php echo ciJsonForDataset(record: $record); ?>"
                              onclick="openEditFacultyDialog(this)">
                              Edit
                            </button>
                            <button type="button"
                              class="btn btn-outline-danger btn-sm rounded-pill px-3 py-1"
                              data-id="<?php echo (int) ($record['faculty_id'] ?? 0); ?>"
                              data-name="<?php echo ciDisplay(value: $displayName ?: $displayUsercode); ?>"
                              onclick="openDeleteFacultyDialog(this)">
                              Delete
                            </button>
                          </div>
                        </td>
                      <?php else: ?>
                        <td class="text-start">
                          <div class="fw-semibold"><?php echo ciDisplay(value: $displayName ?: 'Unnamed Admin'); ?></div>
                          <div class="text-body-secondary fs-sm"><?php echo ciDisplay(value: $displayEmail); ?></div>
                        </td>
                        <td><code class="fs-sm"><?php echo ciDisplay(value: $displayUsercode); ?></code></td>
                        <td>
                          <?php echo !empty($record['admin_current_active_session'])
                            ? '<span class="badge bg-success-subtle text-success rounded-pill px-3">Signed in</span>'
                            : '<span class="badge bg-secondary-subtle text-secondary rounded-pill px-3">No session</span>'; ?>
                        </td>
                        <td>
                          <button type="button"
                            class="btn btn-outline-primary btn-sm rounded-pill px-3 py-1"
                            data-record="<?php echo ciJsonForDataset(record: $record); ?>"
                            data-role="admin"
                            onclick="openViewRecordDialog(this)">
                            View
                          </button>
                        </td>
                      <?php endif; ?>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>

              <div id="noRecordResults" class="text-center py-6 d-none">
                <span class="material-symbols-outlined text-body-tertiary mb-2" style="font-size:2.5rem;">search_off</span>
                <p class="fw-semibold mb-1">No Results Found</p>
                <p class="text-body-secondary fs-sm mb-0">No record matches your search query.</p>
              </div>
            </div>
          <?php else: ?>
            <div class="text-center py-7">
              <span class="material-symbols-outlined text-body-tertiary mb-3" style="font-size:3rem;">inbox</span>
              <p class="fw-semibold mb-1">No Records Found</p>
              <p class="text-body-secondary fs-sm mb-0">There are no records available for this list.</p>
            </div>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<dialog class="ci-dialog" id="viewRecordDialog" aria-labelledby="viewRecordDialogTitle">
  <div class="ci-dialog__header">
    <div>
      <h5 class="fw-semibold mb-0" id="viewRecordDialogTitle">Record Details</h5>
      <small class="text-body-secondary" id="viewRecordDialogSubtitle"></small>
    </div>
    <button type="button" class="ci-dialog__close" onclick="closeDialog('viewRecordDialog')" aria-label="Close"></button>
  </div>
  <div class="ci-dialog__body">
    <div class="ci-record-grid" id="viewRecordGrid"></div>
  </div>
  <div class="ci-dialog__footer">
    <button type="button"
      class="btn btn-outline-secondary rounded-pill px-4"
      onclick="closeDialog('viewRecordDialog')">Close</button>
  </div>
</dialog>

<dialog class="ci-dialog" id="editStudentDialog" aria-labelledby="editStudentDialogTitle">
  <form method="POST" action="./?view=students">
    <div class="ci-dialog__header">
      <div>
        <h5 class="fw-semibold mb-0" id="editStudentDialogTitle">Edit Student Record</h5>
        <small class="text-body-secondary">Updates apply to details, configuration, and timestamp email references.</small>
      </div>
      <button type="button" class="ci-dialog__close" onclick="closeDialog('editStudentDialog')" aria-label="Close"></button>
    </div>
    <div class="ci-dialog__body">
      <input type="hidden" name="edit_student_id" id="edit_student_id">

      <div class="row g-3">
        <div class="col-12 col-md-6">
          <label class="form-label fw-semibold fs-sm mb-1" for="edit_student_name">Full Name</label>
          <input class="form-control" id="edit_student_name" name="edit_student_name" type="text" required>
        </div>
        <div class="col-12 col-md-6">
          <label class="form-label fw-semibold fs-sm mb-1" for="edit_student_email">Email</label>
          <input class="form-control" id="edit_student_email" name="edit_student_email" type="email" required>
        </div>
        <div class="col-12 col-md-6">
          <label class="form-label fw-semibold fs-sm mb-1" for="edit_student_username">Username</label>
          <input class="form-control" id="edit_student_username" name="edit_student_username" type="text">
        </div>
        <div class="col-12 col-md-6">
          <label class="form-label fw-semibold fs-sm mb-1" for="edit_student_batch_details">Batch</label>
          <select class="form-select" id="edit_student_batch_details" name="edit_student_batch_details">
            <option value="" disabled selected>No Batch Selected</option>
            <?php foreach ($activeBatchList as $batch): ?>
              <option value="<?php echo ciEscape(value: $batch); ?>"><?php echo ciEscape(value: prettyPrintClassCode(code: $batch)); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-12 col-md-6">
          <label class="form-label fw-semibold fs-sm mb-1" for="edit_student_father_name">Father Name</label>
          <input class="form-control" id="edit_student_father_name" name="edit_student_father_name" type="text">
        </div>
        <div class="col-12 col-md-6">
          <label class="form-label fw-semibold fs-sm mb-1" for="edit_student_guardian_name">Guardian Name</label>
          <input class="form-control" id="edit_student_guardian_name" name="edit_student_guardian_name" type="text">
        </div>
        <div class="col-12">
          <label class="form-label fw-semibold fs-sm mb-1" for="edit_student_school_name">School Name</label>
          <input class="form-control" id="edit_student_school_name" name="edit_student_school_name" type="text">
        </div>
        <div class="col-12">
          <label class="form-label fw-semibold fs-sm mb-1" for="edit_student_bio">Bio</label>
          <textarea class="form-control" id="edit_student_bio" name="edit_student_bio" rows="2" maxlength="255"></textarea>
        </div>
        <div class="col-12 col-md-6">
          <label class="form-label fw-semibold fs-sm mb-1" for="edit_student_malpractice_counter">Malpractice Counter</label>
          <input class="form-control" id="edit_student_malpractice_counter" name="edit_student_malpractice_counter" type="number" min="0" max="9" step="1">
        </div>
      </div>

      <div class="row g-3 mt-2">
        <?php
        $studentToggles = [
          'edit_student_account_activation_status' => 'Account Activated',
          'edit_student_has_opted_email_communication' => 'Email Communication',
        ];
        ?>
        <?php foreach ($studentToggles as $toggleId => $toggleLabel): ?>
          <div class="col-12 col-md-6">
            <div class="border rounded-3 px-3 py-3 h-100">
              <input class="form-check-input me-2"
                type="checkbox"
                id="<?php echo $toggleId; ?>"
                name="<?php echo $toggleId; ?>">
              <label class="form-check-label fs-sm fw-semibold" for="<?php echo $toggleId; ?>"><?php echo $toggleLabel; ?></label>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="ci-dialog__footer">
      <button type="button" class="btn btn-outline-secondary rounded-pill px-4" onclick="closeDialog('editStudentDialog')">Cancel</button>
      <input type="hidden" name="csrf_token" value="<?php echo $csrfTokenValue; ?>">
      <button type="submit" name="editStudentRecord" class="btn btn-primary rounded-pill px-4">Save Changes</button>
    </div>
  </form>
</dialog>

<dialog class="ci-dialog" id="editFacultyDialog" aria-labelledby="editFacultyDialogTitle">
  <form method="POST" action="./?view=faculty">
    <div class="ci-dialog__header">
      <div>
        <h5 class="fw-semibold mb-0" id="editFacultyDialogTitle">Edit Faculty Record</h5>
        <small class="text-body-secondary">Updates apply to details, configuration, and timestamp email references.</small>
      </div>
      <button type="button" class="ci-dialog__close" onclick="closeDialog('editFacultyDialog')" aria-label="Close"></button>
    </div>
    <div class="ci-dialog__body">
      <input type="hidden" name="edit_faculty_id" id="edit_faculty_id">

      <div class="row g-3">
        <div class="col-12 col-md-6">
          <label class="form-label fw-semibold fs-sm mb-1" for="edit_faculty_name">Full Name</label>
          <input class="form-control" id="edit_faculty_name" name="edit_faculty_name" type="text" required>
        </div>
        <div class="col-12 col-md-6">
          <label class="form-label fw-semibold fs-sm mb-1" for="edit_faculty_email">Email</label>
          <input class="form-control" id="edit_faculty_email" name="edit_faculty_email" type="email" required>
        </div>
        <div class="col-12 col-md-6">
          <label class="form-label fw-semibold fs-sm mb-1" for="edit_faculty_username">Username</label>
          <input class="form-control" id="edit_faculty_username" name="edit_faculty_username" type="text">
        </div>
        <div class="col-12">
          <label class="form-label fw-semibold fs-sm mb-1" for="edit_faculty_bio">Bio</label>
          <textarea class="form-control" id="edit_faculty_bio" name="edit_faculty_bio" rows="2" maxlength="255"></textarea>
        </div>
      </div>

      <div class="row g-3 mt-2">
        <?php
        $facultyToggles = [
          'edit_faculty_account_activation_status' => 'Account Activated',
          'edit_faculty_has_opted_email_communication' => 'Email Communication',
        ];
        ?>
        <?php foreach ($facultyToggles as $toggleId => $toggleLabel): ?>
          <div class="col-12 col-md-6">
            <div class="border rounded-3 px-3 py-3 h-100">
              <input class="form-check-input me-2"
                type="checkbox"
                id="<?php echo $toggleId; ?>"
                name="<?php echo $toggleId; ?>">
              <label class="form-check-label fs-sm fw-semibold" for="<?php echo $toggleId; ?>"><?php echo $toggleLabel; ?></label>
            </div>
          </div>
        <?php endforeach; ?>

        <div class="col-12">
          <label class="form-label fw-semibold fs-sm mb-2">Assigned Batches & Subjects</label>
          <?php
            $activeSubjectsRaw = retrieveActiveSubjectlist(db: $db2);
            $activeSubjectsList = json_decode(json: $activeSubjectsRaw['value'] ?? '[]', associative: true) ?: [];
          ?>
          <?php if (!empty($activeBatchList) && !empty($activeSubjectsList)): ?>
            <div class="d-flex gap-2 mb-3">
              <label for="umPickerBatch">
                <select class="form-select form-select-sm" id="umPickerBatch">
                  <option value="">Select batch...</option>
                  <?php foreach ($activeBatchList as $batchCode): ?>
                    <option value="<?php echo ciEscape(value: $batchCode); ?>">
                      <?php echo ciEscape(value: prettyPrintClassCode(code: $batchCode)); ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </label>
              <label for="umPickerSubject">
                <select class="form-select form-select-sm" id="umPickerSubject">
                  <option value="">Select subject...</option>
                  <?php foreach ($activeSubjectsList as $subj): ?>
                    <option value="<?php echo ciEscape(value: $subj); ?>"><?php echo ciEscape(value: $subj); ?></option>
                  <?php endforeach; ?>
                </select>
              </label>
              <button type="button" class="btn btn-sm btn-outline-primary" onclick="addUmPair()">Add</button>
            </div>
            <div id="umChipContainer" class="d-flex flex-wrap gap-2 border rounded-3 p-3" style="min-height:50px;"></div>
            <input type="hidden" name="edit_faculty_batch_subject_map" id="edit_faculty_batch_subject_map">
          <?php else: ?>
            <div class="text-body-secondary fs-sm border rounded-3 p-3">
              <span class="material-symbols-outlined align-middle" style="font-size:1rem;">info</span>
              No active batches or subjects available.
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <div class="ci-dialog__footer">
      <button type="button" class="btn btn-outline-secondary rounded-pill px-4" onclick="closeDialog('editFacultyDialog')">Cancel</button>
      <input type="hidden" name="csrf_token" value="<?php echo $csrfTokenValue; ?>">
      <button type="submit" name="editFacultyRecord" class="btn btn-primary rounded-pill px-4">Save Changes</button>
    </div>
  </form>
</dialog>

<dialog class="ci-dialog ci-dialog--sm" id="deleteStudentDialog" aria-labelledby="deleteStudentDialogTitle">
  <form method="POST" action="./?view=students">
    <div class="ci-dialog__header">
      <h5 class="fw-semibold mb-0" id="deleteStudentDialogTitle">Delete Student Record</h5>
      <button type="button" class="ci-dialog__close" onclick="closeDialog('deleteStudentDialog')" aria-label="Close"></button>
    </div>
    <div class="ci-dialog__body">
      <p class="mb-1">Are you sure you want to delete the record for</p>
      <p class="fw-semibold mb-3" id="delete_student_name_display">-</p>
      <p class="text-danger fs-sm mb-0 d-flex align-items-start gap-1">
        <span class="material-symbols-outlined mt-1" style="font-size:1rem;">warning</span>
        This permanently removes the student account, device sessions, timestamps, attendance rows, queued email rows, and related error logs.
      </p>
      <input type="hidden" name="delete_student_id" id="delete_student_id">
    </div>
    <div class="ci-dialog__footer">
      <button type="button" class="btn btn-outline-secondary rounded-pill px-4" onclick="closeDialog('deleteStudentDialog')">Cancel</button>
      <input type="hidden" name="csrf_token" value="<?php echo $csrfTokenValue; ?>">
      <button type="submit" name="deleteStudentRecord" class="btn btn-danger rounded-pill px-4">Delete</button>
    </div>
  </form>
</dialog>

<dialog class="ci-dialog ci-dialog--sm" id="deleteFacultyDialog" aria-labelledby="deleteFacultyDialogTitle">
  <form method="POST" action="./?view=faculty">
    <div class="ci-dialog__header">
      <h5 class="fw-semibold mb-0" id="deleteFacultyDialogTitle">Delete Faculty Record</h5>
      <button type="button" class="ci-dialog__close" onclick="closeDialog('deleteFacultyDialog')" aria-label="Close"></button>
    </div>
    <div class="ci-dialog__body">
      <p class="mb-1">Are you sure you want to delete the record for</p>
      <p class="fw-semibold mb-3" id="delete_faculty_name_display">-</p>
      <p class="text-danger fs-sm mb-0 d-flex align-items-start gap-1">
        <span class="material-symbols-outlined mt-1" style="font-size:1rem;">warning</span>
        This permanently removes the faculty account, device sessions, timestamps, queued email rows, and related error logs.
      </p>
      <input type="hidden" name="delete_faculty_id" id="delete_faculty_id">
    </div>
    <div class="ci-dialog__footer">
      <button type="button" class="btn btn-outline-secondary rounded-pill px-4" onclick="closeDialog('deleteFacultyDialog')">Cancel</button>
      <input type="hidden" name="csrf_token" value="<?php echo $csrfTokenValue; ?>">
      <button type="submit" name="deleteFacultyRecord" class="btn btn-danger rounded-pill px-4">Delete</button>
    </div>
  </form>
</dialog>

<script type="text/javascript" src="../library/js/utils.js"></script>

<script type="text/javascript">
  const recordLabels = {
    student_id: 'Student ID',
    student_usercode: 'Student User Code',
    student_email: 'Student Email',
    student_username: 'Student Username',
    student_name: 'Student Name',
    student_father_name: 'Father Name',
    student_guardian_name: 'Guardian Name',
    student_batch_details: 'Batch Details',
    student_school_name: 'School Name',
    student_bio: 'Bio',
    student_account_activation_status: 'Account Activated',
    student_has_updated_username: 'Username Updated',
    student_has_updated_account_profile: 'Profile Updated',
    student_has_opted_email_communication: 'Email Communication',
    student_malpractice_counter: 'Malpractice Counter',
    student_account_creation_timestamp: 'Account Creation Timestamp',
    student_last_login_timestamp: 'Last Login Timestamp',
    student_last_OTP_request_timestamp: 'Last OTP Request Timestamp',
    student_last_email_request_timestamp: 'Last Email Request Timestamp',
    student_batch_updating_timestamp: 'Batch Updating Timestamp',
    student_profile_updating_timestamp: 'Profile Updating Timestamp',
    student_account_deactivation_timestamp: 'Account Deactivation Timestamp',
    faculty_id: 'Faculty ID',
    faculty_usercode: 'Faculty User Code',
    faculty_email: 'Faculty Email',
    faculty_username: 'Faculty Username',
    faculty_name: 'Faculty Name',
    faculty_bio: 'Bio',
    faculty_account_activation_status: 'Account Activated',
    faculty_batch_subject_map: 'Assigned Batches & Subjects',
    faculty_has_updated_username: 'Username Updated',
    faculty_has_updated_account_profile: 'Profile Updated',
    faculty_has_opted_email_communication: 'Email Communication',
    faculty_account_activation_timestamp: 'Account Activation Timestamp',
    faculty_account_creation_timestamp: 'Account Creation Timestamp',
    faculty_last_login_timestamp: 'Last Login Timestamp',
    faculty_last_OTP_request_timestamp: 'Last OTP Request Timestamp',
    faculty_last_email_request_timestamp: 'Last Email Request Timestamp',
    admin_id: 'Admin ID',
    admin_usercode: 'Admin User Code',
    admin_email: 'Admin Email',
    admin_username: 'Admin Username',
    admin_name: 'Admin Name',
    admin_bio: 'Bio',
    admin_current_active_session: 'Current Active Session'
  };

  const booleanRecordKeys = new Set([
    'student_account_activation_status',
    'student_has_updated_username',
    'student_has_updated_account_profile',
    'student_has_opted_email_communication',
    'faculty_account_activation_status',
    'faculty_has_updated_username',
    'faculty_has_updated_account_profile',
    'faculty_has_opted_email_communication'
  ]);

  function htmlspecialchars_decode(string, quote_style = 'ENT_COMPAT') {
    if (!string) return '';

    let str = string;

    str = str.replace(/&amp;/g, '&'); // decode first layer

    str = str.replace(/&lt;/g, '<')
      .replace(/&gt;/g, '>');

    if (quote_style !== 'ENT_NOQUOTES') {
      str = str.replace(/&quot;/g, '"');
    }

    if (quote_style === 'ENT_QUOTES') {
      str = str.replace(/&#0*39;/g, "'");
    }

    return str;
  }

  function parseRecord(btn) {
    return JSON.parse(btn.dataset.record || '{}');
  }

  function setValue(id, value) {
    const element = document.getElementById(id);
    if (element) element.value = value ?? '';
  }

  function setChecked(id, value) {
    const element = document.getElementById(id);
    if (element) element.checked = String(value ?? '0') === '1';
  }

  function ensureSelectOption(selectId, value) {
    const select = document.getElementById(selectId);
    if (!select || !value) return;

    if(select instanceof HTMLSelectElement) {
      const hasOption = Array.from(select.options).some(function(option) {
        return option.value === String(value);
      });
      
      if (!hasOption) {
        const option = document.createElement('option');
        option.value = String(value);
        option.textContent = String(value) + ' (inactive)';
        select.appendChild(option);
      }
    }
  }

  function prettyPrintClassCode(code) {
    const parts = String(code || '').trim().split('-');

    if (parts.length < 2) return String(code || '');

    const cls = parts[0];
    const board = parts[1];
    const stream = parts[2];

    if (!stream || stream.toUpperCase() === 'NULL') {
      return `${cls} ${board}`;
    }

    return `${cls} ${board} (${stream})`;
  }

  function formatRecordValue(key, value) {
    if (value === null || value === undefined || value === '') return '-';

    if (booleanRecordKeys.has(key) && String(value) === '1') return 'Yes';
    if (booleanRecordKeys.has(key) && String(value) === '0') return 'No';

    if (key === 'student_bio' || key === 'faculty_bio' || key === 'admin_bio') {
      return htmlspecialchars_decode(value, 'ENT_QUOTES');
    }

    if (key === 'faculty_batch_subject_map') {
      try {
        const pairs = JSON.parse(value || '[]');
        if (!Array.isArray(pairs) || pairs.length === 0) return '-';

        return pairs
          .map(p => `${prettyPrintClassCode(p.batch)} — ${p.subject}`)
          .join(', ');
      } catch {
        return value;
      }
    }

    return String(value);
  }

  function openViewRecordDialog(btn) {
    const record = parseRecord(btn);
    const role = btn.dataset.role || 'user';
    const grid = document.getElementById('viewRecordGrid');
    const title = document.getElementById('viewRecordDialogTitle');
    const subtitle = document.getElementById('viewRecordDialogSubtitle');
    const name = record[role + '_name'] || record[role + '_username'] || record[role + '_usercode'] || 'Record Details';
    const email = record[role + '_email'] || '';

    title.textContent = name;
    subtitle.textContent = email;
    grid.innerHTML = '';

    Object.keys(record).forEach(function(key) {
      const field = document.createElement('div');
      field.className = 'ci-record-field';

      const label = document.createElement('div');
      label.className = 'ci-record-field__label';
      label.textContent = recordLabels[key] || key.replaceAll('_', ' ');

      const value = document.createElement('div');
      value.className = 'ci-record-field__value';
      value.textContent = formatRecordValue(key, record[key]);

      field.append(label, value);
      grid.appendChild(field);
    });

    openDialog('viewRecordDialog');
  }

  function openEditStudentDialog(btn) {
    const record = parseRecord(btn);
    setValue('edit_student_id', record.student_id);
    setValue('edit_student_name', record.student_name);
    setValue('edit_student_email', record.student_email);
    setValue('edit_student_username', record.student_username);
    setValue('edit_student_father_name', record.student_father_name);
    setValue('edit_student_guardian_name', record.student_guardian_name);
    ensureSelectOption('edit_student_batch_details', record.student_batch_details);
    setValue('edit_student_batch_details', record.student_batch_details);
    setValue('edit_student_school_name', record.student_school_name);
    setValue('edit_student_bio', htmlspecialchars_decode(record.student_bio, 'ENT_QUOTES'));
    setChecked('edit_student_account_activation_status', record.student_account_activation_status);
    setChecked('edit_student_has_opted_email_communication', record.student_has_opted_email_communication);
    openDialog('editStudentDialog');
  }

  const pairState = { create: [], edit: [] };

  function renderUmChips(mode) {
    const container = document.getElementById('umChipContainer');
    if (!container) return;
    container.innerHTML = '';
    pairState[mode].forEach((pair, idx) => {
      const chip = document.createElement('span');
      chip.className = 'badge bg-primary-subtle text-primary rounded-pill px-3 py-2 d-flex align-items-center gap-2';
      chip.innerHTML = `${prettyPrintClassCode(pair.batch)} — ${pair.subject}
        <button type="button" class="btn-close btn-close-sm" style="font-size:.6rem;" onclick="removeUmPair(${idx})"></button>`;
      container.appendChild(chip);
    });
    document.getElementById('edit_faculty_batch_subject_map').value = JSON.stringify(pairState[mode]);
  }

  function addUmPair() {
    const batchSel = document.getElementById('umPickerBatch');
    const subjSel = document.getElementById('umPickerSubject');
    const batch = batchSel.value, subject = subjSel.value;
    if (!batch || !subject) return;
    const exists = pairState.edit.some(p => p.batch === batch && p.subject === subject);
    if (exists) return;
    pairState.edit.push({ batch, subject });
    renderUmChips('edit');
    batchSel.value = ''; subjSel.value = '';
  }

  function removeUmPair(idx) {
    pairState.edit.splice(idx, 1);
    renderUmChips('edit');
  }

  function openEditFacultyDialog(btn) {
    const record = parseRecord(btn);
    setValue('edit_faculty_id', record.faculty_id);
    setValue('edit_faculty_name', record.faculty_name);
    setValue('edit_faculty_email', record.faculty_email);
    setValue('edit_faculty_username', record.faculty_username || '-');
    setValue('edit_faculty_bio', htmlspecialchars_decode(record.faculty_bio, 'ENT_QUOTES'));
    setChecked('edit_faculty_account_activation_status', record.faculty_account_activation_status);
    setChecked('edit_faculty_has_opted_email_communication', record.faculty_has_opted_email_communication);

    pairState.edit = JSON.parse(record.faculty_batch_subject_map || '[]');
    renderUmChips('edit');

    openDialog('editFacultyDialog');
  }

  function openDeleteStudentDialog(btn) {
    setValue('delete_student_id', btn.dataset.id);
    document.getElementById('delete_student_name_display').textContent = (btn.dataset.name || 'this student') + '?';
    openDialog('deleteStudentDialog');
  }

  function openDeleteFacultyDialog(btn) {
    setValue('delete_faculty_id', btn.dataset.id);
    document.getElementById('delete_faculty_name_display').textContent = (btn.dataset.name || 'this faculty member') + '?';
    openDialog('deleteFacultyDialog');
  }

  document.querySelector('#editFacultyDialog form').addEventListener('submit', function () {
    const usernameInput = document.getElementById('edit_faculty_username');

    if (usernameInput.value.trim() === '-') {
      usernameInput.value = '';
    }
  });

  initLiveSearch({
    inputId: 'recordSearchInput',
    tableBodyId: 'recordTableBody',
    noResultsId: 'noRecordResults',
    badgeId: 'recordCountBadge',
    total: <?php echo count(value: $fetchedRecords); ?>,
    searchAttrs: ['searchName', 'searchEmail', 'searchUsercode'],
  });
</script>

<?php require_once __DIR__ . '/../components/accounts/footer.php'; ?>