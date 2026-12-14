<section class="page-head">
  <div class="container">
    <?php partial('partials/crumbs', ['crumbs' => $crumbs]); ?>
    <h1><?= e(App\Services\Seo::h1('NGOs & Development Organisations Hiring')) ?></h1>
    <p>Explore <?= number_format($total) ?> NGOs, foundations, CSR teams and social enterprises — and see who is hiring right now.</p>
    <form class="searchbar-inline" style="grid-template-columns:1fr auto" method="get" action="<?= e(url('organisations')) ?>" role="search">
      <div class="search-field"><?= icon('building') ?><label class="sr-only" for="orq">Organisation name</label><input id="orq" type="search" name="q" value="<?= e($q) ?>" placeholder="Search organisations"></div>
      <button class="btn btn--primary" type="submit">Search</button>
    </form>
  </div>
</section>
<section class="section">
  <div class="container">
    <nav class="az" aria-label="Filter by letter">
      <a href="<?= e(url('organisations')) ?>" class="<?= $letter === '' && $q === '' ? 'is-active' : '' ?>" style="width:auto;padding:0 10px">All</a>
      <?php foreach (range('A', 'Z') as $l): ?><a href="<?= e(url('organisations', ['letter' => $l])) ?>" class="<?= $letter === $l ? 'is-active' : '' ?>" rel="nofollow"><?= $l ?></a><?php endforeach; ?>
    </nav>
    <?php if ($orgs): ?>
      <div class="grid grid-3" data-reveal-stagger>
        <?php foreach ($orgs as $o): ?>
          <a class="cat-tile" href="<?= e(url('organisations/' . $o['slug'])) ?>">
            <?= org_logo($o['logo_url'], $o['name']) ?>
            <span style="min-width:0"><strong><?= e($o['name']) ?><?php if ($o['is_verified']): ?> <span style="color:var(--green)"><?= icon('check-circle') ?></span><?php endif; ?></strong>
            <small><?= (int) $o['open_jobs'] ?> open <?= (int) $o['open_jobs'] === 1 ? 'job' : 'jobs' ?><?= $o['org_type'] ? ' · ' . e($o['org_type']) : '' ?></small></span>
          </a>
        <?php endforeach; ?>
      </div>
      <?php partial('partials/pagination', ['pg' => $pg]); ?>
    <?php else: ?>
      <div class="empty"><?php include App\Core\View::file('partials/illus-empty'); ?><h3>No organisations found</h3><p class="muted">Try a different name or letter.</p></div>
    <?php endif; ?>
    <div class="side-card side-card--cta" style="margin-top:32px;display:flex;gap:16px;align-items:center;justify-content:space-between;flex-wrap:wrap">
      <div><h3 style="margin:0 0 4px">Hiring for your organisation?</h3><p style="margin:0;color:#f1ddd5" class="small">Post a job, run a featured listing or let us recruit for you.</p></div>
      <a class="btn btn--accent" href="<?= e(url('services')) ?>">Hire with us</a>
    </div>
  </div>
</section>
