<?php

require_once(__DIR__ . '/classes_database.php');

final class LoginRateLimiter extends Peri_Database {
  private const WINDOW_SECONDS = 15 * 60;
  private const ACCOUNT_LIMIT = 10;
  private const IP_LIMIT = 50;

  /** @return array{authenticated: bool, retryAfter: int} */
  public function attempt(string $username, string $address, callable $authenticate): array {
    // Remove expired rows in bounded batches, outside the login transaction.
    if (random_int(1, 32) === 1) {
      $cleanup = $this->sqlPrepare('DELETE FROM login_rate_limit WHERE expires_at <= ? ORDER BY expires_at LIMIT 200');
      $cleanup->execute([time()]);
    }

    $ipKey = $this->ipKey($address);
    $this->beginTransaction();
    try {
      // Always lock the IP first. Hold both locks until a failure is recorded
      // so concurrent requests cannot exceed either limit.
      $ipFailures = $this->lockBucket('ip', $ipKey);
      $now = time();
      $retryAfter = $this->retryAfter($this->recentFailures($ipFailures, $now), self::IP_LIMIT, $now);
      $authenticated = false;

      if ($retryAfter === 0) {
        $accountKey = $this->accountKey($username);
        $accountFailures = $this->lockBucket('account', $accountKey);
        $now = time();
        $retryAfter = $this->retryAfter($this->recentFailures($accountFailures, $now), self::ACCOUNT_LIMIT, $now);

        if ($retryAfter === 0) {
          $authenticated = $authenticate();
          if ($authenticated) {
            $reset = $this->sqlPrepare("DELETE FROM login_rate_limit WHERE bucket_type = 'account' AND bucket_key = ?");
            $reset->execute([$accountKey]);
          } else {
            $now = time();
            $this->recordFailure('ip', $ipKey, $ipFailures, $now);
            $this->recordFailure('account', $accountKey, $accountFailures, $now);
          }
        }
      }

      $this->commit();
      return ['authenticated' => $authenticated, 'retryAfter' => $retryAfter];
    } catch (Throwable $exception) {
      if (self::$pdo_prop->inTransaction()) {
        $this->rollback();
      }
      throw $exception;
    }
  }

  private function accountKey(string $username): string {
    // Use the database's own name comparison, including its collation.
    $lookup = $this->sqlPrepare('SELECT author_id FROM author_table WHERE authorName_col = ?');
    $lookup->execute([$username]);
    $authorId = $lookup->fetchColumn();
    return hash('sha256', $authorId === false ? 'name:' . strtolower($username) : 'id:' . $authorId);
  }

  private function ipKey(string $address): string {
    $packed = inet_pton($address);
    if ($packed === false) {
      return hash('sha256', 'unknown address');
    }
    if (strlen($packed) === 16 && substr($packed, 0, 12) === str_repeat("\0", 10) . "\xff\xff") {
      $packed = substr($packed, 12);
    }
    return hash('sha256', $packed);
  }

  private function lockBucket(string $type, string $key): array {
    $insert = $this->sqlPrepare(
      "INSERT INTO login_rate_limit (bucket_type, bucket_key, failures, expires_at) VALUES (?, ?, '[]', ?)
       ON DUPLICATE KEY UPDATE bucket_key = bucket_key"
    );
    $insert->execute([$type, $key, time() + self::WINDOW_SECONDS]);

    $select = $this->sqlPrepare('SELECT failures FROM login_rate_limit WHERE bucket_type = ? AND bucket_key = ? FOR UPDATE');
    $select->execute([$type, $key]);
    return json_decode($select->fetchColumn(), true, 512, JSON_THROW_ON_ERROR);
  }

  private function recentFailures(array $failures, int $now): array {
    $cutoff = $now - self::WINDOW_SECONDS;
    return array_values(array_filter($failures, static fn(int $failedAt): bool => $failedAt > $cutoff));
  }

  private function retryAfter(array $failures, int $limit, int $now): int {
    return count($failures) >= $limit ? $failures[0] + self::WINDOW_SECONDS - $now : 0;
  }

  private function recordFailure(string $type, string $key, array $failures, int $now): void {
    $recent = $this->recentFailures($failures, $now);
    $recent[] = $now;
    $update = $this->sqlPrepare('UPDATE login_rate_limit SET failures = ?, expires_at = ? WHERE bucket_type = ? AND bucket_key = ?');
    $update->execute([json_encode($recent, JSON_THROW_ON_ERROR), $now + self::WINDOW_SECONDS, $type, $key]);
  }
}
