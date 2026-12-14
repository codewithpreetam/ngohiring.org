<?php $bad = count(array_filter($checks, static fn ($c) => !$c[1])); ?>
<div class="notice notice--<?= $bad ? 'warn' : 'ok' ?>"><?= icon($bad ? 'alert' : 'check-circle') ?><div><?= $bad ? $bad . ' item(s) need attention. Items like HTTPS and APP_ENV are expected on a local test machine.' : 'Everything looks good.' ?></div></div>
<div class="split">
  <div class="card"><h2>Checks</h2><div class="tbl-wrap"><table class="tbl"><tbody>
    <?php foreach ($checks as [$label, $ok, $info]): ?><tr><td><span class="<?= $ok ? 'ok' : 'bad' ?>"><?= $ok ? '✔' : '✘' ?></span> <?= e($label) ?></td><td class="sub"><?= e((string) $info) ?></td></tr><?php endforeach; ?>
  </tbody></table></div></div>
  <div>
    <div class="card"><h2>Cron jobs (Hostinger → Advanced → Cron Jobs)</h2>
      <p class="small">Scraper, twice daily at 02:00 &amp; 14:00 UTC:</p><pre class="code">0 2,14 * * * /usr/bin/php <?= e(str_replace('\\', '/', BASE_PATH)) ?>/cron/run.php</pre>
      <p class="small">Emails (newsletter, alerts), hourly:</p><pre class="code">15 * * * * /usr/bin/php <?= e(str_replace('\\', '/', BASE_PATH)) ?>/cron/mail.php</pre>
      <p class="hint">Hostinger's server clock is UTC. Use the PHP path shown in hPanel if different.</p></div>
    <div class="card"><h2>Maintenance</h2>
      <form method="post" action="<?= e(admin_url('tools')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="flush_cache"><button class="btn" type="submit">Clear caches</button></form>
      <p class="small muted" style="margin-top:10px">Database: <?= e($db) ?></p></div>
  </div>
</div>
<div class="grid g2">
  <div class="card"><h2>Largest tables</h2><div class="tbl-wrap"><table class="tbl"><thead><tr><th>Table</th><th>Rows (approx.)</th><th>MB</th></tr></thead><tbody><?php foreach ($sizes as $s): ?><tr><td class="mono"><?= e($s['t']) ?></td><td><?= number_format((int) $s['r']) ?></td><td><?= e((string) $s['mb']) ?></td></tr><?php endforeach; ?></tbody></table></div></div>
  <div class="card"><h2>Recent PHP errors</h2><?php if ($errors): ?><pre class="code"><?= e(implode("\n", $errors)) ?></pre><?php else: ?><p class="muted">No errors logged. 🎉</p><?php endif; ?></div>
</div>
