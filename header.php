<?php
function e(?string $value): string
{
	return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

$meta_title = !empty($sentence) ? $sentence : 'Le générateur de fake news';
$meta_description = !empty($sentence) ? $sentence : 'Engendrez des rumeurs foireuses d’extrême-droite !';
$meta_image = !empty($picture)
	? 'https://adriencarpentier.com/fake-news/photos/' . rawurlencode($picture)
	: 'https://adriencarpentier.com/fake-news/style/background_470x314.jpg';
?>
<meta charset="UTF-8" />

<title>Le générateur de fake news</title>

<meta name="Description" content="<?= e($meta_description) ?>" />
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<meta property="og:locale" content="fr_FR">
<meta property="og:site_name" content="Le générateur de fake news" />
<meta property="og:type" content="website" />
<meta property="og:url" content="<?= e($actual_link) ?>" />
<meta property="og:title" content="<?= e($meta_title) ?>" />
<meta property="og:description" content="<?= e($meta_description) ?>" />
<meta property="og:image" content="<?= e($meta_image) ?>" />
<meta property="og:image:width" content="470" />
<meta property="og:image:height" content="314" />
<meta property="fb:app_id" content="1542429205992863" />

<link rel="apple-touch-icon" sizes="180x180" href="style/favicons/apple-touch-icon.png">
<link rel="icon" type="image/png" href="style/favicons/favicon-32x32.png" sizes="32x32">
<link rel="icon" type="image/png" href="style/favicons/favicon-16x16.png" sizes="16x16">
<link rel="manifest" href="style/favicons/manifest.json">
<link rel="mask-icon" href="style/favicons/safari-pinned-tab.svg" color="#5bbad5">
<link rel="shortcut icon" href="style/favicons/favicon.ico">
<meta name="msapplication-config" content="style/favicons/browserconfig.xml">
<meta name="theme-color" content="#ffffff">

<link href="style/normalize.css" rel="stylesheet" type="text/css" media="all">
<link href="style/style.css" rel="stylesheet" type="text/css" media="all">

<link href="https://fonts.googleapis.com/css?family=Anton" rel="stylesheet">

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
