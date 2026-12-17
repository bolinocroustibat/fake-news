<?php

header('Content-Type: text/html; charset=utf-8');

require_once __DIR__ . '/generator.php';
require_once __DIR__ . '/twitter-codebird/codebird.php';

$ini = parse_ini_file(__DIR__ . '/config.ini');
$news = generate_and_save(db_connect());

$tweet = $news['sentence'] . ' https://adriencarpentier.com/fake-news/' . $news['hash'] . '.html';

\Codebird\Codebird::setConsumerKey($ini['twitter_consumer_key'], $ini['twitter_consumer_secret']);
$cb = \Codebird\Codebird::getInstance();
$cb->setToken($ini['twitter_access_token'], $ini['twitter_access_token_secret']);

$reply = $cb->statuses_update(['status' => $tweet]);

if ($reply) {
	echo 'Le tweet suivant a ete poste :<br />"' . htmlspecialchars($tweet) . '"';
} else { // CAREFUL : ERROR RETURN DOES NOT WORK
	echo "Erreur ! Le tweet n'a pas ete poste";
}
