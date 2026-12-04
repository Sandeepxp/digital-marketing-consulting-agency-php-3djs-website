<?php
require __DIR__ . '/payu_lib.php';
$u = need('admin');
$tab = $_GET['tab'] ?? 'home';
const BST = ['pending', 'paid_claimed', 'paid', 'called', 'converted', 'lost'];
const OST = ['pending', 'paid', 'active', 'done', 'cancelled'];

/* ---- CSV export of bookings ---- */
if ($tab === 'bookings' && isset($_GET['csv'])) {
  header('Content-Type: text/csv'); header('Content-Disposition: attachment; filename=bookings.csv');
  $o = fopen('php://output', 'w'); fputcsv($o, ['id', 'created', 'name', 'phone', 'email', 'business', 'budget', 'slot', 'market', 'amount', 'status', 'utr', 'note']);
  foreach (q('SELECT id,created,name,phone,email,business,budget,slot,market,amount,status,utr,note FROM bookings ORDER BY id DESC') as $r) fputcsv($o, $r);
  exit;
}

const SLOTS = [
  'logo' => ['Logo', 'Transparent PNG / WebP. It is recoloured automatically (white in dark mode, navy in light).', ['image/png', 'image/webp']],
  'favicon' => ['Favicon', 'Square PNG, 128×128 or bigger.', ['image/png', 'image/webp', 'image/jpeg']],
  'og' => ['Share image', '1200×630 — shown when the link is shared on WhatsApp / Facebook.', ['image/png', 'image/webp', 'image/jpeg']],
  'reel' => ['Creative Lab · Reel phone', 'Replaces the Reel mockup (tall 9:19 image works best).', ['image/png', 'image/webp', 'image/jpeg', 'image/gif']],
  'photo' => ['Creative Lab · Photo phone', 'Replaces the studio-photo mockup.', ['image/png', 'image/webp', 'image/jpeg', 'image/gif']],
  'carousel' => ['Creative Lab · Carousel phone', 'Replaces the carousel mockup.', ['image/png', 'image/webp', 'image/jpeg', 'image/gif']],
  'case1' => ['Result card 1 image', 'Wide image on top of the first result card.', ['image/png', 'image/webp', 'image/jpeg']],
  'case2' => ['Result card 2 image', '', ['image/png', 'image/webp', 'image/jpeg']],
  'case3' => ['Result card 3 image', '', ['image/png', 'image/webp', 'image/jpeg']],
];
function price_in(string $k): ?int { $v = preg_replace('/\D/', '', (string)($_POST[$k] ?? '')); return $v === '' ? null : (int)$v; }
function pkg_form(array $p = []): void {
  $id = $p['id'] ?? 0; ?>
  <form method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="a" value="pkg_save"><input type="hidden" name="id" value="<?= (int)$id ?>">
    <div class="row"><div><label>Group heading (cards with same heading sit together)</label><input name="grp" value="<?= e($p['grp'] ?? '') ?>" required maxlength="80" list="grps"></div>
      <div><label>Package name</label><input name="name" value="<?= e($p['name'] ?? '') ?>" required maxlength="80"></div></div>
    <div class="row3"><div><label>Price India ₹ / month (blank = not sold in India)</label><input name="price_in" inputmode="numeric" value="<?= e($p['price_in'] ?? '') ?>"></div>
      <div><label>Price USA $ / month (blank = not sold in USA)</label><input name="price_us" inputmode="numeric" value="<?= e($p['price_us'] ?? '') ?>"></div>
      <div><label>Sort order (small = first)</label><input name="sort" inputmode="numeric" value="<?= e($p['sort'] ?? 100) ?>"></div></div>
    <div class="row3"><div><label>Ad-spend text — India (optional)</label><input name="spend_in" value="<?= e($p['spend_in'] ?? '') ?>" placeholder="₹1 Lakh / mo" maxlength="40"></div>
      <div><label>Ad-spend text — USA (optional)</label><input name="spend_us" value="<?= e($p['spend_us'] ?? '') ?>" placeholder="$1K / mo" maxlength="40"></div>
      <div><label>Target ROAS (optional)</label><input name="roas" value="<?= e($p['roas'] ?? '') ?>" placeholder="5–10x" maxlength="30"></div></div>
    <label>What's included (one point per line)</label><textarea name="feats" maxlength="1500"><?= e($p['feats'] ?? '') ?></textarea>
    <label>Card image (optional, JPG / PNG / WebP, max 3 MB)</label>
    <div class="pimgs"><?php if (!empty($p['image'])): ?><img src="<?= e($p['image']) ?>" alt=""><label class="chk" style="margin:0"><input type="checkbox" name="rm_img" value="1"> remove image</label><?php endif; ?><input type="file" name="image" accept="image/png,image/jpeg,image/webp" style="max-width:300px"></div>
    <label class="chk"><input type="checkbox" name="hot" value="1" <?= !empty($p['hot']) ? 'checked' : '' ?>> Highlight as “Most popular”</label>
    <label class="chk"><input type="checkbox" name="active" value="1" <?= !isset($p['active']) || $p['active'] ? 'checked' : '' ?>> Visible on website &amp; dashboard</label>
    <button class="btn" style="margin-top:16px"><?= $id ? 'Save changes' : 'Add package' ?></button>
  </form>
<?php }

function story_form(array $r = []): void { $id = $r['id'] ?? 0; ?>
  <form method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="a" value="story_save"><input type="hidden" name="id" value="<?= (int)$id ?>">
    <label>Instagram post / reel link (embedded on the site)</label><input name="link" value="<?= e($r['link'] ?? '') ?>" placeholder="https://www.instagram.com/reel/XXXXXXXX/" maxlength="300">
    <div class="row"><div><label>Title (optional)</label><input name="title" value="<?= e($r['title'] ?? '') ?>" maxlength="100"></div><div><label>Tag (optional, e.g. “Meta ad · Fashion”)</label><input name="tag" value="<?= e($r['tag'] ?? '') ?>" maxlength="60"></div></div>
    <label>…or upload your own video (MP4 / WebM, ideally under 30 MB)</label>
    <div class="pimgs"><?php if (!empty($r['video'])): ?><video src="<?= e($r['video']) ?>" style="max-height:90px;border-radius:10px" muted preload="metadata"></video><label class="chk" style="margin:0"><input type="checkbox" name="rm_video" value="1"> remove video</label><?php endif; ?><input type="file" name="video" accept="video/mp4,video/webm" style="max-width:300px"></div>
    <label>Cover image for the video (optional)</label>
    <div class="pimgs"><?php if (!empty($r['poster'])): ?><img src="<?= e($r['poster']) ?>" alt=""><label class="chk" style="margin:0"><input type="checkbox" name="rm_poster" value="1"> remove</label><?php endif; ?><input type="file" name="poster" accept="image/png,image/jpeg,image/webp" style="max-width:300px"></div>
    <div class="row"><div><label>Sort order (small = first)</label><input name="sort" inputmode="numeric" value="<?= e($r['sort'] ?? 100) ?>"></div><div></div></div>
    <label class="chk"><input type="checkbox" name="active" value="1" <?= !isset($r['active']) || $r['active'] ? 'checked' : '' ?>> Visible on website</label>
    <button class="btn" style="margin-top:14px"><?= $id ? 'Save changes' : 'Add story' ?></button></form>
<?php }
function brand_form(array $r = [], array $kinds = []): void { $id = $r['id'] ?? 0; ?>
  <form method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="a" value="brand_save"><input type="hidden" name="id" value="<?= (int)$id ?>">
    <div class="row3"><div><label>Name</label><input name="name" value="<?= e($r['name'] ?? '') ?>" required maxlength="80"></div>
      <div><label>Type</label><select name="kind"><?php foreach ($kinds as $k => $v) echo '<option value="' . $k . '"' . (($r['kind'] ?? 'brand') === $k ? ' selected' : '') . '>' . e($v) . '</option>'; ?></select></div>
      <div><label>Small note (optional)</label><input name="note" value="<?= e($r['note'] ?? '') ?>" maxlength="60" placeholder="Launching soon in India"></div></div>
    <label>Logo image (optional)</label>
    <div class="pimgs"><?php if (!empty($r['logo'])): ?><img src="<?= e($r['logo']) ?>" alt=""><label class="chk" style="margin:0"><input type="checkbox" name="rm_img" value="1"> remove logo</label><?php endif; ?><input type="file" name="logo" accept="image/png,image/jpeg,image/webp" style="max-width:300px"></div>
    <div class="row"><div><label>Sort order (small = first)</label><input name="sort" inputmode="numeric" value="<?= e($r['sort'] ?? 1000) ?>"></div><div></div></div>
    <label class="chk"><input type="checkbox" name="feat" value="1" <?= !empty($r['feat']) ? 'checked' : '' ?>> Show in the “Brands we work with” strip under the hero</label>
    <label class="chk"><input type="checkbox" name="active" value="1" <?= !isset($r['active']) || $r['active'] ? 'checked' : '' ?>> Visible on website</label>
    <button class="btn" style="margin-top:14px"><?= $id ? 'Save changes' : 'Add brand' ?></button></form>
<?php }
function team_form(array $r = []): void { $id = $r['id'] ?? 0; ?>
  <form method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="a" value="team_save"><input type="hidden" name="id" value="<?= (int)$id ?>">
    <div class="row"><div><label>Name</label><input name="name" value="<?= e($r['name'] ?? '') ?>" required maxlength="80"></div><div><label>Role (e.g. CEO)</label><input name="role" value="<?= e($r['role'] ?? '') ?>" maxlength="60"></div></div>
    <label>Photo (optional, square works best)</label>
    <div class="pimgs"><?php if (!empty($r['photo'])): ?><img src="<?= e($r['photo']) ?>" alt=""><label class="chk" style="margin:0"><input type="checkbox" name="rm_img" value="1"> remove photo</label><?php endif; ?><input type="file" name="photo" accept="image/png,image/jpeg,image/webp" style="max-width:300px"></div>
    <div class="row"><div><label>Sort order (small = first)</label><input name="sort" inputmode="numeric" value="<?= e($r['sort'] ?? 100) ?>"></div><div></div></div>
    <label class="chk"><input type="checkbox" name="active" value="1" <?= !isset($r['active']) || $r['active'] ? 'checked' : '' ?>> Visible on website</label>
    <button class="btn" style="margin-top:14px"><?= $id ? 'Save changes' : 'Add member' ?></button></form>
<?php }
function rev_form(array $r = []): void { $id = $r['id'] ?? 0; ?>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="a" value="rev_save"><input type="hidden" name="id" value="<?= (int)$id ?>">
    <div class="row"><div><label>Client name</label><input name="name" value="<?= e($r['name'] ?? '') ?>" required maxlength="80"></div><div><label>Business / role</label><input name="role" value="<?= e($r['role'] ?? '') ?>" maxlength="80"></div></div>
    <label>Their feedback (their own words)</label><textarea name="body" required maxlength="600"><?= e($r['body'] ?? '') ?></textarea>
    <div class="row"><div><label>Sort order (small = first)</label><input name="sort" inputmode="numeric" value="<?= e($r['sort'] ?? 100) ?>"></div><div></div></div>
    <label class="chk"><input type="checkbox" name="active" value="1" <?= !isset($r['active']) || $r['active'] ? 'checked' : '' ?>> Visible on website</label>
    <button class="btn" style="margin-top:14px"><?= $id ? 'Save changes' : 'Add testimonial' ?></button></form>
<?php }

function case_form(array $r = []): void { $id = $r['id'] ?? 0; ?>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="a" value="case_save"><input type="hidden" name="id" value="<?= (int)$id ?>">
    <div class="row"><div><label>Client</label><input name="client" value="<?= e($r['client'] ?? '') ?>" required maxlength="80"></div><div><label>Tag (e.g. D2C · Meta Ads)</label><input name="tag" value="<?= e($r['tag'] ?? '') ?>" maxlength="60"></div></div>
    <div class="row"><div><label>Headline result (e.g. 4.2x)</label><input name="metric" value="<?= e($r['metric'] ?? '') ?>" required maxlength="30"></div><div><label>What it measures (e.g. ROAS in 90 days)</label><input name="label" value="<?= e($r['label'] ?? '') ?>" maxlength="60"></div></div>
    <label>Short description (real, verified results only)</label><textarea name="body" maxlength="400"><?= e($r['body'] ?? '') ?></textarea>
    <div class="row"><div><label>Sort order</label><input name="sort" inputmode="numeric" value="<?= e($r['sort'] ?? 100) ?>"></div><div></div></div>
    <label class="chk"><input type="checkbox" name="active" value="1" <?= !isset($r['active']) || $r['active'] ? 'checked' : '' ?>> Visible on website</label>
    <button class="btn" style="margin-top:14px"><?= $id ? 'Save changes' : 'Add result' ?></button></form>
<?php }

/* ---- actions ---- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check();
  $a = $_POST['a'] ?? ''; $id = (int)($_POST['id'] ?? 0);
  if ($a === 'booking' && in_array($_POST['status'] ?? '', BST, true)) { q('UPDATE bookings SET status=?, note=? WHERE id=?', [$_POST['status'], clean('note', 300), $id]); flash('Booking updated.'); }
  if ($a === 'order' && in_array($_POST['status'] ?? '', OST, true)) { q('UPDATE orders SET status=?, note=? WHERE id=?', [$_POST['status'], clean('note', 300), $id]); flash('Order updated.'); }
  if ($a === 'reply') {
    $b = clean('body', 3000);
    if ($b) { q('INSERT INTO replies(query_id,user_id,is_admin,body,created) VALUES(?,?,1,?,?)', [$id, $u['id'], $b, now()]); q("UPDATE queries SET status='answered', updated=? WHERE id=?", [now(), $id]); flash('Reply sent.'); }
    redir('admin.php?tab=queries&q=' . $id);
  }
  if ($a === 'qstatus' && in_array($_POST['status'] ?? '', ['open', 'answered', 'closed'], true)) { q('UPDATE queries SET status=? WHERE id=?', [$_POST['status'], $id]); redir('admin.php?tab=queries&q=' . $id); }
  if ($a === 'pkg_save') {
    $name = clean('name', 80); $grp = clean('grp', 80);
    if (!$name || !$grp) { flash('Group and package name are required.'); redir('admin.php?tab=packages'); }
    [$img, $er] = save_upload('image', ['image/png', 'image/webp', 'image/jpeg']);
    if ($er) { flash($er); redir('admin.php?tab=packages'); }
    $vals = [$grp, $name, price_in('price_in'), price_in('price_us'), clean('spend_in', 40), clean('spend_us', 40), clean('roas', 30), mb_substr(trim((string)($_POST['feats'] ?? '')), 0, 1500), empty($_POST['hot']) ? 0 : 1, empty($_POST['active']) ? 0 : 1, (int)($_POST['sort'] ?? 100)];
    if ($id) {
      $old = (string)q('SELECT image FROM packages WHERE id=?', [$id])->fetchColumn(); $image = $old ?: null;
      if ($img) { drop_file($old); $image = $img; } elseif (!empty($_POST['rm_img'])) { drop_file($old); $image = null; }
      q('UPDATE packages SET grp=?,name=?,price_in=?,price_us=?,spend_in=?,spend_us=?,roas=?,feats=?,hot=?,active=?,sort=?,image=? WHERE id=?', [...$vals, $image, $id]);
    } else q('INSERT INTO packages(grp,name,price_in,price_us,spend_in,spend_us,roas,feats,hot,active,sort,image) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)', [...$vals, $img]);
    flash('Package saved — live on the website now.'); redir('admin.php?tab=packages');
  }
  if ($a === 'pkg_delete') { drop_file((string)q('SELECT image FROM packages WHERE id=?', [$id])->fetchColumn()); q('DELETE FROM packages WHERE id=?', [$id]); flash('Package deleted.'); redir('admin.php?tab=packages'); }
  if ($a === 'img' && isset(SLOTS[$_POST['slot'] ?? ''])) {
    $slot = $_POST['slot']; $key = 'img_' . $slot; $old = setting($key);
    if (!empty($_POST['remove'])) { drop_file($old); set_setting($key, ''); flash('Image removed.'); }
    else { [$img, $er] = save_upload('file', SLOTS[$slot][2]); if ($er) flash($er); elseif ($img) { drop_file($old); set_setting($key, $img); flash('Image updated — live now.'); } else flash('Choose an image first.'); }
    redir('admin.php?tab=images');
  }
  if ($a === 'settings') {
    foreach (['fee_in', 'fee_us'] as $k) set_setting($k, (string)max(0, (int)preg_replace('/\D/', '', (string)($_POST[$k] ?? ''))));
    foreach (['upi_id' => 80, 'upi_name' => 60, 'intl_pay' => 200, 'whatsapp' => 20, 'email' => 120, 'ig_url' => 200, 'team_more' => 20] as $k => $n) set_setting($k, clean($k, $n));
    set_setting('team_brief', mb_substr(trim((string)($_POST['team_brief'] ?? '')), 0, 400));
    flash('Settings saved.'); redir('admin.php?tab=settings');
  }
  if ($a === 'payu') {
    set_setting('payu_on', empty($_POST['payu_on']) ? '0' : '1');
    set_setting('payu_mode', ($_POST['payu_mode'] ?? '') === 'live' ? 'live' : 'test');
    set_setting('payu_key', clean('payu_key', 60));
    if (clean('payu_salt', 120) !== '') set_setting('payu_salt', clean('payu_salt', 120));   // blank = keep the saved salt
    set_setting('site_url', clean('site_url', 120));
    flash('PayU settings saved.' . (payu_on() ? '' : ' (PayU is still OFF — it needs “Enable” + key + salt.)')); redir('admin.php?tab=settings');
  }
  /* ---- site content: brands / stories / team / testimonials ---- */
  if ($a === 'brand_save') {
    $name = clean('name', 80); $kind = in_array($_POST['kind'] ?? '', ['d2c', 'brand', 'artist', 'platform'], true) ? $_POST['kind'] : 'brand';
    if (!$name) { flash('Name is required.'); redir('admin.php?tab=brands'); }
    [$img, $er] = save_upload('logo', ['image/png', 'image/webp', 'image/jpeg']);
    if ($er) { flash($er); redir('admin.php?tab=brands'); }
    $vals = [$name, $kind, clean('note', 60), empty($_POST['feat']) ? 0 : 1, empty($_POST['active']) ? 0 : 1, (int)($_POST['sort'] ?? 100)];
    if ($id) {
      $old = (string)q('SELECT logo FROM brands WHERE id=?', [$id])->fetchColumn(); $logo = $old ?: null;
      if ($img) { drop_file($old); $logo = $img; } elseif (!empty($_POST['rm_img'])) { drop_file($old); $logo = null; }
      q('UPDATE brands SET name=?,kind=?,note=?,feat=?,active=?,sort=?,logo=? WHERE id=?', [...$vals, $logo, $id]);
    } else q('INSERT INTO brands(name,kind,note,feat,active,sort,logo) VALUES(?,?,?,?,?,?,?)', [...$vals, $img]);
    flash('Brand saved — live on the website.'); redir('admin.php?tab=brands');
  }
  if ($a === 'brand_delete') { drop_file((string)q('SELECT logo FROM brands WHERE id=?', [$id])->fetchColumn()); q('DELETE FROM brands WHERE id=?', [$id]); flash('Brand deleted.'); redir('admin.php?tab=brands'); }
  if ($a === 'story_save') {
    $link = clean('link', 300);
    if ($link !== '' && !preg_match('~^https://(www\.)?instagram\.com/~i', $link)) { flash('Link must be an Instagram URL (https://www.instagram.com/...).'); redir('admin.php?tab=stories'); }
    [$vid, $e1] = save_video('video'); [$post, $e2] = save_upload('poster', ['image/png', 'image/webp', 'image/jpeg']);
    if ($e1 || $e2) { flash($e1 ?: $e2); redir('admin.php?tab=stories'); }
    if (!$id && !$vid && $link === '') { flash('Add an Instagram link or upload a video.'); redir('admin.php?tab=stories'); }
    $vals = [clean('title', 100), clean('tag', 60), $link, empty($_POST['active']) ? 0 : 1, (int)($_POST['sort'] ?? 100)];
    if ($id) {
      $o = q('SELECT video,poster FROM stories WHERE id=?', [$id])->fetch() ?: ['video' => '', 'poster' => '']; $v = $o['video'] ?: null; $pp = $o['poster'] ?: null;
      if ($vid) { drop_file($o['video']); $v = $vid; } elseif (!empty($_POST['rm_video'])) { drop_file($o['video']); $v = null; }
      if ($post) { drop_file($o['poster']); $pp = $post; } elseif (!empty($_POST['rm_poster'])) { drop_file($o['poster']); $pp = null; }
      q('UPDATE stories SET title=?,tag=?,link=?,active=?,sort=?,video=?,poster=? WHERE id=?', [...$vals, $v, $pp, $id]);
    } else q('INSERT INTO stories(title,tag,link,active,sort,video,poster) VALUES(?,?,?,?,?,?,?)', [...$vals, $vid, $post]);
    flash('Story saved — live on the website.'); redir('admin.php?tab=stories');
  }
  if ($a === 'story_delete') { $o = q('SELECT video,poster FROM stories WHERE id=?', [$id])->fetch(); if ($o) { drop_file($o['video']); drop_file($o['poster']); } q('DELETE FROM stories WHERE id=?', [$id]); flash('Story deleted.'); redir('admin.php?tab=stories'); }
  if ($a === 'team_save') {
    $name = clean('name', 80);
    if (!$name) { flash('Name is required.'); redir('admin.php?tab=team'); }
    [$img, $er] = save_upload('photo', ['image/png', 'image/webp', 'image/jpeg']);
    if ($er) { flash($er); redir('admin.php?tab=team'); }
    $vals = [$name, clean('role', 60), empty($_POST['active']) ? 0 : 1, (int)($_POST['sort'] ?? 100)];
    if ($id) {
      $old = (string)q('SELECT photo FROM team WHERE id=?', [$id])->fetchColumn(); $ph = $old ?: null;
      if ($img) { drop_file($old); $ph = $img; } elseif (!empty($_POST['rm_img'])) { drop_file($old); $ph = null; }
      q('UPDATE team SET name=?,role=?,active=?,sort=?,photo=? WHERE id=?', [...$vals, $ph, $id]);
    } else q('INSERT INTO team(name,role,active,sort,photo) VALUES(?,?,?,?,?)', [...$vals, $img]);
    flash('Team member saved.'); redir('admin.php?tab=team');
  }
  if ($a === 'team_delete') { drop_file((string)q('SELECT photo FROM team WHERE id=?', [$id])->fetchColumn()); q('DELETE FROM team WHERE id=?', [$id]); flash('Team member deleted.'); redir('admin.php?tab=team'); }
  if ($a === 'rev_save') {
    $body = mb_substr(trim((string)($_POST['body'] ?? '')), 0, 600); $name = clean('name', 80);
    if (!$body || !$name) { flash('Name and review text are required.'); redir('admin.php?tab=reviews'); }
    $vals = [$name, clean('role', 80), $body, empty($_POST['active']) ? 0 : 1, (int)($_POST['sort'] ?? 100)];
    if ($id) q('UPDATE reviews SET name=?,role=?,body=?,active=?,sort=? WHERE id=?', [...$vals, $id]);
    else q('INSERT INTO reviews(name,role,body,active,sort) VALUES(?,?,?,?,?)', [...$vals]);
    flash('Testimonial saved.'); redir('admin.php?tab=reviews');
  }
  if ($a === 'case_save') {
    $client = clean('client', 80); $metric = clean('metric', 30);
    if (!$client || !$metric) { flash('Client and headline result are required.'); redir('admin.php?tab=cases'); }
    $vals = [$client, clean('tag', 60), $metric, clean('label', 60), mb_substr(trim((string)($_POST['body'] ?? '')), 0, 400), empty($_POST['active']) ? 0 : 1, (int)($_POST['sort'] ?? 100)];
    if ($id) q('UPDATE cases SET client=?,tag=?,metric=?,label=?,body=?,active=?,sort=? WHERE id=?', [...$vals, $id]);
    else q('INSERT INTO cases(client,tag,metric,label,body,active,sort) VALUES(?,?,?,?,?,?,?)', $vals);
    flash('Result saved.'); redir('admin.php?tab=cases');
  }
  if ($a === 'case_delete') { q('DELETE FROM cases WHERE id=?', [$id]); flash('Result deleted.'); redir('admin.php?tab=cases'); }
  if ($a === 'enq' && in_array($_POST['status'] ?? '', ['new', 'contacted', 'closed'], true)) { q('UPDATE enquiries SET status=? WHERE id=?', [$_POST['status'], $id]); flash('Enquiry updated.'); redir('admin.php?tab=enquiries'); }
  if ($a === 'enq_delete') { q('DELETE FROM enquiries WHERE id=?', [$id]); flash('Enquiry deleted.'); redir('admin.php?tab=enquiries'); }
  if ($a === 'rev_delete') { q('DELETE FROM reviews WHERE id=?', [$id]); flash('Testimonial deleted.'); redir('admin.php?tab=reviews'); }
  if ($a === 'pass') {
    $np = (string)($_POST['pass'] ?? '');
    if (strlen($np) >= 8) { q('UPDATE users SET pass=? WHERE id=?', [password_hash($np, PASSWORD_DEFAULT), $u['id']]); flash('Password changed.'); } else flash('Min 8 characters.');
  }
  redir('admin.php?tab=' . urlencode($tab));
}

$cnt = fn(string $s, array $a = []) => (int)q($s, $a)->fetchColumn();
$nB = $cnt("SELECT COUNT(*) FROM bookings WHERE status IN ('paid_claimed','paid')");
$nO = $cnt("SELECT COUNT(*) FROM orders WHERE status='pending' AND utr IS NOT NULL");
$nE = $cnt("SELECT COUNT(*) FROM enquiries WHERE status='new'");
$nQ = $cnt("SELECT COUNT(*) FROM queries WHERE status='open'");
$msg = flash();
head('Admin — ' . SITE, 'app');
$tabs = ['home' => ['Overview', 0], 'bookings' => ['₹99 Calls', $nB], 'orders' => ['Orders', $nO], 'enquiries' => ['Enquiries', $nE], 'queries' => ['Queries', $nQ], 'users' => ['Users', 0], 'packages' => ['Packages', 0], 'images' => ['Images', 0], 'stories' => ['Our Stories', 0], 'brands' => ['Brands', 0], 'team' => ['Team', 0], 'cases' => ['Results', 0], 'reviews' => ['Testimonials', 0], 'settings' => ['Settings', 0]];
?>
<div class="shell">
<aside class="side"><?php foreach ($tabs as $k => [$v, $n]) echo '<a class="' . ($tab === $k ? 'on' : '') . '" href="?tab=' . $k . '">' . $v . ($n ? '<span class="n">' . $n . '</span>' : '') . '</a>'; ?></aside>
<main class="main">
<?php if ($msg): ?><div class="msg"><?= e($msg) ?></div><?php endif; ?>
<?php if (password_verify(ADMIN_PASS, $u['pass'])): ?><div class="msg err">You are still using the default admin password. Change it in <a class="g1" href="?tab=settings">Settings</a>.</div><?php endif; ?>

<?php if ($tab === 'home'):
  $rev = fn($t, $s, $mk, $col) => $cnt("SELECT COALESCE(SUM($col),0) FROM $t WHERE status IN ($s) AND market=?", [$mk]);
  $leads = q("SELECT status, COUNT(*) c FROM bookings GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
  $tot = array_sum($leads) ?: 0; $conv = (int)($leads['converted'] ?? 0); ?>
  <h2>Overview</h2>
  <div class="grid g4">
    <div class="card stat"><b><?= $tot ?></b><span>Total ₹99 bookings</span></div>
    <div class="card stat"><b><?= $nB ?></b><span>Need a call / verification</span></div>
    <div class="card stat"><b><?= $conv ?><?= $tot ? ' · ' . round($conv * 100 / $tot) . '%' : '' ?></b><span>Converted to plan</span></div>
    <div class="card stat"><b><?= $cnt('SELECT COUNT(*) FROM users WHERE role="user"') ?></b><span>Registered users</span></div>
    <div class="card stat"><b><?= $nO ?></b><span>Orders to verify</span></div>
    <div class="card stat"><b><?= $nQ ?></b><span>Open queries</span></div>
    <div class="card stat"><b>₹<?= indian($rev('orders', "'paid','active','done'", 'in', 'price') + $rev('bookings', "'paid','called','converted'", 'in', 'amount')) ?></b><span>Confirmed revenue (INR)</span></div>
    <div class="card stat"><b>$<?= number_format($rev('orders', "'paid','active','done'", 'us', 'price') + $rev('bookings', "'paid','called','converted'", 'us', 'amount')) ?></b><span>Confirmed revenue (USD)</span></div>
  </div>
  <h3 style="margin:26px 0 10px">Funnel</h3>
  <div class="tw"><table><tr><?php foreach (BST as $s) echo '<th>' . e(str_replace('_', ' ', $s)) . '</th>'; ?></tr><tr><?php foreach (BST as $s) echo '<td><b>' . (int)($leads[$s] ?? 0) . '</b></td>'; ?></tr></table></div>

<?php elseif ($tab === 'bookings'):
  $f = $_GET['s'] ?? ''; $rows = $f && in_array($f, BST, true) ? q('SELECT * FROM bookings WHERE status=? ORDER BY id DESC', [$f])->fetchAll() : q('SELECT * FROM bookings ORDER BY id DESC LIMIT 300')->fetchAll(); ?>
  <h2>₹99 strategy-call bookings</h2>
  <div class="inl" style="margin-bottom:14px"><a class="btn s g" href="?tab=bookings">All</a><?php foreach (BST as $s) echo '<a class="btn s g" href="?tab=bookings&s=' . $s . '">' . e(str_replace('_', ' ', $s)) . '</a>'; ?><a class="btn s" href="?tab=bookings&csv=1">Export CSV</a></div>
  <div class="tw"><table><tr><th>#</th><th>Lead</th><th>Business / budget</th><th>Slot (IST)</th><th>Payment</th><th>Update</th></tr>
  <?php foreach ($rows as $r): ?><tr>
    <td><?= $r['id'] ?><br><span class="mut sm"><?= ago($r['created']) ?></span></td>
    <td><b><?= e($r['name']) ?></b><br><a class="g1" href="https://wa.me/<?= preg_replace('/\D/', '', $r['phone']) ?>"><?= e($r['phone']) ?></a><br><span class="mut sm"><?= e($r['email']) ?></span></td>
    <td><?= e($r['business']) ?><br><span class="mut sm"><?= e($r['budget']) ?> · <?= strtoupper($r['market']) ?></span></td>
    <td><?= e($r['slot']) ?></td>
    <td><?= money((int)$r['amount'], $r['market']) ?> <?= badge($r['status']) ?><?= $r['utr'] ? '<br><span class="mut sm">UTR: ' . e($r['utr']) . '</span>' : '' ?></td>
    <td><form method="post" class="inl"><?= csrf_field() ?><input type="hidden" name="a" value="booking"><input type="hidden" name="id" value="<?= $r['id'] ?>">
      <select name="status"><?php foreach (BST as $s) echo '<option' . ($s === $r['status'] ? ' selected' : '') . ' value="' . $s . '">' . e(str_replace('_', ' ', $s)) . '</option>'; ?></select>
      <input name="note" value="<?= e($r['note']) ?>" placeholder="note" maxlength="300"><button class="btn s">Save</button></form></td></tr><?php endforeach; ?>
  </table></div>

<?php elseif ($tab === 'orders'):
  $rows = q('SELECT o.*, u.name, u.email, u.phone FROM orders o JOIN users u ON u.id=o.user_id ORDER BY o.id DESC LIMIT 300')->fetchAll(); ?>
  <h2>Service orders</h2>
  <div class="tw"><table><tr><th>#</th><th>Customer</th><th>Service</th><th>Payment</th><th>Update</th></tr>
  <?php foreach ($rows as $r): ?><tr>
    <td><?= $r['id'] ?><br><span class="mut sm"><?= ago($r['created']) ?></span></td>
    <td><b><?= e($r['name']) ?></b><br><span class="mut sm"><?= e($r['email']) ?><br><?= e($r['phone']) ?></span></td>
    <td><?= e($r['pkg_name'] ?: $r['pkg']) ?></td>
    <td><?= money((int)$r['price'], $r['market']) ?>/mo <?= badge($r['status']) ?><?= $r['utr'] ? '<br><span class="mut sm">UTR: ' . e($r['utr']) . '</span>' : '<br><span class="mut sm">no UTR yet</span>' ?></td>
    <td><form method="post" class="inl"><?= csrf_field() ?><input type="hidden" name="a" value="order"><input type="hidden" name="id" value="<?= $r['id'] ?>">
      <select name="status"><?php foreach (OST as $s) echo '<option' . ($s === $r['status'] ? ' selected' : '') . '>' . $s . '</option>'; ?></select>
      <input name="note" value="<?= e($r['note']) ?>" placeholder="note" maxlength="300"><button class="btn s">Save</button></form></td></tr><?php endforeach; ?>
  </table></div>

<?php elseif ($tab === 'queries'):
  $qid = (int)($_GET['q'] ?? 0);
  $qr = $qid ? q('SELECT q.*, u.name, u.email FROM queries q JOIN users u ON u.id=q.user_id WHERE q.id=?', [$qid])->fetch() : null;
  if ($qr): $rs = q('SELECT * FROM replies WHERE query_id=? ORDER BY id', [$qid])->fetchAll(); ?>
    <p><a class="mut" href="?tab=queries">← All queries</a></p>
    <h2><?= e($qr['subject']) ?> <?= badge($qr['status']) ?></h2><p class="mut sm"><?= e($qr['name']) ?> · <?= e($qr['email']) ?></p>
    <div class="th"><?php foreach ($rs as $r): ?><div class="bub<?= $r['is_admin'] ? ' ad' : '' ?>"><small><?= $r['is_admin'] ? 'Team' : e($qr['name']) ?> · <?= ago($r['created']) ?></small><?= nl2br(e($r['body'])) ?></div><?php endforeach; ?></div>
    <form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="a" value="reply"><input type="hidden" name="id" value="<?= $qid ?>"><textarea name="body" placeholder="Reply to customer…" required maxlength="3000"></textarea><button class="btn" style="margin-top:10px">Send reply</button></form>
    <form method="post" class="inl" style="margin-top:12px"><?= csrf_field() ?><input type="hidden" name="a" value="qstatus"><input type="hidden" name="id" value="<?= $qid ?>"><select name="status"><?php foreach (['open', 'answered', 'closed'] as $s) echo '<option' . ($s === $qr['status'] ? ' selected' : '') . '>' . $s . '</option>'; ?></select><button class="btn s g">Set status</button></form>
  <?php else: $rows = q('SELECT q.*, u.name FROM queries q JOIN users u ON u.id=q.user_id ORDER BY (q.status="open") DESC, q.updated DESC LIMIT 300')->fetchAll(); ?>
    <h2>Customer queries</h2>
    <?php if (!$rows): ?><p class="mut">No queries yet.</p><?php else: ?><div class="tw"><table><tr><th>Subject</th><th>From</th><th>Status</th><th>Updated</th></tr>
    <?php foreach ($rows as $r) echo '<tr><td><a class="g1" href="?tab=queries&q=' . $r['id'] . '">' . e($r['subject']) . '</a></td><td>' . e($r['name']) . '</td><td>' . badge($r['status']) . '</td><td>' . ago($r['updated']) . '</td></tr>'; ?></table></div><?php endif; ?>
  <?php endif; ?>

<?php elseif ($tab === 'users'): $rows = q("SELECT u.*, (SELECT COUNT(*) FROM orders WHERE user_id=u.id) oc FROM users u WHERE role='user' ORDER BY id DESC LIMIT 500")->fetchAll(); ?>
  <h2>Users</h2>
  <div class="tw"><table><tr><th>Name</th><th>Email</th><th>Phone</th><th>Market</th><th>Orders</th><th>Joined</th></tr>
  <?php foreach ($rows as $r) echo '<tr><td>' . e($r['name']) . '</td><td>' . e($r['email']) . '</td><td>' . e($r['phone']) . '</td><td>' . strtoupper($r['market']) . '</td><td>' . $r['oc'] . '</td><td>' . ago($r['created']) . '</td></tr>'; ?></table></div>

<?php elseif ($tab === 'packages'): $all = packages(false); $gl = array_unique(array_column($all, 'grp')); ?>
  <h2>Packages <span class="mut sm">· edits go live on the website &amp; user dashboard instantly</span></h2>
  <datalist id="grps"><?php foreach ($gl as $g) echo '<option value="' . e($g) . '">'; ?></datalist>
  <details class="ed" <?= $all ? '' : 'open' ?>><summary><b>＋ Add new package</b></summary><?php pkg_form(); ?></details>
  <?php foreach ($all as $p): ?>
  <details class="ed"><summary><b><?= e($p['name']) ?></b><span class="mut sm"><?= e($p['grp']) ?></span>
    <span class="mut sm"><?= $p['price_in'] !== null ? money((int)$p['price_in'], 'in') : '—' ?> · <?= $p['price_us'] !== null ? money((int)$p['price_us'], 'us') : '—' ?></span>
    <?= $p['hot'] ? badge('paid') : '' ?><?= $p['active'] ? '' : badge('cancelled') ?></summary>
    <?php pkg_form($p); ?>
    <form method="post" data-confirm="Delete this package? Existing orders keep their name and price." style="padding-top:0"><?= csrf_field() ?><input type="hidden" name="a" value="pkg_delete"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="btn d s">Delete package</button></form>
  </details>
  <?php endforeach; ?>

<?php elseif ($tab === 'images'): ?>
  <h2>Website images <span class="mut sm">· upload to replace, remove to go back to the default look</span></h2>
  <div class="grid g3">
  <?php foreach (SLOTS as $k => [$label, $hint]): $cur = media($k); ?>
    <form class="card slot" method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="a" value="img"><input type="hidden" name="slot" value="<?= $k ?>">
      <b><?= e($label) ?></b><?= $hint ? '<span class="mut sm">' . e($hint) . '</span>' : '' ?>
      <?= $cur ? '<img src="' . e($cur) . '" alt="">' : '<div class="ph">Default design in use</div>' ?>
      <input type="file" name="file" accept="image/*">
      <div class="inl"><button class="btn s">Upload</button><?= $cur ? '<button class="btn s g" name="remove" value="1" formnovalidate>Remove</button>' : '' ?></div>
    </form>
  <?php endforeach; ?></div>

<?php elseif ($tab === 'stories'): $all = q('SELECT * FROM stories ORDER BY sort,id')->fetchAll(); ?>
  <h2>Our Stories <span class="mut sm">· Instagram posts / reels or your own videos</span></h2>
  <p class="mut sm" style="margin:-4px 0 14px;max-width:720px">Paste an Instagram <b>post or reel link</b> — it is embedded on the website and loads only when a visitor scrolls to it (so the site stays fast). You can also upload an MP4 / WebM. If you add nothing here, the website shows your Instagram profile embed (set the profile link in <a class="g1" href="?tab=settings">Settings</a>).</p>
  <details class="ed" <?= $all ? '' : 'open' ?>><summary><b>＋ Add story</b></summary><?php story_form(); ?></details>
  <?php foreach ($all as $r): ?><details class="ed"><summary><b><?= e($r['title'] ?: ($r['link'] ?: 'Video')) ?></b><span class="mut sm"><?= $r['video'] ? 'video' : 'instagram' ?><?= $r['tag'] ? ' · ' . e($r['tag']) : '' ?></span><?= $r['active'] ? '' : badge('cancelled') ?></summary>
    <?php story_form($r); ?>
    <form method="post" data-confirm="Delete this story?" style="padding-top:0"><?= csrf_field() ?><input type="hidden" name="a" value="story_delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn s g" style="margin:0 18px 16px">Delete</button></form></details><?php endforeach; ?>

<?php elseif ($tab === 'brands'): $kinds = ['platform' => 'Platform (Meta / Google)', 'brand' => 'Brand / business', 'd2c' => 'D2C brand', 'artist' => 'Artist']; $all = q("SELECT * FROM brands ORDER BY CASE kind WHEN 'platform' THEN 3 WHEN 'artist' THEN 2 WHEN 'brand' THEN 1 ELSE 0 END, sort, id")->fetchAll(); ?>
  <h2>Brands &amp; portfolio <span class="mut sm">· shown in the “Brands we work with” strip and the Portfolio section</span></h2>
  <p class="mut sm" style="margin:-4px 0 14px;max-width:720px">Names are shown as clean wordmarks. To show a real logo, upload it (PNG / WebP with a transparent background works best) — only upload logos you have permission to use. Tick “Top strip” to show a brand in the strip under the hero.</p>
  <details class="ed" <?= $all ? '' : 'open' ?>><summary><b>＋ Add brand</b></summary><?php brand_form([], $kinds); ?></details>
  <?php foreach ($all as $r): ?><details class="ed"><summary><b><?= e($r['name']) ?></b><span class="mut sm"><?= e($kinds[$r['kind']] ?? $r['kind']) ?><?= $r['feat'] ? ' · top strip' : '' ?></span><?= $r['active'] ? '' : badge('cancelled') ?></summary>
    <?php brand_form($r, $kinds); ?>
    <form method="post" data-confirm="Delete this brand?" style="padding-top:0"><?= csrf_field() ?><input type="hidden" name="a" value="brand_delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn s g" style="margin:0 18px 16px">Delete</button></form></details><?php endforeach; ?>

<?php elseif ($tab === 'team'): $all = q('SELECT * FROM team ORDER BY sort,id')->fetchAll(); ?>
  <h2>Team <span class="mut sm">· shown in the “Meet the team” section</span></h2>
  <p class="mut sm" style="margin:-4px 0 14px">Team text and the “+10 more” tile are edited in <a class="g1" href="?tab=settings">Settings</a>.</p>
  <details class="ed" <?= $all ? '' : 'open' ?>><summary><b>＋ Add team member</b></summary><?php team_form(); ?></details>
  <?php foreach ($all as $r): ?><details class="ed"><summary><b><?= e($r['name']) ?></b><span class="mut sm"><?= e($r['role']) ?></span><?= $r['active'] ? '' : badge('cancelled') ?></summary>
    <?php team_form($r); ?>
    <form method="post" data-confirm="Delete this team member?" style="padding-top:0"><?= csrf_field() ?><input type="hidden" name="a" value="team_delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn s g" style="margin:0 18px 16px">Delete</button></form></details><?php endforeach; ?>

<?php elseif ($tab === 'enquiries'): $all = q('SELECT * FROM enquiries ORDER BY id DESC LIMIT 200')->fetchAll(); ?>
  <h2>Enquiries <span class="mut sm">· briefs sent from the Contact page</span></h2>
  <?php if (!$all) echo '<p class="mut">No enquiries yet.</p>'; foreach ($all as $r): ?>
  <details class="ed"><summary><b><?= e($r['name']) ?></b><span class="mut sm"><?= e($r['company']) ?> · <?= e(strtoupper($r['region'])) ?> · <?= e($r['created']) ?></span><?= $r['status'] === 'new' ? badge('open') : '' ?></summary>
    <div style="padding:6px 18px 16px"><p><b>Email:</b> <a class="g1" href="mailto:<?= e($r['email']) ?>"><?= e($r['email']) ?></a><?= $r['phone'] ? ' · <b>Phone:</b> ' . e($r['phone']) : '' ?></p>
    <p><b>Needs:</b> <?= e($r['services'] ?: '—') ?> · <b>Budget:</b> <?= e($r['budget']) ?></p><p style="white-space:pre-wrap"><?= e($r['message']) ?></p>
    <form method="post" style="display:flex;gap:8px;flex-wrap:wrap;margin-top:10px"><?= csrf_field() ?><input type="hidden" name="a" value="enq"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
      <select name="status" style="max-width:160px"><?php foreach (['new', 'contacted', 'closed'] as $s) echo '<option' . ($r['status'] === $s ? ' selected' : '') . '>' . $s . '</option>'; ?></select><button class="btn s">Update</button></form>
    <form method="post" data-confirm="Delete this enquiry?"><?= csrf_field() ?><input type="hidden" name="a" value="enq_delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn s g" style="margin-top:8px">Delete</button></form></div></details><?php endforeach; ?>

<?php elseif ($tab === 'cases'): $all = q('SELECT * FROM cases ORDER BY sort,id')->fetchAll(); ?>
  <h2>Client results <span class="mut sm">· the section appears once you add the first one</span></h2>
  <p class="mut sm" style="margin:-4px 0 14px;max-width:720px">Add only <b>verified</b> numbers you can show proof for (Ads Manager screenshots, Shopify reports). Nothing is shown until you add it.</p>
  <details class="ed" <?= $all ? '' : 'open' ?>><summary><b>＋ Add result</b></summary><?php case_form(); ?></details>
  <?php foreach ($all as $r): ?><details class="ed"><summary><b><?= e($r['client']) ?></b><span class="mut sm"><?= e($r['metric']) ?> <?= e($r['label']) ?></span><?= $r['active'] ? '' : badge('cancelled') ?></summary>
    <?php case_form($r); ?>
    <form method="post" data-confirm="Delete this result?" style="padding-top:0"><?= csrf_field() ?><input type="hidden" name="a" value="case_delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn s g" style="margin:0 18px 16px">Delete</button></form></details><?php endforeach; ?>

<?php elseif ($tab === 'reviews'): $all = q('SELECT * FROM reviews ORDER BY sort,id')->fetchAll(); ?>
  <h2>Testimonials <span class="mut sm">· the section appears on the website once you add the first one</span></h2>
  <p class="mut sm" style="margin:-4px 0 14px;max-width:720px">Add only <b>real</b> feedback from real clients (WhatsApp / Instagram / Google messages) and use the client's own words — ask their permission to show their name.</p>
  <details class="ed" <?= $all ? '' : 'open' ?>><summary><b>＋ Add testimonial</b></summary><?php rev_form(); ?></details>
  <?php foreach ($all as $r): ?><details class="ed"><summary><b><?= e($r['name']) ?></b><span class="mut sm"><?= e($r['role']) ?></span><?= $r['active'] ? '' : badge('cancelled') ?></summary>
    <?php rev_form($r); ?>
    <form method="post" data-confirm="Delete this testimonial?" style="padding-top:0"><?= csrf_field() ?><input type="hidden" name="a" value="rev_delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn s g" style="margin:0 18px 16px">Delete</button></form></details><?php endforeach; ?>

<?php else: ?>
  <h2>Settings</h2>
  <form method="post" class="card" style="max-width:640px"><?= csrf_field() ?><input type="hidden" name="a" value="settings">
    <h3>Strategy-call fee &amp; payment</h3>
    <div class="row"><div><label>Call fee — India (₹)</label><input name="fee_in" value="<?= fee('in') ?>" inputmode="numeric"></div><div><label>Call fee — USA ($)</label><input name="fee_us" value="<?= fee('us') ?>" inputmode="numeric"></div></div>
    <div class="row"><div><label>UPI ID</label><input name="upi_id" value="<?= e(upi_id()) ?>"></div><div><label>UPI payee name</label><input name="upi_name" value="<?= e(setting('upi_name', UPI_NAME)) ?>"></div></div>
    <label>USA payment instructions</label><input name="intl_pay" value="<?= e(intl_pay()) ?>">
    <div class="row"><div><label>WhatsApp number (with country code)</label><input name="whatsapp" value="<?= e(whatsapp()) ?>"></div><div><label>Contact email</label><input name="email" value="<?= e(contact_email()) ?>"></div></div>
    <h3 style="margin-top:22px">Website content</h3>
    <label>Instagram profile link (embedded in “Our Stories” when no posts are added)</label><input name="ig_url" value="<?= e(ig_url()) ?>" maxlength="200">
    <label>Team section text</label><textarea name="team_brief" maxlength="400" style="min-height:90px"><?= e(setting('team_brief', TEAM_BRIEF_DEFAULT)) ?></textarea>
    <label>“More members” tile (e.g. 10+ — type 0 to hide)</label><input name="team_more" value="<?= e(setting('team_more', '10+')) ?>" maxlength="20" style="max-width:200px">
    <button class="btn" style="margin-top:16px">Save settings</button></form>
  <form method="post" class="card" style="max-width:640px;margin-top:16px"><?= csrf_field() ?><input type="hidden" name="a" value="payu">
    <h3>PayU payments (India ₹) <?= payu_on() ? badge('active') : badge('cancelled') ?></h3>
    <p class="mut sm" style="margin-top:6px">Customers on the India (₹) side get a “Pay securely” button (UPI / cards / net banking). USA stays on manual payment. If PayU is off or empty, everything falls back to manual UPI.</p>
    <label class="chk"><input type="checkbox" name="payu_on" value="1" <?= setting('payu_on') === '1' ? 'checked' : '' ?>> Enable PayU</label>
    <div class="row"><div><label>Mode</label><select name="payu_mode"><option value="test" <?= payu_live() ? '' : 'selected' ?>>Test (no real money)</option><option value="live" <?= payu_live() ? 'selected' : '' ?>>Live</option></select></div>
      <div><label>Merchant key</label><input name="payu_key" value="<?= e(setting('payu_key')) ?>" autocomplete="off"></div></div>
    <label>Merchant salt <?= setting('payu_salt') !== '' ? '<span class="mut">(saved — leave blank to keep)</span>' : '' ?></label><input type="password" name="payu_salt" autocomplete="new-password" placeholder="<?= setting('payu_salt') !== '' ? '••••••••••••' : 'paste salt from PayU dashboard' ?>">
    <label>Site URL (only if auto-detect is wrong)</label><input name="site_url" value="<?= e(setting('site_url')) ?>" placeholder="<?= e(rtrim(site_url(), '/')) ?>">
    <p class="mut sm" style="margin-top:12px">In PayU dashboard (Webhooks) you can add this server URL too — it confirms payments even if the customer closes the tab:<br><code><?= e(site_url()) ?>payu_return.php?hook=1</code></p>
    <button class="btn" style="margin-top:14px">Save PayU settings</button></form>
  <?php $pl = q('SELECT * FROM payments ORDER BY id DESC LIMIT 15')->fetchAll(); if ($pl): ?>
  <h3 style="margin:22px 0 10px">Recent PayU attempts</h3>
  <div class="tw"><table><tr><th>Txn</th><th>For</th><th>₹</th><th>Status</th><th>PayU id</th><th>When</th></tr>
  <?php foreach ($pl as $x) echo '<tr><td><code>' . e($x['txnid']) . '</code></td><td>' . ($x['kind'] === 'b' ? 'Call #' : 'Order #') . (int)$x['ref_id'] . '</td><td>' . e($x['amount']) . '</td><td>' . badge($x['status'] === 'success' ? 'paid' : ($x['status'] === 'initiated' ? 'pending' : 'cancelled')) . ' <span class="mut sm">' . e($x['status']) . '</span></td><td>' . e($x['mihpayid']) . '</td><td>' . ago($x['updated']) . '</td></tr>'; ?></table></div><?php endif; ?>
  <form method="post" class="card" style="max-width:640px;margin-top:16px"><?= csrf_field() ?><input type="hidden" name="a" value="pass"><h3>Change admin password</h3>
    <label>New password (min 8)</label><input type="password" name="pass" required minlength="8" autocomplete="new-password"><button class="btn" style="margin-top:12px">Update password</button></form>
<?php endif; ?>
</main></div>
<?php foot(); ?>
