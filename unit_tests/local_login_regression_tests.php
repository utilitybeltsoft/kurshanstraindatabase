<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
  http_response_code(403);
  exit();
}

require_once __DIR__ . '/../classes/classes_database.php';

final class LocalLoginTestUser extends User {
  public function __construct(private array|false $account) {
    $this->tableName_prop = 'author_table';
    $this->actualName_prop = 'fixture-user';
  }

  public function sqlPrepare($prepareString_param) {
    if (!preg_match('/^SELECT (.+) FROM author_table WHERE authorName_col = \?$/', $prepareString_param, $matches)) {
      throw new RuntimeException('Unexpected account lookup.');
    }
    $columns = array_fill_keys(explode(',', $matches[1]), true);
    $account = $this->account === false ? false : array_intersect_key($this->account, $columns);
    return new class($account) {
      public function __construct(private array|false $account) {}

      public function execute(array $parameters): void {
        if ($parameters !== ['fixture-user']) {
          throw new RuntimeException('Unexpected account lookup parameters.');
        }
      }

      public function fetch(): array|false {
        return $this->account;
      }
    };
  }
}

$password = 'test password';
$account = [
  'author_id' => 17,
  'isActive_col' => 1,
  'authProvider_col' => 'local',
  'oidcSub_col' => null,
  'hashedPassword_col' => password_hash($password, PASSWORD_BCRYPT, ['cost' => 4]),
];
$legacy = array_replace($account, ['authProvider_col' => '']);

$cases = [
  'local account' => [$account, $password, null],
  'legacy local account' => [$legacy, $password, null],
  'legacy account with wrong password' => [$legacy, 'wrong password', 'password_mismatch'],
  'legacy account without a hash' => [array_replace($legacy, ['hashedPassword_col' => null]), $password, 'password_hash_missing'],
  'inactive legacy account' => [array_replace($legacy, ['isActive_col' => 0]), $password, 'account_inactive'],
  'blank provider with Okta link' => [array_replace($legacy, ['oidcSub_col' => 'fixture-okta-subject']), $password, 'account_uses_other_provider'],
  'explicit Okta provider' => [array_replace($account, ['authProvider_col' => 'okta']), $password, 'account_uses_other_provider'],
  'unknown provider' => [array_replace($account, ['authProvider_col' => 'other']), $password, 'account_uses_other_provider'],
  'unknown account' => [false, $password, 'username_not_found'],
];

foreach ($cases as $name => [$row, $submittedPassword, $expected]) {
  $actual = (new LocalLoginTestUser($row))->localLoginFailure($submittedPassword);
  if ($actual !== $expected) {
    throw new RuntimeException("$name failed. Expected " . var_export($expected, true) . ', got ' . var_export($actual, true));
  }
  echo "PASS $name\n";
}
