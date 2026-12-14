<section class="section">
  <div class="container" style="max-width:720px">
    <div class="empty" style="border-style:solid;background:#fff">
      <?php include App\Core\View::file('partials/illus-empty'); ?>
      <p class="kicker">Error 404</p>
      <h1 style="font-size:1.9rem">This page has moved on — like a filled vacancy</h1>
      <p class="muted"><?= e($message ?? '') ?: 'The page you are looking for doesn\'t exist or the listing has been removed.' ?></p>
      <form class="searchbar-inline" action="<?= e(url('jobs')) ?>" method="get" role="search" style="text-align:left">
        <div class="search-field"><?= icon('search') ?><label class="sr-only" for="nq">Keyword</label><input id="nq" type="search" name="q" placeholder="Search jobs"></div>
        <div class="search-field"><?= icon('pin') ?><label class="sr-only" for="nl">Location</label><input id="nl" type="text" name="location" placeholder="Location"></div>
        <button class="btn btn--primary" type="submit">Search</button>
      </form>
      <div class="link-cloud" style="justify-content:center;margin-top:20px">
        <a href="<?= e(url('/')) ?>">Home</a><a href="<?= e(url('jobs')) ?>">All jobs</a><?php if (App\Services\Nav::has('opp', 'fellowship')): ?><a href="<?= e(url('fellowships')) ?>">Fellowships</a><?php endif; ?><a href="<?= e(url('browse-jobs')) ?>">Browse</a><a href="<?= e(url('contact')) ?>">Contact</a>
      </div>
    </div>
  </div>
</section>
