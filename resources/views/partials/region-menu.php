<?php
/** Flag menu: country with its own currency (£ UK, € Germany, ₹ India…), or Worldwide ($). See App\Services\Region. */
use App\Services\Pricing;
use App\Services\Region;
$rCur = Region::displayCurrency();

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
  <summary aria-label="Country and currency: <?= e(Region::name()) ?>, <?= e($rCur) ?>" title="Country and currency">
    <?= $rFlag($rcc) ?><span class="region-code"><?= e(Pricing::symbol($rCur) === $rCur ? $rCur : Pricing::symbol($rCur) . ' ' . $rCur) ?></span><?= icon('chevron-down') ?>
  </summary>
  <div class="region-drop__panel" role="menu">
    <p class="region-drop__head">Where are you looking from?<small>Puts jobs in your country first and shows prices and salaries in your currency. Payments are charged in rupees in India and US dollars elsewhere.</small></p>
    <div class="region-drop__list">
      <?php foreach (Region::choices($rWithJobs) as $cc => $name): ?>
        <a role="menuitemradio" aria-checked="<?= $cc === $rcc ? 'true' : 'false' ?>" class="<?= $cc === $rcc ? 'is-on' : '' ?>" rel="nofollow" href="<?= e(url('region', ['cc' => $cc, 'back' => $rBack])) ?>" data-region="<?= e($cc) ?>">
          <?= $rFlag($cc) ?><span><?= e($name) ?></span><small><?= e(Pricing::symbol(Region::displayCurrency($cc))) ?></small>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</details>
