<?php

require_once __DIR__ . '/db/connect.php';
require_once __DIR__ . '/class.person.php';
require_once __DIR__ . '/class.word.php';
require_once __DIR__ . '/class.sentence.php';

/**
 * Generate a random fake news, save it in the DB and return it.
 *
 * @return array{hash: string, sentence: string, picture: string}
 */
function generate_and_save(PDO $db): array
{
	$person = new Person($db);
	$sentence = new Sentence($db, $person);
	$sentence_string = $sentence->getString();
	$picture = $person->getPicture();
	$hash = hash('md5', $sentence_string);

	$req = $db->prepare('INSERT INTO gen.generated (hash, sentence, pic_filename, ip) VALUES (:hash, :sentence, :pic_filename, :ip)');
	$req->execute([
		':hash' => $hash,
		':sentence' => $sentence_string,
		':pic_filename' => $picture,
		':ip' => $_SERVER['REMOTE_ADDR'] ?? null,
	]);

	return [
		'hash' => $hash,
		'sentence' => $sentence_string,
		'picture' => $picture,
	];
}
