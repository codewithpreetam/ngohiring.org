<?php
/**
 * Slim bar above the header: the WhatsApp channel (when one is saved in Settings → Social) and a language picker.
 * Languages open the same page through Google Translate's page service (<host>.translate.goog), so no translation
 * script loads on our own pages and the site stays fast.
 */
$wa = social_links()['whatsapp'] ?? '';
$host = (string) parse_url(base_url(), PHP_URL_HOST);
// translate.goog spelling: every "-" in the host doubles, then every "." becomes "-".
$proxy = $host !== '' ? str_replace('.', '-', str_replace('-', '--', $host)) . '.translate.goog' : '';
$path = App\Core\Request::path();
$qs = (string) ($_SERVER['QUERY_STRING'] ?? '');
$langs = ['hi' => 'हिन्दी', 'bn' => 'বাংলা', 'mr' => 'मराठी', 'ta' => 'தமிழ்', 'te' => 'తెలుగు', 'kn' => 'ಕನ್ನಡ', 'gu' => 'ગુજરાતી', 'ur' => 'اردو',
    'fr' => 'Français', 'es' => 'Español', 'pt' => 'Português', 'ar' => 'العربية', 'sw' => 'Kiswahili'];
$tr = static function (string $code) use ($proxy, $path, $qs): string {
    $q = ($qs !== '' ? $qs . '&' : '') . '_x_tr_sl=en&_x_tr_tl=' . $code . '&_x_tr_hl=' . $code;
    return 'https://' . $proxy . $path . '?' . $q;
};
if ($wa === '' && $proxy === '') {
    return;
}
?>
<div class="topbar" role="complementary" aria-label="Site notices">
  <div class="container topbar__inner">
    <?php if ($wa !== ''): ?>
      <p class="topbar__wa"><span class="topbar__wa-ico"><?= icon('whatsapp') ?></span><span class="topbar__wa-txt">Get new jobs on WhatsApp</span>
        <a class="topbar__btn" href="<?= e($wa) ?>" target="_blank" rel="noopener">Join the channel <?= icon('arrow-right') ?><span class="sr-only"> (opens WhatsApp)</span></a></p>
    <?php else: ?><span></span><?php endif; ?>
    <?php if ($proxy !== ''): ?>
      <details class="lang-drop">
        <summary aria-label="Language: English. Change language"><?= icon('globe') ?><span>English</span><?= icon('chevron-down') ?></summary>
        <div class="lang-drop__panel">
          <p class="lang-drop__note">Read this page in another language (automatic translation by Google).</p>
          <ul>
            <li><span class="is-current" aria-current="true">English</span></li>
            <?php foreach ($langs as $code => $name): ?>
              <li><a href="<?= e($tr($code)) ?>" lang="<?= e($code) ?>" hreflang="<?= e($code) ?>" rel="nofollow noopener"><?= e($name) ?></a></li>
            <?php endforeach; ?>
          </ul>
        </div>
      </details>
    <?php endif; ?>
  </div>
</div>
