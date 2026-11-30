<?php
// Minimal WP bootstrap for running PHP scripts against the local site: php wpcli.php script.php
$_SERVER['HTTP_HOST']='localhost:8080'; $_SERVER['REQUEST_URI']='/'; $_SERVER['SERVER_NAME']='localhost';
define('WP_USE_THEMES', false);
require __DIR__.'/site/wp-load.php';
require_once ABSPATH.'wp-admin/includes/admin.php';
foreach (array_slice($argv,1) as $f) require $f;
