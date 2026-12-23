<?php use App\Services\Ads; ?>
<?php $n = count($jobs); $follow = url('job-alerts', ['keywords' => $org['name'], 'plan' => 'free']) . '#subscribe'; ?>
<section class="page-head org-hero">
  <div class="container">
    <?php partial('partials/crumbs', ['crumbs' => $crumbs]); ?>
    <div class="org-hero__card">
      <?= org_logo($org['logo_url'], $org['name'], 'org-logo--xl') ?>
      <div class="org-hero__main">
        <h1><?= e(App\Services\Seo::h1($org['name'] . ' Jobs & Careers')) ?></h1>
        <p class="org-hero__meta">
          <?php if ($org['org_type']): ?><span><?= icon('building') ?><?= e($org['org_type']) ?></span><?php endif; ?>
          <?php if ($org['city'] || $countryName): ?><span><?= icon('pin') ?><?= e(implode(', ', array_filter([$org['city'] ?: null, $countryName ?: null]))) ?></span><?php endif; ?>
          <?php if ($org['is_verified']): ?><span class="org-verified-txt"><?= icon('check-circle') ?>Verified employer</span><?php endif; ?>
          <?php if ($org['is_demo']): ?><span class="demo-tag">Sample</span><?php endif; ?>
        </p>
        <div class="org-hero__stats">
          <div><b><?= $n ?></b><span>open <?= $n === 1 ? 'job' : 'jobs' ?></span></div>
          <?php if ($places): ?><div><b><?= count($places) ?></b><span><?= count($places) === 1 ? 'location' : 'locations' ?></span></div><?php endif; ?>
          <div><b><?= number_format($everCount) ?></b><span>jobs listed so far</span></div>
          <?php if ($lastPosted): ?><div><b><?= e(time_ago($lastPosted)) ?></b><span>last posted</span></div><?php endif; ?>
        </div>
      </div>
      <div class="org-hero__actions">
        <a class="btn btn--primary" href="<?= e($follow) ?>"><?= icon('bell') ?> Follow: get new jobs</a>
        <?php if ($org['website'] && preg_match('#^https?://#i', $org['website'])): ?><a class="btn btn--ghost btn--sm" href="<?= e($org['website']) ?>" target="_blank" rel="nofollow noopener"><?= icon('globe') ?> Website</a><?php endif; ?>
        <?php if ($org['linkedin_url'] && preg_match('#^https://(www\.)?linkedin\.com/#i', $org['linkedin_url'])): ?><a class="btn btn--ghost btn--sm" href="<?= e($org['linkedin_url']) ?>" target="_blank" rel="nofollow noopener"><?= icon('linkedin') ?> LinkedIn</a><?php endif; ?>
      </div>
    </div>
  </div>
</section>
<div class="container banner-wrap"><?= App\Services\Promotions::carousel() ?></div>
<div class="container">
  <div class="detail">
    <div>
      <?php if ($org['description']): ?><div class="prose" style="margin-top:0"><h2>About <?= e($org['name']) ?></h2><p><?= nl2br(e(plain_text($org['description']))) ?></p></div><?php endif; ?>
      <h2 style="font-size:1.3rem;margin-top:28px">Current openings at <?= e($org['name']) ?></h2>
      <?php if ($jobs): ?>
        <div class="list-jobs"><?php foreach ($jobs as $j) { partial('partials/job-card', ['job' => $j]); } ?></div>
      <?php else: ?>
        <div class="empty"><h3>No open positions right now</h3><p class="muted">Set up an alert and we'll email you when <?= e($org['name']) ?> posts a new role.</p><a class="btn btn--primary" href="<?= e($follow) ?>"><?= icon('bell') ?> Follow <?= e(str_limit($org['name'], 30)) ?></a></div>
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
      <div class="side-card org-facts"><h3>About this organisation</h3><dl>
        <?php if ($org['org_type']): ?><dt>Type</dt><dd><?= e($org['org_type']) ?></dd><?php endif; ?>
        <?php if ($places): ?><dt>Hiring in</dt><dd><?= e(implode(', ', array_slice($places, 0, 5))) ?><?= count($places) > 5 ? ' and more' : '' ?></dd><?php endif; ?>
        <?php if ($cats): ?><dt>Hires for</dt><dd><?= e(implode(', ', array_slice(array_column($cats, 'name'), 0, 4))) ?></dd><?php endif; ?>
        <?php if ($org['website']): ?><dt>Website</dt><dd><a href="<?= e($org['website']) ?>" target="_blank" rel="nofollow noopener"><?= e(preg_replace('#^https?://(www\.)?#', '', rtrim((string) $org['website'], '/'))) ?></a></dd><?php endif; ?>
      </dl>
        <a class="btn btn--ghost btn--block btn--sm" href="<?= e($follow) ?>"><?= icon('bell') ?> Email me new <?= e(str_limit($org['name'], 30)) ?> jobs</a></div>
      <div class="side-card"><h3 style="font-size:1rem">Work at <?= e($org['name']) ?>?</h3><p class="small muted">Connect your careers page and every new vacancy appears here automatically, free.</p><a class="btn btn--ghost btn--sm btn--block" href="<?= e(url('services')) ?>#post-a-job">Connect your careers page</a></div>
      <div class="side-card side-card--cta"><h3>Want to work at <?= e($org['name']) ?>?</h3><p class="small" style="color:#f1ddd5">Get a CV review tailored to this organisation's roles.</p><a class="btn btn--accent btn--block" href="<?= e(url('career-services')) ?>">CV review</a></div>
    </div></aside>
  </div>
</div>
