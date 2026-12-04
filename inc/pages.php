<?php
require_once __DIR__ . '/sections.php';

function org_ld(): array {
  return ['@context' => 'https://schema.org', '@type' => 'ProfessionalService', 'name' => 'NorthlineX', 'url' => origin() . u(), 'email' => contact_email(), 'telephone' => '+' . whatsapp(),
    'description' => 'NorthlineX is a digital marketing agency and performance marketing consultancy: paid media, creative and measurement for brands that grow on profit.', 'slogan' => 'Marketing that answers to the P&L.',
    'knowsAbout' => ['Digital Marketing', 'Performance Marketing', 'Paid Media', 'Meta Ads', 'Google Ads', 'Creative Production', 'Marketing Analytics', 'Conversion Rate Optimization'],
    'areaServed' => array_column(REGIONS, 'name'), 'logo' => origin() . base() . 'assets/logo_mask.png'];
}

function page_home(): void {
  sh_head(['title' => 'NorthlineX | Digital Marketing Agency & Performance Marketing Consultancy', 'desc' => 'NorthlineX is a digital marketing agency for brands in India, the USA, UK, Canada, Australia & UAE. Meta & Google ads, creative and tracking — growth measured in profit.', 'ld' => org_ld()]); ?>
<section class="hero"><div class="wrap hero-g">
  <div>
    <span class="eyebrow">Performance marketing consultancy · <?= e(rc()['name']) ?></span>
    <h1 class="d">Marketing that answers to <em>the P&amp;L.</em></h1>
    <p class="lead">NorthlineX plans, creates and runs paid media for brands that measure growth in profit, not clicks. Strategy, creative and measurement under one roof.</p>
    <div class="cta"><a class="btn brand" href="<?= e(u('book')) ?>">Book a strategy call · <?= e(fee_txt(rmk())) ?> <?= ARROW ?></a><a class="btn gho" href="<?= e(u('solutions')) ?>">Explore solutions</a></div>
  </div>
  <div class="hero-v" id="hv" aria-hidden="true"><span class="fb"></span><canvas id="hc"></canvas><span class="tag">Strategy · Creative · Media</span><span class="tag2">N / 01</span></div>
</div></section>
<?php sec_trust(); sec_pillars(); sec_stories(); sec_cases(); sec_reviews(false); sec_team(); sec_pricing(); sec_band(); sh_foot(); }

function page_solutions(): void {
  sh_head(['title' => 'Digital Marketing Solutions | NorthlineX Agency', 'desc' => 'Digital marketing solutions from NorthlineX: paid media, creative, data & tracking and growth programmes for D2C brands and service businesses.']);
  ph('Solutions', 'Digital marketing designed for <em>lasting growth.</em>', 'Search, social and creative work best when strategy, data and production sit together. Explore how each discipline fits.', ['' => 'Solutions'], '<div class="cta"><a class="btn brand" href="' . e(u('book')) . '">Book a strategy call ' . ARROW . '</a><a class="btn gho" href="' . e(u('contact')) . '">Send a brief</a></div>');
  sec_trust(); $i = 0;
  foreach (PILLARS as $k => [$pn, $pd, $svs]): ?>
<section class="<?= tn() ?>sec<?= $i++ % 2 ? ' alt' : '' ?>" id="<?= $k ?>"><div class="wrap">
  <div class="two"><div class="rv"><span class="eyebrow">0<?= $i ?></span><h2 class="d"><?= e($pn) ?></h2><p class="lead" style="margin-top:16px"><?= te($pd) ?></p></div>
  <div class="grid"><?php foreach ($svs as $s): if ($s === 'usa-launch' && rg() !== 'us') continue; $sv = SERVICES[$s]; ?><a class="card rv" href="<?= e(u('solutions/' . $s)) ?>"><h3><?= e($sv['name']) ?></h3><p><?= te($sv['tag']) ?></p><span class="link" style="margin-top:14px">Learn more <?= ARROW ?></span></a><?php endforeach; ?></div></div>
</div></section>
<?php endforeach;
  sec_deliv(); sec_band(); sh_foot(); }

function page_service(string $slug): void {
  $s = SERVICES[$slug]; $pn = PILLARS[$s['pillar']][0];
  $faq = array_map(fn($f) => ['@type' => 'Question', 'name' => tx($f[0]), 'acceptedAnswer' => ['@type' => 'Answer', 'text' => tx($f[1])]], $s['faq']);
  sh_head(['title' => $s['name'] . ' | Digital Marketing Agency | NorthlineX', 'desc' => $s['tag'] . ' ' . $s['intro'], 'ld' => ['@context' => 'https://schema.org', '@graph' => [
    ['@type' => 'FAQPage', 'mainEntity' => $faq],
    ['@type' => 'Service', 'name' => $s['name'], 'description' => $s['tag'], 'provider' => ['@type' => 'ProfessionalService', 'name' => 'NorthlineX', 'url' => origin() . u()], 'areaServed' => array_column(REGIONS, 'name'), 'url' => origin() . u('solutions/' . $slug)],
  ]]]);
  ph($pn, e(tx($s['name'])) . ' <em>agency.</em>', $s['tag'], [u('solutions') => 'Solutions', '' => $s['name']], '<div class="cta"><a class="btn brand" href="' . e(u('book')) . '">Book a strategy call · ' . e(fee_txt(rmk())) . ' ' . ARROW . '</a><a class="btn gho" href="' . e(u('contact') . '?s=' . urlencode(explode(' ', $s['name'])[0])) . '">Send a brief</a></div>'); ?>
<section class="<?= tn() ?>sec"><div class="wrap two">
  <div class="rv"><span class="eyebrow">Overview</span><h2 class="d" style="font-size:clamp(1.8rem,3.2vw,2.6rem)">What this looks like in practice.</h2><p class="lead" style="margin-top:18px"><?= te($s['intro']) ?></p></div>
  <div class="rv"><span class="eyebrow">What we do</span><ul class="ul" style="margin-top:0"><?php foreach ($s['does'] as $d) echo '<li>' . te($d) . '</li>'; ?></ul></div>
</div></section>
<section class="<?= tn() ?>sec alt"><div class="wrap">
  <?php sh('How it works', 'From first call to <em>steady results.</em>'); ?>
  <div class="steps rv" style="grid-template-columns:repeat(3,1fr)"><?php foreach ([['Audit', 'We look at your account, data and goals, then agree what success looks like.'], ['Plan', 'We write a clear plan: what we will test, what it costs and what we expect to learn.'], ['Run & report', 'We run it, review it weekly and show you the numbers in plain language.']] as $i => [$t, $d]) echo '<div class="step"><span class="num">0' . ($i + 1) . '</span><h3>' . e($t) . '</h3><p>' . te($d) . '</p></div>'; ?></div>
</div></section>
<section class="<?= tn() ?>sec"><div class="wrap two">
  <div class="rv"><span class="eyebrow">Good fit if</span><ul class="ul" style="margin-top:0"><?php foreach ($s['fit'] as $d) echo '<li>' . te($d) . '</li>'; ?></ul></div>
  <div class="card rv"><h3 class="d" style="font-size:1.6rem;margin-bottom:10px">Start with a conversation.</h3><p>A <?= e(fee_txt(rmk())) ?> one-to-one strategy call is the easiest way to see if we are a fit. No lock-in.</p><p style="margin-top:18px"><a class="btn pri" href="<?= e(u('book')) ?>">Book call · <?= e(fee_txt(rmk())) ?> <?= ARROW ?></a></p></div>
</div></section>
<?php sec_faq($s['faq'], 'Common <em>questions.</em>');
  $rel = array_values(array_filter(array_keys(SERVICES), fn($k) => $k !== $slug && (rg() === 'us' || $k !== 'usa-launch'))); shuffle($rel); ?>
<section class="<?= tn() ?>sec"><div class="wrap">
  <?php sh('Related', 'More <em>solutions.</em>'); ?>
  <div class="grid g3"><?php foreach (array_slice($rel, 0, 3) as $k): ?><a class="card rv" href="<?= e(u('solutions/' . $k)) ?>"><h3><?= e(SERVICES[$k]['name']) ?></h3><p><?= te(SERVICES[$k]['tag']) ?></p></a><?php endforeach; ?></div>
</div></section>
<?php sec_band(); sh_foot(); }

function page_work(): void {
  sh_head(['title' => 'Our Work & Portfolio | Digital Marketing Agency NorthlineX', 'desc' => 'Digital marketing work by NorthlineX: D2C brands, artists and businesses across industries — campaigns with measurable impact.']);
  ph('Work', 'Digital marketing with <em>measurable impact.</em>', 'From growing D2C brands to established businesses and artists. A look at who we work with and what we make.', ['' => 'Work']);
  sec_cases(); sec_portfolio(false); sec_stories(true); sec_reviews(false); sec_band(); sh_foot(); }

function page_pricing(): void {
  sh_head(['title' => 'Digital Marketing Pricing | NorthlineX Agency Plans', 'desc' => 'Transparent digital marketing pricing: fixed monthly plans for paid media, creative and content. Ad spend is paid directly to the platforms.']);
  ph('Pricing', 'Simple, <em>transparent fees.</em>', 'Ad spend is paid by you directly to Meta or Google. Our fee is separate, so you always see where the money goes.', ['' => 'Pricing']);
  sec_pricing(false, false);
  sec_faq([['Do you take a percentage of ad spend?', 'Our plans are fixed monthly fees. Ad spend is paid by you directly to the platform.'], ['Can I change plans later?', 'Yes. Plans are monthly, and we will help you move up or down as your spend changes.'], ['Which payment methods do you accept?', rmk() === 'in' ? 'UPI, cards and net banking in India through our payment partner, or manual UPI transfer.' : 'Wise or PayPal. We share the details when you place an order.'], ['Not sure which plan fits?', 'Book the {fee} strategy call and we will recommend a plan for your business.']]);
  sec_band(); sh_foot(); }

function page_about(): void {
  sh_head(['title' => 'About NorthlineX | Digital Marketing Consultancy', 'desc' => 'NorthlineX is a digital marketing consultancy built on measurement: Meta & Google ads, in-house creative and tracking. Meet the team and how we work.']);
  ph('About', 'A consultancy built <em>on measurement.</em>', 'We started NorthlineX to give brands what most agencies skip: honest numbers, creative that earns attention and a plan tied to profit.', ['' => 'About']); ?>
<section class="<?= tn() ?>sec"><div class="wrap two">
  <div class="rv"><span class="eyebrow">Who we are</span><h2 class="d" style="font-size:clamp(1.8rem,3.2vw,2.6rem)">Strategy, creative and media in one team.</h2></div>
  <div class="rv"><p class="lead">NorthlineX is a performance marketing consultancy. We run paid media on Meta and Google, produce the creative in-house and build the tracking that shows what is really working.</p><p class="lead" style="margin-top:16px">We work with D2C brands, local businesses, artists and founders in India, the USA, the UK, Canada, Australia and the Middle East. Many relationships start with a short strategy call, so you can judge our thinking before committing to anything.</p></div>
</div></section>
<section class="<?= tn() ?>sec alt"><div class="wrap">
  <?php sh('Principles', 'How we <em>work.</em>'); ?>
  <div class="grid g4"><?php foreach ([['Profit over vanity', 'We optimize for revenue and margin, not impressions and likes.'], ['You own everything', 'Ad accounts, pixels, creatives and data stay yours, always.'], ['Creative and media together', 'The best results come when the people making the ads and the people buying them talk daily.'], ['Plain-English reporting', 'Weekly numbers you can read in two minutes, with what we will do next.']] as $i => [$t, $d]): ?><div class="card rv" style="--d:<?= $i * .06 ?>s"><span class="num">0<?= $i + 1 ?></span><h3 style="margin-top:14px"><?= e($t) ?></h3><p><?= te($d) ?></p></div><?php endforeach; ?></div>
</div></section>
<?php sec_team(false); sec_markets(true); sec_band(); sh_foot(); }

function page_careers(): void {
  sh_head(['title' => 'Careers in Digital Marketing | NorthlineX', 'desc' => 'Build a career in digital marketing with NorthlineX. We hire media buyers, video editors, designers, developers and content creators.']);
  ph('Careers', 'Build a career in <em>performance marketing.</em>', 'We are a growing team that values curiosity, ownership and learning in public. If you like turning data and creativity into real business results, we would like to meet you.', ['' => 'Careers'], '<div class="cta"><a class="btn brand" href="mailto:' . e(contact_email()) . '?subject=Careers%20at%20NorthlineX">Send your CV / portfolio ' . ARROW . '</a></div>'); ?>
<section class="<?= tn() ?>sec"><div class="wrap two">
  <div class="rv"><span class="eyebrow">Roles we hire for</span><ul class="flist" style="margin-top:6px"><?php foreach (['Media buyers (Meta and Google)', 'Video editors and motion designers', 'Photographers and graphic designers', 'Content strategists and copywriters', 'Web developers (Shopify and PHP)', 'Account managers and analysts'] as $r) echo '<li>' . e($r) . '</li>'; ?></ul></div>
  <div class="rv"><span class="eyebrow">How we work together</span><ul class="ul" style="margin-top:0"><li>Real client work from your first month</li><li>Clear goals, honest feedback and room to grow</li><li>A team that helps each other succeed</li><li>Open applications are welcome. Tell us what you want to build</li></ul></div>
</div></section>
<?php sec_band("Don't see your role? <em>Write to us.</em>", 'Send a short note and examples of your work. We read every application.'); sh_foot(); }

function page_contact(): void {
  $sent = isset($_GET['sent']); $err = flash();
  sh_head(['title' => 'Contact a Digital Marketing Agency | NorthlineX', 'desc' => 'Contact NorthlineX, a digital marketing agency. Tell us about your goals — send a brief or book a strategy call.']);
  ph('Contact', 'Let\'s talk about <em>better results.</em>', 'Share what you sell, who you sell to and what success looks like. We will reply with next steps.', ['' => 'Contact']); ?>
<section class="<?= tn() ?>sec"><div class="wrap contact">
  <div class="rv"><span class="eyebrow">What happens next</span>
    <ul class="ul"><li>We read your brief and reply within one business day</li><li>We suggest a call, or a plan, whichever fits</li><li>No lock-in. You decide after we talk</li></ul>
    <div class="cinfo"><a href="mailto:<?= e(contact_email()) ?>"><?= e(contact_email()) ?></a><a href="https://wa.me/<?= e(whatsapp()) ?>">WhatsApp <?= e(phone_pretty()) ?></a><a href="<?= e(u('book')) ?>">Prefer a call? Book a strategy call · <?= e(fee_txt(rmk())) ?></a></div></div>
  <div class="rv"><?php sec_contact_form($sent ? 'Thanks! We have your brief and will reply shortly.' : '', $err); ?></div>
</div></section>
<?php sh_foot(); }

function page_book(): void {
  $err = flash();
  sh_head(['title' => 'Book a Digital Marketing Strategy Call | NorthlineX', 'desc' => 'Book a one-to-one digital marketing strategy call with NorthlineX. Get a growth plan: channels, budget and target ROAS.']);
  ph('Strategy call', 'Book your <em>strategy call.</em>', '', ['' => 'Book a call']); ?>
<section class="<?= tn() ?>sec"><div class="wrap"><?php sec_book($err); ?></div></section>
<?php sec_faq(array_slice(HOME_FAQ, 4, 2)); sh_foot(); }

function page_legal(string $k): void {
  $n = 'NorthlineX'; $mail = contact_email();
  $pages = [
    'privacy' => ['Privacy Policy', [
      ['Who we are', "$n (\"we\", \"us\") is a performance marketing consultancy. You can contact us at $mail."],
      ['What we collect', 'Details you give us through forms, bookings and sign-up: name, email, phone, business details and the messages you send. If you pay through our payment partner, they process your payment details; we do not store card numbers.'],
      ['How we use it', 'To reply to you, provide the services you ask for, take payments, keep your account and improve our website. We do not sell your personal information.'],
      ['Cookies', 'We use a small number of cookies to keep you signed in, remember your region and theme, and protect forms from abuse. We do not use advertising cookies on this site unless stated.'],
      ['Sharing', 'We share data only with service providers needed to run the service (hosting, payment partner, messaging) and when the law requires it.'],
      ['Your choices', "You can ask us to access, correct or delete your information by writing to $mail."],
    ]],
    'terms' => ['Terms of Service', [
      ['Using this site', 'By using this website and our services you agree to these terms. If you do not agree, please do not use the site.'],
      ['Services', 'Our services are described on this site and in the plan or proposal you accept. Plans are billed monthly unless agreed otherwise.'],
      ['Ad spend', 'Advertising spend is paid by you directly to the advertising platform. Our fees are separate.'],
      ['No guarantees', 'Target ROAS and other figures are goals based on your product and market. Results vary and are not guaranteed.'],
      ['Your accounts', 'You own your ad accounts, pixels, creatives and data. You give us the access needed to deliver the service.'],
      ['Changes and contact', "We may update these terms from time to time. Questions can be sent to $mail."],
    ]],
    'refunds' => ['Refund & Cancellation Policy', [
      ['Strategy call fee', 'The strategy call fee is paid at booking. If we cancel or cannot hold the call, we will reschedule it or refund the fee. If you need to reschedule, tell us at least 24 hours before your slot and we will move it free of charge.'],
      ['Monthly plans', 'Plans are billed monthly. You can cancel before the next billing cycle by writing to us. Fees already paid for a month in progress are not refundable once work has started.'],
      ['Production work', 'Shoots and creative production are scoped and agreed before work begins. Cancellation terms are stated in the proposal.'],
      ['How refunds are paid', 'Approved refunds are returned to the original payment method. Timelines depend on your bank or payment provider.'],
      ['Contact', "To request a refund or cancel, write to $mail with your booking or order reference."],
    ]],
  ];
  [$title, $secs] = $pages[$k];
  sh_head(['title' => "$title | NorthlineX", 'desc' => "$title for NorthlineX."]);
  ph('Legal', e($title), 'Last updated ' . date('j F Y') . '.', ['' => $title]); ?>
<section class="<?= tn() ?>sec"><div class="wrap"><div class="legal rv"><?php foreach ($secs as [$h, $b]) echo '<h2>' . e($h) . '</h2><p>' . e($b) . '</p>'; ?></div></div></section>
<?php sh_foot(); }

function page_404(): void {
  http_response_code(404);
  sh_head(['title' => 'Page not found | NorthlineX', 'noindex' => true]);
  ph('404', 'This page took a <em>wrong turn.</em>', 'The page you are looking for does not exist or has moved.', [], '<div class="cta"><a class="btn brand" href="' . e(u()) . '">Back to home ' . ARROW . '</a><a class="btn gho" href="' . e(u('contact')) . '">Contact us</a></div>');
  sh_foot(); }
