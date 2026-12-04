<?php
declare(strict_types=1);
/**
 * PayU (India) hosted-checkout helpers — hash formulas per https://docs.payu.in/docs/generate-hash-payu-hosted
 *   request : sha512(key|txnid|amount|productinfo|firstname|email|udf1..udf5||||||SALT)
 *   response: sha512(SALT|status||||||udf5..udf1|email|firstname|productinfo|amount|txnid|key)   (additionalCharges| prefix if sent)
 */
require_once __DIR__ . '/lib.php';

function payu_on(): bool { return setting('payu_on') === '1' && setting('payu_key') !== '' && setting('payu_salt') !== ''; }
function payu_live(): bool { return setting('payu_mode', 'test') === 'live'; }
function payu_pay_url(): string { return payu_live() ? 'https://secure.payu.in/_payment' : 'https://test.payu.in/_payment'; }
function payu_verify_url(): string { return payu_live() ? 'https://info.payu.in/merchant/postservice.php?form=2' : 'https://test.payu.in/merchant/postservice?form=2'; }

/** Absolute site URL with trailing slash (PayU needs full surl/furl). Override in Admin -> Settings if auto-detect is wrong. */
function site_url(): string {
  $o = rtrim(setting('site_url'), '/');
  if ($o !== '') return $o . '/';
  $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
  return ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . base();
}
/** PayU only accepts letters, digits and - _ @ ( ) / space . in these fields */
function payu_clean(string $s, int $max, string $fallback = ''): string {
  $s = trim(preg_replace('/[^A-Za-z0-9 _@().\/-]/', '', $s) ?? '');
  return $s === '' ? $fallback : substr($s, 0, $max);
}
function payu_amount(int $amt): string { return number_format($amt, 2, '.', ''); }

function payu_request_hash(string $txnid, string $amount, string $product, string $first, string $email): string {
  return hash('sha512', setting('payu_key') . "|$txnid|$amount|$product|$first|$email|||||||||||" . setting('payu_salt'));
}
function payu_response_hash(array $p, string $txnid): string {
  $f = fn(string $k): string => (string)($p[$k] ?? '');
  $seq = setting('payu_salt') . '|' . $f('status') . '||||||' . implode('|', [$f('udf5'), $f('udf4'), $f('udf3'), $f('udf2'), $f('udf1'), $f('email'), $f('firstname'), $f('productinfo'), $f('amount'), $txnid, setting('payu_key')]);
  if ($f('additionalCharges') !== '') $seq = $f('additionalCharges') . '|' . $seq;
  return hash('sha512', $seq);
}

/** Where to send the customer after PayU: back to the payment page (booking via token, order via login). */
function payu_dest(array $pay): string {
  if ($pay['kind'] === 'b') {
    $tok = (string)q('SELECT token FROM bookings WHERE id=?', [$pay['ref_id']])->fetchColumn();
    return 'pay.php?t=b&id=' . (int)$pay['ref_id'] . '&k=' . $tok;
  }
  return 'pay.php?t=o&id=' . (int)$pay['ref_id'];
}
/** Server-to-server double check. Returns PayU's status string, or null if PayU could not be reached. */
function payu_verify(string $txnid): ?string {
  $key = setting('payu_key'); $cmd = 'verify_payment';
  $body = http_build_query(['key' => $key, 'command' => $cmd, 'var1' => $txnid, 'hash' => hash('sha512', "$key|$cmd|$txnid|" . setting('payu_salt'))]);
  $ctx = stream_context_create(['http' => ['method' => 'POST', 'timeout' => 5, 'ignore_errors' => true, 'header' => "Content-Type: application/x-www-form-urlencoded\r\nAccept: application/json\r\n", 'content' => $body]]);
  $r = @file_get_contents(payu_verify_url(), false, $ctx);
  $j = $r ? json_decode($r, true) : null;
  $st = $j['transaction_details'][$txnid]['status'] ?? null;
  return is_string($st) ? strtolower($st) : null;
}
function payu_log(int $id, string $status, string $note, ?string $mih = null): void {
  // never downgrade a payment that already succeeded (late failure webhooks etc.)
  q("UPDATE payments SET status=CASE WHEN status='success' THEN status ELSE ? END, mihpayid=COALESCE(?,mihpayid), note=?, updated=? WHERE id=?", [$status, $mih, mb_substr($note, 0, 200), now(), $id]);
}
/**
 * Handles the POST PayU sends to surl/furl (browser) and to the webhook. Safe to call repeatedly (idempotent).
 * @return array{ok:bool,pending:bool,url:string}
 */
function payu_apply(array $p): array {
  $res = ['ok' => false, 'pending' => false, 'url' => 'index.php'];
  $txn = (string)($p['txnid'] ?? '');
  if (!preg_match('/^[A-Za-z0-9]{6,25}$/', $txn)) return $res;
  $pay = q('SELECT * FROM payments WHERE txnid=?', [$txn])->fetch();
  if (!$pay) return $res;
  $res['url'] = payu_dest($pay);
  $f = fn(string $k): string => (string)($p[$k] ?? '');

  if (!hash_equals(payu_response_hash($p, $txn), strtolower($f('hash')))) { payu_log((int)$pay['id'], 'rejected', 'hash mismatch'); return $res; }
  if (abs((float)$f('amount') - (float)$pay['amount']) > 0.001 || ($f('key') !== '' && $f('key') !== setting('payu_key'))) { payu_log((int)$pay['id'], 'rejected', 'amount/key mismatch'); return $res; }

  $status = strtolower($f('status'));
  $mih = $f('mihpayid') ?: null;
  if ($status !== 'success') {
    payu_log((int)$pay['id'], $status ?: 'failed', trim($f('error_Message') . ' ' . $f('field9')), $mih);
    $res['pending'] = $status === 'pending';
    return $res;
  }
  $v = payu_verify($txn);                       // null = PayU API unreachable -> the signed response above is still trusted
  if ($v !== null && $v !== 'success') { payu_log((int)$pay['id'], 'rejected', 'verify API says ' . $v, $mih); return $res; }

  payu_log((int)$pay['id'], 'success', 'ok ' . $f('mode') . ' ' . $f('bank_ref_num'), $mih);
  $ref = 'PAYU ' . ($mih ?: $txn);
  if ($pay['kind'] === 'b') q("UPDATE bookings SET status='paid', utr=? WHERE id=? AND status IN ('pending','paid_claimed')", [$ref, $pay['ref_id']]);
  else q("UPDATE orders SET status='paid', utr=? WHERE id=? AND status='pending'", [$ref, $pay['ref_id']]);
  $res['ok'] = true;
  return $res;
}
