<?php $pretty = static fn ($j) => ($d = json_decode((string) $j, true)) !== null ? json_encode($d, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : (string) $j; ?>
<div class="card">
  <p><strong>Source:</strong> <?= e((string) $r['source_name']) ?> · <strong>Result:</strong> <?= a_status($r['validation_status']) ?><?= $r['job_id'] ? ' · <a href="' . e(admin_url('jobs/' . $r['job_id'] . '/edit')) . '">Job #' . (int) $r['job_id'] . '</a>' : '' ?></p>
  <p class="small"><a href="<?= e($r['source_url']) ?>" target="_blank" rel="noopener nofollow"><?= e($r['source_url']) ?></a></p>
  <p class="small muted">Fetched <?= e(format_date($r['fetched_at'], 'j M Y H:i')) ?> IST<?= ' · hash ' . e(substr((string) $r['payload_hash'], 0, 12)) ?></p>
</div>
<?php if ($r['validation_errors']): ?><div class="card"><h2>Validation</h2><pre class="code"><?= e($pretty($r['validation_errors'])) ?></pre></div><?php endif; ?>
<div class="card"><h2>Collected data</h2><pre class="code"><?= e($pretty($r['payload'])) ?></pre></div>
<a class="btn" href="<?= e(admin_url('raw')) ?>">← Back</a>
