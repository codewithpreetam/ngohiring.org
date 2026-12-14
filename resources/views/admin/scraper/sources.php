<?php use App\Controllers\Admin\ScraperController as S; ?>
<div class="toolbar">
  <p class="muted grow" style="margin:0">Only collect from sources that allow it. We use official job APIs and Google JobPosting data published by employers; we never scrape Google, bypass logins/CAPTCHAs or ignore robots.txt.</p>
  <form method="post" action="<?= e(admin_url('scraper/run')) ?>" data-busy="Running all enabled sources…"><?= csrf_field() ?><button class="btn" type="submit"><?= icon('rocket') ?> Run all enabled</button></form>
  <form method="post" action="<?= e(admin_url('scraper/expiry')) ?>" data-busy="Checking expiry…"><?= csrf_field() ?><button class="btn" type="submit"><?= icon('clock') ?> Run expiry check</button></form>
  <a class="btn btn--primary" href="<?= e(admin_url('sources/new/edit')) ?>">+ Add source</a>
</div>
<div class="tbl-wrap"><table class="tbl">
  <thead><tr><th>Source</th><th>Method</th><th>Permission</th><th>Live jobs</th><th>Last run</th><th>Health</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($sources as $s): ?>
    <tr>
      <td><a class="t" href="<?= e(admin_url('sources/' . $s['id'] . '/edit')) ?>"><?= e($s['name']) ?></a><div class="sub"><?= e(parse_url($s['base_url'], PHP_URL_HOST) ?: '') ?> · <?= e(S::TYPES[$s['source_type']] ?? '') ?></div></td>
      <td class="sub"><?= e(S::METHODS[$s['method']] ?? $s['method']) ?></td>
      <td><?= $s['republish_permission'] === 'full' ? '<span class="st st--green">Full text</span>' : '<span class="st st--grey">Summary + link</span>' ?></td>
      <td><?= (int) $s['live'] ?><?= $s['invalid'] ? ' <span class="sub">(' . (int) $s['invalid'] . ' invalid)</span>' : '' ?></td>
      <td class="sub nowrap"><?= $s['last_run_at'] ? e(time_ago($s['last_run_at'])) : 'never' ?><?= $s['last_status'] ? '<br>' . a_status($s['last_status']) : '' ?></td>
      <td><?php if (!$s['enabled']): ?><span class="st st--grey">Disabled</span><?php elseif ($s['consecutive_failures'] > 0): ?><span class="st st--red"><?= (int) $s['consecutive_failures'] ?> failures</span><div class="sub" title="<?= e((string) $s['last_error']) ?>"><?= e(str_limit((string) $s['last_error'], 60)) ?></div><?php else: ?><span class="st st--green">Healthy</span><?php endif; ?></td>
      <td class="nowrap">
        <a class="btn btn--sm" href="<?= e(admin_url('sources/' . $s['id'] . '/edit')) ?>">Edit</a>
        <form method="post" action="<?= e(admin_url('sources/' . $s['id'] . '/toggle')) ?>" style="display:inline"><?= csrf_field() ?><button class="btn btn--sm" type="submit"><?= $s['enabled'] ? 'Disable' : 'Enable' ?></button></form>
        <?php if ($s['enabled']): ?><form method="post" action="<?= e(admin_url('sources/' . $s['id'] . '/run')) ?>" style="display:inline" data-busy="Running <?= e($s['name']) ?>…"><?= csrf_field() ?><button class="btn btn--sm btn--primary" type="submit">Run</button></form><?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$sources): ?><tr><td colspan="7" class="muted">No sources yet.</td></tr><?php endif; ?>
  </tbody>
</table></div>
