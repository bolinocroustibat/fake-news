<?php

class Sentence
{

	private $db;
	private $person;
	private $sentence_id;
	private $sentence_string;

	public function __construct(PDO $db, Person $person, ?int $min_line = null, ?int $max_line = null)
	{
		$this->db = $db;
		$this->person = $person;

		if (($min_line === null) && ($max_line === null)) {
			// If there is no specific sentence range ID wanted...
			// ...choose a random row from the DB
			$req = $db->query('SELECT * FROM phrases ORDER BY RANDOM() LIMIT 1');
		} else {
			$req = $db->prepare('SELECT * FROM phrases WHERE id BETWEEN :min AND :max ORDER BY RANDOM() LIMIT 1');
			$req->execute([':min' => $min_line ?? $max_line, ':max' => $max_line ?? $min_line]);
		}
		$res = $req->fetch();
		if ($res) {
			$this->sentence_id = (int) $res[0];
			$sentence_string = $this->create($res);
			$this->sentence_string = $this->correct($sentence_string);
		} else {
			$this->sentence_id = null;
			$this->sentence_string = "ERREUR, CETTE STRUCTURE DE PHRASE N'EST PAS DEFINIE";
		}
	}

	public function getId(): ?int
	{
		return $this->sentence_id;
	}

	public function getString(): string
	{
		return $this->sentence_string;
	}

	private function create(array $sentence_struc): string
	{
		// Get all tables names
		$req = $this->db->query('SELECT name FROM table_names');
		$res = $req->fetchAll();
		$table_names = array();
		foreach ($res as $row) {
			$table_names[] = $row[0];
		}

		$sentence_string = '';
		$agreement = 'm'; // agreement of the last word picked in a word list, for the "[...]" markers
		$i = 1;
		while (isset($sentence_struc[$i])) { // on éxécute la boucle tant qu'on n'a pas une cellule vide
			if ($sentence_struc[$i] == "SELF") {
				// the word to add is the character name
				$string = $this->person->getName();
			} elseif ($sentence_struc[$i] == "SELFGATE") {
				// the word to add is the character hashtag
				$string = $this->person->getHashtag();
			} elseif (in_array($sentence_struc[$i], $table_names)) {
				// si il s'agit d'un code de mot parmi ceux dont le nombre et le genre doivent être déterminés
				$word = new Word($this->db, $sentence_struc[$i]); // on instancie le mot, choisi dans la table en question
				$string = $word->getString();
				$agreement = $word->getAgreement();
			} else { // si l'élément est inconnu, c'est que c'est un mot et pas un code !
				$string = self::applyAgreement((string) $sentence_struc[$i], $agreement);
			}
			$sentence_string = $this->addStringToSentence($sentence_string, $i, $string);
			$i++;
		};
		return $sentence_string;
	}

	private function addStringToSentence(string $sentence_string, int $i, string $string): string
	{
		if (($sentence_string === '') || (substr($sentence_string, -3) == "“") || (substr($string, 0, 1) == ".") || (substr($string, 0, 1) == ",") || (substr($string, 0, 3) == "”")) { // pas d'espace avant si c'est le premier mot de la phrase, si le mot précédent se termine par un guillemet ouvrant, ou si le mot suivant est un point ou une virgule ou un guillemet fermant
			$sentence_string = $sentence_string . $string;
		} else {
			$sentence_string = $sentence_string . ' ' . $string;
		}
		return $sentence_string;
	}

	private function correct(string $sentence_string): string
	{
		// Gender markers, always agreeing with the person (SELF): "aperçu·e", "{il|elle}"
		$sentence_string = $this->applyGender($sentence_string, $this->person->getGender() === 'f');

		// Strip spaces at the beginning and end of the sentence
		$sentence_string = trim($sentence_string);

		// Replace multiple spaces by a single space
		$sentence_string = preg_replace('/\s+/', ' ', $sentence_string);

		// Remove spaces before punctuation
		$sentence_string = preg_replace('/\s([.,)])/u', '$1', $sentence_string);

		// Remove spaces after punctuation
		$sentence_string = preg_replace('/([(])\s/u', '$1', $sentence_string);

		$correction_array = array(
			" à le " => " au ",
			" à les " => " aux ",
			" de de " => " de ",
			" de des " => " des ",
			" de le " => " du ",
			" de les " => " des ",
			" en la " => " en ",
			" en le " => " en ",
			" en les " => " en ",
			" le la " => " la ",
			" le le " => " le ",
			" le les " => " les ",
			" un l'" => " un ",
			" un l’" => " un ",
			" un la " => " une ",
			" un le " => " un ",
			" un les " => " des ",
			" son la " => " sa ",
			" son le " => " son ",
			" son l'" => " son ",
			" son l’" => " son ",
			" son les " => " ses ",
		);

		// Apply contractions
		$sentence_string = strtr($sentence_string, $correction_array);

		// Handle replacements involving vowels
		// ("Y" only when followed by a consonant: "d’Yves" but "de Yaël", "du Yémen")
		$sentence_string = preg_replace_callback('/(?<!\p{L})(de|que|lorsque|puisque|jusque|la|le|De|Que|Lorsque|Puisque|Jusque|La|Le) ([aâeêéèiîoôuAÂEÊÉÈIÎOU]|[yY](?![aâeêéèiîoôuy]))/u', function ($matches) {
			return substr($matches[1], 0, -1) . '’' . $matches[2];
		}, $sentence_string);

		// Uppercase the first char, or the second one if the first char is a double quote
		// (multibyte functions: a byte-based substr would split accented chars like "ç")
		$first_char = mb_substr($sentence_string, 0, 1);
		if (in_array($first_char, ['“', '"'], true)) {
			$sentence_string = $first_char . $this->frenchUcfirst(mb_substr($sentence_string, 1));
		} else {
			$sentence_string = $this->frenchUcfirst($sentence_string);
		}

		// Uppercase after a strong punctuation inside the sentence ("dévisse ! Prise en flagrant délit"),
		// but not after an ellipsis, where the sentence goes on ("François Bayrou... ou doit-on dire")
		$sentence_string = preg_replace_callback('/([.!?]+ )(\p{Ll})/u', function ($matches) {
			return str_contains($matches[1], '..') ? $matches[0] : $matches[1] . mb_strtoupper($matches[2]);
		}, $sentence_string);

		return $sentence_string;
	}

	/**
	 * Resolve the gender markers of the content:
	 * - "{masculine|feminine}" for any form: "{il|elle}", "{amateur|amatrice}"
	 * - "·e" when the feminine just adds an "e": "aperçu·e", "atteint·e du SIDA"
	 */
	public static function applyGender(string $string, bool $feminine): string
	{
		$string = preg_replace_callback('/\{([^{}|]*)\|([^{}|]*)\}/u', function ($matches) use ($feminine) {
			return $feminine ? $matches[2] : $matches[1];
		}, $string);
		return preg_replace('/(?<=\p{L})·e(?!\p{L})/u', $feminine ? 'e' : '', $string);
	}

	/**
	 * Resolve the "[...]" markers, which agree with the last word picked in a word list (never with SELF):
	 * - "[singular|plural]": "[balance|balancent]"
	 * - "[m|f|mp|fp]": "[convaincu|convaincue|convaincus|convaincues]"
	 */
	public static function applyAgreement(string $string, string $agreement): string
	{
		return preg_replace_callback('/\[([^\[\]]*)\]/u', function ($matches) use ($agreement) {
			$forms = explode('|', $matches[1]);
			if (count($forms) === 2) {
				return in_array($agreement, ['mp', 'fp'], true) ? $forms[1] : $forms[0];
			}
			if (count($forms) === 4) {
				return $forms[array_search($agreement, ['m', 'f', 'mp', 'fp'], true)];
			}
			return $matches[0];
		}, $string);
	}

	private function frenchUcfirst(string $string): string
	{
		return mb_strtoupper(mb_substr($string, 0, 1)) . mb_substr($string, 1);
	}
}
