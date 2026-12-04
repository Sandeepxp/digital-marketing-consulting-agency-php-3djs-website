<?php
// Front controller for the public site:  /in/  /us/  /uk/  /ca/  /au/  /ae/  and the pages under each (see .htaccess).
require __DIR__ . '/inc/core.php';
require __DIR__ . '/inc/pages.php';
$r = strtolower((string)($_GET['r'] ?? '')); $p = trim((string)($_GET['p'] ?? ''), '/');
if (!isset(REGIONS[$r])) { $GLOBALS['RG'] = 'in'; $GLOBALS['PATH'] = ''; page_404(); exit; }
$GLOBALS['RG'] = $r; $GLOBALS['PATH'] = $p; remember_region($r);
$seg = $p === '' ? [] : explode('/', $p);
if ($p === '') page_home();
elseif ($seg[0] === 'solutions' && count($seg) === 1) page_solutions();
elseif ($seg[0] === 'solutions' && count($seg) === 2 && isset(SERVICES[$seg[1]]) && ($seg[1] !== 'usa-launch' || $r === 'us')) page_service($seg[1]);
elseif (count($seg) === 1 && in_array($seg[0], ['work', 'pricing', 'about', 'careers', 'contact', 'book'], true)) { ('page_' . $seg[0])(); }
elseif (count($seg) === 1 && in_array($seg[0], ['privacy', 'terms', 'refunds'], true)) page_legal($seg[0]);
else page_404();
