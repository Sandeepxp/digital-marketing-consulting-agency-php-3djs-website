<?php
// Reusable page sections. Content comes from content.php and the database (Admin).
function wm(array $b): string {
  $img = !empty($b['logo']) && is_file(__DIR__ . '/../' . $b['logo']);
  return $img ? '<img src="' . e(base() . $b['logo']) . '" alt="' . e($b['name']) . '" loading="lazy">' : '<span>' . e($b['name']) . '</span>';
}
function sh(string $eyebrow, string $h2, string $lead = '', bool $center = false): void { ?>
<div class="sh rv<?= $center ? ' c' : '' ?>"><span class="eyebrow"><?= te($eyebrow) ?></span><h2 class="d"><?= $h2 ?></h2><?php if ($lead): ?><p class="lead"><?= te($lead) ?></p><?php endif; ?></div>
<?php }

function sec_trust(): void {
  $all = brands_featured(); $b = array_filter($all, fn($x) => $x['kind'] !== 'platform'); $pl = array_filter($all, fn($x) => $x['kind'] === 'platform');
  if (!$b && !$pl) return; ?>
<section class="trust" aria-label="Brands and platforms we work with"><div class="wrap">
  <?php if ($b): ?><div class="tg"><small>Brands we've worked with</small><ul><?php foreach ($b as $x) echo '<li class="bl' . (!empty($x['logo']) ? ' im' : '') . '">' . wm($x) . '</li>'; ?></ul></div><?php endif; ?>
  <?php if ($pl): ?><div class="tg"><small>Platforms we run ads on</small><ul><?php foreach ($pl as $x) echo '<li class="bl' . (!empty($x['logo']) ? ' im' : '') . '">' . wm($x) . '</li>'; ?></ul></div><?php endif; ?>
</div></section>
<?php }

function sec_help(): void { ?>
<section class="<?= tn() ?>sec"><div class="wrap">
  <?php sh('Where to start', 'How can we help you <em>get found?</em>', 'Pick what you need most right now. We will show you how we approach it.'); ?>
  <div class="help rv" id="help"><?php foreach (['paid-social' => 'Meta ads', 'paid-search' => 'Google ads', 'performance-creative' => 'Creative', 'tracking-analytics' => 'Tracking', 'organic-social' => 'Social media', 'website-design' => 'Website', 'usa-launch' => 'Launch in the USA'] as $s => $l):
    if ($s === 'usa-launch' && rg() !== 'us') continue; ?><button type="button" class="chip" aria-pressed="false" data-href="<?= e(u('solutions/' . $s)) ?>"><?= e($l) ?></button><?php endforeach; ?></div>
  <a class="btn pri rv" id="helpgo" href="<?= e(u('solutions')) ?>">Get started <?= ARROW ?></a>
</div></section>
<?php }

function sec_stats(): void {
  $nb = (int)q("SELECT COUNT(*) FROM brands WHERE active=1 AND kind IN ('d2c','brand')")->fetchColumn(); $na = (int)q("SELECT COUNT(*) FROM brands WHERE active=1 AND kind='artist'")->fetchColumn(); ?>
<section class="sec alt" style="padding:clamp(40px,5vw,64px) 0"><div class="wrap"><div class="stats rv">
  <div class="stat"><b><?= $nb + $na ?></b><span>collaborations</span></div>
  <div class="stat"><b><?= $nb ?></b><span>brands &amp; businesses</span></div>
  <div class="stat"><b><?= e(TEAM_SIZE) ?></b><span>people on the team</span></div>
  <div class="stat"><b><?= count(REGIONS) ?></b><span>markets served</span></div>
</div></div></section>
<?php }

function sec_pillars(bool $links = true): void { ?>
<section class="<?= tn() ?>sec" id="solutions"><div class="wrap">
  <?php sh('Solutions', 'Helping businesses <em>optimize, grow</em> and transform.', 'Four disciplines, one team. Choose a pillar to see how we work.'); ?>
  <div class="ptabs rv" role="tablist"><?php $i = 0; foreach (PILLARS as $k => [$pn]) echo '<button class="ptab" role="tab" id="t-' . $k . '" aria-controls="p-' . $k . '" aria-selected="' . ($i++ ? 'false' : 'true') . '">' . e($pn) . '</button>'; ?></div>
  <?php $i = 0; foreach (PILLARS as $k => [$pn, $pd, $svs]): ?>
  <div class="ppanel<?= $i++ ? '' : ' on' ?> rv" id="p-<?= $k ?>" role="tabpanel" aria-labelledby="t-<?= $k ?>">
    <div><h3 class="d"><?= e($pn) ?></h3><p><?= te($pd) ?></p><a class="btn gho" href="<?= e(u('solutions') . '#' . $k) ?>">Learn more <?= ARROW ?></a></div>
    <ul class="flist"><?php foreach ($svs as $s): if ($s === 'usa-launch' && rg() !== 'us') continue; ?><li><a style="flex:1;display:flex;justify-content:space-between;padding:0" href="<?= e(u('solutions/' . $s)) ?>"><?= e(SERVICES[$s]['name']) ?><svg viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a></li><?php endforeach; ?></ul>
  </div>
  <?php endforeach; ?>
</div></section>
<?php }

function sec_deliv(): void { $c = [
  ['Strategy', 'We start with your margins, customers and goals, then decide which channels deserve your budget.', '<path d="M3 17l6-6 4 4 8-8M15 7h6v6"/>'],
  ['Creative', 'Video and photo made in-house for each stage of the funnel, tested and refreshed every week.', '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M10 9l5 3-5 3z"/>'],
  ['Media', 'Meta and Google campaigns run with strict pacing, clean tracking and a weekly report you can read.', '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="4"/><path d="M12 3v3M12 18v3M3 12h3M18 12h3"/>']]; ?>
<section class="<?= tn() ?>sec alt deliv"><div class="wrap">
  <?php sh('Delivery model', 'Integrated, from <em>strategy to results.</em>', 'Customers move between platforms and devices. Our strategy, creative and media teams work as one, so the message stays consistent at every step.'); ?>
  <div class="grid g3"><?php foreach ($c as $i => [$t, $d, $ic]): ?><div class="card rv" style="--d:<?= $i * .08 ?>s"><div class="ic"><svg viewBox="0 0 24 24"><?= $ic ?></svg></div><h3><?= e($t) ?></h3><p><?= te($d) ?></p></div><?php endforeach; ?></div>
</div></section>
<?php }

function sec_steps(): void { ?>
<section class="<?= tn() ?>sec"><div class="wrap">
  <?php sh('How we work', 'A simple loop that <em>compounds.</em>', 'Four stages, one direction: up.'); ?>
  <div class="steps rv"><?php foreach (PROCESS as $i => [$t, $d]) echo '<div class="step"><span class="num">0' . ($i + 1) . '</span><h3>' . e($t) . '</h3><p>' . te($d) . '</p></div>'; ?></div>
</div></section>
<?php }

function sec_stories(bool $alt = false): void {
  $st = stories_list(); $ig = ig_url(); ?>
<section class="<?= tn() ?>sec<?= $alt ? ' alt' : '' ?>" id="stories"><div class="wrap">
  <?php sh('Our stories', 'Creative, <em>made in-house.</em>', 'Videos and ads our team shoots, edits and runs for brands. Straight from our Instagram.'); ?>
  <?php if ($st): ?>
  <div class="stories rv"><?php foreach ($st as $r): $emb = $r['link'] ? ig_embed($r['link']) : ''; ?>
    <figure class="story card">
      <?php if ($r['video'] && is_file(__DIR__ . '/../' . $r['video'])): ?>
        <div class="sv vid"><video preload="none" playsinline muted loop<?= $r['poster'] ? ' poster="' . e(base() . $r['poster']) . '"' : '' ?> src="<?= e(base() . $r['video']) ?>#t=0.1"></video><button type="button" class="sp" aria-label="Play video"><svg viewBox="0 0 24 24"><path d="M8 5l11 7-11 7z"/></svg></button></div>
      <?php elseif ($emb): ?>
        <div class="sv ig" data-embed="<?= e($emb) ?>"><button type="button" class="sl">Load Instagram post</button><noscript><a href="<?= e($r['link']) ?>">Open on Instagram</a></noscript></div>
      <?php endif; ?>
      <?php if ($r['title'] || $r['tag'] || ($r['link'] && !$emb)): ?><figcaption><?= $r['title'] ? '<b>' . e($r['title']) . '</b>' : '' ?><?= $r['tag'] ? '<span>' . e($r['tag']) . '</span>' : '' ?><?= $r['link'] ? '<a class="link" href="' . e($r['link']) . '" target="_blank" rel="noopener">Open on Instagram ↗</a>' : '' ?></figcaption><?php endif; ?>
    </figure><?php endforeach; ?></div>
  <p class="rv" style="margin-top:30px"><a class="btn gho" href="<?= e($ig) ?>" target="_blank" rel="noopener">More on Instagram <?= e(ig_handle()) ?> <?= ARROW ?></a></p>
  <?php else: ?>
  <div class="story-one rv">
    <div class="card sc"><span class="eyebrow">Instagram</span><h3 class="d"><?= e(ig_handle()) ?></h3><p>Reels, product shoots, UGC and ad creatives made by our team. Follow along to see how we turn products into stories that sell.</p><div style="display:flex;gap:12px;flex-wrap:wrap"><a class="btn pri" href="<?= e($ig) ?>" target="_blank" rel="noopener">Open Instagram <?= ARROW ?></a><a class="btn gho" href="<?= e(u('book')) ?>">Book a strategy call</a></div></div>
    <figure class="story card"><div class="sv ig" data-embed="<?= e(ig_embed($ig)) ?>"><button type="button" class="sl">Load Instagram feed</button><noscript><a href="<?= e($ig) ?>">Open on Instagram</a></noscript></div></figure>
  </div>
  <?php endif; ?>
</div></section>
<?php }

function sec_portfolio(bool $head = true): void {
  $groups = ['d2c' => ['D2C brands'], 'brand' => ['Other brands & businesses'], 'artist' => ['Artists']];
  $data = []; foreach ($groups as $k => $_) $data[$k] = brands($k);
  $nb = count($data['d2c']) + count($data['brand']); $na = count($data['artist']);
  if (!$nb && !$na) return; ?>
<section class="<?= tn() ?>sec" id="portfolio"><div class="wrap">
  <?php if ($head) sh('Portfolio', 'Brands that <em>grew with us.</em>', ($nb + $na) . ' collaborations · ' . $nb . ' brands & businesses' . ($na ? ' · ' . $na . ' artists' : '') . '. See the full approach in our portfolio deck.'); ?>
  <p class="rv"><a class="btn pri" href="<?= e(base()) ?>assets/northline-portfolio.pdf" download>Download portfolio (PDF) <?= ARROW ?></a></p>
  <?php foreach ($groups as $k => [$h]): if (!$data[$k]) continue; ?>
  <h3 class="pgrp rv"><?= e($h) ?> <span><?= count($data[$k]) ?></span></h3>
  <ul class="pf-grid pf-<?= $k ?> rv"><?php foreach ($data[$k] as $x): ?><li class="pf<?= !empty($x['logo']) ? ' im' : '' ?>"><?= wm($x) ?><?= $x['note'] ? '<small>' . e($x['note']) . '</small>' : '' ?></li><?php endforeach; ?></ul>
  <?php endforeach; ?>
</div></section>
<?php }

function sec_cases(bool $alt = false): void {
  $cs = q('SELECT * FROM cases WHERE active=1 ORDER BY sort,id')->fetchAll(); if (!$cs) return; ?>
<section class="<?= tn() ?>sec<?= $alt ? ' alt' : '' ?>" id="results"><div class="wrap">
  <?php sh('Client results', 'Measurable <em>commercial impact.</em>'); ?>
  <div class="cases rv"><?php foreach ($cs as $c): ?><article class="card case hv"><span class="tg"><?= e($c['tag']) ?></span><h3><?= e($c['client']) ?></h3><div class="big"><?= e($c['metric']) ?><small><?= e($c['label']) ?></small></div><p><?= e($c['body']) ?></p></article><?php endforeach; ?></div>
</div></section>
<?php }

function sec_reviews(bool $alt = true): void {
  $rv = reviews_list(); if (!$rv) return; ?>
<section class="<?= tn() ?>sec<?= $alt ? ' alt' : '' ?>" id="reviews"><div class="wrap">
  <?php sh('Testimonials', 'What clients <em>say.</em>'); ?>
  <div class="revs rv"><?php foreach ($rv as $r): ?><figure class="card rev"><blockquote>“<?= e($r['body']) ?>”</blockquote><figcaption><b><?= e($r['name']) ?></b><?= $r['role'] ? '<span>' . e($r['role']) . '</span>' : '' ?></figcaption></figure><?php endforeach; ?></div>
</div></section>
<?php }

function sec_team(bool $alt = false): void {
  $tm = team_members(); if (!$tm) return; $more = setting('team_more', '10+'); ?>
<section class="<?= tn() ?>sec<?= $alt ? ' alt' : '' ?>" id="team"><div class="wrap">
  <?php sh('Team', 'The people behind <em>the growth.</em>', setting('team_brief', TEAM_BRIEF_DEFAULT)); ?>
  <ul class="team rv"><?php foreach ($tm as $x): ?><li class="tm card"><span class="av"><?php if (!empty($x['photo']) && is_file(__DIR__ . '/../' . $x['photo'])): ?><img src="<?= e(base() . $x['photo']) ?>" alt="<?= e($x['name']) ?>" loading="lazy"><?php else: echo e(initials($x['name'])); endif; ?></span><b><?= e($x['name']) ?></b><small><?= e($x['role']) ?></small></li><?php endforeach; ?>
  <?php if ($more !== '0'): ?><li class="tm card more"><span class="av"><?= e($more) ?></span><b>and more</b><small>creators, editors &amp; media buyers</small></li><?php endif; ?></ul>
</div></section>
<?php }

function sec_markets(bool $alt = true): void { ?>
<section class="<?= tn() ?>sec<?= $alt ? ' alt' : '' ?>"><div class="wrap">
  <?php sh('Markets', 'Global strategy, <em>local execution.</em>', 'One playbook, adapted to how each market buys, pays and watches. Pick your market.'); ?>
  <div class="grid g3"><?php $i = 0; foreach (REGIONS as $c => $r): ?><a class="card mkt rv" style="--d:<?= ($i++ % 3) * .06 ?>s" href="<?= e(u('', $c)) ?>"><span class="cur"><?= $r['mk'] === 'in' ? '₹ INR' : '$ USD' ?></span><b><?= e($r['name']) ?></b><p><?= te(REGION_COPY[$c]) ?></p><span class="link">Visit <?= e($r['name']) ?> site <?= ARROW ?></span></a><?php endforeach; ?></div>
</div></section>
<?php }

function sec_pricing(bool $alt = false, bool $heading = true): void {
  $mk = rmk(); $me = $GLOBALS['ME'] ?? null; $groups = [];
  foreach (packages() as $p) { if (pkg_price($p, $mk) === null) continue; if (stripos($p['grp'], 'USA') === 0 && rg() !== 'us') continue; $groups[$p['grp']][] = $p; }
  if (!$groups) return; ?>
<section class="<?= tn() ?>sec<?= $alt ? ' alt' : '' ?>" id="pricing"><div class="wrap">
  <?php if ($heading) sh('Pricing', 'Simple, <em>transparent fees.</em>', 'Ad spend is paid by you directly to Meta or Google. Our fee is separate. Prices shown in ' . ($mk === 'in' ? 'Indian rupees' : 'US dollars') . ' per month.'); ?>
  <?php foreach ($groups as $gname => $items): ?>
  <h3 class="pgh rv"><?= e($gname) ?></h3>
  <div class="pgrid"><?php foreach ($items as $p): $pr = pkg_price($p, $mk); $spend = $mk === 'in' ? $p['spend_in'] : $p['spend_us'];
    $href = $me ? base() . 'dashboard.php?tab=buy&p=' . $p['id'] : base() . 'register.php?next=' . urlencode('dashboard.php?tab=buy&p=' . $p['id']); ?>
    <article class="card pcard rv<?= $p['hot'] ? ' hot' : '' ?>">
      <?php if ($p['image']): ?><img class="pimg" src="<?= e(base() . $p['image']) ?>" alt="" loading="lazy"><?php endif; ?>
      <?php if ($p['hot']): ?><span class="ptag">Most popular</span><?php endif; ?>
      <h3><?= e($p['name']) ?></h3>
      <div class="amt"><?= e(money_r((int)$pr)) ?><small> / month</small></div>
      <?php if ($spend || $p['roas']): ?><dl class="pmeta"><?php if ($spend): ?><div><dt>Ad spend</dt><dd><?= e($spend) ?></dd></div><?php endif; ?><?php if ($p['roas']): ?><div><dt>Target ROAS</dt><dd><?= e($p['roas']) ?></dd></div><?php endif; ?></dl><?php endif; ?>
      <ul class="ticks"><?php foreach (array_filter(array_map('trim', explode("\n", (string)$p['feats']))) as $f) echo '<li>' . e($f) . '</li>'; ?></ul>
      <a class="btn <?= $p['hot'] ? 'brand' : 'gho' ?>" href="<?= e($href) ?>">Get this plan <?= ARROW ?></a>
    </article><?php endforeach; ?></div>
  <?php endforeach; ?>
  <p class="note c" style="margin-top:28px">Target ROAS is our goal based on your product and market. Results vary and are not guaranteed. Not sure which plan? <a class="link" href="<?= e(u('book')) ?>">Book the <?= e(fee_txt($mk)) ?> strategy call</a></p>
</div></section>
<?php }

function sec_faq(array $items, string $title = 'Questions, <em>answered.</em>'): void { ?>
<section class="<?= tn() ?>sec alt"><div class="wrap">
  <?php sh('FAQ', $title, '', true); ?>
  <div class="faq rv"><?php foreach ($items as $i => [$qn, $an]) echo '<details' . ($i === 0 ? ' open' : '') . '><summary>' . te($qn) . '</summary><p>' . te($an) . '</p></details>'; ?></div>
</div></section>
<?php }

function sec_band(string $h = "Let's plan your <em>next quarter.</em>", string $p = 'One call. A clear plan. No lock-in. Start with a strategy call or send us a brief.'): void { ?>
<section class="sec" style="padding-top:40px"><div class="wrap"><div class="band rv">
  <div><h2 class="d"><?= $h ?></h2><p><?= te($p) ?></p></div>
  <div class="acts"><a class="btn pri" href="<?= e(u('book')) ?>">Book call · <?= e(fee_txt(rmk())) ?> <?= ARROW ?></a><a class="btn gho" href="<?= e(u('contact')) ?>">Send a brief</a></div>
</div></div></section>
<?php }

function budget_opts(): array {
  return rmk() === 'in' ? ['Not started yet', 'Up to ₹1 Lakh', '₹1–5 Lakh', '₹5–10 Lakh', '₹10 Lakh+'] : ['Not started yet', 'Up to $1K', '$1K–$5K', '$5K–$10K', '$10K+'];
}
function sec_book(string $err = ''): void { $mk = rmk(); ?>
<div class="contact">
  <div>
    <span class="eyebrow">Strategy call</span>
    <h2 class="d">Get your business online with <em>our strategy.</em></h2>
    <div class="feetag"><b><?= e(fee_txt($mk)) ?></b><span>1-on-1 strategy call</span></div>
    <p class="lead">Book a slot, pay once, and we map out how your business grows online: channels, budget, target ROAS and the right plan.</p>
    <ul class="ul"><li>A growth plan for <b>your</b> business, not a template</li><li>Ad strategy, budget and target-ROAS roadmap</li><li>No lock-in. Decide after the call</li></ul>
    <div class="cinfo"><a href="https://wa.me/<?= e(whatsapp()) ?>">WhatsApp <?= e(phone_pretty()) ?></a><a href="mailto:<?= e(contact_email()) ?>"><?= e(contact_email()) ?></a></div>
  </div>
  <form class="panel form" method="post" action="<?= e(base()) ?>book.php" id="bookform">
    <?php if ($err): ?><div class="msg err"><?= e($err) ?></div><?php endif; ?>
    <?= csrf_field() ?><input class="hp" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
    <input type="hidden" name="market" value="<?= e($mk) ?>"><input type="hidden" name="back" value="<?= e(rg()) ?>/book/">
    <div class="row"><label>Your name<input name="name" required maxlength="80" autocomplete="name"></label><label>WhatsApp / phone<input name="phone" type="tel" required maxlength="20" inputmode="tel" autocomplete="tel"></label></div>
    <label>Email<input name="email" type="email" required maxlength="120" autocomplete="email"></label>
    <label>Business name / website / Instagram<input name="business" required maxlength="120"></label>
    <label>Monthly ad budget<select name="budget"><?php foreach (budget_opts() as $o) echo '<option>' . e($o) . '</option>'; ?></select></label>
    <div class="row"><label>Preferred date<input type="date" name="date" id="sd" required></label><label>Time slot (IST)<select name="time"><?php foreach (['10:00–12:00', '12:00–14:00', '14:00–16:00', '16:00–18:00', '18:00–20:00'] as $o) echo '<option>' . $o . ' IST</option>'; ?></select></label></div>
    <button class="btn brand" type="submit" style="justify-content:center">Book my call · pay <?= e(fee_txt($mk)) ?> <?= ARROW ?></button>
    <p class="note"><?= $mk === 'in' ? 'Pay securely by UPI, card or net banking.' : 'Pay by Wise or PayPal on the next step.' ?></p>
  </form>
</div>
<?php }

function sec_contact_form(string $msg = '', string $err = ''): void { $svc = ['Paid ads (Meta / Google)', 'Creative & content', 'Tracking & analytics', 'Website / landing pages', 'Social media', 'Strategy consulting', 'USA launch', 'Something else']; $pre = (string)($_GET['s'] ?? ''); ?>
<form class="panel form" method="post" action="<?= e(base()) ?>enquiry.php">
  <?php if ($msg): ?><div class="msg"><?= e($msg) ?></div><?php endif; ?><?php if ($err): ?><div class="msg err"><?= e($err) ?></div><?php endif; ?>
  <?= csrf_field() ?><input class="hp" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true"><input type="hidden" name="region" value="<?= e(rg()) ?>">
  <div class="row"><label>Name<input name="name" required maxlength="80" autocomplete="name"></label><label>Work email<input name="email" type="email" required maxlength="120" autocomplete="email"></label></div>
  <div class="row"><label>Phone / WhatsApp<input name="phone" type="tel" maxlength="20" inputmode="tel" autocomplete="tel"></label><label>Company / website<input name="company" maxlength="120"></label></div>
  <div><span style="font-size:.82rem;font-weight:600;color:var(--ink2)">What do you need?</span><div class="checks" style="margin-top:8px"><?php foreach ($svc as $s) echo '<label><input type="checkbox" name="services[]" value="' . e($s) . '"' . ($pre !== '' && stripos($s, $pre) !== false ? ' checked' : '') . '>' . e($s) . '</label>'; ?></div></div>
  <label>Monthly marketing budget<select name="budget"><?php foreach (budget_opts() as $o) echo '<option>' . e($o) . '</option>'; ?></select></label>
  <label>Tell us about your goals<textarea name="message" required maxlength="1500" placeholder="What are you selling, who to, and what does success look like?"></textarea></label>
  <button class="btn brand" type="submit" style="justify-content:center">Send brief <?= ARROW ?></button>
  <p class="note">We usually reply within one business day. Your details are used only to respond to this enquiry.</p>
</form>
<?php }
