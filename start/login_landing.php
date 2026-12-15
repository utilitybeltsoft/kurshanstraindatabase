<?php
	require_once(__DIR__ . '/../classes/classes_app_settings.php');
	require_once(__DIR__ . '/../classes/csrf.php');
	csrfEnsureSession();
	$instanceKey = AppSettings::instanceKey();
	$loginError = match ($_GET['login'] ?? '') {
		'username_required' => 'Enter your username.',
		'password_required' => 'Enter your password.',
		'failed' => 'Sign-in failed. Check your username and password, then try again.',
		default => null,
	};
?>
<!DOCTYPE html>
<html>
<head>
		<title><?php echo AppSettings::labName(); ?> Strain Database</title>
		<meta charset="utf-8">

		<link rel="stylesheet" type="text/css" href="../css/kurshan.css"/>
		<script src="/js/jquery.min.js"></script>
		<script src="/js/bootstrap/js/bootstrap.min.js"></script>

		<style>
			 body {
				 font-family: "Open Sans";
			 }

			 .form-label-group {
				 padding:10px;
			 }

		</style>

</head>
<body class="bg-light">
	<div class="container">
		<div class="py-5 text-center">
			<img class="d-block mx-auto mb-4" alt="" width="144" height="144" src="/images/peri-logo.jpg">
      <h2><?php echo AppSettings::labName(); ?> Strain Database</h2>
      <p class="lead">Login</p>
			<?php if ($instanceKey === 'peri' && ($_GET['login'] ?? '') === 'password_reset') { ?>
				<div class="alert alert-success" role="status">Password saved. Sign in with your new password.</div>
			<?php } ?>
			<?php if ($instanceKey === 'peri' && $loginError !== null) { ?>
				<div class="alert alert-danger" role="alert">
					<?= htmlspecialchars($loginError, ENT_QUOTES, 'UTF-8') ?>
				</div>
			<?php } ?>
    </div>
		<?php if ($instanceKey === 'elisa') { ?>
		<form class="form-signin needs-validation" action="login.php" method="post">
			<?php echo csrfInput(); ?>
			<div class="row">
				<div class="col-md-5 mb-3">
					<!-- placeholder -->
				</div>
				<div class="col-md-2 mb-3 d-flex justify-content-center">
					<input type="submit" name='submit_htmlName' id='submit_btn_id' class="btn btn-primary btn-block" value="Login with Okta" alt="Login with Okta"/>
				</div>
				<div class="col-md-5 mb-3">
					<!-- placeholder -->
				</div>
			</div>
		</form>
		<?php } elseif ($instanceKey === 'peri') { ?>
    <form class="form-signin needs-validation" action="login.php" method="post">
			<?php echo csrfInput(); ?>
			<div class="row">
				<div class="col-md-4 mb-3">
					<!-- placeholder -->
				</div>
				<div class="col-md-4 mb-3">

					<!-- <div class="form-label-group"> -->
					<div class="mb-3">
		        <input type="text" id="inputUser" class="form-control" name="username" placeholder="username" required autofocus>
		      </div>

		      <!-- <div class="form-label-group"> -->
					<div class="mb-3">
		        <input type="password" id="inputPassword" class="form-control" name="password" placeholder="password" required>
		      </div>
				</div>
			</div>
			<div class="row">
				<div class="col-md-5 mb-3">
					<!-- placeholder -->
				</div>
				<div class="col-md-2 mb-3 d-flex justify-content-center">
					<input type="submit" name='submit_htmlName' id='submit_btn_id' class="btn btn-primary btn-block" value="Login" alt="Submit New User"/>
				</div>
				<div class="col-md-5 mb-3">
					<!-- placeholder -->
				</div>
			</div>
		</form>
		<?php } else { ?>
			<div class="row">
				<div class="col-md-12 mb-3 text-center">
					Login is not configured for this database instance.
				</div>
			</div>
		<?php } ?>
	</div>
</body>
</html>
