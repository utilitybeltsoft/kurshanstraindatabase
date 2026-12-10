<?php
	//include_once('../classes/session.php');
	require_once(__DIR__ . '/../classes/classes_database.php');
	require_once(__DIR__ . '/../classes/csrf.php');
	csrfValidateRequest();

	if (AppSettings::instanceKey() === 'elisa') {
		require_once(__DIR__ . '/../classes/classes_okta.php');

		$oktaAuth = new OktaAuth();
		$oktaAuth->redirectToAuthorize();
	}

	if (AppSettings::instanceKey() !== 'peri') {
		http_response_code(500);
		echo "Login is not configured for this database instance.";
		exit();
	}

	$username = $_POST['username'] ?? '';
	$password = $_POST['password'] ?? '';
	if (!is_string($username) || !is_string($password) || trim($username) === '') {
		header('Location: ../start/login_landing.php?login=failed');
		exit();
	}
	$username = trim($username);

	require_once(__DIR__ . '/../classes/login_rate_limiter.php');

	try {
		$user = new User($username, '', '', 'local');
		$result = (new LoginRateLimiter())->attempt(
			$username,
			$_SERVER['REMOTE_ADDR'] ?? '',
			static fn(): bool => $user->IsValidUser($password)
		);
	} catch (Throwable $exception) {
		error_log('Peri login failed: ' . $exception->getMessage());
		header('Cache-Control: no-store');
		http_response_code(503);
		exit('Sign-in is temporarily unavailable. Please try again later.');
	}

	if ($result['retryAfter'] > 0) {
		header('Cache-Control: no-store');
		header('Retry-After: ' . $result['retryAfter']);
		http_response_code(429);
		exit('Too many sign-in attempts. Please wait before trying again.');
	}

	if ($result['authenticated']) {
		$user->setupSession();
	}

	header('Location: ../start/login_landing.php?login=failed');
	exit();
