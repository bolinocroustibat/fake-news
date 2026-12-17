<?php

class Word
{

	private $chosen_row;

	public function getString(): string
	{
		return $this->chosen_row[1];
	}

	/**
	 * Agreement of the word, for the "[...]" markers that follow it in the sentence:
	 * m, f, mp or fp, from the "agreement" column of the word list (or "gender" for PERSONNE), m by default.
	 */
	public function getAgreement(): string
	{
		$agreement = $this->chosen_row['agreement'] ?? $this->chosen_row['gender'] ?? null;
		return in_array($agreement, ['m', 'f', 'mp', 'fp'], true) ? $agreement : 'm';
	}

	public function __construct(PDO $db, string $table_name)
	{
		$req = $db->query('SELECT * FROM `' . $table_name . '` ORDER BY RANDOM() LIMIT 1');
		$this->chosen_row = $req->fetch();
	}
}
