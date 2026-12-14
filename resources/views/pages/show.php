<section class="page-head">
  <div class="container">
    <?php partial('partials/crumbs', ['crumbs' => $crumbs]); ?>
    <h1><?= e($page['title']) ?></h1>
    <p class="small muted">Last updated <?= e(format_date($page['updated_at'], 'j F Y')) ?></p>
  </div>
</section>
<div class="container">
  <?php $blk = trim((string) ($page['blocks'] ?? '')) !== '' && $page['blocks'] !== '[]' ? \App\Services\Blocks::normalize((string) $page['blocks']) : []; ?>
  <?php if ($blk): ?><?= \App\Services\Blocks::web($blk) ?><?php else: ?><div class="article-body" style="padding-top:10px"><div class="prose"><?= $page['body'] ?></div></div><?php endif; ?>
</div>
<?php if ($page['slug'] === 'about'): ?>
<section class="section section--white">
  <div class="container">
    <div class="photo-band__img" style="margin-bottom:28px;aspect-ratio:21/9" data-reveal><img src="<?= e(asset('img/people/community-1400.webp')) ?>" srcset="<?= e(asset('img/people/community-800.webp')) ?> 800w, <?= e(asset('img/people/community-1400.webp')) ?> 1400w" sizes="(max-width:1200px) 100vw, 1160px" width="1400" height="933" alt="Development professional with colleagues at a community meeting" loading="lazy" decoding="async" style="object-position:50% 35%"></div>
    <div class="grid grid-3" data-reveal-stagger>
      <a class="cat-tile" href="<?= e(url('jobs')) ?>"><span class="cat-tile__ico"><?= icon('briefcase') ?></span><span><strong>Find a job</strong><small>Browse open roles</small></span></a>
      <a class="cat-tile" href="<?= e(url('services')) ?>"><span class="cat-tile__ico"><?= icon('handshake') ?></span><span><strong>Hire with us</strong><small>Recruitment &amp; advertising</small></span></a>
      <a class="cat-tile" href="<?= e(url('career-services')) ?>"><span class="cat-tile__ico"><?= icon('compass') ?></span><span><strong>Career services</strong><small>CV, SOP &amp; mentorship</small></span></a>
    </div>
    <div class="founder-strip" data-reveal>
      <img src="<?= e(asset('img/people/founder-320.webp')) ?>" width="96" height="96" alt="<?= e(founder_name()) ?>" loading="lazy" decoding="async">
      <div><span class="kicker">Founded by</span><h3><?= founder_link() ?></h3><p class="muted">Social entrepreneur and development practitioner. Founder of NGOHiring.org and Development Wala.</p></div>
      <a class="btn btn--primary" href="<?= e(url('founder')) ?>">Read his story <?= icon('arrow-right') ?></a>
    </div>
  </div>
</section>
<?php endif; ?>
