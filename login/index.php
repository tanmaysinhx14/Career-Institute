<?php
  require __DIR__ . '/../bootstrap.php';
  
  $bootstrapData = bootstrapAccounts(options: [
    'guest_only' => true
  ]);

  extract(array: $bootstrapData);
?>

<?php // Backend for Login
  function checkRememberMeCookiePresence(): bool {
    return !empty($_COOKIE['rememberMe']);
  }

  function rememberAuthenticatedSession(string $userCode, string $sessionID): void {
    global $rememberMeEncryptionKey;

    $cookieValue = encryptTokenPayload(
      payload: ['purpose' => 'remember_me',
      'usercode' => $userCode, 
      'session_id' => $sessionID, 
      'exp' => time() + (7 * 86400)
      ], secretKey: $rememberMeEncryptionKey);

    if (is_string(value: $cookieValue) && $cookieValue !== '') {
      createCookie(cookieName: 'rememberMe', cookieValue: $cookieValue, cookieExpiryInDays: 7);
    }
  }

  function completeLogin(PDO $db1, string $role, array $userRecord, string $rememberMe): bool {
    $roleMap = getRoleDatabaseMap(role: $role);

    if ($roleMap === null) {
      return false;
    }

    $generatedSessionID = generateSessionID();

    $success = setupUserSession(userRole: $role, userRecord: $userRecord, generatedSessionID: $generatedSessionID) && saveDeviceDetails(
        db: $db1, userType: $roleMap['prefix'], userData: [
          $userRecord[$roleMap['id_column']],
          $userRecord[$roleMap['usercode_column']],
          $userRecord[$roleMap['email_column']],
        ], rememberMePreference: $rememberMe, generatedSessionID: $generatedSessionID
      );

    if (!$success) {
      return false;
    }

    if (checkForEquality(value1: $rememberMe, value2: 'on', equalityType: 'strict')) {
      rememberAuthenticatedSession(userCode: $userRecord[$roleMap['usercode_column']], sessionID: $generatedSessionID);
    }

    session_regenerate_id(delete_old_session: true);
    return true;
  }

  function reactivateStudentAccount(PDO $db1, PDO $db2, array $userRecord): bool {
    $currentAttemptForActivatingUser = 0;
    $maxRetriesForActivatingUser = 3;

    while ($currentAttemptForActivatingUser < $maxRetriesForActivatingUser) {
      try {
        $db1->beginTransaction();

        $updateActivationStatus = $db1->prepare(
          query: 'UPDATE student_configurations
           SET student_account_activation_status = :activationStatus
           WHERE student_usercode = :usercode
           LIMIT 1'
        );
        $updateActivationStatus->bindValue(param: ':activationStatus', value: 1, type: PDO::PARAM_INT);
        $updateActivationStatus->bindValue(param: ':usercode', value: $userRecord['student_usercode']);
        $updateActivationStatus->execute();

        $clearDeactivationTimestamp = $db1->prepare(
          query: 'UPDATE student_timestamps
           SET student_account_deactivation_timestamp = :deactivationTimestamp
           WHERE student_usercode = :usercode
           LIMIT 1'
        );
        $clearDeactivationTimestamp->bindValue(param: ':deactivationTimestamp', value: '2000-01-01 00:00:00');
        $clearDeactivationTimestamp->bindValue(param: ':usercode', value: $userRecord['student_usercode']);
        $clearDeactivationTimestamp->execute();

        $db1->commit();
        return true;
      }
      catch (PDOException $ex) {
        if ($db1->inTransaction()) {
          $db1->rollBack();
        }

        if (!isRetryablePdoException(ex: $ex)) {
          logAppError(
            db: $db2, usercode: $userRecord['student_usercode'], url: getCurrentURL(), type: 'DATABASE', desc: 'Error occurred while Activating User Account: ' . $ex->getMessage()
          );
          return false;
        }

        $currentAttemptForActivatingUser++;
        sleep(seconds: 5);
      }
    }

    return false;
  }

  function queueLoginAttemptNotification(PDO $db2, string $role, array $userRecord): void {
    $roleMap = getRoleDatabaseMap(role: $role);

    if ($roleMap === null) {
      return;
    }

    $userCode = $userRecord[$roleMap['usercode_column']] ?? null;
    $email = $userRecord[$roleMap['email_column']] ?? null;

    if (!is_string(value: $userCode) || $userCode === '' || !is_string(value: $email) || $email === '') {
      return;
    }

    try {
      if (!queueNewLoginAttemptEmail(db: $db2, userCode: $userCode, email: $email, deviceDetails: getUserLoginEnvironment())) {
        logAppError(db: $db2, usercode: $userCode, url: getCurrentURL(), type: 'MAIL_QUEUE', desc: 'Unable to queue new login attempt email.');
      }
    }
    catch (Throwable $ex) {
      logAppError(db: $db2, usercode: $userCode, url: getCurrentURL(), type: 'MAIL_QUEUE', desc: 'Error occurred while queueing new login attempt email: ' . substr(string: $ex->getMessage(), offset: 0, length: 170));
    }
  }

  function queueReactivationAttemptNotification(PDO $db2, string $role, array $userRecord): void {
    $roleMap = getRoleDatabaseMap(role: $role);

    if (is_null($roleMap)) {
      return;
    }

    $userCode = $userRecord[$roleMap['usercode_column']] ?? null;
    $email = $userRecord[$roleMap['email_column']] ?? null;

    if (!is_string(value: $userCode) || $userCode === '' || !is_string(value: $email) || $email === '') {
      return;
    }

    try {
      if (!queueNewReactivationAttemptEmail(db: $db2, userCode: $userCode, email: $email, deviceDetails: getUserLoginEnvironment())) {
        logAppError(db: $db2, usercode: $userCode, url: getCurrentURL(), type: 'MAIL_QUEUE', desc: 'Unable to queue new reactivation attempt email.');
      }
    }
    catch (Throwable $ex) {
      logAppError(db: $db2, usercode: $userCode, url: getCurrentURL(), type: 'MAIL_QUEUE', desc: 'Error occurred while queueing new reactivation attempt email: ' . substr(string: $ex->getMessage(), offset: 0, length: 170));
    }
  }

  $loginRateLimitKey = 'accounts_login';
  $studentReactivationRateLimitKey = 'accounts_student_reactivation';

  if (isset($_POST['loginUserBtn'])) {
    $enteredEmail    = normalizeInput(value: $_POST['email'] ?? null);
    $enteredPassword = readPasswordInput(value: $_POST['password'] ?? null);
    $csrfToken       = normalizeInput(value: $_POST['csrf_token'] ?? null);
    $userRole        = normalizeInput(value: $_POST['chosen_userRole'] ?? null);
    $rememberMe      = $_POST['optForRememberMe'] ?? 'off';
    $loginFailed = false;
    $loginRateLimitIdentity = buildRequestRateLimitIdentity(extra: $loginRateLimitKey);

    $rateLimit = getDatabaseRateLimitStatus(db: $db2, actionKey: $loginRateLimitKey, identityHash: $loginRateLimitIdentity);
    if (($rateLimit['limited'] ?? false) === true) {
      $retryAfter = max(1, (int) ($rateLimit['retry_after'] ?? 0));
      setToast(message: 'Too many sign-in attempts. Please wait ' . $retryAfter . ' seconds before trying again.', type: 'danger');
    }
    else {
      if (validateCsrfToken(token: $csrfToken)) {
        unsetCsrfToken();

        if (validateEmail(email: $enteredEmail)) {
          $roleMap = getRoleDatabaseMap(role: $userRole);

          if (!checkForEquality(value1: $roleMap, value2: null, equalityType: 'strict')) {
            $userRecord = fetchUserRecordByRoleAndLookup(db: $db1, role: $userRole, lookupColumn: $roleMap['email_column'], lookupValue: $enteredEmail);

            if (!checkForEquality(value1: $userRecord, value2: null, equalityType: 'strict')) {
              $passwordColumn = $roleMap['password_column'];
              $storedPassword = $userRecord[$passwordColumn] ?? null;
              
              if (checkForEquality(value1: $userRole, value2: 'student', equalityType: 'strict') || checkForEquality(value1: $userRole, value2: 'admin', equalityType: 'strict')) {
                if(validatePassword(password: $enteredPassword)) {
                  $continueLoginWithPasswordVerification = true; 
                }
                else {
                  $continueLoginWithPasswordVerification = false;
                  $retryAfter = registerDatabaseRateLimitFailure(db: $db2, actionKey: $loginRateLimitKey, identityHash: $loginRateLimitIdentity);

                  setToast(message: 'Please enter a valid password.', type: 'danger');

                  $passwordValidationStatus = 'is-invalid';
                  $passwordHelpText = '<span class="text-danger d-flex my-3">
                                        <span class="material-symbols-outlined me-2">error</span>
                                        Invalid Password Entered.
                                        </span>';
                }
              }
              elseif (checkForEquality(value1: $userRole, value2: 'faculty', equalityType: 'strict')) {
                $continueLoginWithPasswordVerification = true; 
              }

              if ($continueLoginWithPasswordVerification) {
                if (password_verify(password: $enteredPassword, hash: $storedPassword)) {
                  if (checkForEquality(value1: $userRole, value2: 'student', equalityType: 'strict') && checkForEquality(value1: (int) ($userRecord['student_account_activation_status'] ?? 0), value2: 0, equalityType: 'strict')) { // Student Account Deactivated. Attempt for Reactivation under 30-day window.
                    if (getSecondsPassed(inputTimestamp: $userRecord['student_account_deactivation_timestamp'] ?? '') <= 2592000) {
                      $reactivationRateLimitIdentity = buildRequestRateLimitIdentity(extra: $studentReactivationRateLimitKey . '|' . ($userRecord['student_usercode'] ?? ''));
                      $reactivationRateLimit = getDatabaseRateLimitStatus(db: $db2, actionKey: $studentReactivationRateLimitKey, identityHash: $reactivationRateLimitIdentity, maxAttempts: 3, windowSeconds: 3600, blockSeconds: 1800);

                      if (($reactivationRateLimit['limited'] ?? false) === true) {
                        setToast(message: 'Too many reactivation attempts. Please wait ' . max(1, (int) ($reactivationRateLimit['retry_after'] ?? 0)) . ' seconds before trying again.', type: 'danger');
                      }
                      elseif (!reactivateStudentAccount(db1: $db1, db2: $db2, userRecord: $userRecord)) { // Error Activating Student Account
                        registerDatabaseRateLimitFailure(db: $db2, actionKey: $studentReactivationRateLimitKey, identityHash: $reactivationRateLimitIdentity, maxAttempts: 3, windowSeconds: 3600, blockSeconds: 1800);
                        setToast(message: 'Failed to reactivate student account.', type: 'danger');
                      }
                      else { // Student Account Reactivated
                        touchUserRateLimitTimestamp(db: $db1, role: 'student', userCode: $userRecord['student_usercode'], column: 'student_reactivation_rate_limit_timestamp');
                        if(completeLogin(db1: $db1, role: $userRole, userRecord: $userRecord, rememberMe: $rememberMe)) {
                          queueReactivationAttemptNotification(db2: $db2, role: $userRole, userRecord: $userRecord);
                          clearDatabaseRateLimit(db: $db2, actionKey: $loginRateLimitKey, identityHash: $loginRateLimitIdentity);
                          clearDatabaseRateLimit(db: $db2, actionKey: $studentReactivationRateLimitKey, identityHash: $reactivationRateLimitIdentity);
                          setToast(message: 'Login successful. Taking you to Dashboard.', type: 'success');
                          redirectTo(url: '../dashboard/', timeout: 3);
                        }
                        else { // Login Attempt couldn't be completed
                          setToast(message: 'Error occurred while creating your login session. Contact Admin.', type:
                            'danger');
                          $retryAfter = registerDatabaseRateLimitFailure(db: $db2, actionKey: $loginRateLimitKey, identityHash: $loginRateLimitIdentity);
                        }
                      }
                    }
                    else { // Student Account Scheduled for Permanent Deletion
                      setToast(message: 'Student account is scheduled for deletion. The account will be permanently deleted soon.', type: 'danger');
                    }
                  }
                  else {
                    if (completeLogin(db1: $db1, role: $userRole, userRecord: $userRecord, rememberMe: $rememberMe)) {
                      queueLoginAttemptNotification(db2: $db2, role: $userRole, userRecord: $userRecord);
                      clearDatabaseRateLimit(db: $db2, actionKey: $loginRateLimitKey, identityHash: $loginRateLimitIdentity);
                      setToast(message: 'Login successful. Taking you to Dashboard.', type: 'success');
                      redirectTo(url: '../dashboard/', timeout: 1.5);
                    }
                    else {
                      setToast(message: 'Error occurred while creating your login session. Contact Admin.', type: 'danger');
                      $retryAfter = registerDatabaseRateLimitFailure(db: $db2, actionKey: $loginRateLimitKey, identityHash: $loginRateLimitIdentity);
                    }
                  }
                }
                else { // Invalid Password
                  setToast(message: 'Invalid password. Check your credentials and try again.', type: 'danger');
                  $retryAfter = registerDatabaseRateLimitFailure(db: $db2, actionKey: $loginRateLimitKey, identityHash: $loginRateLimitIdentity);

                  $passwordValidationStatus = 'is-invalid';
                  $passwordHelpText = '<span class="text-danger d-flex my-3">
                                        <span class="material-symbols-outlined me-2">error</span>
                                        Invalid Password Entered
                                      </span>';
                }
              }
            }
            else { // No User Exists for Provided E-Mail
              setToast(message: 'No user found for the provided email address.', type: 'danger');
              $retryAfter = registerDatabaseRateLimitFailure(db: $db2, actionKey: $loginRateLimitKey, identityHash: $loginRateLimitIdentity);

              $emailValidationStatus = 'is-invalid';
              $emailHelpText = '<span class="text-danger d-flex my-3">
                                  <span class="material-symbols-outlined me-2">error</span>
                                  No user exists for the provided email address.
                                </span>';
            }
          }
        }
        else { // Either of User Fields can't be validated
          $retryAfter = registerDatabaseRateLimitFailure(db: $db2, actionKey: $loginRateLimitKey, identityHash: $loginRateLimitIdentity);

          setToast(message: 'Please enter a valid email address.', type: 'danger');

          $emailValidationStatus = 'is-invalid';
          $emailHelpText = '<span class="text-danger d-flex my-3">
                              <span class="material-symbols-outlined me-2">error</span>
                              Invalid Email Entered.
                            </span>';
        }
      }
      else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
    }
  }

  if (checkRememberMeCookiePresence()) {
    $rememberMePayload = parseRememberMeCookieValue(cookieValue: $_COOKIE['rememberMe'], secretKey: $rememberMeEncryptionKey);

    if (!is_array(value: $rememberMePayload)) { // Remember Me Cookie Data Corrupted
      setToast(message: 'Corrupted Remember Me data cleared.', type: 'danger');
      destroyCookie(cookieName: 'rememberMe');
    } 
    else {
      $rememberMeUsercode = $rememberMePayload['usercode'] ?? null;
      $rememberMeSessionID = $rememberMePayload['session_id'] ?? null;
      $rememberMeUserRole = getUserRoleUsingUsercode(usercode: $rememberMeUsercode) ?? null;

      if (!is_null(value: $rememberMeUserRole) && !is_null(value: $rememberMeSessionID) && !is_null(value: $rememberMeUsercode)) {
        $roleMap = getRoleDatabaseMap(role: $rememberMeUserRole);

        $rememberMeUserRecord = fetchUserRecordByRoleAndLookup(db: $db1, role: $rememberMeUserRole, lookupColumn: $roleMap['usercode_column'], lookupValue: $rememberMeUsercode);

        $rememberMeEmailColumn = $roleMap['email_column'];
        $rememberMeEmail = $rememberMeUserRecord[$rememberMeEmailColumn] ?? null;

        if (!is_null(value: $rememberMeUserRecord) && !is_null(value: $rememberMeEmail)) {
          $rememberMeDeviceRecord = fetchDeviceSessionRecord(db: $db1, role: $rememberMeUserRole, userCode: $rememberMeUsercode, sessionID: $rememberMeSessionID);

          if ($rememberMeDeviceRecord !== null && isDeviceSessionRecordValid(role: $rememberMeUserRole, deviceRecord: $rememberMeDeviceRecord, requireRememberMe: true)) {
            if (isset($_POST['loginUsingSavedUserCookie']) || isset($_POST['deleteUserCookie'])) {
              $csrfToken = normalizeInput(value: $_POST['csrf_token'] ?? null);

              if (!validateCsrfToken(token: $csrfToken)) {
                setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
                redirectTo(url: './');
              }

              unsetCsrfToken();
            }

            if (isset($_POST['loginUsingSavedUserCookie'])) {
              $success = handleRememberMeAutoLogin(db1: $db1, db2: $db2, role: $rememberMeUserRole, userCode: $rememberMeUsercode, sessionID: $rememberMeSessionID, userRecord: $rememberMeUserRecord);

              if ($success) {
                setToast(message: 'Login successful. Taking you to Dashboard.', type: 'success');
              }
              else setToast(message: 'Some error occurred during login. Taking you to Dashboard', type: 'danger');

              queueLoginAttemptNotification(db2: $db2, role: $rememberMeUserRole, userRecord: $rememberMeUserRecord);
              clearDatabaseRateLimit(db: $db2, actionKey: $loginRateLimitKey, identityHash: buildRequestRateLimitIdentity(extra: $loginRateLimitKey));
              redirectTo(url: '../dashboard/', timeout: 3);
            }
            elseif (isset($_POST['deleteUserCookie'])) {
              $success = deleteRememberMeData(db1: $db1, db2: $db2, role: $rememberMeUserRole, userCode: $rememberMeUsercode, sessionID: $rememberMeSessionID);

              if ($success) {
                setToast(message: 'Remember Me data cleared.', type: 'danger');
              }
              else setToast(message: 'Some error occurred while clearing Remember Me data. Remember Me data cleared.', type: 'danger');

              deleteRememberMeData(db1: $db1, db2: $db2, role: $rememberMeUserRole, userCode: $rememberMeUsercode, sessionID: $rememberMeSessionID);
              redirectTo(url: './');
            }
          }
          else { // Account was logged in somewhere else
            setToast(message: 'This account is already logged in elsewhere. Remember Me Data Cleared.', type: 'danger');
            deleteRememberMeData(db1: $db1, db2: $db2, role: $rememberMeUserRole, userCode: $rememberMeUsercode, sessionID: $rememberMeSessionID);
            redirectTo(url: './');
          }
        } 
        else {
          setToast(message: 'Corrupted Remember Me data cleared.', type: 'danger');
          deleteRememberMeData(db1: $db1, db2: $db2, role: $rememberMeUserRole, userCode: $rememberMeUsercode, sessionID: $rememberMeSessionID);
          redirectTo(url: './');
        }
      }
      else {
        setToast(message: 'Corrupted Remember Me data cleared.', type: 'danger');
        deleteRememberMeData(db1: $db1, db2: $db2, role: $rememberMeUserRole, userCode: $rememberMeUsercode, sessionID: $rememberMeSessionID);
        redirectTo(url: './');
      }
    }
  }
?>

<?php // Headers 
  $page_title = "Login | Career Institute";
  
  require_once __DIR__ . '/../components/accounts/header.php'; 
?>

<?php if (checkForEquality(value1: checkRememberMeCookiePresence(), value2: true, equalityType: 'strict')): // REMEMBER ME Cookie Present ?>
  <section class="flex-grow-1 justify-content-center">
    <div class="container d-flex flex-column">
      <div class="row gx-0 align-items-center justify-content-center">
        <div class="col-12 col-md-9 col-lg-6 py-8 py-md-11 px-5 px-sm-0">
          <h1 class="mb-7 fw-bold text-center">
            Login using Saved User Details
          </h1>
          <form class="mb-6" method="POST" action="./">
            <input type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars(string: generateCsrfToken(), flags: ENT_QUOTES, encoding: 'UTF-8') ?>">

            <div class="form-group">
              <button class="btn btn-primary w-100" 
                      name="loginUsingSavedUserCookie" 
                      type="submit">
                Login using
                <?= htmlspecialchars(string: " (" . $rememberMeEmail . ")") ?>
              </button>
            </div>
            <div class="form-group mb-5">
              <button class="btn btn-danger w-100"
                      name="deleteUserCookie"
                      type="submit">
                Remove Login Data
              </button>
            </div>
          </form>
          <p class="mb-0 lead text-center text-body-secondary">
            Don't have an account yet? <br> <a href="../register/">Register</a>.
          </p>
        </div>
      </div>
    </div>
  </section>

<?php elseif (checkForEquality(value1: checkRememberMeCookiePresence(), value2: false, equalityType: 'strict')): // REMEMBER ME Cookie Not Present ?>
  <section class="flex-grow-1 justify-content-start">
    <div class="container d-flex flex-column">
      <div class="row gx-0 align-items-center justify-content-center">
        <div class="col-12 col-lg-6 col-md-9 px-8 px-md-5 py-8">
          <h1 class="mb-2 fw-bold text-center">
            Login
          </h1>
          <p class="text-lead mb-7 text-center text-body-secondary">
            Login using Account Credentials.
          </p>
          <form class="mb-6" method="POST" action="./">
            <div class="form-group mb-7 ms-5">
              <div id="userRoleHelp" class="col-auto form-label ms-n4">
                Choose User Type: 
              </div>
              <div class="col-auto d-flex row">
                <div class="col col-4 form-check">
                  <input type="radio" 
                        name="chosen_userRole"
                        value="student"
                        class="form-check-input" 
                        id="student_check"
                        checked>
                  <label class="form-check-label" for="student_check">Student</label>
                </div>
                <div class="col col-4 form-check">
                  <input type="radio" 
                        name="chosen_userRole"
                        value="faculty"
                        class="form-check-input" 
                        id="faculty_check">
                  <label class="form-check-label" for="faculty_check">Faculty</label>
                </div>
                <div class="col col-4 form-check">
                  <input type="radio" 
                        name="chosen_userRole"
                        value="admin"
                        class="form-check-input" 
                        id="admin_check">
                  <label class="form-check-label" for="admin_check">Admin</label>
                </div>
              </div>
            </div>

            <div class="form-group mb-5">
              <label class="visually-hidden" for="email">Email Address</label>
              <input class="form-control <?= $emailValidationStatus ?? null ?>"
                    id="email" 
                    type="email" 
                    name="email"
                    aria-describedby="email"
                    placeholder="Enter your Email Address..." 
                    required />
              <div id="email" class="form-text">
                <?= $emailHelpText ?? 'Enter your Registered E-Mail.' ?>
              </div>
            </div>

            <div class="form-group mb-5">
              <label class="visually-hidden" for="password">Password</label>
              <div class="position-relative">
                <input class="form-control <?= $passwordValidationStatus ?? null ?>"
                      id="password" 
                      type="password"
                      name="password"
                      aria-describedby="password"
                      placeholder="Enter your Password..." 
                      required/>
                <button type="button"
                  class="btn me-2 p-0 border-0 bg-transparent"
                  style="position: absolute; 
                         top: 50%;
                         right: 6px;
                         transform: translateY(-50%);"
                  onclick="togglePassword('password', this)">
                  <svg width="28" height="28" fill="none" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path class="eye-open" d="M9 4.45962C9.91153 4.16968 10.9104 4 12 4C16.1819 4 19.028 6.49956 20.7251 8.70433C21.575 9.80853 22 10.3606 22 12C22 13.6394 21.575 14.1915 20.7251 15.2957C19.028 17.5004 16.1819 20 12 20C7.81811 20 4.97196 17.5004 3.27489 15.2957C2.42496 14.1915 2 13.6394 2 12C2 10.3606 2.42496 9.80853 3.27489 8.70433C3.75612 8.07914 4.32973 7.43025 5 6.82137" stroke="#1C274C" stroke-width="1.5" stroke-linecap="round"></path>
                    <path class="eye-open" d="M15 12C15 13.6569 13.6569 15 12 15C10.3431 15 9 13.6569 9 12C9 10.3431 10.3431 9 12 9C13.6569 9 15 10.3431 15 12Z" stroke="#1C274C" stroke-width="1.5"></path>
                    <path class="eye-closed d-none" d="M2.68936 6.70456C2.52619 6.32384 2.08528 6.14747 1.70456 6.31064C1.32384 6.47381 1.14747 6.91472 1.31064 7.29544L2.68936 6.70456ZM15.5872 13.3287L15.3125 12.6308L15.5872 13.3287ZM9.04145 13.7377C9.26736 13.3906 9.16904 12.926 8.82185 12.7001C8.47466 12.4742 8.01008 12.5725 7.78417 12.9197L9.04145 13.7377ZM6.37136 15.091C6.14545 15.4381 6.24377 15.9027 6.59096 16.1286C6.93815 16.3545 7.40273 16.2562 7.62864 15.909L6.37136 15.091ZM22.6894 7.29544C22.8525 6.91472 22.6762 6.47381 22.2954 6.31064C21.9147 6.14747 21.4738 6.32384 21.3106 6.70456L22.6894 7.29544ZM19 11.1288L18.4867 10.582V10.582L19 11.1288ZM19.9697 13.1592C20.2626 13.4521 20.7374 13.4521 21.0303 13.1592C21.3232 12.8663 21.3232 12.3914 21.0303 12.0985L19.9697 13.1592ZM11.25 16.5C11.25 16.9142 11.5858 17.25 12 17.25C12.4142 17.25 12.75 16.9142 12.75 16.5H11.25ZM16.3714 15.909C16.5973 16.2562 17.0619 16.3545 17.409 16.1286C17.7562 15.9027 17.8545 15.4381 17.6286 15.091L16.3714 15.909ZM5.53033 11.6592C5.82322 11.3663 5.82322 10.8914 5.53033 10.5985C5.23744 10.3056 4.76256 10.3056 4.46967 10.5985L5.53033 11.6592ZM2.96967 12.0985C2.67678 12.3914 2.67678 12.8663 2.96967 13.1592C3.26256 13.4521 3.73744 13.4521 4.03033 13.1592L2.96967 12.0985ZM12 13.25C8.77611 13.25 6.46133 11.6446 4.9246 9.98966C4.15645 9.16243 3.59325 8.33284 3.22259 7.71014C3.03769 7.3995 2.90187 7.14232 2.8134 6.96537C2.76919 6.87696 2.73689 6.80875 2.71627 6.76411C2.70597 6.7418 2.69859 6.7254 2.69411 6.71533C2.69187 6.7103 2.69036 6.70684 2.68957 6.70503C2.68917 6.70413 2.68896 6.70363 2.68892 6.70355C2.68891 6.70351 2.68893 6.70357 2.68901 6.70374C2.68904 6.70382 2.68913 6.70403 2.68915 6.70407C2.68925 6.7043 2.68936 6.70456 2 7C1.31064 7.29544 1.31077 7.29575 1.31092 7.29609C1.31098 7.29624 1.31114 7.2966 1.31127 7.2969C1.31152 7.29749 1.31183 7.2982 1.31218 7.299C1.31287 7.30062 1.31376 7.30266 1.31483 7.30512C1.31698 7.31003 1.31988 7.31662 1.32353 7.32483C1.33083 7.34125 1.34115 7.36415 1.35453 7.39311C1.38127 7.45102 1.42026 7.5332 1.47176 7.63619C1.57469 7.84206 1.72794 8.13175 1.93366 8.47736C2.34425 9.16716 2.96855 10.0876 3.8254 11.0103C5.53867 12.8554 8.22389 14.75 12 14.75V13.25ZM15.3125 12.6308C14.3421 13.0128 13.2417 13.25 12 13.25V14.75C13.4382 14.75 14.7246 14.4742 15.8619 14.0266L15.3125 12.6308ZM7.78417 12.9197L6.37136 15.091L7.62864 15.909L9.04145 13.7377L7.78417 12.9197ZM22 7C21.3106 6.70456 21.3107 6.70441 21.3108 6.70427C21.3108 6.70423 21.3108 6.7041 21.3109 6.70402C21.3109 6.70388 21.311 6.70376 21.311 6.70368C21.3111 6.70352 21.3111 6.70349 21.3111 6.7036C21.311 6.7038 21.3107 6.70452 21.3101 6.70576C21.309 6.70823 21.307 6.71275 21.3041 6.71924C21.2983 6.73223 21.2889 6.75309 21.2758 6.78125C21.2495 6.83757 21.2086 6.92295 21.1526 7.03267C21.0406 7.25227 20.869 7.56831 20.6354 7.9432C20.1669 8.69516 19.4563 9.67197 18.4867 10.582L19.5133 11.6757C20.6023 10.6535 21.3917 9.56587 21.9085 8.73646C22.1676 8.32068 22.36 7.9668 22.4889 7.71415C22.5533 7.58775 22.602 7.48643 22.6353 7.41507C22.6519 7.37939 22.6647 7.35118 22.6737 7.33104C22.6782 7.32097 22.6818 7.31292 22.6844 7.30696C22.6857 7.30398 22.6867 7.30153 22.6876 7.2996C22.688 7.29864 22.6883 7.29781 22.6886 7.29712C22.6888 7.29677 22.6889 7.29646 22.689 7.29618C22.6891 7.29604 22.6892 7.29585 22.6892 7.29578C22.6893 7.29561 22.6894 7.29544 22 7ZM18.4867 10.582C17.6277 11.3882 16.5739 12.1343 15.3125 12.6308L15.8619 14.0266C17.3355 13.4466 18.5466 12.583 19.5133 11.6757L18.4867 10.582ZM18.4697 11.6592L19.9697 13.1592L21.0303 12.0985L19.5303 10.5985L18.4697 11.6592ZM11.25 14V16.5H12.75V14H11.25ZM14.9586 13.7377L16.3714 15.909L17.6286 15.091L16.2158 12.9197L14.9586 13.7377ZM4.46967 10.5985L2.96967 12.0985L4.03033 13.1592L5.53033 11.6592L4.46967 10.5985Z" fill="#1C274C"></path>
                  </svg>
                </button>
              </div>
              <div id="password" class="form-text">
                <?= $passwordHelpText ?? 'Enter your Account Password.' ?>
              </div>
            </div>

            <div class="form-group mb-5">
              <input type="checkbox" 
                    id="optForRememberMe"
                    name="optForRememberMe"
                    checked />
              <label for="optForRememberMe">&nbsp;Remember your Credentials</label>
            </div>

            <input type="hidden" 
                    name="csrf_token" 
                    value="<?= htmlspecialchars(string: generateCsrfToken()) ?>"
            />

            <div class="form-group mb-5">
              <button class="btn btn-primary w-100" 
                      name="loginUserBtn" 
                      type="submit">
                Login to Dashboard
              </button>
            </div>
          </form>

          <p class="mb-2 text-center text-body-secondary">
            Don't have an account yet? <a href="../register/" class="text-decoration-none">Register as Student</a>.
          </p>

          <p class="mb-2 text-center text-body-secondary">
            Forgot your Password? <a href="../changePassword/" class="text-decoration-none">Forgot Password</a>.
          </p>

        </div>
      </div>
    </div>
  </section>

<?php endif; ?>

<script type="text/javascript">
  function togglePassword(fieldId, btn) {
    const input = document.getElementById(fieldId);
    const eyeOpen = btn.querySelectorAll('.eye-open');
    const eyeClosed = btn.querySelector('.eye-closed');

    if (input.type === 'password') {
      input.type = 'text';
      eyeOpen.forEach(p => p.classList.add('d-none'));
      eyeClosed.classList.remove('d-none');
    } else {
      input.type = 'password';
      eyeOpen.forEach(p => p.classList.remove('d-none'));
      eyeClosed.classList.add('d-none');
    }
  }
</script>

<?php require_once __DIR__ . '/../components/accounts/footer.php'; ?>
