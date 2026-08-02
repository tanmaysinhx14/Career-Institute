<?php // Bootstrapper + Page Worker Integration
  require __DIR__ . '/../bootstrap.php';

  $bootstrapData = bootstrapAccounts(
    options: [
      'require_login' => true,
      'skip_malpractice_check' => true // Don't remove, Infinite redirections for restricted users
    ]
  );

  extract(array: $bootstrapData);

  if (!$isMalpracticeLocked) {
    redirectTo(url: '../dashboard/');
  }
?>

<?php // Headers 
  $page_title = "Account Blocked | Career Institute";

  require_once '../components/accounts/header.php'; 
?>

<section class="flex-grow-1 justify-content-start">
  <div class="container d-flex flex-column">
    <div class="row gx-0 align-items-center justify-content-center">
      <div class="d-flex flex-column align-items-center justify-content-center col-md-8 px-8 px-md-8 py-8 py-md-8">
        <svg fill="#ff0000" width="150px" height="150px" viewBox="-3.2 -3.2 38.40 38.40" version="1.1" xmlns="http://www.w3.org/2000/svg" stroke="#ff0000" stroke-width="0.8" style="transform: rotate(90deg)">
          <g id="SVGRepo_bgCarrier" stroke-width="0"></g>
          <g id="SVGRepo_tracerCarrier" stroke-linecap="round" stroke-linejoin="round" stroke="#CCCCCC" stroke-width="0.192"></g>
          <g id="SVGRepo_iconCarrier">
            <title>blocked</title>
            <path d="M16 29c-7.179 0-13-5.82-13-13s5.821-13 13-13c7.18 0 13 5.82 13 13s-5.82 13-13 13zM16 26c2.211 0 4.249-0.727 5.905-1.941l-13.963-13.962c-1.216 1.655-1.942 3.692-1.942 5.903 0 5.522 4.477 10 10 10zM16 6c-2.228 0-4.279 0.737-5.941 1.97l13.971 13.972c1.232-1.663 1.97-3.713 1.97-5.942 0-5.523-4.477-10-10-10z"></path>
          </g>
        </svg>

        <h1 class="mb-0 fw-bold text-center">
          Account Blocked
        </h1>

        <p class="lead mb-0 mt-6 text-center text-body-secondary">
          Your account has been blocked due to repeated unauthorized access attempts.
        </p>

      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../components/accounts/footer.php'; ?>