<?php $id = (int) $o['id']; $types = opportunity_types(); ?>
<form method="post" action="<?= e(admin_url('opportunities/save')) ?>" class="split" data-dirty>
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= $id ?>">
  <div>
    <div class="card">
      <div class="row">
        <?= a_input('type', 'Type', $o['type'], ['type' => 'select', 'options' => array_map(static fn ($t) => $t['single'], $types)]) ?>
        <?= a_input('provider', 'Provider / organisation', $o['provider'] ?? '', ['maxlength' => 200]) ?>
      </div>
      <?= a_input('title', 'Title', $o['title'] ?? '', ['required' => true, 'maxlength' => 250]) ?>
      <?= a_input('slug', 'URL slug (optional)', $o['slug'] ?? '', ['maxlength' => 200, 'hint' => 'Leave empty to generate from the title.']) ?>
      <?= a_input('overview', 'Overview (1–3 sentences, shown on cards and in search results)', $o['overview'] ?? '', ['type' => 'textarea', 'rows' => 3, 'maxlength' => 1000]) ?>
      <?= a_editor('description', 'Full details', $o['description'] ?? '') ?>
      <?= a_editor('eligibility', 'Eligibility', $o['eligibility'] ?? '') ?>
      <?= a_editor('benefits', 'Benefits / award', $o['benefits'] ?? '') ?>
      <?= a_editor('beneficiaries', 'Who can benefit (for schemes)', $o['beneficiaries'] ?? '') ?>
    </div>
    <div class="card">
      <h2>Key facts</h2>
      <div class="row">
        <?= a_input('funding_amount', 'Funding / award amount', $o['funding_amount'] ?? '', ['type' => 'number', 'step' => 'any', 'min' => 0]) ?>
        <?= a_input('currency', 'Currency', $o['currency'] ?? 'INR', ['maxlength' => 3]) ?>
        <?= a_input('location', 'Location', $o['location'] ?? '', ['placeholder' => 'e.g. India / Online / UK']) ?>
      </div>
      <div class="row">
        <?= a_input('opening_date', 'Opens (IST)', a_dtlocal($o['opening_date'] ?? null), ['type' => 'datetime-local']) ?>
        <?= a_input('deadline', 'Deadline (IST)', a_dtlocal($o['deadline'] ?? null), ['type' => 'datetime-local']) ?>
        <?= a_input('review_date', 'Re-check details on', a_dtlocal($o['review_date'] ?? null), ['type' => 'datetime-local']) ?>
      </div>
      <div class="row">
        <?= a_input('apply_url', 'Official apply URL', $o['apply_url'] ?? '', ['type' => 'url']) ?>
        <?= a_input('source_url', 'Source URL', $o['source_url'] ?? '', ['type' => 'url']) ?>
      </div>
    </div>
    <div class="card">
      <h2>SEO</h2>
      <?= a_input('seo_title', 'SEO title', $o['seo_title'] ?? '', ['maxlength' => 200]) ?>
      <?= a_input('seo_description', 'Meta description', $o['seo_description'] ?? '', ['type' => 'textarea', 'rows' => 2, 'maxlength' => 320]) ?>
      <?php if (!empty($o['slug']) && isset($types[$o['type']])): ?><p class="hint"><a href="<?= e(admin_url('seo/edit?path=' . rawurlencode('/' . ($types[$o['type']]['path'] ?? '') . '/' . $o['slug']))) ?>">More SEO options</a>: H1, robots, canonical, social sharing image, focus keyword, custom schema and a Google preview.</p><?php endif; ?>
    </div>
  </div>
  <div>
    <div class="card">
      <h2>Publish</h2>
      <?= a_input('status', 'Status', $o['status'], ['type' => 'select', 'options' => $statuses]) ?>
      <?= a_input('publish_at', 'Publish at (scheduled)', a_dtlocal($o['publish_at'] ?? null), ['type' => 'datetime-local']) ?>
      <?= a_input('is_featured', 'Featured', $o['is_featured'] ?? 0, ['type' => 'checkbox']) ?>
      <?= a_input('link_org', 'Link to organisation profile', !empty($o['organisation_id']), ['type' => 'checkbox']) ?>
      <button class="btn btn--primary" type="submit"><?= icon('check') ?> Save</button>
      <?php if ($id && $o['status'] === 'published'): ?><a class="btn" target="_blank" rel="noopener" href="<?= e(url($types[$o['type']]['path'] . '/' . $o['slug'])) ?>">View <?= icon('external') ?></a><?php endif; ?>
    </div>
    <div class="card">
      <h2>Organise</h2>
      <div class="fld"><label for="f-cat">Category</label><select class="in" id="f-cat" name="category_id"><option value="">—</option><?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>" <?= (int) ($o['category_id'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
      <?= a_input('tags', 'Tags (comma separated)', $tags, ['maxlength' => 500]) ?>
      <div class="fld"><label for="f-featured_image">Featured image URL</label><div style="display:flex;gap:6px"><input class="in" id="f-featured_image" name="featured_image" value="<?= e($o['featured_image'] ?? '') ?>"><button class="btn btn--sm" type="button" data-pick-image="#f-featured_image">Choose</button></div></div>
    </div>
    <?php if ($revisions): ?><div class="card"><h2>History</h2><ul class="list small"><?php foreach ($revisions as $r): ?><li><span><?= e(format_date($r['created_at'], 'j M, H:i')) ?> · <?= e($r['name'] ?? '') ?></span><button class="btn btn--sm" type="submit" form="restore-<?= (int) $r['id'] ?>">Restore</button></li><?php endforeach; ?></ul></div><?php endif; ?>
  </div>
</form>
<?php foreach ($revisions as $r): ?><form id="restore-<?= (int) $r['id'] ?>" method="post" action="<?= e(admin_url('opportunities/' . $id . '/restore/' . $r['id'])) ?>" data-confirm="Restore this version?"><?= csrf_field() ?></form><?php endforeach; ?>
