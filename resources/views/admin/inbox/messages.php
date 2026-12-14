<?php use App\Controllers\Admin\InboxController as I; $f = $filters; ?>
<div class="tabs">
  <a href="<?= e(admin_url('messages')) ?>" class="<?= $f['kind'] === '' ? 'is-active' : '' ?>">All <span class="n"><?= array_sum($counts) ?></span></a>
  <?php foreach (I::KINDS as $k => $l): ?><a href="<?= e(admin_url('messages?kind=' . $k)) ?>" class="<?= $f['kind'] === $k ? 'is-active' : '' ?>"><?= e($l) ?> <span class="n"><?= (int) ($counts[$k] ?? 0) ?></span></a><?php endforeach; ?>
</div>
<form class="toolbar" method="get">
  <?php if ($f['kind']): ?><input type="hidden" name="kind" value="<?= e($f['kind']) ?>"><?php endif; ?>
  <input class="in grow" type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Search name, email, organisation, subject">
  <select class="in" name="status"><option value="">Any status</option><?php foreach (I::MSG_STATUS as $k => $l): ?><option value="<?= $k ?>" <?= $f['status'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
  <button class="btn" type="submit">Filter</button>
  <a class="btn" href="<?= e(admin_url('messages?' . http_build_query(array_filter($f) + ['export' => 1]))) ?>"><?= icon('arrow-down') ?> Export CSV</a>
</form>
<form method="post" action="<?= e(admin_url('messages/bulk')) ?>" data-bulk>
  <?= csrf_field() ?>
  <div class="toolbar"><select class="in" name="action" required><option value="">Mark selected as…</option><?php foreach (I::MSG_STATUS as $k => $l): ?><option value="<?= $k ?>"><?= $l ?></option><?php endforeach; ?></select><button class="btn" type="submit">Apply</button></div>
  <div class="tbl-wrap"><table class="tbl">
    <thead><tr><th><input type="checkbox" data-check-all></th><th>From</th><th>Type</th><th>Subject</th><th>Status</th><th>Received</th></tr></thead>
    <tbody><?php foreach ($rows as $m): ?><tr>
      <td><input type="checkbox" name="ids[]" value="<?= (int) $m['id'] ?>"></td>
      <td><a class="<?= $m['status'] === 'new' ? 't' : '' ?>" href="<?= e(admin_url('messages/' . $m['id'])) ?>"><?= e($m['name']) ?></a><div class="sub"><?= e($m['email']) ?><?= $m['organisation'] ? ' · ' . e($m['organisation']) : '' ?></div></td>
      <td><span class="tag"><?= e(I::KINDS[$m['kind']] ?? $m['kind']) ?></span><?= $m['service'] ? '<div class="sub">' . e(str_replace('_', ' ', $m['service'])) . '</div>' : '' ?></td>
      <td><a href="<?= e(admin_url('messages/' . $m['id'])) ?>"><?= e(str_limit($m['subject'] ?: $m['message'], 80)) ?></a></td>
      <td><?= a_status($m['status']) ?></td><td class="sub nowrap"><?= e(time_ago($m['created_at'])) ?></td>
    </tr><?php endforeach; ?><?php if (!$rows): ?><tr><td colspan="6" class="muted">No messages.</td></tr><?php endif; ?></tbody>
  </table></div>
</form>
<?= a_pager($pg) ?>
