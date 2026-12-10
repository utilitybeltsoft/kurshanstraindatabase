<?php
require_once(__DIR__ . '/classes_app_settings.php');
require_once(__DIR__ . '/session_cookie.php');
require_once(__DIR__ . '/csrf.php');
require_once(__DIR__ . '/html.php');

startSecureSession();
if (!(isset($_SESSION['loggedin']))) {
  // if the session loggedin is not set, we are not logged in, redirect to the login page
  header("location: ../start/login_landing.php");
  exit();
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
