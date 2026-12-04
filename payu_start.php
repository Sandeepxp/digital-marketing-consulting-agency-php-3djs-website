<?php
// Step 1: build the signed PayU form from DB values (the amount is never taken from the browser) and auto-submit it.
require __DIR__ . '/payu_lib.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redir('index.php');
csrf_check();
$kind = ($_POST['t'] ?? '') === 'o' ? 'o' : 'b';
$id = (int)($_POST['id'] ?? 0);

if ($kind === 'b') {
  $r = q('SELECT * FROM bookings WHERE id=?', [$id])->fetch();
  if (!$r || !hash_equals($r['token'], (string)($_POST['k'] ?? ''))) { http_response_code(404); die('Not found'); }
  $amt = (int)$r['amount']; $m = $r['market']; $product = 'Strategy call'; $name = $r['name']; $email = $r['email']; $phone = $r['phone'];
  $back = 'pay.php?t=b&id=' . $id . '&k=' . $r['token'];
} else {
  $u = need();
  $r = q('SELECT * FROM orders WHERE id=? AND user_id=?', [$id, $u['id']])->fetch();
  if (!$r) { http_response_code(404); die('Not found'); }
  $amt = (int)$r['price']; $m = $r['market']; $product = (string)($r['pkg_name'] ?: 'Service'); $name = $u['name']; $email = $u['email']; $phone = (string)$u['phone'];
  $back = 'pay.php?t=o&id=' . $id;
}
if (!payu_on() || $m !== 'in') redir($back);                                   // PayU = INR only; USA keeps manual payment
if (in_array($r['status'], ['paid', 'called', 'converted', 'active', 'done'], true)) redir($back);

$txn = 'NX' . $kind . $id . 'x' . bin2hex(random_bytes(4));                  // <= 25 chars, unique per attempt
$amount = payu_amount($amt);
$first = payu_clean(explode(' ', trim($name))[0] ?? '', 60, 'Customer');
$prod = payu_clean($product . ' ' . ($kind === 'b' ? 'CALL' : 'ORD') . $id, 100, 'NorthlineX');
$mail = payu_clean($email, 50, 'na@northlinex.com');
$tel = substr(preg_replace('/\D/', '', $phone) ?? '', -10) ?: '9999999999';
q('INSERT INTO payments(txnid,kind,ref_id,amount,created,updated) VALUES(?,?,?,?,?,?)', [$txn, $kind, $id, $amount, now(), now()]);

$f = [
  'key' => setting('payu_key'), 'txnid' => $txn, 'amount' => $amount, 'productinfo' => $prod, 'firstname' => $first, 'email' => $mail, 'phone' => $tel,
  'surl' => site_url() . 'payu_return.php', 'furl' => site_url() . 'payu_return.php',
  'hash' => payu_request_hash($txn, $amount, $prod, $first, $mail),
];
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Redirecting to PayU…</title>
<style>body{font:16px system-ui,sans-serif;background:#040813;color:#c3cde6;display:grid;place-items:center;min-height:100vh;margin:0;text-align:center}a{color:#4de2ff}</style></head>
<body><form id="f" method="post" action="<?= e(payu_pay_url()) ?>"><?php foreach ($f as $k => $v) echo '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">'; ?>
<p>Taking you to PayU secure payment…</p><noscript><button>Continue to PayU</button></noscript></form>
<script>document.getElementById('f').submit()</script></body></html>
