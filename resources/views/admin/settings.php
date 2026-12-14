<div class="tabs"><?php foreach ($groups as $k => [$label]): ?><a href="<?= e(admin_url('settings?tab=' . $k)) ?>" class="<?= $tab === $k ? 'is-active' : '' ?>"><?= e($label) ?></a><?php endforeach; ?></div>
<div class="split">
  <form method="post" action="<?= e(admin_url('settings')) ?>" class="card" data-dirty autocomplete="off">
    <?= csrf_field() ?><input type="hidden" name="tab" value="<?= e($tab) ?>">
    <?php foreach ($groups[$tab][1] as $key => $def): [$label, $type] = $def; $val = $values[$key]; ?>
      <?php if ($type === 'checkbox'): ?><?= a_input($key, $label, $val === '1' ? 1 : 0, ['type' => 'checkbox']) ?>
      <?php elseif ($type === 'select'): ?><?= a_input($key, $label, $val, ['type' => 'select', 'options' => $def[2]]) ?>
      <?php elseif ($type === 'password'): ?>
        <div class="fld"><label for="f-<?= $key ?>"><?= e($label) ?></label><input class="in" id="f-<?= $key ?>" type="password" name="<?= $key ?>" value="" placeholder="<?= $val !== '' ? 'Saved — leave empty to keep' : 'Not set' ?>" autocomplete="new-password">
        <?php if ($val !== ''): ?><label class="chk small"><input type="checkbox" name="<?= $key ?>_clear" value="1"> Remove saved value</label><?php endif; ?></div>
      <?php elseif ($type === 'secret'): ?>
        <div class="fld"><label for="f-<?= $key ?>"><?= e($label) ?></label><textarea class="in mono" id="f-<?= $key ?>" name="<?= $key ?>" rows="4" spellcheck="false" autocomplete="off" placeholder="<?= $val !== '' ? 'Saved — leave empty to keep the saved key' : 'Not set' ?>"></textarea>
        <?php if ($val !== ''): ?><label class="chk small"><input type="checkbox" name="<?= $key ?>_clear" value="1"> Remove saved key</label><?php endif; ?></div>
      <?php else: ?><?= a_input($key, $label, $val, ['type' => $type] + ($type === 'number' ? ['step' => 'any'] : [])) ?><?php endif; ?>
    <?php endforeach; ?>
    <button class="btn btn--primary" type="submit"><?= icon('check') ?> Save <?= e(strtolower($groups[$tab][0])) ?></button>
  </form>
  <div>
    <?php if ($tab === 'email'): ?>
      <div class="card"><h2>Send a test email</h2>
        <form method="post" action="<?= e(admin_url('settings/test-email')) ?>"><?= csrf_field() ?><input class="in" type="email" name="to" placeholder="Send to (default: your email)" style="margin-bottom:8px"><button class="btn" type="submit"><?= icon('mail') ?> Send test</button></form>
        <p class="hint" style="margin-top:10px"><b>SMTP (Hostinger):</b> host <code>smtp.hostinger.com</code>, port 465 + SSL, username = full mailbox address. Add SPF/DKIM records in hPanel.</p><p class="hint"><b>Resend:</b> create an account at resend.com, add and verify the domain <code>ngohiring.org</code> (it gives you DNS records to add in hPanel), create an API key with “Sending access”, paste it here and choose “Resend API” as the provider. Better deliverability for bulk alerts.</p></div>
    <?php elseif ($tab === 'seo'): ?>
      <?php partial('admin/partials/google-jobs'); ?>
    <?php elseif ($tab === 'payments'): ?>
      <div class="card"><h2>Razorpay</h2><p class="small">Create keys at Razorpay Dashboard → Account &amp; Settings → API Keys. Use <code>rzp_test_</code> keys first, then switch to live. Without keys, sign-ups are saved as “awaiting payment” and you can mark them paid manually under <a href="<?= e(admin_url('alerts')) ?>">Paid alerts</a>.</p><p class="small">Webhook URL (event <code>payment.captured</code>):<br><code><?= e(url('webhooks/razorpay')) ?></code></p></div>
    <?php elseif ($tab === 'seo'): ?>
      <div class="card"><h2>Search engines</h2><ul class="small" style="padding-left:18px;line-height:1.8"><li>Submit <code><?= e(url('sitemap.xml')) ?></code> in Google Search Console and Bing Webmaster Tools.</li><li>Job pages carry Google JobPosting data; check them with Google's Rich Results Test.</li><li>robots.txt blocks crawling until <code>APP_ENV=production</code>.</li></ul></div>
    <?php elseif ($tab === 'accounts'): ?>
      <div class="card"><h2>Google sign-in setup</h2>
        <ol class="small" style="padding-left:18px;line-height:1.8">
          <li>Open Google Cloud Console → APIs &amp; Services → <b>OAuth consent screen</b>. Choose “External”, add your app name, logo and <code>ngohiring.org</code> as an authorised domain, then publish it.</li>
          <li>Go to <b>Credentials → Create credentials → OAuth client ID → Web application</b>.</li>
          <li>Under “Authorised redirect URIs” add exactly:<br><code style="word-break:break-all"><?= e(App\Services\GoogleAuth::redirectUri()) ?></code></li>
          <li>Paste the Client ID and Client secret here and save. The “Continue with Google” button appears automatically.</li>
        </ol>
        <p class="small">Status: <?= App\Services\GoogleAuth::configured() ? '<b style="color:#126b45">Google sign-in is ON</b>' : '<b>Not configured</b> — people can still register with email.' ?></p>
      </div>
      <div class="card"><h2>About “require sign-in to apply”</h2><p class="small">Job pages and their Google JobPosting data stay fully public, so Google for Jobs keeps listing them. Only the final “Apply” click asks visitors to sign in (one tap with Google). If you notice a drop in Google for Jobs traffic, switch this off — saved jobs and dashboards keep working either way.</p></div>
    <?php elseif ($tab === 'contact'): ?>
      <div class="card"><h2>Founder links</h2><p class="small">The Topmate and LinkedIn buttons appear on the Career Services, About and homepage sections. The LinkedIn button is hidden until a <code>linkedin.com</code> URL is saved.</p></div>
    <?php else: ?>
      <div class="card"><h2>Tip</h2><p class="small muted">Changes apply immediately. Every change is recorded in the <a href="<?= e(admin_url('audit')) ?>">audit log</a>.</p></div>
    <?php endif; ?>
  </div>
</div>
