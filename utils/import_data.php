<?php

require_once __DIR__ . '/../db/connect.php';
require_once __DIR__ . '/../class.googlesheet.php';

$db = db_connect();

// Read .ini file
$ini = parse_ini_file(__DIR__ . '/../config.ini');

// Build the DB tables from Google Sheet
$gsheet = new GoogleSheet($db, $ini['google_sheet_url']);
$gsheet->buildAllTables();
