<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
  http_response_code(403);
  exit();
}

require_once __DIR__ . '/../classes/classes_database.php';

$authors = [];
$idOptions = ['options' => ['min_range' => 1]];
foreach (array_slice($argv, 1) as $argument) {
  [$authorID, $targetID] = array_pad(explode('=', $argument, 2), 2, null);
  $authorID = filter_var($authorID, FILTER_VALIDATE_INT, $idOptions);
  $targetID = $targetID === null ? null : filter_var($targetID, FILTER_VALIDATE_INT, $idOptions);
  if ($authorID === false || $targetID === false) {
    fwrite(STDERR, "Invalid author ID or contributor mapping: $argument\n");
    exit(2);
  }
  if (array_key_exists($authorID, $authors) && $authors[$authorID] !== $targetID) {
    fwrite(STDERR, "Conflicting contributor mappings for author $authorID.\n");
    exit(2);
  }
  $authors[$authorID] = $targetID;
}
if (!$authors) {
  fwrite(STDERR, "Usage: php scripts/repair_peri_contributor_links.php AUTHOR_ID[=CONTRIBUTOR_ID] [...]\n");
  exit(2);
}
ksort($authors, SORT_NUMERIC);

try {
  if (AppSettings::instanceKey() !== 'peri') {
    throw new RuntimeException('This repair applies to the Peri instance.');
  }

  $db = new Peri_Database();
  $db->beginTransaction();
  try {
    $findAuthor = $db->sqlPrepare(
      "SELECT contributor_fk, isActive_col, authProvider_col, oidcSub_col,
              (hashedPassword_col IS NOT NULL AND hashedPassword_col <> '') AS has_password
       FROM author_table WHERE author_id = ? FOR UPDATE"
    );
    $setLocalProvider = $db->sqlPrepare("UPDATE author_table SET authProvider_col = 'local' WHERE author_id = ?");
    $findContributor = $db->sqlPrepare('SELECT contributor_id FROM contributor_table WHERE contributor_id = ? FOR UPDATE');
    $linkContributor = $db->sqlPrepare('UPDATE author_table SET contributor_fk = ? WHERE author_id = ?');
    $results = [];

    foreach ($authors as $authorID => $targetID) {
      $findAuthor->execute([$authorID]);
      $author = $findAuthor->fetch();
      if ($author === false) {
        throw new RuntimeException("Author $authorID does not exist.");
      }

      if ($author['authProvider_col'] === '') {
        if ($author['isActive_col'] && $author['oidcSub_col'] === null && $author['has_password']) {
          $setLocalProvider->execute([$authorID]);
          $results[] = "Set author $authorID's sign-in provider to local.";
        } else {
          $results[] = "Left author $authorID's provider blank because the account does not qualify as a legacy local account.";
        }
      }

      $findContributor->execute([$author['contributor_fk']]);
      $existingID = $findContributor->fetchColumn();
      if ($existingID !== false) {
        if ($targetID !== null && $targetID !== (int)$existingID) {
          throw new RuntimeException("Author $authorID already links to contributor $existingID. No links were changed.");
        }
        $results[] = "Author $authorID already links to contributor $existingID.";
        continue;
      }

      if ($targetID === null) {
        throw new RuntimeException("Author $authorID has no valid contributor link. Specify $authorID=CONTRIBUTOR_ID after identifying the existing contributor.");
      }

      $findContributor->execute([$targetID]);
      if ($findContributor->fetchColumn() === false) {
        throw new RuntimeException("Contributor $targetID does not exist.");
      }

      $linkContributor->execute([$targetID, $authorID]);
      $results[] = "Linked author $authorID to existing contributor $targetID.";
    }

    $db->commit();
  } catch (Throwable $exception) {
    $db->rollback();
    throw $exception;
  }

  echo implode(PHP_EOL, $results), PHP_EOL;
} catch (Throwable $exception) {
  fwrite(STDERR, 'Peri account repair failed: ' . $exception->getMessage() . PHP_EOL);
  exit(1);
}
