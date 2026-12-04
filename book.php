<?php
require __DIR__ . '/lib.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redir('index.php');
csrf_check();
$back = preg_match('~^(in|us|uk|ca|au|ae)/book/$~', (string)($_POST['back'] ?? '')) ? $_POST['back'] : 'index.php';
if (clean('website') !== '') redir('index.php'); // honeypot
$m = clean('market', 2) === 'us' ? 'us' : 'in';
$name = clean('name', 80); $phone = clean('phone', 20); $email = clean('email', 120);
$biz = clean('business', 120); $budget = clean('budget', 40);
$date = clean('date', 10); $time = clean('time', 20);
$ok = $name && preg_match('/^[0-9+\-\s()]{7,20}$/', $phone) && filter_var($email, FILTER_VALIDATE_EMAIL) && $biz
   && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) && strtotime($date) !== false;
if (!$ok) { flash('Please check your details and try again.'); redir($back . ($back === 'index.php' ? '#book' : '')); }
$token = bin2hex(random_bytes(8));
q('INSERT INTO bookings(token,name,phone,email,business,budget,slot,market,amount,created) VALUES(?,?,?,?,?,?,?,?,?,?)',
  [$token, $name, $phone, $email, $biz, $budget, $date . ' ' . $time, $m, fee($m), now()]);
redir('pay.php?t=b&id=' . db()->lastInsertId() . '&k=' . $token);
