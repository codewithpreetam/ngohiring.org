<?php use App\Controllers\Admin\ScraperController as S; ?>
<div class="toolbar">
  <p class="muted grow" style="margin:0">Only collect from sources that allow it. We use official job APIs and Google JobPosting data published by employers; we never scrape Google, bypass logins/CAPTCHAs or ignore robots.txt.</p>
  <form method="post" action="<?= e(admin_url('scraper/run')) ?>" data-busy="Running all enabled sources…"><?= csrf_field() ?><button class="btn" type="submit"><?= icon('rocket') ?> Run all enabled</button></form>
  <form method="post" action="<?= e(admin_url('scraper/expiry')) ?>" data-busy="Checking expiry…"><?= csrf_field() ?><button class="btn" type="submit"><?= icon('clock') ?> Run expiry check</button></form>
  <a class="btn btn--primary" href="<?= e(admin_url('sources/new/edit')) ?>">+ Add source</a>
</div>
<?php if (!empty($requests)): ?>
<div class="card" id="requests" style="margin-bottom:18px;padding:16px">
  <h2 style="font-size:1.05rem;margin:0 0 4px">Careers pages waiting for approval (<?= count($requests) ?>)</h2>
  <p class="sub" style="margin:0 0 10px">Submitted by organisations on the employer and home pages. Approving creates an enabled source, runs a test and emails the organisation.</p>
  <div class="tbl-wrap"><table class="tbl">
    <thead><tr><th>Organisation</th><th>Careers page</th><th>Contact</th><th>Will read with</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($requests as $r): ?>
      <tr>
        <td><strong><?= e($r['organisation']) ?></strong><?php if ($r['website']): ?><div class="sub"><a href="<?= e($r['website']) ?>" target="_blank" rel="noopener noreferrer"><?= e(parse_url($r['website'], PHP_URL_HOST) ?: '') ?></a></div><?php endif; ?><?php if ($r['note']): ?><div class="sub"><?= e(str_limit((string) $r['note'], 120)) ?></div><?php endif; ?></td>
        <td><a href="<?= e($r['careers_url']) ?>" target="_blank" rel="noopener noreferrer"><?= e(str_limit((string) $r['careers_url'], 60)) ?></a><?php if ($r['existing']): ?><div class="sub" style="color:var(--red)">Already read by source “<?= e($r['existing']['name']) ?>”</div><?php endif; ?></td>
        <td class="sub"><?= e($r['name']) ?><br><a href="mailto:<?= e($r['email']) ?>"><?= e($r['email']) ?></a><?= $r['phone'] ? '<br>' . e($r['phone']) : '' ?><br><?= e(time_ago($r['created_at'])) ?></td>
        <td class="sub"><?= e(S::METHODS[$r['detected']] ?? $r['detected']) ?></td>
        <td class="nowrap">
          <form method="post" action="<?= e(admin_url('source-requests/' . $r['id'] . '/approve')) ?>" style="display:inline" data-busy="Connecting <?= e($r['organisation']) ?>…"><?= csrf_field() ?><button class="btn btn--sm btn--primary" type="submit">Approve</button></form>
          <form method="post" action="<?= e(admin_url('source-requests/' . $r['id'] . '/reject')) ?>" style="display:inline" data-confirm="Decline this careers page?"><?= csrf_field() ?><button class="btn btn--sm" type="submit">Decline</button></form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
<?php endif; ?>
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

<h2 id="opportunity-sources" style="font-size:1.15rem;margin:28px 0 4px">Opportunity sources</h2>
<p class="sub" style="margin:0 0 10px">Fellowships, grants, scholarships, tenders and events, collected automatically with every scraper run when due (social-sector items only). Closed items are removed 30 days after their deadline. Internships come in with the job sources above.</p>
<div class="tbl-wrap"><table class="tbl">
  <thead><tr><th>Source</th><th>Brings in</th><th>Open now</th><th>Every</th><th>Last run</th><th></th></tr></thead>
  <tbody>
  <?php $types = opportunity_types(); foreach ($oppSources ?? [] as $s): ?>
    <tr>
      <td><strong><?= e($s['name']) ?></strong><div class="sub"><?= e(App\Services\Opportunities\Importer::METHOD_LABELS[$s['method']] ?? $s['method']) ?></div></td>
      <td class="sub"><?= e(implode(', ', array_map(static fn ($t) => $types[$t]['label'] ?? $t, array_filter(explode(',', (string) $s['types']))))) ?></td>
      <td><?= (int) $s['live'] ?></td>
      <td class="sub nowrap"><?= (int) $s['every_hours'] ?> h</td>
      <td class="sub"><?= $s['last_run_at'] ? e(time_ago($s['last_run_at'])) : 'never' ?><?= $s['last_status'] ? '<br>' . a_status($s['last_status']) : '' ?><?php if ($s['last_message']): ?><div class="sub" style="max-width:340px"><?= e(str_limit((string) $s['last_message'], 140)) ?></div><?php endif; ?></td>
      <td class="nowrap">
        <form method="post" action="<?= e(admin_url('opportunity-sources/' . $s['id'] . '/toggle')) ?>" style="display:inline"><?= csrf_field() ?><button class="btn btn--sm" type="submit"><?= $s['enabled'] ? 'Disable' : 'Enable' ?></button></form>
        <?php if ($s['enabled']): ?><form method="post" action="<?= e(admin_url('opportunity-sources/' . $s['id'] . '/run')) ?>" style="display:inline" data-busy="Reading <?= e($s['name']) ?>…"><?= csrf_field() ?><button class="btn btn--sm btn--primary" type="submit">Run now</button></form><?php else: ?><span class="st st--grey">Disabled</span><?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (empty($oppSources)): ?><tr><td colspan="6" class="muted">Run the installer upgrade (php cli/install.php --no-schema) to add the opportunity sources.</td></tr><?php endif; ?>
  </tbody>
</table></div>
