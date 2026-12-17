<?php

require_once __DIR__ . '/db/connect.php';
require_once __DIR__ . '/class.person.php';
require_once __DIR__ . '/class.word.php';
require_once __DIR__ . '/class.sentence.php';

/**
 * Generate a random fake news, save it in the DB and return it.
 * If the same sentence was already generated, the existing news is reused.
 *
 * @param string|null $person_name Name of the person to target, random if null or unknown
 * @return array{hash: string, sentence: string, picture: string}
 */
function generate_and_save(PDO $db, ?string $person_name = null): array
{
	$person = new Person($db, $person_name);
	$sentence = new Sentence($db, $person);
	$sentence_string = $sentence->getString();
	$hash = hash('md5', $sentence_string);

	$req = $db->prepare('SELECT sentence, pic_filename FROM gen.generated WHERE hash = :hash LIMIT 1');
	$req->execute([':hash' => $hash]);
	$existing = $req->fetch();
	if ($existing) {
		return [
			'hash' => $hash,
			'sentence' => $existing['sentence'],
			'picture' => $existing['pic_filename'],
		];
	}

	$req = $db->prepare('INSERT INTO gen.generated (hash, sentence, pic_filename, ip) VALUES (:hash, :sentence, :pic_filename, :ip)');
	$req->execute([
		':hash' => $hash,
		':sentence' => $sentence_string,
		':pic_filename' => $person->getPicture(),
		':ip' => $_SERVER['REMOTE_ADDR'] ?? null,
	]);

	return [
		'hash' => $hash,
		'sentence' => $sentence_string,
		'picture' => $person->getPicture(),
	];
}
