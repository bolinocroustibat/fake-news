<!DOCTYPE html>
<html lang="fr">

<?php
$actual_link = "https://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";

require_once __DIR__ . '/db/connect.php';
$db = db_connect();

// PAGINATION
$nb_news_page = 500;
$total_news = (int) $db->query('SELECT COUNT(*) FROM gen.generated')->fetchColumn();
$total_pages = max(1, (int) ceil($total_news / $nb_news_page));
$page = min(max(1, (int) ($_GET['page'] ?? 1)), $total_pages);

$req = $db->prepare('SELECT id, hash, sentence, pic_filename FROM gen.generated ORDER BY id DESC LIMIT :limit OFFSET :offset');
$req->bindValue(':limit', $nb_news_page, PDO::PARAM_INT);
$req->bindValue(':offset', ($page - 1) * $nb_news_page, PDO::PARAM_INT);
$req->execute();
$news = $req->fetchAll();
?>

<head>
	<?php include __DIR__ . '/header.php'; ?>
</head>

<body onload='$(".project-wrapper").css("visibility", "visible");'>

	<div id="main-wrapper">

		<h1>Le générateur de<span class="big_h1">fake news</span></h1>

		<h2>toutes les rumeurs</h2>

		<div id="pages">
			<?php
			// BOUTONS DE NAVIGATION
			if ($page > 1) { echo '<a href="liste.html?page=' . ($page - 1) . '">rumeurs suivantes</a> - '; }
			if ($page < $total_pages) { echo '<a href="liste.html?page=' . ($page + 1) . '">rumeurs précédentes</a>'; }
			?>
		</div>

		<ul>
			<?php foreach ($news as $row): ?>
				<li>Rumeur n°<?= (int) $row['id'] ?> :<a href="<?= e(rawurlencode($row['hash'])) ?>.html"><div class="project-wrapper"><img class="image" src="./photos/<?= e(rawurlencode($row['pic_filename'])) ?>" alt="" /><div class="project"><?= e($row['sentence']) ?></div><div class="site">adriencarpentier.com</div></div></a></li>
			<?php endforeach; ?>
		</ul>

	</div>

</body>

</html>
