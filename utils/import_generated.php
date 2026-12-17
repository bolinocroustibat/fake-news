<?php

require_once __DIR__ . '/../db/connect.php';
$db = db_connect();

$generated_projects_json = file_get_contents(__DIR__ . '/../generated_projects_FR.json');
$generated_projects_table = array_reverse(explode(';', $generated_projects_json));

$req = $db->prepare('INSERT INTO gen.generated (hash, sentence, pic_filename) VALUES (:hash, :sentence, :pic_filename)');
$db->beginTransaction();
foreach ($generated_projects_table as $obj) {
	$array = json_decode($obj, true);
	if (!$array) {
		continue;
	}
	$req->execute([
		':hash' => $array['hash'],
		':sentence' => $array['sentence'],
		':pic_filename' => $array['picture'],
	]);
}
$db->commit();
