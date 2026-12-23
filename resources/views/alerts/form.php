<?php
use App\Services\AlertService;
use App\Services\JobQuery;

$plan = in_array($_GET['plan'] ?? '', ['free', 'weekly', 'monthly'], true) ? $_GET['plan'] : 'free';
$pw = e(AlertService::priceText('weekly'));
$pm = e(AlertService::priceText('monthly'));
$inIndia = App\Services\Region::isIndia();
[$dw, $hw] = App\Services\Pricing::display('alerts_weekly');
[$dm, $hm] = App\Services\Pricing::display('alerts_monthly');
$save = App\Services\Pricing::monthlySaving();
?>
<section class="hero" style="padding-bottom:30px">
  <div class="container">
    <?php partial('partials/crumbs', ['crumbs' => $crumbs]); ?>
    <div class="hero-grid" style="margin-top:20px">
      <div>
        <span class="eyebrow"><span class="dot"></span>Opportunity alerts</span>
        <h1>The right opportunities, <span class="hl">in your inbox</span></h1>
        <p class="lead">Tell us what you're looking for (cause, location, experience and type) and get a personalised email of new jobs, internships, fellowships, scholarships and grants. The weekly alert is free.</p>
        <ul class="ticks" style="margin-top:18px">
          <li><?= icon('check') ?>Free weekly alert, for as long as you want it</li>
          <li><?= icon('check') ?>Daily emails and monthly round-ups with an alert pass</li>
          <li><?= icon('check') ?>Only opportunities that match your preferences</li>
          <li><?= icon('check') ?>Passes: <?= $pw ?>/week or <?= $pm ?>/month, never auto-renewed</li>
        </ul>
      </div>
      <div class="hero-art" aria-hidden="true"><?php partial('partials/hero-photo', ['photo' => 'student']); ?></div>
    </div>
  </div>
</section>
<section class="section" id="subscribe">
  <div class="container" style="max-width:860px">
    <?php if (!$enabled): ?>
      <div class="notice notice--warn"><?= icon('alert') ?><div>Alerts are paused right now. Join our free newsletter below meanwhile.</div></div>
    <?php else: ?>
    <form class="form-card" method="post" action="<?= e(url('job-alerts')) ?>" data-ajax-form data-alert-form>
      <?= public_form_guard('alerts') ?>
      <h2 style="margin-top:0">1. Choose your plan</h2>
      <div class="plan-pick plan-pick--3">
        <label><input type="radio" name="plan" value="free" <?= $plan === 'free' ? 'checked' : '' ?>><span class="box"><span class="small muted">Weekly alert</span><b>Free</b><span class="small muted">Every week, until you stop it</span></span></label>
        <label><input type="radio" name="plan" value="weekly" <?= $plan === 'weekly' ? 'checked' : '' ?>><span class="box"><span class="small muted">Weekly Pass</span><b><?= e($dw) ?></b><?php if ($hw): ?><span class="small muted price-hint"><?= e($hw) ?></span><?php endif; ?><span class="small muted">7 days of alerts</span></span></label>
        <label><input type="radio" name="plan" value="monthly" <?= $plan === 'monthly' ? 'checked' : '' ?>><span class="box"><span class="small muted">Monthly Pass<?= $save ? ' · save ' . $save . '%' : '' ?></span><b><?= e($dm) ?></b><?php if ($hm): ?><span class="small muted price-hint"><?= e($hm) ?></span><?php endif; ?><span class="small muted">30 days of alerts</span></span></label>
      </div>
      <?php if (price_note() !== ''): ?><p class="small muted" style="margin:10px 0 0"><?= icon('globe') ?> <?= e(price_note()) ?></p><?php endif; ?>
      <div class="field" style="margin-top:18px"><span class="label">How often should we email you?</span>
        <div class="pills" role="radiogroup">
          <?php foreach (AlertService::FREQUENCIES as $k => $l): ?><label class="pill-check" data-freq="<?= e($k) ?>"><input type="radio" name="frequency" value="<?= e($k) ?>" <?= $k === 'weekly' ? 'checked' : '' ?>><span><?= e($l) ?></span></label><?php endforeach; ?>
        </div>
        <span class="hint">The free alert is weekly. Daily emails come with a pass; monthly round-ups with the Monthly Pass.</span>
      </div>

      <h2>2. Your preferences</h2>
      <div class="field"><label for="al-pos">Job positions you want <span class="muted small">(type your own — up to 10)</span></label>
        <input class="input" id="al-pos" name="positions" maxlength="500" list="pos-suggest" placeholder="e.g. Programme Manager, M&amp;E Officer, Field Coordinator" data-tags>
        <datalist id="pos-suggest"><?php foreach (AlertService::POSITION_SUGGESTIONS as $sg): ?><option value="<?= e($sg) ?>"><?php endforeach; ?></datalist>
        <span class="hint">We email new jobs whose title matches any of these positions. Press Enter or comma after each one.</span>
      </div>
      <div class="field"><span class="label">Opportunity types</span>
        <div class="pills"><?php foreach (AlertService::OPP_TYPES as $k => $l): ?><label class="pill-check"><input type="checkbox" name="opportunity_types[]" value="<?= e($k) ?>" <?= $k === 'jobs' ? 'checked' : '' ?>><span><?= e($l) ?></span></label><?php endforeach; ?></div>
      </div>
      <div class="field"><span class="label">Cause areas / functions <span class="muted small">(leave empty for all)</span></span>
        <div class="pills"><?php foreach ($categories as $c): ?><label class="pill-check"><input type="checkbox" name="categories[]" value="<?= e($c['slug']) ?>"><span><?= e($c['name']) ?></span></label><?php endforeach; ?></div>
      </div>
      <div class="row-2">
        <div class="field"><label for="al-loc">Preferred locations</label><input class="input" id="al-loc" name="locations" maxlength="400" placeholder="e.g. Delhi, Mumbai, Remote"><span class="hint">Separate multiple cities with commas.</span></div>
        <div class="field"><label for="al-exp">Experience</label>
          <select class="select" id="al-exp" name="experience"><option value="">Any experience</option><?php foreach (JobQuery::EXPERIENCE as $k => [$l]): ?><option value="<?= e($k) ?>"><?= e($l) ?></option><?php endforeach; ?></select></div>
      </div>
      <div class="row-2">
        <div class="field"><span class="label">Work mode</span>
          <div class="pills"><?php foreach (JobQuery::MODES as $k => $l): ?><label class="pill-check"><input type="checkbox" name="work_modes[]" value="<?= e($k) ?>"><span><?= e($l) ?></span></label><?php endforeach; ?></div></div>
        <div class="field"><label for="al-kw">Other keywords <span class="muted small">(skills, topics)</span></label><input class="input" id="al-kw" name="keywords" maxlength="200" placeholder="e.g. nutrition, GIS, Hindi" value="<?= e(mb_substr(is_string($_GET['keywords'] ?? null) ? $_GET['keywords'] : '', 0, 200)) ?>" data-tags></div>
      </div>

      <h2>3. Your details</h2>
      <div class="row-2">
        <div class="field"><label for="al-name">Full name *</label><input class="input" id="al-name" name="name" required maxlength="120" autocomplete="name"></div>
        <div class="field"><label for="al-email">Email *</label><input class="input" id="al-email" type="email" name="email" required maxlength="190" autocomplete="email"></div>
      </div>
      <div class="field"><label for="al-phone">WhatsApp / phone (optional)</label><input class="input" id="al-phone" type="tel" name="phone" maxlength="30" autocomplete="tel"></div>
      <label class="consent" style="font-size:.88rem"><input type="checkbox" name="consent" value="1" required> I agree to the <a href="<?= e(url('terms')) ?>">terms</a>, <a href="<?= e(url('refund-policy')) ?>">refund policy</a> and <a href="<?= e(url('privacy-policy')) ?>">privacy policy</a>.</label>
      <div style="display:flex;gap:14px;align-items:center;flex-wrap:wrap;margin-top:18px">
        <button class="btn btn--primary btn--lg" type="submit"><?= icon('bell') ?> <span data-plan-cta><?= $plan === 'free' ? 'Start my free alert' : 'Continue to payment · ' . ($plan === 'weekly' ? $pw : $pm) ?></span></button>
        <span class="small muted" data-pay-note<?= $plan === 'free' ? ' hidden' : '' ?>><?= icon('shield') ?> Secure payment via Razorpay (<?= e(pay_methods()) ?>)</span>
      </div>
      <div class="form-msg" role="status" aria-live="polite"></div>
    </form>
    <?php endif; ?>
    <div style="margin-top:36px"><?php partial('partials/faq', ['faq' => App\Controllers\AlertController::FAQ, 'title' => 'Job alerts — FAQs']); ?></div>
  </div>
</section>
<?php partial('partials/newsletter', ['source' => 'alerts']); ?>
