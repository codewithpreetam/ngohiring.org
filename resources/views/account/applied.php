<section class="section acc">
  <div class="container acc-grid">
    <?php partial('account/_nav', compact('me', 'section', 'progress')); ?>
    <div class="acc-main">
      <header class="acc-head"><div><span class="kicker">My account</span><h1>Applications</h1><p class="muted">Every time you click “Apply”, we log it here so you can follow up. Track replies in your own inbox.</p></div></header>
      <div class="acc-card"><?php partial('account/_jobs', ['jobs' => $jobs, 'empty' => 'Jobs you apply to through NGO Hiring are tracked here automatically.', 'emptyIcon' => 'briefcase']); ?></div>
    </div>
  </div>
</section>
