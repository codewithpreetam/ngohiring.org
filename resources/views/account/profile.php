<?php
use App\Services\JobQuery;
$myCats = App\Services\CandidateService::cats($me);
$myModes = array_filter(explode(',', (string) $me['work_modes']));
?>
<section class="section acc">
  <div class="container acc-grid">
    <?php partial('account/_nav', compact('me', 'section', 'progress')); ?>
    <div class="acc-main">
      <header class="acc-head"><div><span class="kicker">My account</span><h1>Profile &amp; CV</h1><p class="muted">Your profile powers your job suggestions. It is private unless you turn on <a href="<?= e(url('account/spotlight')) ?>">Profile Spotlight</a>.</p></div></header>
      <?php if ($welcome): ?><div class="notice notice--success"><?= icon('sparkle') ?><div><b>Welcome aboard!</b> Spend two minutes here — tell us your cause areas, city and skills, and we'll suggest jobs that fit.</div></div><?php endif; ?>
      <form class="acc-card" method="post" action="<?= e(url('account/profile')) ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <h2 class="acc-sec">About you</h2>
        <div class="acc-photo-row">
          <?php if ($me['photo_url']): ?><img class="acc-photo acc-photo--lg" src="<?= e($me['photo_url']) ?>" alt="" width="84" height="84" referrerpolicy="no-referrer"><?php else: ?><span class="acc-photo acc-photo--lg acc-photo--i" style="--h:<?= avatar_hue($me['name']) ?>"><?= e(initials($me['name'])) ?></span><?php endif; ?>
          <div class="field" style="margin:0"><label for="p-photo">Profile photo <span class="muted small">(optional · JPG/PNG/WebP, max 3 MB)</span></label><input class="input" id="p-photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp">
          <?php if ($me['photo_url']): ?><label class="check small"><input type="checkbox" name="remove_photo" value="1"> <span>Remove photo</span></label><?php endif; ?></div>
        </div>
        <div class="row-2">
          <div class="field"><label for="p-name">Full name</label><input class="input" id="p-name" name="name" required maxlength="120" value="<?= e($me['name']) ?>" autocomplete="name"></div>
          <div class="field"><label for="p-phone">Mobile number</label><input class="input" id="p-phone" name="phone" maxlength="30" value="<?= e((string) $me['phone']) ?>" inputmode="tel" autocomplete="tel" placeholder="+91 98xxxxxxx"><span class="hint">Shown only to signed-in recruiters if you use Spotlight.</span></div>
        </div>
        <div class="field"><label for="p-head">Headline</label><input class="input" id="p-head" name="headline" maxlength="160" value="<?= e((string) $me['headline']) ?>" placeholder="e.g. MEAL Officer · 4 yrs · Education &amp; Livelihoods"><span class="hint">One line recruiters read first. Role + experience + focus areas works best.</span></div>
        <div class="row-2">
          <div class="field"><label for="p-title">Current / last role</label><input class="input" id="p-title" name="job_title" maxlength="160" value="<?= e((string) $me['job_title']) ?>" placeholder="e.g. Programme Associate"></div>
          <div class="field"><label for="p-org">Organisation</label><input class="input" id="p-org" name="employer" maxlength="160" value="<?= e((string) $me['employer']) ?>" placeholder="e.g. Pratham"></div>
        </div>
        <div class="row-2">
          <div class="field"><label for="p-city">City</label><input class="input" id="p-city" name="city" maxlength="100" value="<?= e((string) $me['city']) ?>" autocomplete="address-level2"></div>
          <div class="field"><label for="p-exp">Total work experience (years)</label><input class="input" id="p-exp" type="number" min="0" max="50" name="experience_years" value="<?= e((string) $me['experience_years']) ?>" placeholder="0 if you're a fresher"></div>
        </div>
        <div class="field"><label for="p-edu">Highest education</label><input class="input" id="p-edu" name="education" maxlength="255" value="<?= e((string) $me['education']) ?>" placeholder="e.g. MA Development Studies, TISS (2022)"></div>
        <div class="field"><label for="p-bio">About you</label><textarea class="textarea" id="p-bio" name="bio" rows="5" maxlength="2000" placeholder="3–5 lines: what you've worked on, your strengths and the kind of role you want next."><?= e((string) $me['bio']) ?></textarea></div>

        <h2 class="acc-sec">What you're looking for</h2>
        <div class="field"><span class="label">Cause areas / functions</span>
          <div class="pills"><?php foreach ($cats as $c): ?><label class="pill-check"><input type="checkbox" name="categories[]" value="<?= e($c['slug']) ?>" <?= in_array($c['slug'], $myCats, true) ? 'checked' : '' ?>><span><?= e($c['name']) ?></span></label><?php endforeach; ?></div></div>
        <div class="row-2">
          <div class="field"><label for="p-locs">Preferred locations</label><input class="input" id="p-locs" name="preferred_locations" maxlength="300" value="<?= e((string) $me['preferred_locations']) ?>" placeholder="e.g. Delhi, Lucknow, Remote"><span class="hint">Up to 6, separated by commas.</span></div>
          <div class="field"><span class="label">Work mode</span>
            <div class="pills"><?php foreach (JobQuery::MODES as $k => $l): ?><label class="pill-check"><input type="checkbox" name="work_modes[]" value="<?= e($k) ?>" <?= in_array($k, $myModes, true) ? 'checked' : '' ?>><span><?= e($l) ?></span></label><?php endforeach; ?></div></div>
        </div>
        <div class="field"><label for="p-skills">Key skills</label><input class="input" id="p-skills" name="skills" maxlength="1000" value="<?= e((string) $me['skills']) ?>" placeholder="e.g. M&amp;E, KoboToolbox, Proposal writing, Stata, Community mobilisation"><span class="hint">Separate with commas. We use these to match you to jobs.</span></div>
        <div class="row-2">
          <div class="field"><label for="p-lang">Languages</label><input class="input" id="p-lang" name="languages" maxlength="255" value="<?= e((string) $me['languages']) ?>" placeholder="e.g. Hindi, English, Marathi"></div>
          <div class="field"><label class="check" style="margin-top:28px"><input type="checkbox" name="open_to_work" value="1" <?= (int) $me['open_to_work'] ? 'checked' : '' ?>> <span>I'm open to new opportunities</span></label></div>
        </div>

        <h2 class="acc-sec">CV &amp; links</h2>
        <div class="field"><label for="p-cv">CV / Resume <span class="muted small">(PDF, DOC or DOCX · max 5 MB)</span></label>
          <?php if ($me['cv_path']): ?><div class="cv-file"><?= icon('file') ?><a href="<?= e(url('account/cv')) ?>" target="_blank" rel="noopener"><?= e((string) $me['cv_name']) ?></a><small class="muted">uploaded <?= e(time_ago($me['cv_uploaded_at'])) ?></small><label class="check small"><input type="checkbox" name="remove_cv" value="1"> <span>Remove</span></label></div><?php endif; ?>
          <input class="input" id="p-cv" type="file" name="cv" accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document">
          <span class="hint">Your CV is stored privately. It's only visible to signed-in visitors if you activate Profile Spotlight.</span></div>
        <div class="row-2">
          <div class="field"><label for="p-li">LinkedIn URL</label><input class="input" id="p-li" type="url" name="linkedin_url" maxlength="300" value="<?= e((string) $me['linkedin_url']) ?>" placeholder="https://www.linkedin.com/in/…"></div>
          <div class="field"><label for="p-port">Portfolio / website</label><input class="input" id="p-port" type="url" name="portfolio_url" maxlength="300" value="<?= e((string) $me['portfolio_url']) ?>" placeholder="https://"></div>
        </div>
        <div class="acc-save"><button class="btn btn--primary btn--lg" type="submit"><?= icon('check') ?> Save profile</button><span class="small muted">Email: <?= e($me['email']) ?></span></div>
      </form>
    </div>
  </div>
</section>
