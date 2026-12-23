<?php
use App\Services\CandidateProfile as CP;
use App\Services\JobQuery;
$myCats = App\Services\CandidateService::cats($me);
$myModes = array_filter(explode(',', (string) $me['work_modes']));
$prefs = CP::prefs($me);
$langs = CP::list($me, 'languages_list');
if (!$langs && $me['languages']) {
    $langs = array_map(static fn ($l) => ['name' => trim($l), 'level' => 'professional'], array_filter(explode(',', (string) $me['languages'])));
}
$fieldHtml = static function (string $sec, int $i, string $f, array $def, array $item): string {
    [$label, $type, $max] = $def;
    $name = $sec . '[' . $i . '][' . $f . ']';
    $id = 'pf-' . $sec . '-' . $i . '-' . $f;
    $v = (string) ($item[$f] ?? '');
    $req = !empty($def[3]) ? ' *' : '';
    return match ($type) {
        'textarea' => '<div class="field pf-wide"><label for="' . $id . '">' . e($label) . '</label><textarea class="textarea" id="' . $id . '" name="' . $name . '" rows="3" maxlength="' . $max . '">' . e($v) . '</textarea></div>',
        'check' => '<div class="field"><label class="check pf-check"><input type="checkbox" name="' . $name . '" value="1"' . ($v ? ' checked' : '') . ' data-current> <span>' . e($label) . '</span></label></div>',
        'select' => '<div class="field"><label for="' . $id . '">' . e($label) . '</label><select class="select" id="' . $id . '" name="' . $name . '"><option value="">Choose…</option>'
            . implode('', array_map(static fn ($k, $l) => '<option value="' . e($k) . '"' . ($v === $k ? ' selected' : '') . '>' . e($l) . '</option>', array_keys(CP::JOB_TYPES), CP::JOB_TYPES)) . '</select></div>',
        'month' => '<div class="field"><label for="' . $id . '">' . e($label) . '</label><input class="input" type="month" id="' . $id . '" name="' . $name . '" value="' . e($v) . '" min="1960-01" max="' . date('Y-m') . '"' . ($f === 'end' ? ' data-end' : '') . '></div>',
        'year' => '<div class="field"><label for="' . $id . '">' . e($label) . '</label><input class="input" type="number" inputmode="numeric" id="' . $id . '" name="' . $name . '" value="' . e($v) . '" min="1960" max="' . ((int) date('Y') + 6) . '" placeholder="YYYY"></div>',
        default => '<div class="field"><label for="' . $id . '">' . e($label) . $req . '</label><input class="input" id="' . $id . '" name="' . $name . '" value="' . e($v) . '" maxlength="' . $max . '"></div>',
    };
};
$rowHtml = static function (string $sec, int $i, array $item) use ($fieldHtml): string {
    $h = '<fieldset class="pf-row" data-row><legend class="sr-only">' . e(CP::SECTIONS[$sec]['title']) . ' ' . ($i + 1) . '</legend><div class="pf-grid">';
    foreach (CP::SECTIONS[$sec]['fields'] as $f => $def) {
        $h .= $fieldHtml($sec, $i, $f, $def, $item);
    }
    return $h . '</div><button type="button" class="pf-remove" data-remove-row>' . icon('x') . ' Remove</button></fieldset>';
};
?>
<section class="section acc">
  <div class="container acc-grid">
    <?php partial('account/_nav', compact('me', 'section', 'progress')); ?>
    <div class="acc-main">
      <header class="acc-head"><div><span class="kicker">My account</span><h1>My profile</h1><p class="muted">Your profile is your CV on <?= e(setting('site_name', 'NGO Hiring')) ?>. It powers your job suggestions and stays private unless you turn on <a href="<?= e(url('account/spotlight')) ?>">Profile Spotlight</a>.</p></div>
        <a class="btn btn--ghost" href="<?= e(url('account/cv-view')) ?>" target="_blank" rel="noopener"><?= icon('file') ?> View as CV<span class="sr-only"> (opens in a new tab)</span></a></header>
      <?php if ($welcome): ?><div class="notice notice--success"><?= icon('sparkle') ?><div><b>Welcome aboard!</b> Fill in your experience, education and what you're looking for, and we'll suggest jobs that fit.</div></div><?php endif; ?>
      <nav class="pf-jump" aria-label="Profile sections">
        <a href="#pf-about">About</a><a href="#pf-prefs">Job preferences</a><a href="#pf-employment">Employment</a><a href="#pf-education_list">Education</a><a href="#pf-skills">Skills &amp; languages</a><a href="#pf-certifications">Training</a><a href="#pf-volunteering">Volunteering</a><a href="#pf-awards">Achievements</a><a href="#pf-links">Links</a>
      </nav>
      <form class="acc-card" method="post" action="<?= e(url('account/profile')) ?>" data-profile-form>
        <?= csrf_field() ?>

        <h2 class="acc-sec" id="pf-about">About you</h2>
        <div class="row-2">
          <div class="field"><label for="p-name">Full name *</label><input class="input" id="p-name" name="name" required maxlength="120" value="<?= e($me['name']) ?>" autocomplete="name"></div>
          <div class="field"><label for="p-phone">Mobile number</label><input class="input" id="p-phone" name="phone" maxlength="30" value="<?= e((string) $me['phone']) ?>" inputmode="tel" autocomplete="tel" placeholder="+91 98xxxxxxx"><span class="hint">Shown only to signed-in recruiters if you use Spotlight.</span></div>
        </div>
        <div class="field"><label for="p-head">Headline</label><input class="input" id="p-head" name="headline" maxlength="160" value="<?= e((string) $me['headline']) ?>" placeholder="e.g. MEAL Officer · 4 yrs · Education &amp; Livelihoods"><span class="hint">One line recruiters read first. Role, experience and focus areas work best.</span></div>
        <div class="row-2">
          <div class="field"><label for="p-city">Current city</label><input class="input" id="p-city" name="city" maxlength="100" value="<?= e((string) $me['city']) ?>" autocomplete="address-level2"></div>
          <div class="field"><label for="p-exp">Total work experience (years)</label><input class="input" id="p-exp" type="number" min="0" max="50" name="experience_years" value="<?= e((string) $me['experience_years']) ?>" placeholder="0 if you're a fresher"></div>
        </div>
        <div class="field"><label for="p-bio">Professional summary</label><textarea class="textarea" id="p-bio" name="bio" rows="5" maxlength="2000" placeholder="3–5 lines: the causes you've worked on, your strengths and the role you want next."><?= e((string) $me['bio']) ?></textarea></div>

        <h2 class="acc-sec" id="pf-prefs">Job preferences</h2>
        <p class="muted small">What you want next. We use this to match jobs, and recruiters see it if you use Spotlight.</p>
        <div class="field"><label for="p-roles">Roles you want</label><input class="input" id="p-roles" name="desired_roles" maxlength="400" value="<?= e(implode(', ', $prefs['roles'] ?? [])) ?>" list="pf-role-list" placeholder="e.g. Programme Manager, MEAL Officer, Field Coordinator" data-tags><span class="hint">Up to 8. Press Enter or comma after each.</span>
          <datalist id="pf-role-list"><?php foreach (App\Services\AlertService::POSITION_SUGGESTIONS as $sg): ?><option value="<?= e($sg) ?>"><?php endforeach; ?></datalist></div>
        <div class="field"><span class="label">Type of work</span>
          <div class="pills"><?php foreach (CP::JOB_TYPES as $k => $l): ?><label class="pill-check"><input type="checkbox" name="job_types[]" value="<?= e($k) ?>" <?= in_array($k, $prefs['job_types'] ?? [], true) ? 'checked' : '' ?>><span><?= e($l) ?></span></label><?php endforeach; ?></div></div>
        <div class="field"><span class="label">Kind of organisation</span>
          <div class="pills"><?php foreach (CP::ORG_TYPES as $k => $l): ?><label class="pill-check"><input type="checkbox" name="org_types[]" value="<?= e($k) ?>" <?= in_array($k, $prefs['org_types'] ?? [], true) ? 'checked' : '' ?>><span><?= e($l) ?></span></label><?php endforeach; ?></div></div>
        <div class="field"><span class="label">Cause areas / functions</span>
          <div class="pills"><?php foreach ($cats as $c): ?><label class="pill-check"><input type="checkbox" name="categories[]" value="<?= e($c['slug']) ?>" <?= in_array($c['slug'], $myCats, true) ? 'checked' : '' ?>><span><?= e($c['name']) ?></span></label><?php endforeach; ?></div></div>
        <div class="row-2">
          <div class="field"><label for="p-locs">Preferred locations</label><input class="input" id="p-locs" name="preferred_locations" maxlength="300" value="<?= e((string) $me['preferred_locations']) ?>" placeholder="e.g. Delhi, Lucknow, Remote"><span class="hint">Up to 6, separated by commas.</span></div>
          <div class="field"><span class="label">Work mode</span>
            <div class="pills"><?php foreach (JobQuery::MODES as $k => $l): ?><label class="pill-check"><input type="checkbox" name="work_modes[]" value="<?= e($k) ?>" <?= in_array($k, $myModes, true) ? 'checked' : '' ?>><span><?= e($l) ?></span></label><?php endforeach; ?></div></div>
        </div>
        <div class="row-2">
          <div class="field"><label for="p-level">Level you're looking for</label><select class="select" id="p-level" name="level"><option value="">Any level</option><?php foreach (CP::LEVELS as $k => $l): ?><option value="<?= e($k) ?>" <?= ($prefs['level'] ?? '') === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
          <div class="field"><span class="label" id="p-sal-l">Expected salary (minimum)</span>
            <div class="pf-salary" role="group" aria-labelledby="p-sal-l">
              <select class="select" name="salary_currency" aria-label="Currency"><?php $pc = $prefs['currency'] ?? (App\Services\Region::isIndia() ? 'INR' : 'USD'); foreach (CP::CURRENCIES as $cc): ?><option <?= $pc === $cc ? 'selected' : '' ?>><?= e($cc) ?></option><?php endforeach; ?></select>
              <input class="input" name="salary_min" inputmode="numeric" maxlength="12" value="<?= e((string) ($prefs['salary'] ?? '')) ?>" placeholder="e.g. 600000" aria-label="Amount">
              <select class="select" name="salary_period" aria-label="Per"><?php foreach (CP::SALARY_PERIODS as $k => $l): ?><option value="<?= e($k) ?>" <?= ($prefs['period'] ?? 'year') === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
            </div></div>
        </div>
        <div class="row-2">
          <div class="field"><label for="p-notice">Notice period</label><select class="select" id="p-notice" name="notice"><option value="">Choose…</option><?php foreach (CP::NOTICE as $k => $l): ?><option value="<?= e((string) $k) ?>" <?= (string) ($prefs['notice'] ?? '') === (string) $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
          <div class="field"><label for="p-avail">Available from</label><input class="input" type="date" id="p-avail" name="available_from" value="<?= e((string) ($prefs['available'] ?? '')) ?>"></div>
        </div>
        <div class="pf-checks">
          <label class="check"><input type="checkbox" name="relocate" value="1" <?= !empty($prefs['relocate']) ? 'checked' : '' ?>> <span>Willing to relocate</span></label>
          <label class="check"><input type="checkbox" name="travel" value="1" <?= !empty($prefs['travel']) ? 'checked' : '' ?>> <span>Happy with field travel</span></label>
          <label class="check"><input type="checkbox" name="open_to_work" value="1" <?= (int) $me['open_to_work'] ? 'checked' : '' ?>> <span>Open to new opportunities</span></label>
        </div>

        <?php foreach (['employment', 'education_list'] as $sec):
            $items = CP::list($me, $sec);
            if (!$items && $sec === 'employment' && $me['job_title']) { $items = [['role' => $me['job_title'], 'org' => (string) $me['employer'], 'current' => '1']]; }
            if (!$items && $sec === 'education_list' && $me['education']) { $items = [['degree' => $me['education']]]; } ?>
          <h2 class="acc-sec" id="pf-<?= $sec ?>"><?= e(CP::SECTIONS[$sec]['title']) ?></h2>
          <div class="pf-list" data-section="<?= $sec ?>" data-max="<?= CP::MAX_ITEMS ?>">
            <?php foreach ($items ?: [[]] as $i => $it) { echo $rowHtml($sec, $i, $it); } ?>
          </div>
          <template data-template="<?= $sec ?>"><?= $rowHtml($sec, 999, []) ?></template>
          <button type="button" class="btn btn--ghost btn--sm" data-add-row="<?= $sec ?>"><?= icon('plus') ?> <?= e(CP::SECTIONS[$sec]['add']) ?></button>
        <?php endforeach; ?>

        <h2 class="acc-sec" id="pf-skills">Skills &amp; languages</h2>
        <div class="field"><label for="p-skills">Key skills</label><input class="input" id="p-skills" name="skills" maxlength="1000" value="<?= e((string) $me['skills']) ?>" placeholder="e.g. M&amp;E, KoboToolbox, Proposal writing, Stata, Community mobilisation" data-tags><span class="hint">Up to 25. We use these to match you to jobs.</span></div>
        <span class="label">Languages</span>
        <div class="pf-list" data-section="lang" data-max="8">
          <?php foreach ($langs ?: [['name' => '', 'level' => 'fluent']] as $i => $l): ?>
            <fieldset class="pf-row pf-row--inline" data-row><legend class="sr-only">Language <?= $i + 1 ?></legend>
              <input class="input" name="lang[<?= $i ?>][name]" value="<?= e((string) $l['name']) ?>" maxlength="40" placeholder="e.g. Hindi" aria-label="Language">
              <select class="select" name="lang[<?= $i ?>][level]" aria-label="Level"><?php foreach (CP::LANG_LEVELS as $k => $lv): ?><option value="<?= e($k) ?>" <?= ($l['level'] ?? '') === $k ? 'selected' : '' ?>><?= e($lv) ?></option><?php endforeach; ?></select>
              <button type="button" class="pf-remove" data-remove-row aria-label="Remove language"><?= icon('x') ?></button>
            </fieldset>
          <?php endforeach; ?>
        </div>
        <template data-template="lang"><fieldset class="pf-row pf-row--inline" data-row><legend class="sr-only">Language</legend><input class="input" name="lang[999][name]" maxlength="40" placeholder="e.g. English" aria-label="Language"><select class="select" name="lang[999][level]" aria-label="Level"><?php foreach (CP::LANG_LEVELS as $k => $lv): ?><option value="<?= e($k) ?>" <?= $k === 'professional' ? 'selected' : '' ?>><?= e($lv) ?></option><?php endforeach; ?></select><button type="button" class="pf-remove" data-remove-row aria-label="Remove language"><?= icon('x') ?></button></fieldset></template>
        <button type="button" class="btn btn--ghost btn--sm" data-add-row="lang"><?= icon('plus') ?> Add a language</button>

        <?php foreach (['certifications', 'volunteering', 'awards'] as $sec): $items = CP::list($me, $sec); ?>
          <h2 class="acc-sec" id="pf-<?= $sec ?>"><?= e(CP::SECTIONS[$sec]['title']) ?> <span class="muted small">(optional)</span></h2>
          <div class="pf-list" data-section="<?= $sec ?>" data-max="<?= CP::MAX_ITEMS ?>">
            <?php foreach ($items as $i => $it) { echo $rowHtml($sec, $i, $it); } ?>
          </div>
          <template data-template="<?= $sec ?>"><?= $rowHtml($sec, 999, []) ?></template>
          <button type="button" class="btn btn--ghost btn--sm" data-add-row="<?= $sec ?>"><?= icon('plus') ?> <?= e(CP::SECTIONS[$sec]['add']) ?></button>
        <?php endforeach; ?>

        <h2 class="acc-sec" id="pf-links">Links</h2>
        <div class="row-2">
          <div class="field"><label for="p-li">LinkedIn URL</label><input class="input" id="p-li" type="url" name="linkedin_url" maxlength="300" value="<?= e((string) $me['linkedin_url']) ?>" placeholder="https://www.linkedin.com/in/…"></div>
          <div class="field"><label for="p-port">Portfolio / website</label><input class="input" id="p-port" type="url" name="portfolio_url" maxlength="300" value="<?= e((string) $me['portfolio_url']) ?>" placeholder="https://"></div>
        </div>
        <div class="field"><label for="p-cvurl">Link to your CV <span class="muted small">(optional)</span></label><input class="input" id="p-cvurl" type="url" name="cv_url" maxlength="500" value="<?= e((string) ($me['cv_url'] ?? '')) ?>" placeholder="https://drive.google.com/…" aria-describedby="p-cvurl-h"><span class="hint" id="p-cvurl-h">Keep your CV in Google Drive, OneDrive or Dropbox and paste a "view only" share link. We don't store files.</span></div>

        <div class="acc-save"><button class="btn btn--primary btn--lg" type="submit"><?= icon('check') ?> Save profile</button><span class="small muted">Email: <?= e($me['email']) ?></span></div>
      </form>
    </div>
  </div>
</section>
