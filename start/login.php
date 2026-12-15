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

	try {
		$user = new User($username, '', '', 'local');
		$authenticated = $user->IsValidUser($password);
	} catch (Throwable $exception) {
		error_log('Peri login failed: ' . $exception->getMessage());
		header('Cache-Control: no-store');
		http_response_code(503);
		exit('Sign-in is temporarily unavailable. Please try again later.');
	}

	if ($authenticated) {
		$user->setupSession();
	}

	header('Location: ../start/login_landing.php?login=failed');
	exit();
