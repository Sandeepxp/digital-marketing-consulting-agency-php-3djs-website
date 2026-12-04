<?php
require __DIR__ . '/lib.php';
$next = $_GET['next'] ?? $_POST['next'] ?? 'dashboard.php';
if (!preg_match('/^[a-z]+\.php(\?[\w=&%.\-]*)?$/i', $next) || str_starts_with($next, 'admin')) $next = 'dashboard.php';
if (me()) redir($next);
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check();
  $n = clean('name', 80); $e = strtolower(clean('email', 120)); $ph = clean('phone', 20); $p = (string)($_POST['pass'] ?? '');
  $mk = clean('market', 2) === 'us' ? 'us' : 'in';
  if (!$n || !filter_var($e, FILTER_VALIDATE_EMAIL)) $err = 'Enter a valid name and email.';
  elseif (strlen($p) < 8) $err = 'Password must be at least 8 characters.';
  elseif (q('SELECT 1 FROM users WHERE email=?', [$e])->fetch()) $err = 'This email is already registered — please log in.';
  else {
    q('INSERT INTO users(name,email,phone,pass,market,created) VALUES(?,?,?,?,?,?)', [$n, $e, $ph, password_hash($p, PASSWORD_DEFAULT), $mk, now()]);
    session_regenerate_id(true); $_SESSION['uid'] = (int)db()->lastInsertId();
    redir($next);
  }
}
head('Create account — ' . SITE);
?>
<main class="w auth"><form class="card" method="post">
  <h2>Create your account</h2><p class="mut sm">Raise queries, buy services and track orders.</p>
  <?php if ($err): ?><div class="msg err"><?= e($err) ?></div><?php endif; ?>
  <?= csrf_field() ?><input type="hidden" name="next" value="<?= e($next) ?>">
  <label>Name</label><input name="name" required value="<?= e($_POST['name'] ?? '') ?>">
  <label>Email</label><input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>">
  <label>Phone / WhatsApp</label><input name="phone" inputmode="tel" value="<?= e($_POST['phone'] ?? '') ?>">
  <label>Market</label><select name="market"><option value="in" <?= market() === 'in' ? 'selected' : '' ?>>India (₹)</option><option value="us" <?= market() === 'us' ? 'selected' : '' ?>>USA ($)</option></select>
  <label>Password (min 8)</label><input type="password" name="pass" required minlength="8">
  <button class="btn full" style="margin-top:16px">Create account</button>
  <p class="mut sm c" style="margin-top:14px">Already have an account? <a class="g1" href="login.php">Log in</a></p>
</form></main>
<?php foot(); ?>
