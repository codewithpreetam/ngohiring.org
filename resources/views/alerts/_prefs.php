<?php
/** Shared preference fields. @var array $a (alert row) @var array $categories */
use App\Services\AlertService;
use App\Services\JobQuery;
$sel = static fn (string $col) => array_filter(explode(',', (string) ($a[$col] ?? '')));
$uid = 'p' . (int) ($a['id'] ?? 0);
?>
<div class="field"><label for="<?= $uid ?>-pos">Job positions <span class="muted small">(up to 10)</span></label>
  <input class="input in" id="<?= $uid ?>-pos" name="positions" maxlength="500" list="<?= $uid ?>-sg" value="<?= e((string) ($a['positions'] ?? '')) ?>" placeholder="e.g. Programme Manager, M&amp;E Officer" data-tags>
  <datalist id="<?= $uid ?>-sg"><?php foreach (AlertService::POSITION_SUGGESTIONS as $sg): ?><option value="<?= e($sg) ?>"><?php endforeach; ?></datalist></div>
<div class="field"><label for="<?= $uid ?>-kw">Other keywords</label><input class="input in" id="<?= $uid ?>-kw" name="keywords" maxlength="255" value="<?= e((string) ($a['keywords'] ?? '')) ?>" data-tags></div>
<div class="field"><span class="label">Opportunity types</span><div class="pills"><?php foreach (AlertService::OPP_TYPES as $k => $l): ?><label class="pill-check"><input type="checkbox" name="opportunity_types[]" value="<?= e($k) ?>" <?= in_array($k, $sel('opportunity_types'), true) ? 'checked' : '' ?>><span><?= e($l) ?></span></label><?php endforeach; ?></div></div>
<div class="field"><span class="label">Cause areas</span><div class="pills"><?php foreach ($categories as $c): ?><label class="pill-check"><input type="checkbox" name="categories[]" value="<?= e($c['slug']) ?>" <?= in_array($c['slug'], $sel('categories'), true) ? 'checked' : '' ?>><span><?= e($c['name']) ?></span></label><?php endforeach; ?></div></div>
<div class="field"><label for="<?= $uid ?>-loc">Locations</label><input class="input in" id="<?= $uid ?>-loc" name="locations" maxlength="400" value="<?= e(str_replace(',', ', ', (string) ($a['locations'] ?? ''))) ?>" placeholder="e.g. Delhi, Mumbai, Remote"></div>
<div class="field"><span class="label">Work mode</span><div class="pills"><?php foreach (JobQuery::MODES as $k => $l): ?><label class="pill-check"><input type="checkbox" name="work_modes[]" value="<?= e($k) ?>" <?= in_array($k, $sel('work_modes'), true) ? 'checked' : '' ?>><span><?= e($l) ?></span></label><?php endforeach; ?></div></div>
<div class="field"><label for="<?= $uid ?>-exp">Experience</label><select class="select in" id="<?= $uid ?>-exp" name="experience"><option value="">Any experience</option><?php foreach (JobQuery::EXPERIENCE as $k => [$l]): ?><option value="<?= e($k) ?>" <?= ($a['experience'] ?? '') === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>