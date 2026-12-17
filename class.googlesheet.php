<?php

class GoogleSheet
{

	private $db;
	private $sheet_url;
	private $sheet_id;

	public function getSheetId()
	{
		return $this->sheet_id;
	}

	public function __construct(PDO $db, string $sheet_url)
	{
		$this->db = $db;
		$this->sheet_url = $sheet_url;
		preg_match("'\/spreadsheets\/d\/([a-zA-Z0-9-_]+)'", $this->sheet_url, $sheet_id); // extract the ID from the URL
		$this->sheet_id = $sheet_id[1];
	}

	public function buildAllTables(): void
	{
		// Build index table referencing the Google Sheet GIDs
		$this->buildTable('table_names', '0');
		// Get the GIDs from the table_names table
		$req = $this->db->query('SELECT * FROM table_names');
		$res = $req->fetchAll();
		// Build all other tables from the GIDs
		foreach ($res as $row) {
			$this->buildTable($row[1], $row[2]);
		}
	}

	public function buildTable(string $table_name, string $gid): void
	{
		$csvfile = fopen('https://docs.google.com/spreadsheet/pub?key=' . $this->sheet_id . '&output=csv&gid=' . $gid, 'r');

		if (!$csvfile) {
			echo ("Error reading a tab from Google Sheet!\n");
			return;
		}

		echo ("Building table '" . $table_name . "' from Google Sheet...\n");

		// Get the data from the CSV file
		$data = [];
		fgetcsv($csvfile, 10000, ",", '"', ""); // Skip the first line
		while (($csv = fgetcsv($csvfile, 10000, ",", '"', "")) !== false) {
			$data[] = $csv;
		}
		fclose($csvfile);

		if (!$data) {
			echo ("Tab '" . $table_name . "' is empty, table left untouched\n");
			return;
		}

		$columns_count = count($data[0]);
		$columns = [];
		$placeholders = [];
		for ($i = 0; $i < $columns_count; $i++) {
			$columns[] = 'col' . $i;
			$placeholders[] = ':col' . $i;
		}

		// Rebuild the table in a transaction: faster, and the site keeps the old data until the commit
		$this->db->beginTransaction();
		try {
			$this->db->exec('DROP TABLE IF EXISTS `' . $table_name . '`');
			$this->db->exec('CREATE TABLE `' . $table_name . '` (id INTEGER NOT NULL PRIMARY KEY, ' . implode(' VARCHAR(255), ', $columns) . ' VARCHAR(255))');
			$req = $this->db->prepare('INSERT INTO `' . $table_name . '` (' . implode(', ', $columns) . ') VALUES (' . implode(', ', $placeholders) . ')');
			foreach ($data as $row) {
				for ($i = 0; $i < $columns_count; $i++) {
					$req->bindValue(':col' . $i, $row[$i] ?? '');
				}
				$req->execute();
			}
			$this->db->commit();
		} catch (Exception $e) {
			$this->db->rollBack();
			throw $e;
		}

		echo ("DB table '" . $table_name . "' (re)-created from Google Sheet\n");
	}
}
