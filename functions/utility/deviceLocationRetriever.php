<?php
  use donatj\UserAgent\UserAgentParser;

  // Pass your trusted proxy IPs or Cloudflare IPs to this function
  function getUserLoginEnvironment(array $trustedProxies = []): array {
    $userAgent  = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
    $remoteAddr = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';

    // Default to the actual socket connection IP (cannot be spoofed)
    $ipAddress = $remoteAddr;

    // Only parse forwarded headers if the request came from a trusted proxy server
    if (in_array(needle: $remoteAddr, haystack: $trustedProxies, strict: true)) {
      if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
        $ipAddress = $_SERVER['HTTP_CF_CONNECTING_IP'];
      } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ipAddress = trim(string: explode(separator: ',', string: $_SERVER['HTTP_X_FORWARDED_FOR'])[0]);
      }
    }

    $parser = new UserAgentParser();
    $ua     = $parser->parse(u_agent: $userAgent);

    $browserRaw  = $ua->browser() ?? 'Unknown';
    $platformRaw = $ua->platform() ?? 'Unknown';

    $browser = match (true) {
      stripos(haystack: $browserRaw, needle: 'Chrome') !== false  => 'Google Chrome',
      stripos(haystack: $browserRaw, needle: 'Firefox') !== false => 'Mozilla Firefox',
      stripos(haystack: $browserRaw, needle: 'Edg') !== false,
        stripos(haystack: $browserRaw, needle: 'Edge') !== false    => 'Microsoft Edge',
      stripos(haystack: $browserRaw, needle: 'Safari') !== false  => 'Apple Safari',
      stripos(haystack: $browserRaw, needle: 'OPR') !== false     => 'Opera',
      default                                   => $browserRaw
    };

    $uaLower       = strtolower(string: $userAgent);
    $platformLower = strtolower(string: $platformRaw);

    $platform = match (true) {
      str_contains(haystack: $platformLower, needle: 'win')        => 'Windows',
      str_contains(haystack: $platformLower, needle: 'mac')        => 'macOS',
      str_contains(haystack: $platformLower, needle: 'linux')      => 'Linux',
      str_contains(haystack: $uaLower, needle: 'android')          => 'Android',
      str_contains(haystack: $uaLower, needle: 'iphone'),
      str_contains(haystack: $uaLower, needle: 'ipad')             => 'iOS',
      default                                    => 'Unknown'
    };

    $deviceType = match (true) {
      preg_match(pattern: '/tablet|ipad/i', subject: $userAgent)        => 'Tablet',
      preg_match(pattern: '/mobile|iphone|android/i', subject: $userAgent) => 'Mobile',
      default                                          => 'Desktop'
    };

    return [
      'ip_address'      => $ipAddress,
      'browser'         => $browser,
      'browser_version' => $ua->browserVersion() ?? 'Unknown',
      'platform'        => $platform,
      'device_type'     => $deviceType,
      'user_agent'      => $userAgent
    ];
  }