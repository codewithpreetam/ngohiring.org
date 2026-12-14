<?php
use App\Core\DB;
use App\Services\GoogleIndexing as GI;
use App\Services\Seo;

$live = 0;
$withMarkup = 0;
foreach (DB::all("SELECT j.*, COALESCE(NULLIF(j.org_name, ''), o.name) org_name FROM jobs j LEFT JOIN organisations o ON o.id = j.organisation_id WHERE j.status = 'published'") as $j) {
    $live++;
    $withMarkup += Seo::jobEligible($j) ? 1 : 0;
}
$hasKey = GI::key() !== null;
$on = GI::enabled();
$plan = $hasKey ? GI::plan() : ['update' => [], 'delete' => []];
$sent = GI::sentLast24h();
$known = (int) DB::val("SELECT COUNT(*) FROM google_indexing WHERE notified_type = 'URL_UPDATED' AND ok = 1");
$lastOk = (string) setting('google_indexing_last_ok', '');
$lastErr = (string) setting('google_indexing_last_error', '');
$email = $hasKey ? (string) (GI::key()['client_email'] ?? '') : '';
$prod = GI::live();
?>
<div class="card gj">
  <h2><?= icon('briefcase') ?> Google for Jobs</h2>
  <div class="gj__stats">
    <div><b><?= $withMarkup ?></b><span>of <?= $live ?> live jobs carry Google Jobs markup</span></div>
    <div><b><?= $known ?></b><span>jobs Google has been told about</span></div>
    <div><b><?= count($plan['update']) + count($plan['delete']) ?></b><span>waiting to send (<?= count($plan['update']) ?> new/changed, <?= count($plan['delete']) ?> to remove)</span></div>
    <div><b><?= $sent ?>/<?= GI::dailyQuota() ?></b><span>sent in the last 24 hours</span></div>
  </div>
  <?php if ($live > $withMarkup): ?><p class="hint"><?= $live - $withMarkup ?> live job(s) have no Google Jobs markup, usually because the source only allows a short summary or the description is too short. <a href="<?= e(admin_url('jobs?flag=not_eligible')) ?>">See which</a>.</p><?php endif; ?>
  <ul class="gj__status">
    <li class="<?= $prod ? 'ok' : 'bad' ?>"><?= icon($prod ? 'check-circle' : 'alert') ?> <?= $prod ? 'Search engines may crawl the site (robots.txt allows it).' : 'This copy blocks search engines (APP_ENV is not “production”). Notifications are only sent from the live site.' ?></li>
    <li class="<?= setting('gsc_verification') ? 'ok' : 'warn' ?>"><?= icon(setting('gsc_verification') ? 'check-circle' : 'info') ?> Search Console verification code <?= setting('gsc_verification') ? 'saved' : 'not saved (optional if you verify through DNS)' ?>.</li>
    <li class="<?= $hasKey ? 'ok' : 'warn' ?>"><?= icon($hasKey ? 'check-circle' : 'info') ?> Service-account key <?= $hasKey ? 'saved (' . e($email) . ')' : 'not saved yet' ?>.</li>
    <li class="<?= $on ? 'ok' : 'warn' ?>"><?= icon($on ? 'check-circle' : 'info') ?> Instant notifications <?= $on ? 'on: sent hourly by the mail cron' : 'off' ?>.</li>
    <?php if ($lastOk !== ''): ?><li class="ok"><?= icon('check-circle') ?> Last successful send: <?= e($lastOk) ?>.</li><?php endif; ?>
    <?php if ($lastErr !== ''): ?><li class="bad"><?= icon('alert') ?> Last error: <?= e($lastErr) ?></li><?php endif; ?>
  </ul>
  <?php if ($hasKey): ?>
  <div class="gj__actions">
    <form method="post" action="<?= e(admin_url('settings/indexing-test')) ?>"><?= csrf_field() ?><button class="btn" type="submit"><?= icon('shield') ?> Test connection</button></form>
    <?php if ($on && $prod): ?><form method="post" action="<?= e(admin_url('settings/indexing-run')) ?>"><?= csrf_field() ?><button class="btn btn--primary" type="submit"><?= icon('send') ?> Send now (up to 100)</button></form><?php endif; ?>
  </div>
  <?php endif; ?>
  <details class="gj__how" <?= $hasKey ? '' : 'open' ?>>
    <summary>How to connect (10 minutes, once)</summary>
    <ol>
      <li>In <a href="https://search.google.com/search-console" target="_blank" rel="noopener">Google Search Console</a>, add and verify <b><?= e(parse_url(base_url(), PHP_URL_HOST) ?: 'your domain') ?></b>. Then submit <code><?= e(url('sitemap.xml')) ?></code> under <i>Sitemaps</i>.</li>
      <li>In <a href="https://console.cloud.google.com/" target="_blank" rel="noopener">Google Cloud Console</a>, create a project and enable the <b>Web Search Indexing API</b> (“Indexing API”).</li>
      <li>Under <i>IAM &amp; Admin → Service accounts</i>, create a service account, open it, go to <i>Keys → Add key → JSON</i> and download the file.</li>
      <li>Back in Search Console: <i>Settings → Users and permissions → Add user</i>, enter the service account's email, and choose <b>Owner</b>.</li>
      <li>Paste the whole JSON file into the key box on the left, tick <i>Tell Google instantly…</i>, save, then press <b>Test connection</b>.</li>
    </ol>
    <p class="hint">Google shows jobs from pages it has crawled. Notifications make that happen within minutes to hours instead of days. Expired and closed jobs are withdrawn automatically, as Google requires.</p>
  </details>
</div>
