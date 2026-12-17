<?php

require_once __DIR__ . '/generator.php';

header('Content-Type: application/json; charset=utf-8');
echo json_encode(generate_and_save(db_connect()));
