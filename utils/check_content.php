<?php

/**
 * Check the consistency of db/content.sqlite3. Exits with code 1 if an error is found.
 * Usage: php utils/check_content.php
 */

$root = dirname(__DIR__);
$db = new PDO('sqlite:' . $root . '/db/content.sqlite3');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$errors = [];
$warnings = [];

// People: name, existing picture, gender
foreach ($db->query('SELECT id, name, picture, hashtag, gender FROM PERSONNE') as $row) {
	$label = 'PERSONNE #' . $row['id'] . ' (' . $row['name'] . ')';
	if (trim((string) $row['name']) === '') {
		$errors[] = $label . ': empty name';
	}
	if (!is_file($root . '/photos/' . $row['picture'])) {
		$errors[] = $label . ": photo 'photos/" . $row['picture'] . "' not found";
	}
	if (!in_array($row['gender'], ['m', 'f'], true)) {
		$errors[] = $label . ": gender must be 'm' or 'f', got '" . $row['gender'] . "'";
	}
	if (!str_starts_with((string) $row['hashtag'], '#')) {
		$warnings[] = $label . ": hashtag '" . $row['hashtag'] . "' does not start with #";
	}
}

// Word lists: every table listed in table_names must exist and not be empty
$existing_tables = $db->query("SELECT name FROM sqlite_master WHERE type = 'table'")->fetchAll(PDO::FETCH_COLUMN);
$word_tables = $db->query('SELECT name FROM table_names')->fetchAll(PDO::FETCH_COLUMN);
foreach ($word_tables as $table) {
	if (!in_array($table, $existing_tables, true)) {
		$errors[] = "table_names: table '" . $table . "' does not exist";
	} elseif ((int) $db->query('SELECT COUNT(*) FROM `' . $table . '`')->fetchColumn() === 0) {
		$errors[] = "table_names: table '" . $table . "' is empty";
	}
}

// Sentences: uppercase words that are not a known code are probably a typo in a code
$codes = array_merge($word_tables, ['SELF', 'SELFGATE']);
foreach ($db->query('SELECT * FROM phrases')->fetchAll(PDO::FETCH_NUM) as $row) {
	foreach (array_slice($row, 1) as $cell) {
		$cell = trim((string) $cell);
		if (preg_match('/^[A-ZÀ-Ý][A-ZÀ-Ý_-]+$/u', $cell) && !in_array($cell, $codes, true)) {
			$warnings[] = 'phrases #' . $row[0] . ": '" . $cell . "' is not a known code (normal if it is a word written in capitals)";
		}
	}
}

// Gender markers: "{masculine|feminine}" and "·e", in every text cell of the content tables
foreach ($existing_tables as $table) {
	if (in_array($table, ['table_names', 'sqlite_sequence'], true)) {
		continue;
	}
	foreach ($db->query('SELECT * FROM `' . $table . '`')->fetchAll(PDO::FETCH_ASSOC) as $row) {
		foreach ($row as $column => $cell) {
			if (!is_string($cell)) {
				continue;
			}
			$label = $table . ' #' . $row['id'] . ' (' . $column . ')';
			$without_markers = preg_replace('/\{[^{}|]*\|[^{}|]*\}/u', '', $cell);
			$without_markers = preg_replace('/\[[^\[\]|]*(\|[^\[\]|]*){1}\]|\[[^\[\]|]*(\|[^\[\]|]*){3}\]/u', '', $without_markers);
			if (preg_match('/[{}|\[\]]/u', $without_markers)) {
				$errors[] = $label . ": malformed marker in '" . $cell . "', expected {masculine|feminine}, [singular|plural] or [m|f|mp|fp]";
			}
			if ($column === 'agreement' && !in_array($cell, ['m', 'f', 'mp', 'fp'], true)) {
				$errors[] = $label . ": agreement must be m, f, mp or fp, got '" . $cell . "'";
			}
			if (str_contains($cell, "'")) {
				$warnings[] = $label . ": straight apostrophe in '" . $cell . "', use ’";
			}
			if (preg_match('/·(?!e(?!\p{L}))|(?<!\p{L})·/u', $cell)) {
				$errors[] = $label . ": malformed gender marker in '" . $cell . "', '·' must be followed by a final 'e' (aperçu·e)";
			}
		}
	}
}

foreach ($warnings as $warning) {
	echo 'WARNING ' . $warning . "\n";
}
foreach ($errors as $error) {
	echo 'ERROR ' . $error . "\n";
}
echo count($errors) . ' error(s), ' . count($warnings) . " warning(s)\n";
exit($errors ? 1 : 0);
