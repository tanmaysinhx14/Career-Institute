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

            <div>
              <div class="form-floating">
                <input
                  class="form-control"
                  id="notification_heading"
                  type="text"
                  name="notification_heading"
                  placeholder="Enter notification heading..."
                  minlength="1"
                  maxlength="255"
                  pattern="^[a-zA-Z0-9 \-:,.&()'!#/?+]{1,255}$"
                  title="Notification Heading must be between 1 and 255 characters"
                  value="<?php echo escapeOutput(value: $_POST['notification_heading'] ?? ''); ?>"
                  required />
                <label class="fw-semibold fs-sm" for="notification_heading">Heading</label>
              </div>
            </div>

            <div>
              <div class="form-floating">
                <textarea class="form-control"
                          id="notification_subheading"
                          name="notification_subheading"
                          style="height: 80px"
                          minlength="1"
                          maxlength="255"
                          title="Upto 255 characters long. Only alphanumeric and basic punctuation allowed."
                          placeholder="Enter notification subheading..."
                          required><?php echo escapeOutput(value: $_POST['notification_subheading'] ?? ''); ?></textarea>
                <label class="fw-semibold fs-sm" for="notification_subheading">Subheading</label>
              </div>
            </div>

            <div>
              <div class="form-floating">
                <input
                  class="form-control"
                  id="notification_expire_timestamp"
                  type="datetime-local"
                  name="notification_expire_timestamp"
                  placeholder="Expiry Date &amp; Time"
                  pattern="^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$"
                  title="Format required: YYYY-MM-DD HH:MM"
                  value="<?php echo escapeOutput(value: $_POST['notification_expire_timestamp'] ?? ''); ?>"
                  required />
                <label class="fw-semibold fs-sm" for="notification_expire_timestamp">Expiry Date &amp; Time</label>
              </div>
            </div>

            <div>
              <div class="form-floating">
                <select class="form-select"
                        id="notification_user_role"
                        name="notification_user_role"
                        data-action="toggle-batch-section"
                        data-prefix="create"
                        required>
                  <option value="" disabled <?php echo empty($_POST['notification_user_role']) ? 'selected' : ''; ?>>Select role…</option>
                  <option value="faculty" <?php echo escapeOutput(value: (($_POST['notification_user_role'] ?? '') === 'faculty') ? 'selected' : ''); ?>>Faculty</option>
                  <option value="student" <?php echo escapeOutput(value: (($_POST['notification_user_role'] ?? '') === 'student') ? 'selected' : ''); ?>>Student</option>
                </select>
                <label class="fw-semibold fs-sm" for="notification_user_role">Target Role</label>
              </div>
            </div>

            <div class="form-group mb-5">
              <input
                type="checkbox"
                id="optForRememberMe"
                name="optForRememberMe"
                checked/>
              <label for="optForRememberMe">&nbsp;Remember your Credentials</label>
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
            Don't have an account yet?
            <a href="../register/" class="text-decoration-none">Register as Student</a>
            .
          </p>

          <p class="mb-2 text-center text-body-secondary">
            Forgot your Password?
            <a href="../changePassword/" class="text-decoration-none">Forgot Password</a>
            .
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
