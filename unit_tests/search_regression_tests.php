<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
  http_response_code(403);
  exit();
}

require_once(__DIR__ . '/../classes/classes_search.php');
require_once(__DIR__ . '/../classes/classes_search_output.php');
require_once(__DIR__ . '/../classes/html.php');

final class SearchTestFailure extends RuntimeException {}

function search_test_assert(bool $condition, string $message): void {
	if (!$condition) {
		throw new SearchTestFailure($message);
	}
}

function search_test_fetch_ids(string $sql, int $minimumCount, array $fallback): array {
	try {
		$db = new Peri_Database();
		$stmt = $db->sqlPrepare($sql);
		$stmt->execute();
		$ids = array_map('strval', $stmt->fetchAll(PDO::FETCH_COLUMN, 0));

		if (count($ids) >= $minimumCount) {
			return array_slice($ids, 0, $minimumCount);
		}
	} catch (Throwable $e) {
		return $fallback;
	}

	return array_slice(array_merge($ids, $fallback), 0, $minimumCount);
}

function search_test_fixture_ids(): array {
	return [
		'genes' => search_test_fetch_ids('SELECT gene_id FROM gene_table ORDER BY gene_id LIMIT 2', 2, ['101', '102']),
		'alleles' => search_test_fetch_ids('SELECT allele_id FROM allele_table ORDER BY allele_id LIMIT 2', 2, ['201', '202']),
		'balancers' => search_test_fetch_ids('SELECT balancer_id FROM balancer_table ORDER BY balancer_id LIMIT 2', 2, ['301', '302']),
		'transgenes' => search_test_fetch_ids('SELECT transgene_id FROM transgene_table ORDER BY transgene_id LIMIT 2', 2, ['401', '402']),
		'antibiotics' => search_test_fetch_ids('SELECT antibiotic_id FROM antibiotic_table ORDER BY antibiotic_id LIMIT 2', 2, ['501', '502']),
		'fluorotags' => search_test_fetch_ids('SELECT fluoroTag_id FROM fluoro_tag_table ORDER BY fluoroTag_id LIMIT 2', 2, ['601', '602']),
	];
}

function search_test_run_with_post(array $post, callable $callback): mixed {
	$oldPost = $_POST;
	$_POST = $post;
	ob_start();
	set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
		throw new ErrorException($message, 0, $severity, $file, $line);
	});
	try {
		$result = $callback();
		ob_end_clean();
		return $result;
	} catch (Throwable $e) {
		ob_end_clean();
		throw $e;
	} finally {
		restore_error_handler();
		$_POST = $oldPost;
	}
}

function search_test_assert_search_executes(string $name, array $post, callable $callback): void {
	$result = search_test_run_with_post($post, $callback);
	search_test_assert(is_array($result), "$name did not return a result array.");
}

function search_test_balancer_clause(array $balancerIds, bool $orSearch): array {
	return search_test_run_with_post(
		array_filter([
			'balancersArray_htmlName' => $balancerIds,
			'balancerName_chkbox_htmlName' => $orSearch ? 'on' : null,
		], static fn($value) => $value !== null),
		static function (): array {
			$join = new InnerJoinerForStrains();
			$params = [];
			$having = [];
			$search = new BalancersSearchForStrains($join, $params, $having);

			return [
				'where' => $search->concatElementWhereClauseToMasterWhereClause(''),
				'params' => $params,
				'having' => $having,
			];
		}
	);
}

function search_test_antibiotic_clause(array $antibioticIds, bool $orSearch): array {
	return search_test_run_with_post(
		array_filter([
			'antibioticArray_htmlName' => $antibioticIds,
			'antibiotic_chkbox_htmlName' => $orSearch ? 'on' : null,
		], static fn($value) => $value !== null),
		static function (): array {
			$join = new InnerJoinerForPlasmids();
			$params = [];
			$having = [];
			$search = new AntibioticsSearchForPlasmids($join, $params, $having);

			return [
				'where' => $search->concatElementWhereClauseToMasterWhereClause(''),
				'params' => $params,
				'having' => $having,
			];
		}
	);
}

function search_test_fluorotag_clause(array $fluorotagIds, bool $orSearch): array {
	return search_test_run_with_post(
		array_filter([
			'fluorotagArray_htmlName' => $fluorotagIds,
			'fluoroTag_chkbox_htmlName' => $orSearch ? 'on' : null,
		], static fn($value) => $value !== null),
		static function (): array {
			$join = new InnerJoinerForPlasmids();
			$params = [];
			$having = [];
			$search = new FluoroTagSearchForPlasmids($join, $params, $having);

			return [
				'where' => $search->concatElementWhereClauseToMasterWhereClause(''),
				'params' => $params,
				'having' => $having,
			];
		}
	);
}

function search_test_assert_or_clause(string $name, array $clause): void {
	search_test_assert(str_contains($clause['where'], ' OR '), "$name should contain OR between selected values.");
	search_test_assert(!str_contains($clause['where'], ' in ('), "$name should not use IN/HAVING syntax for an OR search.");
	search_test_assert(count($clause['having']) === 0, "$name should not create HAVING requirements for an OR search.");
}

function search_test_assert_and_clause(string $name, array $clause, int $selectedCount): void {
	search_test_assert(str_contains($clause['where'], ' in ('), "$name should use IN syntax when OR search is unchecked.");
	search_test_assert(!str_contains($clause['where'], ' OR '), "$name should not contain OR when OR search is unchecked.");
	search_test_assert(count($clause['having']) === 1, "$name should add one HAVING count requirement.");
	search_test_assert(reset($clause['having']) === $selectedCount, "$name should require all selected values in HAVING.");
}

function search_test_clause_combiner(string $elementWhereClause): GeneElementSearch {
	$reflection = new ReflectionClass(GeneElementSearch::class);
	$search = $reflection->newInstanceWithoutConstructor();
	$whereProperty = $reflection->getProperty('theWhereClauseString_prop');
	$whereProperty->setValue($search, $elementWhereClause);

	return $search;
}

function search_test_assert_open_group_does_not_add_conjunction(string $name, string $openGroup): void {
	$search = search_test_clause_combiner('foo = ?');
	$combined = $search->concatElementWhereClauseToMasterWhereClauseInternal($openGroup, ' OR ');
	search_test_assert($combined === $openGroup . 'foo = ?', "$name should append without adding a conjunction.");
}

function search_test_cases(array $ids): array {
	return [
		[
			'name' => 'comments OR gene plus allele path executes',
			'post' => [
				'comment_htmlName' => 'test',
				'genesArray_htmlName' => [$ids['genes'][0]],
				'allelesArray_htmlName' => [$ids['alleles'][0]],
				'geneName_chkbox_htmlName' => 'on',
				'alleleName_chkbox_htmlName' => 'on',
			],
			'callback' => static fn() => searchDatabaseForStrains(),
		],
		[
			'name' => 'comments AND gene path executes',
			'post' => [
				'comment_htmlName' => 'test',
				'commentsANDeverythingelse_chkbox_htmlName' => 'on',
				'genesArray_htmlName' => [$ids['genes'][0]],
				'geneName_chkbox_htmlName' => 'on',
			],
			'callback' => static fn() => searchDatabaseForStrains(),
		],
		[
			'name' => 'comments AND allele path executes',
			'post' => [
				'comment_htmlName' => 'test',
				'commentsANDeverythingelse_chkbox_htmlName' => 'on',
				'allelesArray_htmlName' => [$ids['alleles'][0]],
				'alleleName_chkbox_htmlName' => 'on',
			],
			'callback' => static fn() => searchDatabaseForStrains(),
		],
		[
			'name' => 'comments AND transgene path executes',
			'post' => [
				'comment_htmlName' => 'test',
				'commentsANDeverythingelse_chkbox_htmlName' => 'on',
				'transgeneArray_htmlName' => [$ids['transgenes'][0]],
				'transgeneName_chkbox_htmlName' => 'on',
			],
			'callback' => static fn() => searchDatabaseForStrains(),
		],
		[
			'name' => 'blank strain comment with AND and strain-only flags still applies the other filters',
			'post' => [
				'comment_htmlName' => " \t ",
				'commentsANDeverythingelse_chkbox_htmlName' => 'on',
				'strainsOnly_chkbox_htmlName' => 'on',
				'genesArray_htmlName' => [$ids['genes'][0]],
			],
			'callback' => 'searchDatabaseForStrains',
		],
		[
			'name' => 'plasmid name plus comment path executes',
			'post' => [
				'plasmidArray_htmlName' => ['1'],
				'comment_htmlName' => 'marker',
			],
			'callback' => 'searchDatabaseForPlasmids',
		],
		[
			'name' => 'plasmid cDNA plus comment path executes',
			'post' => [
				'cDNA_htmlName' => 'marker',
				'comment_htmlName' => 'marker',
			],
			'callback' => 'searchDatabaseForPlasmids',
		],
		[
			'name' => 'plasmid antibiotics path executes',
			'post' => [
				'plasmidArray_htmlName' => [''],
				'antibioticArray_htmlName' => $ids['antibiotics'],
				'antibiotic_chkbox_htmlName' => 'on',
			],
			'callback' => static fn() => searchDatabaseForPlasmids(),
		],
		[
			'name' => 'plasmid antibiotics AND path executes',
			'post' => [
				'plasmidArray_htmlName' => [''],
				'antibioticArray_htmlName' => $ids['antibiotics'],
			],
			'callback' => static fn() => searchDatabaseForPlasmids(),
		],
		[
			'name' => 'plasmid fluorotags path executes',
			'post' => [
				'plasmidArray_htmlName' => [''],
				'fluorotagArray_htmlName' => $ids['fluorotags'],
				'fluoroTag_chkbox_htmlName' => 'on',
			],
			'callback' => static fn() => searchDatabaseForPlasmids(),
		],
		[
			'name' => 'plasmid fluorotags AND path executes',
			'post' => [
				'plasmidArray_htmlName' => [''],
				'fluorotagArray_htmlName' => $ids['fluorotags'],
			],
			'callback' => static fn() => searchDatabaseForPlasmids(),
		],
	];
}

function search_test_frozen_dates(string $beginning, string $ending): array {
	return search_test_run_with_post([
		'dateFrozenBeginning_htmlName' => $beginning,
		'dateFrozenEnding_htmlName' => $ending,
	], static function (): array {
		$join = new InnerJoinerForStrains();
		$params = [];
		$having = [];
		new StrainsSearchForStrains($join, $params, $having);
		return $params;
	});
}

function search_test_assert_frozen_dates_rejected(string $beginning, string $ending): void {
	try {
		search_test_frozen_dates($beginning, $ending);
	} catch (InvalidArgumentException $e) {
		return;
	}
	throw new SearchTestFailure('Invalid frozen date range was accepted.');
}

function search_test_comment_bindings(string $comment, bool $phrase = false): array {
	$post = ['comment_htmlName' => $comment];
	if ($phrase) {
		$post['commentsPhraseSearch_chkbox_htmlName'] = 'on';
	}
	return search_test_run_with_post($post, static function (): array {
		$join = null;
		$params = [];
		$having = [];
		new PlasmidCommentsSearchForPlasmid($join, $params, $having);
		return $params;
	});
}

function search_test_assert_print_roundtrip(): void {
	$comments = "A+B & C ¶ 100% <marker>";
	$print = new PrintOutputClass();
	$print->appendToPrintData('strain id', 42);
	$print->appendToPrintData('strain name', 'PTK42');
	$print->appendToPrintData('strain comments', h($comments));
	$print->appendToPrintData('genotype comments', 'Line 1<br>Line 2');
	$print->appendToPrintData('authored by', 'A &amp; B');
	ob_start();
	$print->assignToStrainName('strain-result-42', 'PTK42');
	$script = ob_get_clean();
	search_test_assert(preg_match('/innerHTML = (.+);/', $script, $scriptMatch) === 1, 'Missing print link script.');
	$link = json_decode($scriptMatch[1], true, 512, JSON_THROW_ON_ERROR);
	search_test_assert(preg_match('/href="([^"]+)"/', $link, $linkMatch) === 1, 'Missing print link URL.');
	parse_str(parse_url($linkMatch[1], PHP_URL_QUERY), $query);
	$fields = PrintOutputClass::decodeFields($query['output']);
	search_test_assert($fields['strain id'] === '42' && $fields['strain name'] === 'PTK42', 'Strain fields shifted.');
	search_test_assert($fields['strain comments'] === $comments, 'Punctuation changed in print comments.');
	search_test_assert($fields['genotype comments'] === "Line 1\nLine 2", 'Print line breaks were lost.');
	search_test_assert($fields['authored by'] === 'A &amp; B', 'Plain-text author value was decoded.');
}

function search_test_assert_legacy_print_fields(): void {
	$legacy = array_fill(0, 19, '');
	$legacy[0] = 'PTK42';
	$legacy[3] = 'A+B &amp; C';
	$legacy[16] = 'Preserve';
	$legacy[17] = 'Author';
	$legacy[18] = 'Editor';
	parse_str('output=' . urlencode('¶' . implode('¶', $legacy)), $query);
	$fields = PrintOutputClass::decodeFields($query['output']);
	search_test_assert($fields['strain name'] === 'PTK42' && $fields['strain comments'] === 'A+B & C', 'Legacy fields were changed.');
	search_test_assert($fields['high value reason'] === 'Preserve' && $fields['authored by'] === 'Author' && $fields['edited by'] === 'Editor', 'Legacy labels shifted.');
	search_test_assert($fields['strain id'] === '', 'Legacy links did not carry an ID.');
}

$ids = search_test_fixture_ids();
$failures = [];
$passes = 0;

foreach (search_test_cases($ids) as $case) {
	try {
		search_test_assert_search_executes($case['name'], $case['post'], $case['callback']);
		echo "PASS: {$case['name']}\n";
		$passes++;
	} catch (Throwable $e) {
		echo "FAIL: {$case['name']}: {$e->getMessage()}\n";
		$failures[] = $case['name'];
	}
}

$shapeCases = [
	['print link preserves named fields and punctuation', 'search_test_assert_print_roundtrip'],
	['existing print links map fields to the right labels', 'search_test_assert_legacy_print_fields'],
	['comment word search discards empty terms', static fn() => search_test_assert(search_test_comment_bindings(" marker  \t GFP \n") === ['\\bmarker\\b', '\\bGFP\\b'], 'Unexpected comment terms.')],
	['blank comment adds no search terms', static fn() => search_test_assert(search_test_comment_bindings(" \t\n") === [], 'Blank comment added a term.')],
	['comment phrase search keeps one phrase', static fn() => search_test_assert(search_test_comment_bindings(' marker GFP ', true) === ['\\bmarker GFP\\b'], 'Unexpected comment phrase.')],
	['valid frozen dates bind the original dates', static fn() => search_test_assert(search_test_frozen_dates('2/29/2024', '03/01/2024') === ['2024-02-29', '2024-03-01'], 'Unexpected frozen date bindings.')],
	['blank frozen dates add no filter', static fn() => search_test_assert(search_test_frozen_dates('', '') === [], 'Blank dates added a filter.')],
	['malformed frozen date is rejected', static fn() => search_test_assert_frozen_dates_rejected('not a date', '12/09/2026')],
	['nonexistent frozen date is rejected', static fn() => search_test_assert_frozen_dates_rejected('02/31/2026', '12/09/2026')],
	['incomplete frozen date range is rejected', static fn() => search_test_assert_frozen_dates_rejected('12/09/2026', '')],
	['reversed frozen date range is rejected', static fn() => search_test_assert_frozen_dates_rejected('12/10/2026', '12/09/2026')],
	['balancers OR clause shape', static fn() => search_test_assert_or_clause('balancers OR clause shape', search_test_balancer_clause($ids['balancers'], true))],
	['balancers AND clause shape', static fn() => search_test_assert_and_clause('balancers AND clause shape', search_test_balancer_clause($ids['balancers'], false), count($ids['balancers']))],
	['antibiotics OR clause shape', static fn() => search_test_assert_or_clause('antibiotics OR clause shape', search_test_antibiotic_clause($ids['antibiotics'], true))],
	['antibiotics AND clause shape', static fn() => search_test_assert_and_clause('antibiotics AND clause shape', search_test_antibiotic_clause($ids['antibiotics'], false), count($ids['antibiotics']))],
	['fluorotags OR clause shape', static fn() => search_test_assert_or_clause('fluorotags OR clause shape', search_test_fluorotag_clause($ids['fluorotags'], true))],
	['fluorotags AND clause shape', static fn() => search_test_assert_and_clause('fluorotags AND clause shape', search_test_fluorotag_clause($ids['fluorotags'], false), count($ids['fluorotags']))],
	['open group clause append shape', static fn() => search_test_assert_open_group_does_not_add_conjunction('open group clause append shape', '(')],
	['spaced open group clause append shape', static fn() => search_test_assert_open_group_does_not_add_conjunction('spaced open group clause append shape', '( ')],
];

foreach ($shapeCases as [$name, $callback]) {
	try {
		$callback();
		echo "PASS: $name\n";
		$passes++;
	} catch (Throwable $e) {
		echo "FAIL: $name: {$e->getMessage()}\n";
		$failures[] = $name;
	}
}

echo "\n$passes passed, " . count($failures) . " failed.\n";

if (count($failures) > 0) {
	exit(1);
}
