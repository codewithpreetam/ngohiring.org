<?php
use App\Services\Ads;
use App\Services\JobQuery;

/** @var array $f @var array $facets @var array $jobs @var App\Core\Paginator $pg */
$get = $_GET;
unset($get['page']);
$base = $form_action;
$without = static function (string $key, ?string $value = null) use ($get, $base): string {
    $g = $get;
    if ($value === null || !is_array($g[$key] ?? null)) {
        unset($g[$key]);
    } else {
        $g[$key] = array_values(array_filter($g[$key], static fn ($v) => $v !== $value));
    }
    $qs = http_build_query($g);
    return $base . ($qs ? '?' . $qs : '');
};
$checked = static fn (string $k, string $v): bool => in_array($v, (array) ($get[$k] ?? []), true);
$chips = [];
if ($f['q'] !== '' && isset($get['q'])) $chips[] = ['"' . $f['q'] . '"', $without('q')];
if (isset($get['location']) && $get['location'] !== '') $chips[] = [$get['location'], $without('location')];
foreach ((array) ($get['category'] ?? []) as $c) { $n = array_column($categories, 'name', 'slug')[$c] ?? $c; $chips[] = [$n, $without('category', $c)]; }
foreach ((array) ($get['type'] ?? []) as $t) if (isset(JobQuery::TYPES[$t])) $chips[] = [JobQuery::TYPES[$t], $without('type', $t)];
foreach ((array) ($get['mode'] ?? []) as $m) if (isset(JobQuery::MODES[$m])) $chips[] = [JobQuery::MODES[$m], $without('mode', $m)];
if (!empty($get['exp']) && isset(JobQuery::EXPERIENCE[$get['exp']])) $chips[] = [JobQuery::EXPERIENCE[$get['exp']][0], $without('exp')];
if (!empty($get['posted']) && isset(JobQuery::POSTED[$get['posted']])) $chips[] = [JobQuery::POSTED[$get['posted']], $without('posted')];
if (!empty($get['salary'])) $chips[] = ['₹' . (float) $get['salary'] . 'L+', $without('salary')];
if (!empty($get['salary_usd'])) $chips[] = ['$' . (float) $get['salary_usd'] . 'k+', $without('salary_usd')];
if (!empty($get['region'])) $chips[] = [$get['region'], $without('region')];
if (!empty($get['org'])) { $on = array_column($facets['org'], 'name', 'k')[$f['org']] ?? $get['org']; $chips[] = [$on, $without('org')]; }
$every = max(3, (int) setting('ads_infeed_every', 6));
$facetN = static fn (array $rows, string $key): array => array_column($rows, 'n', $key);
$catN = $facetN($facets['category'], 'slug');
$typeN = $facetN($facets['type'], 'k');
$modeN = $facetN($facets['mode'], 'k');
$catPreset = $landing['cat'] ?? null;
?>
<section class="page-head">
  <div class="container">
    <?php partial('partials/crumbs', ['crumbs' => $crumbs]); ?>
    <h1><?= e(App\Services\Seo::h1($h1)) ?></h1>
    <p><?= $total > 0 ? '<b>' . number_format($total) . '</b> open ' . ($total === 1 ? 'vacancy' : 'vacancies') . ' · updated ' . e(format_date(now_utc(), 'j M Y')) : 'New vacancies are added twice a day.' ?></p>
    <form class="searchbar-inline" action="<?= e(url('jobs')) ?>" method="get" role="search">
      <div class="search-field"><?= icon('search') ?><label class="sr-only" for="lq">Keyword</label><input id="lq" type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Job title, skill or organisation" autocomplete="off" data-suggest="keyword"><div class="suggest" role="listbox"></div></div>
      <div class="search-field"><?= icon('pin') ?><label class="sr-only" for="ll">Location</label><input id="ll" type="text" name="location" value="<?= e(isset($get['location']) ? (string) $get['location'] : ($landing['loc_label'] ?? '')) ?>" placeholder="<?= App\Services\Region::isIndia() ? 'City, state or remote' : 'City, country or remote' ?>" autocomplete="off" data-suggest="location"><div class="suggest" role="listbox"></div></div>
      <button class="btn btn--primary" type="submit"><?= icon('search') ?> Search</button>
    </form>
  </div>
</section>

<div class="container banner-wrap"><?= App\Services\Promotions::carousel() ?></div>
<div class="container">
  <div class="listing">
    <aside class="filters" id="filters" aria-label="Filter jobs" data-filters>
      <form method="get" action="<?= e($form_action) ?>" data-filter-form>
        <?php if ($f['q'] !== '' && isset($get['q'])): ?><input type="hidden" name="q" value="<?= e($f['q']) ?>"><?php endif; ?>
        <?php if (isset($get['location']) && $get['location'] !== ''): ?><input type="hidden" name="location" value="<?= e((string) $get['location']) ?>"><?php endif; ?>
        <?php if (!empty($get['sort'])): ?><input type="hidden" name="sort" value="<?= e((string) $get['sort']) ?>"><?php endif; ?>
        <div class="filters__head">
          <h2><?= icon('filter') ?> Filters</h2>
          <span style="display:flex;gap:8px;align-items:center">
            <?php if ($chips): ?><a class="small" href="<?= e($form_action) ?>">Clear all</a><?php endif; ?>
            <button type="button" class="icon-btn filter-toggle" data-filters-close aria-label="Close filters"><?= icon('x') ?></button>
          </span>
        </div>

        <?php if (!$catPreset): ?>
        <details class="fgroup" open>
          <summary>Cause / function <?= icon('chevron-down') ?></summary>
          <div class="fopts">
            <?php foreach ($categories as $c): $n = $catN[$c['slug']] ?? 0; if (!$n && !$checked('category', $c['slug'])) continue; ?>
              <label class="fopt"><input type="checkbox" name="category[]" value="<?= e($c['slug']) ?>" <?= $checked('category', $c['slug']) ? 'checked' : '' ?>> <?= e($c['name']) ?> <span class="n"><?= (int) $n ?></span></label>
            <?php endforeach; ?>
            <?php if (!$catN): ?><span class="small muted">No categories for this search.</span><?php endif; ?>
          </div>
        </details>
        <?php endif; ?>

        <details class="fgroup" open>
          <summary>Work mode <?= icon('chevron-down') ?></summary>
          <div class="fopts">
            <?php foreach (JobQuery::MODES as $k => $l): ?>
              <label class="fopt"><input type="checkbox" name="mode[]" value="<?= e($k) ?>" <?= $checked('mode', $k) ? 'checked' : '' ?>> <?= e($l) ?> <span class="n"><?= (int) ($modeN[$k] ?? 0) ?></span></label>
            <?php endforeach; ?>
          </div>
        </details>

        <details class="fgroup" open>
          <summary>Job type <?= icon('chevron-down') ?></summary>
          <div class="fopts">
            <?php foreach (JobQuery::TYPES as $k => $l): ?>
              <label class="fopt"><input type="checkbox" name="type[]" value="<?= e($k) ?>" <?= $checked('type', $k) ? 'checked' : '' ?>> <?= e($l) ?> <span class="n"><?= (int) ($typeN[$k] ?? 0) ?></span></label>
            <?php endforeach; ?>
          </div>
        </details>

        <details class="fgroup" open>
          <summary>Experience <?= icon('chevron-down') ?></summary>
          <div class="fopts">
            <label class="fopt"><input type="radio" name="exp" value="" <?= empty($get['exp']) ? 'checked' : '' ?>> Any</label>
            <?php foreach (JobQuery::EXPERIENCE as $k => [$l]): ?>
              <label class="fopt"><input type="radio" name="exp" value="<?= e($k) ?>" <?= ($get['exp'] ?? '') === $k ? 'checked' : '' ?>> <?= e($l) ?></label>
            <?php endforeach; ?>
          </div>
        </details>

        <details class="fgroup" <?= !empty($get['posted']) ? 'open' : '' ?>>
          <summary>Date posted <?= icon('chevron-down') ?></summary>
          <div class="fopts">
            <label class="fopt"><input type="radio" name="posted" value="" <?= empty($get['posted']) ? 'checked' : '' ?>> Any time</label>
            <?php foreach (JobQuery::POSTED as $k => $l): ?>
              <label class="fopt"><input type="radio" name="posted" value="<?= e((string) $k) ?>" <?= (string) ($get['posted'] ?? '') === (string) $k ? 'checked' : '' ?>> <?= e($l) ?></label>
            <?php endforeach; ?>
          </div>
        </details>

        <?php if (App\Services\Region::isIndia()): ?>
        <details class="fgroup" <?= !empty($get['salary']) ? 'open' : '' ?>>
          <summary>Salary (₹ per year) <?= icon('chevron-down') ?></summary>
          <div class="fopts">
            <label class="fopt"><input type="radio" name="salary" value="" <?= empty($get['salary']) ? 'checked' : '' ?>> Any / not disclosed</label>
            <?php foreach ([3, 5, 8, 12, 20] as $l): ?>
              <label class="fopt"><input type="radio" name="salary" value="<?= $l ?>" <?= (string) ($get['salary'] ?? '') === (string) $l ? 'checked' : '' ?>> ₹<?= $l ?> lakh+</label>
            <?php endforeach; ?>
          </div>
        </details>
        <?php else: ?>
        <details class="fgroup" <?= !empty($get['salary_usd']) ? 'open' : '' ?>>
          <summary>Salary (US$ per year) <?= icon('chevron-down') ?></summary>
          <div class="fopts">
            <label class="fopt"><input type="radio" name="salary_usd" value="" <?= empty($get['salary_usd']) ? 'checked' : '' ?>> Any / not disclosed</label>
            <?php foreach ([5, 10, 20, 40, 75, 100] as $l): ?>
              <label class="fopt"><input type="radio" name="salary_usd" value="<?= $l ?>" <?= (string) ($get['salary_usd'] ?? '') === (string) $l ? 'checked' : '' ?>> $<?= $l ?>k+</label>
            <?php endforeach; ?>
            <p class="small muted" style="margin:6px 0 0">Salaries in other currencies are compared at approximate exchange rates.</p>
          </div>
        </details>
        <?php endif; ?>

        <?php if ($facets['region']): ?>
        <details class="fgroup" <?= !empty($get['region']) ? 'open' : '' ?>>
          <summary>Region <?= icon('chevron-down') ?></summary>
          <div class="fopts">
            <label class="fopt"><input type="radio" name="region" value="" <?= empty($get['region']) ? 'checked' : '' ?>> All regions</label>
            <?php foreach ($facets['region'] as $r): ?>
              <label class="fopt"><input type="radio" name="region" value="<?= e($r['k']) ?>" <?= ($get['region'] ?? '') === $r['k'] ? 'checked' : '' ?>> <?= e($r['k']) ?> <span class="n"><?= (int) $r['n'] ?></span></label>
            <?php endforeach; ?>
          </div>
        </details>
        <?php endif; ?>

        <?php if ($facets['org']): ?>
        <details class="fgroup" <?= !empty($get['org']) ? 'open' : '' ?>>
          <summary>Organisation <?= icon('chevron-down') ?></summary>
          <div class="fopts">
            <label class="fopt"><input type="radio" name="org" value="" <?= empty($get['org']) ? 'checked' : '' ?>> All organisations</label>
            <?php foreach ($facets['org'] as $o): ?>
              <label class="fopt"><input type="radio" name="org" value="<?= e($o['k']) ?>" <?= ($f['org'] ?? '') === $o['k'] ? 'checked' : '' ?>> <?= e($o['name']) ?> <span class="n"><?= (int) $o['n'] ?></span></label>
            <?php endforeach; ?>
          </div>
        </details>
        <?php endif; ?>

        <?php if ($facets['city'] && empty($landing['loc'])): ?>
        <div class="fgroup">
          <span class="label">Popular locations</span>
          <div class="link-cloud" style="margin-top:8px">
            <?php foreach (array_slice($facets['city'], 0, 10) as $c): ?><a href="<?= e(url('jobs-in-' . $c['k'])) ?>"><?= e($c['name']) ?> (<?= (int) $c['n'] ?>)</a><?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>
        <noscript><button class="btn btn--primary btn--block" type="submit" style="margin-top:12px">Apply filters</button></noscript>
        <button class="btn btn--primary btn--block filter-toggle" type="submit" style="margin-top:14px">Show results</button>
      </form>
    </aside>
    <div class="scrim" data-filters-close></div>

    <div>
      <?php $adminIntro = App\Services\Seo::intro(); if ($adminIntro !== ''): ?><div class="intro-box prose"><?= $adminIntro ?></div><?php elseif (!empty($intro) && ($pg->page ?? 1) === 1): ?><div class="intro-box"><?= e($intro) ?></div><?php endif; ?>
      <div class="results-bar">
        <button type="button" class="btn btn--ghost btn--sm filter-toggle" data-filters-open aria-controls="filters"><?= icon('filter') ?> Filters<?= $chips ? ' (' . count($chips) . ')' : '' ?></button>
        <h2>Showing <b><?= $total ? number_format($pg->offset + 1) . '–' . number_format(min($pg->offset + $pg->perPage, $total)) : 0 ?></b> of <b><?= number_format($total) ?></b> jobs</h2>
        <form method="get" action="<?= e($form_action) ?>" data-sort-form>
          <?php foreach ($get as $k => $v): if ($k === 'sort') continue; foreach ((array) $v as $vv): if (!is_string($vv)) continue; ?><input type="hidden" name="<?= e($k) . (is_array($v) ? '[]' : '') ?>" value="<?= e($vv) ?>"><?php endforeach; endforeach; ?>
          <label class="sr-only" for="sort">Sort by</label>
          <select class="select" id="sort" name="sort" data-autosubmit>
            <?php foreach (['newest' => 'Newest first', 'relevance' => 'Most relevant', 'deadline' => 'Closing soon', 'salary' => 'Highest salary'] as $k => $l): ?>
              <option value="<?= $k ?>" <?= $sort === $k ? 'selected' : '' ?>><?= $l ?></option>
            <?php endforeach; ?>
          </select>
          <noscript><button class="btn btn--sm btn--ghost">Sort</button></noscript>
        </form>
      </div>
      <?php if ($chips): ?>
        <div class="active-filters"><?php foreach ($chips as [$label, $href]): ?><a href="<?= e($href) ?>" rel="nofollow"><?= e($label) ?> <?= icon('x') ?></a><?php endforeach; ?></div>
      <?php endif; ?>

      <?= Ads::slot('listing_top') ?>

      <?php if ($jobs): ?>
        <div class="list-jobs">
          <?php foreach ($jobs as $i => $job): ?>
            <?php partial('partials/job-card', ['job' => $job]); ?>
            <?php if ($i === 2) echo App\Services\Promotions::render('inline'); ?>
            <?php if (($i + 1) % $every === 0 && $i + 1 < count($jobs)) echo Ads::slot('listing_infeed'); ?>
          <?php endforeach; ?>
        </div>
        <?php partial('partials/pagination', ['pg' => $pg]); ?>
      <?php else: ?>
        <div class="empty">
          <?php include App\Core\View::file('partials/illus-empty'); ?>
          <h3>No jobs match these filters right now</h3>
          <p class="muted">Try removing a filter or searching a nearby city. New jobs are added twice a day.</p>
          <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap">
            <a class="btn btn--ghost" href="<?= e(url('jobs')) ?>">See all jobs</a>
            <a class="btn btn--primary" href="<?= e(url('job-alerts')) ?>"><?= icon('bell') ?> Create a job alert</a>
          </div>
        </div>
      <?php endif; ?>

      <div class="side-card side-card--cta" style="margin-top:28px;display:flex;gap:18px;align-items:center;flex-wrap:wrap;justify-content:space-between">
        <div><h3 style="margin:0 0 4px">Get these jobs in your inbox</h3><p style="margin:0;color:#f1ddd5">Personalised alerts daily, weekly or monthly — from <?= e(App\Services\AlertService::priceText('weekly')) ?>.</p></div>
        <a class="btn btn--accent" href="<?= e(url('job-alerts')) ?>"><?= icon('bell') ?> Set up alert</a>
      </div>

      <?php if ($related): ?>
      <nav class="related-links" aria-label="Related job pages">
        <?php foreach ($related as $heading => $links): ?>
          <div><h3><?= e($heading) ?></h3><div class="link-cloud">
            <?php foreach ($links as [$path, $label]): ?><a href="<?= e(url($path)) ?>"><?= e($label) ?></a><?php endforeach; ?>
          </div></div>
        <?php endforeach; ?>
        <?php if (App\Services\Nav::has('opp', 'fellowship')): ?><div><h3>Beyond jobs</h3><div class="link-cloud"><a href="<?= e(url('fellowships')) ?>">Fellowships</a><a href="<?= e(url('opportunities')) ?>">All opportunities</a></div></div><?php endif; ?>
      </nav>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php if (!empty($faq)): ?>
<section class="section section--white">
  <div class="container" style="max-width:900px">
    <h2 class="center" style="margin-bottom:20px"><?= e($h1) ?> — FAQs</h2>
    <?php partial('partials/faq', ['faq' => $faq]); ?>
  </div>
</section>
<?php endif; ?>
