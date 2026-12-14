<?php
/** @var string $path @var array $o @var ?array $auto @var array $robots @var array $types */
$host = parse_url(base_url(), PHP_URL_HOST);
$autoTitle = (string) ($auto['title'] ?? '');
$autoDesc = (string) ($auto['description'] ?? '');
$v = static fn (string $k) => (string) ($o[$k] ?? '');
?>
<div class="toolbar"><p class="muted grow" style="margin:0"><a href="<?= e(admin_url('seo')) ?>">← SEO</a> · <a href="<?= e(url(ltrim($path, '/'))) ?>" target="_blank" rel="noopener"><?= e(url(ltrim($path, '/'))) ?></a></p></div>
<div class="split">
  <form method="post" action="<?= e(admin_url('seo/edit')) ?>" class="card" data-dirty data-serp-form>
    <?= csrf_field() ?><input type="hidden" name="path" value="<?= e($path) ?>">
    <p class="hint" style="margin-top:0">Leave a field empty to keep the automatic value (shown as the placeholder). Your values apply to page 1 of this URL.</p>
    <?= a_input('seo_title', 'SEO title', $v('title'), ['maxlength' => 200, 'placeholder' => $autoTitle ?: 'Automatic', 'hint' => '“| ' . e(App\Services\Seo::brand()) . '” is added when it fits.']) ?>
    <?= a_input('seo_description', 'Meta description', $v('description'), ['type' => 'textarea', 'rows' => 3, 'maxlength' => 320, 'placeholder' => $autoDesc ?: 'Automatic']) ?>
    <?= a_input('seo_h1', 'H1 heading', $v('h1'), ['maxlength' => 200, 'placeholder' => (string) ($auto['h1'] ?? 'Automatic'), 'hint' => 'The main heading on the page. Works on the homepage, job landing pages, organisation and listing pages.']) ?>
    <?= a_input('focus_keyword', 'Focus keyword (for your guidance only; not shown to Google)', $v('focus_keyword'), ['maxlength' => 100, 'placeholder' => 'e.g. NGO jobs in Delhi']) ?>
    <div class="small" data-focus-check></div>
    <?= a_input('intro', 'Introduction shown above the listings (optional)', $v('intro'), ['type' => 'textarea', 'rows' => 4, 'hint' => 'A few useful sentences about this page: what kinds of roles, who hires, how to apply. Simple HTML (paragraphs, links, lists) is allowed. Job landing pages with an introduction are indexed even when they have only one live job.']) ?>
    <?= a_input('robots', 'Search engines', $v('robots'), ['type' => 'select', 'options' => $robots, 'hint' => 'Automatic: indexed when the page is useful (enough live jobs or real content), hidden otherwise.']) ?>
    <?= a_input('canonical_url', 'Canonical URL (optional)', $v('canonical_url'), ['maxlength' => 500, 'placeholder' => url(ltrim($path, '/')), 'hint' => 'Only if this page duplicates another one. A different canonical also removes this page from the sitemap.']) ?>
    <details style="margin:10px 0"><summary><b>Social sharing (Facebook, LinkedIn, WhatsApp, X)</b></summary>
      <?= a_input('seo_og_title', 'Share title', $v('og_title'), ['maxlength' => 200, 'placeholder' => 'Same as SEO title']) ?>
      <?= a_input('seo_og_description', 'Share description', $v('og_description'), ['type' => 'textarea', 'rows' => 2, 'maxlength' => 320, 'placeholder' => 'Same as meta description']) ?>
      <?= a_input('og_image', 'Share image URL (1200×630 recommended)', $v('og_image'), ['maxlength' => 500, 'placeholder' => 'Default share image']) ?>
    </details>
    <details style="margin:10px 0"><summary><b>Custom structured data (advanced)</b></summary>
      <?= a_input('schema_json', 'One JSON-LD object', $v('schema_json'), ['type' => 'textarea', 'rows' => 8, 'hint' => 'Allowed types: ' . e(implode(', ', $types)) . '. Added next to the automatic data. Only describe what is really on the page; Google penalises misleading markup. JobPosting data is automatic on job pages and cannot be added here.']) ?>
    </details>
    <div style="display:flex;gap:8px;flex-wrap:wrap"><button class="btn btn--primary" type="submit"><?= icon('check') ?> Save</button></div>
  </form>
  <div>
    <div class="card">
      <h2>Google preview</h2>
      <div class="preview-snippet" data-serp data-auto-title="<?= e($autoTitle) ?>" data-auto-desc="<?= e($autoDesc) ?>" data-brand="<?= e(App\Services\Seo::brand()) ?>">
        <div class="u"><?= e($host . ($path === '/' ? '' : ' › ' . trim(str_replace('/', ' › ', $path), ' ›'))) ?></div>
        <div class="t" data-serp-title><?= e($v('title') ?: $autoTitle) ?></div>
        <div class="d" data-serp-desc><?= e(str_limit($v('description') ?: $autoDesc, 160)) ?></div>
      </div>
      <p class="hint" style="margin-top:8px">An approximation: Google may shorten or rewrite titles and descriptions.</p>
    </div>
    <div class="card">
      <h2>What search engines see now</h2>
      <?php if ($auto): ?>
        <ul class="small" style="padding-left:18px;line-height:1.7;margin:0">
          <li>Checked <?= e(time_ago($auto['checked_at'])) ?> · HTTP <?= (int) $auto['status_code'] ?> · <?= $auto['in_sitemap'] ? 'in the sitemap' : 'not in the sitemap' ?></li>
          <li>Robots: <code><?= e((string) $auto['robots']) ?></code></li>
          <li>Canonical: <code><?= e((string) $auto['canonical']) ?></code></li>
          <li>H1 headings: <?= (int) $auto['h1_count'] ?><?= $auto['h1'] ? ' – “' . e($auto['h1']) . '”' : '' ?></li>
          <li>Structured data: <?= e(str_replace(',', ', ', (string) $auto['ld_types'])) ?: 'none' ?></li>
          <?php foreach (array_filter(explode(',', (string) $auto['issues'])) as $c): ?><li class="text-red"><?= e(App\Services\SeoAudit::ISSUES[$c] ?? $c) ?></li><?php endforeach; ?>
        </ul>
      <?php else: ?><p class="small muted">This page was not in the last SEO check. Save, then run the check from the SEO page to see the result.</p><?php endif; ?>
    </div>
    <?php if ($o): ?>
      <form method="post" action="<?= e(admin_url('seo/delete')) ?>" class="card" onsubmit="return confirm('Remove all custom SEO for this page and go back to automatic?')"><?= csrf_field() ?><input type="hidden" name="path" value="<?= e($path) ?>"><button class="btn btn--danger btn--sm" type="submit">Reset to automatic</button></form>
    <?php endif; ?>
  </div>
</div>
