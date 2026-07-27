<?php
  /** @noinspection PhpIllegalStringOffsetInspection */
  if (!function_exists(function: 'normalizeAppStatusValue')) {
    function normalizeAppStatusValue(?string $status): string {
      $normalizedStatus = strtoupper(string: trim(string: (string) $status));
      $normalizedStatus = preg_replace(pattern: '/[^A-Z0-9]+/', replacement: '_', subject: $normalizedStatus);
      $normalizedStatus = trim(string: (string) $normalizedStatus, characters: '_');

      return match ($normalizedStatus) {
        'DEPLOYED', 'DEPLOYED_MODE' => 'DEPLOYED_MODE',
        default => 'MAINTENANCE_MODE',
      };
    }
  }

  $appStatusData = retrieveAppStatus(db2: $db2 ?? null) ?? [
    'parameter' => 'app_status',
    'value' => 'MAINTENANCE_MODE',
  ];

  $appStatus = normalizeAppStatusValue(status: $appStatusData['value'] ?? null);

  $currentScriptPath = str_replace(search: '\\', replace: '/', subject: (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
  $currentScriptDirectory = str_replace(search: '\\', replace: '/', subject: dirname(path: $currentScriptPath));
  $isMaintenancePage = checkForEquality(value1: basename(path: $currentScriptDirectory), value2: 'maintenance', equalityType: 'strict');

  $isAdminBypass = !empty($_SESSION['usercode'])
    && checkLoginStatus(db1: $db1 ?? null, db2: $db2 ?? null)
    && checkForEquality(value1: $_SESSION['role'], value2: 'admin', equalityType: 'strict');

  if (checkForEquality(value1: $appStatus['value'], value2: 'MAINTENANCE_MODE', equalityType: 'strict') && !$isAdminBypass) {
    if (!$isMaintenancePage) {
      redirectTo(url: '../maintenance/');
    }

    if (!headers_sent()) {
      http_response_code(response_code: 503);
      header(header: 'Retry-After: 3600');
      header(header: 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    }
  }
  elseif ($isMaintenancePage && !$isAdminBypass) {
    redirectTo(url: '../dashboard/');
  }

