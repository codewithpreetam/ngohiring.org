<?php use App\Core\Auth; ?>
<form method="post" action="<?= e(admin_url('organisations/save')) ?>" enctype="multipart/form-data" class="split" data-dirty>
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= (int) $org['id'] ?>">
  <div class="card">
    <?= a_input('name', 'Name', $org['name'], ['required' => true, 'maxlength' => 200]) ?>
    <div class="row">
      <?= a_input('org_type', 'Type', $org['org_type'] ?? '', ['type' => 'select', 'options' => ['' => '—', 'NGO' => 'NGO', 'Foundation' => 'Foundation', 'CSR' => 'CSR / Corporate foundation', 'Social enterprise' => 'Social enterprise', 'International NGO' => 'International NGO', 'UN / Multilateral' => 'UN / Multilateral', 'Government' => 'Government', 'Research institute' => 'Research institute', 'Consulting' => 'Consulting firm', 'Other' => 'Other']]) ?>
      <?= a_input('city', 'Headquarters city', $org['city'] ?? '') ?>
      <div class="fld"><label for="f-cc">Country</label><select class="in" id="f-cc" name="country_code"><option value="">—</option><?php foreach ($countries as $c): ?><option value="<?= e($c['code']) ?>" <?= ($org['country_code'] ?? '') === $c['code'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="row"><?= a_input('website', 'Website', $org['website'] ?? '', ['type' => 'url']) ?><?= a_input('linkedin_url', 'LinkedIn page', $org['linkedin_url'] ?? '', ['type' => 'url']) ?></div>
    <?= a_input('description', 'About (plain text)', $org['description'] ?? '', ['type' => 'textarea', 'rows' => 6, 'maxlength' => 5000]) ?>
  </div>
  <div>
    <div class="card">
      <h2>Logo</h2>
      <?php if (!empty($org['logo_url'])): ?><img src="<?= e($org['logo_url']) ?>" alt="" style="max-width:140px;max-height:90px;border:1px solid var(--line);border-radius:10px;padding:6px;background:#fff;margin-bottom:10px"><?php endif; ?>
      <div class="fld"><label for="f-logo">Upload (PNG/JPG/WebP, max 2 MB)</label><input class="in" id="f-logo" type="file" name="logo" accept="image/png,image/jpeg,image/webp"></div>
      <?= a_input('logo_url', 'or logo URL', $org['logo_url'] ?? '', ['type' => 'url']) ?>
    </div>
    <div class="card">
      <?= a_input('is_verified', 'Verified employer', $org['is_verified'] ?? 0, ['type' => 'checkbox']) ?>
      <?= a_input('is_featured', 'Featured on homepage', $org['is_featured'] ?? 0, ['type' => 'checkbox']) ?>
      <button class="btn btn--primary" type="submit"><?= icon('check') ?> Save</button>
      <?php if ($org['id']): ?><a class="btn" target="_blank" rel="noopener" href="<?= e(url('organisations/' . $org['slug'])) ?>">View <?= icon('external') ?></a><?php endif; ?>
    </div>
  </div>
</form>
<?php if ($org['id'] && Auth::can('content.delete')): ?>
<form method="post" action="<?= e(admin_url('organisations/' . $org['id'] . '/delete')) ?>" data-confirm="Delete this organisation?"><?= csrf_field() ?><button class="btn btn--sm btn--danger" type="submit">Delete organisation</button></form>
<?php endif; ?>
