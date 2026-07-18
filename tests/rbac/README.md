# RBAC regression suite

This is a dependency-free integration suite for protected routes and sensitive POST actions. It makes actual HTTP requests, signs in one account for each role, and verifies:

- every listed protected route redirects an unauthenticated visitor to login;
- students, faculty, and administrators receive an in-page response only where their role is allowed;
- forbidden authenticated roles receive a redirect rather than page content;
- each listed state-changing POST action rejects an invalid CSRF token before processing the request.

## Safety first

Run this only against a local or staging database with disposable accounts. Login/session records, rate-limit entries, notification/email queue records, and test-session records can change during a run.

The application deliberately increments a student's malpractice counter when that student requests a forbidden route. Those student-denial checks are skipped by default. Use a disposable student account and explicitly opt in only when that side effect is acceptable.

The runner refuses a non-loopback URL unless `--allow-remote` is supplied.

## Setup

1. Copy [`.env.example`](.env.example) to `.env`.
2. Set the base URL and credentials for fully activated, password-initialized test accounts.
3. Put the application in `DEPLOYED_MODE` for the test database.
4. Start a local server from the repository root:

   ```powershell
   php -S 127.0.0.1:8080 -t .
   ```

5. In a second terminal, run:

   ```powershell
   php tests/rbac/run.php
   ```

To run only unauthenticated checks:

```powershell
php tests/rbac/run.php --guest-only
```

To include punitive student-denial checks with a disposable account:

```powershell
php tests/rbac/run.php --include-punitive-student-denials
```

For a separate staging domain, use both an explicit base URL and the remote safety override:

```powershell
$env:RBAC_TEST_BASE_URL = 'https://staging.example.test'
php tests/rbac/run.php --allow-remote
```

Never use production accounts or commit `.env`.
