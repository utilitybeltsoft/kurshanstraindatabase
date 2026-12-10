<?php

if (PHP_SAPI !== 'cli') {
  http_response_code(403);
  exit();
}

require_once(__DIR__ . '/../classes/classes_database.php');

if (AppSettings::instanceKey() !== 'peri') {
  fwrite(STDERR, "This migration must be run on the Peri instance.\n");
  exit(1);
}

$database = new Peri_Database();
$statement = $database->sqlPrepare(
  "CREATE TABLE IF NOT EXISTS login_rate_limit (
    bucket_type ENUM('ip', 'account') NOT NULL,
    bucket_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    failures JSON NOT NULL,
    expires_at BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (bucket_type, bucket_key),
    KEY login_rate_limit_expiry (expires_at)
  ) ENGINE=InnoDB"
);
$statement->execute();
echo "Peri login rate limit table is ready.\n";
