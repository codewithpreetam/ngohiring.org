<div class="tabs"><a href="<?= e(admin_url('alerts')) ?>">Subscribers</a><a href="<?= e(admin_url('alerts/design')) ?>" class="is-active">Email design</a></div>
<div class="split">
  <form method="post" action="<?= e(admin_url('alerts/design')) ?>" class="card" data-dirty>
    <?= csrf_field() ?>
    <h2>Alert digest email</h2>
    <p class="small muted">Changes apply to every automatic digest from the next run. Placeholders: <code>{name}</code> first name, <code>{count}</code> number of opportunities, <code>{site}</code> site name, <code>{until}</code> alert end date.</p>
    <?= a_input('alert_email_subject', 'Subject line', $v['alert_email_subject'], ['required' => true, 'maxlength' => 200]) ?>
    <?= a_input('alert_email_heading', 'Heading', $v['alert_email_heading'], ['maxlength' => 120]) ?>
    <?= a_input('alert_email_intro', 'Intro line', $v['alert_email_intro'], ['type' => 'textarea', 'rows' => 2, 'maxlength' => 300]) ?>
    <div class="row">
      <div class="fld"><label for="f-accent">Accent colour</label><input class="in" id="f-accent" type="color" name="alert_email_accent" value="<?= e($v['alert_email_accent']) ?>" style="height:42px;padding:4px"></div>
      <?= a_input('alert_email_max_items', 'Max jobs per email', $v['alert_email_max_items'], ['type' => 'number', 'min' => 5, 'max' => 60]) ?>
    </div>
    <div class="row">
      <?= a_input('alert_email_cta_label', 'Button text (empty = no button)', $v['alert_email_cta_label'], ['maxlength' => 40]) ?>
      <?= a_input('alert_email_cta_url', 'Button link (empty = latest jobs)', $v['alert_email_cta_url'], ['type' => 'url']) ?>
    </div>
    <?= a_editor('alert_email_promo_html', 'Extra block — announcement, sponsor, course, webinar (optional)', $v['alert_email_promo_html'], 'Add anything new here, like a newsletter section: text, links, images. Leave empty to hide it.') ?>
    <?= a_input('alert_email_promo_position', 'Show the extra block', $v['alert_email_promo_position'], ['type' => 'select', 'options' => ['bottom' => 'After the jobs', 'top' => 'Before the jobs']]) ?>
    <?= a_input('alert_email_footer_note', 'Footer note (optional)', $v['alert_email_footer_note'], ['maxlength' => 300, 'placeholder' => 'e.g. Reply to this email to tell us what you want more of.']) ?>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
      <button class="btn btn--primary" type="submit" name="action" value="save"><?= icon('check') ?> Save design</button>
      <button class="btn" type="submit" name="action" value="test"><?= icon('mail') ?> Save &amp; send me a test</button>
      <button class="btn btn--danger" type="submit" name="action" value="reset" formnovalidate data-confirm="Reset the alert email to the default design?">Reset to default</button>
    </div>
  </form>
  <div class="card">
    <div class="card__head"><h2>Preview</h2><a class="small" href="<?= e(admin_url('alerts/design/preview')) ?>" target="_blank">Open full size</a></div>
    <p class="small muted">Sample digest with the latest jobs. Save to refresh.</p>
    <iframe src="<?= e(admin_url('alerts/design/preview')) ?>" title="Alert email preview" style="width:100%;height:760px;border:1px solid var(--line);border-radius:10px;background:#fff" loading="lazy"></iframe>
  </div>
</div>
