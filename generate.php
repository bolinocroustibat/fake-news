<?php

require_once __DIR__ . '/generator.php';

$person_name = isset($_POST['person']) && $_POST['person'] !== '' ? (string) $_POST['person'] : null;

header('Content-Type: application/json; charset=utf-8');
echo json_encode(generate_and_save(db_connect(), $person_name));
