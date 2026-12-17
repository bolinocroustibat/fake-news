<?php

function db_connect(): PDO
{
	try {
		$db = new PDO('sqlite:' . __DIR__ . '/fakenews.sqlite3');
		$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
	} catch (Exception $e) {
		die('Error connecting to DB: ' . $e->getMessage());
	}
	return $db;
}
