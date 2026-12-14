<?php $id = (int) $post['id']; ?>
<form method="post" action="<?= e(admin_url('posts/save')) ?>" class="split" data-dirty>
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= $id ?>">
  <div>
    <div class="card">
      <?= a_input('title', 'Title', $post['title'] ?? '', ['required' => true, 'maxlength' => 250]) ?>
      <?= a_input('slug', 'URL slug (optional)', $post['slug'] ?? '', ['maxlength' => 200]) ?>
      <?= a_input('excerpt', 'Excerpt (shown on cards and as default meta description)', $post['excerpt'] ?? '', ['type' => 'textarea', 'rows' => 2, 'maxlength' => 500]) ?>
      <?= a_editor('body', 'Article', $post['body'] ?? '', 'An in-article ad is inserted automatically after the 3rd paragraph when ads are enabled.') ?>
    </div>
    <div class="card">
      <h2>Sources &amp; corrections</h2>
      <div class="row"><?= a_input('source_name', 'Source name (news)', $post['source_name'] ?? '') ?><?= a_input('source_url', 'Source URL', $post['source_url'] ?? '', ['type' => 'url']) ?></div>
      <?= a_input('canonical_url', 'Canonical URL (only if republished from elsewhere)', $post['canonical_url'] ?? '', ['type' => 'url']) ?>
      <?= a_input('correction_note', 'Correction note (shown under the article)', $post['correction_note'] ?? '', ['type' => 'textarea', 'rows' => 2]) ?>
    </div>
    <div class="card">
      <h2>SEO</h2>
      <?= a_input('seo_title', 'SEO title', $post['seo_title'] ?? '', ['maxlength' => 200]) ?>
      <?= a_input('seo_description', 'Meta description', $post['seo_description'] ?? '', ['type' => 'textarea', 'rows' => 2, 'maxlength' => 320]) ?>
      <?php if (!empty($post['slug'])): ?><p class="hint"><a href="<?= e(admin_url('seo/edit?path=' . rawurlencode('/' . (($post['type'] ?? '') === 'news' ? 'news' : 'blog') . '/' . $post['slug']))) ?>">More SEO options</a>: H1, robots, canonical, social sharing image, focus keyword, custom schema and a Google preview.</p><?php endif; ?>
    </div>
  </div>
  <div>
    <div class="card">
      <h2>Publish</h2>
      <?= a_input('type', 'Type', $post['type'], ['type' => 'select', 'options' => ['blog' => 'Blog post', 'news' => 'News article']]) ?>
      <?= a_input('status', 'Status', $post['status'], ['type' => 'select', 'options' => $statuses]) ?>
      <?= a_input('publish_at', 'Publish date / time (IST)', a_dtlocal($post['publish_at'] ?? null), ['type' => 'datetime-local']) ?>
      <?= a_input('is_featured', 'Featured', $post['is_featured'] ?? 0, ['type' => 'checkbox']) ?>
      <button class="btn btn--primary" type="submit"><?= icon('check') ?> Save</button>
      <?php if ($id && $post['status'] === 'published'): ?><a class="btn" target="_blank" rel="noopener" href="<?= e(url(($post['type'] === 'blog' ? 'blog/' : 'news/') . $post['slug'])) ?>">View <?= icon('external') ?></a><?php endif; ?>
    </div>
    <div class="card">
      <h2>Organise</h2>
      <?= a_input('author_name', 'Author', $post['author_name'] ?? '', ['maxlength' => 120]) ?>
      <div class="fld"><label for="f-cat">Category</label><select class="in" id="f-cat" name="category_id"><option value="">—</option><?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>" <?= (int) ($post['category_id'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
      <?= a_input('tags', 'Tags (comma separated)', $tags, ['maxlength' => 500]) ?>
      <div class="fld"><label for="f-featured_image">Featured image URL</label><div style="display:flex;gap:6px"><input class="in" id="f-featured_image" name="featured_image" value="<?= e($post['featured_image'] ?? '') ?>"><button class="btn btn--sm" type="button" data-pick-image="#f-featured_image">Choose</button></div></div>
    </div>
    <?php if ($revisions): ?><div class="card"><h2>History</h2><ul class="list small"><?php foreach ($revisions as $r): ?><li><span><?= e(format_date($r['created_at'], 'j M, H:i')) ?> · <?= e($r['name'] ?? '') ?></span><button class="btn btn--sm" type="submit" form="restore-<?= (int) $r['id'] ?>">Restore</button></li><?php endforeach; ?></ul></div><?php endif; ?>
  </div>
</form>
<?php foreach ($revisions as $r): ?><form id="restore-<?= (int) $r['id'] ?>" method="post" action="<?= e(admin_url('posts/' . $id . '/restore/' . $r['id'])) ?>" data-confirm="Restore this version?"><?= csrf_field() ?></form><?php endforeach; ?>
