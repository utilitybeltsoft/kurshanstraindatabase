<?php
// Temporary, read-only deployment diagnostic. Requires the affected user's session.
require_once(__DIR__ . '/../classes/session.php');
require_once(__DIR__ . '/../classes/classes_database.php');

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

try {
    $db = new Peri_Database();
    $userID = $_SESSION['user'] ?? null;
    $query = $db->sqlPrepare('SELECT author_id, authorName_col, contributor_fk, adminUser_col FROM author_table WHERE author_id = ?');
    $query->execute([$userID]);
    $author = $query->fetch(PDO::FETCH_ASSOC);

    if ($author === false) {
        http_response_code(409);
        echo json_encode(['error' => 'The signed-in user ID has no matching author record.'], JSON_PRETTY_PRINT);
        exit();
    }

    // Same selection and parameter values as the home page's handoff list.
    $query = $db->sqlPrepare('SELECT strain_id FROM (
        SELECT strain_id, strainName_col FROM strain_table
        WHERE dateHandedOff_col IS NULL AND isLastVial_col = ? AND lastVialContributor_fk = ?
        UNION
        SELECT strain_id, strainName_col FROM strain_table
        WHERE dateHandedOff_col IS NULL AND author_fk = ? AND isLastVial_col = ?
    ) AS combined_results ORDER BY strainName_col ASC');
    $query->execute([true, $author['contributor_fk'], $userID, false]);
    $waitingIDs = $query->fetchAll(PDO::FETCH_COLUMN);

    $query = $db->sqlPrepare('SELECT strain_id, strainName_col, author_fk, isLastVial_col,
        lastVialContributor_fk, dateHandedOff_col FROM strain_table
        WHERE author_fk = ? ORDER BY strain_id DESC LIMIT 10');
    $query->execute([$userID]);

    echo json_encode([
        'instance' => AppSettings::instanceKey(),
        'database' => AppSettings::databaseName(),
        'signed_in_author' => $author,
        'dashboard_waiting_count' => count($waitingIDs),
        'dashboard_waiting_strain_ids' => $waitingIDs,
        'latest_strains_created_by_this_user' => $query->fetchAll(PDO::FETCH_ASSOC),
    ], JSON_PRETTY_PRINT | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
} catch (Throwable $exception) {
    error_log('Handoff diagnostic failed: ' . $exception->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Diagnostic failed. Check the PHP error log.'], JSON_PRETTY_PRINT);
}
