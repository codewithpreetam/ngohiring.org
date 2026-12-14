<section class="page-head">
  <div class="container">
    <?php partial('partials/crumbs', ['crumbs' => $crumbs]); ?>
    <h1>Saved jobs</h1>
    <p>Jobs you bookmark are stored privately in this browser — no account needed.</p>
  </div>
</section>
<section class="section">
  <div class="container" style="max-width:900px">
    <div class="list-jobs" data-saved-list></div>
    <div class="empty" data-saved-empty>
      <?php include App\Core\View::file('partials/illus-empty'); ?>
      <h3>No saved jobs yet</h3>
      <p class="muted">Tap the bookmark icon on any job to save it here.</p>
      <a class="btn btn--primary" href="<?= e(url('jobs')) ?>">Browse jobs</a>
    </div>
  </div>
</section>
