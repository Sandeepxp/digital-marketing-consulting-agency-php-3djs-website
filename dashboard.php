<?php
require __DIR__ . '/lib.php';
$u = need();
if ($u['role'] === 'admin') redir('admin.php');
$uid = (int)$u['id'];
$tab = $_GET['tab'] ?? 'home';
$m = $u['market'];

/* ---- actions ---- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check();
  $a = $_POST['a'] ?? '';
  if ($a === 'buy') {
    $id = (int)clean('pkg', 10); $p = q('SELECT * FROM packages WHERE id=? AND active=1', [$id])->fetch();
    if ($p && pkg_price($p, $m) !== null) {
      q('INSERT INTO orders(user_id,pkg,pkg_name,market,price,created) VALUES(?,?,?,?,?,?)', [$uid, (string)$id, $p['name'], $m, pkg_price($p, $m), now()]);
      redir('pay.php?t=o&id=' . db()->lastInsertId());
    }
    flash('That plan is not available in your market.'); redir('dashboard.php?tab=buy');
  }
  if ($a === 'query') {
    $s = clean('subject', 120); $b = clean('body', 3000);
    if ($s && $b) {
      q('INSERT INTO queries(user_id,subject,created,updated) VALUES(?,?,?,?)', [$uid, $s, now(), now()]);
      $qid = (int)db()->lastInsertId();
      q('INSERT INTO replies(query_id,user_id,is_admin,body,created) VALUES(?,?,0,?,?)', [$qid, $uid, $b, now()]);
      flash('Query raised — we will reply soon.'); redir('dashboard.php?tab=queries&q=' . $qid);
    }
    flash('Add a subject and message.'); redir('dashboard.php?tab=queries');
  }
  if ($a === 'reply') {
    $qid = (int)$_POST['qid']; $b = clean('body', 3000);
    if ($b && q('SELECT 1 FROM queries WHERE id=? AND user_id=?', [$qid, $uid])->fetch()) {
      q('INSERT INTO replies(query_id,user_id,is_admin,body,created) VALUES(?,?,0,?,?)', [$qid, $uid, $b, now()]);
      q("UPDATE queries SET status='open', updated=? WHERE id=?", [now(), $qid]);
    }
    redir('dashboard.php?tab=queries&q=' . $qid);
  }
  if ($a === 'profile') {
    $mk = clean('market', 2) === 'us' ? 'us' : 'in';
    q('UPDATE users SET name=?, phone=?, market=? WHERE id=?', [clean('name', 80) ?: $u['name'], clean('phone', 20), $mk, $uid]);
    $np = (string)($_POST['pass'] ?? '');
    if ($np !== '') {
      if (strlen($np) < 8) { flash('Password must be at least 8 characters.'); redir('dashboard.php?tab=profile'); }
      q('UPDATE users SET pass=? WHERE id=?', [password_hash($np, PASSWORD_DEFAULT), $uid]);
    }
    flash('Profile saved.'); redir('dashboard.php?tab=profile');
  }
  redir('dashboard.php');
}

$openQ = (int)q("SELECT COUNT(*) FROM queries WHERE user_id=? AND status!='closed'", [$uid])->fetchColumn();
$msg = flash();
head('Dashboard — ' . SITE, 'app');
$tabs = ['home' => 'Overview', 'buy' => 'Buy services', 'orders' => 'My orders', 'queries' => 'Queries', 'profile' => 'Profile'];
?>
<div class="shell">
<aside class="side"><?php foreach ($tabs as $k => $v) echo '<a class="' . ($tab === $k ? 'on' : '') . '" href="?tab=' . $k . '">' . $v . ($k === 'queries' && $openQ ? '<span class="n">' . $openQ . '</span>' : '') . '</a>'; ?></aside>
<main class="main">
<?php if ($msg): ?><div class="msg"><?= e($msg) ?></div><?php endif; ?>

<?php if ($tab === 'home'):
  $oc = q('SELECT status, COUNT(*) c FROM orders WHERE user_id=? GROUP BY status', [$uid])->fetchAll(PDO::FETCH_KEY_PAIR);
  $recent = q('SELECT * FROM orders WHERE user_id=? ORDER BY id DESC LIMIT 5', [$uid])->fetchAll(); ?>
  <h2>Hi, <?= e(explode(' ', $u['name'])[0]) ?> 👋</h2>
  <div class="grid g4">
    <div class="card stat"><b><?= (int)($oc['active'] ?? 0) ?></b><span>Active services</span></div>
    <div class="card stat"><b><?= (int)($oc['pending'] ?? 0) ?></b><span>Awaiting payment / verification</span></div>
    <div class="card stat"><b><?= $openQ ?></b><span>Open queries</span></div>
    <div class="card stat"><b><?= (int)($oc['done'] ?? 0) ?></b><span>Completed</span></div>
  </div>
  <div class="inl" style="margin:20px 0"><a class="btn" href="?tab=buy">Buy a service</a><a class="btn g" href="?tab=queries">Raise a query</a></div>
  <h3 style="margin-bottom:10px">Recent orders</h3>
  <?php if (!$recent): ?><p class="mut">No orders yet. Pick a plan from “Buy services”.</p><?php else: ?>
  <div class="tw"><table><tr><th>#</th><th>Service</th><th>Price</th><th>Status</th></tr>
  <?php foreach ($recent as $o) echo '<tr><td>' . $o['id'] . '</td><td>' . e($o['pkg_name'] ?: $o['pkg']) . '</td><td>' . money((int)$o['price'], $o['market']) . '/mo</td><td>' . badge($o['status']) . '</td></tr>'; ?>
  </table></div><?php endif; ?>

<?php elseif ($tab === 'buy'): $sel = (int)($_GET['p'] ?? 0); ?>
  <h2>Buy services <span class="mut sm">· <?= $m === 'us' ? 'USA ($)' : 'India (₹)' ?> pricing — change in Profile</span></h2>
  <div class="grid g3">
  <?php foreach (packages() as $p): $price = pkg_price($p, $m); if ($price === null) continue; $spend = $p['spend_' . $m]; ?>
    <div class="card pc<?= $sel === (int)$p['id'] || $p['hot'] ? ' hot' : '' ?>">
      <?php if ($p['image']): ?><img class="pimg" src="<?= e($p['image']) ?>" alt="" loading="lazy"><?php endif; ?>
      <span class="mut sm"><?= e($p['grp']) ?></span>
      <h3><?= e($p['name']) ?></h3>
      <div class="amt"><?= money($price, $m) ?><small> / month</small></div>
      <?php if ($spend || $p['roas']): ?><div class="meta"><?php if ($spend) echo '<div><span>Ad spend</span><b>' . e($spend) . '</b></div>'; if ($p['roas']) echo '<div><span>Target ROAS</span><b>' . e($p['roas']) . '</b></div>'; ?></div><?php endif; ?>
      <ul class="ticks"><?php foreach (array_filter(array_map('trim', explode("\n", (string)$p['feats']))) as $f) echo '<li>' . e($f) . '</li>'; ?></ul>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="a" value="buy"><input type="hidden" name="pkg" value="<?= (int)$p['id'] ?>"><button class="btn full">Buy now</button></form>
    </div>
  <?php endforeach; ?></div>

<?php elseif ($tab === 'orders'):
  $os = q('SELECT * FROM orders WHERE user_id=? ORDER BY id DESC', [$uid])->fetchAll(); ?>
  <h2>My orders</h2>
  <?php if (!$os): ?><p class="mut">No orders yet.</p><?php else: ?><div class="tw"><table><tr><th>#</th><th>Service</th><th>Price</th><th>Status</th><th>Date</th><th></th></tr>
  <?php foreach ($os as $o): ?><tr><td><?= $o['id'] ?></td><td><?= e($o['pkg_name'] ?: $o['pkg']) ?></td><td><?= money((int)$o['price'], $o['market']) ?></td><td><?= badge($o['status']) ?></td><td><?= ago($o['created']) ?></td>
  <td><?= in_array($o['status'], ['pending'], true) ? '<a class="btn s" href="pay.php?t=o&id=' . $o['id'] . '">' . ($o['utr'] ? 'View payment' : 'Pay now') . '</a>' : '' ?></td></tr><?php endforeach; ?></table></div><?php endif; ?>

<?php elseif ($tab === 'queries'):
  $qid = (int)($_GET['q'] ?? 0);
  $qr = $qid ? q('SELECT * FROM queries WHERE id=? AND user_id=?', [$qid, $uid])->fetch() : null;
  if ($qr): $rs = q('SELECT * FROM replies WHERE query_id=? ORDER BY id', [$qid])->fetchAll(); ?>
    <p><a class="mut" href="?tab=queries">← All queries</a></p>
    <h2><?= e($qr['subject']) ?> <?= badge($qr['status']) ?></h2>
    <div class="th"><?php foreach ($rs as $r): ?><div class="bub<?= $r['is_admin'] ? ' ad' : '' ?>"><small><?= $r['is_admin'] ? 'NorthlineX team' : 'You' ?> · <?= ago($r['created']) ?></small><?= nl2br(e($r['body'])) ?></div><?php endforeach; ?></div>
    <?php if ($qr['status'] !== 'closed'): ?><form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="a" value="reply"><input type="hidden" name="qid" value="<?= $qid ?>"><textarea name="body" placeholder="Write a reply…" required maxlength="3000"></textarea><button class="btn" style="margin-top:10px">Send</button></form><?php endif; ?>
  <?php else: $qs = q('SELECT * FROM queries WHERE user_id=? ORDER BY updated DESC', [$uid])->fetchAll(); ?>
    <h2>Queries</h2>
    <form method="post" class="card" style="margin-bottom:20px"><?= csrf_field() ?><input type="hidden" name="a" value="query">
      <h3>Raise a new query</h3><label>Subject</label><input name="subject" required maxlength="120" placeholder="e.g. Need help with Meta ads for my store">
      <label>Details</label><textarea name="body" required maxlength="3000"></textarea><button class="btn" style="margin-top:10px">Submit query</button></form>
    <?php if ($qs): ?><div class="tw"><table><tr><th>Subject</th><th>Status</th><th>Updated</th></tr>
    <?php foreach ($qs as $r) echo '<tr><td><a class="g1" href="?tab=queries&q=' . $r['id'] . '">' . e($r['subject']) . '</a></td><td>' . badge($r['status']) . '</td><td>' . ago($r['updated']) . '</td></tr>'; ?></table></div><?php endif; ?>
  <?php endif; ?>

<?php else: /* profile */ ?>
  <h2>Profile</h2>
  <form method="post" class="card" style="max-width:480px"><?= csrf_field() ?><input type="hidden" name="a" value="profile">
    <label>Name</label><input name="name" value="<?= e($u['name']) ?>" required>
    <label>Email</label><input value="<?= e($u['email']) ?>" disabled>
    <label>Phone / WhatsApp</label><input name="phone" value="<?= e($u['phone']) ?>">
    <label>Market</label><select name="market"><option value="in" <?= $m === 'in' ? 'selected' : '' ?>>India (₹)</option><option value="us" <?= $m === 'us' ? 'selected' : '' ?>>USA ($)</option></select>
    <label>New password (leave blank to keep)</label><input type="password" name="pass" minlength="8" autocomplete="new-password">
    <button class="btn" style="margin-top:14px">Save</button></form>
<?php endif; ?>
</main></div>
<?php foot(); ?>
