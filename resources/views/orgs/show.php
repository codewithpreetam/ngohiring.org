<?php use App\Services\Ads; ?>
<section class="page-head">
  <div class="container">
    <?php partial('partials/crumbs', ['crumbs' => $crumbs]); ?>
    <div style="display:flex;gap:18px;align-items:center;margin-top:14px;flex-wrap:wrap">
      <?= org_logo($org['logo_url'], $org['name'], 'org-logo--lg') ?>
      <div>
        <h1 style="margin:0"><?= e(App\Services\Seo::h1($org['name'] . ' Jobs & Careers')) ?></h1>
        <p class="muted" style="margin:4px 0 0"><?= $org['org_type'] ? e($org['org_type']) . ' · ' : '' ?><?= count($jobs) ?> open position<?= count($jobs) === 1 ? '' : 's' ?><?php if ($org['is_verified']): ?> · <span style="color:var(--green);font-weight:700"><?= icon('check-circle') ?> Verified employer</span><?php endif; ?><?php if ($org['is_demo']): ?> <span class="demo-tag">Sample</span><?php endif; ?></p>
      </div>
      <div style="margin-left:auto;display:flex;gap:8px;flex-wrap:wrap">
        <?php if ($org['website'] && preg_match('#^https?://#i', $org['website'])): ?><a class="btn btn--ghost btn--sm" href="<?= e($org['website']) ?>" target="_blank" rel="nofollow noopener"><?= icon('globe') ?> Website</a><?php endif; ?>
        <?php if ($org['linkedin_url'] && preg_match('#^https://(www\.)?linkedin\.com/#i', $org['linkedin_url'])): ?><a class="btn btn--ghost btn--sm" href="<?= e($org['linkedin_url']) ?>" target="_blank" rel="nofollow noopener"><?= icon('linkedin') ?> LinkedIn</a><?php endif; ?>
      </div>
    </div>
  </div>
</section>
<div class="container">
  <div class="detail">
    <div>
      <?php if ($org['description']): ?><div class="prose" style="margin-top:0"><h2>About <?= e($org['name']) ?></h2><p><?= nl2br(e(plain_text($org['description']))) ?></p></div><?php endif; ?>
      <h2 style="font-size:1.3rem;margin-top:28px">Current openings at <?= e($org['name']) ?></h2>
      <?php if ($jobs): ?>
        <div class="list-jobs"><?php foreach ($jobs as $j) { partial('partials/job-card', ['job' => $j]); } ?></div>
      <?php else: ?>
        <div class="empty"><h3>No open positions right now</h3><p class="muted">Set up an alert and we'll email you when <?= e($org['name']) ?> posts a new role.</p><a class="btn btn--primary" href="<?= e(url('job-alerts')) ?>"><?= icon('bell') ?> Create job alert</a></div>
      <?php endif; ?>
      <?php if (!empty($cats)): ?>
        <div class="related-links" style="margin-top:24px"><div><h3><?= e($org['name']) ?> hires for</h3><div class="link-cloud">
          <?php foreach ($cats as $c): ?><a href="<?= e(url($c['slug'] . '-jobs')) ?>"><?= e($c['name']) ?> jobs</a><?php endforeach; ?>
        </div></div></div>
      <?php endif; ?>
      <?php if ($opps): ?>
        <h2 style="font-size:1.3rem;margin-top:32px">Fellowships &amp; opportunities</h2>
        <div class="grid grid-2"><?php foreach ($opps as $o) { partial('opportunities/card', ['o' => $o]); } ?></div>
      <?php endif; ?>
      <?php if ($past): ?>
        <h2 style="font-size:1.1rem;margin-top:32px">Past roles</h2>
        <ul class="small muted"><?php foreach ($past as $p): ?><li><a href="<?= e(job_url($p)) ?>"><?= e($p['title']) ?></a> — <?= e(format_date($p['date_posted'], 'M Y')) ?></li><?php endforeach; ?></ul>
      <?php endif; ?>
    </div>
    <aside><div class="side-sticky">
      <?= Ads::slot('sidebar') ?>
      <div class="side-card side-card--cta"><h3>Want to work at <?= e($org['name']) ?>?</h3><p class="small" style="color:#f1ddd5">Get a CV review tailored to this organisation's roles.</p><a class="btn btn--accent btn--block" href="<?= e(url('career-services')) ?>">CV review</a></div>
    </div></aside>
  </div>
</div>
