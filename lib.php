<?php
declare(strict_types=1);
require __DIR__ . '/config.php';

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
if (!defined('NO_SESSION')) session_start();   // payu_return.php runs without a session so a cross-site POST can never replace the visitor's login cookie

/* ---------- Default packages (seeded into DB once; edit later from Admin → Packages) ---------- */
const SEED_PKGS = [
  // grp, name, price_in, price_us, spend_in, spend_us, roas, features, hot
  ['Performance Ads', 'Ads Starter', 30000, 400, '₹1 Lakh / mo', '$1K / mo', '5–10x', "Meta + Google ads setup & management\nWeekly report + optimisation\nPixel / CAPI tracking check", 0],
  ['Performance Ads', 'Ads Growth', 100000, 1500, '₹5 Lakh / mo', '$5K / mo', '10x+', "Full-funnel Meta + Google\nCreative testing every week\nDedicated account manager", 1],
  ['Performance Ads', 'Ads Scale', 200000, 3000, '₹10 Lakh+ / mo', '$10K+ / mo', '10x+', "Fixed fee, no % of spend\nServer-side tracking + dashboards\nPriority support, daily monitoring", 0],
  ['Creatives', 'Shoot + Edit + Run Ads', 70000, 1000, '', '', '', "We shoot your product video\nPro editing + ad-ready cuts\nWe run the ads for that creative", 0],
  ['Creatives', 'Content Calendar & Ideas', 10000, null, '', '', '', "Monthly content calendar\nPost ideas + captions\nImage posts on Instagram", 0],
  ['USA Launch — we build & grow it for you', 'USA Launch', null, 3000, '', '', '', "Product sourcing\nShopify store build\nShipping to USA set-up\nLaunch ads", 0],
  ['USA Launch — we build & grow it for you', 'USA Pro', null, 4000, '', '', '', "Everything in Launch\nMore products + creatives\nEmail / SMS flows\nScaling ads", 1],
  ['USA Launch — we build & grow it for you', 'USA Elite', null, 5000, '', '', '', "Everything in Pro\nEnd-to-end ops + shipping\nFull-funnel scaling\nDedicated manager", 0],
];


/* ---------- Default brands / team (seeded once; edit from Admin → Brands / Team) ---------- */
const SEED_BRANDS = [
  // name, kind (d2c|brand|artist|platform), note, featured-in-top-strip
  ['White Tigr','d2c','',0],['wavyn','d2c','',0],['Richiecrest','d2c','',0],['Ritual','d2c','',0],['SNAP supplements','d2c','',0],
  ['4AM skin','d2c','',0],['BESQUE','d2c','',0],['Needed PBC','d2c','',0],['Face Reality','d2c','',0],
  ['T-Series','brand','',1],['Supertech','brand','',1],['SEWB','brand','Launching soon in India',0],['Shaman Ink Tattoo','brand','',0],
  ['Bassholics Studios','brand','',0],['Expertsindustries.in','brand','',0],['Anu Nagar Studio','brand','',0],['We Himalayas','brand','',0],
  ['Trip to Temple','brand','',0],['Kelresh LLP','brand','',0],['Another Bad Generation','brand','',0],['Garden of Eden Tattoos','brand','',0],
  ['Ready Young LLC','brand','',0],['Beautifier LLC','brand','',0],['Beef Jerky Outlets LLC','brand','',0],['Stout Corp LLC','brand','',0],
  ['Dhanda Nyoliwala','artist','',0],['Raftaar','artist','',0],['Pardhaan','artist','',0],['Ikka','artist','',0],
  ['Meta','platform','',1],['Google','platform','',1],
];
const TEAM_BRIEF_DEFAULT = '15+ people across paid media, creative production and tech — one team, every lever that moves revenue.';
const SEED_TEAM = [
  ['Jaivardhan Singh','CEO'],['Sandeep Gangola','CMO'],['Sachin Bora','Team member'],['Rishabh Srivastav','Team member'],['Mansi Gupta','Team member'],
];

/* ---------- DB ---------- */
function db(): PDO {
  static $p = null;
  if ($p) return $p;
  @mkdir(dirname(DB_FILE), 0750, true);
  $p = new PDO('sqlite:' . DB_FILE, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
  $p->exec("PRAGMA journal_mode=WAL; PRAGMA foreign_keys=ON;
  CREATE TABLE IF NOT EXISTS users(id INTEGER PRIMARY KEY, name TEXT, email TEXT UNIQUE, phone TEXT, pass TEXT, role TEXT DEFAULT 'user', market TEXT DEFAULT 'in', created TEXT);
  CREATE TABLE IF NOT EXISTS bookings(id INTEGER PRIMARY KEY, token TEXT, name TEXT, phone TEXT, email TEXT, business TEXT, budget TEXT, slot TEXT, market TEXT, amount INTEGER, status TEXT DEFAULT 'pending', utr TEXT, note TEXT, created TEXT);
  CREATE TABLE IF NOT EXISTS queries(id INTEGER PRIMARY KEY, user_id INTEGER, subject TEXT, status TEXT DEFAULT 'open', created TEXT, updated TEXT);
  CREATE TABLE IF NOT EXISTS replies(id INTEGER PRIMARY KEY, query_id INTEGER, user_id INTEGER, is_admin INTEGER DEFAULT 0, body TEXT, created TEXT);
  CREATE TABLE IF NOT EXISTS orders(id INTEGER PRIMARY KEY, user_id INTEGER, pkg TEXT, pkg_name TEXT, market TEXT, price INTEGER, status TEXT DEFAULT 'pending', utr TEXT, note TEXT, created TEXT);
  CREATE TABLE IF NOT EXISTS packages(id INTEGER PRIMARY KEY, grp TEXT, name TEXT, price_in INTEGER, price_us INTEGER, spend_in TEXT, spend_us TEXT, roas TEXT, feats TEXT, hot INTEGER DEFAULT 0, active INTEGER DEFAULT 1, sort INTEGER DEFAULT 0, image TEXT);
  CREATE TABLE IF NOT EXISTS settings(k TEXT PRIMARY KEY, v TEXT);
  CREATE TABLE IF NOT EXISTS payments(id INTEGER PRIMARY KEY, txnid TEXT UNIQUE, kind TEXT, ref_id INTEGER, amount TEXT, status TEXT DEFAULT 'initiated', mihpayid TEXT, note TEXT, created TEXT, updated TEXT);
  CREATE TABLE IF NOT EXISTS geo_cache(ip TEXT PRIMARY KEY, country TEXT, ts INTEGER);
  CREATE TABLE IF NOT EXISTS brands(id INTEGER PRIMARY KEY, name TEXT, kind TEXT DEFAULT 'brand', note TEXT, logo TEXT, feat INTEGER DEFAULT 0, active INTEGER DEFAULT 1, sort INTEGER DEFAULT 0);
  CREATE TABLE IF NOT EXISTS team(id INTEGER PRIMARY KEY, name TEXT, role TEXT, photo TEXT, active INTEGER DEFAULT 1, sort INTEGER DEFAULT 0);
  CREATE TABLE IF NOT EXISTS stories(id INTEGER PRIMARY KEY, title TEXT, tag TEXT, video TEXT, poster TEXT, link TEXT, active INTEGER DEFAULT 1, sort INTEGER DEFAULT 0);
  CREATE TABLE IF NOT EXISTS reviews(id INTEGER PRIMARY KEY, name TEXT, role TEXT, body TEXT, active INTEGER DEFAULT 1, sort INTEGER DEFAULT 0);
  CREATE TABLE IF NOT EXISTS enquiries(id INTEGER PRIMARY KEY, name TEXT, email TEXT, phone TEXT, company TEXT, services TEXT, budget TEXT, message TEXT, region TEXT, status TEXT DEFAULT 'new', created TEXT);
  CREATE TABLE IF NOT EXISTS cases(id INTEGER PRIMARY KEY, client TEXT, tag TEXT, metric TEXT, label TEXT, body TEXT, active INTEGER DEFAULT 1, sort INTEGER DEFAULT 0);
  CREATE INDEX IF NOT EXISTS i_q ON queries(user_id); CREATE INDEX IF NOT EXISTS i_o ON orders(user_id); CREATE INDEX IF NOT EXISTS i_r ON replies(query_id);");
  if (!(int)$p->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn()) {
    $p->prepare("INSERT INTO users(name,email,pass,role,created) VALUES('Admin',?,?, 'admin',?)")
      ->execute([ADMIN_EMAIL, password_hash(ADMIN_PASS, PASSWORD_DEFAULT), now()]);
  }
  if (!(int)$p->query('SELECT COUNT(*) FROM packages')->fetchColumn()) {
    $s = $p->prepare('INSERT INTO packages(grp,name,price_in,price_us,spend_in,spend_us,roas,feats,hot,sort) VALUES(?,?,?,?,?,?,?,?,?,?)');
    foreach (SEED_PKGS as $i => $r) $s->execute([...$r, $i * 10]);
  }
  if (!(int)$p->query('SELECT COUNT(*) FROM brands')->fetchColumn()) {
    $s = $p->prepare('INSERT INTO brands(name,kind,note,feat,sort) VALUES(?,?,?,?,?)');
    foreach (SEED_BRANDS as $i => $r) $s->execute([$r[0], $r[1], $r[2], $r[3], $i * 10]);
  }
  if (!(int)$p->query('SELECT COUNT(*) FROM team')->fetchColumn()) {
    $s = $p->prepare('INSERT INTO team(name,role,sort) VALUES(?,?,?)');
    foreach (SEED_TEAM as $i => $r) $s->execute([$r[0], $r[1], $i * 10]);
  }
  // one-time update: contact email -> support@northlinex.com (also fixes already-live databases)
  if (!$p->query("SELECT 1 FROM settings WHERE k='mig_support_email'")->fetchColumn()) {
    $up = $p->prepare('INSERT INTO settings(k,v) VALUES(?,?) ON CONFLICT(k) DO UPDATE SET v=excluded.v');
    $up->execute(['email', 'support@northlinex.com']); $up->execute(['mig_support_email', '1']);
  }
  $p->exec("UPDATE settings SET v='917500754429' WHERE k='whatsapp' AND v='919999999999'");   // old placeholder number -> real WhatsApp
  return $p;
}
function q(string $sql, array $a = []): PDOStatement { $s = db()->prepare($sql); $s->execute($a); return $s; }
function now(): string { return gmdate('Y-m-d H:i:s'); }

/* ---------- settings (editable in Admin → Settings / Images) ---------- */
function setting(string $k, string $def = ''): string {
  static $all = null;
  if ($all === null) $all = q('SELECT k,v FROM settings')->fetchAll(PDO::FETCH_KEY_PAIR);
  return isset($all[$k]) && $all[$k] !== '' ? $all[$k] : $def;
}
function set_setting(string $k, string $v): void { q('INSERT INTO settings(k,v) VALUES(?,?) ON CONFLICT(k) DO UPDATE SET v=excluded.v', [$k, $v]); }
function upi_id(): string { return setting('upi_id', UPI_ID); }
function whatsapp(): string { return preg_replace('/\D/', '', setting('whatsapp', WHATSAPP)); }
function intl_pay(): string { return setting('intl_pay', INTL_PAY); }
function contact_email(): string { return setting('email', 'support@northlinex.com'); }
function fee(string $m): int { return (int)setting('fee_' . $m, (string)BOOK_FEE[$m]); }
function fee_txt(string $m): string { return ($m === 'us' ? '$' : '₹') . fee($m); }

/* ---------- packages ---------- */
function packages(bool $activeOnly = true): array {
  return q('SELECT * FROM packages' . ($activeOnly ? ' WHERE active=1' : '') . ' ORDER BY sort, id')->fetchAll();
}
function pkg_price(array $p, string $m): ?int { $v = $p['price_' . $m]; return $v === null || $v === '' ? null : (int)$v; }


/* ---------- brands / team / stories / reviews (Admin-editable) ---------- */
function brands(string $kind): array { return q("SELECT * FROM brands WHERE active=1 AND kind=? ORDER BY sort,id", [$kind])->fetchAll(); }
function brands_featured(): array { return q("SELECT * FROM brands WHERE active=1 AND feat=1 ORDER BY CASE kind WHEN 'platform' THEN 1 ELSE 0 END, sort, id")->fetchAll(); }
function team_members(): array { return q('SELECT * FROM team WHERE active=1 ORDER BY sort,id')->fetchAll(); }
function stories_list(): array { return q('SELECT * FROM stories WHERE active=1 ORDER BY sort,id')->fetchAll(); }
function reviews_list(): array { return q('SELECT * FROM reviews WHERE active=1 ORDER BY sort,id')->fetchAll(); }
function ig_url(): string { $u = setting('ig_url', 'https://www.instagram.com/aahritya.tv/'); return preg_match('~^https://(www\.)?instagram\.com/~i', $u) ? $u : 'https://www.instagram.com/aahritya.tv/'; }
function ig_handle(): string { return preg_match('~instagram\.com/([A-Za-z0-9._]+)~i', ig_url(), $m) ? '@' . $m[1] : 'Instagram'; }
/** Instagram post / reel / profile URL -> iframe embed URL ('' if not an Instagram link). */
function ig_embed(string $u): string {
  if (preg_match('~^https://(?:www\.)?instagram\.com/(p|reel|reels|tv)/([A-Za-z0-9_-]+)~i', $u, $m)) return 'https://www.instagram.com/' . ($m[1] === 'reels' ? 'reel' : strtolower($m[1])) . '/' . $m[2] . '/embed/';
  if (preg_match('~^https://(?:www\.)?instagram\.com/([A-Za-z0-9._]+)/?(?:\?.*)?$~i', $u, $m) && !in_array(strtolower($m[1]), ['p', 'reel', 'reels', 'tv', 'explore', 'accounts'], true)) return 'https://www.instagram.com/' . $m[1] . '/embed/';
  return '';
}
function initials(string $n): string { $w = preg_split('/\s+/', trim($n)) ?: []; return strtoupper(mb_substr($w[0] ?? '?', 0, 1) . (count($w) > 1 ? mb_substr(end($w), 0, 1) : '')); }
function phone_pretty(): string { $w = whatsapp(); return strlen($w) === 12 && str_starts_with($w, '91') ? '+91 ' . substr($w, 2, 5) . ' ' . substr($w, 7) : '+' . $w; }
/** Saves an uploaded short video (mp4 / webm). Returns [path|null, error]. */
function save_video(string $field): array {
  $f = $_FILES[$field] ?? null;
  if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) return [null, ''];
  if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) return [null, 'Video is bigger than your hosting upload limit (' . ini_get('upload_max_filesize') . '). Compress it or raise upload_max_filesize / post_max_size in cPanel → MultiPHP INI Editor.'];
  if ($f['error'] !== UPLOAD_ERR_OK) return [null, 'Upload failed (error ' . $f['error'] . ').'];
  if ($f['size'] > 80 * 1024 * 1024) return [null, 'Video must be under 80 MB (30 MB or less loads fastest).'];
  $h = (string)@file_get_contents($f['tmp_name'], false, null, 0, 12);
  $ext = substr($h, 4, 4) === 'ftyp' ? 'mp4' : (str_starts_with($h, "\x1A\x45\xDF\xA3") ? 'webm' : null);
  if (!$ext) return [null, 'Only MP4 or WebM videos are allowed.'];
  @mkdir(__DIR__ . '/uploads', 0755, true);
  $name = 'uploads/' . bin2hex(random_bytes(6)) . '.' . $ext;
  if (!move_uploaded_file($f['tmp_name'], __DIR__ . '/' . $name)) return [null, 'Could not save file (is uploads/ writable?).'];
  return [$name, ''];
}

/* ---------- images ---------- */
/** Site base path, e.g. "/" or "/site/" — needed because url() inside CSS variables resolves against the stylesheet. */
function base(): string { $d = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/'); return $d . '/'; }
function media(string $key): string { $v = setting('img_' . $key); return $v !== '' && is_file(__DIR__ . '/' . $v) ? $v : ''; }
function imgcls(string $k): string { return media($k) ? ' has-img' : ''; }
function imgsty(string $k): string { $m = media($k); return $m ? ' style="--img:url(\'' . e(base() . $m) . '\')"' : ''; }
function caseimg(int $n): string { $m = media('case' . $n); return $m ? '<img class="cimg" src="' . e($m) . '" alt="" loading="lazy">' : ''; }
/** Saves an uploaded image from $_FILES[$field]. Returns [path|null, error]. */
function save_upload(string $field, array $mimes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif']): array {
  $f = $_FILES[$field] ?? null;
  if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) return [null, ''];
  if ($f['error'] !== UPLOAD_ERR_OK) return [null, 'Upload failed (error ' . $f['error'] . ').'];
  if ($f['size'] > 3 * 1024 * 1024) return [null, 'Image must be under 3 MB.'];
  $i = @getimagesize($f['tmp_name']);
  $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'][$i['mime'] ?? ''] ?? null;
  if (!$ext || !in_array($i['mime'], $mimes, true)) return [null, 'Allowed formats: ' . implode(', ', array_map(fn($m) => strtoupper(substr($m, 6)), $mimes)) . '.'];
  @mkdir(__DIR__ . '/uploads', 0755, true);
  $name = 'uploads/' . bin2hex(random_bytes(6)) . '.' . $ext;
  if (!move_uploaded_file($f['tmp_name'], __DIR__ . '/' . $name)) return [null, 'Could not save file (is uploads/ writable?).'];
  return [$name, ''];
}
function drop_file(?string $path): void { if ($path && str_starts_with($path, 'uploads/') && !str_contains($path, '..')) @unlink(__DIR__ . '/' . $path); }
/** :root CSS variables for the logo (custom upload overrides default). */
function logo_css(): string {
  $l = media('logo');
  if (!$l) return '';
  $i = @getimagesize(__DIR__ . '/' . $l); $ar = $i ? round($i[0] / max(1, $i[1]), 4) : 3.88;
  return '<style>:root{--logo-url:url(' . e(base() . $l) . ');--logo-ar:' . $ar . ' / 1}</style>';
}
function av(string $p): string { return $p . '?v=' . (@filemtime(__DIR__ . '/' . $p) ?: 1); }
function favicon_href(): string { return media('favicon') ?: 'assets/favicon.svg'; }

/* ---------- helpers ---------- */
function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function redir(string $u): never { header('Location: ' . $u); exit; }
function csrf_field(): string { $_SESSION['c'] ??= bin2hex(random_bytes(16)); return '<input type="hidden" name="c" value="' . $_SESSION['c'] . '">'; }
function csrf_check(): void { if (!hash_equals($_SESSION['c'] ?? '', (string)($_POST['c'] ?? ''))) { http_response_code(400); die('Session expired — go back and try again.'); } }
function flash(?string $m = null): string { if ($m !== null) { $_SESSION['f'] = $m; return ''; } $f = $_SESSION['f'] ?? ''; unset($_SESSION['f']); return $f; }
function me(): ?array {
  static $u = false;
  if ($u === false) { $u = null; if (!empty($_SESSION['uid'])) $u = q('SELECT * FROM users WHERE id=?', [$_SESSION['uid']])->fetch() ?: null; }
  return $u;
}
function need(?string $role = null): array {
  $u = me(); if (!$u) redir('login.php');
  if ($role && $u['role'] !== $role) { http_response_code(403); die('Forbidden'); }
  return $u;
}
/** Visitor country (ISO code) from CDN/host headers, else a cached IP lookup. null = unknown. */
function geo_country(): ?string {
  foreach (['HTTP_CF_IPCOUNTRY', 'HTTP_CLOUDFRONT_VIEWER_COUNTRY', 'HTTP_X_VERCEL_IP_COUNTRY', 'HTTP_X_APPENGINE_COUNTRY', 'GEOIP_COUNTRY_CODE', 'HTTP_X_COUNTRY_CODE'] as $k) {
    $v = strtoupper(trim((string)($_SERVER[$k] ?? '')));
    if (preg_match('/^[A-Z]{2}$/', $v) && !in_array($v, ['XX', 'T1'], true)) return $v;
  }
  $ip = '';
  foreach (['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'] as $k) {
    if (!empty($_SERVER[$k])) { $c = trim(explode(',', (string)$_SERVER[$k])[0]); if (filter_var($c, FILTER_VALIDATE_IP)) { $ip = $c; break; } }
  }
  if (!$ip || !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) return null;
  try {
    $hit = q('SELECT country FROM geo_cache WHERE ip=? AND ts>?', [$ip, time() - 86400 * 30])->fetchColumn();
    if ($hit) return (string)$hit;
    $ctx = stream_context_create(['http' => ['timeout' => 1.5, 'ignore_errors' => true, 'header' => "User-Agent: NorthlineX\r\n"]]);
    foreach (['https://ipapi.co/' . $ip . '/country/', 'http://ip-api.com/line/' . $ip . '?fields=countryCode'] as $url) {
      $r = strtoupper(trim((string)@file_get_contents($url, false, $ctx)));
      if (preg_match('/^[A-Z]{2}$/', $r)) {
        q('INSERT OR REPLACE INTO geo_cache(ip,country,ts) VALUES(?,?,?)', [$ip, $r, time()]);
        if (random_int(1, 50) === 1) q('DELETE FROM geo_cache WHERE ts<?', [time() - 86400 * 60]);
        return $r;
      }
    }
  } catch (Throwable $e) {}
  return null;
}
/** 'in' (₹) or 'us' ($). Manual choice (?m= / toggle) wins; otherwise India IP -> INR, everyone else -> USD. */
function market(): string {
  $set = function (string $m, int $days) { $_COOKIE['m'] = $m; if (!headers_sent()) setcookie('m', $m, time() + 86400 * $days, '/', '', !empty($_SERVER['HTTPS']), false); };
  if (isset($_GET['m']) && in_array($_GET['m'], ['in', 'us'], true)) { $set($_GET['m'], 90); return $_GET['m']; }
  if (in_array($_COOKIE['m'] ?? '', ['in', 'us'], true)) return $_COOKIE['m'];
  $c = geo_country();
  if ($c === null) return 'in';          // unknown: default India; browser-timezone fallback runs in home.js
  $m = $c === 'IN' ? 'in' : 'us';
  $set($m, 7);
  return $m;
}
function indian(int $n): string { $s = (string)$n; if (strlen($s) <= 3) return $s; return preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', substr($s, 0, -3)) . ',' . substr($s, -3); }
function money(int $n, string $m): string { return $m === 'us' ? '$' . number_format($n) : '₹' . indian($n); }
function clean(string $k, int $max = 200): string { return mb_substr(trim((string)($_POST[$k] ?? '')), 0, $max); }
function badge(string $s): string { return '<span class="b b-' . e($s) . '">' . e(str_replace('_', ' ', $s)) . '</span>'; }
function ago(string $d): string { return e(date('d M, H:i', strtotime($d . ' UTC') + 19800)); } // shown in IST

const ICO_MOON = '<svg class="moon" viewBox="0 0 24 24"><path d="M21 12.8A9 9 0 1111.2 3a7 7 0 009.8 9.8z"/></svg>';
const ICO_SUN = '<svg class="sun" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4.2"/><path d="M12 2.5v2.3M12 19.2v2.3M2.5 12h2.3M19.2 12h2.3M5.3 5.3l1.6 1.6M17.1 17.1l1.6 1.6M5.3 18.7l1.6-1.6M17.1 6.9l1.6-1.6"/></svg>';

/** Header for login / signup / dashboards / payment pages (the home page has its own). */
function head(string $title, string $cls = ''): void {
  $u = me();
  echo '<!doctype html><html lang="en" data-theme="light"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
     . '<title>' . e($title) . '</title><meta name="robots" content="noindex">'
     . '<link rel="icon" href="' . e(favicon_href()) . '"><link rel="preload" href="assets/fonts/inter.woff2" as="font" type="font/woff2" crossorigin>'
     . '<link rel="stylesheet" href="' . av('assets/style.css') . '">' . logo_css()
     . '<script>try{var t=localStorage.getItem("nx-theme");if(t==="light"||t==="dark")document.documentElement.dataset.theme=t}catch(e){}</script></head><body class="' . e($cls) . '">'
     . '<header class="hd"><div class="w nav"><a href="index.php" aria-label="NorthlineX home"><span class="logo" role="img" aria-label="NorthlineX"></span></a><div class="nr">'
     . '<button class="tbtn" id="tg" aria-label="Toggle dark / light mode">' . ICO_MOON . ICO_SUN . '</button>';
  if ($u) echo '<a class="btn s" href="' . ($u['role'] === 'admin' ? 'admin.php' : 'dashboard.php') . '">Dashboard</a><a class="btn g s" href="logout.php">Logout</a>';
  else echo '<a class="btn g s" href="login.php">Login</a><a class="btn s" href="register.php">Sign up</a>';
  echo '</div></div></header>';
}
function foot(): void { echo '<script src="' . av('assets/app.js') . '" defer></script></body></html>'; }
