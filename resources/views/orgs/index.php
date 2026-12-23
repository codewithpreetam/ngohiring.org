<section class="page-head">
  <div class="container">
    <?php partial('partials/crumbs', ['crumbs' => $crumbs]); ?>
    <h1><?= e(App\Services\Seo::h1('NGOs & Development Organisations Hiring')) ?></h1>
    <p><?= number_format($hiringCount) ?> NGOs, foundations, CSR teams and social enterprises are hiring right now. See their open roles and follow the ones you like.</p>
    <form class="searchbar-inline" style="grid-template-columns:1fr auto" method="get" action="<?= e(url('organisations')) ?>" role="search">
      <div class="search-field"><?= icon('building') ?><label class="sr-only" for="orq">Organisation name</label><input id="orq" type="search" name="q" value="<?= e($q) ?>" placeholder="Search organisations"></div>
      <button class="btn btn--primary" type="submit">Search</button>
    </form>
  </div>
</section>
<div class="container banner-wrap"><?= App\Services\Promotions::carousel() ?></div>
<section class="section">
  <div class="container">
    <div class="org-tabs" role="tablist" aria-label="Which organisations">
      <a role="tab" href="<?= e(url('organisations', array_filter(['q' => $q, 'letter' => $letter]))) ?>" aria-selected="<?= $all ? 'false' : 'true' ?>" class="<?= $all ? '' : 'is-active' ?>"><span class="org-tabs__dot"></span> Hiring now <b><?= number_format($hiringCount) ?></b></a>
      <a role="tab" href="<?= e(url('organisations', array_filter(['q' => $q, 'letter' => $letter, 'show' => 'all']))) ?>" aria-selected="<?= $all ? 'true' : 'false' ?>" class="<?= $all ? 'is-active' : '' ?>" rel="nofollow">All organisations <b><?= number_format($allCount) ?></b></a>
    </div>
    <nav class="az" aria-label="Filter by letter">
      <a href="<?= e(url('organisations', $all ? ['show' => 'all'] : [])) ?>" class="<?= $letter === '' && $q === '' ? 'is-active' : '' ?>" style="width:auto;padding:0 10px">All</a>
      <?php foreach (range('A', 'Z') as $l): ?><a href="<?= e(url('organisations', array_filter(['letter' => $l, 'show' => $all ? 'all' : null]))) ?>" class="<?= $letter === $l ? 'is-active' : '' ?>" rel="nofollow"><?= $l ?></a><?php endforeach; ?>
    </nav>
    <h2 class="sr-only"><?= $all ? 'All organisations' : 'Organisations hiring now' ?></h2>
    <?php if ($orgs): ?>
      <div class="org-grid" data-reveal-stagger>
        <?php foreach ($orgs as $o): $titles = array_filter(explode('||', (string) $o['latest_titles'])); $n = (int) $o['open_jobs']; ?>
          <article class="org-card">
            <a class="org-card__link" href="<?= e(url('organisations/' . $o['slug'])) ?>" aria-label="<?= e($o['name']) ?>: <?= $n ?> open <?= $n === 1 ? 'job' : 'jobs' ?>"></a>
            <div class="org-card__top">
              <?= org_logo($o['logo_url'], $o['name'], 'org-logo--md') ?>
              <div style="min-width:0">
                <h3><?= e($o['name']) ?><?php if ($o['is_verified']): ?> <span class="org-verified" title="Verified employer"><?= icon('check-circle') ?><span class="sr-only">Verified employer</span></span><?php endif; ?></h3>
                <p class="org-card__meta"><?= e(implode(' · ', array_filter([$o['org_type'] ?: null, $o['city'] ?: null]))) ?: '&nbsp;' ?></p>
              </div>
            </div>
            <?php if ($titles): ?><ul class="org-card__roles"><?php foreach ($titles as $t): ?><li><?= e(str_limit($t, 60)) ?></li><?php endforeach; ?></ul><?php endif; ?>
            <div class="org-card__foot">
              <?php if ($n): ?><span class="org-hiring"><span class="org-tabs__dot"></span><?= $n ?> open <?= $n === 1 ? 'job' : 'jobs' ?></span><?php else: ?><span class="muted small">No open jobs right now</span><?php endif; ?>
              <?php if ($o['last_posted']): ?><span class="muted small">Last posted <?= e(time_ago($o['last_posted'])) ?></span><?php endif; ?>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
      <?php partial('partials/pagination', ['pg' => $pg]); ?>
    <?php else: ?>
      <div class="empty"><?php include App\Core\View::file('partials/illus-empty'); ?><h3>No organisations found</h3><p class="muted">Try a different name or letter.</p></div>
    <?php endif; ?>
    <div class="side-card side-card--cta" style="margin-top:32px;display:flex;gap:16px;align-items:center;justify-content:space-between;flex-wrap:wrap">
      <div><h3 style="margin:0 0 4px">Is your organisation missing?</h3><p style="margin:0;color:#f1ddd5" class="small">Connect your careers page or post on Development Wala. Listing is free.</p></div>
      <a class="btn btn--accent" href="<?= e(url('services')) ?>#post-a-job">List your jobs free</a>
    </div>
  </div>
</section>
