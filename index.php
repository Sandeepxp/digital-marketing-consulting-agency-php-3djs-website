<?php
// Root: send each visitor to their market's site (India -> /in/, USA -> /us/, UK -> /uk/ ...). Override with ?r=uk.
require __DIR__ . '/inc/core.php';
$r = strtolower((string)($_GET['r'] ?? ''));
if (!isset(REGIONS[$r])) $r = detect_region();
header('Cache-Control: no-store'); header('Location: ' . u('', $r), true, 302); exit;
