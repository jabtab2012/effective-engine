<?php
$p = __DIR__.'/site'.parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($p !== __DIR__.'/site/' && file_exists($p) && !is_dir($p)) return false;
if (is_dir($p) && file_exists(rtrim($p,'/').'/index.php')) { chdir(rtrim($p,'/')); require rtrim($p,'/').'/index.php'; return; }
chdir(__DIR__.'/site'); require __DIR__.'/site/index.php';
