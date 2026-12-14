<?php
use App\Services\JobQuery;
$j = $job;
$id = (int) $j['id'];
$overrides = json_decode((string) ($j['admin_overrides'] ?? ''), true) ?: [];
?>
<?php if ($id && ($j['posting_type'] ?? '') === 'automated'): ?>
  <div class="notice notice--info"><?= icon('info') ?><div>This job was collected automatically. Fields you change here are protected from being overwritten by the next scraper run<?= $overrides ? ' (currently protected: <strong>' . e(implode(', ', $overrides)) . '</strong>)' : '' ?>.</div></div>
<?php endif; ?>
<form method="post" action="<?= e(admin_url('jobs/save')) ?>" class="split" data-dirty>
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= $id ?>">
  <div>
    <div class="card">
      <?= a_input('title', 'Job title', $j['title'] ?? '', ['required' => true, 'maxlength' => 250, 'placeholder' => 'e.g. Programme Manager – Education']) ?>
      <div class="row">
        <div class="fld"><label for="f-org_name">Organisation <b class="req">*</b></label><input class="in" id="f-org_name" name="org_name" list="orgs" value="<?= e($j['org_name'] ?? '') ?>" required maxlength="200"><datalist id="orgs"><?php foreach ($orgs as $o): ?><option value="<?= e($o) ?>"><?php endforeach; ?></datalist><small class="hint">Pick an existing organisation or type a new name — it is created automatically.</small></div>
        <?= a_input('employment_type', 'Employment type', $j['employment_type'] ?? '', ['type' => 'select', 'options' => ['' => '— Not specified —'] + JobQuery::TYPES]) ?>
      </div>
      <?= a_editor('description', 'Job description', $j['description'] ?? '', 'Use headings for “Responsibilities”, “Requirements”, “How to apply”. Pasted formatting is cleaned automatically. Google needs at least 80 characters to show the job in search.') ?>
      <?= a_input('summary', 'Short summary (shown on cards / when full description is not permitted)', $j['summary'] ?? '', ['type' => 'textarea', 'rows' => 3, 'maxlength' => 1000]) ?>
    </div>
    <div class="card">
      <h2>Location &amp; work mode</h2>
      <div class="row">
        <?= a_input('city', 'City', $j['city'] ?? '', ['maxlength' => 100, 'placeholder' => 'e.g. New Delhi']) ?>
        <?= a_input('state', 'State / region', $j['state'] ?? '', ['maxlength' => 100, 'hint' => 'Auto-filled for Indian cities']) ?>
        <div class="fld"><label for="f-cc">Country</label><select class="in" id="f-cc" name="country_code"><option value="">—</option><?php foreach ($countries as $c): ?><option value="<?= e($c['code']) ?>" <?= ($j['country_code'] ?? '') === $c['code'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
        <?= a_input('work_mode', 'Work mode', $j['work_mode'] ?? '', ['type' => 'select', 'options' => ['' => '— Not specified —'] + JobQuery::MODES]) ?>
      </div>
    </div>
    <div class="card">
      <h2>Experience, salary &amp; application</h2>
      <div class="row">
        <?= a_input('experience_text', 'Experience (display)', $j['experience_text'] ?? '', ['placeholder' => 'e.g. 3–5 years']) ?>
        <?= a_input('experience_min', 'Min years', $j['experience_min'] ?? '', ['type' => 'number', 'min' => 0, 'max' => 50]) ?>
        <?= a_input('experience_max', 'Max years', $j['experience_max'] ?? '', ['type' => 'number', 'min' => 0, 'max' => 50]) ?>
        <?= a_input('education', 'Education', $j['education'] ?? '', ['placeholder' => 'e.g. MSW / MA Development Studies']) ?>
      </div>
      <div class="row">
        <?= a_input('salary_min', 'Salary from', $j['salary_min'] ?? '', ['type' => 'number', 'min' => 0, 'step' => 'any']) ?>
        <?= a_input('salary_max', 'Salary to', $j['salary_max'] ?? '', ['type' => 'number', 'min' => 0, 'step' => 'any']) ?>
        <?= a_input('salary_currency', 'Currency', $j['salary_currency'] ?? 'INR', ['maxlength' => 3, 'pattern' => '[A-Za-z]{3}']) ?>
        <?= a_input('salary_unit', 'Per', $j['salary_unit'] ?? 'YEAR', ['type' => 'select', 'options' => ['YEAR' => 'Year', 'MONTH' => 'Month', 'WEEK' => 'Week', 'DAY' => 'Day', 'HOUR' => 'Hour']]) ?>
      </div>
      <p class="hint" style="margin-top:-6px">Leave salary empty if the employer didn't publish it — never estimate.</p>
      <div class="row">
        <?= a_input('apply_url', 'Apply URL', $j['apply_url'] ?? '', ['type' => 'url', 'placeholder' => 'https://…']) ?>
        <?= a_input('apply_email', 'Or apply by email', $j['apply_email'] ?? '', ['type' => 'email']) ?>
        <?= a_input('vacancies', 'Openings', $j['vacancies'] ?? '', ['type' => 'number', 'min' => 1]) ?>
      </div>
      <div class="row">
        <?= a_input('date_posted', 'Date posted (IST)', a_dtlocal($j['date_posted'] ?? null), ['type' => 'datetime-local']) ?>
        <?= a_input('valid_through', 'Application deadline (IST)', a_dtlocal($j['valid_through'] ?? null), ['type' => 'datetime-local', 'hint' => 'Only if the employer stated one. The job expires automatically afterwards.']) ?>
      </div>
    </div>
    <div class="card">
      <h2>SEO</h2>
      <?= a_input('seo_title', 'SEO title (optional)', $j['seo_title'] ?? '', ['maxlength' => 200, 'hint' => 'Default: “Title at Organisation, City”']) ?>
      <?= a_input('seo_description', 'Meta description (optional)', $j['seo_description'] ?? '', ['type' => 'textarea', 'rows' => 2, 'maxlength' => 320]) ?>
      <?php if (!empty($j['slug'])): ?><p class="hint"><a href="<?= e(admin_url('seo/edit?path=' . rawurlencode('/jobs/' . $j['slug']))) ?>">More SEO options</a>: H1, robots, canonical, social sharing image, focus keyword, custom schema and a Google preview.</p><?php endif; ?>
      <div class="preview-snippet" data-snippet><div class="u"><?= e(parse_url(base_url(), PHP_URL_HOST)) ?> › jobs</div><div class="t" data-snippet-title><?= e(($j['seo_title'] ?? '') ?: (($j['title'] ?? 'Job title') . ' at ' . ($j['org_name'] ?? 'Organisation'))) ?></div><div class="d" data-snippet-desc><?= e(($j['seo_description'] ?? '') ?: str_limit(($j['summary'] ?? '') ?: plain_text((string) ($j['description'] ?? '')), 155)) ?></div></div>
    </div>
  </div>
  <div>
    <div class="card">
      <h2>Publish</h2>
      <?= a_input('status', 'Status', $j['status'] ?? 'draft', ['type' => 'select', 'options' => $statuses]) ?>
      <?= a_input('publish_at', 'Publish at (for “Scheduled”)', a_dtlocal($j['publish_at'] ?? null), ['type' => 'datetime-local']) ?>
      <?= a_input('closed_reason', 'Closed reason (for Closed/Expired)', $j['closed_reason'] ?? '', ['maxlength' => 200]) ?>
      <?= a_input('is_featured', 'Featured (pinned, highlighted)', $j['is_featured'] ?? 0, ['type' => 'checkbox']) ?>
      <?= a_input('is_urgent', 'Urgent hiring badge', $j['is_urgent'] ?? 0, ['type' => 'checkbox']) ?>
      <?= a_input('full_description_allowed', 'Full description may be shown (we have permission)', $j['full_description_allowed'] ?? 1, ['type' => 'checkbox', 'hint' => 'Off = show summary + link to the source only, and no Google JobPosting markup.']) ?>
      <div class="actions" style="position:static;padding:0">
        <button class="btn btn--primary" type="submit"><?= icon('check') ?> Save job</button>
        <?php if ($id && in_array($j['status'], ['published', 'expired', 'closed'], true)): ?><a class="btn" href="<?= e(url('jobs/' . $j['slug'])) ?>" target="_blank" rel="noopener">View <?= icon('external') ?></a><?php endif; ?>
      </div>
      <?php if ($id): ?><p class="small muted" style="margin:12px 0 0"><?= ucfirst(e($j['posting_type'])) ?> · created <?= e(format_date($j['created_at'], 'j M Y H:i')) ?> · updated <?= e(time_ago($j['updated_at'])) ?> · <?= (int) $j['views'] ?> views · <?= (int) $j['apply_clicks'] ?> apply clicks</p><?php endif; ?>
    </div>
    <div class="card">
      <h2>Categories</h2>
      <div class="checks" style="grid-template-columns:1fr">
        <?php foreach ($categories as $c): ?><label><input type="checkbox" name="categories[]" value="<?= (int) $c['id'] ?>" <?= in_array((int) $c['id'], $catIds, true) ? 'checked' : '' ?>> <?= e($c['name']) ?></label><?php endforeach; ?>
      </div>
      <p class="hint">Leave all unticked to categorise automatically from the title and description.</p>
    </div>
    <?php if ($eligibility): ?>
    <div class="card">
      <h2>Google for Jobs eligibility</h2>
      <ul class="list check-list small"><?php foreach ($eligibility as $label => $ok): ?><li><span class="<?= $ok ? 'ok' : 'bad' ?>"><?= $ok ? '✔' : '✘' ?></span> <?= e($label) ?></li><?php endforeach; ?></ul>
      <p class="hint"><?= !in_array(false, $eligibility, true) ? 'JobPosting structured data is added to this page.' : 'Structured data is withheld until every check passes (keeps your site compliant with Google’s policies).' ?></p>
    </div>
    <?php endif; ?>
    <?php if ($sources): ?>
    <div class="card"><h2>Sources</h2><ul class="list small"><?php foreach ($sources as $s): ?><li><span><?= e($s['name']) ?><br><a href="<?= e($s['source_url']) ?>" target="_blank" rel="noopener nofollow" class="sub"><?= e(str_limit($s['source_url'], 50)) ?></a></span><span class="sub nowrap">seen <?= e(time_ago($s['last_seen_at'])) ?></span></li><?php endforeach; ?></ul></div>
    <?php endif; ?>
    <?php if ($reports): ?>
    <div class="card"><h2>Reports (<?= count($reports) ?>)</h2><ul class="list small"><?php foreach ($reports as $r): ?><li><span><strong><?= e($r['reason']) ?></strong> <?= e(str_limit((string) $r['details'], 80)) ?></span><?= a_status($r['status']) ?></li><?php endforeach; ?></ul><a class="small" href="<?= e(admin_url('reports')) ?>">Manage reports →</a></div>
    <?php endif; ?>
  </div>
</form>
<?php if ($revisions): ?>
<div class="card" style="max-width:calc(100% - 338px)">
  <h2>Revision history</h2>
  <ul class="list small"><?php foreach ($revisions as $r): ?><li><span>Saved <?= e(format_date($r['created_at'], 'j M Y, H:i')) ?> by <?= e($r['name'] ?? 'system') ?></span><form method="post" action="<?= e(admin_url('jobs/' . $id . '/restore/' . $r['id'])) ?>" data-confirm="Restore this earlier version? The current version is kept in history."><?= csrf_field() ?><button class="btn btn--sm" type="submit">Restore</button></form></li><?php endforeach; ?></ul>
</div>
<?php endif; ?>
