<?php
  require __DIR__ . '/../bootstrap.php';

  $bootstrapData = bootstrapAccounts([
    'require_login' => true,
    'required_roles' => ['student', 'faculty', 'admin']
  ]);

  extract($bootstrapData, EXTR_OVERWRITE);
?>

<?php // Backend for Logout
  $roleMap = $currentUserRole !== null ? getRoleDatabaseMap($currentUserRole) : null;
  $activeSessionID = $roleMap !== null ? ($userRecord[$roleMap['current_session_column']] ?? ($_SESSION['session_ID'] ?? null)) : ($_SESSION['session_ID'] ?? null);

  
  if (!is_null($roleMap) && !is_null($activeSessionID)) {
    $deviceRecord = fetchUserRecordByRoleAndLookup($db1, $currentUserRole, $roleMap['device_session_column'], $activeSessionID, true);

    $rememberMeEnabled = checkForEquality((int) ($deviceRecord[$roleMap['remember_me_column']] ?? 0), 1, 'strict');
  }
  else $rememberMeEnabled = false;

  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = escapeOutput($_POST['csrf_token']) ?? null;

    if(validateCsrfToken($csrfToken)) {
      unsetCsrfToken();
      
      if (isset($_POST['logoutUser'])) { // Logout the User (Save the REMEMBER ME data)
        $logoutSucceeded = true;

        if (!is_null($currentUserRole) && !is_null($activeSessionID)) {
          clearAuthenticationSession(true);
          redirectTo('../login/', 0);
        }
      }

      elseif (isset($_POST['clearRememberMe'])) { // Clear REMEMBER ME data
        if (!is_null($currentUserRole) && !is_null($activeSessionID)) {
          removeRememberMeDevice($db1, $db2, $currentUserRole, $_SESSION['usercode'], $activeSessionID);

          setToast('Saved login details cleared successfully.', 'success', 7000);
          redirectTo('./', 0);
        } 
        else {
          destroyCookie('rememberMe');
        }
      }
    } 
    else setToast('Page reload activity detected. Please try again.', 'danger', 7000);
  }
?>

<?php // Headers
  $page_title = "Logout | Career Institute";

  require_once '../components/accounts/header.php'; 

  $breadcrumb_url_1 = '../dashboard/';
  $breadcrumb_title_1 = 'Dashboard';

  $breadcrumb_url_active = './';
  $breadcrumb_title_active = 'Logout';

  require_once '../components/breadcrumb.php';
?>

<section class="flex-grow-1 justify-content-start">
  <div class="container-lg d-flex flex-column">
    <div class="row gx-0 align-items-start justify-content-start">
      <div class="col-12 col-lg-8 col-md-10 px-8 py-8">
          <span class="badge rounded-pill text-bg-primary-subtle mb-4">
            <?php echo ucfirst((string) $currentUserRole); ?> Account
          </span>
          <h1 class="display-4 fw-bold">
          Sign out from this session?
        </h1>
        <p class="mb-5 text-body-secondary">
          You are signed in as <span class="fw-semibold"><?php echo escapeOutput($_SESSION['email'] ?? ''); ?></span>.
        </p>

        <p class="mb-7 text-body-secondary">
          <?php if ($rememberMeEnabled): ?>
            <span class="fw-semibold">Logout</span> to keep your account safe from unauthorized access always.
          <?php else: ?>
            <span class="fw-semibold">Logging out by Clearing Saved Details</span> will remove the current saved session from this device. The next login will require you to enter your credentials manually.
          <?php endif; ?>
        </p>

        <form method="POST" action="./">
          <input type="hidden"
                name="csrf_token"
                value="<?php echo htmlspecialchars(generateCsrfToken()); ?>">

          <div class="d-flex flex-wrap align-items-start gap-3 mb-4">
            <button class="btn btn-danger lead py-2 px-3"
                    name="logoutUser"
                    type="submit">
              Logout only
            </button>

            <?php if (isset($_COOKIE['rememberMe'])): ?>
              <button class="btn btn-warning lead py-2 px-3"
                      name="clearRememberMe"
                      type="submit">
                Logout and Clear Saved Login Details
              </button>
            <?php endif; ?>

            <a class="btn btn-outline-primary lead py-2 px-3" href="../dashboard/">
              Back to Dashboard
            </a>
          </div>
        </form>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../components/accounts/footer.php'; ?>