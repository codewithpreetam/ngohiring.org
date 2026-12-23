<?php
$formats = [
    ['megaphone', 'Announcement strip', 'A slim, eye-catching bar at the top of every page (or the sections you choose). Ideal for events, deadlines and launches.'],
    ['kanban', 'Inline promotion', 'A sponsored strip placed between job listings, inside articles and on opportunity pages, where people are actively looking.'],
    ['target', 'Sidebar card', 'A card with your image and call-to-action beside job and article pages, on desktop and mobile.'],
    ['mail', 'Newsletter mention', 'A featured slot in our weekly newsletter for NGO and development professionals.'],
    ['star', 'Featured job', 'Pin your vacancy above other results on search, city and category pages.'],
    ['chart', 'Display ads', 'Standard banner sizes across the site, in addition to the Google AdSense network.'],
];
?>
<section class="hero" style="padding-bottom:36px">
  <div class="container">
    <?php partial('partials/crumbs', ['crumbs' => $crumbs]); ?>
    <div class="hero-grid" style="margin-top:20px">
      <div>
        <span class="eyebrow"><span class="dot"></span>Advertise with us</span>
        <h1>Reach the <span class="hl">social sector</span>, where it looks for opportunities</h1>
        <p class="lead">Promote your event, webinar, fellowship, course, job or service to NGO staff, CSR teams, researchers, students and development professionals across Asia and worldwide.</p>
        <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:22px">
          <a class="btn btn--primary btn--lg" href="#enquire"><?= icon('mail') ?> Get a quote</a>
          <a class="btn btn--ghost btn--lg" href="<?= e(url('services')) ?>">Recruitment services</a>
        </div>
      </div>
      <div class="hero-art" aria-hidden="true"><?php partial('partials/hero-photo', ['photo' => 'professional']); ?></div>
    </div>
  </div>
</section>
<section class="section section--white">
  <div class="container">
    <div class="sec-head"><div><span class="kicker">Formats</span><h2>Ways to promote with us</h2></div></div>
    <div class="grid grid-3">
      <?php foreach ($formats as [$ic, $t, $d]): ?>
        <div class="card" style="padding:24px"><span class="cat-tile__ico" style="margin-bottom:12px"><?= icon($ic) ?></span><h3 style="font-size:1.08rem"><?= e($t) ?></h3><p class="muted small"><?= e($d) ?></p></div>
      <?php endforeach; ?>
    </div>
    <div class="promo-demo" aria-hidden="true">
      <span class="small muted">Example announcement strip</span>
      <div class="promo-strip promo-strip--maroon" style="position:static"><span class="promo-strip__label">Sponsored</span><b>National CSR Summit 2027 · New Delhi</b><span class="promo-strip__body">Early-bird registrations close 31 January.</span><span class="btn btn--light btn--sm">Register</span></div>
    </div>
  </div>
</section>
<section class="section">
  <div class="container grid grid-2" style="align-items:start;gap:40px">
    <div id="enquire"><?php partial('partials/contact-form', ['services' => App\Controllers\PageController::SERVICES, 'preselect' => 'advertising', 'only' => ['advertising', 'newsletter_sponsorship', 'featured_listing', 'partnership', 'other'], 'heading' => 'Tell us what you want to promote', 'fid' => 'adv']); ?></div>
    <?php partial('partials/faq', ['faq' => $faq, 'title' => 'Advertising FAQs']); ?>
  </div>
</section>
