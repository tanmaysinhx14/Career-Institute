<?php // Bootstrapper + Page Worker Integration
  require __DIR__ . '/../bootstrap.php';

  $bootstrapData = bootstrapAccounts(
    options: [
      'require_login' => true,
      'required_roles' => ['student', 'faculty', 'admin']
    ]
  );

  extract(array: $bootstrapData);
?>

<?php // Backend for Logout
  $roleMap = !is_null(value: $currentUserRole) ? getRoleDatabaseMap(userRole: $currentUserRole) : null;
  $activeSessionID = $_SESSION['sessionID'] ?? null;

  if (!is_null(value: $roleMap) && !is_null(value: $activeSessionID)) {
    $deviceRecord = fetchUserRecord(db1: $db1, tname: $currentUserRole.'_devicedetails', cname: $roleMap['device_session_column'], cvalue: $activeSessionID, db2: $db2);

    $rememberMeEnabled = checkForEquality(value1: (int) ($deviceRecord[$roleMap['remember_me_column']] ?? 0), value2: 1, equalityType: 'strict');
  }
  else $rememberMeEnabled = false;

  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfTokenValue = isset($_POST['csrf_token']) ? normalizeInput(value: $_POST['csrf_token']) : null;

    if (validateCSRFToken(token: $csrfTokenValue)) {
      unsetCsrfToken(token: $csrfTokenValue);

      if (isset($_POST['logoutUser']) || isset($_POST['clearRememberMe'])) {

        if (isset($_POST['clearRememberMe'])) {
          if (!is_null(value: $currentUserRole) && !is_null(value: $activeSessionID)) {
            removeRememberMeDevice(db1: $db1, db2: $db2, role: $currentUserRole, usercode: $_SESSION['usercode'], sessionID: $activeSessionID);
            setToast(message: 'Saved login details cleared successfully.', type: 'success');
          }
          else {
            destroyCookie(cookieName: 'rememberMe');
          }
        }

        if (!is_null(value: $currentUserRole) && !is_null(value: $activeSessionID)) {
          clearAuthenticationSession(destroySession: true);
        }

        redirectTo(url: '../login/');
      }
    }
    else setToast(message: 'Page reload activity detected. Please try again.', type: 'danger');
    redirectTo(url: './');
  }

  $csrfTokenValue = generateCsrfToken();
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
          <?php echo escapeOutput(value: ucfirst(string: (string) $currentUserRole)); ?> Account
        </span>
          <h1 class="display-4 fw-bold">
          Sign out from this session?
        </h1>
        <p class="mb-5 text-body-secondary">
          You are signed in as <span class="fw-semibold"><?php echo escapeOutput(value: $_SESSION['email'] ?? ''); ?></span>.
        </p>

        <p class="mb-7 text-body-secondary">
          <?php if ($rememberMeEnabled): ?>
            Always <span class="fw-semibold">Logout</span> to keep your account safe from unauthorized access.
          <?php else: ?>
            <span class="fw-semibold">Logging out by Clearing Saved Details</span> will remove the current saved session from this device. The next login will require you to enter your credentials manually.
          <?php endif; ?>
        </p>

        <form method="POST" action="./">
          <input type="hidden" name="csrf_token" value="<?= escapeOutput(value: $csrfTokenValue); ?>">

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