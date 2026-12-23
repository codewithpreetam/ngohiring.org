<?php /** The signed-in job seeker's own profile as a printable CV. @var array $c @var array $catNames */ ?>
<section class="section cv-page">
  <div class="container" style="max-width:860px">
    <div class="cv-tools no-print">
      <a class="btn btn--ghost btn--sm" href="<?= e(url('account/profile')) ?>"><?= icon('arrow-left') ?> Edit profile</a>
      <button class="btn btn--primary btn--sm" type="button" data-print><?= icon('file') ?> Save as PDF / print</button>
    </div>
    <article class="acc-card cv-doc">
      <header class="cv-head">
        <h1><?= e($c['name']) ?></h1>
        <?php if ($c['headline']): ?><p class="lead" style="margin:4px 0 0"><?= e($c['headline']) ?></p><?php endif; ?>
        <p class="cv-contact">
          <span><?= e($c['email']) ?></span>
          <?php if ($c['phone']): ?><span><?= e($c['phone']) ?></span><?php endif; ?>
          <?php if ($c['city']): ?><span><?= e($c['city'] . ($c['state'] ? ', ' . $c['state'] : '')) ?></span><?php endif; ?>
          <?php if ($c['experience_years'] !== null): ?><span><?= (int) $c['experience_years'] === 0 ? 'Fresher' : (int) $c['experience_years'] . ' years experience' ?></span><?php endif; ?>
          <?php if ($c['linkedin_url']): ?><span><?= e(preg_replace('#^https://(www\.)?#', '', $c['linkedin_url'])) ?></span><?php endif; ?>
        </p>
      </header>
      <?php partial('candidates/_sections', ['c' => $c, 'catNames' => $catNames]); ?>
    </article>
  </div>
</section>
