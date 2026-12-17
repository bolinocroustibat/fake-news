<!DOCTYPE html>
<html lang="fr">

<?php

$actual_link = "https://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";
$site_url = 'https://adriencarpentier.com/fake-news/';

require_once __DIR__ . '/db/connect.php';
require_once __DIR__ . '/class.person.php';
$db = db_connect();
$person_names = Person::listNames($db);

// RECUPERATION DES DONNEES EN CAS DE CHARGEMENT DE LA PAGE AVEC HASH
if (!empty($_GET['hash'])) {
	$hash = $_GET['hash'];
	$req = $db->prepare('SELECT sentence, pic_filename FROM gen.generated WHERE hash = :hash LIMIT 1');
	$req->execute([':hash' => $hash]);
	$rep = $req->fetch();
	if ($rep) {
		$sentence = $rep['sentence'];
		$picture = $rep['pic_filename'];
	}
}
$has_news = !empty($sentence) && !empty($picture);
?>

<head>

	<?php include __DIR__ . '/header.php'; ?>

	<script>
		const SITE_URL = <?= json_encode($site_url) ?>;

		function update_share_links(sentence, hash) {
			const url = SITE_URL + hash + '.html';
			$('#ShareFacebook').attr('href', 'https://www.facebook.com/sharer/sharer.php?u=' + encodeURIComponent(url));
			$('#ShareTwitter').attr('href', 'https://twitter.com/intent/tweet?text=' + encodeURIComponent(sentence) + '&url=' + encodeURIComponent(url));
		}

		let generating = false;

		function generate_data() {
			if (generating) {
				return;
			}
			generating = true;
			$('.project, .site').fadeOut();
			$('.image').fadeOut(function () { // when the image is hidden, launch the ajax call
				$.ajax({
					type: 'POST',
					url: 'generate.php',
					data: { person: $('#person').val() },
					dataType: 'json',
					complete: function () {
						generating = false;
					},
					success: function (data) {
						$('.image').attr('src', './photos/' + data.picture);
						$('.project').text(data.sentence);
						history.replaceState(null, '', data.hash + '.html'); // change l'URL dynamiquement
						update_share_links(data.sentence, data.hash);
						$('.project-wrapper, .share-wrapper').css('visibility', 'visible');
						$('.image, .project, .site').fadeIn();
					}
				});
			});
		}

		$(function () {
			// Generate a news right away on the home page
			if (!<?= json_encode($has_news) ?>) {
				generate_data();
			}
			// Space bar generates a news (except when a form field has the focus: it already handles the key)
			$(document).on('keydown', function (event) {
				if (event.code === 'Space' && !$(event.target).is('input, select, textarea, button, a')) {
					event.preventDefault();
					generate_data();
				}
			});
		});
	</script>

</head>

<body>

	<div id="main-wrapper">

		<h1>Le générateur de<span class="big_h1">fake news</span>d'extrême-droite</h1>

		<div class="controls">
			<input type="button" onClick="generate_data()" value="engendrer une rumeur foireuse" title="ou appuyez sur Espace">
			<select id="person" aria-label="Cible de la rumeur">
				<option value="">sur n'importe qui</option>
				<?php foreach ($person_names as $name): ?>
					<option value="<?= e($name) ?>">sur <?= e($name) ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<div class="project-wrapper"<?= $has_news ? '' : ' style="visibility:hidden;"' ?>>
			<img class="image" src="<?= $has_news ? './photos/' . e(rawurlencode($picture)) : '' ?>" alt="" />
			<div class="project"><?= $has_news ? e($sentence) : '' ?></div>
			<div class="site">adriencarpentier.com</div>
		</div>
		<div class="share-wrapper"<?= $has_news ? ' style="visibility:visible;"' : '' ?>>
			<?php $share_url = $has_news ? $site_url . rawurlencode($hash) . '.html' : $site_url; ?>
			<a id="ShareFacebook" target="_blank" rel="noopener" href="https://www.facebook.com/sharer/sharer.php?u=<?= e(rawurlencode($share_url)) ?>">Partager sur Facebook</a><a id="ShareTwitter" target="_blank" rel="noopener" href="https://twitter.com/intent/tweet?<?= e(http_build_query(['text' => $has_news ? $sentence : 'Le générateur de fake news', 'url' => $share_url])) ?>">Partager sur Twitter</a>
		</div>

	</div>

	<div id="bottom-right-wrapper">
		Suivez <a href="https://twitter.com/_RealFakeNews">@_RealFakeNews</a> sur Twitter
	</div>

</body>

</html>
