<?php use App\Services\Ads; ?>
<section class="page-head">
  <div class="container">
    <?php partial('partials/crumbs', ['crumbs' => $crumbs]); ?>
    <h1><?= e(App\Services\Seo::h1($type === 'blog' ? 'Career Advice for the Social Sector' : 'Development Sector News')) ?></h1>
    <p><?= $type === 'blog' ? 'How to get an NGO job, write a winning CV and SOP, crack interviews and grow your impact career.' : 'NGO, UN, policy and funding news from Asia and the global development sector.' ?></p>
  </div>
</section>
<section class="section">
  <div class="container">
    <?php if ($cats): ?>
    <div class="tabs">
      <a href="<?= e(url($path)) ?>" class="<?= $cat === '' ? 'is-active' : '' ?>">All</a>
      <?php foreach ($cats as $c): ?><a href="<?= e(url($path, ['category' => $c['slug']])) ?>" class="<?= $cat === $c['slug'] ? 'is-active' : '' ?>"><?= e($c['name']) ?></a><?php endforeach; ?>
    </div>
    <?php endif; ?>
    <?= Ads::slot('listing_top') ?>
    <?php if ($posts): ?>
      <div class="grid grid-3" data-reveal-stagger><?php foreach ($posts as $p) { partial('posts/card', ['p' => $p]); } ?></div>
      <?php partial('partials/pagination', ['pg' => $pg]); ?>
    <?php else: ?>
      <div class="empty"><?php include App\Core\View::file('partials/illus-empty'); ?><h3>No <?= $type === 'blog' ? 'articles' : 'news' ?> yet</h3><p class="muted">We're writing — subscribe to the newsletter to get new posts first.</p></div>
    <?php endif; ?>
  </div>
</section>
<?php partial('partials/newsletter', ['source' => $type]); ?>
