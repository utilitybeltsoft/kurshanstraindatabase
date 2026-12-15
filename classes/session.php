<?php
require_once(__DIR__ . '/classes_app_settings.php');
require_once(__DIR__ . '/session_cookie.php');
require_once(__DIR__ . '/csrf.php');
require_once(__DIR__ . '/html.php');

startSecureSession();
if (!isset($_SESSION['loggedin'], $_SESSION['user'])) {
  header("location: ../start/login_landing.php");
  exit();
}

// Bind Peri sessions to the password hash verified at sign-in.
if (AppSettings::instanceKey() === 'peri') {
  $version = $_SESSION['password_version'] ?? null;
  $currentHash = false;
  if (is_string($version)) {
    try {
      require_once(__DIR__ . '/classes_database.php');
      $query = (new Peri_Database())->sqlPrepare(
        'SELECT hashedPassword_col FROM author_table WHERE author_id = ? AND isActive_col = 1'
      );
      $query->execute([$_SESSION['user']]);
      $currentHash = $query->fetchColumn();
    } catch (Throwable $exception) {
      error_log('Unable to check Peri session: ' . $exception->getMessage());
      header('Cache-Control: no-store');
      http_response_code(503);
      exit('The database is temporarily unavailable. Please try again later.');
    }
  }

  if (!is_string($currentHash) || !hash_equals(hash('sha256', $currentHash), $version)) {
    $_SESSION = [];
    expireSessionCookie();
    session_destroy();
    header("location: ../start/login_landing.php");
    exit();
  }
}

function currentUserIsAdministrator(): bool {
  require_once(__DIR__ . '/classes_database.php');
  return (new User('', '', '', 'local'))->IsCurrentUserAnEditor();
}

function requireAdministrator(): void {
  if (!currentUserIsAdministrator()) {
    http_response_code(403);
    exit('Administrator access is required.');
  }
}

function ourheader($page) {
  header($page);
  exit();
}
