<?php
require __DIR__ . '/lib.php';
$reg = preg_match('/^(in|us|uk|ca|au|ae)$/', (string)($_POST['region'] ?? '')) ? $_POST['region'] : 'in';
$back = $reg . '/contact/';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redir($back);
csrf_check();
if (clean('website') !== '') redir($back);
$name = clean('name', 80); $email = clean('email', 120); $phone = clean('phone', 20); $co = clean('company', 120); $budget = clean('budget', 40);
$msg = mb_substr(trim((string)($_POST['message'] ?? '')), 0, 1500);
$svc = implode(', ', array_slice(array_map(fn($s) => mb_substr(strip_tags((string)$s), 0, 40), (array)($_POST['services'] ?? [])), 0, 8));
if (!$name || !filter_var($email, FILTER_VALIDATE_EMAIL) || !$msg || ($phone !== '' && !preg_match('/^[0-9+\-\s()]{7,20}$/', $phone))) { flash('Please check your details and try again.'); redir($back); }
// light rate-limit: max 5 per hour per email
if ((int)q("SELECT COUNT(*) FROM enquiries WHERE email=? AND created > datetime('now','-1 hour')", [$email])->fetchColumn() >= 5) { flash('Too many requests. Please try again later.'); redir($back); }
q('INSERT INTO enquiries(name,email,phone,company,services,budget,message,region,created) VALUES(?,?,?,?,?,?,?,?,?)', [$name, $email, $phone, $co, $svc, $budget, $msg, $reg, now()]);
redir($back . '?sent=1');
