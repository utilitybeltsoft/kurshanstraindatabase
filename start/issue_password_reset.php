<?php
require_once __DIR__ . '/../classes/password_reset.php';
$connectionAddress = requirePeriPasswordResetAccess(reportAddress: true);
require_once __DIR__ . '/../classes/session.php';
requireAdministrator();

$link = null;
$error = null;
$authorID = null;
$accounts = [];
try {
  $reset = new PasswordReset();
  if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrfValidateRequest();
    $authorID = filter_var($_POST['author_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $link = $authorID === false ? null : $reset->issue($authorID);
    if ($link !== null) {
      error_log("Peri password reset issued by author {$_SESSION['user']} for author $authorID");
    } else {
      $error = 'A reset link could not be created for that account.';
    }
  }
  $accounts = $reset->eligibleAccounts();
} catch (Throwable $exception) {
  error_log('Unable to issue Peri password reset: ' . $exception->getMessage());
  http_response_code(503);
  $error = 'Password reset is temporarily unavailable. Please try again later.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Reset a Password</title>
  <link rel="stylesheet" href="../css/kurshan.css">
</head>
<body class="bg-light">
  <main class="container py-5">
    <h1>Reset a Password</h1>
    <p>IP address seen by the server: <code><?= h($connectionAddress) ?></code></p>
    <p>Create a one-time link for a local user. Send it privately to the user. It expires in 30 minutes.</p>
    <?php if ($error !== null) { ?>
      <p class="alert alert-danger" role="alert"><?= h($error) ?></p>
    <?php } ?>
    <?php if ($link !== null) { ?>
      <div class="form-group" role="status">
        <label for="reset-link">Reset link</label>
        <input class="form-control" id="reset-link" type="text" readonly value="<?= h($link) ?>">
      </div>
    <?php } ?>
    <?php if ($accounts) { ?>
      <form action="issue_password_reset.php" method="post">
        <?= csrfInput() ?>
        <div class="form-group">
          <label for="author-id">Account</label>
          <select class="form-control" id="author-id" name="author_id" required>
            <option value="">Select an account</option>
            <?php foreach ($accounts as $account) { ?>
              <option value="<?= h($account['author_id']) ?>" <?= (int)$account['author_id'] === $authorID ? 'selected' : '' ?>>
                <?= h($account['authorName_col']) ?> (<?= h($account['email_col']) ?>)
              </option>
            <?php } ?>
          </select>
        </div>
        <button class="btn btn-primary" type="submit">Generate reset link</button>
      </form>
    <?php } elseif ($error === null) { ?>
      <p>There are no local accounts eligible for a reset.</p>
    <?php } ?>
    <p class="mt-3"><a href="start.php">Back to Home</a></p>
  </main>
</body>
</html>
