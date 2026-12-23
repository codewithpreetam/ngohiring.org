<?php
/**
 * Default static page content. Editable in Admin > Pages after install.
 * Legal text is a sensible starting template — have it reviewed for your organisation.
 */
$updated = gmdate('j F Y');
return [
    'about' => [
        'title' => 'About NGO Hiring',
        'seo_title' => 'About NGO Hiring – Global Development Sector Job Board',
        'seo_description' => 'NGO Hiring connects people who want to build a career with purpose to NGO jobs, CSR roles, fellowships, grants, tenders and development sector opportunities across Asia and worldwide.',
        'body' => <<<HTML
<p><strong>NGO Hiring</strong> is a job and opportunities discovery platform built for the social, development and humanitarian sector across Asia and the world. We bring together NGO jobs, CSR and foundation roles, research and policy positions, fellowships, scholarships, grants and government schemes in one clean, searchable place.</p>
<h2>Why we exist</h2>
<p>Development-sector opportunities are scattered across hundreds of organisation websites, PDFs and social posts. Talented people miss out, and organisations struggle to reach the right candidates. We fix that by collecting vacancies from original employer sources twice a day, checking them for completeness and publishing them with clear attribution and a direct link to apply.</p>
<h2>What makes us different</h2>
<ul>
<li><strong>Original sources only.</strong> Every listing links to the organisation's own vacancy page or application route. We never ask candidates to pay to apply.</li>
<li><strong>Quality checks.</strong> Automated listings must carry the core information a genuine vacancy needs — title, organisation, description, location and posting date — before they are published.</li>
<li><strong>Built for the sector.</strong> Search by cause area (public health, education, livelihoods, climate, gender and more), by city or state, by organisation and by work mode.</li>
<li><strong>Career support.</strong> CV reviews, SOP guidance, mentorship and one-to-one career calls with practitioners who have worked in the sector.</li>
</ul>
<h2>For organisations</h2>
<p>NGOs, foundations, CSR teams and social enterprises can work with us for recruitment support, featured job listings and advertising. Visit our <a href="/services">Services</a> page or <a href="/contact">contact us</a>.</p>
<h2>Our commitments</h2>
<p>We follow a clear <a href="/editorial-policy">editorial and corrections policy</a>, respect the terms of the sources we collect from and remove listings quickly when they close or are reported. If you see something wrong, please <a href="/report">report it</a>.</p>
HTML,
    ],
    'privacy-policy' => [
        'title' => 'Privacy Policy',
        'seo_title' => 'Privacy Policy | NGO Hiring',
        'seo_description' => 'How NGO Hiring collects, uses, stores and protects personal information, including newsletter, job alert and contact form data.',
        'body' => <<<HTML
<p><em>Last updated: {$updated}</em></p>
<p>This policy explains how NGO Hiring ("we", "us") handles personal data when you use this website. We aim to collect as little personal data as possible and to comply with India's Digital Personal Data Protection Act, 2023 and, where applicable, the EU/UK GDPR.</p>
<h2>1. What we collect</h2>
<ul>
<li><strong>Browsing the site:</strong> you can search and read jobs without an account. Our servers record standard technical logs (IP address, browser type, pages requested) for security and to prevent abuse. Logs are kept for a limited period.</li>
<li><strong>Newsletter:</strong> your email address (and name if you provide it), the date you subscribed and confirmation status.</li>
<li><strong>Job alerts:</strong> your name, email, optional phone number, alert preferences and payment status. Card/UPI details are processed by our payment partner (Razorpay) and never stored by us.</li>
<li><strong>Contact, service and report forms:</strong> the details you submit so we can respond.</li>
<li><strong>Cookies:</strong> see section 6.</li>
</ul>
<h2>2. How we use it</h2>
<p>To send the newsletter or alerts you asked for, respond to enquiries, process payments, keep the site secure and improve our service. We do not sell personal data.</p>
<h2>3. Legal basis</h2>
<p>Consent (newsletter, alerts, non-essential cookies), performance of a contract (paid alerts and services) and legitimate interests (security, fraud prevention).</p>
<h2>4. Sharing</h2>
<p>We share data only with service providers that help us run the site — hosting, email delivery, payment processing and, if you consent, advertising partners such as Google AdSense — under appropriate safeguards. We may disclose information if required by law.</p>
<h2>5. Retention</h2>
<p>Newsletter data is kept until you unsubscribe. Alert subscriptions are kept for the subscription period plus up to 12 months for accounting. Contact messages are deleted after 24 months unless needed for an ongoing matter. Security logs are rotated regularly.</p>
<h2>6. Cookies and advertising</h2>
<p>Essential cookies keep forms secure. With your consent we may show personalised advertising through Google AdSense, which uses cookies to serve ads based on your visits to this and other sites. You can opt out of personalised advertising at <a href="https://adssettings.google.com">Google Ads Settings</a> and learn more at <a href="https://policies.google.com/technologies/partner-sites">How Google uses information from sites that use its services</a>. Choosing "Essential only" in our cookie banner requests non-personalised ads.</p>
<h2>7. Your rights</h2>
<p>You may request access, correction or deletion of your personal data, withdraw consent at any time (every email has an unsubscribe link) and raise a grievance with us. Contact us through the <a href="/contact">contact page</a>. We respond within 30 days.</p>
<h2>8. Security</h2>
<p>We use HTTPS, encrypted secrets, hashed passwords, access controls and regular updates. No system is perfectly secure, but we work hard to protect your data.</p>
<h2>9. Children</h2>
<p>This site is intended for users aged 18 and above.</p>
<h2>10. Changes</h2>
<p>We will post any changes on this page with a new "last updated" date.</p>
HTML,
    ],
    'terms' => [
        'title' => 'Terms of Use',
        'seo_title' => 'Terms of Use for Job Seekers, Employers & Advertisers | NGO Hiring',
        'seo_description' => 'Terms and conditions for using NGO Hiring, including job listings, paid job alerts, career services and advertising.',
        'body' => <<<HTML
<p><em>Last updated: {$updated}</em></p>
<p>By using NGO Hiring you agree to these terms.</p>
<h2>1. Our service</h2>
<p>We publish information about jobs and opportunities collected from original sources or submitted by organisations. We are not the employer for listed roles and are not party to any hiring decision.</p>
<h2>2. Accuracy</h2>
<p>We check listings for completeness, but organisations can change or withdraw vacancies at any time. Always confirm details on the organisation's official page before applying. See our <a href="/disclaimer">Disclaimer</a>.</p>
<h2>3. No fees to apply</h2>
<p>Genuine employers do not ask candidates for money to apply or to secure a job. Never pay anyone claiming to represent an employer listed here, and <a href="/report">report</a> such requests to us.</p>
<h2>4. Paid services</h2>
<p>Job alert subscriptions and career services are provided for the period and scope described at purchase. Prices are shown in Indian rupees for visitors in India and in US dollars elsewhere, and include applicable taxes unless stated. See our <a href="/refund-policy">Refund &amp; Cancellation Policy</a>.</p>
<h2>5. Acceptable use</h2>
<p>You must not scrape this site at scale, attempt to break its security, submit false information, or use it to send spam or unlawful content.</p>
<h2>6. Intellectual property</h2>
<p>The site design, logo and original content belong to NGO Hiring. Job descriptions remain the property of the respective organisations and are shown with attribution.</p>
<h2>7. Liability</h2>
<p>To the extent permitted by law we are not liable for losses arising from reliance on listings, third-party websites or interruptions to the service.</p>
<h2>8. Governing law</h2>
<p>These terms are governed by the laws of India.</p>
HTML,
    ],
    'disclaimer' => [
        'title' => 'Disclaimer',
        'seo_title' => 'Disclaimer: Job Listings, External Links & Ads | NGO Hiring',
        'seo_description' => 'Important information about the accuracy of job listings, third-party links and advertising on NGO Hiring.',
        'body' => <<<HTML
<p>NGO Hiring is an information service. Job and opportunity listings are collected from the original organisations' public pages, feeds and APIs, or submitted to us directly. We display a summary with attribution and always link to the official source.</p>
<ul>
<li>We do not guarantee that a vacancy is still open, that details are complete, or that any application will be successful.</li>
<li>Always verify information — especially deadlines, eligibility and fees — on the organisation's official website.</li>
<li><strong>We never charge candidates to apply for jobs.</strong> If anyone asks you for payment for a job listed here, do not pay and <a href="/report">report it</a>.</li>
<li>Links to third-party websites are provided for convenience; we are not responsible for their content or privacy practices.</li>
<li>Advertisements are provided by third parties (for example Google AdSense) and do not imply our endorsement.</li>
<li>Career services (CV review, SOP guidance, mentorship) are advisory and do not guarantee admission, selection or employment.</li>
</ul>
<p>If you are an organisation and would like a listing corrected or removed, please <a href="/contact">contact us</a>.</p>
HTML,
    ],
    'editorial-policy' => [
        'title' => 'Editorial & Corrections Policy',
        'seo_title' => 'Editorial & Corrections Policy | NGO Hiring',
        'seo_description' => 'How NGO Hiring sources, verifies, attributes and corrects jobs, opportunities and news.',
        'body' => <<<HTML
<h2>Sourcing</h2>
<p>We collect vacancies only from configured original sources — employer career pages, official feeds and authorised APIs — and from organisations that submit them to us. We do not scrape search engines or bypass logins, paywalls or anti-bot protections.</p>
<h2>Verification</h2>
<p>Automated listings must include a job title, hiring organisation, description, location (or remote eligibility) and date posted before they are published. We never invent missing details such as salary or deadlines.</p>
<h2>Attribution</h2>
<p>Every listing shows its source and links to the official application route. News based on third-party reporting is summarised with a clear link to the original article.</p>
<h2>Expiry</h2>
<p>Listings past their deadline, or confirmed closed at source, are removed from active results.</p>
<h2>Corrections</h2>
<p>If you spot an error, <a href="/report">report it</a>. We review reports promptly and note material corrections on the affected page with an updated date.</p>
<h2>Advertising and sponsored content</h2>
<p>Featured or sponsored listings are clearly labelled. Advertising never influences our editorial content.</p>
HTML,
    ],
    'cookie-policy' => [
        'title' => 'Cookie Policy',
        'seo_title' => 'Cookie Policy: Cookies We Use & Your Choices | NGO Hiring',
        'seo_description' => 'Which cookies NGO Hiring uses, why we use them, and how you can accept, refuse or delete them in your browser at any time.',
        'body' => <<<HTML
<p>We use a small number of cookies and similar technologies.</p>
<ul>
<li><strong>Essential:</strong> a consent preference (stored in your browser) and, for administrators only, a secure session cookie.</li>
<li><strong>Saved jobs:</strong> jobs you bookmark are stored only in your browser (local storage) — we never see them.</li>
<li><strong>Advertising (optional):</strong> Google AdSense may set cookies to show and measure ads. If you choose "Essential only", we request non-personalised ads.</li>
<li><strong>Analytics (optional):</strong> if enabled, Google Analytics measures aggregate usage.</li>
</ul>
<p>You can change your choice at any time using the "Cookie settings" link in the footer, or by clearing your browser storage.</p>
HTML,
    ],
    'refund-policy' => [
        'title' => 'Refund & Cancellation Policy',
        'seo_title' => 'Refund & Cancellation Policy | NGO Hiring',
        'seo_description' => 'Refund and cancellation terms for NGO Hiring job alert subscriptions and career services.',
        'body' => <<<HTML
<h2>Job alert subscriptions</h2>
<ul>
<li>Weekly plan (7 days): ₹49 in India, US$3 in most other countries, or US$1.50 in lower-income countries. Monthly plan (30 days): ₹149 in India, US$9, or US$5. The price that applies to you is shown before you pay. Plans do not auto-renew.</li>
<li>If you do not receive any alert email within 48 hours of payment, contact us and we will fix the issue or refund you in full.</li>
<li>Once alerts have started, subscriptions are non-refundable, but you may cancel future emails at any time.</li>
</ul>
<h2>Career services</h2>
<p>Sessions booked through Topmate follow Topmate's rescheduling and refund rules. For services booked directly with us, cancellations made 24 hours before the session are refunded in full.</p>
<h2>How refunds are paid</h2>
<p>Approved refunds are returned to the original payment method within 5–7 working days.</p>
<p>To request a refund, <a href="/contact">contact us</a> with your payment reference.</p>
HTML,
    ],
];
