<?php
	require_once(__DIR__ . '/../classes/registration_access.php');
	requireLocalRegistrationAccess();
	if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
		header('Allow: POST');
		http_response_code(405);
		exit('Registration requires a form submission.');
	}

	require_once(__DIR__ . '/../classes/csrf.php');
	csrfValidateRequest();

	$userName = $_POST['username'] ?? null;
	if (!is_string($userName) || trim($userName) === '') {
		http_response_code(400);
		exit('A username is required.');
	}
	$userName = trim($userName);
	$email = $_POST['email'];
	$password = $_POST['password'];

	require_once('../classes/classes_database.php');

		$userObject = new User($userName, $email, $password, "local");
		if (!($userObject->alreadyExists())) {
				if ($userObject->submituser()) {
					header("location: ../start/login_landing.php");
					exit();
				}

				http_response_code(500);
				echo "Registration failed.";
				exit();
		}

		http_response_code(409);
		echo "The username is already registered.";
	 ?>
