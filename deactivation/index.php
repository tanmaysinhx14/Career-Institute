<?php
  require __DIR__ . '/../bootstrap.php';

  $bootstrapData = bootstrapAccounts(options: [
    'require_login' => true,
    'required_roles' => ['student']
  ]);

  extract(array: $bootstrapData);
?>

<?php // Logic for Deactivation
  function queueDeactivationAttemptNotification(PDO $db2, string $role, array $userRecord): void {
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
      if (!queueNewDeactivationAttemptEmail(db: $db2, userCode: $userCode, email: $email)) {
        logAppError(db: $db2, usercode: $userCode, url: getCurrentURL(), type: 'MAIL_QUEUE', desc: 'Unable to queue new deactivation attempt email.');
      }
    }
    catch (Throwable $ex) {
      logAppError(db: $db2, usercode: $userCode, url: getCurrentURL(), type: 'MAIL_QUEUE', desc: 'Error occurred while queueing new deactivation attempt email: ' . substr(string: $ex->getMessage(), offset: 0, length: 170));
    }
  }

  if (isset($_POST['deactivateUserBtn'])) {
    $csrfToken = escapeOutput(value: $_POST['csrf_token'] ?? null) ?? null;

    $roleMap = $currentUserRole !== null ? getRoleDatabaseMap(role: $currentUserRole) : null;
    $activeSessionID = $roleMap !== null ? ($userRecord[$roleMap['current_session_column']] ?? ($_SESSION['session_ID'] ?? null)) : ($_SESSION['session_ID'] ?? null);

    if(validateCsrfToken(token: $csrfToken)) {
      unsetCsrfToken();

      $currentAttemptForDeactivatingUser = 0;
      $maxAttemptsForDeactivatingUser = 3;

      while ($currentAttemptForDeactivatingUser < $maxAttemptsForDeactivatingUser) {
        try {
          $db1->beginTransaction();

          $STMT_setActivationStatus = "UPDATE student_configurations
                                      SET student_account_activation_status = :student_account_activation_status
                                      WHERE student_usercode = :student_usercode
                                      LIMIT 1";
          $setActivationStatus = $db1->prepare(query: $STMT_setActivationStatus);
          $setActivationStatus->bindValue(param: ':student_account_activation_status', value: 0, type: PDO::PARAM_INT);
          $setActivationStatus->bindValue(param: ':student_usercode', value: $_SESSION['usercode']);
          $setActivationStatus->execute();

          
          $STMT_updateDeactivationTimestamp = "UPDATE student_timestamps
                                              SET student_account_deactivation_timestamp = :student_account_deactivation_timestamp
                                              WHERE student_usercode = :student_usercode
                                              LIMIT 1";
          $updateDeactivationTimestamp = $db1->prepare(query: $STMT_updateDeactivationTimestamp);
          $updateDeactivationTimestamp->bindValue(param: ':student_account_deactivation_timestamp', value: getCurrentTimestamp());
          $updateDeactivationTimestamp->bindValue(param: ':student_usercode', value: $_SESSION['usercode']);
          $updateDeactivationTimestamp->execute();



          if($db1->commit()) {
            queueDeactivationAttemptNotification(db2: $db2, role: getUserRoleUsingUsercode(usercode: $_SESSION['usercode']), userRecord: $userRecord);
            deleteRememberMeData(db1: $db1, db2: $db2, role: getUserRoleUsingUsercode(usercode: $_SESSION['usercode']), userCode: $_SESSION['usercode'], sessionID: $activeSessionID);
            clearAuthenticationSession(destroySession: true);
            redirectTo(url: '../login/', timeout: 3);
          }
        }
        catch (PDOException $ex) {
          if($db1->inTransaction()) $db1->rollBack();

          if(!isRetryablePdoException(ex: $ex)) {
            setToast(message: 'Error occurred while Deactivating User. Contact Admin.', type: 'danger');

            logAppError(db: $db2, usercode: $_SESSION['usercode'], url: getCurrentURL(), type: 'DATABASE', desc: 'Error occurred while Deactivating User: ' . $ex->getMessage());

            break;
          }

          $currentAttemptForDeactivatingUser++;
          sleep(seconds: 5);
        }
      }
      if($currentAttemptForDeactivatingUser >= $maxAttemptsForDeactivatingUser) {
        setToast(message: 'Error occurred while Deactivating User. Contact Admin.', type: 'danger');
      }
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