<section class="section acc">
  <div class="container acc-grid">
    <?php partial('account/_nav', compact('me', 'section', 'progress')); ?>
    <div class="acc-main">
      <header class="acc-head"><div><span class="kicker">My account</span><h1>Suggested jobs</h1><p class="muted">Ranked by how well each job matches your cause areas, locations, work mode, experience and skills. <a href="<?= e(url('account/profile')) ?>">Refine your profile</a>.</p></div></header>
      <div class="acc-card"><?php partial('account/_jobs', ['jobs' => $jobs, 'empty' => 'Add your cause areas, skills and locations to your profile to see suggestions.', 'emptyIcon' => 'sparkle']); ?></div>
    </div>
  </div>
</section>
