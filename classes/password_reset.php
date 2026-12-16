<?php

require_once __DIR__ . '/classes_database.php';
require_once __DIR__ . '/registration_access.php';

function requirePeriPasswordResetAccess(bool $reportAddress = false): string {
  header('Cache-Control: no-store');
  header('Referrer-Policy: no-referrer');
  $address = $_SERVER['REMOTE_ADDR'] ?? '';
  if (AppSettings::instanceKey() !== 'peri' || !registrationAddressAllowed($address)) {
    http_response_code(403);
    $message = 'Password reset is available only from the Peri lab network.';
    if ($reportAddress) {
      header('Content-Type: text/plain; charset=UTF-8');
      $observedAddress = filter_var($address, FILTER_VALIDATE_IP);
      $message .= "\nIP address seen by the server: " . ($observedAddress === false ? 'unavailable' : $observedAddress);
    }
    exit($message);
  }

  return $address;
}

final class PasswordReset extends Peri_Database {
  private const TOKEN_LIFETIME = 30 * 60;
  private const TOKEN_PREFIX = 'peri-reset:';
  private const ELIGIBLE_ACCOUNT = "isActive_col = 1 AND adminUser_col = 0 AND oidcSub_col IS NULL
    AND (CAST(authProvider_col AS BINARY) = 'local'
      OR (CAST(authProvider_col AS BINARY) = '' AND hashedPassword_col IS NOT NULL AND hashedPassword_col <> ''))";

  public function eligibleAccounts(): array {
    $query = $this->sqlPrepare(
      'SELECT author_id, authorName_col, email_col FROM author_table WHERE ' . self::ELIGIBLE_ACCOUNT . ' ORDER BY authorName_col'
    );
    $query->execute();
    return $query->fetchAll();
  }

  private function account(int $authorID): array|false {
    $query = $this->sqlPrepare(
      'SELECT hashedPassword_col, token_col FROM author_table WHERE author_id = ? AND ' . self::ELIGIBLE_ACCOUNT
    );
    $query->execute([$authorID]);
    return $query->fetch();
  }

  public function issue(int $authorID): ?string {
    $account = $this->account($authorID);
    if ($account === false) {
      return null;
    }

    $secret = bin2hex(random_bytes(32));
    $expiresAt = time() + self::TOKEN_LIFETIME;
    $digest = hash('sha256', $secret . ':' . $account['hashedPassword_col']);
    $stored = self::TOKEN_PREFIX . $expiresAt . ':' . $digest;
    $update = $this->sqlPrepare(
      "UPDATE author_table SET token_col = ?
       WHERE author_id = ? AND (CAST(hashedPassword_col AS BINARY) <=> ?)
         AND (token_col IS NULL OR token_col = '' OR token_col LIKE ?)
         AND " . self::ELIGIBLE_ACCOUNT
    );
    $update->execute([$stored, $authorID, $account['hashedPassword_col'], self::TOKEN_PREFIX . '%']);
    if ($update->rowCount() !== 1) {
      return null;
    }

    return 'https://kurshanlabdatabase.org/start/reset_password.php#' . $authorID . '.' . $secret;
  }

  public function redeem(string $token, string $password): bool {
    if (!preg_match('/\A([1-9][0-9]{0,9})\.([a-f0-9]{64})\z/', $token, $parts)) {
      return false;
    }

    $authorID = (int)$parts[1];
    $account = $this->account($authorID);
    $stored = $account['token_col'] ?? '';
    if (!str_starts_with($stored, self::TOKEN_PREFIX)) {
      return false;
    }

    [$expiresAt, $digest] = array_pad(explode(':', substr($stored, strlen(self::TOKEN_PREFIX)), 2), 2, '');
    $expected = hash('sha256', $parts[2] . ':' . $account['hashedPassword_col']);
    if (!ctype_digit($expiresAt) || (int)$expiresAt <= time() || !hash_equals($expected, $digest)) {
      return false;
    }

    // Compare the same token and password hash when writing, so concurrent
    // submissions or a newly issued link cannot reuse the token.
    $update = $this->sqlPrepare(
      'UPDATE author_table SET hashedPassword_col = ?, token_col = NULL
       WHERE author_id = ? AND CAST(token_col AS BINARY) = ?
         AND (CAST(hashedPassword_col AS BINARY) <=> ?) AND UNIX_TIMESTAMP() < ?
         AND ' . self::ELIGIBLE_ACCOUNT
    );
    $update->execute([password_hash($password, PASSWORD_DEFAULT), $authorID, $stored, $account['hashedPassword_col'], (int)$expiresAt]);
    if ($update->rowCount() !== 1) {
      return false;
    }

    error_log("Peri password reset completed for author $authorID");
    return true;
  }
}
