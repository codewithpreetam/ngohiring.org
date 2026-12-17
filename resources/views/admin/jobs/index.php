<?php use App\Core\Auth; $f = $filters; ?>
<div class="tabs">
  <a href="<?= e(admin_url('jobs')) ?>" class="<?= $f['status'] === '' ? 'is-active' : '' ?>">All <span class="n"><?= array_sum($counts) ?></span></a>
  <?php foreach ($statuses as $k => $l): ?><a href="<?= e(admin_url('jobs?status=' . $k)) ?>" class="<?= $f['status'] === $k ? 'is-active' : '' ?>"><?= e($l) ?> <span class="n"><?= (int) ($counts[$k] ?? 0) ?></span></a><?php endforeach; ?>
</div>
<form class="toolbar" method="get">
  <?php if ($f['status']): ?><input type="hidden" name="status" value="<?= e($f['status']) ?>"><?php endif; ?>
  <input class="in grow" type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Search title, organisation, city or #ID">
  <select class="in" name="type"><option value="">Manual + automated</option><option value="manual" <?= $f['type'] === 'manual' ? 'selected' : '' ?>>Manual</option><option value="automated" <?= $f['type'] === 'automated' ? 'selected' : '' ?>>Automated</option></select>
  <select class="in" name="source"><option value="">Any source</option><?php foreach ($sources as $s): ?><option value="<?= (int) $s['id'] ?>" <?= $f['src'] === (int) $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?></select>
  <select class="in" name="flag"><option value="">Any flag</option><?php foreach (['featured' => 'Featured', 'urgent' => 'Urgent', 'expiring' => 'Closing in 7 days', 'no_category' => 'No category', 'not_eligible' => 'No JobPosting markup', 'demo' => 'Sample/demo'] as $k => $l): ?><option value="<?= $k ?>" <?= $f['flag'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
  <button class="btn" type="submit"><?= icon('filter') ?> Filter</button>
  <a class="btn btn--primary" href="<?= e(admin_url('jobs/new')) ?>">+ New job</a>
</form>
<form method="post" action="<?= e(admin_url('jobs/bulk')) ?>" data-bulk>
  <?= csrf_field() ?>
  <div class="toolbar">
    <select class="in" name="action" required>
      <option value="">Bulk action…</option>
      <?php if (Auth::can('content.publish')): ?><option value="publish">Publish</option><?php endif; ?>
      <option value="review">Mark needs review</option><option value="draft">Move to draft</option><option value="close">Close (no longer accepting)</option><option value="archived">Archive</option>
      <option value="feature">Feature</option><option value="unfeature">Unfeature</option><option value="reclassify">Re-run auto categories</option>
      <?php if (Auth::can('content.delete')): ?><option value="delete">Delete permanently</option><?php endif; ?>
    </select>
    <button class="btn" type="submit">Apply to selected</button>
  </div>
  <div class="tbl-wrap"><table class="tbl">
    <thead><tr><th><input type="checkbox" data-check-all aria-label="Select all"></th><th><?= a_sort_link('title', 'Job') ?></th><th>Status</th><th>Categories</th><th><?= a_sort_link('posted', 'Posted') ?></th><th><?= a_sort_link('live', 'Live on site') ?></th><th><?= a_sort_link('deadline', 'Deadline') ?></th><th><?= a_sort_link('views', 'Views') ?></th><th><?= a_sort_link('clicks', 'Clicks') ?></th><th></th></tr></thead>
    <tbody>
    <?php foreach ($jobs as $j): ?>
      <tr>
        <td><input type="checkbox" name="ids[]" value="<?= (int) $j['id'] ?>" aria-label="Select job <?= (int) $j['id'] ?>"></td>
        <td><a class="t" href="<?= e(admin_url('jobs/' . $j['id'] . '/edit')) ?>"><?= e($j['title']) ?></a>
          <div class="sub">#<?= (int) $j['id'] ?> · <?= e($j['org_name']) ?><?= $j['city'] ? ' · ' . e($j['city']) : '' ?><?= $j['country_code'] && $j['country_code'] !== 'IN' ? ' (' . e($j['country_code']) . ')' : '' ?></div>
          <div><?= $j['posting_type'] === 'automated' ? '<span class="tag">auto</span>' : '<span class="tag">manual</span>' ?><?= $j['is_featured'] ? '<span class="tag">★ featured</span>' : '' ?><?= $j['is_urgent'] ? '<span class="tag">urgent</span>' : '' ?><?= $j['is_demo'] ? '<span class="tag">sample</span>' : '' ?></div></td>
        <td><?= a_status($j['status']) ?></td>
        <td class="sub"><?= e($j['cats'] ?: '—') ?></td>
        <td class="sub nowrap"><?= e(format_date($j['date_posted'], 'j M Y')) ?></td>
        <td class="sub nowrap" title="When this job appeared on NGOHiring (India time)"><?= in_array($j['status'], ['published', 'expired', 'closed', 'scheduled'], true) ? e(format_date($j['live_at'], 'j M Y, H:i')) : '—' ?></td>
        <td class="sub nowrap"><?= $j['valid_through'] ? e(format_date($j['valid_through'], 'j M Y')) : '—' ?></td>
        <td><?= number_format((int) $j['views']) ?></td>
        <td><?= number_format((int) $j['apply_clicks']) ?></td>
        <td class="nowrap"><a class="btn btn--sm" href="<?= e(admin_url('jobs/' . $j['id'] . '/edit')) ?>">Edit</a> <?php if (in_array($j['status'], ['published', 'expired', 'closed'], true)): ?><a class="btn btn--sm" href="<?= e(url('jobs/' . $j['slug'])) ?>" target="_blank" rel="noopener" title="View on site"><?= icon('external') ?></a><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$jobs): ?><tr><td colspan="9" class="muted">No jobs match.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</form>
<?= a_pager($pg) ?>
