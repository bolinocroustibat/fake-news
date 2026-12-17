<?php

/**
 * Open the content DB (people, sentences, words: versioned in git, read-only in prod)
 * and attach the generated news DB (written in prod only, not versioned).
 */
function db_connect(): PDO
{
	try {
		$db = new PDO('sqlite:' . __DIR__ . '/content.sqlite3');
		$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
		$db->exec("ATTACH DATABASE '" . __DIR__ . "/generated.sqlite3' AS gen");
		$db->exec('CREATE TABLE IF NOT EXISTS gen.generated (
			id INTEGER NOT NULL PRIMARY KEY AUTOINCREMENT,
			hash TEXT,
			sentence TEXT,
			pic_filename TEXT,
			ip TEXT,
			date TEXT DEFAULT CURRENT_TIMESTAMP
		)');
		$db->exec('CREATE INDEX IF NOT EXISTS gen.generated_hash ON generated (hash)');
	} catch (Exception $e) {
		die('Error connecting to DB: ' . $e->getMessage());
	}
	return $db;
}
