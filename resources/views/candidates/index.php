<section class="hero" style="padding-bottom:28px">
  <div class="container">
    <?php partial('partials/crumbs', ['crumbs' => $crumbs]); ?>
    <div style="max-width:760px;margin-top:18px">
      <span class="eyebrow"><span class="dot"></span>For NGOs, CSR teams &amp; recruiters</span>
      <h1>Candidate <span class="hl">Spotlight</span></h1>
      <p class="lead">Meet job seekers ready for programme, M&amp;E, research, CSR, fundraising and field roles across Asia and worldwide. <?= $viewer ? 'Open any profile to view the CV and contact details.' : 'Sign in free to view CVs and contact candidates directly.' ?></p>
    </div>
    <form class="cand-filter" method="get" action="<?= e(url('candidates')) ?>" role="search">
      <input class="input" name="q" value="<?= e($f['q']) ?>" placeholder="Role, skill or name" aria-label="Role, skill or name">
      <select class="select" name="category" aria-label="Cause area"><option value="">All cause areas</option><?php foreach ($cats as $ct): ?><option value="<?= e($ct['slug']) ?>" <?= $f['category'] === $ct['slug'] ? 'selected' : '' ?>><?= e($ct['name']) ?></option><?php endforeach; ?></select>
      <input class="input" name="city" value="<?= e($f['city']) ?>" placeholder="City" aria-label="City">
      <button class="btn btn--primary" type="submit"><?= icon('search') ?> Search</button>
    </form>
  </div>
</section>
<section class="section">
  <div class="container">
    <?php if (!$people): ?>
      <div class="empty"><?= icon('users') ?><p><?= ($f['q'] || $f['category'] || $f['city']) ? 'No spotlighted candidates match those filters yet.' : 'Spotlighted candidates will appear here soon.' ?></p>
        <a class="btn btn--primary btn--sm" href="<?= e(url('account/spotlight')) ?>">Get your profile spotlighted</a></div>
    <?php else: ?>
      <p class="muted small"><?= (int) $total ?> spotlighted <?= $total === 1 ? 'candidate' : 'candidates' ?></p>
      <div class="cand-grid"><?php foreach ($people as $c) { partial('candidates/_card', ['c' => $c]); } ?></div>
      <?php if ($pages > 1): ?><nav class="pagination" aria-label="Pagination"><?php for ($i = 1; $i <= $pages; $i++): ?><a href="<?= e(url('candidates', $f + ['page' => $i > 1 ? $i : null])) ?>" class="<?= $i === $page ? 'is-current' : '' ?>"><?= $i ?></a><?php endfor; ?></nav><?php endif; ?>
    <?php endif; ?>
    <div class="panel-maroon spot-cta">
      <div><span class="kicker">Job seekers</span><h2>Want recruiters to find you?</h2><p>Feature your profile here and on our homepage for <?= (int) App\Services\CandidateService::spotlightDays() ?> days for just <?= e(App\Services\CandidateService::spotlightPriceText()) ?>.</p></div>
      <a class="btn btn--light btn--lg" href="<?= e(url('account/spotlight')) ?>"><?= icon('star') ?> Get spotlighted</a>
    </div>
  </div>
</section>
