<?php

class Person
{

	private $person_array; // Array with person name string and picture

	/**
	 * Pick a random person, or a random row (picture) of the given person if $name is found.
	 */
	public function __construct(PDO $db, ?string $name = null)
	{
		if ($name !== null) {
			$req = $db->prepare('SELECT * FROM PERSONNE WHERE name = :name ORDER BY RANDOM() LIMIT 1');
			$req->execute([':name' => $name]);
			$this->person_array = $req->fetch();
		}
		if (empty($this->person_array)) {
			$req = $db->query('SELECT * FROM PERSONNE ORDER BY RANDOM() LIMIT 1');
			$this->person_array = $req->fetch();
		}
	}

	/**
	 * @return string[] All distinct person names, sorted
	 */
	public static function listNames(PDO $db): array
	{
		return $db->query('SELECT DISTINCT name FROM PERSONNE ORDER BY name')->fetchAll(PDO::FETCH_COLUMN);
	}

	public function getArray(): array
	{
		return $this->person_array;
	}

	public function getName(): string
	{
		return $this->person_array[1];
	}

	public function getPicture(): string
	{
		return $this->person_array[2];
	}

	public function getHashtag(): string
	{
		return $this->person_array[3];
	}

	public function getGender(): string
	{
		return $this->person_array[4];
	}

}
