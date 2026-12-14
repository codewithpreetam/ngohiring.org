<?php $f = $filters; $gmax = max(1, ...array_map('intval', array_column($growth, 'n') ?: [1])); ?>
<div class="tabs"><a href="<?= e(admin_url('newsletter')) ?>" class="is-active">Subscribers</a><a href="<?= e(admin_url('newsletter/campaigns')) ?>">Campaigns</a></div>
<div class="grid g4" style="margin-bottom:18px">
  <div class="kpi kpi--green"><b><?= number_format($stats['subscribed'] ?? 0) ?></b><span>Subscribed</span></div>
  <div class="kpi"><b><?= number_format($stats['pending'] ?? 0) ?></b><span>Awaiting confirmation</span></div>
  <div class="kpi"><b><?= number_format($stats['unsubscribed'] ?? 0) ?></b><span>Unsubscribed</span></div>
  <div class="kpi"><b><?= number_format(array_sum(array_column($growth, 'n'))) ?></b><span>New in last 30 days</span></div>
</div>
<?php if ($growth): ?><div class="card"><h2>Sign-ups, last 30 days</h2><div class="bars" style="height:90px"><?php foreach ($growth as $g): ?><div style="height:<?= max(3, (int) round($g['n'] / $gmax * 100)) ?>%" title="<?= e($g['d']) ?>: <?= (int) $g['n'] ?>"></div><?php endforeach; ?></div></div><?php endif; ?>
<form class="toolbar" method="get">
  <input class="in grow" type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Search email or name">
  <select class="in" name="status"><option value="">Any status</option><?php foreach (['subscribed', 'pending', 'unsubscribed', 'bounced'] as $s): ?><option value="<?= $s ?>" <?= $f['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select>
  <button class="btn" type="submit">Filter</button>
  <a class="btn" href="<?= e(admin_url('newsletter?' . http_build_query(array_filter($f) + ['export' => 1]))) ?>"><?= icon('arrow-down') ?> Export CSV</a>
  <a class="btn btn--primary" href="<?= e(admin_url('newsletter/campaigns/new')) ?>"><?= icon('mail') ?> New campaign</a>
</form>
<form method="post" action="<?= e(admin_url('newsletter')) ?>" data-bulk>
  <?= csrf_field() ?>
  <div class="toolbar"><select class="in" name="action" required><option value="">Selected…</option><option value="subscribed">Mark subscribed</option><option value="unsubscribed">Unsubscribe</option><option value="delete">Delete permanently</option></select><button class="btn" type="submit">Apply</button></div>
  <div class="tbl-wrap"><table class="tbl">
    <thead><tr><th><input type="checkbox" data-check-all></th><th>Email</th><th>Status</th><th>Source</th><th>Signed up</th></tr></thead>
    <tbody><?php foreach ($rows as $s): ?><tr>
      <td><input type="checkbox" name="ids[]" value="<?= (int) $s['id'] ?>"></td>
      <td><strong><?= e($s['email']) ?></strong><?= $s['name'] ? '<div class="sub">' . e($s['name']) . '</div>' : '' ?></td>
      <td><?= a_status($s['status']) ?></td><td class="sub"><?= e((string) $s['source']) ?></td><td class="sub nowrap"><?= e(format_date($s['created_at'], 'j M Y')) ?></td>
    </tr><?php endforeach; ?><?php if (!$rows): ?><tr><td colspan="5" class="muted">No subscribers yet. The sign-up box appears on the homepage, footer, job pages and blog.</td></tr><?php endif; ?></tbody>
  </table></div>
</form>
<?= a_pager($pg) ?>
<details class="card more" style="margin-top:18px"><summary>Import subscribers</summary>
  <form method="post" action="<?= e(admin_url('newsletter')) ?>" enctype="multipart/form-data" style="margin-top:12px">
    <?= csrf_field() ?><input type="hidden" name="action" value="import">
    <?= a_input('emails', 'Paste emails (any format — one per line, comma separated…)', '', ['type' => 'textarea', 'rows' => 5]) ?>
    <div class="fld"><label for="csv">or upload a CSV</label><input class="in" id="csv" type="file" name="csv" accept=".csv,text/csv,text/plain"></div>
    <p class="hint">Only import people who agreed to receive your newsletter (India's DPDP Act and anti-spam rules).</p>
    <button class="btn btn--primary" type="submit">Import</button>
  </form>
</details>
