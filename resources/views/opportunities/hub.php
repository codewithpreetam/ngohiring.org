<?php $types = opportunity_types(); $icons = ['fellowship' => 'star', 'scholarship' => 'graduation', 'grant' => 'gift', 'scheme' => 'landmark', 'tender' => 'file', 'event' => 'calendar'];
$blurbs = ['event' => 'Conferences, webinars, trainings and info days for the social sector.', 'tender' => 'Tenders, RFPs and expressions of interest for consultants, firms and NGOs.', 'fellowship' => 'Paid programmes that build leaders — rural, policy, research and global fellowships.', 'scholarship' => 'Funding for UG, PG, PhD and international study.', 'grant' => 'Calls for proposals, CSR funding and donor grants for NGOs.', 'scheme' => 'Government schemes and benefits explained simply.']; ?>
<section class="page-head">
  <div class="container">
    <?php partial('partials/crumbs', ['crumbs' => $crumbs]); ?>
    <h1><?= e(App\Services\Seo::h1('Fellowships, Grants, Tenders, Events & Scholarships')) ?></h1>
    <p>Opportunities beyond jobs for changemakers, students and NGOs — with eligibility, funding and deadlines at a glance.</p>
  </div>
</section>
<section class="section">
  <div class="container">
    <div class="grid grid-4" data-reveal-stagger>
      <?php foreach ($types as $t => $m): if ($t === 'scheme' && (int) ($counts[$t] ?? 0) === 0) continue; ?>
        <a class="cat-tile" style="flex-direction:column;align-items:flex-start;padding:24px" href="<?= e(url($m['path'])) ?>">
          <span class="cat-tile__ico" style="background:var(--orange-50);color:var(--orange)"><?= icon($icons[$t]) ?></span>
          <span><strong style="font-size:1.1rem"><?= e($m['label']) ?></strong><small><?= (int) ($counts[$t] ?? 0) > 0 ? (int) $counts[$t] . ' listed' : 'Explore' ?></small></span>
          <span class="small muted"><?= e($blurbs[$t]) ?></span>
        </a>
      <?php endforeach; ?>
    </div>
    <?php if ($closing): ?>
      <div class="sec-head" style="margin-top:48px"><div><span class="kicker">Act fast</span><h2>Closing soon</h2></div></div>
      <div class="grid grid-4" data-reveal-stagger><?php foreach ($closing as $o) { partial('opportunities/card', ['o' => $o]); } ?></div>
    <?php endif; ?>
  </div>
</section>
<?php partial('partials/newsletter', ['source' => 'opportunities']); ?>
