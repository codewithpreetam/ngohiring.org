<?php use App\Services\Promotions as PR; ?>
<div class="notice notice--info"><?= icon('info') ?><div>Promotions are announcements you sell or run yourself — events, webinars, fellowships, courses, jobs. They show as a strip at the top of pages, inside job lists and articles, in sidebars or above the footer. Google AdSense is managed separately in <a href="<?= e(admin_url('ads')) ?>">Ads &amp; AdSense</a>. Advertisers can enquire on <a href="<?= e(url('advertise')) ?>" target="_blank">/advertise</a>.</div></div>
<div class="toolbar"><a class="btn btn--primary" href="<?= e(admin_url('promotions/new')) ?>"><?= icon('megaphone') ?> New promotion</a></div>
<div class="tbl-wrap"><table class="tbl">
  <thead><tr><th>Promotion</th><th>Placement</th><th>Dates (IST)</th><th>Status</th><th>Performance</th><th>Actions</th></tr></thead>
  <tbody><?php foreach ($rows as $r):
      $now = time(); $ended = $r['ends_at'] && strtotime($r['ends_at'] . ' UTC') < $now; $upcoming = $r['starts_at'] && strtotime($r['starts_at'] . ' UTC') > $now;
      $ctr = $r['impressions'] ? round($r['clicks'] / $r['impressions'] * 100, 2) : 0; ?><tr>
    <td><a href="<?= e(admin_url('promotions/' . $r['id'])) ?>"><strong><?= e($r['title']) ?></strong></a><div class="sub"><?= e(str_limit((string) $r['body'], 80)) ?></div><?= $r['advertiser_name'] ? '<div class="sub">Advertiser: ' . e($r['advertiser_name']) . ($r['amount'] ? ' · ' . e(money_inr($r['amount'])) : '') . '</div>' : '' ?></td>
    <td class="sub"><?= e(PR::PLACEMENTS[$r['placement']] ?? $r['placement']) ?><div><?= e($r['pages'] === 'all' ? 'All pages' : str_replace(',', ', ', $r['pages'])) ?><?= $r['device'] !== 'all' ? ' · ' . e($r['device']) . ' only' : '' ?></div></td>
    <td class="sub nowrap"><?= $r['starts_at'] ? e(format_date($r['starts_at'], 'j M Y H:i')) : 'Now' ?> →<br><?= $r['ends_at'] ? e(format_date($r['ends_at'], 'j M Y H:i')) : 'No end date' ?></td>
    <td><?= a_status($r['status']) ?><?= $r['status'] === 'active' && $ended ? '<div class="sub" style="color:var(--red)">Ended</div>' : ($r['status'] === 'active' && $upcoming ? '<div class="sub">Scheduled</div>' : '') ?></td>
    <td class="sub"><?= number_format((int) $r['impressions']) ?> views<br><?= number_format((int) $r['clicks']) ?> clicks · <?= $ctr ?>%</td>
    <td><div style="display:flex;gap:4px;flex-wrap:wrap">
      <a class="btn btn--sm" href="<?= e(admin_url('promotions/' . $r['id'])) ?>">Edit</a>
      <form method="post" action="<?= e(admin_url('promotions/' . $r['id'] . '/action')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="<?= $r['status'] === 'active' ? 'pause' : 'activate' ?>"><button class="btn btn--sm <?= $r['status'] === 'active' ? '' : 'btn--primary' ?>" type="submit"><?= $r['status'] === 'active' ? 'Pause' : 'Activate' ?></button></form>
      <form method="post" action="<?= e(admin_url('promotions/' . $r['id'] . '/action')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="duplicate"><button class="btn btn--sm" type="submit">Duplicate</button></form>
      <form method="post" action="<?= e(admin_url('promotions/' . $r['id'] . '/action')) ?>" data-confirm="Delete this promotion?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><button class="btn btn--sm btn--danger" type="submit">Delete</button></form>
    </div></td>
  </tr><?php endforeach; ?><?php if (!$rows): ?><tr><td colspan="6" class="muted">No promotions yet. Create one to show a sponsored strip on the site.</td></tr><?php endif; ?></tbody>
</table></div>
