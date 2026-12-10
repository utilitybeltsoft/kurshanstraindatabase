<?php
// Buffer legacy includes so their whitespace cannot corrupt the JSON response.
$responseBufferLevel = ob_get_level();
ob_start();
require_once(__DIR__ . '/../classes/session.php');

$requestID = bin2hex(random_bytes(8));
$startedAt = microtime(true);
$phase = 'received';
$diagnosticsEnabled = AppSettings::strainStatusDiagnosticsEnabled();
$diagnostic = static function(string $event, array $details = []) use ($diagnosticsEnabled, $requestID, $startedAt): void {
    if (!$diagnosticsEnabled) {
        return;
    }
    error_log('strain-status-debug ' . json_encode([
        'event' => $event,
        'request_id' => $requestID,
        'author_id' => $_SESSION['user'] ?? null,
        'elapsed_ms' => (int)round((microtime(true) - $startedAt) * 1000),
    ] + $details, JSON_INVALID_UTF8_SUBSTITUTE));
};
$diagnostic('received');
register_shutdown_function(static function() use ($diagnostic, &$phase): void {
    $error = error_get_last();
    $fatal = $error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true);
    $diagnostic('finished', [
        'phase' => $phase,
        'http_status' => http_response_code() ?: 200,
        'fatal_error' => (bool)$fatal,
    ]);
});
$respond = static function(int $status, array $result) use ($responseBufferLevel, $requestID): void {
    while (ob_get_level() > $responseBufferLevel) {
        ob_end_clean();
    }
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store');
    http_response_code($status);
    echo json_encode($result + ['request_id' => $requestID], JSON_INVALID_UTF8_SUBSTITUTE);
};
$state = static function(array $row): array {
    return array_intersect_key($row, array_flip([
        'strain_id', 'strainName_col', 'author_fk', 'isLastVial_col',
        'lastVialContributor_fk', 'dateHandedOff_col', 'dateFrozen_col',
        'dateSurvived_col', 'dateMoved_col',
    ]));
};

try {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        $phase = 'invalid_method';
        $respond(405, ['success' => false, 'error' => 'POST required.']);
        exit();
    }
    $phase = 'csrf_check';
    csrfValidateRequest();
    $phase = 'validated_request';

    $strainID = filter_var($_POST['strainID'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $whichProcess = $_POST['whichProcess'] ?? null;
    $checkBoxState = $_POST['checkBoxState'] ?? 'not used';
    if ($strainID === false || $strainID === null
        || !in_array($whichProcess, ['handoff', 'sendback', 'frozen', 'survival', 'finaldestination'], true)
        || !in_array($checkBoxState, ['true', 'false', 'not used'], true)) {
        $phase = 'invalid_input';
        $respond(400, ['success' => false, 'error' => 'Invalid strain action.']);
        exit();
    }
    $isAdministrator = currentUserIsAdministrator();
    if (!$isAdministrator && $whichProcess !== 'handoff') {
        $phase = 'forbidden';
        $respond(403, ['success' => false, 'error' => 'Administrator access is required for this action.']);
        exit();
    }

    $diagnostic('action', ['strain_id' => $strainID, 'action' => $whichProcess]);
    require_once(__DIR__ . '/../classes/classes_load_elements.php');
    $geneElementObjectToEdit = new LoadParentStrains();
    $geneElementArrayToEdit = $geneElementObjectToEdit->returnSpecificRecord($strainID);
    if ($geneElementArrayToEdit === false) {
        $phase = 'strain_not_found';
        $respond(404, ['success' => false, 'error' => 'Strain not found.']);
        exit();
    }
    $diagnostic('before', $state($geneElementArrayToEdit));
    $isolationNameNotUsed = "";
    $thawedDateNotUsed = "";
    $commentNotUsed = "";
    $parentStrainsNotUsed = "";
    $allelesNotUsed = "";
    $transGenesNotUsed = "";
    $balancersNotUsed = "";
    $contributorNotUsed[0] = "";
    $frozenLocationNotUsed = "";
    $nitrogenNotUsed = "";
    $lastVialStateNotUsed = "";
    $lastVialer[0] = "";

    $handOffDate = "";
    $frozenDate = "";
    $survivalDate = "";
    $movedDate = "";

    $highValueStrainReasonNotUsed[0] = null;

    // if we are setting these, they get their existing values unless isNitrogenFreezeDateSet is not set
    $isNitrogenFreezeDateSet = $geneElementArrayToEdit['initial_nitrogenFrozen'];
    $nitrogenFreezeDate = $geneElementArrayToEdit['date_nitrogenFrozen'];

    // we need to only set the strain name and the date
    
    $theDate = date('Y-m-d');

    switch($whichProcess) {
      case "handoff":
        $handOffDate = $theDate;
        break;
      case "sendback":
        $handOffDate = null;
        $movedDate = null;
        break;
      case "frozen":
        $frozenDate = $theDate;
        if ($checkBoxState == "true") {
          $frozenDate = null; // we are unsetting the frozen date; we may not be able to test whether this works until another day has passed
        // we need to check if nitrogen is marked; if it is not, then we set it; otherwise, we give the original date it had been set to    
        } else {                        
          if (!$isNitrogenFreezeDateSet) {
            $isNitrogenFreezeDateSet = 1;
            $nitrogenFreezeDate = $theDate;
          }
        }
        break;
      case "survival":
        $survivalDate = $theDate;
        if ($checkBoxState == "true") {
          $survivalDate = null;
        }
        break;
      case "finaldestination":
        $movedDate = $theDate;
        break;
    }

    $strainObject = new Strain($geneElementArrayToEdit['strainName_col'], $isolationNameNotUsed, $frozenDate, $thawedDateNotUsed, $commentNotUsed,$parentStrainsNotUsed,$allelesNotUsed,$transGenesNotUsed,$balancersNotUsed,$contributorNotUsed[0],$frozenLocationNotUsed,$nitrogenNotUsed,$lastVialStateNotUsed,$lastVialer[0],$handOffDate, $survivalDate, $movedDate, $isNitrogenFreezeDateSet, $nitrogenFreezeDate,$highValueStrainReasonNotUsed[0]);

    $phase = 'saving';
    if (!$strainObject->processStrainStatus($strainID, $whichProcess, $isAdministrator)) {
        $phase = 'forbidden';
        $respond(403, ['success' => false, 'error' => 'This strain is not in your handoff queue.']);
        exit();
    }
    $phase = 'verifying';
    $after = $geneElementObjectToEdit->returnSpecificRecord($strainID);
    $dateFields = [
        'handoff' => ['dateHandedOff_col', $handOffDate],
        'sendback' => ['dateHandedOff_col', null],
        'frozen' => ['dateFrozen_col', $frozenDate],
        'survival' => ['dateSurvived_col', $survivalDate],
        'finaldestination' => ['dateMoved_col', $movedDate],
    ];
    [$field, $expected] = $dateFields[$whichProcess];
    if ($after === false || $after[$field] !== $expected
        || ($whichProcess === 'sendback' && $after['dateMoved_col'] !== null)) {
        throw new RuntimeException('Saved status could not be verified.');
    }
    $diagnostic('after', $state($after));
    $phase = 'saved';
    $respond(200, ['success' => true]);
} catch (Throwable $exception) {
    $diagnostic('error', ['phase' => $phase, 'error_type' => get_class($exception), 'error_code' => $exception->getCode()]);
    error_log('Strain action failed [' . $requestID . ']: ' . $exception->getMessage());
    $phase = 'failed';
    $respond(500, ['success' => false, 'error' => 'The strain update could not be confirmed.']);
}
