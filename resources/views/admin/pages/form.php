<?php
use App\Services\JobQuery;
/** @var array $page @var array $categories */
?>
<form method="post" action="<?= e(admin_url('pages/save')) ?>" class="nlb" data-dirty>
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= (int) $page['id'] ?>">
  <div class="nlb__main">
    <div class="card">
      <?= a_input('title', 'Page title', $page['title'], ['required' => true, 'maxlength' => 200]) ?>
      <?php if (!$page['id']): ?><?= a_input('slug', 'URL slug', '', ['maxlength' => 120, 'hint' => 'e.g. faq → /faq. Cannot be changed later.']) ?><?php else: ?><p class="small muted" style="margin:0">URL: <a href="<?= e(url($page['slug'])) ?>" target="_blank" rel="noopener">/<?= e($page['slug']) ?> ↗</a></p><?php endif; ?>
    </div>

    <div class="card bb" data-blocks="page" data-preview-url="<?= e(admin_url('pages/preview')) ?>"
         data-cats="<?= e(json_encode(array_map(static fn ($r) => [$r['slug'], $r['name']], $categories))) ?>" data-jtypes="<?= e(json_encode(JobQuery::TYPES)) ?>">
      <div class="bb__head"><h2>Page content</h2><span class="sub">Build the page from sections: headings, text, images, columns, buttons, custom code and live job lists · drag ⋮⋮ to reorder</span></div>
      <div class="bb__list" data-blocks-list></div>
      <div class="bb__add"><button type="button" class="btn" data-blocks-add>+ Add a section</button><div class="bb__menu" data-blocks-menu hidden></div></div>
      <textarea name="blocks" data-blocks-src hidden><?= e((string) $page['blocks']) ?></textarea>
    </div>

    <div class="card">
      <h2>SEO &amp; display</h2>
      <?= a_input('seo_title', 'SEO title', $page['seo_title'] ?? '', ['maxlength' => 200]) ?>
      <?= a_input('seo_description', 'Meta description', $page['seo_description'] ?? '', ['type' => 'textarea', 'rows' => 3, 'maxlength' => 320]) ?>
      <?php if (!empty($page['slug'])): ?><p class="hint"><a href="<?= e(admin_url('seo/edit?path=' . rawurlencode('/' . $page['slug']))) ?>">More SEO options</a>: H1, robots, canonical, social sharing image, focus keyword, custom schema and a Google preview.</p><?php endif; ?>
      <?= a_input('show_in_footer', 'Show in footer', $page['show_in_footer'] ?? 0, ['type' => 'checkbox']) ?>
      <div class="nl-row"><button class="btn btn--primary" type="submit"><?= icon('check') ?> Save page</button><?php if ($page['id']): ?><a class="btn" href="<?= e(url($page['slug'])) ?>" target="_blank" rel="noopener">View live page ↗</a><?php endif; ?></div>
      <p class="hint" style="margin-top:12px">Custom code can embed YouTube, Google Maps or forms (https iframes). Scripts are removed for security. Legal pages are templates — please have them reviewed.</p>
    </div>
  </div>

  <aside class="nlb__preview card">
    <div class="pv__bar">
      <strong>Live preview</strong>
      <span class="pv__seg" role="group" aria-label="Preview size"><button type="button" class="is-on" data-pv="desktop">Desktop</button><button type="button" data-pv="mobile">Mobile</button></span>
      <button type="button" class="btn btn--sm" data-pv-refresh title="Refresh preview">↻ Refresh</button>
    </div>
    <div class="pv__stage"><iframe data-preview-frame title="Page preview"></iframe></div>
  </aside>
</form>
