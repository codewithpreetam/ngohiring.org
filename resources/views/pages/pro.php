<?php use App\Services\CandidateService as CS;
$topmate = (string) setting('founder_topmate_url', 'https://topmate.io/kr_preetam_puri');
$me = App\Core\CandidateAuth::user(); ?>
<section class="hero" style="padding-bottom:36px">
  <div class="container">
    <?php partial('partials/crumbs', ['crumbs' => $crumbs]); ?>
    <div class="hero-grid" style="margin-top:20px">
      <div>
        <span class="eyebrow"><span class="dot"></span>NGO Hiring Pro</span>
        <h1>Get noticed. Get guided. <span class="hl">Get hired.</span></h1>
        <p class="lead">Searching and applying for jobs stays free. Pro adds the human help that makes the difference — a featured profile recruiters can find, plus mentorship and reviews from people who've built careers in the sector.</p>
        <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:22px">
          <a class="btn btn--primary btn--lg" href="<?= e(url($me ? 'account/spotlight' : 'register', $me ? [] : ['next' => '/account/spotlight'])) ?>"><?= icon('star') ?> Spotlight my profile</a>
          <a class="btn btn--ghost btn--lg" href="<?= e(url($me ? 'account/pro' : 'register', $me ? [] : ['next' => '/account/pro'])) ?>">Request mentorship</a>
        </div>
      </div>
      <div class="hero-art" aria-hidden="true"><?php partial('partials/hero-photo', ['photo' => 'student']); ?></div>
    </div>
  </div>
</section>
<section class="section section--white">
  <div class="container">
    <div class="sec-head"><div><span class="kicker">Pro features</span><h2>Everything you can request</h2><p class="muted">Pick one service or combine a few. We'll confirm the scope and fee before you pay anything.</p></div></div>
    <div class="pro-grid pro-grid--wide">
      <?php foreach (CS::PRO_SERVICES as $k => [$label, $desc, $ic]): ?>
        <article class="pro-card<?= $k === 'spotlight' ? ' pro-card--hl' : '' ?>">
          <span class="pro-ic"><?= icon($ic) ?></span>
          <h3><?= e($label) ?></h3><p><?= e($desc) ?></p>
          <?php if ($k === 'spotlight'): ?><p class="small"><b><?= e(CS::spotlightPriceText()) ?></b> for <?= (int) CS::spotlightDays() ?> days</p><?php endif; ?>
          <a class="link-arrow small" href="<?= e(url($me ? ($k === 'spotlight' ? 'account/spotlight' : 'account/pro') : 'register', $me ? ($k === 'spotlight' ? [] : ['service' => $k]) : ['next' => $k === 'spotlight' ? '/account/spotlight' : '/account/pro?service=' . $k])) ?>">Request <?= icon('arrow-right') ?></a>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<section class="section">
  <div class="container grid grid-2" style="align-items:start;gap:40px">
    <div>
      <span class="kicker">How it works</span>
      <h2>Three simple steps</h2>
      <ol class="steps">
        <li><b>Create a free account</b><span>Sign in with Google or email and fill in your profile and CV.</span></li>
        <li><b>Choose a Pro feature</b><span>Spotlight goes live as soon as payment is confirmed. For mentorship and reviews, send a request from your dashboard.</span></li>
        <li><b>We get to work</b><span>We confirm timing within 1–2 working days. Prefer to book right away? <a href="<?= e($topmate) ?>" target="_blank" rel="noopener">Book a call on Topmate</a>.</span></li>
      </ol>
    </div>
    <?php partial('partials/faq', ['faq' => $faq, 'title' => 'Frequently asked questions']); ?>
  </div>
</section>
<?php if ($spotlight): ?>
<section class="section section--white">
  <div class="container">
    <div class="sec-head"><div><span class="kicker">Candidate Spotlight</span><h2>Profiles in the spotlight</h2></div><a class="link-arrow" href="<?= e(url('candidates')) ?>">View all <?= icon('arrow-right') ?></a></div>
    <div class="cand-grid"><?php foreach ($spotlight as $c) { partial('candidates/_card', ['c' => $c]); } ?></div>
  </div>
</section>
<?php endif; ?>
