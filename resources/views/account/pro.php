<?php use App\Services\CandidateService as CS;
$topmate = (string) setting('founder_topmate_url', 'https://topmate.io/kr_preetam_puri'); ?>
<section class="section acc">
  <div class="container acc-grid">
    <?php partial('account/_nav', compact('me', 'section', 'progress')); ?>
    <div class="acc-main">
      <header class="acc-head"><div><span class="kicker">Pro features</span><h1>Grow your social-sector career</h1><p class="muted">Request any service below. We'll reply within 1–2 working days with timing and the fee — no payment until you agree.</p></div>
        <a class="btn btn--ghost" href="<?= e($topmate) ?>" target="_blank" rel="noopener"><?= icon('calendar') ?> Book on Topmate</a></header>
      <div class="pro-grid">
        <?php foreach (CS::PRO_SERVICES as $k => [$label, $desc, $ic]): ?>
          <article class="pro-card<?= $k === 'spotlight' ? ' pro-card--hl' : '' ?>">
            <span class="pro-ic"><?= icon($ic) ?></span>
            <h3><?= e($label) ?></h3><p><?= e($desc) ?></p>
            <?php if ($k === 'spotlight'): ?><a class="btn btn--primary btn--sm" href="<?= e(url('account/spotlight')) ?>">Get spotlighted · <?= e(CS::spotlightPriceText()) ?></a>
            <?php else: ?><a class="btn btn--ghost btn--sm" href="?service=<?= e($k) ?>#request">Request</a><?php endif; ?>
          </article>
        <?php endforeach; ?>
      </div>
      <form class="acc-card" id="request" method="post" action="<?= e(url('account/pro')) ?>">
        <?= csrf_field() ?>
        <h2>Send a request</h2>
        <div class="row-2">
          <div class="field"><label for="pr-s">Service</label><select class="select" id="pr-s" name="service" required>
            <?php foreach (CS::PRO_SERVICES as $k => [$label]): if ($k === 'spotlight') continue; ?><option value="<?= e($k) ?>" <?= $preselect === $k ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
          <div class="field"><label for="pr-t">Best time to reach you</label><input class="input" id="pr-t" name="preferred_time" maxlength="120" placeholder="e.g. Weekdays after 6 pm"></div>
        </div>
        <?php if (!$me['phone']): ?><div class="field"><label for="pr-p">Mobile number <span class="muted small">(optional)</span></label><input class="input" id="pr-p" name="phone" maxlength="30" inputmode="tel"></div><?php endif; ?>
        <div class="field"><label for="pr-m">What would you like help with?</label><textarea class="textarea" id="pr-m" name="message" rows="4" maxlength="3000" placeholder="Your goal, deadlines (e.g. fellowship closing on 30 Jan) and anything we should know."></textarea></div>
        <button class="btn btn--primary" type="submit"><?= icon('rocket') ?> Send request</button>
      </form>
      <?php if ($requests): ?>
      <div class="acc-card">
        <h2>Your requests</h2>
        <div class="table-wrap"><table class="table">
          <thead><tr><th>Service</th><th>Requested</th><th>Status</th></tr></thead>
          <tbody><?php foreach ($requests as $r): ?><tr><td><?= e(CS::PRO_SERVICES[$r['service']][0] ?? $r['service']) ?></td><td><?= e(format_date($r['created_at'], 'j M Y')) ?></td><td><span class="chip chip--sm <?= $r['status'] === 'completed' ? 'chip--green' : ($r['status'] === 'cancelled' ? 'chip--red' : 'chip--orange') ?>"><?= e(ucfirst($r['status'])) ?></span></td></tr><?php endforeach; ?></tbody>
        </table></div>
      </div>
      <?php endif; ?>
    </div>
  </div>
</section>
