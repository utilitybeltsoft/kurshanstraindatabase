<?php
require_once __DIR__ . '/../classes/password_reset.php';
requirePeriPasswordResetAccess();
require_once __DIR__ . '/../classes/csrf.php';
require_once __DIR__ . '/../classes/html.php';

$error = null;
$token = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
  csrfValidateRequest();
  $token = $_POST['token'] ?? '';
  $password = $_POST['password'] ?? '';
  $confirmation = $_POST['confirm_password'] ?? '';
  if (!is_string($token) || !preg_match('/\A[1-9][0-9]{0,9}\.[a-f0-9]{64}\z/', $token)) {
    $token = '';
    $error = 'This reset link is invalid or expired. Ask an administrator for a new link.';
  } elseif (!is_string($password) || $password === '' || strlen($password) > 72 || str_contains($password, "\0")) {
    $error = 'Enter a password between 1 and 72 bytes long.';
  } elseif ($password !== $confirmation) {
    $error = 'The passwords do not match.';
  } else {
    try {
      if ((new PasswordReset())->redeem($token, $password)) {
        header('Location: login_landing.php?login=password_reset', true, 303);
        exit();
      }
      $token = '';
      $error = 'This reset link is invalid or expired. Ask an administrator for a new link.';
    } catch (Throwable $exception) {
      error_log('Unable to complete Peri password reset: ' . $exception->getMessage());
      http_response_code(503);
      $error = 'Password reset is temporarily unavailable. Please try again later.';
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Set a New Password</title>
  <link rel="stylesheet" href="../css/kurshan.css">
</head>
<body class="bg-light">
  <main class="container py-5">
    <h1>Set a New Password</h1>
    <?php if ($error !== null) { ?>
      <p class="alert alert-danger" role="alert"><?= h($error) ?></p>
    <?php } ?>
    <form action="reset_password.php" method="post">
      <?= csrfInput() ?>
      <input type="hidden" name="token" id="reset-token" value="<?= h($token) ?>">
      <div class="form-group">
        <label for="password">New password</label>
        <input class="form-control" type="password" id="password" name="password" autocomplete="new-password" required>
      </div>
      <div class="form-group">
        <label for="confirm-password">Confirm new password</label>
        <input class="form-control" type="password" id="confirm-password" name="confirm_password" autocomplete="new-password" required>
      </div>
      <button class="btn btn-primary" type="submit">Save New Password</button>
    </form>
    <noscript><p>Enable JavaScript and reopen your reset link to continue.</p></noscript>
    <script>
      if (window.location.hash) {
        document.getElementById('reset-token').value = window.location.hash.slice(1);
        window.history.replaceState(null, '', window.location.pathname);
      }
    </script>
  </main>
</body>
</html>
