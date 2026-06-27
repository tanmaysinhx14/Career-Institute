<?php
  /**
   * Runs faculty manager backend actions and fetches render data.
   *
   * @param PDO $db1
   * @param PDO $db2
   * @return array
   */
  function runFacultyManagerBackend(PDO $db1, PDO $db2): array {
    $activeBatchesRaw = retrieveActiveBatchlist(db: $db2);
    $activeBatchList = json_decode(json: $activeBatchesRaw['value'] ?? '[]', associative: true) ?: [];

    $activeSubjectsRaw = retrieveActiveSubjectlist(db: $db2);
    $activeSubjects = json_decode(json: $activeSubjectsRaw['value'] ?? '[]', associative: true) ?: [];

    function fetchFacultyRecords(PDO $db): array {
      try {
        $STMT_fetchFaculty = 'SELECT fd.faculty_id,
                                      fd.faculty_usercode,
                                      fd.faculty_name,
                                      fd.faculty_email,
                                      fd.faculty_username,
                                      fd.faculty_bio,
                                      fd.faculty_reference_code,
                                      fc.faculty_account_activation_status,
                                      fc.faculty_batch_subject_map,
                                      ft.faculty_account_creation_timestamp
                                FROM faculty_details fd
                                LEFT JOIN faculty_configurations fc
                                  ON fd.faculty_id = fc.faculty_id
                                LEFT JOIN faculty_timestamps ft
                                  ON fd.faculty_id = ft.faculty_id
                                ORDER BY fd.faculty_id DESC';
        $fetchFaculty = $db->query(query: $STMT_fetchFaculty);
        return $fetchFaculty->fetchAll(mode: PDO::FETCH_ASSOC) ?: [];
      }
      catch (PDOException) {
        return [];
      }
    }

    function formatBatchLabel(string $code): string {
      [$grade, $board, $stream] = array_pad(array: explode(separator: '-', string: $code, limit: 3), length: 3, value: 'NULL');
      $roman = ['5' => 'V', '6' => 'VI', '7' => 'VII', '8' => 'VIII', '9' => 'IX', '10' => 'X', '11' => 'XI', '12' => 'XII'];
      $gradeLabel = $roman[$grade] ?? $grade;
      $streamLabel = ($stream && $stream !== 'NULL') ? ' (' . ucfirst(string: strtolower(string: $stream)) . ')' : '';
      return $gradeLabel . ' ' . $board . $streamLabel;
    }

    function buildValidPairs(array $rawPairs, array $activeBatchlist, array $activeSubjects): array {
      $validPairs = [];
      $seenPairs = [];

      foreach ($rawPairs as $pair) {
        $b = htmlspecialchars(string: $pair['batch'] ?? '', flags: ENT_QUOTES, encoding: 'UTF-8');
        $s = htmlspecialchars(string: $pair['subject'] ?? '', flags: ENT_QUOTES, encoding: 'UTF-8');
        $key = $b . '|' . $s;

        if (in_array(needle: $b, haystack: $activeBatchlist, strict: true) && in_array(needle: $s, haystack: $activeSubjects, strict: true) && !isset($seenPairs[$key])) {
          $seenPairs[$key] = true;
          $validPairs[] = ['batch' => $b, 'subject' => $s];
        }
      }
      return $validPairs;
    }

    // Backend for Faculty Account Creation
    if (isset($_POST['createFacultyBtn'])) {
      $enteredName = escapeOutput(value: $_POST['faculty_name']) ?? null;
      $enteredEmail = escapeOutput(value: $_POST['faculty_email']) ?? null;
      $csrfToken = escapeOutput(value: $_POST['csrf_token']) ?? null;
      $rawPairsJson = $_POST['faculty_batch_subject_map'] ?? '[]';
      $rawPairs = json_decode(json: $rawPairsJson, associative: true) ?: [];

      $validPairs = buildValidPairs(rawPairs: $rawPairs, activeBatchlist: $activeBatchList, activeSubjects: $activeSubjects);
      $batchValue = json_encode(value: $validPairs);

      if (validateCSRFToken(token: $csrfToken)) { // CSRF Validation
        unsetCsrfToken();

        if (empty($validPairs)) {
          setToast(message: 'Please select at least one batch for this faculty member.', type: 'danger', duration: 6000);
        }
        elseif (!validateEmail(email: $enteredEmail)) {
          $facultyEmailValidationStatus = 'is-invalid';
          $facultyEmailHelpText = '<span class="text-danger d-flex align-items-center gap-1 mt-1">
                                              <span class="material-symbols-outlined" style="font-size:1rem;">info</span>
                                              Please enter a valid email address.
                                            </span>';
        }
        elseif (checkUserRecord(db: $db1, table: 'faculty_details', conditions: ['faculty_email' => $enteredEmail])) {
          $facultyEmailValidationStatus = 'is-invalid';
          $facultyEmailHelpText = '<span class="text-danger d-flex align-items-center gap-1 mt-1">
                                              <span class="material-symbols-outlined" style="font-size:1rem;">info</span>
                                              This email address is already associated with another faculty member.
                                            </span>';
        }
        else {
          $generatedCode = generateReferenceCode();
          $hashedPassword = password_hash(password: $generatedCode, algo: PASSWORD_DEFAULT);
          $creationTimestamp = getCurrentTimestamp();

          $maxRetriesForInsertingFacultyData = 3;

          for ($currentAttemptForInsertingFacultyData = 1; $currentAttemptForInsertingFacultyData <= $maxRetriesForInsertingFacultyData; $currentAttemptForInsertingFacultyData++) {
            try {
              $db1->beginTransaction();

              $STMT_insertFacultyDetails = 'INSERT INTO faculty_details (faculty_email, faculty_name, faculty_password, faculty_reference_code)
                                                        VALUES (:faculty_email, :faculty_name, :faculty_password, :faculty_reference_code)';
              $insertFacultyDetails = $db1->prepare(query: $STMT_insertFacultyDetails);
              $insertFacultyDetails->bindValue(param: ':faculty_email', value: $enteredEmail);
              $insertFacultyDetails->bindValue(param: ':faculty_name', value: $enteredName);
              $insertFacultyDetails->bindValue(param: ':faculty_password', value: $hashedPassword);
              $insertFacultyDetails->bindValue(param: ':faculty_reference_code', value: $generatedCode);
              $insertFacultyDetails->execute();

              $facultyId = (int)$db1->lastInsertId();
              $facultyUsercode = generateUserCode(userType: 'faculty', lastEnteredID: $facultyId);

              $STMT_updateFacultyUsercode = 'UPDATE faculty_details 
                                    SET faculty_usercode = :faculty_usercode 
                                    WHERE faculty_id = :faculty_id
                                    LIMIT 1';
              $updateFacultyUsercode = $db1->prepare(query: $STMT_updateFacultyUsercode);
              $updateFacultyUsercode->bindValue(param: ':faculty_usercode', value: $facultyUsercode);
              $updateFacultyUsercode->bindValue(param: ':faculty_id', value: $facultyId, type: PDO::PARAM_INT);
              $updateFacultyUsercode->execute();

              $STMT_insertFacultyConfig = 'INSERT INTO faculty_configurations (faculty_id, faculty_usercode, faculty_email, faculty_account_activation_status, faculty_batch_subject_map, faculty_has_updated_username, faculty_has_updated_account_profile, faculty_has_updated_password, faculty_has_opted_email_communication)
                VALUES (:faculty_id, :faculty_usercode, :faculty_email, 1, :faculty_batch_subject_map, 0, 0, 0, 1)';
              $insertFacultyConfig = $db1->prepare(query: $STMT_insertFacultyConfig);
              $insertFacultyConfig->bindValue(param: ':faculty_id', value: $facultyId, type: PDO::PARAM_INT);
              $insertFacultyConfig->bindValue(param: ':faculty_usercode', value: $facultyUsercode);
              $insertFacultyConfig->bindValue(param: ':faculty_email', value: $enteredEmail);
              $insertFacultyConfig->bindValue(param: ':faculty_batch_subject_map', value: $batchValue);
              $insertFacultyConfig->execute();

              $STMT_insertFacultyTimestamps = 'INSERT INTO faculty_timestamps (faculty_id, faculty_usercode, faculty_email, faculty_account_creation_timestamp, faculty_profile_updating_timestamp)
                                                              VALUES (:faculty_id, :faculty_usercode, :faculty_email, :faculty_account_creation_timestamp, :faculty_profile_updating_timestamp)';
              $insertFacultyTimestamps = $db1->prepare(query: $STMT_insertFacultyTimestamps);
              $insertFacultyTimestamps->bindValue(param: ':faculty_id', value: $facultyId, type: PDO::PARAM_INT);
              $insertFacultyTimestamps->bindValue(param: ':faculty_usercode', value: $facultyUsercode);
              $insertFacultyTimestamps->bindValue(param: ':faculty_email', value: $enteredEmail);
              $insertFacultyTimestamps->bindValue(param: ':faculty_account_creation_timestamp', value: $creationTimestamp);
              $insertFacultyTimestamps->bindValue(param: ':faculty_profile_updating_timestamp', value: $creationTimestamp);
              $insertFacultyTimestamps->execute();

              $db1->commit();

              $displayEmail = htmlspecialchars(string: $enteredEmail, flags: ENT_QUOTES, encoding: 'UTF-8');

              $mail = createConfiguredMailer($db2, $facultyUsercode);
              try {
                $mail->addAddress(address: $enteredEmail);
              }
              catch (Exception $ex) {
                if ($db1->inTransaction()) {
                  $db1->rollback();
                }
                logAppError(
                  db: $db2,
                  errorCode: ERR_FACM_ML_P_001,
                  usercode: $facultyUsercode,
                  userRole: 'faculty',
                  url: getCurrentURL(),
                  detail: 'Error occurred while parsing email address. ' . $ex->getMessage()
                );
                setToast(message: ERR_FACM_ML_P_001['public_msg'], type: 'danger', errorCode: ERR_FACM_ML_P_001['code']);
              }

              $mail->isHTML();
              $mail->Subject = 'Faculty Account Created | Career Institute';
              $mail->Body = '<!DOCTYPE html>
                      <html lang="en">
                      <head>
                        <meta charset="UTF-8">
                        <title>Account Activation</title>
                      </head>
                      <body style="margin:0; padding:0; background-color:#f4f4f4;">
                        <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%"
                              style="border-collapse:collapse; background-color:#f4f4f4;">
                          <tr>
                            <td align="center" style="padding:20px 10px;">
                              <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%"
                                    style="max-width:600px; border-collapse:collapse; background-color:#ffffff;">

                                <tr>
                                  <td align="center" style="background-color:#007BFF; padding:20px;">
                                    <h1 style="margin:0; font-family:Arial, sans-serif; font-size:24px; line-height:1.4; color:#ffffff;">
                                      Career Institute
                                    </h1>
                                  </td>
                                </tr>

                                <tr>
                                  <td style="padding:25px 25px 10px 25px; font-family:Arial, sans-serif; color:#333333;">
                                    <h2 style="margin:0 0 15px 0; font-size:20px; color:#007BFF; line-height:1.4;">
                                      Welcome, ' . $displayEmail . '!
                                    </h2>
                                    <p style="margin:0 0 12px 0; font-size:14px; line-height:1.6;">
                                      Thank you for creating an account with Career Institute.
                                    </p>
                                    <p style="margin:0 0 12px 0; font-size:14px; line-height:1.6;">
                                      Use the below reference code as your password for logging into your account.
                                    </p>
                                  </td>
                                </tr>

                                <tr>
                                  <td align="center" style="padding:10px 25px 20px 25px;">
                                    <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                                      <tr>
                                        <td align="center" bgcolor="#007BFF" style="border-radius:4px;">
                                          <span style="display:inline-block;
                                                      padding:10px 24px;
                                                      font-family:Arial, sans-serif;
                                                      font-size:14px;
                                                      font-weight:bold;
                                                      color:#ffffff;
                                                      border-radius:4px;">
                                            ' . escapeOutput(value: $generatedCode) . '
                                          </span>
                                        </td>
                                      </tr>
                                    </table>
                                  </td>
                                </tr>

                                <tr>
                                  <td style="padding:0 25px 20px 25px; font-family:Arial, sans-serif; color:#333333;">
                                    <p style="margin:0 0 12px 0; font-size:14px; line-height:1.6;">
                                      If you did not create an account with Career Institute, you can safely ignore this email.
                                      If you have any concerns, please contact us at
                                      <a href="mailto:careerinstitutepatna@gmail.com" style="color:#007BFF; text-decoration:none;">
                                        careerinstitutepatna@gmail.com
                                      </a>
                                      or visit our
                                      <a href="https://careerinstitute.co.in/contactUs/"
                                        style="color:#007BFF; text-decoration:none;">Contact Us</a> page.
                                    </p>
                                  </td>
                                </tr>

                                <tr>
                                  <td style="padding:0 25px 25px 25px; font-family:Arial, sans-serif; color:#333333;">
                                    <p style="margin:0 0 4px 0; font-size:14px; line-height:1.6;">Best regards,</p>
                                    <p style="margin:0 0 4px 0; font-size:14px; line-height:1.6;"><strong>The Career Institute Team</strong></p>
                                    <p style="margin:0; font-size:13px; line-height:1.6;"><em>Your Future, Our Commitment.</em></p>
                                  </td>
                                </tr>

                                <tr>
                                  <td align="center" style="background-color:#f4f4f4; padding:15px 20px;
                                              font-family:Arial, sans-serif; color:#888888;">
                                    <p style="margin:0 0 6px 0; font-size:11px; line-height:1.6;">
                                      You are receiving this email because your email address was used to create an account at
                                      <a href="https://careerinstitute.co.in" style="color:#007BFF; text-decoration:none;">Career Institute</a>.
                                    </p>
                                    <p style="margin:0; font-size:11px; line-height:1.6;">
                                      K-180 Shashi Complex (2nd Floor), Kali Mandir Road, Kankarbagh, Patna 800020
                                    </p>
                                  </td>
                                </tr>

                              </table>
                            </td>
                          </tr>
                        </table>
                      </body>
                      </html>';

              $mail->AltBody = "Welcome to Career Institute!\n\nYour faculty account was created successfully.\nReference code: " . escapeOutput(value: $generatedCode) . "\n\nDon/'t share this code with anyone, as it serves as your temporary password for first-time login. Make sure to reset your password after logging in.";

              $maxRetriesForSendingFacultyEmail = 3;

              for ($currentAttemptForSendingFacultyEmail = 1; $currentAttemptForSendingFacultyEmail <= $maxRetriesForSendingFacultyEmail; $currentAttemptForSendingFacultyEmail++) {
                try {
                  if ($mail->send()) {
                    setToast(message: 'Faculty account for ' . escapeOutput(value: $enteredName) . ' was created successfully.', type: 'success', duration: 6000);
                    break; // Breaks the email sending loop
                  }
                }
                catch (Exception $ex) {
                  if (!isRetryableSmtpFailure(mail: $mail)) {
                    logAppError(
                      db: $db2,
                      errorCode: ERR_FACM_ML_S_001,
                      usercode: $facultyUsercode,
                      userRole: 'faculty',
                      url: getCurrentURL(),
                      detail: 'Error occurred while Sending Activation Mail: ' . $mail->ErrorInfo
                    );
                    break; // Breaks the email sending loop
                  }
                }

                // Max attempts check & sleep for the email loop
                if ($currentAttemptForSendingFacultyEmail === $maxRetriesForSendingFacultyEmail) {
                  break;
                }
                sleep(seconds: 2 ** $currentAttemptForSendingFacultyEmail);
              }

              break; // Breaks the outer DB retry loop upon overall success
            }
            catch (PDOException $ex) {
              if ($db1->inTransaction()) {
                $db1->rollBack();
              }

              if (!isRetryablePdoException(ex: $ex)) {
                setToast(message: ERR_FACM_DB_W_001['public_msg'], type: 'danger', errorCode: ERR_FACM_DB_W_001['code']);
                logAppError(
                  db: $db2,
                  errorCode: ERR_FACM_DB_W_001,
                  usercode: null,
                  userRole: !empty($_SESSION['usercode']) ? getUserRoleUsingUsercode(usercode: $_SESSION['usercode']) : null,
                  url: getCurrentURL(),
                  detail: 'Error creating faculty record: ' . $ex->getMessage()
                );
                break;
              }

              // Handles the max attempt failure toast directly within the catch block
              if ($currentAttemptForInsertingFacultyData === $maxRetriesForInsertingFacultyData) {
                setToast(message: ERR_FACM_DB_W_001['public_msg'], type: 'danger', errorCode: ERR_FACM_DB_W_001['code']);
                break;
              }

              sleep(seconds: 2 ** $currentAttemptForInsertingFacultyData);
            }
          }
        }
      }
      else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
    }

    // Backend for Faculty Account Editing (using Dialog Box)
    if (isset($_POST['editFacultyBtn'])) {
      $editId = (int)(escapeOutput(value: $_POST['edit_faculty_id']) ?? 0);
      $editName = escapeOutput(value: $_POST['edit_faculty_name']) ?? null;
      $editEmail = escapeOutput(value: $_POST['edit_faculty_email']) ?? null;
      $editUsername = escapeOutput(value: $_POST['edit_faculty_username']) ?? null;
      $editBio = escapeOutput(value: $_POST['edit_faculty_bio']) ?? null;
      $editActivation = (int)isset($_POST['edit_faculty_account_activation_status']);
      $csrfToken = escapeOutput(value: $_POST['csrf_token']) ?? null;

      $rawEditPairs = json_decode(json: $_POST['edit_faculty_batch_subject_map'] ?? '[]', associative: true) ?: [];
      $editValidPairs = buildValidPairs(rawPairs: $rawEditPairs, activeBatchlist: $activeBatchList, activeSubjects: $activeSubjects);
      $editBatchValue = json_encode(value: $editValidPairs);

      if (validateCSRFToken(token: $csrfToken)) { // CSRF Validation
        unsetCsrfToken();

        if ($editId <= 0) {
          setToast(message: 'Invalid faculty record. Please try again.', type: 'danger');
        }
        elseif ((empty($editName) || strlen(string: $editName) < 2)) {
          setToast(message: 'Please enter a valid full name (min. 2 characters).', type: 'danger');
        }
        elseif (!validateEmail(email: $editEmail)) {
          setToast(message: 'Please enter a valid email address.', type: 'danger');
        }
        elseif (empty($editValidPairs)) {
          setToast(message: 'Please select at least one batch and subject combination for this faculty member.', type: 'danger');
        }
        elseif (!validateUsername(username: $editUsername)) {
          setToast(message: 'Please enter a valid username.', type: 'danger');
        }
        else {
          if (!checkUserRecord(db: $db1, table: 'faculty_details', conditions: ['faculty_email' => $editEmail])) {
            $finalUsername = !empty($editUsername) ? $editUsername : null;
            $finalBio = !empty($editBio) ? $editBio : null;

            if (!checkUserRecord(db: $db1, table: 'faculty_details', conditions: ['faculty_username' => $finalUsername])) {
              $maxRetriesForUpdatingFacultyRecord = 3;
              for ($currentAttemptForUpdatingFacultyRecord = 1; $currentAttemptForUpdatingFacultyRecord <= $maxRetriesForUpdatingFacultyRecord; $currentAttemptForUpdatingFacultyRecord++) {
                try {
                  $db1->beginTransaction();

                  $STMT_updateFacultyDetails = 'UPDATE faculty_details
                                SET faculty_name     = :name,
                                    faculty_email    = :email,
                                    faculty_username = :username,
                                    faculty_bio      = :bio
                                WHERE faculty_id = :id
                                LIMIT 1';
                  $updateFacultyDetails = $db1->prepare(query: $STMT_updateFacultyDetails);
                  $updateFacultyDetails->bindValue(param: ':name', value: $editName);
                  $updateFacultyDetails->bindValue(param: ':email', value: $editEmail);
                  $updateFacultyDetails->bindValue(param: ':username', value: $finalUsername, type: $finalUsername ? PDO::PARAM_STR : PDO::PARAM_NULL);
                  $updateFacultyDetails->bindValue(param: ':bio', value: $finalBio, type: $finalBio ? PDO::PARAM_STR : PDO::PARAM_NULL);
                  $updateFacultyDetails->bindValue(param: ':id', value: $editId, type: PDO::PARAM_INT);
                  $updateFacultyDetails->execute();

                  $STMT_updateFacultyConfig = 'UPDATE faculty_configurations
                              SET faculty_account_activation_status = :status,
                                  faculty_email                     = :email,
                                  faculty_batch_subject_map        = :batch_list
                              WHERE faculty_id = :id
                              LIMIT 1';
                  $updateFacultyConfig = $db1->prepare(query: $STMT_updateFacultyConfig);
                  $updateFacultyConfig->bindValue(param: ':status', value: $editActivation, type: PDO::PARAM_INT);
                  $updateFacultyConfig->bindValue(param: ':email', value: $editEmail);
                  $updateFacultyConfig->bindValue(param: ':batch_list', value: $editBatchValue);
                  $updateFacultyConfig->bindValue(param: ':id', value: $editId, type: PDO::PARAM_INT);
                  $updateFacultyConfig->execute();

                  $STMT_updateFacultyTimestamps = 'UPDATE faculty_timestamps
                                  SET faculty_email = :email
                                  WHERE faculty_id = :id
                                  LIMIT 1';
                  $updateFacultyTimestamps = $db1->prepare(query: $STMT_updateFacultyTimestamps);
                  $updateFacultyTimestamps->bindValue(param: ':email', value: $editEmail);
                  $updateFacultyTimestamps->bindValue(param: ':id', value: $editId, type: PDO::PARAM_INT);
                  $updateFacultyTimestamps->execute();

                  $db1->commit();

                  setToast(message: 'Faculty record updated successfully.', type: 'success', duration: 5000);
                  break;
                }
                catch (PDOException $ex) {
                  if ($db1->inTransaction()) {
                    $db1->rollBack();
                  }

                  if (!isRetryablePdoException(ex: $ex)) {
                    setToast(message: ERR_FACM_DB_W_002['public_msg'], type: 'danger', errorCode: ERR_FACM_DB_W_002['code']);
                    logAppError(
                      db: $db2,
                      errorCode: ERR_FACM_DB_W_002,
                      usercode: null,
                      userRole: !empty($_SESSION['usercode']) ? getUserRoleUsingUsercode(usercode: $_SESSION['usercode']) : null,
                      url: getCurrentURL(),
                      detail: 'Error updating faculty record: ' . $ex->getMessage()
                    );
                    break;
                  }

                  if ($currentAttemptForUpdatingFacultyRecord === $maxRetriesForUpdatingFacultyRecord) {
                    setToast(message: ERR_FACM_DB_W_002['public_msg'], type: 'danger', errorCode: ERR_FACM_DB_W_002['code']);
                    break;
                  }

                  sleep(seconds: 2 ** $currentAttemptForUpdatingFacultyRecord);
                }
              }
            }
            else {
              setToast(message: 'This username is already taken by another faculty member.', type: 'danger');
            }
          }
          else {
            setToast(message: 'This email address is already in use by another faculty member.', type: 'danger');
          }
        }
      }
      else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
    }

    // Backend for Faculty Account Deletion (using Dialog Box)
    if (isset($_POST['deleteFacultyBtn'])) {
      $deleteId = (int)(escapeOutput(value: $_POST['delete_faculty_id']) ?? null);
      $csrfToken = escapeOutput(value: $_POST['csrf_token']) ?? null;

      if (validateCSRFToken(token: $csrfToken)) { // CSRF Validation
        unsetCsrfToken();

        if ($deleteId != null) {
          $maxRetriesForDeletingFacultyRecord = 3;
          for ($currentAttemptForDeletingFacultyRecord = 1; $currentAttemptForDeletingFacultyRecord <= $maxRetriesForDeletingFacultyRecord; $currentAttemptForDeletingFacultyRecord++) {
            try {
              $db1->beginTransaction();

              $generatedUsercode = generateUserCode(userType: 'faculty', lastEnteredID: $deleteId);

              // Multiple Rows to be deleted
              foreach (['faculty_configurations', 'faculty_timestamps', 'faculty_devicedetails'] as $table) {
                $stmt = $db1->prepare(query: "DELETE FROM $table WHERE faculty_usercode = :usercode");
                $stmt->bindValue(param: ':usercode', value: $generatedUsercode);
                $stmt->execute();
              }

              // One unique row to be deleted
              $STMT_deleteFacultyDetails = 'DELETE FROM faculty_details WHERE faculty_usercode = :usercode LIMIT 1';
              $deleteFacultyDetails = $db1->prepare(query: $STMT_deleteFacultyDetails);
              $deleteFacultyDetails->bindValue(param: ':usercode', value: $generatedUsercode);
              $deleteFacultyDetails->execute();

              $db1->commit();

              setToast(message: 'Faculty record deleted successfully.', type: 'success', duration: 5000);
              break;
            }
            catch (PDOException $ex) {
              if ($db1->inTransaction()) {
                $db1->rollBack();
              }

              if (!isRetryablePdoException(ex: $ex)) {
                setToast(message: ERR_FACM_DB_W_003['public_msg'], type: 'danger', errorCode: ERR_FACM_DB_W_003['code']);
                logAppError(
                  db: $db2,
                  errorCode: ERR_FACM_DB_W_003,
                  usercode: null,
                  userRole: !empty($_SESSION['usercode']) ? getUserRoleUsingUsercode(usercode: $_SESSION['usercode']) : null,
                  url: getCurrentURL(),
                  detail: 'Error deleting faculty record: ' . $ex->getMessage()
                );
                break;
              }

              if ($currentAttemptForDeletingFacultyRecord === $maxRetriesForDeletingFacultyRecord) {
                setToast(message: ERR_FACM_DB_W_003['public_msg'], type: 'danger', errorCode: ERR_FACM_DB_W_003['code']);
                break;
              }

              sleep(seconds: 2 ** $currentAttemptForDeletingFacultyRecord);
            }
          }
        }
        else setToast(message: 'Invalid faculty record. Please try again.', type: 'danger', duration: 6000);
      }
      else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
    }

    $facultyRecords = fetchFacultyRecords(db: $db1);
    $csrfTokenValue = htmlspecialchars(string: generateCsrfToken(), flags: ENT_QUOTES, encoding: 'UTF-8');

    return get_defined_vars();
  }
