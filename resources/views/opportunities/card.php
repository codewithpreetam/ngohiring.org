<?php
/** @var array $o */
$t = opportunity_types()[$o['type']];
$dl = days_left($o['deadline'] ?? null);
$ico = ['fellowship' => 'star', 'scholarship' => 'graduation', 'grant' => 'gift', 'scheme' => 'landmark', 'tender' => 'file', 'event' => 'calendar'][$o['type']] ?? 'star';
$isTender = $o['type'] === 'tender';
$isEvent = $o['type'] === 'event';
$oLogo = App\Services\Logos\Logos::forOpportunity($o);
?>
<article class="opp-card<?= $isTender || $isEvent || empty($o['featured_image']) ? " opp-card--tender" : "" ?>">
  <div class="opp-card__img">
    <?php if (!empty($o['featured_image'])): ?><img src="<?= e($o['featured_image']) ?>" alt="" loading="lazy"><?php else: ?><svg class="i" viewBox="0 0 24 24"><use href="#i-<?= e($ico) ?>"></use></svg><?php endif; ?>
  </div>
  <div class="opp-card__body">
    <span class="opp-card__type"><?= e($isTender && !empty($o['notice_type']) ? $o['notice_type'] : $t['single']) ?><?php if (!empty($o['is_demo'])): ?> <span class="demo-tag">Sample</span><?php endif; ?></span>
    <h3><a href="<?= e(url($t['path'] . '/' . $o['slug'])) ?>"><?= e($o['title']) ?></a></h3>
    <?php if (!empty($o['provider'])): ?><div class="opp-prov"><?= org_logo($oLogo ?: null, (string) $o['provider'], 'org-logo--xs') ?><span><?= e($o['provider']) ?></span></div><?php endif; ?>
    <?php if (!empty($o['location'])): ?><div class="small"><?= icon('pin') ?> <?= e($o['location']) ?></div><?php endif; ?>
    <?php if (!empty($o['funding_amount'])): ?><div class="small"><?= icon(money_icon($o['currency'] ?? 'INR')) ?> <?= e(money($o['funding_amount'], $o['currency'] ?: 'INR')) ?></div><?php endif; ?>
    <?php if ($isEvent && !empty($o['event_start'])): ?>
      <span class="deadline"><?= icon('calendar') ?> <?= e(event_dates($o['event_start'], $o['event_end'] ?? null)) ?><?= !empty($o['event_mode']) ? ' · ' . e(ucfirst($o['event_mode'])) : '' ?></span>
    <?php elseif ($dl !== null): ?>
      <span class="deadline <?= $dl >= 0 && $dl <= 7 ? 'deadline--soon' : '' ?>"><?= icon('calendar') ?> <?= $dl < 0 ? 'Closed' : ($dl === 0 ? 'Closes today' : 'Deadline ' . e(format_date($o['deadline'], 'j M Y'))) ?></span>
    <?php else: ?><span class="deadline"><?= icon('clock') ?> Rolling / see details</span><?php endif; ?>
  </div>
</article>
