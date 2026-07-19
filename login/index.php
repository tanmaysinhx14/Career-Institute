<?php /** @noinspection PhpLoopNeverIteratesInspection */ // Bootstrapper + Page Worker Integration
  require __DIR__ . '/../bootstrap.php';

  $bootstrapData = bootstrapAccounts(
    options: [
      'guest_only' => true
    ]
  );

  extract(array: $bootstrapData);

  require __DIR__ . '/../functions/workers/login.php';
?>

<?php
  $loginRateLimitKey = 'accounts_login';

  if (isset($_POST['loginUserBtn'])) {
    $enteredEmail = normalizeInput(value: $_POST['email'] ?? null);
    $enteredPassword = readPasswordInput(value: $_POST['password'] ?? null);
    $userRole = normalizeInput(value: $_POST['chosen_userRole'] ?? null);
    $rememberMe = normalizeInput(value: $_POST['optForRememberMe'] ?? 'off');
    $csrfTokenValue = isset($_POST['csrf_token']) ? normalizeInput(value: $_POST['csrf_token']) : null;

    do {
      if (!validateCSRFToken(token: $csrfTokenValue)) {
        setToast(message: 'Page reload detected. Please avoid reloading the page.', type: 'danger');
        break;
      }
      unsetCsrfToken(token: $csrfTokenValue);

      if (!validateLoginUserRole(role: $userRole)) {
        setToast(message: 'Invalid user role detected. Unauthorized access is being monitored.', type: 'danger');
        break;
      }

      $loginRateLimitIdentity = buildRequestRateLimitIdentity(extra: $loginRateLimitKey);
      $rateLimitStatus = getDatabaseRateLimitStatus(db2: $db2, actionKey: $loginRateLimitKey, identityHash: $loginRateLimitIdentity, windowSeconds: 3600, blockSeconds: 1800);

      if (($rateLimitStatus['limited'] ?? false) === true) {
        $retryMinutes = max(1, (int)ceil(num: (int)($rateLimitStatus['retry_after'] ?? 0) / 60));
        setToast(message: 'Too many login attempts. Please wait about ' . $retryMinutes . ' minutes.', type: 'danger');
        break;
      }

      if (!validateEmail(email: $enteredEmail)) {
        setToast(message: 'Invalid email entered.', type: 'danger');
        $emailValidationStatus = 'is-invalid';
        $emailHelpText = buildFieldError(message: 'Invalid credentials.');
        break;
      }

      if (!validatePassword(password: $enteredPassword)) {
        setToast(message: 'Invalid password entered.', type: 'danger');
        $passwordValidationStatus = 'is-invalid';
        $passwordHelpText = buildFieldError(message: 'Invalid credentials.');
        break;
      }

      $roleMap = getRoleDatabaseMap(userRole: $userRole);
      $userRecord = fetchUserRecordByRoleAndLookup(db1: $db1, role: $userRole, lookupColumn: $roleMap['email_column'], lookupValue: $enteredEmail, db2: $db2);

      // Security: Dummy hash evaluation to prevent user enumeration via timing side-channels.
      // This forces the server to spend the same amount of time computing the hash
      // regardless of whether the email was found in the database.
      $dummyHash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

      if (is_null($userRecord)) {
        password_verify(password: $enteredPassword, hash: $dummyHash);

        setToast(message: 'Invalid email or password.', type: 'danger');
        registerDatabaseRateLimitFailure(db2: $db2, actionKey: $loginRateLimitKey, identityHash: $loginRateLimitIdentity, windowSeconds: 3600, blockSeconds: 1800);
        $emailValidationStatus = 'is-invalid';
        $emailHelpText = buildFieldError(message: 'Invalid credentials.');
        break;
      }

      if (checkForEquality(value1: $userRole, value2: 'faculty', equalityType: 'strict')) {
        $hasUpdatedPassword = (bool)($userRecord[$roleMap['password_updated_column']] ?? false);

        if ($hasUpdatedPassword && !validatePassword(password: $enteredPassword)) {
          setToast(message: 'Invalid email or password.', type: 'danger');
          registerDatabaseRateLimitFailure(db2: $db2, actionKey: $loginRateLimitKey, identityHash: $loginRateLimitIdentity, windowSeconds: 3600, blockSeconds: 1800);
          $passwordValidationStatus = 'is-invalid';
          $passwordHelpText = buildFieldError(message: 'Invalid credentials.');
          break;
        }
      }

      $storedPassword = $userRecord[$roleMap['password_column']] ?? null;
      if (!is_string($storedPassword) || !password_verify(password: $enteredPassword, hash: $storedPassword)) {
        setToast(message: 'Invalid email or password.', type: 'danger');
        registerDatabaseRateLimitFailure(db2: $db2, actionKey: $loginRateLimitKey, identityHash: $loginRateLimitIdentity, windowSeconds: 3600, blockSeconds: 1800);
        $passwordValidationStatus = 'is-invalid';
        $passwordHelpText = buildFieldError(message: 'Invalid credentials.');
        break;
      }

      if (checkForEquality(value1: $userRole, value2: 'student', equalityType: 'strict') && (int)($userRecord['student_account_activation_status'] ?? 0) === 0) {
        if (getSecondsPassed(inputTimestamp: $userRecord['student_account_deactivation_timestamp'] ?? '') > 2592000) {
          setToast(message: 'Invalid email or password.', type: 'danger'); // Obscured deletion status
          break;
        }

        $studentReactivationRateLimitKey = 'accounts_reactivation';
        $reactivationRateLimitIdentity = buildRequestRateLimitIdentity(extra: $studentReactivationRateLimitKey . '|' . ($userRecord['student_usercode'] ?? ''));
        $reactivationRateLimit = getDatabaseRateLimitStatus(db2: $db2, actionKey: $studentReactivationRateLimitKey, identityHash: $reactivationRateLimitIdentity, maxAttempts: 3, windowSeconds: 3600, blockSeconds: 1800);

        if (($reactivationRateLimit['limited'] ?? false) === true) {
          $retrySeconds = max(1, (int)($reactivationRateLimit['retry_after'] ?? 0));
          setToast(message: 'Too many reactivation attempts. Please wait ' . $retrySeconds . ' seconds.', type: 'danger');
          break;
        }

        if (!reactivateStudentAccount(db1: $db1, db2: $db2, userRecord: $userRecord)) {
          registerDatabaseRateLimitFailure(db2: $db2, actionKey: $studentReactivationRateLimitKey, identityHash: $reactivationRateLimitIdentity, maxAttempts: 3, windowSeconds: 3600, blockSeconds: 1800);
          setToast(message: 'Failed to reactivate student account.', type: 'danger');
          break;
        }

        touchUserRateLimitTimestamp(db1: $db1, role: 'student', usercode: $userRecord['student_usercode'], cname: 'student_reactivation_rate_limit_timestamp', db2: $db2);

        if (!completeLogin(db1: $db1, role: $userRole, userRecord: $userRecord, rememberMe: $rememberMe, db2: $db2)) {
          setToast(message: 'Error occurred while creating your login session. Contact Admin.', type: 'danger');
          registerDatabaseRateLimitFailure(db2: $db2, actionKey: $loginRateLimitKey, identityHash: $loginRateLimitIdentity);
          break;
        }

        queueReactivationAttemptNotification(db2: $db2, role: $userRole, userRecord: $userRecord);
        clearDatabaseRateLimit(db2: $db2, actionKey: $loginRateLimitKey, identityHash: $loginRateLimitIdentity);
        clearDatabaseRateLimit(db2: $db2, actionKey: $studentReactivationRateLimitKey, identityHash: $reactivationRateLimitIdentity);
        setToast(message: 'Account reactivated. Login successful. Taking you to Dashboard.', type: 'success');

        redirectTo(url: '../dashboard/', duration: 3);
      }

      if (!completeLogin(db1: $db1, role: $userRole, userRecord: $userRecord, rememberMe: $rememberMe, db2: $db2)) {
        setToast(message: 'Error occurred while creating your login session. Contact Admin.', type: 'danger');
        registerDatabaseRateLimitFailure(db2: $db2, actionKey: $loginRateLimitKey, identityHash: $loginRateLimitIdentity);
        break;
      }

      queueLoginAttemptNotification(db2: $db2, role: $userRole, userRecord: $userRecord);
      clearDatabaseRateLimit(db2: $db2, actionKey: $loginRateLimitKey, identityHash: $loginRateLimitIdentity);
      setToast(message: 'Login successful. Taking you to Dashboard.', type: 'success');
      redirectTo(url: '../dashboard/', duration: 1.5);

    }
    while (false);
    redirectTo(url: './');
  }

  if (checkRememberMeCookiePresence()) {
    $rememberMePayload = parseRememberMeCookieValue(cookieValue: $_COOKIE['rememberMe'], secretKey: $rememberMeEncryptionKey);

    if (!is_array(value: $rememberMePayload)) {
      setToast(message: 'Corrupted Remember Me data cleared.', type: 'danger');
      destroyCookie(cookieName: 'rememberMe');
    }
    else {
      $rememberMeUsercode = $rememberMePayload['usercode'] ?? null;
      $rememberMeSessionID = $rememberMePayload['session_id'] ?? null;
      $rememberMeUserRole = getUserRoleUsingUsercode(usercode: $rememberMeUsercode) ?? null;

      if (is_null(value: $rememberMeUserRole) || is_null(value: $rememberMeSessionID) || is_null(value: $rememberMeUsercode)) {
        setToast(message: 'Corrupted Remember Me data cleared.', type: 'danger');
        deleteRememberMeData(db1: $db1, db2: $db2, role: $rememberMeUserRole, usercode: $rememberMeUsercode, sessionID: $rememberMeSessionID);
        redirectTo(url: './');
      }
      else {
        $roleMap = getRoleDatabaseMap(userRole: $rememberMeUserRole);
        $rememberMeUserRecord = fetchUserRecordByRoleAndLookup(db1: $db1, role: $rememberMeUserRole, lookupColumn: $roleMap['usercode_column'], lookupValue: $rememberMeUsercode, db2: $db2);
        $rememberMeEmail = $rememberMeUserRecord[$roleMap['email_column']] ?? null;

        if (is_null(value: $rememberMeUserRecord) || is_null(value: $rememberMeEmail)) {
          setToast(message: 'Corrupted Remember Me data cleared.', type: 'danger');
          deleteRememberMeData(db1: $db1, db2: $db2, role: $rememberMeUserRole, usercode: $rememberMeUsercode, sessionID: $rememberMeSessionID);
          redirectTo(url: './');
        }
        else {
          $rememberMeDeviceRecord = fetchDeviceSessionRecord(db1: $db1, userRole: $rememberMeUserRole, usercode: $rememberMeUsercode, sessionID: $rememberMeSessionID, db2: $db2);

          if (is_null(value: $rememberMeDeviceRecord) || !isDeviceSessionRecordValid(role: $rememberMeUserRole, deviceRecord: $rememberMeDeviceRecord, requireRememberMe: true)) {
            setToast(message: 'This account is already logged in elsewhere. Remember Me data cleared.', type: 'danger');
            deleteRememberMeData(db1: $db1, db2: $db2, role: $rememberMeUserRole, usercode: $rememberMeUsercode, sessionID: $rememberMeSessionID);
            redirectTo(url: './');
          }
          else {
            if (isset($_POST['loginUsingSavedUserCookie']) || isset($_POST['deleteUserCookie'])) {
              $csrfTokenValue = isset($_POST['csrf_token']) ? normalizeInput(value: $_POST['csrf_token']) : null;
              if (!validateCSRFToken(token: $csrfTokenValue)) { // CSRF Validation Failed
                setToast(message: 'Page reload detected. Please avoid reloading the page.', type: 'danger');
                redirectTo(url: './');
              }
              unsetCsrfToken(token: $csrfTokenValue);
            }

            if (isset($_POST['loginUsingSavedUserCookie'])) {
              handleRememberMeAutoLogin(db1: $db1, db2: $db2, role: $rememberMeUserRole, usercode: $rememberMeUsercode, sessionID: $rememberMeSessionID, userRecord: $rememberMeUserRecord);
              setToast(message: 'Login successful. Taking you to Dashboard.', type: 'success');
              queueLoginAttemptNotification(db2: $db2, role: $rememberMeUserRole, userRecord: $rememberMeUserRecord);
              clearDatabaseRateLimit(db2: $db2, actionKey: $loginRateLimitKey, identityHash: buildRequestRateLimitIdentity(extra: $loginRateLimitKey));
              redirectTo(url: '../dashboard/', duration: 3);
            }
            elseif (isset($_POST['deleteUserCookie'])) {
              deleteRememberMeData(db1: $db1, db2: $db2, role: $rememberMeUserRole, usercode: $rememberMeUsercode, sessionID: $rememberMeSessionID);
              setToast(message: $success ? 'Remember Me data cleared.' : 'Some error occurred. Remember Me data cleared.', type: 'danger');
              redirectTo(url: './');
            }
          }
        }
      }
    }
  }

  $csrfTokenValue = generateCsrfToken();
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
            <input type="hidden" name="csrf_token" value="<?= escapeOutput(value: $csrfTokenValue); ?>">

            <div class="form-group">
              <button
                class="btn btn-primary w-100"
                name="loginUsingSavedUserCookie"
                type="submit">
                Login using
                <?= escapeOutput(value: " (" . $rememberMeEmail . ")") ?>
              </button>
            </div>
            <div class="form-group mb-5">
              <button
                class="btn btn-danger w-100"
                name="deleteUserCookie"
                type="submit">
                Remove Login Data
              </button>
            </div>
          </form>
          <p class="mb-0 lead text-center text-body-secondary">
            Don't have an account yet?
            <br>
            <a href="../register/">Register</a>
            .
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
          <p class="mb-10 text-center text-body-secondary">
            Login using Account Credentials.
          </p>
          <form class="mb-6" method="POST" action="./">
            <div class="form-group mb-7 ms-5">
              <div id="userRoleHelp" class="col-auto form-label ms-n5 fw-semibold">
                Choose User Type:
              </div>
              <div class="col-auto d-flex row">
                <div class="col col-4 form-check">
                  <input
                    type="radio"
                    name="chosen_userRole"
                    value="student"
                    class="form-check-input"
                    id="student_check"
                    checked>
                  <label class="form-check-label" for="student_check">Student</label>
                </div>
                <div class="col col-4 form-check">
                  <input
                    type="radio"
                    name="chosen_userRole"
                    value="faculty"
                    class="form-check-input"
                    id="faculty_check">
                  <label class="form-check-label" for="faculty_check">Faculty</label>
                </div>
                <div class="col col-4 form-check">
                  <input
                    type="radio"
                    name="chosen_userRole"
                    value="admin"
                    class="form-check-input"
                    id="admin_check">
                  <label class="form-check-label" for="admin_check">Admin</label>
                </div>
              </div>
            </div>

            <div class="form-floating">
              <input
                class="form-control <?= $emailValidationStatus ?? '' ?>"
                id="email"
                type="email"
                name="email"
                aria-describedby="email"
                placeholder="Enter your Email Address..."
                maxlength="255"
                pattern="^[a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{0,255}$"
                title="Please enter a valid email address up to 255 characters"
                value="<?= escapeOutput(value: $_POST['email'] ?? ''); ?>"
                required />
              <label class="form-label" for="email">
                Email Address
                <span class="text-danger">*</span>
              </label>
            </div>
            <div id="email" class="form-text fs-xs mb-5">
              <?= $emailHelpText ?? 'Enter your Registered E-Mail.' ?>
            </div>

            <div class="form-group mb-5">
              <div class="position-relative">
                <div class="form-floating">
                  <input
                    class="form-control <?= $passwordValidationStatus ?? '' ?>"
                    id="password"
                    type="password"
                    name="password"
                    aria-describedby="password"
                    placeholder="Enter your Password..."
                    minlength="8"
                    maxlength="255"
                    pattern="^(?=.*\d)(?=.*[\W_])\S{8,255}$"
                    title="Password must be 8-255 characters with at least one number and one special character"
                    required>
                  <label class="form-label" for="password">
                    Password
                    <span class="text-danger">*</span>
                  </label>
                </div>
                <button
                  type="button"
                  class="btn me-2 p-0 border-0 bg-transparent"
                  style="position: absolute;
                         top: 50%;
                         right: 6px;
                         transform: translateY(-50%);"
                  data-action="toggle-password"
                  data-target="password">
                  <svg width="28" height="28" fill="none" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path class="eye-open" d="M9 4.45962C9.91153 4.16968 10.9104 4 12 4C16.1819 4 19.028 6.49956 20.7251 8.70433C21.575 9.80853 22 10.3606 22 12C22 13.6394 21.575 14.1915 20.7251 15.2957C19.028 17.5004 16.1819 20 12 20C7.81811 20 4.97196 17.5004 3.27489 15.2957C2.42496 14.1915 2 13.6394 2 12C2 10.3606 2.42496 9.80853 3.27489 8.70433C3.75612 8.07914 4.32973 7.43025 5 6.82137" stroke="#1C274C" stroke-width="1.5" stroke-linecap="round"></path>
                    <path class="eye-open" d="M15 12C15 13.6569 13.6569 15 12 15C10.3431 15 9 13.6569 9 12C9 10.3431 10.3431 9 12 9C13.6569 9 15 10.3431 15 12Z" stroke="#1C274C" stroke-width="1.5"></path>
                    <path class="eye-closed d-none" d="M2.68936 6.70456C2.52619 6.32384 2.08528 6.14747 1.70456 6.31064C1.32384 6.47381 1.14747 6.91472 1.31064 7.29544L2.68936 6.70456ZM15.5872 13.3287L15.3125 12.6308L15.5872 13.3287ZM9.04145 13.7377C9.26736 13.3906 9.16904 12.926 8.82185 12.7001C8.47466 12.4742 8.01008 12.5725 7.78417 12.9197L9.04145 13.7377ZM6.37136 15.091C6.14545 15.4381 6.24377 15.9027 6.59096 16.1286C6.93815 16.3545 7.40273 16.2562 7.62864 15.909L6.37136 15.091ZM22.6894 7.29544C22.8525 6.91472 22.6762 6.47381 22.2954 6.31064C21.9147 6.14747 21.4738 6.32384 21.3106 6.70456L22.6894 7.29544ZM19 11.1288L18.4867 10.582V10.582L19 11.1288ZM19.9697 13.1592C20.2626 13.4521 20.7374 13.4521 21.0303 13.1592C21.3232 12.8663 21.3232 12.3914 21.0303 12.0985L19.9697 13.1592ZM11.25 16.5C11.25 16.9142 11.5858 17.25 12 17.25C12.4142 17.25 12.75 16.9142 12.75 16.5H11.25ZM16.3714 15.909C16.5973 16.2562 17.0619 16.3545 17.409 16.1286C17.7562 15.9027 17.8545 15.4381 17.6286 15.091L16.3714 15.909ZM5.53033 11.6592C5.82322 11.3663 5.82322 10.8914 5.53033 10.5985C5.23744 10.3056 4.76256 10.3056 4.46967 10.5985L5.53033 11.6592ZM2.96967 12.0985C2.67678 12.3914 2.67678 12.8663 2.96967 13.1592C3.26256 13.4521 3.73744 13.4521 4.03033 13.1592L2.96967 12.0985ZM12 13.25C8.77611 13.25 6.46133 11.6446 4.9246 9.98966C4.15645 9.16243 3.59325 8.33284 3.22259 7.71014C3.03769 7.3995 2.90187 7.14232 2.8134 6.96537C2.76919 6.87696 2.73689 6.80875 2.71627 6.76411C2.70597 6.7418 2.69859 6.7254 2.69411 6.71533C2.69187 6.7103 2.69036 6.70684 2.68957 6.70503C2.68917 6.70413 2.68896 6.70363 2.68892 6.70355C2.68891 6.70351 2.68893 6.70357 2.68901 6.70374C2.68904 6.70382 2.68913 6.70403 2.68915 6.70407C2.68925 6.7043 2.68936 6.70456 2 7C1.31064 7.29544 1.31077 7.29575 1.31092 7.29609C1.31098 7.29624 1.31114 7.2966 1.31127 7.2969C1.31152 7.29749 1.31183 7.2982 1.31218 7.299C1.31287 7.30062 1.31376 7.30266 1.31483 7.30512C1.31698 7.31003 1.31988 7.31662 1.32353 7.32483C1.33083 7.34125 1.34115 7.36415 1.35453 7.39311C1.38127 7.45102 1.42026 7.5332 1.47176 7.63619C1.57469 7.84206 1.72794 8.13175 1.93366 8.47736C2.34425 9.16716 2.96855 10.0876 3.8254 11.0103C5.53867 12.8554 8.22389 14.75 12 14.75V13.25ZM15.3125 12.6308C14.3421 13.0128 13.2417 13.25 12 13.25V14.75C13.4382 14.75 14.7246 14.4742 15.8619 14.0266L15.3125 12.6308ZM7.78417 12.9197L6.37136 15.091L7.62864 15.909L9.04145 13.7377L7.78417 12.9197ZM22 7C21.3106 6.70456 21.3107 6.70441 21.3108 6.70427C21.3108 6.70423 21.3108 6.7041 21.3109 6.70402C21.3109 6.70388 21.311 6.70376 21.311 6.70368C21.3111 6.70352 21.3111 6.70349 21.3111 6.7036C21.311 6.7038 21.3107 6.70452 21.3101 6.70576C21.309 6.70823 21.307 6.71275 21.3041 6.71924C21.2983 6.73223 21.2889 6.75309 21.2758 6.78125C21.2495 6.83757 21.2086 6.92295 21.1526 7.03267C21.0406 7.25227 20.869 7.56831 20.6354 7.9432C20.1669 8.69516 19.4563 9.67197 18.4867 10.582L19.5133 11.6757C20.6023 10.6535 21.3917 9.56587 21.9085 8.73646C22.1676 8.32068 22.36 7.9668 22.4889 7.71415C22.5533 7.58775 22.602 7.48643 22.6353 7.41507C22.6519 7.37939 22.6647 7.35118 22.6737 7.33104C22.6782 7.32097 22.6818 7.31292 22.6844 7.30696C22.6857 7.30398 22.6867 7.30153 22.6876 7.2996C22.688 7.29864 22.6883 7.29781 22.6886 7.29712C22.6888 7.29677 22.6889 7.29646 22.689 7.29618C22.6891 7.29604 22.6892 7.29585 22.6892 7.29578C22.6893 7.29561 22.6894 7.29544 22 7ZM18.4867 10.582C17.6277 11.3882 16.5739 12.1343 15.3125 12.6308L15.8619 14.0266C17.3355 13.4466 18.5466 12.583 19.5133 11.6757L18.4867 10.582ZM18.4697 11.6592L19.9697 13.1592L21.0303 12.0985L19.5303 10.5985L18.4697 11.6592ZM11.25 14V16.5H12.75V14H11.25ZM14.9586 13.7377L16.3714 15.909L17.6286 15.091L16.2158 12.9197L14.9586 13.7377ZM4.46967 10.5985L2.96967 12.0985L4.03033 13.1592L5.53033 11.6592L4.46967 10.5985Z" fill="#1C274C"></path>
                  </svg>
                </button>
              </div>
              <div id="password" class="form-text fs-xs">
                <?= $passwordHelpText ?? 'Enter your Account Password.' ?>
              </div>
            </div>
            <div class="form-group mb-5">
              <input
                type="checkbox"
                id="optForRememberMe"
                name="optForRememberMe"
                checked />
              <label class="form-label" for="optForRememberMe">&nbsp;Remember your Credentials</label>
            </div>

            <input type="hidden" name="csrf_token" value="<?= escapeOutput(value: $csrfTokenValue); ?>">

            <div class="form-group mb-5">
              <button
                class="btn btn-primary w-100"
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
            Forgot your Password? <a href="../changePassword/" class="text-decoration-none">Change Password</a>.
          </p>

        </div>
      </div>
    </div>
  </section>

<?php endif; ?>

<script type="text/javascript" nonce="<?= escapeOutput(value: CSP_NONCE); ?>">
  document.addEventListener('click', function(e) {
    const toggleBtn = e.target.closest('[data-action="toggle-password"]');
    if (toggleBtn) {
      const fieldId = toggleBtn.getAttribute('data-target');
      const input = document.getElementById(fieldId);
      if (input) {
        const eyeOpen = toggleBtn.querySelectorAll('.eye-open');
        const eyeClosed = toggleBtn.querySelector('.eye-closed');

        if (input.type === 'password') {
          input.type = 'text';
          eyeOpen.forEach(p => p.classList.add('d-none'));
          if (eyeClosed) eyeClosed.classList.remove('d-none');
        } else {
          input.type = 'password';
          eyeOpen.forEach(p => p.classList.remove('d-none'));
          if (eyeClosed) eyeClosed.classList.add('d-none');
        }
      }
    }
  });
</script>

<?php require_once __DIR__ . '/../components/accounts/footer.php'; ?>
