<section class="page-head">
  <div class="container">
    <?php partial('partials/crumbs', ['crumbs' => $crumbs]); ?>
    <h1><?= e(App\Services\Seo::h1('Browse NGO Jobs')) ?></h1>
    <p>Every way to explore social sector and development sector jobs — by city, state, country, cause area and organisation.</p>
  </div>
</section>
<section class="section">
  <div class="container" style="display:grid;gap:40px">
    <div><h2>Jobs by type</h2><div class="link-cloud">
      <?php // Only pages with live jobs (Landings decides, the same list as the sitemap).
      foreach ($special as $l): ?><a href="<?= e(url($l['path'])) ?>"><?= e($l['label']) ?></a><?php endforeach; ?>
      <?php foreach (opportunity_types() as $tk => $t): if (!App\Services\Nav::has('opp', $tk)) continue; ?><a href="<?= e(url($t['path'])) ?>"><?= e($t['label']) ?></a><?php endforeach; ?>
    </div></div>
    <div><h2>Jobs by cause area</h2><div class="grid grid-4">
      <?php foreach (array_filter($cats, static fn ($c) => (int) $c['n'] > 0) as $c): ?><a class="cat-tile" href="<?= e(url($c['slug'] . '-jobs')) ?>"><span class="cat-tile__ico"><?= category_icon($c['icon']) ?></span><span><strong><?= e($c['name']) ?></strong><small><?= (int) $c['n'] ?> jobs</small></span></a><?php endforeach; ?>
    </div></div>
    <?php $inCities = array_values(array_filter($locs['cities'], static fn ($c) => ($c['cc'] ?? '') === 'IN')); $worldCities = array_values(array_filter($locs['cities'], static fn ($c) => ($c['cc'] ?? '') !== 'IN')); ?>
    <div><h2>Jobs in Indian cities</h2><div class="loc-cloud">
      <?php foreach ($inCities as $c): ?><a class="loc-pill" href="<?= e(url('jobs-in-' . $c['slug'])) ?>"><?= icon('pin') ?><?= e($c['name']) ?> <small><?= (int) $c['n'] ?></small></a><?php endforeach; ?>
      <?php if (!$inCities): ?><span class="muted">No city listings yet.</span><?php endif; ?>
    </div></div>
    <?php if ($locs['states']): ?><div><h2>Jobs by Indian state</h2><div class="link-cloud">
      <?php foreach ($locs['states'] as $s): ?><a href="<?= e(url('jobs-in-' . $s['slug'])) ?>">Jobs in <?= e($s['name']) ?> (<?= (int) $s['n'] ?>)</a><?php endforeach; ?>
    </div></div><?php endif; ?>
    <?php if ($worldCities): ?><div><h2>International cities</h2><div class="loc-cloud">
      <?php foreach ($worldCities as $c): ?><a class="loc-pill" href="<?= e(url('jobs-in-' . $c['slug'])) ?>"><?= icon('pin') ?><?= e($c['name']) ?> <small><?= (int) $c['n'] ?></small></a><?php endforeach; ?>
    </div></div><?php endif; ?>
    <?php usort($locs['countries'], static fn ($a, $b) => [($a['code'] ?? $a['slug']) !== 'IN' && $a['slug'] !== 'india', -$a['n']] <=> [($b['code'] ?? $b['slug']) !== 'IN' && $b['slug'] !== 'india', -$b['n']]); ?>
    <?php if ($locs['countries']): ?><div><h2>Jobs by country</h2><div class="link-cloud">
      <?php foreach ($locs['countries'] as $c): ?><a href="<?= e(url('jobs-in-' . $c['slug'])) ?>">NGO jobs in <?= e($c['name']) ?> (<?= (int) $c['n'] ?>)</a><?php endforeach; ?>
    </div></div><?php endif; ?>
    <?php if ($locs['cities']): ?><div><h2>Popular combinations</h2><div class="link-cloud">
      <?php foreach (array_slice(array_filter($cats, static fn ($c) => $c['n'] > 0), 0, 8) as $c): foreach (array_slice($locs['cities'], 0, 4) as $l): ?><a href="<?= e(url($c['slug'] . '-jobs-in-' . $l['slug'])) ?>"><?= e($c['name']) ?> jobs in <?= e($l['name']) ?></a><?php endforeach; endforeach; ?>
    </div></div><?php endif; ?>
    <?php if ($orgs): ?><div><h2>Jobs by organisation</h2><div class="link-cloud">
      <?php foreach ($orgs as $o): ?><a href="<?= e(url('organisations/' . $o['slug'])) ?>"><?= e($o['name']) ?> (<?= (int) $o['n'] ?>)</a><?php endforeach; ?>
    </div></div><?php endif; ?>
  </div>
</section>
