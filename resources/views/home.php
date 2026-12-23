<?php
use App\Services\Ads;
use App\Services\AlertService;

$types = opportunity_types();
$cityN = array_column(App\Services\Nav::footer()['cities'], 'n', 'slug');
$popular = array_filter([
    ['Remote', url('remote-ngo-jobs'), App\Services\Nav::has('jobs', 'remote')],
    ['Delhi', url('jobs-in-delhi'), ($cityN['delhi'] ?? 0) + ($cityN['new-delhi'] ?? 0) > 0],
    ['Mumbai', url('jobs-in-mumbai'), ($cityN['mumbai'] ?? 0) > 0],
    ['Bengaluru', url('jobs-in-bengaluru'), ($cityN['bengaluru'] ?? 0) > 0],
    ['Public Health', url('public-health-jobs'), App\Services\Nav::has('cat', 'public-health')],
    ['M&amp;E', url('monitoring-evaluation-jobs'), App\Services\Nav::has('cat', 'monitoring-evaluation')],
    ['Fellowships', url('fellowships'), App\Services\Nav::has('opp', 'fellowship')],
    ['Internships', url('ngo-internships'), App\Services\Nav::has('jobs', 'intern')],
    ['Fresher jobs', url('fresher-ngo-jobs'), App\Services\Nav::has('jobs', 'fresher')],
], static fn ($x) => $x[2]);
foreach (array_slice(App\Services\Nav::footer()['cities'], 0, 4) as $fc) {
    if (count($popular) >= 8) break;
    if (!in_array($fc['name'], array_column($popular, 0), true)) $popular[] = [e($fc['name']), url('jobs-in-' . $fc['slug']), true];
}
$topmate = (string) setting('founder_topmate_url', 'https://topmate.io/kr_preetam_puri');
// Visitors outside India get an international view: countries, cities abroad and remote work first.
$inIndia = App\Services\Region::isIndia();
$navF = App\Services\Nav::footer();
$intlCountries = $navF['countries'] ?? [];
$asia = array_flip(App\Services\JobQuery::regionCodes('asia'));
usort($intlCountries, static fn ($a, $b) => [isset($asia[$b['code']]), (int) $b['n']] <=> [isset($asia[$a['code']]), (int) $a['n']]);
$myCountry = null;
if (!$inIndia) {
    foreach ($intlCountries as $ic) if ($ic['code'] === App\Services\Region::country()) $myCountry = $ic;
    $intlN = array_sum(array_map(static fn ($c) => (int) $c['n'], $intlCountries));
    $popular = [['Remote', url('remote-ngo-jobs'), true]];
    if ($myCountry) $popular[] = [e($myCountry['name']), url('jobs-in-' . $myCountry['slug']), true];
    $popular[] = ['Asia', url('jobs-in-asia'), true];
    if ($intlN > 0) $popular[] = ['International development', url('international-development-jobs'), true];
    foreach ($intlCountries as $ic) { if (count($popular) >= 6) break; if ($myCountry && $ic['code'] === $myCountry['code']) continue; $popular[] = [e($ic['name']), url('jobs-in-' . $ic['slug']), true]; }
    foreach ([['Public Health', 'public-health-jobs', 'public-health'], ['M&amp;E', 'monitoring-evaluation-jobs', 'monitoring-evaluation']] as [$pl, $pu, $pc]) if (App\Services\Nav::has('cat', $pc)) $popular[] = [$pl, url($pu), true];
}
?>
<section class="hero hero--home">
  <div class="container hero-grid">
    <div>
      <span class="eyebrow"><span class="dot"></span><?= $stats['jobs'] > 0 ? number_format($stats['jobs']) . ' live jobs' : 'New opportunities' ?><?= !empty($stats['week']) ? ' · <a href="' . e(url('jobs', ['posted' => 7])) . '">' . number_format($stats['week']) . ' new this week</a>' : '' ?><span class="eyebrow__more"> · updated twice daily</span></span>
      <?php $ovH1 = App\Services\Seo::h1(''); if ($ovH1 !== ''): ?><h1 class="hero-h1--long"><?= e($ovH1) ?></h1><?php else: ?><h1 class="hero-h1--long hero-h1--xl">NGO Jobs, Global Social Sector Careers &amp; International Non-Profit Opportunities <span class="hl">Worldwide<svg viewBox="0 0 200 20" preserveAspectRatio="none" aria-hidden="true"><path d="M3 15C50 5 150 3 197 11"/></svg></span></h1><?php endif; ?>
      <p class="lead">Jobs, fellowships and grants from NGOs, foundations, CSR teams and UN agencies, in one place. Every listing links to the organisation's own site.</p>
      <?php
      // One search for everything: Jobs (default), internships and every opportunity type.
      $navC = App\Services\Nav::counts();
      $sTabs = [
          'jobs' => ['Jobs', 'briefcase', url('jobs'), 'Job title, skill or organisation', 'Search jobs', (int) ($navC['jobs']['all'] ?? 0)],
          'intern' => ['Internships', 'sprout', url('jobs'), 'Internship role or organisation', 'Search internships', (int) ($navC['jobs']['intern'] ?? 0)],
      ];
      foreach (['fellowship' => 'star', 'scholarship' => 'graduation', 'grant' => 'gift', 'tender' => 'file', 'event' => 'calendar'] as $st => $si) {
          $sm = opportunity_types()[$st];
          $sTabs[$st] = [$st === 'tender' ? 'Tenders & RFPs' : ($st === 'event' ? 'Events' : $sm['label']), $si, url($sm['path']), 'Search ' . strtolower($st === 'tender' ? 'tenders, RFPs and EOIs' : $sm['label']) . ' by name or organisation', 'Search ' . strtolower($st === 'tender' ? 'tenders' : $sm['label']), (int) ($navC['opp'][$st] ?? 0)];
      }
      ?>
      <div class="search-tabs" role="tablist" aria-label="What are you looking for?" data-search-tabs>
        <?php foreach ($sTabs as $tk => [$tl, $ti, $ta, $tp, $tb, $tn]): ?>
          <a role="tab" id="st-<?= e($tk) ?>" href="<?= e($tk === 'intern' ? url('ngo-internships') : $ta) ?>" aria-selected="<?= $tk === 'jobs' ? 'true' : 'false' ?>" aria-controls="home-search" tabindex="<?= $tk === 'jobs' ? '0' : '-1' ?>"
             data-tab="<?= e($tk) ?>" data-action="<?= e($ta) ?>" data-ph="<?= e($tp) ?>" data-btn="<?= e($tb) ?>"><?= icon($ti) ?><span><?= e($tl) ?></span><?php if ($tn > 0): ?><small><?= $tn > 999 ? number_format($tn / 1000, 1) . 'k' : $tn ?></small><?php endif; ?></a>
        <?php endforeach; ?>
      </div>
      <form class="search-box search-box--tabbed" id="home-search" role="tabpanel" aria-labelledby="st-jobs" action="<?= e(url('jobs')) ?>" method="get" data-search data-tab-now="jobs">
        <div class="search-field">
          <?= icon('search') ?><label for="hq" class="sr-only" data-q-label>Job title, skill or organisation</label>
          <input id="hq" name="q" type="search" placeholder="Job title, skill or organisation" autocomplete="off" data-suggest="keyword">
          <div class="suggest" role="listbox"></div>
        </div>
        <div class="search-field" data-for="jobs intern">
          <?= icon('pin') ?><label for="hl" class="sr-only"><?= $inIndia ? 'City, state or remote' : 'City, country or remote' ?></label>
          <input id="hl" name="location" type="text" placeholder="<?= $inIndia ? 'City, state or remote' : 'City, country or remote' ?>" autocomplete="off" data-suggest="location">
          <div class="suggest" role="listbox"></div>
        </div>
        <div class="search-field" data-for="fellowship scholarship grant tender event" hidden>
          <?= icon('globe') ?><label for="hr" class="sr-only">Region</label>
          <select id="hr" name="region" class="search-select" disabled><option value="">All regions (Asia first)</option><?php foreach (App\Services\JobQuery::REGIONS as $rk => [$rl]): ?><option value="<?= e($rk) ?>"><?= e(ucfirst(preg_replace('/^the /', '', $rl))) ?></option><?php endforeach; ?></select>
        </div>
        <button class="btn btn--primary btn--lg" type="submit"><?= icon('search') ?> <span data-btn-label>Search jobs</span></button>
        <div class="search-filters">
          <input type="hidden" name="type[]" value="INTERN" data-for="intern" disabled>
          <label class="sf" data-for="jobs"><span class="sr-only">Job type</span><select name="type[]" class="sf__sel"><option value="">Any job type</option><?php foreach (App\Services\JobQuery::TYPES as $k => $l): ?><option value="<?= e($k) ?>"><?= e($l) ?></option><?php endforeach; ?></select></label>
          <label class="sf" data-for="jobs"><span class="sr-only">Experience</span><select name="exp" class="sf__sel"><option value="">Any experience</option><?php foreach (App\Services\JobQuery::EXPERIENCE as $k => [$l]): ?><option value="<?= e($k) ?>"><?= e($l) ?></option><?php endforeach; ?></select></label>
          <label class="sf" data-for="jobs intern"><span class="sr-only">Posted</span><select name="posted" class="sf__sel"><option value="">Posted any time</option><?php foreach (App\Services\JobQuery::POSTED as $k => $l): ?><option value="<?= e((string) $k) ?>"><?= e($l) ?></option><?php endforeach; ?></select></label>
          <label class="sf sf--check" data-for="jobs intern"><input type="checkbox" name="mode[]" value="remote"> <span>Remote only</span></label>
          <label class="sf" data-for="tender" hidden><span class="sr-only">Kind of notice</span><select name="kind" class="sf__sel" disabled><option value="">All notices</option><?php foreach (App\Services\Tenders::KINDS as $k => $l): ?><option value="<?= e($k) ?>"><?= e($l) ?></option><?php endforeach; ?></select></label>
          <label class="sf" data-for="fellowship scholarship grant tender" hidden><span class="sr-only">Deadline</span><select name="status" class="sf__sel" disabled><option value="">All open</option><option value="closing">Closing in 14 days</option></select></label>
          <span class="sf-note" data-for="fellowship scholarship grant tender event" hidden><?= icon('check-circle') ?> Only open opportunities, with deadlines</span>
        </div>
      </form>
      <?php if ($popular): ?><div class="popular"><span>Popular:</span><?php foreach ($popular as [$l, $h]): ?><a class="chip" href="<?= e($h) ?>"><?= $l ?></a><?php endforeach; ?></div><?php endif; ?>
    </div>
    <div class="hero-art" aria-hidden="true">
      <?php partial('partials/hero-photo', ['photo' => 'professional', 'eager' => true, 'hideSmall' => true]); ?>
      <div class="float-card float-card--a"><span class="ico" style="background:var(--green-50);color:var(--green)"><?= icon('check-circle') ?></span><span><strong>Verified sources</strong><small>Direct employer links</small></span></div>
      <div class="float-card float-card--b"><span class="ico" style="background:var(--orange-50);color:var(--orange)"><?= icon('bell') ?></span><span><strong>Free job alerts</strong><small>Weekly, by email</small></span></div>
    </div>
  </div>
  <div class="container">
    <div class="stats" data-reveal-stagger>
      <div class="stat"><b data-count="<?= (int) $stats['jobs'] ?>"><?= number_format($stats['jobs']) ?></b><span>Live jobs</span></div>
      <div class="stat"><b data-count="<?= (int) $stats['orgs'] ?>"><?= number_format($stats['orgs']) ?></b><span>Organisations hiring</span></div>
      <div class="stat"><b data-count="<?= (int) $stats['cities'] ?>"><?= number_format($stats['cities']) ?></b><span>Cities &amp; locations</span></div>
      <div class="stat"><b>2×</b><span>Daily updates</span></div>
    </div>
  </div>
</section>

<div class="container banner-wrap"><?= App\Services\Promotions::carousel() ?></div>

<?php if ($everOrgs): ?>
<section class="org-band" aria-labelledby="org-band-title">
  <div class="container">
    <p class="org-band__title" id="org-band-title">Organisations with jobs on <?= e(setting('site_name', 'NGO Hiring')) ?></p>
  </div>
  <div class="marquee marquee--band">
    <div class="marquee__track">
      <?php foreach (array_merge($everOrgs, $everOrgs) as $i => $o): ?>
        <a class="org-logo-chip" href="<?= e(url('organisations/' . $o['slug'])) ?>" <?= $i >= count($everOrgs) ? 'aria-hidden="true" tabindex="-1"' : '' ?>><?= org_logo($o['logo_url'], $o['name']) ?><span><?= e($o['name']) ?></span></a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="section">
  <div class="container">
    <div class="sec-head" data-reveal>
      <div><span class="kicker"><?= $featured ? 'Featured & latest' : 'Fresh today' ?></span><h2>Latest NGO &amp; development sector jobs</h2><p>Hand-checked listings with direct links to apply on the organisation's own website.</p></div>
      <a class="link-arrow" href="<?= e(url('jobs')) ?>">View all jobs <?= icon('arrow-right') ?></a>
    </div>
    <?php $list = $featured ?: []; foreach ($latest as $j) { if (count($list) >= 9) break; if (!in_array($j['id'], array_column($list, 'id'), true)) $list[] = $j; } ?>
    <?php if ($list): ?>
      <div class="grid grid-3" data-reveal-stagger>
        <?php foreach ($list as $job) { partial('partials/job-card', ['job' => $job]); } ?>
      </div>
    <?php else: ?>
      <div class="empty"><?php include App\Core\View::file('partials/illus-empty'); ?><h3>New jobs are on their way</h3><p class="muted">Our collectors run twice a day. Set up an alert to be the first to know.</p><a class="btn btn--primary" href="<?= e(url('job-alerts')) ?>">Get job alerts</a></div>
    <?php endif; ?>
  </div>
</section>

<div class="container"><?= Ads::slot('home_mid') ?></div>

<section class="section section--white">
  <div class="container">
    <div class="sec-head" data-reveal>
      <div><span class="kicker">Explore by cause</span><h2>Browse jobs by sector</h2><p>From public health to climate action — find roles in the cause you care about.</p></div>
      <a class="link-arrow" href="<?= e(url('browse-jobs')) ?>">All categories <?= icon('arrow-right') ?></a>
    </div>
    <div class="grid grid-4" data-reveal-stagger>
      <?php foreach (array_slice(array_filter($cats, static fn ($c) => (int) $c['n'] > 0), 0, 16) as $c): ?>
        <a class="cat-tile" href="<?= e(url($c['slug'] . '-jobs')) ?>">
          <span class="cat-tile__ico"><?= category_icon($c['icon']) ?></span>
          <span><strong><?= e($c['name']) ?></strong><small><?= (int) $c['n'] ?> open <?= (int) $c['n'] === 1 ? 'job' : 'jobs' ?></small></span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section">
  <div class="container photo-band">
    <div class="photo-band__img" data-reveal>
      <img src="<?= e(asset('img/people/community-800.webp')) ?>" srcset="<?= e(asset('img/people/community-800.webp')) ?> 800w, <?= e(asset('img/people/community-1400.webp')) ?> 1400w" sizes="(max-width:860px) 100vw, 640px" width="800" height="533" alt="Development professional with a laptop at a community meeting in a village" loading="lazy" decoding="async">
      <div class="photo-band__badge"><span class="ico"><?= icon('check-circle') ?></span><span><strong>Real roles, real impact</strong><small class="muted">Field, programme &amp; policy jobs</small></span></div>
    </div>
    <div data-reveal>
      <span class="kicker">Built for changemakers</span>
      <h2>Careers that start in communities</h2>
      <p class="muted">From district coordinators to programme directors — we bring together opportunities from NGOs, foundations, CSR teams and social enterprises so you can spend less time searching and more time doing work that matters.</p>
      <ul>
        <li><?= icon('check') ?><span>Listings checked against the employer's own careers page</span></li>
        <li><?= icon('check') ?><span>Fresh roles added twice a day, closed roles removed automatically</span></li>
        <li><?= icon('check') ?><span>CV reviews and 1:1 career guidance when you need it</span></li>
      </ul>
      <a class="btn btn--primary" href="<?= e(url('jobs')) ?>"><?= icon('search') ?> Explore jobs</a>
      <a class="btn btn--ghost" href="<?= e(url('career-services')) ?>">Career guidance</a>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="grid grid-2" style="gap:48px;align-items:start">
      <div data-reveal>
        <span class="kicker">Jobs near you</span>
        <?php if (!$inIndia): ?>
        <h2>Social sector jobs by country</h2>
        <p class="muted">NGOs, UN agencies, foundations and development organisations hiring across Asia, Africa, the Middle East, Europe and the Americas, plus remote roles you can do from anywhere.</p>
        <div class="loc-cloud" style="margin-top:14px">
          <?php foreach (App\Services\JobQuery::REGIONS as $rs => [$rl]): if (in_array($rs, ['south-asia', 'asia-pacific', 'north-america'], true)) continue; ?><a class="loc-pill loc-pill--region" href="<?= e(url('jobs-in-' . $rs)) ?>"><?= icon('globe') ?><?= e(ucfirst(preg_replace('/^the /', '', $rl))) ?></a><?php endforeach; ?>
        </div>
        <div class="loc-cloud" style="margin-top:20px">
          <a class="loc-pill" href="<?= e(url('remote-ngo-jobs')) ?>"><?= icon('home') ?>Remote<?php if (App\Services\Nav::counts()['jobs']['remote'] ?? 0): ?> <small><?= (int) App\Services\Nav::counts()['jobs']['remote'] ?></small><?php endif; ?></a>
          <?php if ($myCountry): ?><a class="loc-pill" href="<?= e(url('jobs-in-' . $myCountry['slug'])) ?>"><?= icon('flag') ?><?= e($myCountry['name']) ?> <small><?= (int) $myCountry['n'] ?></small></a><?php endif; ?>
          <?php $shown = 0; foreach ($intlCountries as $ic): if ($myCountry && $ic['code'] === $myCountry['code']) continue; if ($shown++ >= 10) break; ?>
            <a class="loc-pill" href="<?= e(url('jobs-in-' . $ic['slug'])) ?>"><?= icon('globe') ?><?= e($ic['name']) ?> <small><?= (int) $ic['n'] ?></small></a>
          <?php endforeach; ?>
          <?php foreach (array_slice($navF['intl_cities'] ?? [], 0, 6) as $c): ?>
            <a class="loc-pill" href="<?= e(url('jobs-in-' . $c['slug'])) ?>"><?= icon('pin') ?><?= e($c['name']) ?> <small><?= (int) $c['n'] ?></small></a>
          <?php endforeach; ?>
        </div>
        <?php else: ?>
        <h2>NGO jobs by location</h2>
        <p class="muted">Delhi, Mumbai, Bengaluru, rural field roles and remote work — search where you want to make an impact.</p>
        <div class="loc-cloud" style="margin-top:20px">
          <?php $shown = 0; foreach ($locs['cities'] as $c): if ($shown++ >= 14) break; ?>
            <a class="loc-pill" href="<?= e(url('jobs-in-' . $c['slug'])) ?>"><?= icon('pin') ?><?= e($c['name']) ?> <small><?= (int) $c['n'] ?></small></a>
          <?php endforeach; ?>
          <?php foreach (['Delhi', 'Mumbai', 'Bengaluru', 'Kolkata', 'Chennai', 'Hyderabad', 'Pune', 'Jaipur', 'Lucknow', 'Patna'] as $c): if ($shown >= 14) break; if (in_array(slugify($c), array_column($locs['cities'], 'slug'), true)) continue; $shown++; ?>
            <a class="loc-pill" href="<?= e(url('jobs-in-' . slugify($c))) ?>"><?= icon('pin') ?><?= e($c) ?></a>
          <?php endforeach; ?>
          <a class="loc-pill" href="<?= e(url('remote-ngo-jobs')) ?>"><?= icon('home') ?>Remote</a>
        </div>
        <?php endif; ?>
      </div>
      <div data-reveal>
        <span class="kicker">Trusted employers</span>
        <h2>Organisations hiring now</h2>
        <p class="muted">NGOs, foundations, social enterprises and international organisations.</p>
        <?php if ($orgs): ?>
        <div class="org-wrap" style="margin-top:20px">
          <div class="org-wrap__list">
            <?php foreach (array_slice($orgs, 0, 8) as $i => $o): ?>
              <a class="org-chip" href="<?= e(url('organisations/' . $o['slug'])) ?>"><?= org_logo($o['logo_url'], $o['name']) ?><span><?= e($o['name']) ?><br><small><?= (int) $o['n'] ?> open <?= (int) $o['n'] === 1 ? 'role' : 'roles' ?></small></span></a>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>
        <p style="margin-top:18px"><a class="link-arrow" href="<?= e(url('organisations')) ?>">See all organisations <?= icon('arrow-right') ?></a></p>
      </div>
    </div>
  </div>
</section>

<section class="section section--white">
  <div class="container">
    <div class="sec-head" data-reveal>
      <div><span class="kicker">Beyond jobs</span><h2>Fellowships, grants, tenders &amp; events</h2><p>Opportunities to learn, lead, fund your work and win contracts, with eligibility and deadlines at a glance.</p></div>
      <a class="link-arrow" href="<?= e(url('opportunities')) ?>">All opportunities <?= icon('arrow-right') ?></a>
    </div>
    <div class="grid grid-4" style="margin-bottom:22px" data-reveal-stagger>
      <?php $tiles = array_filter(['fellowship' => 'star', 'grant' => 'gift', 'tender' => 'file', 'event' => 'calendar', 'scholarship' => 'graduation'], static fn ($t) => App\Services\Nav::has('opp', $t), ARRAY_FILTER_USE_KEY);
      foreach (array_slice($tiles ?: ['fellowship' => 'star', 'grant' => 'gift', 'tender' => 'file', 'event' => 'calendar'], 0, 4, true) as $t => $ic): ?>
        <a class="cat-tile" href="<?= e(url($types[$t]['path'])) ?>"><span class="cat-tile__ico" style="background:var(--orange-50);color:var(--orange)"><?= icon($ic) ?></span><span><strong><?= e($types[$t]['label']) ?></strong><small>Explore <?= e(strtolower($types[$t]['label'])) ?></small></span></a>
      <?php endforeach; ?>
    </div>
    <?php if ($opps): ?>
      <div class="grid grid-3" data-reveal-stagger>
        <?php foreach ($opps as $o) { partial('opportunities/card', ['o' => $o]); } ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<section class="section" id="career">
  <div class="container">
    <div class="panel-maroon" data-reveal>
      <div class="grid grid-2" style="gap:40px;align-items:center;position:relative">
        <div>
          <span class="kicker">Career services</span>
          <h2>Get expert help to land your next impact role</h2>
          <p>CV reviews, SOP guidance for fellowships and higher studies, interview preparation and 1:1 mentorship from development sector practitioners.</p>
          <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:20px">
            <a class="btn btn--accent btn--lg" href="<?= e($topmate) ?>" target="_blank" rel="noopener"><?= icon('calendar') ?> Book a 1:1 call</a>
            <a class="btn btn--outline-light btn--lg" href="<?= e(url('career-services')) ?>">Explore services</a>
          </div>
          <div class="mentor-by"><img src="<?= e(asset('img/people/founder-320.webp')) ?>" width="52" height="52" alt="" loading="lazy" decoding="async"><span>Sessions with <strong><?= founder_link() ?></strong><small>Founder, Development Wala &amp; NGO Hiring</small></span></div>
        </div>
        <div class="grid" style="gap:10px">
          <div class="svc"><?= icon('file') ?><div><strong>CV &amp; LinkedIn review</strong><span>Line-by-line feedback tailored to NGO and CSR roles.</span></div></div>
          <div class="svc"><?= icon('pen') ?><div><strong>SOP &amp; essay guidance</strong><span>For fellowships, scholarships and master's applications.</span></div></div>
          <div class="svc"><?= icon('compass') ?><div><strong>Mentorship &amp; career guidance</strong><span>Plan your path into programmes, research, CSR or policy.</span></div></div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="section rec-sec" id="recruitment-services">
  <div class="container">
    <div class="rec" data-reveal>
      <div class="rec__copy">
        <span class="kicker">For NGOs, foundations &amp; CSR teams</span>
        <h2>Recruitment services that understand impact work</h2>
        <p>From a single field officer to a state lead or CEO, we find, screen and shortlist people who fit your mission, your geography and your budget. Every engagement starts with a short call about the role.</p>
        <ol class="rec__steps">
          <li><b>1</b><span><strong>Brief</strong>Role, location and budget</span></li>
          <li><b>2</b><span><strong>Search</strong>Sourcing and screening</span></li>
          <li><b>3</b><span><strong>Shortlist</strong>Only people worth meeting</span></li>
          <li><b>4</b><span><strong>Offer</strong>Interviews, references and onboarding</span></li>
        </ol>
        <div class="rec__ctas">
          <a class="btn btn--primary btn--lg" href="<?= e(url('services')) ?>"><?= icon('handshake') ?> Explore recruitment services</a>
          <a class="btn btn--ghost btn--lg" href="https://developmentwala.com/services/" target="_blank" rel="noopener"><?= icon('external') ?> Development Wala services</a>
        </div>
        <p class="rec__note">Need to fill a role quickly? <a href="<?= e(url('advertise')) ?>">Post or feature a job</a>.</p>
      </div>
      <div class="rec__grid" data-reveal-stagger>
        <a class="rec-card" href="<?= e(url('services')) ?>"><span class="rec-card__ico"><?= icon('handshake') ?></span><strong>End-to-end recruitment</strong><small>Job description to signed offer</small></a>
        <a class="rec-card" href="<?= e(url('services')) ?>"><span class="rec-card__ico"><?= icon('target') ?></span><strong>Leadership search</strong><small>Programme heads, directors, CSR heads</small></a>
        <a class="rec-card" href="<?= e(url('services')) ?>"><span class="rec-card__ico"><?= icon('users') ?></span><strong>Field &amp; volume hiring</strong><small>District and block teams, in batches</small></a>
        <a class="rec-card" href="<?= e(url('services')) ?>"><span class="rec-card__ico"><?= icon('briefcase') ?></span><strong>Consultants &amp; experts</strong><small>Evaluators, researchers, trainers</small></a>
        <a class="rec-card" href="https://developmentwala.com/capacity-building/" target="_blank" rel="noopener"><span class="rec-card__ico"><?= icon('file') ?></span><strong>HR &amp; capacity building</strong><small>JDs, HR policies, panel training ↗</small></a>
        <a class="rec-card" href="https://developmentwala.com/research-monitoring-evaluation-documentation/" target="_blank" rel="noopener"><span class="rec-card__ico"><?= icon('chart') ?></span><strong>Research, M&amp;E &amp; documentation</strong><small>With Development Wala ↗</small></a>
      </div>
    </div>
  </div>
</section>

<?php partial('partials/dw-reach', ['compact' => true]); ?>

<section class="section" id="for-employers">
  <div class="container">
    <div class="sec-head" data-reveal><div><span class="kicker">For employers</span><h2>List your jobs on <?= e(setting('site_name', 'NGO Hiring')) ?>, free</h2><p>Connect your careers page once, or post on Development Wala if you don’t have one.</p></div></div>
    <?php partial('partials/employer-connect', ['fid' => 'home-cp']); ?>
  </div>
</section>

<section class="section section--white">
  <div class="container">
    <div class="sec-head" data-reveal>
      <div><span class="kicker">Never miss a deadline</span><h2>Personalised opportunity alerts</h2><p>Choose your causes, locations and how often you want to hear from us. <?= App\Services\Region::isIndia() ? 'Simple Indian pricing.' : e(price_note()) ?></p></div>
    </div>
    <div class="grid grid-3" data-reveal-stagger>
      <div class="price-card">
        <h3>Free alert</h3>
        <div class="price">Free <small>/ always</small></div>
        <ul class="ticks"><li><?= icon('check') ?>Weekly email of new matches</li><li><?= icon('check') ?>Filter by position, cause, city &amp; experience</li><li><?= icon('check') ?>Stop any time with one click</li></ul>
        <a class="btn btn--primary btn--block" href="<?= e(url('job-alerts')) ?>?plan=free#subscribe">Start free alert</a>
      </div>
      <div class="price-card">
        <h3>Weekly Pass</h3>
        <?php [$pd, $pn] = App\Services\Pricing::display('alerts_weekly'); ?>
        <div class="price"><?= e($pd) ?> <small>/ 7 days</small></div>
        <?php if ($pn): ?><p class="small muted price-hint"><?= e($pn) ?></p><?php endif; ?>
        <ul class="ticks"><li><?= icon('check') ?>Daily emails, not just weekly</li><li><?= icon('check') ?>Filter by cause, city &amp; experience</li><li><?= icon('check') ?>Jobs, internships &amp; fellowships</li></ul>
        <a class="btn btn--ghost btn--block" href="<?= e(url('job-alerts')) ?>?plan=weekly#subscribe">Choose weekly</a>
      </div>
      <div class="price-card price-card--pop">
        <span class="tag"><?= ($sv = App\Services\Pricing::monthlySaving()) ? 'Save ' . $sv . '%' : 'Most features' ?></span>
        <h3>Monthly Pass</h3>
        <?php [$pd, $pn] = App\Services\Pricing::display('alerts_monthly'); ?>
        <div class="price"><?= e($pd) ?> <small>/ 30 days</small></div>
        <?php if ($pn): ?><p class="small muted price-hint"><?= e($pn) ?></p><?php endif; ?>
        <ul class="ticks"><li><?= icon('check') ?>Daily, weekly or monthly digest</li><li><?= icon('check') ?>All opportunity types incl. grants &amp; schemes</li><li><?= icon('check') ?>Priority alerts for closing-soon roles</li></ul>
        <a class="btn btn--primary btn--block" href="<?= e(url('job-alerts')) ?>?plan=monthly#subscribe">Choose monthly</a>
      </div>
    </div>
  </div>
</section>

<?php if ($posts): ?>
<section class="section">
  <div class="container">
    <div class="sec-head" data-reveal>
      <div><span class="kicker">Career advice</span><h2>From the blog</h2></div>
      <a class="link-arrow" href="<?= e(url('blog')) ?>">Read the blog <?= icon('arrow-right') ?></a>
    </div>
    <div class="grid grid-3" data-reveal-stagger>
      <?php foreach ($posts as $p) { partial('posts/card', ['p' => $p]); } ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($spotlight): ?>
<section class="section section--white">
  <div class="container">
    <div class="sec-head" data-reveal>
      <div><span class="kicker">Candidate Spotlight</span><h2>Talent open to work</h2><p>Job seekers ready for NGO, CSR and development roles. Sign in free to view CVs and contact them.</p></div>
      <a class="link-arrow" href="<?= e(url('candidates')) ?>">View all candidates <?= icon('arrow-right') ?></a>
    </div>
    <div class="cand-grid"><?php foreach ($spotlight as $c) { partial('candidates/_card', ['c' => $c]); } ?></div>
    <p class="small muted" style="margin-top:14px">Looking for a job? <a href="<?= e(url('account/spotlight')) ?>">Feature your profile here</a>.</p>
  </div>
</section>
<?php endif; ?>

<?php partial('partials/newsletter', ['source' => 'home']); ?>

<?php partial('partials/wa-channel'); ?>

<section class="section">
  <div class="container" style="max-width:900px">
    <div class="center" data-reveal><span class="kicker">FAQ</span><h2>NGO &amp; development jobs: common questions</h2></div>
    <div style="margin-top:24px"><?php partial('partials/faq', ['faq' => $faq]); ?></div>
  </div>
</section>
