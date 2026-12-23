<?php
/** Flag menu: India (₹) or another country / Worldwide ($). See App\Services\Region. */
use App\Services\Region;

$rcc = Region::country();
$rWithJobs = array_column(App\Services\Nav::footer()['countries'] ?? [], 'code');
$rBack = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/');
$rQs = (string) ($_SERVER['QUERY_STRING'] ?? '');
if ($rQs !== '') $rBack .= '?' . $rQs;
$rFlag = static function (string $cc, int $w = 20): string {
    $src = Region::flag($cc, 40);
    return $src === null ? icon('globe', 'region-globe')
        : '<img class="region-flag" src="' . e($src) . '" alt="" width="' . $w . '" height="' . (int) round($w * 0.75) . '" loading="lazy" decoding="async" referrerpolicy="no-referrer">';
};
?>
<details class="region-drop" data-region-drop>
  <summary aria-label="Country and currency: <?= e(Region::name()) ?>, <?= e(Region::currency()) ?>" title="Country and currency">
    <?= $rFlag($rcc) ?><span class="region-code"><?= e(Region::currency() === 'INR' ? '₹ INR' : '$ USD') ?></span><?= icon('chevron-down') ?>
  </summary>
  <div class="region-drop__panel" role="menu">
    <p class="region-drop__head">Where are you looking from?<small>Puts jobs in your country first. Prices are in rupees for India and US dollars elsewhere, with your local amount shown.</small></p>
    <div class="region-drop__list">
      <?php foreach (Region::choices($rWithJobs) as $cc => $name): ?>
        <a role="menuitemradio" aria-checked="<?= $cc === $rcc ? 'true' : 'false' ?>" class="<?= $cc === $rcc ? 'is-on' : '' ?>" rel="nofollow" href="<?= e(url('region', ['cc' => $cc, 'back' => $rBack])) ?>" data-region="<?= e($cc) ?>">
          <?= $rFlag($cc) ?><span><?= e($name) ?></span><small><?= $cc === 'IN' ? '₹' : '$' ?></small>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</details>
