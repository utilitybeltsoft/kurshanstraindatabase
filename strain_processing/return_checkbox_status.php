<?php

require_once(__DIR__ . '/../classes/session.php');

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
  header('Allow: POST');
  http_response_code(405);
  exit(json_encode(['error' => 'POST required.']));
}

$statusFields = [
  'frozen' => 'dateFrozen_col',
  'survival' => 'dateSurvived_col',
];
$strainID = filter_var($_POST['strainID'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$whichProcess = $_POST['whichProcess'] ?? null;

if ($strainID === false || !is_string($whichProcess) || !isset($statusFields[$whichProcess])) {
  http_response_code(400);
  exit(json_encode(['error' => 'A valid strain ID and status field are required.']));
}

try {
  require_once(__DIR__ . '/../classes/classes_load_elements.php');
  $strain = (new LoadParentStrains())->returnSpecificRecord($strainID);
  if ($strain === false) {
    http_response_code(404);
    exit(json_encode(['error' => 'Strain not found.']));
  }

  // Dashboard callers expect the string "null" for an unset date.
  $date = $strain[$statusFields[$whichProcess]];
  echo json_encode($date === null || $date === '' ? 'null' : $date);
} catch (Throwable $exception) {
  error_log('Unable to load strain checkbox status: ' . $exception->getMessage());
  http_response_code(500);
  echo json_encode(['error' => 'Could not load the strain status.']);
}
