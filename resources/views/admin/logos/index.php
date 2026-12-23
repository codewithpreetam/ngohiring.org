<?php
/** @var array $cov @var array $orgs @var bool $gd @var string $q @var array $found */
$pct = static fn (int $a, int $b): int => $b > 0 ? (int) round($a * 100 / $b) : 100;
$row = static function (array $r): void {
    $hasLogo = !empty($r['logo_url']) && !App\Services\Scraper\LogoFinder::isFallback($r['logo_url']);
    $live = [];
    if ((int) $r['live_jobs']) { $live[] = (int) $r['live_jobs'] . ' live ' . ((int) $r['live_jobs'] === 1 ? 'job' : 'jobs'); }
    if ((int) $r['live_opps']) { $live[] = (int) $r['live_opps'] . ' live ' . ((int) $r['live_opps'] === 1 ? 'opportunity' : 'opportunities'); }
    ?>
  <tr>
    <td style="display:flex;gap:10px;align-items:center"><?php if ($hasLogo): ?><img src="<?= e($r['logo_url']) ?>" alt="" width="40" height="40" style="border-radius:8px;object-fit:contain;background:#fff;border:1px solid var(--line);padding:2px"><?php else: ?><span class="av" style="width:32px;height:32px"><?= e(initials($r['name'])) ?></span><?php endif; ?>
      <span><a href="<?= e(admin_url('organisations/' . (int) $r['id'] . '/edit')) ?>"><b><?= e($r['name']) ?></b></a><div class="sub"><?= $live ? e(implode(' · ', $live)) : 'nothing live now (logo kept for next time)' ?><?= $hasLogo && !empty($r['logo_source']) ? ' · logo from ' . e($r['logo_source']) : '' ?> · <?= $r['website'] ? '<a href="' . e($r['website']) . '" target="_blank" rel="noopener nofollow">website</a>' : 'no website known' ?></div></span></td>
    <td>
      <form method="post" action="<?= e(admin_url('logos/set')) ?>" enctype="multipart/form-data" class="toolbar" style="margin:0;flex-wrap:nowrap">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
        <input class="in grow" type="url" name="url" placeholder="https://…/logo.png" style="min-width:200px">
        <input class="in" type="file" name="file" accept="image/png,image/jpeg,image/webp,image/gif" style="max-width:190px">
        <button class="btn btn--sm" type="submit">Save</button>
      </form>
      <?php if ($hasLogo): ?><form method="post" action="<?= e(admin_url('logos/set')) ?>" style="margin:4px 0 0" data-confirm="Remove this logo? The initials will show instead."><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="clear" value="1"><button class="btn btn--sm" type="submit">Remove wrong logo</button></form><?php endif; ?>
    </td>
  </tr>
<?php }; ?>
<div class="grid-3" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px;margin-bottom:18px">
  <div class="card"><small class="muted">Organisations with live jobs or opportunities</small><h2 style="margin:4px 0"><?= $pct($cov['orgs_logo'], $cov['orgs']) ?>%</h2><div class="sub"><?= (int) $cov['orgs_logo'] ?> of <?= (int) $cov['orgs'] ?> have a logo</div></div>
  <div class="card"><small class="muted">Listings showing a logo</small><h2 style="margin:4px 0"><?= $pct($cov['jobs_logo'] + $cov['opps_logo'], $cov['jobs'] + $cov['opps']) ?>%</h2><div class="sub"><?= (int) $cov['jobs_logo'] ?> of <?= (int) $cov['jobs'] ?> jobs · <?= (int) $cov['opps_logo'] ?> of <?= (int) $cov['opps'] ?> opportunities</div></div>
  <div class="card"><small class="muted">Logos saved (all organisations)</small><h2 style="margin:4px 0"><?= (int) $cov['all_orgs_logo'] ?></h2><div class="sub">of <?= (int) $cov['all_orgs'] ?> organisations · <?= (int) $cov['local'] ?> stored on this site as WebP<?= $gd ? '' : ' · <b>the GD image extension is off on this server, so logos stay linked</b>' ?></div></div>
</div>
<form class="toolbar" method="post" action="<?= e(admin_url('logos/run')) ?>" data-busy="Finding logos (about two minutes)…">
  <?= csrf_field() ?>
  <span class="small muted grow">Every employer and every organisation behind a fellowship, grant, tender or event is saved under <a href="<?= e(admin_url('organisations')) ?>">Organisations</a>, and its logo is kept there for good, also when it has nothing live. Its next job or opportunity shows the logo straight away. Missing logos are looked up after every scraper run: from the organisation's own website and job pages, then Wikidata (freely licensed logos and official websites). A logo you set here is never replaced.</span>
  <button class="btn btn--primary" type="submit"><?= icon('search') ?> Find more logos now</button>
</form>
<h2 style="margin-top:22px">Add or change any logo</h2>
<form class="toolbar" method="get" action="<?= e(admin_url('logos')) ?>">
  <input class="in grow" type="search" name="q" value="<?= e($q) ?>" placeholder="Search any organisation by name">
  <button class="btn" type="submit"><?= icon('search') ?> Search</button>
</form>
<?php if ($q !== ''): ?>
<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Organisation</th><th>New logo (image address or file)</th></tr></thead><tbody>
  <?php foreach ($found as $r) { $row($r); } ?>
  <?php if (!$found): ?><tr><td colspan="2" class="muted">Nothing found for “<?= e($q) ?>”.</td></tr><?php endif; ?>
</tbody></table></div>
<?php endif; ?>
<h2 style="margin-top:22px">Organisations with live listings still without a logo</h2>
<p class="small muted">Most listings first. Some tenders come from project units of ministries that have no logo of their own; these keep the initials badge.</p>
<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Organisation</th><th>Set the logo (image address or file)</th></tr></thead><tbody>
  <?php foreach ($orgs as $r) { $row($r); } ?>
  <?php if (!$orgs): ?><tr><td colspan="2" class="muted">Every organisation with live jobs or opportunities has a logo.</td></tr><?php endif; ?>
</tbody></table></div>
