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
	if (!is_string($username) || trim($username) === '') {
		error_log('Peri login rejected: invalid_username_input');
		header('Location: ../start/login_landing.php?login=username_required');
		exit();
	}
	if (!is_string($password) || $password === '') {
		error_log('Peri login rejected: invalid_password_input');
		header('Location: ../start/login_landing.php?login=password_required');
		exit();
	}
	$username = trim($username);
	$logUsername = json_encode(substr($username, 0, 120), JSON_INVALID_UTF8_SUBSTITUTE);

	try {
		$user = new User($username, '', '', 'local');
		$failure = $user->localLoginFailure($password);
		if ($failure === null) {
			$user->setupSession();
		}
	} catch (Throwable $exception) {
		error_log("Peri login unavailable for username=$logUsername: " . $exception->getMessage());
		header('Cache-Control: no-store');
		http_response_code(503);
		exit('Sign-in is temporarily unavailable. Please try again later.');
	}

	error_log("Peri login rejected: $failure username=$logUsername");
	header('Location: ../start/login_landing.php?login=failed');
	exit();
