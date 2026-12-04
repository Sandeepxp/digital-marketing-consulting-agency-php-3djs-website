<?php
require __DIR__ . '/lib.php';
if ($u = me()) redir($u['role'] === 'admin' ? 'admin.php' : 'dashboard.php');
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check();
  $r = q('SELECT * FROM users WHERE email=?', [strtolower(clean('email', 120))])->fetch();
  if ($r && password_verify((string)($_POST['pass'] ?? ''), $r['pass'])) {
    session_regenerate_id(true); $_SESSION['uid'] = (int)$r['id'];
    redir($r['role'] === 'admin' ? 'admin.php' : 'dashboard.php');
  }
  usleep(600000); $err = 'Wrong email or password.';
}
head('Login — ' . SITE);
?>
<main class="w auth"><form class="card" method="post">
  <h2>Welcome back</h2>
  <?php if ($err): ?><div class="msg err"><?= e($err) ?></div><?php endif; ?>
  <?= csrf_field() ?>
  <label>Email</label><input type="email" name="email" required autofocus>
  <label>Password</label><input type="password" name="pass" required>
  <button class="btn full" style="margin-top:16px">Log in</button>
  <p class="mut sm c" style="margin-top:14px">New here? <a class="g1" href="register.php">Create account</a></p>
</form></main>
<?php foot(); ?>
