<?php
// Root: send each visitor to their market's site (India -> /in/, USA -> /us/, UK -> /uk/ ...). Override with ?r=uk.
// SEO note: this is a deliberate 302 (temporary, region-based) redirect, not a 301 — the region
// decides the destination, so the redirect must stay temporary. The indexable home pages are
// /in/ /us/ /uk/ /ca/ /au/ /ae/ (canonical per region, all listed in sitemap.xml with hreflang).
// Live site: https://northlinex.com — set Admin -> Settings -> Site URL to https://northlinex.com
// so canonicals, hreflang and the sitemap all use northlinex.com.
require __DIR__ . '/inc/core.php';
$r = strtolower((string)($_GET['r'] ?? ''));
if (!isset(REGIONS[$r])) $r = detect_region();
header('Cache-Control: no-store'); header('Location: ' . u('', $r), true, 302); exit;
