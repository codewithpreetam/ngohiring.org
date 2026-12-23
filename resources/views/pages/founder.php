<?php
$name = founder_name();
$profile = founder_profile_url();
$linkedin = (string) setting('founder_linkedin_url', '');
$linkedin = preg_match('#^https://([a-z]+\.)?linkedin\.com/#i', $linkedin) ? $linkedin : '';
$topmate = (string) setting('founder_topmate_url', 'https://topmate.io/kr_preetam_puri');
$wa = social_links()['whatsapp'] ?? '';
$building = [
    ['briefcase', 'NGO & Social Sector Jobs', 'Opportunities across NGOs, INGOs, nonprofits, CSR, foundations, social enterprises and development organisations.'],
    ['graduation', 'Internships & Fellowships', 'Early-career opportunities, fellowships, volunteering and professional development pathways.'],
    ['landmark', 'Government Schemes & Opportunities', 'Relevant schemes, programmes and initiatives that matter to the development ecosystem.'],
    ['file', 'Grants, Tenders & RFPs', 'Funding opportunities, calls for proposals, consultancy assignments and institutional opportunities.'],
    ['book', 'News & Resources', 'Updates, sector developments and useful information for professionals and organisations.'],
    ['handshake', 'Recruitment & Talent Connections', 'Helping organisations reach suitable candidates and build stronger teams.'],
];
?>
<section class="fdr-hero">
  <div class="container">
    <?php partial('partials/crumbs', ['crumbs' => $crumbs]); ?>
    <div class="fdr-hero__grid">
      <div class="fdr-hero__photo" data-reveal>
        <img src="<?= e(asset('img/people/founder-640.webp')) ?>" srcset="<?= e(asset('img/people/founder-320.webp')) ?> 320w, <?= e(asset('img/people/founder-640.webp')) ?> 640w" sizes="(max-width:760px) 260px, 380px" width="640" height="640" alt="<?= e($name) ?>, founder of NGOHiring.org and Development Wala" fetchpriority="high" decoding="async">
        <span class="fdr-hero__badge"><?= icon('sprout') ?> Started in Jharkhand</span>
      </div>
      <div class="fdr-hero__copy">
        <span class="kicker">About the founder</span>
        <h1><?= e($name) ?></h1>
        <p class="fdr-hero__role">Founder, NGOHiring.org</p>
        <p class="lead">I am a social entrepreneur and development practitioner working towards building a stronger, more connected social sector ecosystem in India.</p>
        <div class="fdr-hero__ctas">
          <?php if ($linkedin !== ''): ?><a class="btn btn--primary btn--lg" href="<?= e($linkedin) ?>" target="_blank" rel="noopener me"><?= icon('linkedin') ?> Connect on LinkedIn</a><?php endif; ?>
          <a class="btn btn--accent btn--lg" href="<?= e($topmate) ?>" target="_blank" rel="noopener"><?= icon('calendar') ?> Book a 1:1 on Topmate</a>
          <a class="btn btn--ghost btn--lg" href="<?= e($profile) ?>" target="_blank" rel="noopener me"><?= icon('external') ?> Full profile</a>
        </div>
        <ul class="fdr-roles">
          <li>Founder, NGOHiring.org</li>
          <li>Founder, Development Wala</li>
          <li>Co-Founder, Gramin Bharti Sewa Sanstha</li>
        </ul>
      </div>
    </div>
  </div>
</section>

<section class="section section--white">
  <div class="container fdr-body">
    <div class="fdr-block" data-reveal>
      <span class="fdr-num">01</span>
      <div class="prose">
        <h2>My journey</h2>
        <p>My journey in the development sector began in Jharkhand, with grassroots engagement in rural and tribal development, followed by academic training in Agriculture, Rural and Tribal Development, Development Studies and Migration, Mobility and Development at institutions in India and the UK.</p>
        <p>Over the years, my work has brought me closer to the realities of the nonprofit sector, its people, institutions and the challenges that shape their work. From grassroots organisations and community development to professional experience in the UK charity sector, I have developed a strong interest in strengthening the systems, opportunities and talent that enable social impact.</p>
        <p>I am also the Founder of <a href="https://developmentwala.com/" target="_blank" rel="noopener">Development Wala</a>, an initiative working across social sector recruitment, talent solutions, capacity building, career development and knowledge sharing. Through this work, I have interacted with NGOs, nonprofits, development professionals, students and aspiring changemakers across India.</p>
      </div>
    </div>

    <div class="fdr-block" data-reveal>
      <span class="fdr-num">02</span>
      <div class="prose">
        <h2>Why NGOHiring.org?</h2>
        <p>One challenge I have consistently observed in the social sector is the gap between talented individuals looking to build careers in development and organisations searching for the right people to advance their missions.</p>
        <p>Job opportunities are often scattered across different platforms, networks and social media channels. Smaller NGOs, grassroots organisations and emerging nonprofits can struggle to reach suitable candidates, while many deserving candidates miss opportunities simply because they cannot find them.</p>
        <blockquote class="fdr-quote">I believe access to the right opportunities and talent should not depend on how well-connected an individual or organisation is.</blockquote>
        <p><strong>This is the idea behind NGOHiring.org.</strong></p>
      </div>
    </div>

    <div class="fdr-block" data-reveal>
      <span class="fdr-num">03</span>
      <div>
        <div class="prose">
          <h2>What we are building</h2>
          <p>NGOHiring.org is being developed as a dedicated opportunity and recruitment platform for the social impact ecosystem, across Asia and worldwide. Our aim is to make it easier for people to discover meaningful opportunities and for organisations to connect with relevant talent.</p>
          <p>The platform brings together:</p>
        </div>
        <div class="fdr-grid" data-reveal-stagger>
          <?php foreach ($building as [$ico, $title, $text]): ?>
          <div class="fdr-card"><span class="fdr-card__ico"><?= icon($ico) ?></span><h3><?= e($title) ?></h3><p><?= e($text) ?></p></div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="panel-maroon fdr-vision" data-reveal>
      <span class="kicker">My vision</span>
      <h2>More than a job listing website</h2>
      <p>I see NGOHiring.org as more than a job listing website. I want to build a reliable and accessible platform that contributes to the professionalisation and growth of the social sector, in India, across Asia and beyond.</p>
      <p>A stronger development ecosystem needs capable organisations, skilled professionals and better access to opportunities. By bringing these elements closer together, we hope to make the sector more connected, discoverable and inclusive.</p>
      <p class="fdr-vision__last">Because meaningful social change also depends on the people and teams working behind it.</p>
      <div class="fdr-sign">
        <img src="<?= e(asset('img/people/founder-320.webp')) ?>" width="64" height="64" alt="" loading="lazy" decoding="async">
        <div>
          <strong><?= founder_link() ?></strong>
          <span>Founder, NGOHiring.org · Founder, Development Wala · Co-Founder, Gramin Bharti Sewa Sanstha</span>
          <em>Building stronger connections between people, organisations and opportunities in the global social impact ecosystem.</em>
        </div>
      </div>
      <div class="fdr-vision__ctas">
        <?php if ($linkedin !== ''): ?><a class="btn btn--outline-light" href="<?= e($linkedin) ?>" target="_blank" rel="noopener"><?= icon('linkedin') ?> LinkedIn</a><?php endif; ?>
        <a class="btn btn--accent" href="<?= e($topmate) ?>" target="_blank" rel="noopener"><?= icon('calendar') ?> Topmate</a>
        <?php if ($wa !== ''): ?><a class="btn btn--wa" href="<?= e($wa) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?> WhatsApp channel</a><?php endif; ?>
      </div>
    </div>
  </div>
</section>
