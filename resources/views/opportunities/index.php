<?php use App\Services\Ads; ?>
<section class="page-head">
  <div class="container">
    <?php partial('partials/crumbs', ['crumbs' => $crumbs]); ?>
    <h1><?= e(App\Services\Seo::h1($copy['h1'])) ?></h1>
    <p><?= e($copy['desc']) ?></p>
    <form class="searchbar-inline<?= $type !== 'scheme' ? ' searchbar-inline--wide' : '' ?>" method="get" action="<?= e(url($meta['path'])) ?>" role="search">
      <div class="search-field"><?= icon('search') ?><label class="sr-only" for="oq">Search</label><input id="oq" type="search" name="q" value="<?= e($q) ?>" placeholder="Search <?= e(str_replace('rfps', 'RFPs', strtolower($meta['label']))) ?> by name or provider"></div>
      <div class="search-field"><?= icon('calendar') ?><label class="sr-only" for="os">Status</label>
        <select id="os" name="status" class="select" style="border:0;box-shadow:none;padding-left:0"><option value="">All open</option><option value="closing" <?= $status === 'closing' ? 'selected' : '' ?>>Closing in 14 days</option></select></div>
      <?php if ($type === 'tender'): ?>
      <div class="search-field"><?= icon('file') ?><label class="sr-only" for="ok">Kind of notice</label>
        <select id="ok" name="kind" class="select" style="border:0;box-shadow:none;padding-left:0"><option value="">All notices</option><?php foreach (App\Services\Tenders::KINDS as $k => $l): ?><option value="<?= e($k) ?>" <?= $kind === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
      <?php endif; ?>
      <?php if ($type !== 'scheme'): ?>
      <div class="search-field"><?= icon('globe') ?><label class="sr-only" for="or">Region</label>
        <select id="or" name="region" class="select" style="border:0;box-shadow:none;padding-left:0"><option value="">All regions (Asia first)</option><?php foreach (App\Services\JobQuery::REGIONS as $k => [$l]): ?><option value="<?= e($k) ?>" <?= $region === $k ? 'selected' : '' ?>><?= e(ucfirst(preg_replace('/^the /', '', $l))) ?></option><?php endforeach; ?></select></div>
      <?php endif; ?>
      <button class="btn btn--primary" type="submit">Search</button>
    </form>
  </div>
</section>
<div class="container banner-wrap"><?= App\Services\Promotions::carousel() ?></div>
<section class="section">
  <div class="container">
    <div class="tabs">
      <?php foreach (opportunity_types() as $t => $m): if ($t === 'scheme' && $t !== $type && !App\Services\Nav::has('opp', $t)) continue; ?><a href="<?= e(url($m['path'])) ?>" class="<?= $t === $type ? 'is-active' : '' ?>"><?= e($m['label']) ?></a><?php endforeach; ?>
    </div>
    <?= Ads::slot('listing_top') ?>
    <?= App\Services\Promotions::render('inline') ?>
    <?php if ($items): ?>
      <p class="muted small"><?= number_format($total) ?> <?= e(str_replace('rfps', 'RFPs', strtolower($meta['label']))) ?> found</p>
      <div class="grid grid-3" data-reveal-stagger><?php foreach ($items as $o) { partial('opportunities/card', ['o' => $o]); } ?></div>
      <?php partial('partials/pagination', ['pg' => $pg]); ?>
      <?php if ($type === 'tender'): ?><p class="small muted" style="margin-top:18px">Tender notices come from the World Bank's public procurement notices (open data, CC BY 4.0) and from organisations that post with us. Always read the official notice and documents before you submit.</p><?php endif; ?>
    <?php else: ?>
      <div class="empty"><?php include App\Core\View::file('partials/illus-empty'); ?><h3>No <?= e(str_replace('rfps', 'RFPs', strtolower($meta['label']))) ?> listed right now</h3><p class="muted">New opportunities are added regularly. Subscribe to alerts so you never miss one.</p><a class="btn btn--primary" href="<?= e(url('job-alerts')) ?>"><?= icon('bell') ?> Get alerts</a></div>
    <?php endif; ?>
  </div>
</section>
<?php if ($type === 'tender'): ?>
<section class="section section--white">
  <div class="container">
    <div class="sec-head">
      <div><span class="kicker">For individual consultants</span><h2>Consultancy assignments</h2><p>Short-term and fixed-term consultancies posted as jobs by NGOs, UN agencies and foundations.</p></div>
      <a class="link-arrow" href="<?= e(url('contract-ngo-jobs')) ?>">All consultancies <?= icon('arrow-right') ?></a>
    </div>
    <?php if ($consult): ?><div class="list-jobs"><?php foreach ($consult as $j) { partial('partials/job-card', ['job' => $j]); } ?></div><?php else: ?><p class="muted">No consultancy jobs open right now. <a href="<?= e(url('job-alerts')) ?>">Get an alert</a> when one is posted.</p><?php endif; ?>
    <div class="side-card side-card--cta" style="margin-top:28px;display:flex;gap:16px;align-items:center;justify-content:space-between;flex-wrap:wrap">
      <div><h3 style="margin:0 0 4px">Issuing an RFP, tender or EOI?</h3><p style="margin:0;color:#f1ddd5" class="small">Post it free on Development Wala. It appears here and is promoted across Development Wala's channels.</p></div>
      <a class="btn btn--accent" href="https://developmentwala.org/dashboard/employer/post" target="_blank" rel="noopener">Post an RFP free <?= icon('external') ?></a>
    </div>
  </div>
</section>
<?php endif; ?>
<?php partial('partials/newsletter', ['source' => $type]); ?>
