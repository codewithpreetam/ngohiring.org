<?php
$on = setting('ads_enabled', '0') === '1';
$pub = \App\Services\Ads::client();
$auto = setting('adsense_auto_ads', '0') === '1';
$steps = [
    [$pub !== '', 'Publisher ID saved', $pub !== '' ? e($pub) : 'Paste your ca-pub-… ID below'],
    [$pub !== '', 'Site verification tag live', $pub !== '' ? 'Added to every page as &lt;meta name="google-adsense-account"&gt; — click <em>Verify</em> in AdSense → Sites' : 'Added automatically once the ID is saved'],
    [$pub !== '', 'ads.txt published', '<a href="' . e(url('ads.txt')) . '" target="_blank" rel="noopener">' . e(url('ads.txt')) . ' ↗</a>'],
    [$on && $pub !== '', 'Ads switched on', $on ? 'The AdSense script loads on public pages' : 'Tick “Show ads on the website” after AdSense approves the site'],
    [$auto && $on && $pub !== '', 'Auto ads', $auto ? 'On — Google adds extra placements automatically' : 'Off — only the placements below are used'],
];
?>
<div class="card ads-connect">
  <div class="ads-connect__head"><div><h2 style="margin:0">Connect your AdSense account</h2><p class="sub" style="margin:4px 0 0">Three steps: paste your publisher ID, verify the site in AdSense, then switch ads on (and Auto ads if you like).</p></div>
    <a class="btn" href="https://adsense.google.com/" target="_blank" rel="noopener">Open AdSense ↗</a></div>
  <ol class="ads-steps"><?php foreach ($steps as [$ok, $t, $d]): ?><li class="<?= $ok ? 'is-ok' : '' ?>"><span class="ads-steps__dot"><?= $ok ? icon('check') : '' ?></span><span><strong><?= e($t) ?></strong><small><?= $d ?></small></span></li><?php endforeach; ?></ol>
</div>
<form method="post" action="<?= e(admin_url('ads')) ?>" data-dirty>
  <?= csrf_field() ?>
  <div class="split">
    <div class="card">
      <h2>Google AdSense</h2>
      <?= a_input('ads_enabled', 'Show ads on the website', $on ? 1 : 0, ['type' => 'checkbox']) ?>
      <?= a_input('adsense_client', 'AdSense publisher ID', setting('adsense_client', ''), ['placeholder' => 'ca-pub-1234567890123456', 'hint' => 'AdSense → Account → Account information. Also used to create /ads.txt automatically.']) ?>
      <?= a_input('adsense_auto_ads', 'Enable AdSense Auto ads (Google places extra ads automatically)', setting('adsense_auto_ads', '0'), ['type' => 'checkbox', 'hint' => 'Also turn on Auto ads for this site in AdSense → Ads → By site, and choose the formats there (anchor, vignette, in-page). Works together with the hand-placed slots below.']) ?>
      <div class="row">
        <?= a_input('ads_infeed_every', 'In-feed ad after every N jobs in listings', setting('ads_infeed_every', '6'), ['type' => 'number', 'min' => 3, 'max' => 20]) ?>
        <?= a_input('ads_label', 'Label shown above ads', setting('ads_label', 'Advertisement'), ['maxlength' => 40]) ?>
      </div>
      <?= a_input('ads_excluded_paths', 'Never show ads on these paths (one per line, * wildcard)', setting('ads_excluded_paths', "/contact\n/job-alerts*\n/privacy-policy"), ['type' => 'textarea', 'rows' => 4]) ?>
      <?= a_input('ads_txt_extra', 'Extra lines for /ads.txt (other ad networks)', setting('ads_txt_extra', ''), ['type' => 'textarea', 'rows' => 3]) ?>
    </div>
    <div class="card">
      <h2>How it works</h2>
      <ol class="small" style="padding-left:18px;line-height:1.7">
        <li>Apply at <a href="https://adsense.google.com" target="_blank" rel="noopener">adsense.google.com</a> with your live domain.</li>
        <li>Enter your <strong>publisher ID</strong> here and save — the verification code and <a href="<?= e(url('ads.txt')) ?>" target="_blank">/ads.txt</a> are added automatically.</li>
        <li>After approval, create <strong>display ad units</strong> in AdSense and paste each unit's <em>data-ad-slot</em> number into the matching slot below.</li>
        <li>Ads only load after a visitor accepts cookies (consent banner), as Google requires.</li>
      </ol>
      <p class="small muted">Status: <?= $on ? '<span class="st st--green">Ads on</span>' : '<span class="st st--grey">Ads off</span>' ?> <?= setting('adsense_client', '') ? '' : '· no publisher ID yet' ?></p>
      <button class="btn btn--primary" type="submit"><?= icon('check') ?> Save ad settings</button>
    </div>
  </div>
  <h2 style="margin-top:10px">Ad placements</h2>
  <div class="grid g2">
  <?php foreach ($slots as $s): $pg = explode(',', (string) $s['pages']); $k = 'slot[' . (int) $s['id'] . ']'; ?>
    <div class="card">
      <div class="card__head"><h3 style="margin:0"><?= e($s['name']) ?></h3><label class="chk" style="margin:0"><input type="checkbox" name="<?= $k ?>[enabled]" value="1" <?= $s['enabled'] ? 'checked' : '' ?>> On</label></div>
      <p class="small muted" style="margin-top:-6px"><?= e((string) $s['description']) ?> <code><?= e($s['placement']) ?></code></p>
      <div class="row">
        <div class="fld"><label>Type</label><select class="in" name="<?= $k ?>[ad_type]"><option value="adsense" <?= $s['ad_type'] === 'adsense' ? 'selected' : '' ?>>AdSense unit</option><option value="custom" <?= $s['ad_type'] === 'custom' ? 'selected' : '' ?>>Custom banner / HTML</option></select></div>
        <div class="fld"><label>AdSense slot ID</label><input class="in" name="<?= $k ?>[adsense_slot]" value="<?= e((string) $s['adsense_slot']) ?>" inputmode="numeric" placeholder="1234567890"></div>
        <div class="fld"><label>Format</label><select class="in" name="<?= $k ?>[ad_format]"><?php foreach (['auto', 'fluid', 'rectangle', 'horizontal', 'vertical', 'in-article'] as $f): ?><option <?= $s['ad_format'] === $f ? 'selected' : '' ?>><?= $f ?></option><?php endforeach; ?></select></div>
        <div class="fld"><label>Device</label><select class="in" name="<?= $k ?>[device]"><?php foreach (['all' => 'All', 'desktop' => 'Desktop only', 'mobile' => 'Mobile only'] as $dv => $dl): ?><option value="<?= $dv ?>" <?= $s['device'] === $dv ? 'selected' : '' ?>><?= $dl ?></option><?php endforeach; ?></select></div>
      </div>
      <div class="fld"><label>Show on</label><div class="checks" style="grid-template-columns:repeat(3,1fr)"><?php foreach ($pageTypes as $pt => $pl): ?><label><input type="checkbox" name="<?= $k ?>[pages][]" value="<?= $pt ?>" <?= in_array($pt, $pg, true) ? 'checked' : '' ?>> <?= e($pl) ?></label><?php endforeach; ?></div></div>
      <details class="more"><summary class="small">Custom HTML (sponsor banner)</summary><textarea class="in mono" name="<?= $k ?>[custom_html]" rows="4" placeholder='<a href="https://sponsor.example" rel="sponsored"><img src="…" alt="Sponsor"></a>'><?= e((string) $s['custom_html']) ?></textarea><p class="hint">Only paste code from trusted partners. Scripts are blocked by the site's security policy unless from Google.</p></details>
    </div>
  <?php endforeach; ?>
  </div>
  <div class="actions"><button class="btn btn--primary" type="submit"><?= icon('check') ?> Save ad settings</button></div>
</form>
