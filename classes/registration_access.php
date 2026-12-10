<?php

require_once(__DIR__ . '/classes_app_settings.php');

function registrationAddressAllowed(string $address): bool {
  $packed = inet_pton($address);
  if ($packed === false) {
    return false;
  }

  // Some servers represent an IPv4 connection as an IPv4-mapped IPv6 address.
  if (strlen($packed) === 16 && substr($packed, 0, 12) === str_repeat("\0", 10) . "\xff\xff") {
    $packed = substr($packed, 12);
  }

  $network = inet_pton('47.19.177.128');
  // A /25 matches the first three octets and the high bit of the fourth.
  return strlen($packed) === 4
    && substr($packed, 0, 3) === substr($network, 0, 3)
    && (ord($packed[3]) & 0x80) === ord($network[3]);
}

function requireLocalRegistrationAccess(): void {
  header('Cache-Control: no-store');
  if (AppSettings::instanceKey() !== 'peri') {
    http_response_code(403);
    exit('Local registration is unavailable on this instance. Use the login page to sign in.');
  }

  if (!registrationAddressAllowed($_SERVER['REMOTE_ADDR'] ?? '')) {
    http_response_code(403);
    exit('Registration is available only from the lab network.');
  }
}
