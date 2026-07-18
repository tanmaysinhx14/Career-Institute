# Career Institute

Career Institute is a small PHP/MySQL role-based academic-management application. 
It has student, faculty, and administrator areas, a PDO-backed MySQL data layer, PHP sessions, PHPMailer-based SMTP delivery, and scheduled cron jobs.

## Deployment model and private configuration

This repository is intentionally connected to Hostinger's Git deployment. 
A push to the configured private Git repository deploys the application to the hosting account.

`credentials.env` is intentionally versioned because the Hostinger deployment pulls the complete working application directly from this private repository. 
It contains environment-specific database, SMTP, and application-secret values needed by `bootstrap.php` during deployment.

This is a deployment constraint, **not** a claim that the file is safe to expose publicly. 
Reviewers and maintainers must keep all of the following controls in place:

- The repository must remain private, with access restricted to trusted maintainers and the Hostinger Git integration only.
- Never paste `credentials.env` values into issues, pull requests, screenshots, logs, documentation, or chat.
- The live web server must deny direct browser access to `credentials.env`; the root `.htaccess` contains this rule.
- Do not fork, mirror, or make this repository public while `credentials.env` is tracked.
- Rotate all credentials immediately if repository access, a deployment token, a backup, or a database dump is exposed.
- Keep database accounts least-privileged: the web application's database account must not have server-administration or unrelated-database privileges.

`tempCredentials.env` is a local-only helper and remains ignored by Git. 
Database dumps in `archives/` are deployment/reference artifacts and are blocked from browser access by `.htaccess`; handle them as confidential personal-data backups. These are updated every few days; for keeping codebase reviewers updated with the changing database-schema.

> Future improvement suggestion from `Codex`: move production secrets to Hostinger-managed environment variables or a file outside the web root when the hosting workflow supports it. At that point, remove `credentials.env` and database dumps from Git and purge their Git history.

> Actual situation: Files outside the web-root are not accessible via the web server. This makes the `credentials.env` stay inside the web-root alongside the `bootstrap.php`.

## Hostinger PHP configuration baseline

These values were chosen for the current project scope. 
They are intentionally conservative for a small PHP application and should be configured in Hostinger's PHP Configuration panel for the production domain.

### Required PHP extensions

Enable the following:

- `pdo`
- `nd_pdo_mysql` (PDO MySQL driver)
- `mbstring`
- `openssl` (may be enabled by Hostinger outside the extension checklist)
- `intl` (recommended for email address/IDN handling in PHPMailer)
- `dom` and the standard XML support, if available
- `opcache`

`mysqlnd` is normally enabled alongside the MySQL drivers. 
The application does not require `mysqli`, SQLite, Redis, SOAP, IMAP, ImageMagick, GD, GMP, XML-RPC, APCu, or Xdebug. 
Disable those optional extensions unless a future, reviewed feature explicitly requires one. 
In particular, disable `xdebug` in production.

### Boolean options

| Setting                   | Production value | Reason                                                                                          |
| ---                       | ---              | ---                                                                                             |
| `allow_url_fopen`         | Off              | The application has no remote-URL file reads.                                                   |
| `expose_php`              | Off              | Avoids revealing the PHP version in response headers.                                           |
| `display_errors`          | Off              | Prevents PHP warnings and paths from reaching visitors.                                         |
| `log_errors`              | On               | Keeps production failures available to administrators. Ensure the log is not web-readable.      |
| `file_uploads`            | Off              | There is no current upload feature. Enable only when an upload feature is implemented securely. |
| `session.use_strict_mode` | On               | Rejects uninitialized session IDs.                                                              |
| `session.cookie_secure`   | On               | The live site must be HTTPS-only.                                                               |
| `session.cookie_httponly` | On               | Prevents JavaScript from reading the session cookie.                                            |
| `short_open_tag`          | Off              | The codebase uses full PHP tags.                                                                |
| `zlib.output_compression` | Off              | Let the web server/CDN manage compression.                                                      |
| `opcache.enable`          | On               | Improves normal PHP request performance.                                                        |
| `opcache.enable_cli`      | Off              | Web OPcache is useful; CLI caching is unnecessary for the current cron scripts.                 |

The application also sets `HttpOnly`, `Secure` (when HTTPS), `SameSite=Lax`, and strict session mode at runtime. The Hostinger settings provide a safer server-level default.

### Limits and session settings

| Setting                   | Recommended value | Reason                                                                                                                   |
| ---                       | ---               | ---                                                                                                                      |
| `date.timezone`           | `Asia/Kolkata`    | Matches the application's intended operating timezone.                                                                   |
| `max_execution_time`      | `120`             | Enough for normal requests and retry logic without allowing long web requests.                                           |
| `max_input_time`          | `60`              | Limits slow request-body submission.                                                                                     |
| `max_input_vars`          | `1000`            | Enough for the current small-class attendance/marks forms; raise only after measuring a legitimate form that exceeds it. |
| `memory_limit`            | `256M`            | Appropriate headroom for the application; `2048M` is excessive on shared hosting.                                        |
| `post_max_size`           | `8M`              | No current uploads; prevents oversized request bodies.                                                                   |
| `upload_max_filesize`     | `8M`              | Kept aligned with `post_max_size`; irrelevant while uploads are disabled.                                                |
| `max_file_uploads`        | `1`               | Defensive default while uploads are disabled.                                                                            |
| `session.cookie_lifetime` | `0`               | Session cookie expires when the browser closes.                                                                          |
| `session.cookie_samesite` | `Lax`             | Matches the application's CSRF model and avoids cross-site cookie use.                                                   |
| `session.gc_maxlifetime`  | `3600`            | Aligns server-side session retention with the application's one-hour idle-session policy.                                |

For OPcache, retain `opcache.interned_strings_buffer=16`. For this repository, `opcache.memory_consumption=128M`, `opcache.max_accelerated_files=4000`, and `opcache.max_file_size=32M` are sufficient starting values. Do not tune these higher unless Hostinger's OPcache status shows actual pressure.

Leave `open_basedir` unset unless Hostinger provides the exact allowed paths. The application uses PHP's temporary directory for its email-queue lock; an incorrect `open_basedir` restriction can break queue processing. If it is configured later, include the deployed application path, PHP temporary directory, and PHP session directory.

### Disabled functions

Keep Hostinger's existing disabled functions, including `system`, `exec`, `shell_exec`, `passthru`, `popen`, `dl`, and `symlink`. 
`popen` and `proc_open` are distinct PHP functions. **Do not disable `proc_open` while the current `cronJobs/dispatcher.php` implementation is in use**: it launches child cron scripts through that function. 
Do not disable ordinary PHP filesystem functions globally because the cron email queue uses `fopen()` to create a lock file.

> Future hardening: refactor the dispatcher so each job is a callable function rather than a spawned PHP process. That removes the production dependency on `proc_open`, which is commonly restricted on shared hosting.

# Hosting Checks Completed

- HTTPS is enabled for both development and production environments.
- Apache allows the repository's `.htaccess` rules (`AllowOverride` support).
- Hostinger Cron Jobs are configured separately from web requests using `.htaccess`. `.htaccess` directly blocks access to the contents inside the `cronJobs` directory along with few more configured directories.

## RBAC regression tests

The dependency-free HTTP regression suite in [`tests/rbac/`](tests/rbac/README.md) checks each protected route as a guest, student, faculty member, and administrator. It also sends an invalid CSRF token to every listed sensitive POST action to verify that the action is rejected before it can mutate data.

Run it only against a local or staging database using disposable accounts:

```powershell
php -S 127.0.0.1:8080 -t .
composer test:rbac
```

Copy `tests/rbac/.env.example` to `tests/rbac/.env` and fill in dedicated account credentials first. The runner refuses remote URLs by default and skips punitive forbidden-route requests for students unless explicitly enabled.

## Review checklist

Before merging a change that affects authentication, roles, sessions, deployment, or configuration:

1. Test the action as an unauthenticated visitor, student, faculty member, and administrator where relevant.
2. Confirm every state-changing form validates a CSRF token server-side.
3. Confirm secrets and personal data do not appear in logs, error messages, screenshots, or generated assets.
4. Confirm any new filesystem or upload feature has explicit authorization, type/size validation, and storage outside the web root.
5. Re-check Hostinger settings if a new dependency requires a PHP extension or a higher request limit.
