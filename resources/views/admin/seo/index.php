<?php
use App\Services\SeoAudit;

/** @var array $rows @var array $counts @var ?array $last @var array $files @var array $overrides */
$host = parse_url(base_url(), PHP_URL_HOST);
$len = static function (?string $s, int $min, int $max): string {
    $n = mb_strlen((string) $s);
    return '<span class="' . ($n === 0 || $n < $min || $n > $max ? 'tag tag--red' : 'tag tag--green') . '">' . $n . '</span>';
};
$aiOn = setting('seo_allow_ai_crawlers', '1') === '1';
?>
<div class="grid-3" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:14px;margin-bottom:16px">
  <div class="card">
    <h2>SEO check</h2>
    <?php if ($last): ?>
      <p class="small" style="margin:0 0 8px">Last run <?= e(time_ago($last['at'])) ?>: <b><?= (int) $last['checked'] ?></b> pages checked<?= empty($last['complete']) ? ' (partial)' : '' ?>, <b><?= (int) $last['issues'] ?></b> with something to look at.</p>
    <?php else: ?><p class="small">Not run yet. It runs daily from the mail cron, or now:</p><?php endif; ?>
    <form method="post" action="<?= e(admin_url('seo/run')) ?>" data-busy="Checking pages (up to two minutes)…"><?= csrf_field() ?><button class="btn btn--primary btn--sm" type="submit"><?= icon('search') ?> Run SEO check now</button></form>
  </div>
  <div class="card">
    <h2>Search engines &amp; AI</h2>
    <ul class="small" style="padding-left:18px;margin:0;line-height:1.7">
      <li><?= $live ? '<span class="tag tag--green">Open</span> Search engines may crawl the site' : '<span class="tag tag--red">Blocked</span> APP_ENV is not “production”, so robots.txt blocks everything' ?></li>
      <li><?= $aiOn ? 'AI assistants (ChatGPT, Claude, Perplexity, Gemini…) may read public pages' : 'AI crawlers are switched off' ?> · <a href="<?= e(url('robots.txt')) ?>" target="_blank" rel="noopener">robots.txt</a> · <a href="<?= e(url('llms.txt')) ?>" target="_blank" rel="noopener">llms.txt</a></li>
      <li>IndexNow (Bing, Yandex, others): <?= App\Services\IndexNow::enabled() ? ($indexnow ? e(App\Services\IndexNow::statusText($indexnow['status'] ?? null)) . ', ' . (int) ($indexnow['sent'] ?? 0) . ' URLs ' . e(time_ago($indexnow['at'])) : 'on, nothing sent yet') : 'off' ?></li>
      <li>Google Indexing API (jobs): <?= App\Services\GoogleIndexing::enabled() ? 'on' : 'off' ?> · <a href="<?= e(admin_url('settings?tab=seo')) ?>">settings</a></li>
    </ul>
    <?php if (App\Services\IndexNow::enabled()): ?><form method="post" action="<?= e(admin_url('seo/indexnow')) ?>" style="margin-top:8px"><?= csrf_field() ?><button class="btn btn--sm" type="submit">Send changes to IndexNow now</button></form><?php endif; ?>
  </div>
  <div class="card">
    <h2>Sitemaps</h2>
    <p class="small" style="margin:0 0 6px">Submit <a href="<?= e(url('sitemap.xml')) ?>" target="_blank" rel="noopener"><code><?= e(url('sitemap.xml')) ?></code></a> once in Google Search Console and Bing Webmaster Tools. Only indexable pages are listed.</p>
    <div class="small" style="display:flex;flex-wrap:wrap;gap:6px"><?php foreach ($files as $n => $c): ?><a class="tag" href="<?= e(url('sitemap-' . $n . '.xml')) ?>" target="_blank" rel="noopener"><?= e($n) ?> · <?= (int) $c ?></a><?php endforeach; ?></div>
  </div>
</div>

<div class="card" style="margin-bottom:16px">
  <h2>Edit SEO for any page</h2>
  <form method="get" action="<?= e(admin_url('seo/edit')) ?>" style="display:flex;gap:8px;flex-wrap:wrap">
    <input class="in" name="path" placeholder="/jobs-in-delhi or <?= e(url('jobs')) ?>" required style="flex:1;min-width:240px">
    <button class="btn btn--primary" type="submit">Open</button>
  </form>
  <p class="hint" style="margin-top:8px">Titles, descriptions and H1s are written automatically from each page's real data. Set your own only where you want different wording; clear a field to go back to automatic.</p>
  <?php if ($overrides): ?>
  <div class="tbl-wrap" style="margin-top:10px"><table class="tbl"><thead><tr><th>Page</th><th>Your title</th><th>Robots</th><th>Changed</th></tr></thead><tbody>
    <?php foreach ($overrides as $o): ?><tr><td><a class="t" href="<?= e(admin_url('seo/edit?path=' . rawurlencode($o['path']))) ?>"><?= e($o['path']) ?></a></td><td class="sub"><?= e((string) $o['title']) ?: '—' ?></td><td class="sub"><?= e((string) $o['robots']) ?: 'auto' ?></td><td class="sub"><?= e(time_ago($o['updated_at'])) ?></td></tr><?php endforeach; ?>
  </tbody></table></div>
  <?php endif; ?>
</div>

<div class="toolbar">
  <form method="get" action="<?= e(admin_url('seo')) ?>" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center" class="grow">
    <select class="in" name="issue" style="max-width:340px"><option value="">Pages with any issue</option><?php foreach (SeoAudit::ISSUES as $k => $l): ?><option value="<?= e($k) ?>"<?= $issue === $k ? ' selected' : '' ?>><?= e($l) ?> (<?= (int) $counts[$k] ?>)</option><?php endforeach; ?></select>
    <select class="in" name="type" style="max-width:170px"><option value="">All page types</option><?php foreach (['home' => 'Homepage', 'job' => 'Jobs', 'landing' => 'Job landing pages', 'organisation' => 'Organisations', 'opportunity' => 'Opportunities', 'article' => 'Blog & news', 'page' => 'Other pages'] as $k => $l): ?><option value="<?= e($k) ?>"<?= $type === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
    <input class="in" name="q" value="<?= e($q) ?>" placeholder="URL or title" style="max-width:200px">
    <label class="chk small"><input type="checkbox" name="all" value="1"<?= ($_GET['all'] ?? '') === '1' ? ' checked' : '' ?>> Include pages without issues</label>
    <button class="btn" type="submit">Filter</button>
  </form>
</div>
<p class="hint">Guidance, not hard rules: titles about 50–60 characters, descriptions about 140–160. Google decides what it shows. <?= (int) $total ?> pages in the last check.</p>
<div class="tbl-wrap"><table class="tbl">
  <thead><tr><th>Page</th><th>Title</th><th>Len</th><th>Description</th><th>Len</th><th>H1</th><th>Notes</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): $path = (string) parse_url($r['url'], PHP_URL_PATH); ?><tr>
    <td><a href="<?= e($r['url']) ?>" target="_blank" rel="noopener" class="t"><?= e(str_limit($path, 48)) ?></a><div class="sub"><?= e($r['page_type']) ?><?= $r['robots'] && str_starts_with($r['robots'], 'noindex') ? ' · noindex' : '' ?><?= $r['ld_types'] ? ' · ' . e(str_replace(',', ', ', $r['ld_types'])) : '' ?></div></td>
    <td class="sub" style="max-width:260px"><?= e((string) $r['title']) ?></td><td><?= $len($r['title'], SeoAudit::TITLE_MIN, SeoAudit::TITLE_MAX) ?></td>
    <td class="sub" style="max-width:300px"><?= e(str_limit((string) $r['description'], 120)) ?></td><td><?= $len($r['description'], SeoAudit::DESC_MIN, SeoAudit::DESC_MAX) ?></td>
    <td><?= (int) $r['h1_count'] === 1 ? '<span class="tag tag--green">1</span>' : '<span class="tag tag--red">' . (int) $r['h1_count'] . '</span>' ?></td>
    <td class="small"><?php foreach (array_filter(explode(',', (string) $r['issues'])) as $c): ?><div><?= e(SeoAudit::ISSUES[$c] ?? $c) ?><?= $c === 'img_alt' ? ' (' . (int) $r['img_no_alt'] . ')' : '' ?></div><?php endforeach; ?></td>
    <td><a class="btn btn--sm" href="<?= e(admin_url('seo/edit?path=' . rawurlencode($path))) ?>">Edit SEO</a></td>
  </tr><?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="8" class="muted"><?= $total ? 'No pages match. Tick “Include pages without issues” to see every page.' : 'Run the SEO check to see every page here.' ?></td></tr><?php endif; ?>
  </tbody>
</table></div>
<?= a_pager($pg) ?>
