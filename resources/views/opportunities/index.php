<?php use App\Services\Ads; ?>
<section class="page-head">
  <div class="container">
    <?php partial('partials/crumbs', ['crumbs' => $crumbs]); ?>
    <h1><?= e(App\Services\Seo::h1($copy['h1'])) ?></h1>
    <p><?= e($copy['desc']) ?></p>
    <form class="searchbar-inline" method="get" action="<?= e(url($meta['path'])) ?>" role="search">
      <div class="search-field"><?= icon('search') ?><label class="sr-only" for="oq">Search</label><input id="oq" type="search" name="q" value="<?= e($q) ?>" placeholder="Search <?= e(strtolower($meta['label'])) ?> by name or provider"></div>
      <div class="search-field"><?= icon('calendar') ?><label class="sr-only" for="os">Status</label>
        <select id="os" name="status" class="select" style="border:0;box-shadow:none;padding-left:0"><option value="">All open</option><option value="closing" <?= $status === 'closing' ? 'selected' : '' ?>>Closing in 14 days</option></select></div>
      <button class="btn btn--primary" type="submit">Search</button>
    </form>
  </div>
</section>
<div class="container banner-wrap"><?= App\Services\Promotions::carousel() ?></div>
<section class="section">
  <div class="container">
    <div class="tabs">
      <?php foreach (opportunity_types() as $t => $m): ?><a href="<?= e(url($m['path'])) ?>" class="<?= $t === $type ? 'is-active' : '' ?>"><?= e($m['label']) ?></a><?php endforeach; ?>
    </div>
    <?= Ads::slot('listing_top') ?>
    <?= App\Services\Promotions::render('inline') ?>
    <?php if ($items): ?>
      <p class="muted small"><?= number_format($total) ?> <?= e(strtolower($meta['label'])) ?> found</p>
      <div class="grid grid-3" data-reveal-stagger><?php foreach ($items as $o) { partial('opportunities/card', ['o' => $o]); } ?></div>
      <?php partial('partials/pagination', ['pg' => $pg]); ?>
    <?php else: ?>
      <div class="empty"><?php include App\Core\View::file('partials/illus-empty'); ?><h3>No <?= e(strtolower($meta['label'])) ?> listed right now</h3><p class="muted">New opportunities are added regularly. Subscribe to alerts so you never miss one.</p><a class="btn btn--primary" href="<?= e(url('job-alerts')) ?>"><?= icon('bell') ?> Get alerts</a></div>
    <?php endif; ?>
  </div>
</section>
<?php partial('partials/newsletter', ['source' => $type]); ?>
