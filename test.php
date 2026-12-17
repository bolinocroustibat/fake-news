<?php
require_once __DIR__ . '/db/connect.php';
require_once __DIR__ . '/class.person.php';
require_once __DIR__ . '/class.word.php';
require_once __DIR__ . '/class.sentence.php';

$db = db_connect();

if (isset($_GET['sentence_id']) && $_GET['sentence_id'] !== '') {
	$sentence_min = $sentence_max = (int) $_GET['sentence_id'];
} else {
	$sentence_min = 5;
	$sentence_max = 67;
}

// Create the character
$person = new Person($db);

// Create the fake news sentence
$sentence = new Sentence($db, $person, $sentence_min, $sentence_max);
$sentence_id = $sentence->getId();
$sentence_string = $sentence->getString();
?>
<!DOCTYPE html>
<html lang="fr">

<head>
	<meta charset="UTF-8" />
	<meta name="robots" content="noindex" />
</head>

<body>

	<form action="test.php" method="GET">

		<h3>Test de génération de rumeur de type ligne #<input type="number" name="sentence_id" value="<?= htmlspecialchars((string) $sentence_id) ?>" /> :</h3>
		<p><?= htmlspecialchars($sentence_string) ?></p>
		<input type="submit" value="re-tester avec cette ligne">

	</form>

	<form action="test.php" method="get">
		<input type="submit" value="re-tester au hasard">
	</form>

</body>

</html>
