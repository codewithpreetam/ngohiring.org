<?php use App\Controllers\Admin\ScraperController as S; $id = (int) $s['id']; ?>
<form method="post" action="<?= e(admin_url('sources/save')) ?>" class="split" data-dirty>
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= $id ?>">
  <div>
    <div class="card">
      <div class="row">
        <?= a_input('name', 'Source name', $s['name'], ['required' => true, 'maxlength' => 150]) ?>
        <?= a_input('organisation', 'Organisation (employer name)', $s['organisation'] ?? '', ['maxlength' => 200]) ?>
        <?= a_input('source_type', 'Source type', $s['source_type'], ['type' => 'select', 'options' => S::TYPES]) ?>
      </div>
      <div class="row">
        <?= a_input('base_url', 'Base URL', $s['base_url'], ['type' => 'url', 'required' => true, 'placeholder' => 'https://example.org']) ?>
        <?= a_input('careers_url', 'Careers page URL', $s['careers_url'] ?? '', ['type' => 'url']) ?>
      </div>
      <div class="fld"><label for="f-method">Collection method</label>
        <select class="in" id="f-method" name="method" data-method><?php foreach (S::METHODS as $k => $l): ?><option value="<?= $k ?>" <?= $s['method'] === $k ? 'selected' : '' ?> data-example="<?= e(S::CONFIG_HELP[$k]) ?>"><?= e($l) ?></option><?php endforeach; ?></select></div>
      <div class="fld"><label for="f-config">Configuration (JSON)</label><textarea class="in mono" id="f-config" name="config" rows="7"><?= e((string) $s['config']) ?></textarea>
        <small class="hint">Example for this method: <code data-example-out><?= e(S::CONFIG_HELP[$s['method']] ?? '{}') ?></code> <button type="button" class="btn btn--link small" data-use-example>Use example</button></small></div>
      <?= a_input('allowed_hosts', 'Extra allowed hosts (comma separated)', $s['allowed_hosts'] ?? '', ['hint' => 'The collector only fetches from the base URL host, the adapter\'s API hosts and hosts listed here. Private/internal addresses are always blocked.']) ?>
    </div>
    <div class="card">
      <h2>Permission &amp; terms</h2>
      <?= a_input('republish_permission', 'Republication permission', $s['republish_permission'], ['type' => 'select', 'options' => S::PERMS, 'hint' => 'Only choose “Full description permitted” if the employer/terms explicitly allow republishing. Changing this is recorded below.']) ?>
      <?= a_input('permission_evidence', 'Evidence for this permission (email, terms URL, date)', '', ['type' => 'textarea', 'rows' => 2]) ?>
      <?= a_input('terms_notes', 'Terms / robots notes', $s['terms_notes'] ?? '', ['type' => 'textarea', 'rows' => 3]) ?>
      <?php if ($perms): ?><h3>Permission history</h3><ul class="list small"><?php foreach ($perms as $p): ?><li><span><strong><?= e(S::PERMS[$p['permission']] ?? $p['permission']) ?></strong> — <?= e((string) $p['evidence'] ?: 'no evidence recorded') ?></span><span class="sub nowrap"><?= e(format_date($p['recorded_at'], 'j M Y')) ?> · <?= e($p['name'] ?? 'system') ?></span></li><?php endforeach; ?></ul><?php endif; ?>
    </div>
  </div>
  <div>
    <div class="card">
      <h2>Behaviour</h2>
      <?= a_input('enabled', 'Enabled (included in scheduled runs)', $s['enabled'], ['type' => 'checkbox']) ?>
      <?= a_input('auto_publish', 'Auto-publish valid jobs', $s['auto_publish'], ['type' => 'checkbox', 'hint' => 'Off = new jobs wait in “Needs review”.']) ?>
      <?= a_input('max_items', 'Max jobs per run', $s['max_items'], ['type' => 'number', 'min' => 1, 'max' => 500]) ?>
      <?= a_input('rate_limit_ms', 'Delay between requests (ms)', $s['rate_limit_ms'], ['type' => 'number', 'min' => 500, 'max' => 30000]) ?>
      <button class="btn btn--primary" type="submit"><?= icon('check') ?> Save source</button>
    </div>
    <?php if ($id): ?>
    <div class="card">
      <h2>Test &amp; run</h2>
      <p class="small muted">A test fetches up to 5 jobs and checks them against Google's JobPosting requirements without saving anything.</p>
      <button class="btn" type="submit" form="test-form" data-busy-btn><?= icon('search') ?> Test source</button>
      <button class="btn btn--primary" type="submit" form="run-form" data-busy-btn><?= icon('rocket') ?> Run now</button>
      <?php if ($s['last_run_at']): ?><p class="small muted" style="margin-top:10px">Last run <?= e(time_ago($s['last_run_at'])) ?> · <?= a_status((string) $s['last_status']) ?><?= $s['last_error'] ? '<br><span class="bad">' . e(str_limit($s['last_error'], 200)) . '</span>' : '' ?></p><?php endif; ?>
    </div>
    <?php endif; ?>
  </div>
</form>
<?php if ($id): ?>
<form id="test-form" method="post" action="<?= e(admin_url('sources/' . $id . '/test')) ?>"><?= csrf_field() ?></form>
<form id="run-form" method="post" action="<?= e(admin_url('sources/' . $id . '/run')) ?>"><?= csrf_field() ?></form>
<?php endif; ?>

<?php if ($test): ?>
<div class="card" id="test">
  <h2>Test result — <?= count($test['items']) ?> item(s)</h2>
  <div class="tbl-wrap"><table class="tbl"><thead><tr><th>Job</th><th>Result</th><th>Location</th><th>Problems</th></tr></thead><tbody>
    <?php foreach ($test['items'] as $it): ?><tr>
      <td><a href="<?= e($it['url']) ?>" target="_blank" rel="noopener nofollow" class="t"><?= e($it['title'] ?: '(no title)') ?></a><div class="sub"><?= e((string) $it['org']) ?> · posted <?= e((string) $it['posted']) ?></div></td>
      <td><?= $it['check']['valid'] ? a_status('valid') : a_status($it['check']['expired'] ?? false ? 'expired' : 'invalid') ?></td>
      <td class="sub"><?= e((string) ($it['location'] ?? '—')) ?></td>
      <td class="sub"><?= e(implode('; ', array_merge($it['check']['errors'] ?? [], array_map(static fn ($w) => 'warning: ' . $w, $it['check']['warnings'] ?? [])))) ?: '—' ?></td>
    </tr><?php endforeach; ?>
  </tbody></table></div>
  <?php if ($test['logs']): ?><details class="more"><summary>Log (<?= count($test['logs']) ?> lines)</summary><pre class="code"><?= e(implode("\n", $test['logs'])) ?></pre></details><?php endif; ?>
</div>
<?php endif; ?>
<?php if ($logs): ?>
<div class="card"><h2>Recent log entries</h2><div class="tbl-wrap"><table class="tbl"><tbody>
  <?php foreach ($logs as $l): ?><tr><td class="sub nowrap"><?= e(format_date($l['created_at'], 'j M H:i')) ?></td><td><?= a_status($l['level']) ?></td><td><?= e($l['message']) ?></td></tr><?php endforeach; ?>
</tbody></table></div></div>
<?php endif; ?>
<?php if ($id): ?><form method="post" action="<?= e(admin_url('sources/' . $id . '/delete')) ?>" data-confirm="Delete this source? If it has collected jobs it will be disabled instead."><?= csrf_field() ?><button class="btn btn--sm btn--danger" type="submit">Delete source</button></form><?php endif; ?>
