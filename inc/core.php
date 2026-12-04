<?php
declare(strict_types=1);
require_once __DIR__ . '/../lib.php';
require_once __DIR__ . '/content.php';

const REGIONS = [
  'in' => ['name' => 'India', 'mk' => 'in', 'cur' => '₹', 'hl' => 'en-IN', 'uk' => true],
  'us' => ['name' => 'United States', 'mk' => 'us', 'cur' => '$', 'hl' => 'en-US', 'uk' => false],
  'uk' => ['name' => 'United Kingdom', 'mk' => 'us', 'cur' => '$', 'hl' => 'en-GB', 'uk' => true],
  'ca' => ['name' => 'Canada', 'mk' => 'us', 'cur' => '$', 'hl' => 'en-CA', 'uk' => false],
  'au' => ['name' => 'Australia', 'mk' => 'us', 'cur' => '$', 'hl' => 'en-AU', 'uk' => true],
  'ae' => ['name' => 'UAE & Middle East', 'mk' => 'us', 'cur' => '$', 'hl' => 'en-AE', 'uk' => true],
];
const COUNTRY_REGION = ['IN' => 'in', 'US' => 'us', 'GB' => 'uk', 'CA' => 'ca', 'AU' => 'au', 'AE' => 'ae', 'SA' => 'ae', 'QA' => 'ae', 'KW' => 'ae', 'OM' => 'ae', 'BH' => 'ae'];

/** Current region code (set by site.php). */
function rg(): string { return $GLOBALS['RG'] ?? 'in'; }
function rc(?string $r = null): array { return REGIONS[$r ?? rg()]; }
function rmk(): string { return rc()['mk']; }
function u(string $path = '', ?string $r = null): string { $p = trim($path, '/'); return base() . ($r ?? rg()) . '/' . ($p === '' ? '' : $p . '/'); }
function tx(string $s): string {
  $s = str_replace('{fee}', fee_txt(rmk()), $s);
  if (rc()['uk']) $s = strtr($s, ['optimization' => 'optimisation', 'Optimization' => 'Optimisation', 'optimize' => 'optimise', 'Optimize' => 'Optimise', 'optimized' => 'optimised', 'organize' => 'organise', 'analyze' => 'analyse', 'prioritize' => 'prioritise', 'color' => 'colour', 'Color' => 'Colour', 'center' => 'centre', 'catalog ' => 'catalogue ']);
  return $s;
}
function te(string $s): string { return e(tx($s)); }
function origin(): string {
  $o = rtrim(setting('site_url'), '/');
  if ($o !== '') return preg_replace('~' . preg_quote(rtrim(base(), '/'), '~') . '$~', '', $o);
  $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
  return ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
}
function detect_region(): string {
  $c = $_COOKIE['rg'] ?? '';
  if (isset(REGIONS[$c])) return $c;
  $g = geo_country();
  return $g !== null ? (COUNTRY_REGION[$g] ?? 'us') : 'in';
}
function remember_region(string $r): void {
  $_COOKIE['rg'] = $r; $_COOKIE['m'] = REGIONS[$r]['mk'];
  if (!headers_sent()) { $o = ['expires' => time() + 86400 * 90, 'path' => '/', 'secure' => !empty($_SERVER['HTTPS']), 'samesite' => 'Lax']; setcookie('rg', $r, $o); setcookie('m', REGIONS[$r]['mk'], $o); }
}
function money_r(int $n): string { return money($n, rmk()); }

/* ---------- icons ---------- */
const ARROW = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';
const CARET = '<svg class="car" viewBox="0 0 12 12" aria-hidden="true"><path d="M2 4l4 4 4-4"/></svg>';

/* ---------- SEO: BreadcrumbList schema from the current path ---------- */
function breadcrumb_ld(string $path): ?array {
  $path = trim($path, '/');
  if ($path === '') return null;
  $segs = explode('/', $path);
  $items = [['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => origin() . u()]];
  $labels = ['solutions' => 'Solutions', 'work' => 'Work', 'pricing' => 'Pricing', 'about' => 'About', 'careers' => 'Careers', 'contact' => 'Contact', 'book' => 'Book a Strategy Call', 'privacy' => 'Privacy Policy', 'terms' => 'Terms of Service', 'refunds' => 'Refund & Cancellation Policy'];
  $acc = '';
  foreach ($segs as $i => $s) {
    $acc .= ($acc === '' ? '' : '/') . $s;
    $name = $labels[$s] ?? null;
    if ($name === null && $i === 1 && $segs[0] === 'solutions' && isset(SERVICES[$s])) $name = SERVICES[$s]['name'];
    if ($name === null) $name = ucwords(str_replace('-', ' ', $s));
    $items[] = ['@type' => 'ListItem', 'position' => $i + 2, 'name' => $name, 'item' => origin() . u($acc)];
  }
  return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $items];
}

/* ---------- shell ---------- */
function sh_head(array $m): void {
  $path = $GLOBALS['PATH'] ?? '';
  $title = $m['title'] ?? SITE; $desc = tx($m['desc'] ?? 'NorthlineX is a digital marketing agency and performance marketing consultancy: paid media, creative and measurement for brands that grow on profit.');
  if (strlen($desc) > 160) $desc = rtrim(substr($desc, 0, 157)) . '...';
  $canon = origin() . u($path);
  $me = me(); $GLOBALS['ME'] = $me;
  $og = media('og');
  echo '<!doctype html><html lang="' . e(rc()['hl']) . '" data-theme="light"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">';
  echo '<title>' . e($title) . '</title><meta name="description" content="' . e($desc) . '">';
  if (!empty($m['noindex'])) echo '<meta name="robots" content="noindex, follow">';
  else echo '<meta name="robots" content="index, follow, max-image-preview:large">';
  echo '<link rel="canonical" href="' . e($canon) . '">';
  foreach (REGIONS as $c => $r) echo '<link rel="alternate" hreflang="' . e($r['hl']) . '" href="' . e(origin() . u($path, $c)) . '">';
  echo '<link rel="alternate" hreflang="x-default" href="' . e(origin() . u($path, 'us')) . '">';
  echo '<meta property="og:type" content="website"><meta property="og:site_name" content="NorthlineX"><meta property="og:locale" content="' . e(rc()['hl']) . '"><meta property="og:title" content="' . e($title) . '"><meta property="og:description" content="' . e($desc) . '"><meta property="og:url" content="' . e($canon) . '">';
  if ($og) echo '<meta property="og:image" content="' . e(origin() . base() . $og) . '"><meta property="og:image:alt" content="NorthlineX — Digital Marketing Agency"><meta name="twitter:card" content="summary_large_image"><meta name="twitter:title" content="' . e($title) . '"><meta name="twitter:description" content="' . e($desc) . '"><meta name="twitter:image" content="' . e(origin() . base() . $og) . '">';
  else echo '<meta name="twitter:card" content="summary"><meta name="twitter:title" content="' . e($title) . '"><meta name="twitter:description" content="' . e($desc) . '">';
  echo '<meta name="theme-color" content="#0f1f4d"><link rel="icon" href="' . e(base() . favicon_href()) . '">';
  echo '<link rel="preload" href="' . e(base()) . 'assets/fonts/inter.woff2" as="font" type="font/woff2" crossorigin>';
  echo '<link rel="stylesheet" href="' . e(base() . av('assets/site.css')) . '">' . logo_css();
  echo '<script>try{var t=localStorage.getItem("nx-theme");if(t==="dark"||t==="light")document.documentElement.setAttribute("data-theme",t)}catch(e){}document.documentElement.className="js"</script>';
  if (!empty($m['ld'])) echo '<script type="application/ld+json">' . json_encode($m['ld'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>';
  $bc = breadcrumb_ld($path);
  if ($bc) echo '<script type="application/ld+json">' . json_encode($bc, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>';
  echo '</head><body><a class="skip" href="#main">Skip to content</a>';
  sh_header();
  echo '<main id="main">';
}

function sh_header(): void {
  $me = $GLOBALS['ME'] ?? null; $path = $GLOBALS['PATH'] ?? ''; $cur = explode('/', trim($path, '/'))[0] ?? '';
  $on = fn(string $p) => $cur === $p ? ' class="on"' : '';
  ?>
<header class="hdr"><div class="wrap nav">
  <a class="brand" href="<?= e(u()) ?>" aria-label="NorthlineX home"><span class="logo" role="img" aria-label="NorthlineX"></span></a>
  <ul class="menu" id="menu">
    <li class="hasm"><button type="button" aria-expanded="false" aria-controls="mega">Solutions <?= CARET ?></button>
      <div class="mega" id="mega"><div class="wrap">
        <?php foreach (PILLARS as $k => [$pn, $pd, $svs]): ?><div class="mcol"><h4><?= e($pn) ?></h4><?php foreach ($svs as $s) echo '<a href="' . e(u('solutions/' . $s)) . '">' . e(SERVICES[$s]['name']) . '</a>'; ?></div><?php endforeach; ?>
        <div class="maside"><b>Not sure where to start?</b><p>Book a one-to-one strategy call and we will map the right channels, budget and plan for your business.</p><a class="btn brand sm" href="<?= e(u('book')) ?>">Book call · <?= e(fee_txt(rmk())) ?> <?= ARROW ?></a></div>
      </div></div></li>
    <li><a href="<?= e(u('work')) ?>"<?= $on('work') ?>>Work</a></li>
    <li><a href="<?= e(u('pricing')) ?>"<?= $on('pricing') ?>>Pricing</a></li>
    <li><a href="<?= e(u('about')) ?>"<?= $on('about') ?>>About</a></li>
    <li><a href="<?= e(u('careers')) ?>"<?= $on('careers') ?>>Careers</a></li>
    <li><a href="<?= e(u('contact')) ?>"<?= $on('contact') ?>>Contact</a></li>
    <?php if ($me): ?><li class="mo"><a href="<?= $me['role'] === 'admin' ? base() . 'admin.php' : base() . 'dashboard.php' ?>">Dashboard</a></li><li class="mo"><a href="<?= e(base()) ?>logout.php">Logout</a></li>
    <?php else: ?><li class="mo"><a href="<?= e(base()) ?>login.php">Login</a></li><li class="mo"><a href="<?= e(base()) ?>register.php">Sign up</a></li><?php endif; ?>
  </ul>
  <div class="nr">
    <div class="rgn" id="rgn"><button type="button" aria-expanded="false" aria-label="Choose region"><?= strtoupper(rg()) ?> · <?= e(rc()['cur']) ?> <?= CARET ?></button>
      <div class="rlist"><?php foreach (REGIONS as $c => $r) echo '<a' . ($c === rg() ? ' class="on"' : '') . ' href="' . e(u($path, $c)) . '" data-r="' . $c . '">' . e($r['name']) . '<span>' . ($r['mk'] === 'in' ? '₹ INR' : '$ USD') . '</span></a>'; ?></div></div>
    <button class="ib" id="tg" type="button" aria-label="Toggle dark / light mode"><svg class="moon" viewBox="0 0 24 24"><path d="M21 12.8A9 9 0 1111.2 3a7 7 0 009.8 9.8z"/></svg><svg class="sun" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4.2"/><path d="M12 2.5v2.3M12 19.2v2.3M2.5 12h2.3M19.2 12h2.3M5.3 5.3l1.6 1.6M17.1 17.1l1.6 1.6M5.3 18.7l1.6-1.6M17.1 6.9l1.6-1.6"/></svg></button>
    <?php if ($me): ?><a class="btn gho sm nlogin" href="<?= $me['role'] === 'admin' ? base() . 'admin.php' : base() . 'dashboard.php' ?>">Dashboard</a>
    <?php else: ?><a class="btn gho sm nlogin" href="<?= e(base()) ?>login.php">Login</a><?php endif; ?>
    <a class="btn pri sm cta" href="<?= e(u('book')) ?>">Book call · <?= e(fee_txt(rmk())) ?></a>
    <button class="ib burger" id="burger" type="button" aria-label="Open menu" aria-expanded="false"><svg viewBox="0 0 24 24"><path d="M4 8h16M4 16h16"/></svg></button>
  </div>
</div></header>
<?php }

function sh_foot(): void {
  $path = $GLOBALS['PATH'] ?? '';
  $home = ($GLOBALS['PATH'] ?? '') === '';
  ?>
</main>
<footer class="ft"><div class="wrap">
  <div class="fg">
    <div><span class="brand"><span class="logo" role="img" aria-label="NorthlineX"></span></span><p>Performance marketing consultancy. Paid media, creative and measurement for brands that grow on profit.</p>
      <p style="margin-top:16px"><a class="link" href="mailto:<?= e(contact_email()) ?>"><?= e(contact_email()) ?></a><br><a class="link" href="https://wa.me/<?= e(whatsapp()) ?>">WhatsApp <?= e(phone_pretty()) ?></a></p></div>
    <div><h4>Solutions</h4><ul><?php foreach (PILLARS as $k => [$pn]) echo '<li><a href="' . e(u('solutions') . '#' . $k) . '">' . e($pn) . '</a></li>'; ?><li><a href="<?= e(u('solutions')) ?>">All solutions</a></li></ul></div>
    <div><h4>Company</h4><ul><li><a href="<?= e(u('about')) ?>">About</a></li><li><a href="<?= e(u('work')) ?>">Work</a></li><li><a href="<?= e(u('pricing')) ?>">Pricing</a></li><li><a href="<?= e(u('careers')) ?>">Careers</a></li><li><a href="<?= e(u('contact')) ?>">Contact</a></li></ul></div>
    <div><h4>Markets</h4><ul><?php foreach (REGIONS as $c => $r) echo '<li><a href="' . e(u($path, $c)) . '">' . e($r['name']) . '</a></li>'; ?></ul></div>
    <div><h4>Account</h4><ul><li><a href="<?= e(base()) ?>login.php">Login</a></li><li><a href="<?= e(base()) ?>register.php">Sign up</a></li><li><a href="<?= e(u('book')) ?>">Book a strategy call</a></li><li><a href="<?= e(base()) ?>assets/northline-portfolio.pdf" download>Portfolio (PDF)</a></li></ul>
      <h4 style="margin-top:22px">Legal</h4><ul><li><a href="<?= e(u('privacy')) ?>">Privacy</a></li><li><a href="<?= e(u('terms')) ?>">Terms</a></li><li><a href="<?= e(u('refunds')) ?>">Refunds</a></li></ul></div>
  </div>
  <div class="fb"><span>© <?= date('Y') ?> NorthlineX · northlinex.com</span><span><?= e(rc()['name']) ?> · prices in <?= e(rmk() === 'in' ? 'INR (₹)' : 'USD ($)') ?></span></div>
</div></footer>
<a class="wa" href="https://wa.me/<?= e(whatsapp()) ?>" target="_blank" rel="noopener" aria-label="Chat on WhatsApp"><svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a10 10 0 00-8.6 15.1L2 22l5-1.3A10 10 0 1012 2zm5.2 14.1c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .2-3.3-.7a11.6 11.6 0 01-4.8-4.2c-.4-.5-1.2-1.6-1.2-3s.7-2 1-2.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.8 2c.1.2.1.4 0 .5l-.3.5-.4.4c-.1.2-.3.3-.1.6.2.3.7 1.2 1.5 1.9a7 7 0 002 1.3c.3.1.5.1.6-.1l.9-1c.2-.3.4-.2.6-.1l1.9.9c.3.1.5.2.6.3.1.2.1.8-.1 1.4z"/></svg><span>WhatsApp</span></a>
<script src="<?= e(base() . av('assets/site.js')) ?>" defer></script>
<?php if ($home): ?><script>(function(){if(innerWidth<900||(navigator.connection&&navigator.connection.saveData)||matchMedia('(prefers-reduced-motion:reduce)').matches)return;var go=function(){var a=document.createElement('script');a.src='<?= e(base() . av('assets/three.min.js')) ?>';a.onload=function(){var b=document.createElement('script');b.src='<?= e(base() . av('assets/hero3d.js')) ?>';document.body.appendChild(b)};document.body.appendChild(a)};window.requestIdleCallback?requestIdleCallback(go,{timeout:2500}):setTimeout(go,1200)})()</script><?php endif; ?>
</body></html>
<?php }

/** Inner-page hero. */
function ph(string $eyebrow, string $h1, string $lead = '', array $crumbs = [], string $cta = ''): void { ?>
<section class="ph"><div class="wrap">
  <nav class="crumb" aria-label="Breadcrumb"><a href="<?= e(u()) ?>">Home</a><?php foreach ($crumbs as $l => $t) echo '<span>/</span>' . ($l ? '<a href="' . e($l) . '">' . e($t) . '</a>' : '<span>' . e($t) . '</span>'); ?></nav>
  <span class="eyebrow"><?= te($eyebrow) ?></span>
  <h1 class="d"><?= $h1 ?></h1>
  <?php if ($lead): ?><p class="lead"><?= te($lead) ?></p><?php endif; ?>
  <?= $cta ?>
</div></section>
<?php }

/** Cycles bold section colours (t1..t4) on marketing pages; plain on forms/legal. */
function tn(): string {
  $p = explode('/', trim($GLOBALS['PATH'] ?? '', '/'))[0] ?? '';
  if (in_array($p, ['privacy', 'terms', 'refunds', 'contact', 'book', 'careers'], true)) return '';
  static $i = 0; $t = ['t1', 't3', 't2', 't4']; return $t[$i++ % 4] . ' ';
}
