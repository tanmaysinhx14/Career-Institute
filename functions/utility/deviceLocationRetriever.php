<?php
  function getUserLoginEnvironment(): array {
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';

    if (isset($_SERVER['HTTP_CF_CONNECTING_IP']) && !empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
      $ipAddress = $_SERVER['HTTP_CF_CONNECTING_IP'];
    } elseif (isset($_SERVER['HTTP_X_FORWARDED_FOR']) && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
      $ipAddress = trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0]);
    } else {
      $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
    }

    $parser = new \donatj\UserAgent\UserAgentParser();
    $ua     = $parser->parse($userAgent);

    $browserRaw  = $ua->browser() ?? 'Unknown';
    $platformRaw = $ua->platform() ?? 'Unknown';

    $browser = match (true) {
      stripos($browserRaw, 'Chrome') !== false  => 'Google Chrome',
      stripos($browserRaw, 'Firefox') !== false => 'Mozilla Firefox',
      stripos($browserRaw, 'Edg') !== false,
      stripos($browserRaw, 'Edge') !== false    => 'Microsoft Edge',
      stripos($browserRaw, 'Safari') !== false  => 'Apple Safari',
      stripos($browserRaw, 'OPR') !== false     => 'Opera',
      default                                   => $browserRaw
    };

    $uaLower       = strtolower($userAgent);
    $platformLower = strtolower($platformRaw);

    $platform = match (true) {
      str_contains($platformLower, 'win')        => 'Windows',
      str_contains($platformLower, 'mac')        => 'macOS',
      str_contains($platformLower, 'linux')      => 'Linux',
      str_contains($uaLower, 'android')          => 'Android',
      str_contains($uaLower, 'iphone'),
      str_contains($uaLower, 'ipad')             => 'iOS',
      default                                    => 'Unknown'
    };

    $deviceType = match (true) {
      preg_match('/tablet|ipad/i', $userAgent)        => 'Tablet',
      preg_match('/mobile|iphone|android/i', $userAgent) => 'Mobile',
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
?>
