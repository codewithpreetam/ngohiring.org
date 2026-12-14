<?php
$topmate = (string) setting('founder_topmate_url', 'https://topmate.io/kr_preetam_puri');
$linkedin = (string) setting('founder_linkedin_url', '');
$founder = (string) setting('founder_name', 'Kumar Preetam Puri');
$items = [
    ['file', 'CV / Resume review', 'Detailed, line-by-line feedback to make your CV shortlist-ready for NGO, CSR, research and international development roles.', 'cv_review'],
    ['pen', 'SOP & essay guidance', 'Structure, storytelling and edits for statements of purpose — fellowships, scholarships and master\'s programmes in India and abroad.', 'sop'],
    ['users', '1:1 Mentorship', 'Ongoing mentorship to grow from fresher to programme manager — skills, networking and career moves.', 'mentorship'],
    ['compass', 'Career guidance call', 'Confused between M&E, research, CSR, policy or a master\'s? Get a clear, honest roadmap in one call.', 'career_guidance'],
    ['mic', 'Interview preparation', 'Mock interviews with sector-specific questions, case discussions and personalised feedback.', 'interview_prep'],
    ['linkedin', 'LinkedIn profile review', 'Make recruiters find you — headline, about section, experience and visibility tips.', 'linkedin'],
    ['star', 'Fellowship application support', 'Shortlist the right fellowships and build strong applications — essays, references and interviews.', 'fellowship_application'],
];
?>
<section class="hero" style="padding-bottom:40px">
  <div class="container">
    <?php partial('partials/crumbs', ['crumbs' => $crumbs]); ?>
    <div class="hero-grid" style="margin-top:20px">
      <div>
        <span class="eyebrow"><span class="dot"></span>Career services</span>
        <h1>Build a career in the <span class="hl">social sector</span></h1>
        <p class="lead">CV reviews, SOP writing guidance, mentorship and career guidance from development sector practitioners — so you can land the role, fellowship or programme you want.</p>
        <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:22px">
          <a class="btn btn--primary btn--lg" href="<?= e($topmate) ?>" target="_blank" rel="noopener"><?= icon('calendar') ?> Book a 1:1 call</a>
          <a class="btn btn--ghost btn--lg" href="#enquire">Send a request</a>
        </div>
      </div>
      <div class="hero-art" aria-hidden="true"><?php partial('partials/hero-photo', ['photo' => 'mentor']); ?></div>
    </div>
  </div>
</section>
<section class="section section--white">
  <div class="container">
    <div class="sec-head"><div><span class="kicker">How we help</span><h2>Services for job seekers</h2></div></div>
    <div class="grid grid-3" data-reveal-stagger>
      <?php foreach ($items as [$ic, $t, $d, $k]): ?>
        <div class="card card--hover" style="padding:26px">
          <span class="cat-tile__ico" style="margin-bottom:14px;background:var(--orange-50);color:var(--orange)"><?= icon($ic) ?></span>
          <h3 style="font-size:1.1rem"><?= e($t) ?></h3>
          <p class="muted small"><?= e($d) ?></p>
          <div style="display:flex;gap:14px;flex-wrap:wrap">
            <a class="link-arrow small" href="<?= e($topmate) ?>" target="_blank" rel="noopener">Book on Topmate <?= icon('external') ?></a>
            <a class="link-arrow small" href="<?= e(url('career-services', ['service' => $k])) ?>#enquire" data-preselect="<?= e($k) ?>">Request</a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<section class="section">
  <div class="container">
    <div class="panel-maroon">
      <div class="founder" style="position:relative">
        <img class="founder__photo" src="<?= e(asset('img/people/founder-320.webp')) ?>" srcset="<?= e(asset('img/people/founder-320.webp')) ?> 320w, <?= e(asset('img/people/founder-640.webp')) ?> 640w" sizes="(max-width:640px) 180px, 220px" width="320" height="334" alt="<?= e($founder) ?>, founder of Development Wala and NGO Hiring" loading="lazy" decoding="async">
        <div>
          <span class="kicker">Meet the founder</span>
          <h2 style="margin:4px 0 8px"><?= founder_link() ?></h2>
          <p>Development sector professional and founder of <?= e(setting('site_name', 'NGO Hiring')) ?>. Book a call for honest, practical guidance on CVs, SOPs, fellowships and building a career with impact. <a class="founder-more" href="<?= e(url('founder')) ?>">Read his story →</a></p>
          <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:16px">
            <a class="btn btn--accent btn--lg" href="<?= e($topmate) ?>" target="_blank" rel="noopener"><?= icon('calendar') ?> Book on Topmate</a>
            <?php if ($linkedin !== '' && preg_match('#^https://([a-z]+\.)?linkedin\.com/#i', $linkedin)): ?><a class="btn btn--outline-light btn--lg" href="<?= e($linkedin) ?>" target="_blank" rel="noopener"><?= icon('linkedin') ?> Connect on LinkedIn</a><?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>
<section class="section section--white">
  <div class="container">
    <div class="grid grid-2" style="gap:48px;align-items:start">
      <div>
        <span class="kicker">FAQ</span>
        <h2>Before you book</h2>
        <div style="margin-top:16px"><?php partial('partials/faq', ['faq' => App\Controllers\PageController::CAREER_FAQ, 'closed' => true]); ?></div>
      </div>
      <div id="enquire"><?php partial('partials/contact-form', ['services' => $services, 'preselect' => is_string($_GET['service'] ?? null) ? $_GET['service'] : 'cv_review', 'only' => ['cv_review', 'sop', 'mentorship', 'career_guidance', 'interview_prep', 'linkedin', 'fellowship_application', 'other'], 'heading' => 'Request a service', 'careerForm' => true, 'fid' => 'cs']); ?></div>
    </div>
  </div>
</section>
