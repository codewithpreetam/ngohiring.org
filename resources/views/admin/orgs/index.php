<?php use App\Core\Auth; $f = $filters; ?>
<form class="toolbar" method="get">
  <input class="in grow" type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Search organisations">
  <select class="in" name="flag"><option value="">All</option><option value="verified" <?= $f['flag'] === 'verified' ? 'selected' : '' ?>>Verified</option><option value="featured" <?= $f['flag'] === 'featured' ? 'selected' : '' ?>>Featured</option><option value="no_logo" <?= $f['flag'] === 'no_logo' ? 'selected' : '' ?>>Missing logo</option><option value="listed" <?= $f['flag'] === 'listed' ? 'selected' : '' ?>>With live jobs or opportunities</option><option value="listed_no_logo" <?= $f['flag'] === 'listed_no_logo' ? 'selected' : '' ?>>Live listings, missing logo</option></select>
  <button class="btn" type="submit">Filter</button>
  <a class="btn btn--primary" href="<?= e(admin_url('organisations/new/edit')) ?>">+ New organisation</a>
</form>
<form class="toolbar" method="post" action="<?= e(admin_url('organisations/find-logos')) ?>" data-busy="Finding logos (about a minute)…">
  <?= csrf_field() ?>
  <span class="small muted grow">Logos are found automatically from each organisation's website and Wikidata, and kept as small copies on this site. See <a href="<?= e(admin_url('logos')) ?>">Logos</a> for coverage and the ones still missing. A logo you set is never replaced.</span>
  <button class="btn" type="submit"><?= icon('search') ?> Find missing logos</button>
</form>
<div class="tbl-wrap"><table class="tbl">
  <thead><tr><th>Organisation</th><th>Type</th><th>Live jobs</th><th>Live opportunities</th><th>Flags</th><th></th></tr></thead>
  <tbody><?php foreach ($orgs as $o): ?><tr>
    <td style="display:flex;gap:10px;align-items:center"><?= $o['logo_url'] && !App\Services\Scraper\LogoFinder::isFallback($o['logo_url']) ? '<img src="' . e($o['logo_url']) . '" alt="" width="40" height="40" style="border-radius:8px;object-fit:contain;background:#fff;border:1px solid var(--line);padding:2px">' : '<span class="av" style="width:32px;height:32px">' . e(initials($o['name'])) . '</span>' ?><span><a class="t" href="<?= e(admin_url('organisations/' . $o['id'] . '/edit')) ?>"><?= e($o['name']) ?></a><div class="sub">#<?= (int) $o['id'] ?> · /organisations/<?= e($o['slug']) ?></div></span></td>
    <td class="sub"><?= e($o['org_type'] ?? '—') ?></td><td><?= (int) $o['live'] ?></td><td><?= (int) $o['live_opps'] ?></td>
    <td><?= $o['is_verified'] ? '<span class="st st--green">Verified</span> ' : '' ?><?= $o['is_featured'] ? '<span class="st st--blue">Featured</span>' : '' ?><?= $o['is_demo'] ? '<span class="tag">sample</span>' : '' ?></td>
    <td class="nowrap"><a class="btn btn--sm" href="<?= e(admin_url('organisations/' . $o['id'] . '/edit')) ?>">Edit</a> <a class="btn btn--sm" target="_blank" rel="noopener" href="<?= e(url('organisations/' . $o['slug'])) ?>"><?= icon('external') ?></a></td>
  </tr><?php endforeach; ?>
  <?php if (!$orgs): ?><tr><td colspan="6" class="muted">No organisations found.</td></tr><?php endif; ?></tbody>
</table></div>
<?= a_pager($pg) ?>
<?php if (Auth::can('content.delete')): ?>
<div class="card" style="margin-top:18px;max-width:640px">
  <h2>Merge duplicate organisations</h2>
  <p class="small muted">Moves all jobs and opportunities from one organisation to another, then deletes the first. Use the #IDs shown above.</p>
  <form method="post" action="<?= e(admin_url('organisations/merge')) ?>" class="toolbar" data-confirm="Merge these organisations? This cannot be undone.">
    <?= csrf_field() ?>
    <input class="in" type="number" name="from" placeholder="Merge #ID" required min="1"> <span>into</span> <input class="in" type="number" name="into" placeholder="Keep #ID" required min="1">
    <button class="btn" type="submit">Merge</button>
  </form>
</div>
<?php endif; ?>
