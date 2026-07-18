<?php

declare(strict_types=1);

/*
 * Dependency-free RBAC integration regression runner.
 *
 * It makes real HTTP requests and signs in dedicated test accounts. Keep the
 * test database separate from production because login/session records change.
 */

final class RbacTestFailure extends RuntimeException {}

final class HttpResponse {
  /** @param array<string, list<string>> $headers */
  public function __construct(
    public readonly int $status,
    public readonly array $headers,
    public readonly string $body,
  ) {}

  public function location(): ?string {
    return $this->headers['location'][0] ?? null;
  }
}

final class HttpClient {
  /** @var array<string, string> */
  private array $cookies = [];

  public function __construct(private readonly string $baseUrl) {}

  /** @param array<string, string> $form */
  public function request(string $method, string $path, array $form = []): HttpResponse {
    $url = rtrim($this->baseUrl, '/') . '/' . ltrim($path, '/');
    $parts = parse_url($url);
    if (!is_array($parts) || !isset($parts['scheme'], $parts['host'])) {
      throw new RbacTestFailure("Invalid test URL: $url");
    }

    $scheme = strtolower((string) $parts['scheme']);
    if (!in_array($scheme, ['http', 'https'], true)) {
      throw new RbacTestFailure("Only HTTP(S) URLs are supported: $url");
    }

    $host = (string) $parts['host'];
    $port = (int) ($parts['port'] ?? ($scheme === 'https' ? 443 : 80));
    $requestTarget = ($parts['path'] ?? '/') . (isset($parts['query']) ? '?' . $parts['query'] : '');
    $body = strtoupper($method) === 'POST' ? http_build_query($form, encoding_type: PHP_QUERY_RFC3986) : '';
    $hostHeader = $host . (($port !== 80 && $port !== 443) ? ':' . $port : '');
    $headers = [
      strtoupper($method) . " $requestTarget HTTP/1.1",
      "Host: $hostHeader",
      'User-Agent: Career-Institute-RBAC-Regression/1.0',
      'Accept: text/html,application/json;q=0.9,*/*;q=0.1',
      'Connection: close',
    ];

    if ($this->cookies !== []) {
      $pairs = [];
      foreach ($this->cookies as $name => $value) {
        $pairs[] = "$name=$value";
      }
      $headers[] = 'Cookie: ' . implode('; ', $pairs);
    }

    if ($body !== '') {
      $headers[] = 'Content-Type: application/x-www-form-urlencoded';
      $headers[] = 'Content-Length: ' . strlen($body);
    }

    $context = stream_context_create([
      'ssl' => [
        'verify_peer' => true,
        'verify_peer_name' => true,
        'SNI_enabled' => true,
      ],
    ]);
    $transport = ($scheme === 'https' ? 'ssl' : 'tcp') . "://$host:$port";
    $socket = @stream_socket_client($transport, $errorCode, $errorMessage, 20, STREAM_CLIENT_CONNECT, $context);
    if (!is_resource($socket)) {
      throw new RbacTestFailure("Unable to connect to $url: [$errorCode] $errorMessage");
    }

    stream_set_timeout($socket, 30);
    fwrite($socket, implode("\r\n", $headers) . "\r\n\r\n" . $body);
    $raw = stream_get_contents($socket);
    fclose($socket);

    if (!is_string($raw) || $raw === '') {
      throw new RbacTestFailure("No HTTP response returned by $url");
    }

    return $this->parseResponse($raw, $url);
  }

  private function parseResponse(string $raw, string $url): HttpResponse {
    // Discard interim 100 Continue responses if a server emits one.
    while (str_starts_with($raw, 'HTTP/') && preg_match('/^HTTP\/[^\r\n]+\s+100\b.*?\r\n\r\n/s', $raw, $match) === 1) {
      $raw = substr($raw, strlen($match[0]));
    }

    $separator = strpos($raw, "\r\n\r\n");
    if ($separator === false) {
      throw new RbacTestFailure("Malformed HTTP response from $url");
    }

    $rawHeaders = substr($raw, 0, $separator);
    $body = substr($raw, $separator + 4);
    $lines = explode("\r\n", $rawHeaders);
    $statusLine = array_shift($lines) ?: '';
    if (preg_match('/^HTTP\/\S+\s+(\d{3})\b/', $statusLine, $match) !== 1) {
      throw new RbacTestFailure("Invalid HTTP status from $url: $statusLine");
    }

    $headers = [];
    foreach ($lines as $line) {
      $position = strpos($line, ':');
      if ($position === false) {
        continue;
      }
      $name = strtolower(trim(substr($line, 0, $position)));
      $value = trim(substr($line, $position + 1));
      $headers[$name][] = $value;
      if ($name === 'set-cookie') {
        $this->storeCookie($value);
      }
    }

    if (in_array('chunked', $headers['transfer-encoding'] ?? [], true)) {
      $body = $this->decodeChunkedBody($body);
    }

    return new HttpResponse((int) $match[1], $headers, $body);
  }

  private function storeCookie(string $header): void {
    $pair = explode(';', $header, 2)[0] ?? '';
    $separator = strpos($pair, '=');
    if ($separator === false) {
      return;
    }
    $name = trim(substr($pair, 0, $separator));
    $value = trim(substr($pair, $separator + 1));
    if ($name !== '') {
      $this->cookies[$name] = $value;
    }
  }

  private function decodeChunkedBody(string $body): string {
    $decoded = '';
    $offset = 0;
    while (($lineEnd = strpos($body, "\r\n", $offset)) !== false) {
      $lengthLine = trim(substr($body, $offset, $lineEnd - $offset));
      $length = hexdec(explode(';', $lengthLine, 2)[0]);
      $offset = $lineEnd + 2;
      if ($length === 0) {
        break;
      }
      $decoded .= substr($body, $offset, $length);
      $offset += $length + 2;
    }
    return $decoded;
  }
}

final class RbacReporter {
  private int $passed = 0;
  private int $failed = 0;
  private int $skipped = 0;

  public function pass(string $label): void {
    $this->passed++;
    echo "PASS  $label\n";
  }

  public function fail(string $label, string $detail): void {
    $this->failed++;
    echo "FAIL  $label\n      $detail\n";
  }

  public function skip(string $label, string $detail): void {
    $this->skipped++;
    echo "SKIP  $label\n      $detail\n";
  }

  public function hasFailures(): bool {
    return $this->failed > 0;
  }

  public function summary(): void {
    echo "\nRBAC regression summary: {$this->passed} passed, {$this->failed} failed, {$this->skipped} skipped.\n";
  }
}

/** @return array<string, string> */
function loadTestEnvironment(string $path): array {
  $values = [];
  if (!is_file($path)) {
    return $values;
  }

  foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
    $line = trim($line);
    if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
      continue;
    }
    [$key, $value] = explode('=', $line, 2);
    $key = trim($key);
    if ($key !== '' && getenv($key) === false) {
      putenv($key . '=' . trim($value));
    }
  }
  return $values;
}

function env(string $name, string $default = ''): string {
  $value = getenv($name);
  return is_string($value) && $value !== '' ? $value : $default;
}

function isRedirect(HttpResponse $response): bool {
  return $response->status >= 300 && $response->status < 400 && $response->location() !== null;
}

function assertGuestIsRedirected(RbacReporter $reporter, string $label, HttpResponse $response): void {
  $location = $response->location() ?? '';
  if (isRedirect($response) && str_contains(strtolower($location), 'login')) {
    $reporter->pass($label);
    return;
  }
  $reporter->fail($label, "Expected a login redirect; received HTTP {$response->status}" . ($location !== '' ? " to $location" : '.'));
}

function assertRoleIsAllowed(RbacReporter $reporter, string $label, HttpResponse $response): void {
  if ($response->status >= 200 && $response->status < 300) {
    $reporter->pass($label);
    return;
  }
  $location = $response->location();
  $reporter->fail($label, "Expected an in-page response; received HTTP {$response->status}" . ($location ? " to $location" : '.'));
}

function assertRoleIsDenied(RbacReporter $reporter, string $label, HttpResponse $response): void {
  if (isRedirect($response) && !str_contains(strtolower((string) $response->location()), 'login')) {
    $reporter->pass($label);
    return;
  }
  $location = $response->location();
  $reporter->fail($label, "Expected an authenticated-role denial redirect; received HTTP {$response->status}" . ($location ? " to $location" : '.'));
}

/** @param array{email:string,password:string} $credentials */
function loginAs(string $role, array $credentials, string $baseUrl): HttpClient {
  $client = new HttpClient($baseUrl);
  $page = $client->request('GET', '/login/');
  if ($page->status < 200 || $page->status >= 300) {
    throw new RbacTestFailure("$role login page returned HTTP {$page->status}");
  }
  if (preg_match('/name=["\']csrf_token["\']\s+value=["\']([^"\']+)["\']/', $page->body, $match) !== 1) {
    throw new RbacTestFailure("Could not find a CSRF token on the $role login page. Ensure the app is in deployed mode.");
  }

  $client->request('POST', '/login/', [
    'loginUserBtn' => '1',
    'email' => $credentials['email'],
    'password' => $credentials['password'],
    'chosen_userRole' => $role,
    'optForRememberMe' => 'off',
    'csrf_token' => html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'),
  ]);

  $dashboard = $client->request('GET', '/dashboard/');
  if ($dashboard->status < 200 || $dashboard->status >= 300) {
    $location = $dashboard->location();
    throw new RbacTestFailure("$role login did not establish a dashboard session (HTTP {$dashboard->status}" . ($location ? ", $location" : '') . ').');
  }

  return $client;
}

function isLoopbackUrl(string $baseUrl): bool {
  $host = parse_url($baseUrl, PHP_URL_HOST);
  return in_array($host, ['127.0.0.1', 'localhost', '::1'], true);
}

function hasCliFlag(string $flag): bool {
  global $argv;
  return in_array($flag, $argv, true);
}

function printUsage(): void {
  echo <<<TXT
Usage:
  php tests/rbac/run.php [--guest-only] [--allow-remote] [--include-punitive-student-denials]

Environment:
  RBAC_TEST_BASE_URL
  RBAC_TEST_STUDENT_EMAIL / RBAC_TEST_STUDENT_PASSWORD
  RBAC_TEST_FACULTY_EMAIL / RBAC_TEST_FACULTY_PASSWORD
  RBAC_TEST_ADMIN_EMAIL / RBAC_TEST_ADMIN_PASSWORD

TXT;
}

$root = dirname(__DIR__, 2);
loadTestEnvironment(__DIR__ . DIRECTORY_SEPARATOR . '.env');
$manifest = require __DIR__ . DIRECTORY_SEPARATOR . 'routes.php';
$reporter = new RbacReporter();

if (hasCliFlag('--help') || hasCliFlag('-h')) {
  printUsage();
  exit(0);
}

$baseUrl = env('RBAC_TEST_BASE_URL', 'http://127.0.0.1:8080');
if (!isLoopbackUrl($baseUrl) && !hasCliFlag('--allow-remote')) {
  fwrite(STDERR, "Refusing to run against non-loopback URL $baseUrl. Use --allow-remote only with a disposable staging environment.\n");
  exit(2);
}

foreach ($manifest['routes'] as $route) {
  $sourcePath = $root . str_replace('/', DIRECTORY_SEPARATOR, $route['path']);
  $sourcePath = explode('?', $sourcePath, 2)[0];
  if (!is_file(rtrim($sourcePath, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'index.php') && !is_file($sourcePath)) {
    $reporter->fail('Manifest source: ' . $route['name'], "No matching source file for {$route['path']}");
  }
}

$guest = new HttpClient($baseUrl);
foreach ($manifest['routes'] as $route) {
  try {
    assertGuestIsRedirected($reporter, "guest denied: {$route['name']}", $guest->request('GET', $route['path']));
  }
  catch (Throwable $exception) {
    $reporter->fail("guest denied: {$route['name']}", $exception->getMessage());
  }
}

if (hasCliFlag('--guest-only')) {
  $reporter->summary();
  exit($reporter->hasFailures() ? 1 : 0);
}

$credentials = [];
foreach ($manifest['roles'] as $role) {
  $prefix = 'RBAC_TEST_' . strtoupper($role);
  $email = env($prefix . '_EMAIL');
  $password = env($prefix . '_PASSWORD');
  if ($email === '' || $password === '') {
    fwrite(STDERR, "Missing $prefix credentials. Copy tests/rbac/.env.example to tests/rbac/.env and use dedicated test accounts.\n");
    exit(2);
  }
  $credentials[$role] = ['email' => $email, 'password' => $password];
}

$clients = [];
foreach ($credentials as $role => $roleCredentials) {
  try {
    $clients[$role] = loginAs($role, $roleCredentials, $baseUrl);
    $reporter->pass("$role authentication");
  }
  catch (Throwable $exception) {
    $reporter->fail("$role authentication", $exception->getMessage());
  }
}

$includePunitiveStudentDenials = hasCliFlag('--include-punitive-student-denials')
  || env('RBAC_TEST_ALLOW_PUNITIVE_STUDENT_DENIALS') === '1';

foreach ($manifest['routes'] as $route) {
  if (isset($route['special_state'])) {
    $reporter->skip("role matrix: {$route['name']}", $route['special_state']);
    continue;
  }

  foreach ($manifest['roles'] as $role) {
    if (!isset($clients[$role])) {
      $reporter->skip("$role route: {$route['name']}", 'Authentication for this test role failed.');
      continue;
    }
    if ($role === 'student' && !in_array($role, $route['roles'], true) && !$includePunitiveStudentDenials) {
      $reporter->skip("student denied: {$route['name']}", 'Skipped because this application intentionally increments the student malpractice counter. Use a disposable account and --include-punitive-student-denials to run it.');
      continue;
    }
    try {
      $response = $clients[$role]->request('GET', $route['path']);
      $label = "$role " . (in_array($role, $route['roles'], true) ? 'allowed' : 'denied') . ": {$route['name']}";
      if (in_array($role, $route['roles'], true)) {
        assertRoleIsAllowed($reporter, $label, $response);
      }
      else {
        assertRoleIsDenied($reporter, $label, $response);
      }
    }
    catch (Throwable $exception) {
      $reporter->fail("$role route: {$route['name']}", $exception->getMessage());
    }
  }
}

foreach ($manifest['routes'] as $route) {
  foreach ($route['actions'] ?? [] as $action) {
    $role = $action['role'];
    if (!isset($clients[$role])) {
      $reporter->skip("CSRF rejects {$action['field']} ({$route['name']})", 'Authentication for the required role failed.');
      continue;
    }
    try {
      $response = $clients[$role]->request('POST', $route['path'], [
        $action['field'] => '1',
        'csrf_token' => 'rbac-regression-invalid-token',
      ]);
      $hasCsrfRejection = stripos($response->body, 'page reload') !== false;
      if ($response->status >= 200 && $response->status < 300 && $hasCsrfRejection) {
        $reporter->pass("CSRF rejects {$action['field']} ({$route['name']})");
      }
      else {
        $reporter->fail(
          "CSRF rejects {$action['field']} ({$route['name']})",
          "Expected an in-page CSRF rejection; received HTTP {$response->status}" . ($response->location() ? ' to ' . $response->location() : '.')
        );
      }
    }
    catch (Throwable $exception) {
      $reporter->fail("CSRF rejects {$action['field']} ({$route['name']})", $exception->getMessage());
    }
  }
}

$reporter->summary();
exit($reporter->hasFailures() ? 1 : 0);
