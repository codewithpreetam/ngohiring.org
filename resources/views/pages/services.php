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
$dwSignup = 'https://developmentwala.org/auth/signup/employer';
$dwPost = 'https://developmentwala.org/dashboard/employer/post';
$dwReach = [
    ['globe', 'Development Wala job board', 'Your listing goes live on developmentwala.org, India\'s social sector job board.'],
    ['briefcase', 'NGOHiring.org', 'Development Wala jobs are also listed here on NGOHiring, with your organisation\'s profile.'],
    ['whatsapp', 'WhatsApp channel', 'Shared with job seekers who follow the Development Wala channel for new openings.'],
    ['share', 'LinkedIn, Instagram & Facebook', 'Promoted to Development Wala\'s social media followers across the development sector.'],
];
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
        <p class="lead">We provide recruitment services for NGOs and social sector organisations across India. From a single field officer to a state programme head, we find people who are skilled, committed to your cause and ready to stay.</p>
        <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:22px">
          <a class="btn btn--primary btn--lg" href="<?= e($dwSignup) ?>" target="_blank" rel="noopener"><?= icon('briefcase') ?> Post a job</a>
          <a class="btn btn--ghost btn--lg" href="#enquire"><?= icon('mail') ?> Share a hiring requirement</a>
          <a class="btn btn--ghost btn--lg" href="<?= e(url('candidates')) ?>">Browse Candidate Spotlight</a>
        </div>
        <ul class="ticks" style="margin-top:20px">
          <li>Shortlists in 2–3 weeks for most roles</li>
          <li>Pan-India reach, including district and block-level hiring</li>
          <li>Pay only for what you need: a listing, a search or full recruitment</li>
        </ul>
      </div>
      <div class="hero-art" aria-hidden="true"><?php partial('partials/hero-photo', ['photo' => 'professional']); ?></div>
    </div>
  </div>
</section>

<section class="section section--white" id="post-a-job">
  <div class="container grid grid-2" style="gap:48px;align-items:center">
    <div>
      <span class="kicker">For employers</span>
      <h2>Post a job with Development Wala</h2>
      <p class="muted">Job postings for NGOHiring are managed through our partner platform, Development Wala. Create an employer account on developmentwala.org and post your jobs, internships, fellowships and consultancies from one dashboard.</p>
      <p><strong>Jobs posted on Development Wala are shared across all its platforms</strong>: the job board, NGOHiring.org, its WhatsApp channel and its social media pages. That wider reach puts your vacancy in front of more people from the development sector, so you get more relevant, quality applications.</p>
      <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:18px">
        <a class="btn btn--primary" href="<?= e($dwSignup) ?>" target="_blank" rel="noopener"><?= icon('briefcase') ?> Create an employer account</a>
        <a class="btn btn--ghost" href="<?= e($dwPost) ?>" target="_blank" rel="noopener">Already registered? Post a job <?= icon('external') ?></a>
      </div>
      <p class="small muted" style="margin-top:10px">Opens developmentwala.org in a new tab.</p>
    </div>
    <div class="grid g2" style="gap:14px">
      <?php foreach ($dwReach as [$ic, $t, $d]): ?>
        <div class="card" style="padding:18px">
          <span class="cat-tile__ico" style="margin-bottom:10px"><?= icon($ic) ?></span>
          <h3 style="font-size:1rem;margin:0 0 4px"><?= e($t) ?></h3>
          <p class="muted small" style="margin:0"><?= e($d) ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section" id="advertise">
  <div class="container">
    <div class="card" style="padding:32px;display:flex;gap:28px;align-items:center;flex-wrap:wrap;justify-content:space-between">
      <div style="flex:1 1 420px">
        <span class="kicker">Advertising</span>
        <h2 style="margin-top:4px">Advertise your jobs with Development Wala</h2>
        <p class="muted" style="margin:0">Need more visibility for an urgent or senior role, a fellowship or a recruitment drive? Feature it at the top of NGOHiring and Development Wala, in our newsletter and across Development Wala's WhatsApp and social media channels. Tell us what you are hiring for and we will suggest the right package.</p>
      </div>
      <div style="display:flex;gap:10px;flex-wrap:wrap">
        <a class="btn btn--primary btn--lg" href="<?= e(url('contact', ['service' => 'advertising'])) ?>"><?= icon('megaphone') ?> Advertise your jobs</a>
      </div>
    </div>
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
