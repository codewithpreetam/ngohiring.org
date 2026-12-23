<?php
/** WhatsApp channel band. Shown only when a channel URL is saved in Settings → Social. */
$wa = social_links()['whatsapp'] ?? '';
if ($wa === '') {
    return;
}
$phone = preg_replace('/\D+/', '', (string) setting('contact_phone', ''));
?>
<section class="section wa-sec" id="whatsapp-channel">
  <div class="container">
    <div class="wa-band" data-reveal>
      <div class="wa-band__copy">
        <span class="wa-kicker"><i aria-hidden="true"></i>WhatsApp Channel</span>
        <h2>Opportunities in the sector, <em>straight to your phone.</em></h2>
        <p>Follow the <strong>Development Wala</strong> WhatsApp Channel for NGO jobs, fellowships, internships, events and resources, shared as they come in. It is free to follow, and other followers cannot see your phone number.</p>
        <ul class="wa-ticks">
          <li><span><?= icon('check') ?></span>Jobs and fellowships from NGOs, foundations and CSR teams</li>
          <li><span><?= icon('check') ?></span>Events, webinars and programme announcements</li>
          <li><span><?= icon('check') ?></span>New articles and career resources</li>
        </ul>
        <div class="wa-ctas">
          <a class="wa-btn" href="<?= e($wa) ?>" target="_blank" rel="noopener">Join the WhatsApp Channel <span class="wa-btn__ico"><?= icon('whatsapp') ?></span></a>
          <?php if (strlen($phone) >= 10): ?>
          <a class="wa-btn wa-btn--ghost" href="https://wa.me/<?= e(strlen($phone) === 10 ? '91' . $phone : $phone) ?>" target="_blank" rel="noopener">Message us on WhatsApp <span class="wa-btn__ico"><?= icon('arrow-right') ?></span></a>
          <?php else: ?>
          <a class="wa-btn wa-btn--ghost" href="<?= e(url('job-alerts')) ?>">Prefer email? Get job alerts <span class="wa-btn__ico"><?= icon('arrow-right') ?></span></a>
          <?php endif; ?>
        </div>
        <ol class="wa-steps">
          <li><b>1</b>Open the channel link</li>
          <li><b>2</b>Tap <strong>Follow</strong></li>
          <li><b>3</b>Tap the bell to turn on notifications</li>
        </ol>
      </div>
      <figure class="wa-phone-wrap">
        <div class="wa-phone" aria-hidden="true">
          <div class="wa-phone__notch"></div>
          <div class="wa-phone__head">
            <span class="wa-avatar">DW</span>
            <span class="wa-phone__name"><b>Development Wala</b><small>Channel</small></span>
            <span class="wa-follow">Following</span>
          </div>
          <div class="wa-phone__body">
            <span class="wa-day">Today</span>
            <div class="wa-msg wa-msg--hero">
              <div class="wa-msg__art"><b>New roles</b><small>on the job board</small></div>
              <p>Programme, M&amp;E, finance and field roles from NGOs and UN agencies across Asia and worldwide. Apply on NGOHiring.org.</p><time>9:30</time>
            </div>
            <div class="wa-msg"><b>Fellowships &amp; internships</b><p>Deadlines closing soon. Check eligibility and apply early.</p><time>12:05</time></div>
            <div class="wa-msg"><b>New on the blog</b><p>Practical guidance for your next step in the social sector.</p><time>16:40</time></div>
            <div class="wa-msg"><b class="wa-green">Upcoming session</b><p>Register for our next career and mentorship event.</p><time>19:15</time></div>
          </div>
        </div>
        <figcaption>An example of the kind of updates we share on the channel.</figcaption>
      </figure>
    </div>
  </div>
</section>
