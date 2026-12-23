<?php
use App\Core\Auth;
use App\Core\DB;

$nonce = App\Core\Security::nonce();
$me = $me ?? Auth::user();
$path = App\Core\Request::path();
$badge = static function (string $sql): int { try { return (int) DB::val($sql); } catch (Throwable) { return 0; } };
$nav = [
    'Overview' => [
        ['dashboard', 'Dashboard', 'chart', null, 0],
    ],
    'Content' => [
        ['jobs', 'Jobs', 'briefcase', 'content.manage', $badge("SELECT COUNT(*) FROM jobs WHERE status = 'review'")],
        ['opportunities', 'Fellowships & grants', 'star', 'content.manage', 0],
        ['posts', 'Blog & news', 'pen', 'content.manage', 0],
        ['organisations', 'Organisations', 'building', 'content.manage', 0],
        ['logos', 'Logos', 'sparkle', 'content.manage', 0],
        ['pages', 'Pages', 'file', 'content.manage', 0],
        ['categories', 'Categories', 'kanban', 'content.manage', 0],
        ['media', 'Media library', 'sparkle', 'content.manage', 0],
    ],
    'Scraper' => [
        ['sources', 'Sources', 'globe', 'sources.manage', $badge('SELECT COUNT(*) FROM sources WHERE enabled = 1 AND consecutive_failures > 0')],
        ['runs', 'Runs & logs', 'clock', 'logs', 0],
        ['duplicates', 'Duplicates', 'copy', 'content.manage', $badge("SELECT COUNT(*) FROM duplicate_candidates WHERE status = 'pending'")],
        ['raw', 'Raw records', 'code', 'logs', 0],
    ],
    'Audience' => [
        ['messages', 'Messages', 'mail', 'messages', $badge("SELECT COUNT(*) FROM contact_messages WHERE status = 'new'")],
        ['reports', 'Job reports', 'flag', 'messages', $badge("SELECT COUNT(*) FROM job_reports WHERE status = 'new'")],
        ['newsletter', 'Newsletter', 'megaphone', 'newsletter', 0],
        ['alerts', 'Job alerts', 'bell', 'alerts', $badge("SELECT COUNT(*) FROM job_alerts WHERE status = 'pending_payment'")],
        ['candidates', 'Job seekers', 'id', 'candidates', $badge("SELECT COUNT(*) FROM candidates WHERE spotlight_status = 'pending_payment'")],
        ['pro-requests', 'Pro requests', 'rocket', 'candidates', $badge("SELECT COUNT(*) FROM pro_requests WHERE status = 'new'")],
    ],
    'System' => [
        ['seo', 'SEO', 'search', 'content.manage', 0],
        ['ads', 'Ads & AdSense', 'target', 'ads', 0],
        ['promotions', 'Promotions & strips', 'megaphone', 'ads', $badge("SELECT COUNT(*) FROM promotions WHERE status = 'active' AND ends_at IS NOT NULL AND ends_at < UTC_TIMESTAMP()")],
        ['users', 'Team members', 'users', 'users', 0],
        ['settings', 'Settings', 'gear', 'settings', 0],
        ['audit', 'Audit log', 'shield', 'logs', 0],
        ['health', 'System health', 'check-circle', 'logs', 0],
    ],
];
$isActive = static fn (string $slug): bool => $path === '/adminhiring/' . $slug || str_starts_with($path, '/adminhiring/' . $slug . '/') || ($slug === 'runs' && str_starts_with($path, '/adminhiring/logs'))
    || ($slug === 'newsletter' && str_starts_with($path, '/adminhiring/newsletter'));
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="csrf-token" content="<?= e(App\Core\Csrf::token()) ?>">
<title><?= e(($title ?? 'Admin') . ' · ' . setting('site_name', 'NGO Hiring') . ' Admin') ?></title>
<link rel="icon" href="<?= e(url('favicon.svg')) ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
</head>
<body class="adm" data-base="<?= e(rtrim(url(''), '/')) ?>" data-admin="<?= e(admin_url()) ?>">
<?php include App\Core\View::file('partials/icons'); ?>
<aside class="side" id="side">
  <a class="side__brand" href="<?= e(admin_url('dashboard')) ?>"><img src="<?= e(asset('img/logo-200.png')) ?>" alt="<?= e(setting('site_name', 'NGO Hiring')) ?>" width="120" height="60"><span>Admin</span></a>
  <nav>
    <?php foreach ($nav as $group => $items): $vis = array_filter($items, static fn ($i) => $i[3] === null || Auth::can($i[3])); if (!$vis) continue; ?>
      <div class="side__group"><?= e($group) ?></div>
      <?php foreach ($vis as [$slug, $label, $ic, $perm, $count]): ?>
        <a href="<?= e(admin_url($slug)) ?>" class="<?= $isActive($slug) ? 'is-active' : '' ?>"><?= icon($ic) ?><span><?= e($label) ?></span><?php if ($count): ?><b class="cnt"><?= $count ?></b><?php endif; ?></a>
      <?php endforeach; ?>
    <?php endforeach; ?>
  </nav>
  <a class="side__site" href="<?= e(url('/')) ?>" target="_blank" rel="noopener"><?= icon('external') ?> View website</a>
</aside>
<div class="main">
  <header class="top">
    <button class="top__menu" type="button" data-side-toggle aria-label="Menu"><?= icon('menu') ?></button>
    <h1><?= e($title ?? '') ?></h1>
    <div class="top__right">
      <?php if (Auth::can('content.manage')): ?><a class="btn btn--sm btn--primary" href="<?= e(admin_url('jobs/new')) ?>"><?= icon('briefcase') ?> Add job</a><?php endif; ?>
      <details class="usr">
        <summary><span class="av"><?= e(initials($me['name'] ?? 'A')) ?></span><span class="usr__n"><?= e($me['name'] ?? '') ?><small><?= e(Auth::ROLES[$me['role'] ?? ''] ?? '') ?></small></span></summary>
        <div class="usr__menu">
          <a href="<?= e(admin_url('profile')) ?>"><?= icon('id') ?> Profile &amp; security</a>
          <a href="<?= e(url('/')) ?>" target="_blank" rel="noopener"><?= icon('external') ?> View website <span class="usr__ext" aria-hidden="true">↗</span></a>
          <hr class="usr__sep">
          <form method="post" action="<?= e(admin_url('logout')) ?>"><?= csrf_field() ?><button type="submit"><?= icon('arrow-right') ?> Sign out</button></form>
        </div>
      </details>
    </div>
  </header>
  <div class="flashes">
    <?php foreach (flashes() as $f): ?><div class="flash flash--<?= e($f['type']) ?>"><?= icon($f['type'] === 'error' ? 'alert' : 'check-circle') ?><span><?= e($f['message']) ?></span><button type="button" data-close aria-label="Dismiss">✕</button></div><?php endforeach; ?>
  </div>
  <main class="content">
    <?= $content ?>
  </main>
</div>
<div class="modal" id="media-modal" hidden>
  <div class="modal__box">
    <div class="modal__head"><strong>Insert image</strong><button type="button" data-modal-close aria-label="Close">✕</button></div>
    <form class="modal__up" data-media-upload><input type="file" name="file" accept="image/jpeg,image/png,image/webp,image/gif"><input class="in" name="alt_text" placeholder="Alt text (describe the image)"><button class="btn btn--sm btn--primary" type="submit">Upload</button></form>
    <div class="modal__grid" data-media-grid><p class="muted">Loading…</p></div>
  </div>
</div>
<script src="<?= e(asset('js/admin.js')) ?>" nonce="<?= $nonce ?>" defer></script>
</body>
</html>
