<?php
$offers = [
    ['handshake', 'End-to-end recruitment', 'We take a role from brief to signed offer: job description, sourcing, screening, assessments, interview coordination, reference checks and offer support. You meet only the people worth your time.', 'recruitment'],
    ['target', 'Headhunting & leadership search', 'Discreet search for programme heads, state leads, directors, CEOs and CSR heads — including people who are not actively looking but are right for your mission.', 'recruitment'],
    ['users', 'Field & volume hiring', 'Community mobilisers, field officers, block coordinators, trainers and surveyors across districts and states, hired in batches with local-language screening.', 'recruitment'],
    ['briefcase', 'Consultants & short-term experts', 'Evaluators, researchers, trainers, proposal writers and subject experts for assignments, baseline and endline studies, and donor-funded projects.', 'recruitment'],
    ['star', 'Featured job listings', 'Pin your vacancy to the top of search, city and cause pages, share it in our newsletter and reach thousands of social sector professionals within days.', 'featured_listing'],
    ['graduation', 'Fellowship & campus hiring', 'Reach students and young professionals from social work, development studies, public policy and management programmes for fellowships and entry-level roles.', 'recruitment'],
    ['building', 'Employer branding', 'A verified organisation profile and a clear culture story, so candidates understand your work before they apply — and the right ones choose you.', 'employer_branding'],
    ['file', 'HR documentation & capacity building', 'Job descriptions, salary benchmarking, HR policies, appraisal formats and hiring-panel training, delivered with our partner Development Wala.', 'recruitment'],
];
$roles = ['Programme managers & officers', 'Monitoring, evaluation, accountability & learning (MEAL)', 'Research & policy', 'Fundraising, partnerships & grants', 'CSR & ESG', 'Finance, accounts & compliance', 'HR & administration', 'Communications & advocacy', 'Field coordinators & mobilisers', 'Public health & nutrition', 'Education & skilling', 'Livelihoods & agriculture', 'Climate, environment & WASH', 'Gender, child rights & protection', 'Technology, data & GIS', 'Leadership & state heads'];
$who = ['NGOs and non-profits', 'Trusts & foundations', 'CSR teams of companies', 'Social enterprises & impact start-ups', 'Research & policy institutes', 'International development organisations', 'Government programmes & PMUs', 'Implementation partners & consultancies'];
$why = [
    ['heart', 'We know the sector', 'Our team has worked inside NGOs, CSR foundations and research organisations. We understand programme cycles, donor timelines and what a good field officer looks like.'],
    ['users', 'A ready talent pool', 'Thousands of development professionals use ' . setting('site_name', 'NGO Hiring') . ' every month to find jobs, fellowships and internships, and our Candidate Spotlight lists people who are open to work right now.'],
    ['shield', 'Values-first screening', 'We check motivation, ethics, safeguarding awareness and community fit — not just CVs and keywords.'],
    ['clock', 'Fast, honest updates', 'A shortlist in two to three weeks for most roles, a weekly status update, and plain answers when the market is tight.'],
];
?>
<section class="hero" style="padding-bottom:40px">
  <div class="container">
    <?php partial('partials/crumbs', ['crumbs' => $crumbs]); ?>
    <div class="hero-grid" style="margin-top:20px">
      <div>
        <span class="eyebrow"><span class="dot"></span>For NGOs, foundations, CSR teams &amp; recruiters</span>
        <h1>Recruitment services for <span class="hl">NGOs</span> and social sector organisations</h1>
        <p class="lead">We provide recruitment services for NGOs and social sector organisations across Asia and beyond. From a single field officer to a country director, we find people who are skilled, committed to your cause and ready to stay.</p>
        <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:22px">
          <a class="btn btn--primary btn--lg" href="#post-a-job"><?= icon('briefcase') ?> List your jobs free</a>
          <a class="btn btn--ghost btn--lg" href="#enquire"><?= icon('mail') ?> Share a hiring requirement</a>
          <a class="btn btn--ghost btn--lg" href="<?= e(url('candidates')) ?>">Browse Candidate Spotlight</a>
        </div>
        <ul class="ticks" style="margin-top:20px">
          <li>Shortlists in 2–3 weeks for most roles</li>
          <li>Reach across India and Asia, including district and field-level hiring</li>
          <li>Listing your jobs is free, and promoted across Development Wala at no cost</li>
        </ul>
      </div>
      <div class="hero-art" aria-hidden="true"><?php partial('partials/hero-photo', ['photo' => 'professional']); ?></div>
    </div>
  </div>
</section>

<div id="reach"><?php partial('partials/dw-reach'); ?></div>

<section class="section" id="post-a-job">
  <div class="container">
    <div class="sec-head" data-reveal><div><span class="kicker">Get your jobs listed</span><h2>Two free ways to reach development professionals</h2><p>Connect the careers page you already have, or post on Development Wala. Either way, your opportunities appear on NGO Hiring and are promoted across Development Wala’s platforms at no cost.</p></div></div>
    <?php partial('partials/employer-connect', ['fid' => 'svc-cp']); ?>
    <p class="small muted center" style="margin-top:18px">Want extra visibility for an urgent or senior role? <a href="<?= e(url('contact', ['service' => 'advertising'])) ?>">Contact us to advertise your opportunity</a> or write to <a href="mailto:<?= e(public_email()) ?>"><?= e(public_email()) ?></a>.</p>
  </div>
</section>

<section class="section section--white">
  <div class="container">
    <div class="sec-head"><div><span class="kicker">What we do</span><h2>NGO recruitment and hiring services</h2><p>Choose one service or combine them. Every engagement starts with a short call to understand your organisation, the role and your budget.</p></div></div>
    <div class="grid grid-4" data-reveal-stagger>
      <?php foreach ($offers as [$ic, $t, $d, $k]): ?>
        <div class="card card--hover" style="padding:24px">
          <span class="cat-tile__ico" style="margin-bottom:14px"><?= icon($ic) ?></span>
          <h3 style="font-size:1.05rem"><?= e($t) ?></h3>
          <p class="muted small"><?= e($d) ?></p>
          <a class="link-arrow small" href="#enquire" data-service="<?= e($k) ?>">Enquire <?= icon('arrow-right') ?></a>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section">
  <div class="container grid grid-2" style="gap:48px;align-items:start">
    <div>
      <span class="kicker">Roles we hire for</span>
      <h2>Development sector roles, from field to leadership</h2>
      <p class="muted">We recruit for full-time, contract, consultancy and fellowship positions in every major cause area and function.</p>
      <div class="pills" style="margin-top:16px"><?php foreach ($roles as $r): ?><span class="chip"><?= e($r) ?></span><?php endforeach; ?></div>
    </div>
    <div>
      <span class="kicker">Who we work with</span>
      <h2>Organisations of every size</h2>
      <p class="muted">Grassroots NGOs hiring their first manager and large foundations building national teams both get the same care.</p>
      <ul class="ticks" style="margin-top:16px;columns:2;column-gap:24px"><?php foreach ($who as $w): ?><li><?= e($w) ?></li><?php endforeach; ?></ul>
    </div>
  </div>
</section>

<section class="section section--white">
  <div class="container">
    <div class="sec-head"><div><span class="kicker">Why <?= e(setting('site_name', 'NGO Hiring')) ?></span><h2>A recruitment partner that understands impact work</h2></div></div>
    <div class="grid grid-4">
      <?php foreach ($why as [$ic, $t, $d]): ?>
        <div><span class="cat-tile__ico" style="margin-bottom:12px"><?= icon($ic) ?></span><h3 style="font-size:1.05rem"><?= e($t) ?></h3><p class="muted small"><?= e($d) ?></p></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="grid grid-2" style="gap:48px;align-items:start">
      <div>
        <span class="kicker">How it works</span>
        <h2>A simple, transparent hiring process</h2>
        <div class="steps" style="margin-top:20px">
          <div class="step"><div><strong>Share your requirement</strong><p class="muted small" style="margin:4px 0 0">Tell us about the role, location, salary range and when you need someone to start.</p></div></div>
          <div class="step"><div><strong>Agree the plan and fee</strong><p class="muted small" style="margin:4px 0 0">You get a written proposal — a featured listing, a targeted search or full recruitment — with a clear fee before any work begins.</p></div></div>
          <div class="step"><div><strong>Source and screen</strong><p class="muted small" style="margin:4px 0 0">We advertise across <?= e(setting('site_name', 'NGO Hiring')) ?>, our newsletter and networks, approach passive candidates and run structured screening calls.</p></div></div>
          <div class="step"><div><strong>Interview and hire</strong><p class="muted small" style="margin:4px 0 0">You receive a shortlist with notes on every candidate. We coordinate interviews, check references and support you until the offer is accepted.</p></div></div>
        </div>
        <div class="notice notice--info" style="margin-top:24px"><?= icon('info') ?><div>Prefer email? Write to <a href="mailto:<?= e(public_email()) ?>"><?= e(public_email()) ?></a> with the job description and we'll reply within one working day.</div></div>
      </div>
      <div id="enquire"><?php partial('partials/contact-form', ['services' => $services, 'preselect' => 'recruitment', 'only' => ['recruitment', 'featured_listing', 'advertising', 'newsletter_sponsorship', 'employer_branding', 'partnership', 'other'], 'heading' => 'Share your hiring requirement', 'fid' => 'svc']); ?></div>
    </div>
  </div>
</section>

<section class="section section--white">
  <div class="container" style="max-width:900px">
    <div class="center"><span class="kicker">FAQ</span><h2>Recruitment services — frequently asked questions</h2></div>
    <div style="margin-top:24px"><?php partial('partials/faq', ['faq' => $faq]); ?></div>
  </div>
</section>
