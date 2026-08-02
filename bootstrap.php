<?php
  require_once __DIR__ . '/functions/database/database.php';
  require_once __DIR__ . '/functions/database/dataRetrievers.php';
  require_once __DIR__ . '/functions/database/userLifecycle.php';

  require_once __DIR__ . '/functions/mail/Exception.php';
  require_once __DIR__ . '/functions/mail/PHPMailer.php';
  require_once __DIR__ . '/functions/mail/POP3.php';
  require_once __DIR__ . '/functions/mail/SMTP.php';
  require_once __DIR__ . '/functions/mail/mailer.php';

  require_once __DIR__ . '/functions/security/csrf.php';
  require_once __DIR__ . '/functions/security/encryption.php';
  loadEnv(filePath: __DIR__ . '/credentials.env');
  require_once __DIR__ . '/functions/security/keys.php';

  require_once __DIR__ . '/functions/time/rateLimiting.php';
  require_once __DIR__ . '/functions/time/timestamps.php';

  require_once __DIR__ . '/functions/utility/bootstrapper.php';
  require_once __DIR__ . '/functions/utility/cookies.php';
  require_once __DIR__ . '/functions/utility/deviceLocationRetriever.php';
  require_once __DIR__ . '/functions/utility/errorCodes.php';
  require_once __DIR__ . '/functions/utility/errorLogger.php';
  require_once __DIR__ . '/functions/utility/sessionHandler.php';
  require_once __DIR__ . '/functions/utility/utilities.php';

  require_once __DIR__ . '/functions/validation/validations.php';
  require_once __DIR__ . '/functions/workers/malpracticePenalty.php';
  require_once __DIR__ . '/vendor/autoload.php';

  function bootstrapAccounts(array $options = []): array {
    // Security Headers
    // Content-Security-Policy, X-Content-Type-Options, X-Frame-Options, Referrer-Policy, Permissions-Policy, Content serving over HTTPS only
    issueSecurityHeaders();

    // Initialize SESSION
    if (session_status() !== PHP_SESSION_ACTIVE) {
      initializeSecureSession();
      session_start();
    }

    $db1 = connectDatabase(dbPrefix: 'DB1');
    $db2 = connectDatabase(dbPrefix: 'DB2');

    if (checkForEquality(value1: $db1, value2: null, equalityType: 'strict') ||
        checkForEquality(value1: $db2, value2: null, equalityType: 'strict')) {
      throw new RuntimeException(message: 'Unable to connect to the application database.');
    }

    $appStatus = null;
    $logo_href = null;
    $logo_text = null;

    require __DIR__ . '/configurations/accounts/main.php';

    $hasAuthenticationState = !empty($_SESSION['login_status']) || !empty($_SESSION['usercode']) || !empty($_SESSION['sessionID']);
    $staleUsercode = $_SESSION['usercode'] ?? null;
    $staleUserRole = $_SESSION['role'] ?? null;
    $staleSessionID = $_SESSION['sessionID'] ?? null;

    $isLoggedIn = checkLoginStatus(db1: $db1, db2: $db2);

    if (!$isLoggedIn && $hasAuthenticationState) {
      if (!is_null(value: $staleUsercode) && !is_null(value: $staleSessionID)) {
        if (!is_null(value: $staleUserRole)) {
          $staleDeviceRecord = fetchDeviceSessionRecord(db1: $db1, userRole: $staleUserRole, usercode: $staleUsercode, sessionID: $staleSessionID, db2: $db2);
          if (is_null(value: $staleDeviceRecord)) {
            destroyCookie(cookieName: 'rememberMe');
          } 
          else {
            $staleRoleMap = getRoleDatabaseMap(userRole: $staleUserRole);
            if ((int) ($staleDeviceRecord[$staleRoleMap['remember_me_column']] ?? 0) === 1) {
              removeRememberMeDevice(
                db1: $db1,
                db2: $db2,
                role: $staleUserRole,
                usercode: $staleUsercode,
                sessionID: $staleSessionID
              );
            }
          }
        }
      }
      clearAuthenticationSession(); // Cleanup to be done by Cron-Jobs since Usercode and Session ID is undefined
    }

    $currentUserCode = $isLoggedIn ? ($_SESSION['usercode'] ?? null) : null;
    $currentUserRole = $isLoggedIn ? ($_SESSION['role'] ?? null) : null;

    // Redirect to Maintenance Page using app status check
    if (checkForEquality(value1: $appStatus, value2: 'MAINTENANCE_MODE', equalityType: 'strict')
        && !checkForEquality(value1: $currentUserRole, value2: 'admin', equalityType: 'strict')
        && empty($options['skip_maintenance_check'])) {
      redirectTo(url: '../maintenance/');
    }

    $userRecord = null;

    if ($isLoggedIn && $currentUserCode && $currentUserRole && ($options['hydrate_user'] ?? true)) {
      $userRecord = getAuthenticatedUserRecord(db1: $db1, db2: $db2);

      if (is_null($userRecord)) {
        clearAuthenticationSession();
        $isLoggedIn = false;
        $currentUserCode = null;
        $currentUserRole = null;
      }
    }


    // Malpractice Bootstrapper
    $malpracticeThreshold = $options['malpractice_threshold'] ?? retrieveMalpracticeThreshold(db2: $db2);

    $isMalpracticeLocked = $isLoggedIn
      && checkForEquality(value1: $currentUserRole, value2: 'student', equalityType: 'strict')
      && !is_null(value: $userRecord)
      && (int) ($userRecord['student_malpractice_counter'] ?? 0) >= $malpracticeThreshold;

    if ($isMalpracticeLocked && empty($options['skip_malpractice_check'])) {
      setToast(message: 'Your account has been restricted due to repeated unauthorized access attempts. Contact the administration.', type: 'danger', duration: 15000);
      redirectTo(url: $options['malpractice_redirect'] ?? '../restricted/');
    }

    // User Access Controller
    $requiredRoles = $options['required_roles'] ?? [];
    if (is_string(value: $requiredRoles)) {
      $requiredRoles = [$requiredRoles];
    }

    $requiresLogin = ($options['require_login'] ?? false) || $requiredRoles !== [];
    $isGuest = $options['guest_only'] ?? false;

    if ($isGuest && $isLoggedIn) {
      setToast(message: 'You are already logged in. Please log out to access this page.', type: 'success');
      redirectTo(url: $options['redirect_if_logged_in'] ?? '../dashboard/');
    }

    if ($requiresLogin && !$isLoggedIn) {
      setToast(message: 'You are not logged in. Please log in to access this page.', type: 'danger');
      redirectTo(url: $options['login_redirect'] ?? '../login/');
    }

    /*
     * Intentional business logic.
     * The strict punitive counter for unauthorized access is intended design,
     * and the associated risks have been reviewed and accepted.
     */
    if ($requiredRoles !== [] && !in_array(needle: $currentUserRole, haystack: $requiredRoles, strict: true)) {
      if (checkForEquality(value1: $currentUserRole, value2: 'student', equalityType: 'strict')) {
        $newCount = incrementStudentMalpracticeCounter(db1: $db1, usercode: $currentUserCode, db2: $db2);

        if ($newCount >= $malpracticeThreshold) {
          setToast(message: 'Your account has been restricted due to repeated unauthorized access attempts. Contact the administration.', type: 'danger', duration: 9000);
          redirectTo(url: $options['malpractice_redirect'] ?? '../restricted/');
        }
      }

      setToast(message: 'You do not have permission to access that page. Unauthorized access are being monitored.', type: 'danger');
      redirectTo(url: $options['forbidden_redirect'] ?? '../dashboard/');
    }

    // Enforce mandatory password change logic for faculty users
    // Redirect automatically to changePassword for any user action
    if (empty($options['skip_password_check']) &&
        $isLoggedIn &&
        checkForEquality(value1: $currentUserRole, value2: 'faculty', equalityType: 'strict')) {

      $hasChangedOneTimePassword = !is_null(value: $userRecord) && (int) ($userRecord['faculty_has_updated_password'] ?? 0);

      if (!$hasChangedOneTimePassword) {
        setToast(message: 'You need to change your password for account security.', type: 'danger', duration: 15000);
        redirectTo(url: '../changePassword/');
      }
    }

    return [
      'db1' => $db1,
      'db2' => $db2,
      'appStatus' => $appStatus,
      'logo_href' => $logo_href,
      'logo_text' => $logo_text,
      'isLoggedIn' => $isLoggedIn,
      'currentUserRole' => $currentUserRole,
      'userRecord' => $userRecord,
      'isMalpracticeLocked' => $isMalpracticeLocked,
    ];
  }
