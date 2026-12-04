<?php
// Payment instructions page for both ₹99 bookings (t=b, guest via token) and service orders (t=o, logged-in owner)
require __DIR__ . '/payu_lib.php';
$t = ($_GET['t'] ?? '') === 'o' ? 'o' : 'b';
$id = (int)($_GET['id'] ?? 0);
if ($t === 'b') {
  $r = q('SELECT * FROM bookings WHERE id=?', [$id])->fetch();
  if (!$r || !hash_equals($r['token'], (string)($_GET['k'] ?? ''))) { http_response_code(404); die('Not found'); }
  $m = $r['market']; $amt = (int)$r['amount']; $ref = 'CALL' . $id; $title = 'Strategy call';
  $self = "pay.php?t=b&id=$id&k=" . $r['token'];
} else {
  $u = need();
  $r = q('SELECT * FROM orders WHERE id=? AND user_id=?', [$id, $u['id']])->fetch();
  if (!$r) { http_response_code(404); die('Not found'); }
  $m = $r['market']; $amt = (int)$r['price']; $ref = 'ORD' . $id; $title = $r['pkg_name'] ?: 'Service';
  $self = "pay.php?t=o&id=$id";
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check();
  $utr = clean('utr', 40);
  if (strlen($utr) < 6) flash('Enter a valid UTR / transaction ID.');
  else {
    if ($t === 'b') q("UPDATE bookings SET utr=?, status='paid_claimed' WHERE id=? AND status IN ('pending','paid_claimed')", [$utr, $id]);
    else q("UPDATE orders SET utr=?, status='pending' WHERE id=?", [$utr, $id]);
    flash('Thanks! We\'ll verify your payment shortly' . ($t === 'b' ? ' and confirm your call on WhatsApp.' : ' and activate your service.'));
  }
  redir($self);
}
$paid = in_array($r['status'], ['paid', 'called', 'converted', 'active', 'done'], true);
$msg = flash(); $rp = (string)($_GET['r'] ?? '');
if ($rp === 'ok') $msg = 'Payment received via PayU ✓';
elseif ($rp === 'fail') $msg = 'Payment failed or was cancelled — nothing was confirmed. You can try again below.';
elseif ($rp === 'wait') $msg = 'Your payment is pending with the bank. This page will show “paid” as soon as PayU confirms it.';
head('Payment — ' . SITE);
$upi = 'upi://pay?pa=' . rawurlencode(upi_id()) . '&pn=' . rawurlencode(setting('upi_name', UPI_NAME)) . '&am=' . $amt . '&cu=INR&tn=' . $ref;
?>
<main class="w auth" style="max-width:520px">
  <div class="card">
    <span class="kick"><?= e($title) ?></span>
    <h2><?= money($amt, $m) ?> <span class="mut sm">· ref <?= $ref ?></span></h2>
    <?php if ($msg): ?><div class="msg<?= $rp === 'fail' ? ' err' : '' ?>"><?= e($msg) ?></div><?php endif; ?>
    <?php if ($t === 'b'): ?><p class="mut" style="margin-top:8px">Call slot: <b><?= e($r['slot']) ?></b> · <?= e($r['name']) ?></p><?php endif; ?>
    <p style="margin-top:10px">Status: <?= badge($r['status']) ?></p>
    <?php if ($paid): ?>
      <div class="msg">Payment confirmed ✓ <?= $t === 'b' ? 'We will call you at your slot.' : 'Your service is being set up.' ?></div>
    <?php else: ?>
      <hr style="border:0;border-top:1px solid var(--line);margin:18px 0">
      <?php $pu = $m === 'in' && payu_on(); if ($pu): ?>
        <form method="post" action="payu_start.php"><?= csrf_field() ?><input type="hidden" name="t" value="<?= $t ?>"><input type="hidden" name="id" value="<?= $id ?>"><?= $t === 'b' ? '<input type="hidden" name="k" value="' . e($r['token']) . '">' : '' ?>
          <button class="btn full">Pay ₹<?= indian($amt) ?> securely</button></form>
        <p class="mut sm c" style="margin:10px 0 0">UPI · Cards · Net banking — secured by PayU</p>
        <details style="margin-top:16px"><summary class="mut sm" style="cursor:pointer">Prefer to pay manually via UPI?</summary><div style="margin-top:12px">
      <?php endif; ?>
      <?php if ($m === 'in'): ?>
        <p><b>1.</b> Pay <b>₹<?= indian($amt) ?></b> to UPI ID:</p>
        <p class="inl" style="margin:8px 0"><code style="font-size:1.05rem"><?= e(upi_id()) ?></code> <button type="button" class="btn g s" data-copy="<?= e(upi_id()) ?>">Copy</button></p>
        <a class="btn full" href="<?= e($upi) ?>">Open UPI app (mobile)</a>
      <?php else: ?>
        <p><b>1.</b> <?= e(intl_pay()) ?> — amount <b>$<?= number_format($amt) ?></b>, note: <b><?= $ref ?></b></p>
      <?php endif; ?>
      <p style="margin-top:16px"><b>2.</b> Enter the UTR / transaction ID:</p>
      <form method="post"><?= csrf_field() ?><input name="utr" placeholder="e.g. 4125xxxxxxxx" value="<?= e($r['utr']) ?>" required maxlength="40"><button class="btn full" style="margin-top:12px">I've paid — confirm</button></form>
      <?php if ($pu): ?></div></details><?php endif; ?>
    <?php endif; ?>
    <p class="mut sm" style="margin-top:16px">Need help? <a class="g1" href="https://wa.me/<?= e(whatsapp()) ?>">WhatsApp us</a><?= $t === 'b' ? ' · <a class="g1" href="register.php">Create your free dashboard</a>' : '' ?></p>
  </div>
</main>
<?php foot(); ?>
