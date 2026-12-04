<?php
// Step 2: PayU posts the result here (browser redirect = surl/furl, and optional server webhook with ?hook=1).
// Runs WITHOUT a session on purpose; trust comes only from the signed hash + our own payments table.
define('NO_SESSION', 1);
require __DIR__ . '/payu_lib.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redir('index.php');
$res = payu_apply($_POST);
if (!empty($_GET['hook'])) { header('Content-Type: text/plain'); echo $res['ok'] ? 'OK' : 'IGNORED'; exit; }
header('Location: ' . $res['url'] . (str_contains($res['url'], '?') ? '&' : '?') . 'r=' . ($res['ok'] ? 'ok' : ($res['pending'] ? 'wait' : 'fail')), true, 303);
exit;
