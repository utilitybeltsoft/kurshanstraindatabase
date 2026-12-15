<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
  http_response_code(403);
  exit();
}

require_once __DIR__ . '/../classes/classes_database.php';

$authorIDs = [];
foreach (array_slice($argv, 1) as $argument) {
  $id = filter_var($argument, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
  if ($id === false) {
    fwrite(STDERR, "Invalid author ID: $argument\n");
    exit(2);
  }
  $authorIDs[] = $id;
}
if (!$authorIDs) {
  fwrite(STDERR, "Usage: php scripts/repair_peri_contributor_links.php AUTHOR_ID [AUTHOR_ID ...]\n");
  exit(2);
}
sort($authorIDs, SORT_NUMERIC);

try {
  if (AppSettings::instanceKey() !== 'peri') {
    throw new RuntimeException('This repair applies to the Peri instance.');
  }

  $db = new Peri_Database();
  $db->beginTransaction();
  try {
    $findAuthor = $db->sqlPrepare('SELECT authorName_col, contributor_fk FROM author_table WHERE author_id = ? FOR UPDATE');
    $findContributor = $db->sqlPrepare('SELECT contributor_id FROM contributor_table WHERE contributor_id = ?');
    $createContributor = $db->sqlPrepare('INSERT INTO contributor_table (contributorName_col, outside_contributor_col) VALUES (?, 0)');
    $linkContributor = $db->sqlPrepare('UPDATE author_table SET contributor_fk = ? WHERE author_id = ?');
    $results = [];

    foreach (array_unique($authorIDs) as $authorID) {
      $findAuthor->execute([$authorID]);
      $author = $findAuthor->fetch();
      if ($author === false) {
        throw new RuntimeException("Author $authorID does not exist.");
      }

      $findContributor->execute([$author['contributor_fk']]);
      $existingID = $findContributor->fetchColumn();
      if ($existingID !== false) {
        $results[] = "Author $authorID already links to contributor $existingID.";
        continue;
      }

      // If the name already exists, the unique key prevents assigning an
      // existing contributor without confirming they are the same person.
      $createContributor->execute([$author['authorName_col']]);
      $contributorID = (int)$db->lastInsertId();
      if ($contributorID <= 0) {
        throw new RuntimeException("Contributor creation did not return an ID for author $authorID.");
      }

      $linkContributor->execute([$contributorID, $authorID]);
      $results[] = "Linked author $authorID to new contributor $contributorID.";
    }

    $db->commit();
  } catch (Throwable $exception) {
    $db->rollback();
    throw $exception;
  }

  echo implode(PHP_EOL, $results), PHP_EOL;
} catch (Throwable $exception) {
  fwrite(STDERR, 'Contributor repair failed: ' . $exception->getMessage() . PHP_EOL);
  exit(1);
}
