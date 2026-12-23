<?php
/** @var string $content */
use App\Services\Ads;
use App\Services\Nav;
use App\Services\Seo;

$m = Seo::meta($seo ?? []);
$site = Seo::siteName();
$footer = Nav::footer();
$nonce = e(App\Core\Security::nonce());
$cand = App\Core\CandidateAuth::user();
$ga = preg_match('/^G-[A-Z0-9]{4,15}$/', (string) setting('ga4_measurement_id', '')) ? setting('ga4_measurement_id') : '';
?><!DOCTYPE html>
<html lang="en" data-cc="<?= e(App\Services\Region::country()) ?>" data-cc-src="<?= e(App\Services\Region::source()) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($m['title']) ?></title>
<meta name="description" content="<?= e($m['description']) ?>">
<meta name="robots" content="<?= e($m['robots']) ?>">
<?php $isError = http_response_code() >= 400; if (!$isError): ?><link rel="canonical" href="<?= e($m['canonical']) ?>"><?php endif; ?>
<?php if ($m['prev']): ?><link rel="prev" href="<?= e($m['prev']) ?>"><?php endif; ?>
<?php if ($m['next']): ?><link rel="next" href="<?= e($m['next']) ?>"><?php endif; ?>
<?php if (!$isError && !str_starts_with($m['robots'], 'noindex')): ?><link rel="alternate" hreflang="en" href="<?= e($m['canonical']) ?>">
<link rel="alternate" hreflang="x-default" href="<?= e($m['canonical']) ?>"><?php endif; ?>
<meta name="theme-color" content="#560515">
<?php if ($cand): ?><script type="application/json" id="me-data"><?= json_encode(['base' => rtrim(url('/'), '/') . '/', 'csrf' => App\Core\Csrf::token(), 'saved' => App\Services\CandidateService::savedIds((int) $cand['id'])], JSON_HEX_TAG | JSON_UNESCAPED_SLASHES) ?></script><?php endif; ?>
<meta property="og:site_name" content="<?= e($site) ?>">
<meta property="og:type" content="<?= e($m['og_type']) ?>">
<meta property="og:title" content="<?= e($m['og_title']) ?>">
<meta property="og:description" content="<?= e($m['og_description']) ?>">
<meta property="og:url" content="<?= e($m['canonical']) ?>">
<meta property="og:image" content="<?= e($m['image']) ?>">
<?php if ($m['image_alt']): ?><meta property="og:image:alt" content="<?= e($m['image_alt']) ?>"><?php endif; ?>
<meta property="og:locale" content="en_GB">
<?php if ($m['published']): ?><meta property="article:published_time" content="<?= e(gmdate('c', (int) strtotime($m['published'] . ' UTC'))) ?>"><?php endif; ?>
<?php if ($m['modified']): ?><meta property="article:modified_time" content="<?= e(gmdate('c', (int) strtotime($m['modified'] . ' UTC'))) ?>"><?php endif; ?>
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= e($m['og_title']) ?>">
<meta name="twitter:description" content="<?= e($m['og_description']) ?>">
<meta name="twitter:image" content="<?= e($m['image']) ?>">
<?php if (setting('gsc_verification')): ?><meta name="google-site-verification" content="<?= e(setting('gsc_verification')) ?>"><?php endif; ?>
<?php if (setting('bing_verification')): ?><meta name="msvalidate.01" content="<?= e(setting('bing_verification')) ?>"><?php endif; ?>
<link rel="icon" href="<?= e(url('favicon.svg')) ?>" type="image/svg+xml">
<link rel="icon" href="<?= e(url('favicon.png')) ?>" type="image/png" sizes="32x32">
<link rel="apple-touch-icon" href="<?= e(url('assets/img/apple-touch-icon.png')) ?>">
<link rel="manifest" href="<?= e(url('manifest.webmanifest')) ?>">
<link rel="alternate" type="application/rss+xml" title="<?= e($site) ?> – Latest jobs" href="<?= e(url('feed/jobs.xml')) ?>">
<link rel="preload" href="<?= e(url('assets/fonts/plusjakartasans-latin.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
<script nonce="<?= $nonce ?>">document.documentElement.classList.add('js');</script>
<?php foreach (array_merge($ld ?? [], $m['extra_ld']) as $block): ?><?= json_ld($block) ?>
<?php endforeach; ?>
<?= Ads::verifyMeta() ?>
<?= Ads::headScript() ?>
<?php if ($ga): ?>
<script nonce="<?= $nonce ?>">window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('consent','default',{ad_storage:'denied',analytics_storage:'denied',ad_user_data:'denied',ad_personalization:'denied'});try{if(localStorage.getItem('ngoh_consent')==='all'){gtag('consent','update',{ad_storage:'granted',analytics_storage:'granted',ad_user_data:'granted',ad_personalization:'granted'});}}catch(e){}gtag('js',new Date());gtag('config','<?= e($ga) ?>');</script>
<script async nonce="<?= $nonce ?>" src="https://www.googletagmanager.com/gtag/js?id=<?= e($ga) ?>"></script>
<?php endif; ?>
</head>
<body data-base="<?= e(rtrim(url(''), '/')) ?>">
<a class="skip-link" href="#main">Skip to content</a>
<?php include App\Core\View::file('partials/icons'); ?>
<?php if (setting('announcement_text')): ?>
<div class="announce"><?= e(setting('announcement_text')) ?><?php if (setting('announcement_url')): ?> <a href="<?= e(setting('announcement_url')) ?>">Learn more →</a><?php endif; ?></div>
<?php endif; ?>
<?php partial('partials/top-bar'); ?>
<header class="site-header" id="top">
  <div class="container header-inner">
    <a class="brand" href="<?= e(url('/')) ?>" aria-label="<?= e($site) ?> home"><img src="<?= e(url('assets/img/logo-280.webp')) ?>" alt="<?= e($site) ?> – Development Sector Opportunities" width="123" height="46"></a>
    <nav class="nav" aria-label="Main">
      <details class="nav-drop<?= is_active_path('/jobs') || is_active_path('/remote-ngo-jobs') || is_active_path('/browse-jobs') ? ' is-active' : '' ?>">
        <summary>Jobs <?= icon('chevron-down') ?></summary>
        <div class="nav-drop__panel">
          <a href="<?= e(url('jobs')) ?>"><span class="nav-drop__ico"><?= icon('search') ?></span><span><strong>All jobs</strong><span>Search every live NGO and development job</span></span></a>
          <a href="<?= e(url('remote-ngo-jobs')) ?>"><span class="nav-drop__ico"><?= icon('globe') ?></span><span><strong>Remote jobs</strong><span>Work from anywhere</span></span></a>
          <a href="<?= e(url('ngo-internships')) ?>"><span class="nav-drop__ico"><?= icon('sprout') ?></span><span><strong>Internships</strong><span>Start your social sector career</span></span></a>
          <a href="<?= e(url('contract-ngo-jobs')) ?>"><span class="nav-drop__ico"><?= icon('briefcase') ?></span><span><strong>Consultancies</strong><span>Short-term and contract assignments</span></span></a>
          <a href="<?= e(url('browse-jobs')) ?>"><span class="nav-drop__ico"><?= icon('compass') ?></span><span><strong>Browse by region &amp; sector</strong><span>Jobs by country, city and cause</span></span></a>
          <a href="<?= e(url('job-alerts')) ?>"><span class="nav-drop__ico"><?= icon('bell') ?></span><span><strong>Job alerts</strong><span>New jobs by email or WhatsApp</span></span></a>
          <a href="<?= e(url('saved-jobs')) ?>"><span class="nav-drop__ico"><?= icon('bookmark') ?></span><span><strong>Saved jobs</strong><span>Jobs you bookmarked</span></span></a>
        </div>
      </details>
      <details class="nav-drop<?= is_active_path('/opportunities') || is_active_path('/fellowships') || is_active_path('/scholarships') || is_active_path('/grants') || is_active_path('/tenders') || is_active_path('/events') || is_active_path('/schemes') ? ' is-active' : '' ?>">
        <summary>Opportunities <?= icon('chevron-down') ?></summary>
        <div class="nav-drop__panel nav-drop__panel--wide">
          <div class="nav-drop__col">
            <p class="nav-drop__h">Funding &amp; learning</p>
            <a href="<?= e(url('fellowships')) ?>"><span class="nav-drop__ico"><?= icon('star') ?></span><span><strong>Fellowships</strong><span>Programmes for changemakers worldwide</span></span></a>
            <a href="<?= e(url('scholarships')) ?>"><span class="nav-drop__ico"><?= icon('graduation') ?></span><span><strong>Scholarships</strong><span>Funding for UG, PG &amp; PhD studies</span></span></a>
            <a href="<?= e(url('grants')) ?>"><span class="nav-drop__ico"><?= icon('gift') ?></span><span><strong>Grants &amp; CSR funding</strong><span>Calls for proposals for NGOs</span></span></a>
            <?php if (App\Services\Nav::has('opp', 'scheme')): ?><a href="<?= e(url('schemes')) ?>"><span class="nav-drop__ico"><?= icon('landmark') ?></span><span><strong>Government schemes</strong><span>Development programmes explained</span></span></a><?php endif; ?>
          </div>
          <div class="nav-drop__col">
            <p class="nav-drop__h">Work &amp; events</p>
            <a href="<?= e(url('tenders')) ?>"><span class="nav-drop__ico"><?= icon('file') ?></span><span><strong>Tenders &amp; RFPs</strong><span>EOIs and bids for consultants &amp; firms</span></span></a>
            <a href="<?= e(url('events')) ?>"><span class="nav-drop__ico"><?= icon('calendar') ?></span><span><strong>Events &amp; webinars</strong><span>Conferences, trainings &amp; info days</span></span></a>
            <a href="<?= e(url('ngo-internships')) ?>"><span class="nav-drop__ico"><?= icon('sprout') ?></span><span><strong>Internships</strong><span>Start your social sector career</span></span></a>
            <a href="<?= e(url('contract-ngo-jobs')) ?>"><span class="nav-drop__ico"><?= icon('briefcase') ?></span><span><strong>Consultancies</strong><span>Short-term assignments</span></span></a>
          </div>
          <a class="nav-drop__all" href="<?= e(url('opportunities')) ?>">All opportunities <?= icon('arrow-right') ?></a>
        </div>
      </details>
      <a href="<?= e(url('organisations')) ?>" class="<?= is_active_path('/organisations') ? 'is-active' : '' ?>">Organisations</a>
      <details class="nav-drop<?= is_active_path('/career-services') || is_active_path('/blog') || is_active_path('/pro') || is_active_path('/candidates') ? ' is-active' : '' ?>">
        <summary>Career help <?= icon('chevron-down') ?></summary>
        <div class="nav-drop__panel">
          <a href="<?= e(url('career-services')) ?>"><span class="nav-drop__ico"><?= icon('sparkle') ?></span><span><strong>Career services</strong><span>CV reviews, mentorship and interview practice</span></span></a>
          <a href="<?= e(url('candidates')) ?>"><span class="nav-drop__ico"><?= icon('users') ?></span><span><strong>Candidate spotlight</strong><span>Get seen by employers</span></span></a>
          <a href="<?= e(url('blog')) ?>"><span class="nav-drop__ico"><?= icon('book') ?></span><span><strong>Blog &amp; guides</strong><span>Advice for social sector careers</span></span></a>
          <a href="<?= e(url('pro')) ?>"><span class="nav-drop__ico"><?= icon('rocket') ?></span><span><strong>Pro features</strong><span>Mentorship, CV review and priority alerts</span></span></a>
        </div>
      </details>
      <details class="nav-drop<?= is_active_path('/services') || is_active_path('/advertise') ? ' is-active' : '' ?>">
        <summary>For employers <?= icon('chevron-down') ?></summary>
        <div class="nav-drop__panel">
          <a href="<?= e(url('services')) ?>#post-a-job"><span class="nav-drop__ico"><?= icon('plus') ?></span><span><strong>List your jobs free</strong><span>Connect your careers page or post on Development Wala</span></span></a>
          <a href="https://developmentwala.org/dashboard/employer/post" target="_blank" rel="noopener"><span class="nav-drop__ico"><?= icon('file') ?></span><span><strong>Post an RFP, grant or event</strong><span>Free on Development Wala, shown here too</span></span></a>
          <a href="<?= e(url('services')) ?>"><span class="nav-drop__ico"><?= icon('handshake') ?></span><span><strong>Recruitment services</strong><span>Search, screening and shortlists</span></span></a>
          <a href="<?= e(url('advertise')) ?>"><span class="nav-drop__ico"><?= icon('megaphone') ?></span><span><strong>Advertise with us</strong><span>Reach 5,00,000+ sector professionals</span></span></a>
        </div>
      </details>
    </nav>
    <div class="header-actions">
      <?php partial('partials/region-menu'); ?>
      <a class="icon-btn hdr-home" href="<?= e(url('/')) ?>" aria-label="Home" title="Home"><?= icon('home') ?></a>
      <a class="btn btn--ghost btn--sm hdr-jobs" href="<?= e(url('jobs')) ?>"><?= icon('search') ?> Jobs</a>
      <?php if (!$cand): ?><a class="icon-btn hdr-saved" href="<?= e(url('saved-jobs')) ?>" aria-label="Saved jobs" title="Saved jobs"><?= icon('bookmark') ?><span class="badge" data-saved-count></span></a><?php endif; ?>
      <?php if ($cand): ?>
      <?php partial('partials/account-menu', ['cand' => $cand]); ?>
      <?php else: ?>
      <a class="btn btn--ghost btn--sm" href="<?= e(url('login')) ?>"><?= icon('id') ?> Sign in</a>
      <?php endif; ?>
      <a class="btn btn--post btn--sm" href="<?= e(url('services')) ?>#post-a-job"><?= icon('plus') ?> Post a job</a>
      <a class="btn btn--primary btn--sm" href="<?= e(url('job-alerts')) ?>"><?= icon('bell') ?> Job alerts</a>
      <button class="icon-btn menu-toggle" type="button" aria-label="Open menu" aria-expanded="false" aria-controls="mobile-nav" data-menu-toggle><?= icon('menu') ?></button>
    </div>
  </div>
</header>
<nav class="mobile-nav" id="mobile-nav" aria-label="Mobile" hidden>
  <a class="m-home" href="<?= e(url('/')) ?>"><?= icon('home') ?> Home</a>
  <a href="<?= e(url('jobs')) ?>">All jobs <?= icon('arrow-right') ?></a>
  <?php if (App\Services\Nav::has('jobs', 'remote')): ?><a href="<?= e(url('remote-ngo-jobs')) ?>">Remote NGO jobs <?= icon('arrow-right') ?></a><?php endif; ?>
  <?php if (App\Services\Nav::has('jobs', 'intern')): ?><a href="<?= e(url('ngo-internships')) ?>">Internships <?= icon('arrow-right') ?></a><?php endif; ?>
  <a href="<?= e(url('contract-ngo-jobs')) ?>">Consultancies <?= icon('arrow-right') ?></a>
  <a href="<?= e(url('browse-jobs')) ?>">Jobs by region &amp; sector <?= icon('arrow-right') ?></a>
  <a href="<?= e(url('saved-jobs')) ?>">Saved jobs <?= icon('bookmark') ?></a>
  <h2 class="nav-h">Opportunities</h2>
  <a href="<?= e(url('fellowships')) ?>">Fellowships</a><a href="<?= e(url('scholarships')) ?>">Scholarships</a><a href="<?= e(url('grants')) ?>">Grants &amp; CSR funding</a><a href="<?= e(url('tenders')) ?>">Tenders &amp; RFPs</a><a href="<?= e(url('events')) ?>">Events &amp; webinars</a><?php if (App\Services\Nav::has('opp', 'scheme')): ?><a href="<?= e(url('schemes')) ?>">Government schemes</a><?php endif; ?><a href="<?= e(url('opportunities')) ?>">All opportunities <?= icon('arrow-right') ?></a>
  <h2 class="nav-h">For job seekers</h2>
  <a href="<?= e(url('career-services')) ?>">Career services &amp; mentorship</a><a href="<?= e(url('pro')) ?>">Pro features</a><a href="<?= e(url('candidates')) ?>">Candidate spotlight</a>
  <h2 class="nav-h">For organisations</h2>
  <a href="<?= e(url('services')) ?>#post-a-job">List your jobs free <?= icon('plus') ?></a><a href="https://developmentwala.org/dashboard/employer/post" target="_blank" rel="noopener">Post an RFP, grant or event</a><a href="<?= e(url('services')) ?>">NGO recruitment services</a><a href="<?= e(url('advertise')) ?>">Advertise with us</a><a href="<?= e(url('organisations')) ?>">Organisations</a>
  <h2 class="nav-h">More</h2>
  <a href="<?= e(url('blog')) ?>">Blog</a><a href="<?= e(url('news')) ?>">News</a><a href="<?= e(url('about')) ?>">About us</a><a href="<?= e(url('founder')) ?>">Our founder</a><a href="<?= e(url('contact')) ?>">Contact</a>
  <div class="m-account">
    <?php if ($cand): ?><a class="btn btn--ghost" href="<?= e(url('account/alerts')) ?>"><?= icon('bell') ?> My job alerts</a><a class="btn btn--ghost" href="<?= e(url('account')) ?>"><?= icon('id') ?> My account</a><?php else: ?><a class="btn btn--ghost" href="<?= e(url('login')) ?>"><?= icon('id') ?> Sign in</a><?php endif; ?>
    <a class="btn btn--primary" href="<?= e(url('job-alerts')) ?>"><?= icon('bell') ?> Job alerts</a>
  </div>
</nav>
<?= App\Services\Promotions::render('top_strip') ?>
<?= Ads::slot('header_below') ?>
<?php $fl = flashes(); if ($fl): ?>
<div class="toasts" role="status" aria-live="polite">
  <?php foreach ($fl as $f): ?><div class="toast toast--<?= e($f['type']) ?>"><?= icon($f['type'] === 'error' ? 'alert' : 'check-circle') ?><span><?= e($f['message']) ?></span><button type="button" aria-label="Dismiss" data-dismiss><?= icon('x') ?></button></div><?php endforeach; ?>
</div>
<?php endif; ?>
<main id="main">
<?= $content ?>
</main>
<div class="container"><?= App\Services\Promotions::render('footer_strip') ?><?= Ads::slot('footer_above') ?></div>
<footer class="site-footer">
  <div class="container">
    <div class="footer-grid">
      <div class="footer-brand">
        <img src="<?= e(url('assets/img/logo-280.webp')) ?>" alt="<?= e($site) ?>" width="139" height="52" loading="lazy">
        <p><?= e(setting('site_description', '')) ?></p>
        <?php $soc = social_links(); ?>
        <?php if ($soc): ?><p class="footer-follow">Follow Development Wala</p>
        <div class="socials">
          <?php foreach ($soc as $k => $href): ?>
            <a href="<?= e($href) ?>" rel="noopener me" target="_blank" aria-label="<?= e(social_label($k)) ?>" title="<?= e(social_label($k)) ?>"><?= icon($k) ?></a>
          <?php endforeach; ?>
        </div><?php endif; ?>
        <?php if (!empty($soc['whatsapp'])): ?><a class="footer-wa" href="<?= e($soc['whatsapp']) ?>" target="_blank" rel="noopener"><span class="footer-wa__ico"><?= icon('whatsapp') ?></span><span><strong>Join our WhatsApp channel</strong><small>Development Wala · jobs &amp; updates</small></span></a><?php endif; ?>
      </div>
      <div>
        <h2 class="nav-h">Jobs</h2>
        <ul>
          <li><a href="<?= e(url('jobs')) ?>">All NGO jobs</a></li>
          <?php if (App\Services\Nav::has('jobs', 'remote')): ?><li><a href="<?= e(url('remote-ngo-jobs')) ?>">Remote NGO jobs</a></li><?php endif; ?>
          <?php if (App\Services\Nav::has('jobs', 'intern')): ?><li><a href="<?= e(url('ngo-internships')) ?>">NGO internships</a></li><?php endif; ?>
          <li><a href="<?= e(url('fresher-ngo-jobs')) ?>">Fresher NGO jobs</a></li>
          <li><a href="<?= e(url('csr-jobs')) ?>">CSR jobs</a></li>
          <li><a href="<?= e(url('browse-jobs')) ?>">Browse all jobs</a></li>
        </ul>
      </div>
      <div>
        <h2 class="nav-h">Opportunities</h2>
        <ul>
          <li><a href="<?= e(url('fellowships')) ?>">Fellowships</a></li>
          <li><a href="<?= e(url('scholarships')) ?>">Scholarships</a></li>
          <li><a href="<?= e(url('grants')) ?>">Grants for NGOs</a></li>
          <?php if (App\Services\Nav::has('opp', 'scheme')): ?><li><a href="<?= e(url('schemes')) ?>">Government schemes</a></li><?php endif; ?>
          <li><a href="<?= e(url('tenders')) ?>">Tenders &amp; RFPs</a></li>
          <li><a href="<?= e(url('events')) ?>">Events &amp; webinars</a></li>
          <li><a href="<?= e(url('contract-ngo-jobs')) ?>">Consultancies</a></li>
          <li><a href="<?= e(url('organisations')) ?>">Organisations</a></li>
          <li><a href="<?= e(url('news')) ?>">Sector news</a></li>
        </ul>
      </div>
      <div>
        <h2 class="nav-h">Services</h2>
        <ul>
          <li><a href="<?= e(url('services')) ?>">Recruitment for NGOs</a></li>
          <li><a href="<?= e(url('advertise')) ?>">Advertise with us</a></li>
          <li><a href="<?= e(url('career-services')) ?>">CV review &amp; SOP</a></li>
          <li><a href="<?= e(url('pro')) ?>">Pro: mentorship &amp; spotlight</a></li>
          <li><a href="<?= e(url('candidates')) ?>">Hire from Candidate Spotlight</a></li>
          <li><a href="<?= e(url('job-alerts')) ?>">Job alerts</a></li>
          <li><a href="<?= e(setting('founder_topmate_url', 'https://topmate.io/kr_preetam_puri')) ?>" target="_blank" rel="noopener">Book a 1:1 call</a></li>
        </ul>
      </div>
      <div>
        <h2 class="nav-h">Company</h2>
        <ul>
          <li><a href="<?= e(url('about')) ?>">About us</a></li>
          <li><a href="<?= e(url('founder')) ?>">Our founder</a></li>
          <li><a href="<?= e(url('contact')) ?>">Contact</a></li>
          <li><a href="<?= e(url('blog')) ?>">Blog</a></li>
          <li><a href="<?= e(url('editorial-policy')) ?>">Editorial policy</a></li>
          <li><a href="<?= e(url('report')) ?>">Report a listing</a></li>
          <li><a href="<?= e(url('feed/jobs.xml')) ?>">RSS feed</a></li>
        </ul>
      </div>
    </div>
    <div class="footer-seo">
      <div><strong>Jobs by region:</strong>
        <?php foreach (App\Services\JobQuery::REGIONS as $rs => [$rl]): ?><a href="<?= e(url('jobs-in-' . $rs)) ?>">Jobs in <?= e($rl) ?></a><?php endforeach; ?>
      </div>
      <div><strong>NGO jobs by city:</strong>
        <?php foreach ($footer['cities'] as $c): ?><a href="<?= e(url('jobs-in-' . $c['slug'])) ?>">Jobs in <?= e($c['name']) ?></a><?php endforeach; ?>
      </div>
      <div><strong>Jobs by cause:</strong>
        <?php foreach ($footer['categories'] as $c): ?><a href="<?= e(url($c['slug'] . '-jobs')) ?>"><?= e($c['name']) ?> jobs</a><?php endforeach; ?>
      </div>
    </div>
    <section class="dw-band" aria-labelledby="dw-title">
      <a class="dw-logo" href="https://developmentwala.org" target="_blank" rel="noopener"><img src="<?= e(url('assets/img/partners/development-wala.webp')) ?>" alt="Development Wala" width="74" height="74" loading="lazy" decoding="async"></a>
      <div class="dw-copy">
        <p class="dw-kicker">NGO Hiring is supported by <b>Development Wala</b></p>
        <h2 class="nav-h" id="dw-title">Jobs, internships, fellowships, grants, RFPs, consultancies, scholarships, volunteering and more from NGOs, foundations, CSR teams, UN agencies and development organisations across Asia and worldwide.</h2>
        <div class="dw-actions">
          <a class="btn btn--light btn--sm" href="https://developmentwala.org" target="_blank" rel="noopener">Explore developmentwala.org <?= icon('external') ?></a>
          <a class="btn btn--outline-light btn--sm" href="https://developmentwala.com" target="_blank" rel="noopener">NGO recruitment, documentation &amp; capacity building — developmentwala.com <?= icon('external') ?></a>
        </div>
      </div>
    </section>
    <div class="footer-bottom">
      <span>© <?= gmdate('Y') ?> <?= e($site) ?>. Built for the global social &amp; development sector, with a focus on Asia.</span>
      <nav aria-label="Legal">
        <a href="<?= e(url('privacy-policy')) ?>">Privacy</a><a href="<?= e(url('terms')) ?>">Terms</a><a href="<?= e(url('disclaimer')) ?>">Disclaimer</a>
        <a href="<?= e(url('cookie-policy')) ?>">Cookies</a><a href="<?= e(url('refund-policy')) ?>">Refunds</a><a href="#" data-cookie-settings>Cookie settings</a>
      </nav>
    </div>
  </div>
</footer>
<?php if (setting('cookie_banner', '1') === '1'): ?>
<div class="cookie" role="dialog" aria-live="polite" aria-label="Cookie consent" data-cookie>
  <p><strong>We value your privacy.</strong> We use essential cookies to run this site and, with your consent, cookies for personalised ads and analytics. <a href="<?= e(url('cookie-policy')) ?>">Learn more</a></p>
  <div class="btns"><button class="btn btn--primary btn--sm" type="button" data-consent="all">Accept all</button><button class="btn btn--ghost btn--sm" type="button" data-consent="essential">Essential only</button></div>
</div>
<?php endif; ?>
<button class="back-top" type="button" aria-label="Back to top" data-back-top><?= icon('arrow-up') ?></button>
<script nonce="<?= $nonce ?>" src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
