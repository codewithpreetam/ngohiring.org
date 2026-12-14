<?php use App\Services\Promotions as PR; $pages = explode(',', (string) $r['pages']); ?>
<p><a href="<?= e(admin_url('promotions')) ?>">← All promotions</a></p>
<form method="post" action="<?= e(admin_url('promotions/save')) ?>" class="split" data-dirty>
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
  <div class="card">
    <h2>Content</h2>
    <?= a_input('title', 'Headline', $r['title'], ['required' => true, 'maxlength' => 160, 'placeholder' => 'e.g. National CSR Summit 2027 · New Delhi']) ?>
    <?= a_input('body', 'Short text (optional)', $r['body'], ['maxlength' => 400, 'placeholder' => 'e.g. Early-bird registrations close 31 January.']) ?>
    <div class="row"><?= a_input('cta_label', 'Button label', $r['cta_label'], ['maxlength' => 40, 'placeholder' => 'Register']) ?><?= a_input('label', 'Tag', $r['label'], ['maxlength' => 30, 'hint' => 'Keep “Sponsored” or “Ad” so visitors know it is paid.']) ?></div>
    <?= a_input('url', 'Link (https://…)', $r['url'], ['type' => 'url', 'maxlength' => 1000, 'hint' => 'Clicks are counted, then visitors go to this link in a new tab (marked rel="sponsored").']) ?>
    <?= a_input('image_url', 'Image URL (optional — used by inline and sidebar formats)', $r['image_url'], ['type' => 'url', 'hint' => 'Upload in <a href="' . e(admin_url('media')) . '">Media library</a> and paste the URL. 16:9 for sidebar, square for inline.']) ?>
    <h2 style="margin-top:18px">Where &amp; when</h2>
    <?= a_input('placement', 'Placement', $r['placement'], ['type' => 'select', 'options' => PR::PLACEMENTS]) ?>
    <div class="fld"><label>Show on</label><div class="checks"><?php foreach (PR::PAGES as $k => $l): ?><label class="chk"><input type="checkbox" name="pages[]" value="<?= e($k) ?>" <?= in_array($k, $pages, true) ? 'checked' : '' ?>> <span><?= e($l) ?></span></label><?php endforeach; ?></div></div>
    <div class="row"><?= a_input('device', 'Devices', $r['device'], ['type' => 'select', 'options' => ['all' => 'Desktop & mobile', 'desktop' => 'Desktop only', 'mobile' => 'Mobile only']]) ?><?= a_input('theme', 'Colour', $r['theme'], ['type' => 'select', 'options' => PR::THEMES]) ?></div>
    <div class="row"><?= a_input('starts_at', 'Start (IST, empty = now)', a_dtlocal($r['starts_at']), ['type' => 'datetime-local']) ?><?= a_input('ends_at', 'End (IST, empty = no end)', a_dtlocal($r['ends_at']), ['type' => 'datetime-local']) ?></div>
    <div class="row"><?= a_input('priority', 'Priority (higher shows first)', $r['priority'], ['type' => 'number', 'min' => -100, 'max' => 100]) ?><div style="padding-top:26px"><?= a_input('dismissible', 'Visitors can close the strip (hidden for 3 days)', (int) $r['dismissible'], ['type' => 'checkbox']) ?></div></div>
  </div>
  <div>
    <div class="card">
      <h2>Publish</h2>
      <?= a_input('status', 'Status', $r['status'], ['type' => 'select', 'options' => ['draft' => 'Draft', 'active' => 'Active (live within its dates)', 'paused' => 'Paused']]) ?>
      <button class="btn btn--primary" type="submit"><?= icon('check') ?> Save promotion</button>
      <?php if ($r['id']): ?><p class="small muted" style="margin-top:12px"><?= number_format((int) $r['impressions']) ?> views · <?= number_format((int) $r['clicks']) ?> clicks</p><?php endif; ?>
    </div>
    <div class="card">
      <h2>Advertiser (internal)</h2>
      <?= a_input('advertiser_name', 'Name / organisation', $r['advertiser_name'], ['maxlength' => 160]) ?>
      <?= a_input('advertiser_email', 'Email', $r['advertiser_email'], ['type' => 'email']) ?>
      <?= a_input('amount', 'Amount charged (₹)', $r['amount'], ['type' => 'number', 'step' => '1']) ?>
      <?= a_input('notes', 'Notes', $r['notes'], ['type' => 'textarea', 'rows' => 3]) ?>
    </div>
  </div>
</form>
