<?php
// Local testing only:  php -S 127.0.0.1:8080 dev-router.php   (mimics .htaccess rewrites)
$p = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (preg_match('~^/(in|us|uk|ca|au|ae)(?:/(.*))?$~', $p, $m)) { $_GET['r'] = $m[1]; $_GET['p'] = $m[2] ?? ''; require __DIR__ . '/site.php'; return true; }
if ($p === '/sitemap.xml') { require __DIR__ . '/sitemap.php'; return true; }
return false;
