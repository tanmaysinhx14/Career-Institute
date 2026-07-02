<?php // Bootstrapper + Page Worker Integration
  require __DIR__ . '/../bootstrap.php';

  $bootstrapData = bootstrapAccounts(options: [
    'require_login' => true,
    'required_roles' => ['student']
  ]);

  extract(array: $bootstrapData);

  require __DIR__ . '/../functions/workers/deactivation.php';
?>

<?php // Logic for Deactivation
  if (isset($_POST['deactivateUserBtn'])) {
    $csrfToken = escapeOutput(value: $_POST['csrf_token'] ?? null) ?? null;

    $roleMap = !is_null(value: $currentUserRole) ? getRoleDatabaseMap(userRole: $currentUserRole) : null;
    $activeSessionID = !is_null(value: $roleMap) ? ($userRecord[$roleMap['current_session_column']] ?? ($_SESSION['session_ID'] ?? null)) : ($_SESSION['session_ID'] ?? null);

    if (validateCSRFToken(token: $csrfToken)) { // CSRF Validation
      unsetCsrfToken();

      // Deactivates the current student account and clears active sessions.
      deactivateStudentAccount(db1: $db1, db2: $db2, currentUsercode: $_SESSION['usercode'], activeSessionID: $activeSessionID, userRecord: $userRecord);
    }
    else setToast(message: 'Page Reload Activity detected. Please avoid reloading the page.', type: 'danger');
  }
?>

<?php // Headers
  $page_title = "Deactivation | Career Institute";
  
  require_once '../components/accounts/header.php'; 
  
  $breadcrumb_url_1 = '../dashboard/';
  $breadcrumb_title_1 = 'Dashboard';

  $breadcrumb_url_active = './';
  $breadcrumb_title_active = 'Deactivation';
  
  require_once '../components/breadcrumb.php';
?>

<section class="flex-grow-1 justify-content-start">
  <div class="container-lg d-flex flex-column">
    <div class="row gx-0 align-items-center justify-content-center">
      <div class="col-12 px-8 py-8">
        <h1 class="display-4 fw-bold">
          Are you sure you want to deactivate your account?
        </h1>
        <p class="mb-7">
          Deactivating your account will temporarily suspend access to all associated services for a designated grace period. If the account remains inactive for 30 days, all related data will be permanently deleted from our servers and cannot be restored.
            <br><br>
          Signing in before the grace period expires will automatically reactivate your account.
            <br><br>
          If you have changed your mind and want to keep using our services, go back to <a href="../dashboard/">Dashboard</a>.
            <br><br>
          Your account will be deleted on: <span class="text-primary fw-bold"><?php echo parseDeactivationTimestamp(timestamp: getCurrentTimestamp()) ?? null; ?> </span>
        </p>
        
        <form method="POST" action="./">
          <input type="hidden"
                  name="csrf_token"
                  value="<?php echo htmlspecialchars(string: generateCsrfToken()); ?>">
          <div class="d-flex align-items-start gap-3 mb-4">
            <button class="btn btn-danger rounded-pill col-auto"
                    name="deactivateUserBtn"
                    type="submit">
              Deactivate your account
            </button>
          </div>
        </form>
      </div>
  </div>
  </div>
</section>  

<?php require_once __DIR__ . '/../components/accounts/footer.php'; ?>
