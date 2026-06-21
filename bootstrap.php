<?php
  require_once __DIR__ . '/functions/database/database.php';
  require_once __DIR__ . '/functions/database/data-retrievers.php';

  require_once __DIR__ . '/functions/mail/Exception.php';
  require_once __DIR__ . '/functions/mail/PHPMailer.php';
  require_once __DIR__ . '/functions/mail/POP3.php';
  require_once __DIR__ . '/functions/mail/SMTP.php';
  require_once __DIR__ . '/functions/mail/mailer.php';

  require_once __DIR__ . '/functions/security/csrf.php';
  require_once __DIR__ . '/functions/security/encryption.php';
  require_once __DIR__ . '/functions/security/envLoader.php';
  loadEnv(__DIR__ . '/functions/security/credentials.env');
  require_once __DIR__ . '/functions/security/keys.php';

  require_once __DIR__ . '/functions/utility/cookies.php';
  require_once __DIR__ . '/functions/utility/deviceLocationRetriever.php';
  require_once __DIR__ . '/functions/utility/errorLogger.php';
  require_once __DIR__ . '/functions/utility/sessionHandler.php';
  require_once __DIR__ . '/functions/utility/utilities.php';

  require_once __DIR__ . '/functions/validation/validations.php';
  require_once __DIR__ . '/vendor/autoload.php';

  function bootstrapAccounts(array $options = []): array {
    static $sharedLoaded = false;

    issueSecurityHeaders();

    if (session_status() !== PHP_SESSION_ACTIVE) {
      initializeSecureSession();
      session_start();
    }

    $dbErrorMode = $options['db_error_mode'] ?? PDO::ERRMODE_EXCEPTION;
    $db1 = connectDatabase('DB1', $dbErrorMode);
    $db2 = connectDatabase('DB2', $dbErrorMode);

    if (checkForEquality($db1, null, 'strict') || checkForEquality($db2, null, 'strict')) {
      throw new RuntimeException('Unable to connect to the application database.');
    }

    $appStatus = null;
    $logo_href = null;
    $logo_text = null;

    require __DIR__ . '/configurations/accounts/main.php';

    $hasAuthenticationState = !empty($_SESSION['login_status']) || !empty($_SESSION['usercode']) || !empty($_SESSION['sessionID']);
    $staleUsercode = $_SESSION['usercode'] ?? null;
    $staleSessionID = $_SESSION['sessionID'] ?? null;

    $isLoggedIn = checkLoginStatus($db1);

    if (!$isLoggedIn && $hasAuthenticationState) {
      if ($staleUsercode !== null && $staleSessionID !== null) {
        $staleRole = getUserRoleUsingUsercode($staleUsercode);
        if ($staleRole !== null) {
          $staleDeviceRecord = fetchDeviceSessionRecord($db1, $staleRole, $staleUsercode, $staleSessionID);
          if ($staleDeviceRecord === null) {
            destroyCookie('rememberMe');
          } else {
            $staleRoleMap = getRoleDatabaseMap($staleRole);
            if ((int) ($staleDeviceRecord[$staleRoleMap['remember_me_column']] ?? 0) === 1) {
              deleteRememberMeData($db1, $db2, $staleRole, $staleUsercode, $staleSessionID);
            }
          }
        }
      } 
      clearAuthenticationSession();
    }

    $currentUserRole = $isLoggedIn && !empty($_SESSION['usercode'])
      ? getUserRoleUsingUsercode($_SESSION['usercode'])
      : null;

    if (checkForEquality($appStatus, 'MAINTENANCE_MODE', 'strict')
        && !checkForEquality($currentUserRole, 'admin', 'strict')
        && empty($options['skip_maintenance_check'])) {
      redirectTo('../maintenance/', 0);
    }

    $userRecord = null;

    if ($isLoggedIn && $currentUserRole !== null && ($options['hydrate_user'] ?? true)) {
      $userRecord = getAuthenticatedUserRecord($db1);

      if ($userRecord === null) {
        clearAuthenticationSession();
        $isLoggedIn = false;
        $currentUserRole = null;
      }
    }

    $malpracticeThreshold = $options['malpractice_threshold'] ?? 3;

    $isMalpracticeLocked = $isLoggedIn
      && checkForEquality($currentUserRole, 'student', 'strict')
      && $userRecord !== null
      && (int) ($userRecord['student_malpractice_counter'] ?? 0) >= $malpracticeThreshold;

    if ($isMalpracticeLocked && empty($options['skip_malpractice_check'])) {
      setToast('Your account has been restricted due to repeated unauthorized access attempts. Contact the administration.', 'danger', 9000);
      redirectTo($options['malpractice_redirect'] ?? '../restricted/', 0);
    }

    $requiredRoles = $options['required_roles'] ?? [];
    if (is_string($requiredRoles)) {
      $requiredRoles = [$requiredRoles];
    }

    $requiresLogin = ($options['require_login'] ?? false) || $requiredRoles !== [];
    $isGuest = $options['guest_only'] ?? false;

    if ($isGuest && $isLoggedIn) {
      setToast('You are already logged in. Please log out to access this page.', 'info', 7000);
      redirectTo($options['redirect_if_logged_in'] ?? '../dashboard/', 0);
    }

    if ($requiresLogin && !$isLoggedIn) {
      setToast('You are not logged in. Please log in to access this page.', 'danger', 7000);
      redirectTo($options['login_redirect'] ?? '../login/', 0);
    }

    if ($requiredRoles !== [] && !in_array($currentUserRole, $requiredRoles, true)) {
      if (checkForEquality($currentUserRole, 'student', 'strict')) {
        $newCount = incrementStudentMalpracticeCounter($db1, $_SESSION['usercode']);

        if ($newCount >= $malpracticeThreshold) {
          setToast('Your account has been restricted due to repeated unauthorized access attempts. Contact the administration.', 'danger', 9000);
          redirectTo($options['malpractice_redirect'] ?? '../restricted/', 0);
        }
      }

      setToast('You do not have permission to access that page. Unauthorized access are being monitored.', 'danger', 7000);
      redirectTo($options['forbidden_redirect'] ?? '../dashboard/', 0);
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
?>
