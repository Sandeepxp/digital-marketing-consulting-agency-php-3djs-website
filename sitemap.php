<?php
require __DIR__ . '/inc/core.php';
header('Content-Type: application/xml; charset=utf-8');
$paths = ['', 'solutions', 'work', 'pricing', 'about', 'careers', 'contact', 'book', 'privacy', 'terms', 'refunds'];
foreach (array_keys(SERVICES) as $s) $paths[] = 'solutions/' . $s;
$today = date('Y-m-d');
$prio = fn(string $p): string => $p === '' ? '1.0' : ($p === 'solutions' ? '0.9' : (str_starts_with($p, 'solutions/') ? '0.8' : (in_array($p, ['work', 'pricing', 'about', 'contact', 'book'], true) ? '0.7' : (in_array($p, ['privacy', 'terms', 'refunds'], true) ? '0.3' : '0.6'))));
$freq = fn(string $p): string => in_array($p, ['privacy', 'terms', 'refunds'], true) ? 'monthly' : 'weekly';
echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">';
foreach (REGIONS as $c => $_) foreach ($paths as $p) {
  if ($p === 'solutions/usa-launch' && $c !== 'us') continue;
  echo '<url><loc>' . e(origin() . u($p, $c)) . '</loc><lastmod>' . $today . '</lastmod><changefreq>' . $freq($p) . '</changefreq><priority>' . $prio($p) . '</priority>';
  echo '<xhtml:link rel="alternate" hreflang="x-default" href="' . e(origin() . u($p, 'us')) . '"/>';
  foreach (REGIONS as $c2 => $r2) { if ($p === 'solutions/usa-launch' && $c2 !== 'us') continue; echo '<xhtml:link rel="alternate" hreflang="' . e($r2['hl']) . '" href="' . e(origin() . u($p, $c2)) . '"/>'; }
  echo '</url>';
}
echo '</urlset>';
