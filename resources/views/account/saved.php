<section class="section acc">
  <div class="container acc-grid">
    <?php partial('account/_nav', compact('me', 'section', 'progress')); ?>
    <div class="acc-main">
      <header class="acc-head"><div><span class="kicker">My account</span><h1>Saved jobs</h1><p class="muted"><?= count($jobs) ?> saved. Closed jobs stay here so you can find similar roles from the same organisation.</p></div></header>
      <div class="acc-card"><?php partial('account/_jobs', ['jobs' => $jobs, 'empty' => 'Jobs you bookmark appear here — on every device you sign in to.', 'emptyIcon' => 'bookmark']); ?></div>
    </div>
  </div>
</section>
