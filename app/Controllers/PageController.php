<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\DB;
use App\Core\Mailer;
use App\Core\Request;
use App\Core\Security;
use App\Services\Seo;

final class PageController extends Controller
{
    public const SERVICES = [
        'recruitment' => 'Recruitment & headhunting',
        'featured_listing' => 'Featured job listing',
        'advertising' => 'Advertising & sponsorship',
        'newsletter_sponsorship' => 'Newsletter sponsorship',
        'employer_branding' => 'Employer branding',
        'cv_review' => 'CV / Resume review',
        'sop' => 'SOP & essay guidance',
        'mentorship' => 'Mentorship',
        'career_guidance' => 'Career guidance call',
        'interview_prep' => 'Interview preparation',
        'linkedin' => 'LinkedIn profile review',
        'fellowship_application' => 'Fellowship application support',
        'partnership' => 'Partnership',
        'other' => 'Something else',
    ];

    public function show(string $slug): void
    {
        $page = DB::one('SELECT * FROM pages WHERE slug = ?', [$slug]);
        if (!$page) {
            abort(404);
        }
        $crumbs = ['Home' => url('/'), $page['title'] => null];
        $this->render('pages/show', [
            'seo' => ['title' => $page['seo_title'] ?: $page['title'], 'description' => $page['seo_description'] ?: str_limit(plain_text($page['body']), 155), 'canonical' => url($slug)],
            'ld' => [Seo::breadcrumbLd($crumbs)], 'crumbs' => $crumbs, 'page' => $page,
        ], 'page', 3600);
    }

    public function services(): void
    {
        $crumbs = ['Home' => url('/'), 'Recruitment services for NGOs' => null];
        $this->render('pages/services', [
            'seo' => ['title' => 'NGO Recruitment Services – Hiring for NGOs in Asia & Beyond', 'description' => 'NGO recruitment across Asia and beyond: end-to-end hiring, headhunting, field and leadership recruitment for NGOs, foundations, CSR teams and social enterprises. Shortlists in 2–3 weeks.', 'canonical' => url('services')],
            'ld' => [Seo::breadcrumbLd($crumbs), [
                '@context' => 'https://schema.org', '@type' => 'Service', 'name' => 'Recruitment services for NGOs and social sector organisations', 'serviceType' => 'NGO recruitment and executive search',
                'description' => 'End-to-end recruitment, headhunting, field hiring, consultant sourcing and featured job listings for NGOs, foundations, CSR teams and development organisations in Asia and worldwide.',
                'provider' => ['@type' => 'Organization', 'name' => setting('site_name', 'NGO Hiring'), 'url' => base_url()], 'areaServed' => [['@type' => 'Place', 'name' => 'Asia'], ['@type' => 'Place', 'name' => 'Worldwide']],
                'audience' => ['@type' => 'BusinessAudience', 'audienceType' => 'NGOs, foundations, CSR teams, social enterprises'],
            ], Seo::faqLd(self::SERVICES_FAQ)],
            'crumbs' => $crumbs, 'services' => self::SERVICES, 'faq' => self::SERVICES_FAQ,
        ], 'page', 3600);
    }

    public function founder(): void
    {
        $crumbs = ['Home' => url('/'), 'About' => url('about'), 'Our founder' => null];
        $name = founder_name();
        $img = url('assets/img/people/founder-640.webp');
        $person = [
            '@type' => 'Person', '@id' => url('founder') . '#person', 'name' => $name, 'image' => $img, 'url' => url('founder'),
            'jobTitle' => 'Founder, NGOHiring.org',
            'worksFor' => [['@type' => 'Organization', 'name' => 'NGOHiring.org', 'url' => base_url() . '/'], ['@type' => 'Organization', 'name' => 'Development Wala', 'url' => 'https://developmentwala.com/']],
            'sameAs' => array_values(array_filter([founder_profile_url(), (string) setting('founder_linkedin_url', ''), (string) setting('founder_topmate_url', '')])),
            'knowsAbout' => ['Rural and tribal development', 'Development studies', 'Migration and development', 'Social sector recruitment', 'Nonprofit capacity building'],
        ];
        $this->render('pages/founder', [
            'seo' => ['title' => $name . ' – Founder of NGOHiring.org & Development Wala', 'description' => $name . ' is a social entrepreneur and development practitioner, founder of NGOHiring.org and Development Wala, building stronger connections between people, organisations and opportunities in India\'s social sector.', 'canonical' => url('founder'), 'image' => $img, 'og_type' => 'profile'],
            'ld' => [Seo::breadcrumbLd($crumbs), ['@context' => 'https://schema.org', '@type' => 'ProfilePage', 'url' => url('founder'), 'mainEntity' => $person]],
            'crumbs' => $crumbs,
        ], 'page', 3600);
    }

    public function careerServices(): void
    {
        $crumbs = ['Home' => url('/'), 'Career services' => null];
        $this->render('pages/career-services', [
            'seo' => ['title' => 'CV Review, Mentorship & Career Guidance for NGO Jobs', 'description' => 'Get your CV reviewed, SOP guidance, 1:1 mentorship and career guidance from development sector practitioners. Book a call with our founder on Topmate.', 'canonical' => url('career-services')],
            'ld' => [Seo::breadcrumbLd($crumbs), Seo::faqLd(self::CAREER_FAQ)], 'crumbs' => $crumbs, 'services' => self::SERVICES,
        ], 'page', 3600);
    }

    public const SERVICES_FAQ = [
        ['What recruitment services do you offer NGOs?', 'We offer end-to-end recruitment, headhunting for senior and leadership roles, field and volume hiring, consultant sourcing, fellowship and campus hiring, featured job listings and employer branding for NGOs and social sector organisations across India.'],
        ['How long does it take to fill a role?', 'Most mid-level roles receive a screened shortlist in two to three weeks. Leadership searches usually take four to eight weeks, and field hiring in batches can be faster when the requirement is clear.'],
        ['How much do your recruitment services cost?', 'It depends on the service. A featured listing has a fixed price, while search and full recruitment are charged as a fixed fee or a percentage of the annual salary. You receive a written quote before any work starts, and we keep fees realistic for non-profit budgets.'],
        ['Do you hire for locations outside metro cities?', 'Yes. We regularly hire for district and field-level roles across India and other Asian countries and screen candidates in local languages where the role needs it.'],
        ['Can you help with job descriptions and HR policies?', 'Yes. With our partner Development Wala we help with job descriptions, salary benchmarking, HR policies, appraisal formats and interview-panel training.'],
        ['Do candidates pay anything?', 'Never. Candidates do not pay to apply or to be considered for any role we recruit for. Our fees are paid only by the hiring organisation.'],
        ['Can we post a job ourselves?', 'Yes. Share the job description through the enquiry form or by email and we will publish it, usually within one working day. Featured listings appear at the top of search results and in our newsletter.'],
    ];

    public const CAREER_FAQ = [
        ['How does a CV review work?', 'Share your CV and the roles you are targeting. You receive written feedback and, if you choose, a call covering structure, impact statements, keywords for NGO and development sector roles, and formatting.'],
        ['Can you write my SOP for me?', 'We guide, structure and edit — the story stays yours. That is exactly what admissions and fellowship panels look for.'],
        ['What does 1:1 mentorship include?', 'Regular calls with a development-sector practitioner to plan your next role, choose between functions such as M&E, research, CSR or programmes, build skills and grow your network.'],
        ['How do I pay?', 'Sessions booked on Topmate are paid securely there. For custom packages, send a request from your dashboard or the form on this page and we will share the fee before you pay anything.'],
        ['Do you guarantee a job?', 'No one honestly can. We help you present your strengths clearly and apply strategically, which genuinely improves your chances.'],
    ];

    public const PRO_FAQ = [
        ['What is NGO Hiring Pro?', 'Pro is a set of paid, human-led services for job seekers in the social sector: Profile Spotlight, 1:1 mentorship, CV and SOP reviews, mock interviews, LinkedIn makeovers and fellowship application reviews. Searching and applying for jobs on NGO Hiring stays free.'],
        ['How does Profile Spotlight work?', 'Complete your profile, upload your CV and pay once. Your profile card appears on our homepage and in the Candidate Spotlight directory for the spotlight period. Anonymous visitors see your headline, city, experience and skills; your email, phone and CV are only shown to signed-in users.'],
        ['Will my phone number and email be public?', 'No. Your contact details and CV are hidden from visitors who are not signed in. You can pause or hide your spotlight profile at any time from your dashboard.'],
        ['How do I request mentorship or a CV review?', 'Sign in, open Dashboard › Pro features and send a request. We reply within 1–2 working days with timing and the fee. You only pay once you agree. You can also book a call directly on Topmate.'],
        ['Who are the mentors?', 'Development-sector practitioners with hands-on experience in NGOs, CSR foundations, research organisations and international agencies, led by our founder Kumar Preetam Puri.'],
        ['Do you guarantee a job?', 'No honest service can. We help you present yourself better, prepare well and find the right openings — and we never charge candidates to apply for a job listed on our site.'],
    ];

    public function pro(): void
    {
        $crumbs = ['Home' => url('/'), 'Pro features for job seekers' => null];
        $this->render('pages/pro', [
            'seo' => ['title' => 'NGO Hiring Pro – Profile Spotlight, Mentorship & CV Review', 'description' => 'Stand out for NGO and development sector jobs: feature your profile to recruiters, get 1:1 mentorship, CV and SOP reviews, mock interviews and fellowship application support.', 'canonical' => url('pro')],
            'ld' => [Seo::breadcrumbLd($crumbs), Seo::faqLd(self::PRO_FAQ)],
            'crumbs' => $crumbs, 'faq' => self::PRO_FAQ, 'spotlight' => \App\Services\CandidateService::spotlight(6),
        ], 'page', 3600);
    }

    public const AD_FAQ = [
        ['Who sees ads on NGO Hiring?', 'Development professionals, NGO staff, CSR teams, students and fellows from across Asia and around the world who visit us to find jobs, internships, fellowships and grants.'],
        ['What can I promote?', 'Events, webinars, conferences, trainings, courses, fellowships, calls for proposals, jobs, products and services that are relevant to the social sector. We review every promotion before it goes live.'],
        ['What formats are available?', 'A site-wide announcement strip at the top of every page, an inline promotion strip inside job lists and articles, a sidebar card on job pages and a newsletter mention. You can target all pages or specific sections, desktop or mobile.'],
        ['How much does it cost?', 'Pricing depends on the format, pages and duration. Send us the details using the form and we will reply with options within one working day.'],
        ['Can I see how my promotion performs?', 'Yes. We track impressions and clicks for every promotion and share a short report at the end of the campaign.'],
    ];

    public function advertise(): void
    {
        if (Request::method() === 'POST') {
            $this->handleMessage('advertise', url('advertise') . '#enquire');
            return;
        }
        $crumbs = ['Home' => url('/'), 'Advertise with us' => null];
        $this->render('pages/advertise', [
            'seo' => ['title' => 'Advertise to NGO & Development Professionals in Asia & Worldwide', 'description' => 'Promote your event, fellowship, course, job or service to the NGO, UN, CSR and development community across Asia and worldwide with announcement strips, inline promotions and newsletter mentions.', 'canonical' => url('advertise')],
            'ld' => [Seo::breadcrumbLd($crumbs), Seo::faqLd(self::AD_FAQ)],
            'crumbs' => $crumbs, 'faq' => self::AD_FAQ,
        ], 'page', 3600);
    }

    /** Count a click on a sponsored promotion, then send the visitor on. */
    public function promoClick(array $p): void
    {
        $promo = DB::one("SELECT id, url FROM promotions WHERE id = ? AND status = 'active'", [(int) $p['id']]);
        $url = $promo ? \App\Core\Sanitizer::url((string) $promo['url']) : null;
        if (!$url) {
            redirect(url('/'));
        }
        if (Security::rateLimit('promo:' . Request::ipHash() . ':' . $promo['id'], 3, 3600)) {
            DB::run('UPDATE promotions SET clicks = clicks + 1 WHERE id = ?', [$promo['id']]);
        }
        header('X-Robots-Tag: noindex, nofollow');
        redirect($url);
    }

    public function contact(): void
    {
        if (Request::method() === 'POST') {
            $this->handleMessage('contact', url('contact'));
            return;
        }
        $crumbs = ['Home' => url('/'), 'Contact' => null];
        $this->render('pages/contact', [
            'seo' => ['title' => 'Contact Us – Recruitment, Advertising & Support', 'description' => 'Contact NGO Hiring for recruitment services, advertising, partnerships, career services or to report a listing.', 'canonical' => url('contact')],
            'ld' => [Seo::breadcrumbLd($crumbs)], 'crumbs' => $crumbs, 'services' => self::SERVICES,
            'preselect' => is_string($_GET['service'] ?? null) && isset(self::SERVICES[$_GET['service']]) ? $_GET['service'] : '',
        ], 'page');
    }

    public function report(): void
    {
        if (Request::method() === 'POST') {
            $this->handleMessage('report', url('report'));
            return;
        }
        $crumbs = ['Home' => url('/'), 'Report a listing' => null];
        $this->render('pages/report', [
            'seo' => ['title' => 'Report a Job or Content', 'description' => 'Report an expired, incorrect or suspicious job listing or content on NGO Hiring.', 'canonical' => url('report')],
            'ld' => [Seo::breadcrumbLd($crumbs)], 'crumbs' => $crumbs,
            'prefill' => is_string($_GET['url'] ?? null) ? mb_substr($_GET['url'], 0, 500) : '',
        ], 'page');
    }

    /** An organisation submits its careers page; an admin approves it before anything is collected. */
    public function submitCareersPage(): void
    {
        $back = back_url(url('services')) . '#connect';
        $err = Csrf::verifyPublic('careers');
        if ($err === 'spam') {
            $this->formResult(true, 'Thank you! We will review your careers page shortly.', $back);
            return;
        }
        if ($err !== null) {
            $this->formResult(false, $err, $back);
            return;
        }
        if (!Security::rateLimit('careers:' . Request::ipHash(), 5, 3600)) {
            Security::tooMany();
        }
        $org = Request::str('organisation', 200);
        $name = Request::str('name', 120);
        $email = strtolower(Request::str('email', 190));
        $careers = \App\Core\Sanitizer::url(Request::str('careers_url', 500));
        $site = \App\Core\Sanitizer::url(Request::str('website', 500));
        if ($org === '' || $name === '' || !Security::validEmail($email) || !$careers || !str_starts_with($careers, 'https://')) {
            $this->formResult(false, 'Please enter your organisation, your name, a valid email and the full https:// address of your careers page.', $back);
            return;
        }
        if (DB::val("SELECT COUNT(*) FROM source_requests WHERE careers_url = ? AND status = 'pending'", [$careers])) {
            $this->formResult(true, 'Thanks, this careers page is already waiting for review. We will email you once it is connected.', $back);
            return;
        }
        $known = \App\Services\CareersPage::existingSource($careers);
        $id = DB::insert('source_requests', [
            'organisation' => $org, 'website' => $site, 'careers_url' => $careers, 'name' => $name, 'email' => $email,
            'phone' => preg_replace('/[^0-9+ -]/', '', Request::str('phone', 30)) ?: null,
            'note' => Request::text('note', 2000) ?: null,
            'ip_hash' => Request::ipHash(), 'created_at' => now_utc(), 'updated_at' => now_utc(),
        ]);
        $to = (string) setting('notification_email', '');
        if ($to !== '') {
            Mailer::send($to, '[' . setting('site_name', 'NGO Hiring') . '] Careers page submitted: ' . $org,
                Mailer::template('Careers page #' . $id . ' waiting for approval', '<p><strong>' . e($org) . '</strong> — ' . e($name) . ' &lt;' . e($email) . '&gt;</p>'
                    . '<p>Careers page: <a href="' . e($careers) . '">' . e($careers) . '</a></p>'
                    . ($known ? '<p>Note: a source already reads this page (' . e($known['name']) . ').</p>' : '')
                    . '<p><a href="' . e(admin_url('sources')) . '#requests">Review in admin</a></p>'),
                null, ['Reply-To' => $email]);
        }
        $this->formResult(true, 'Thank you, ' . $name . '! We will check ' . $org . '\'s careers page and email you once it is connected, usually within 2 working days.', $back);
    }

    private function handleMessage(string $form, string $back): void
    {
        $err = Csrf::verifyPublic($form);
        if ($err === 'spam') {
            $this->formResult(true, 'Thank you! We will get back to you soon.', $back);
            return;
        }
        if ($err !== null) {
            $this->formResult(false, $err, $back);
            return;
        }
        if (!Security::rateLimit('msg:' . Request::ipHash(), 5, 3600)) {
            Security::tooMany();
        }
        $name = Request::str('name', 120);
        $email = strtolower(Request::str('email', 190));
        $message = Request::text('message', 5000);
        $service = Request::str('service', 60);
        if ($name === '' || !Security::validEmail($email) || mb_strlen($message) < 10) {
            $this->formResult(false, 'Please enter your name, a valid email and a message (at least 10 characters).', $back);
            return;
        }
        if (preg_match_all('#https?://#i', $message) > 3) {
            $this->formResult(false, 'Please include fewer links in your message.', $back);
            return;
        }
        $kind = $form === 'report' ? 'report' : ($form === 'advertise' ? 'advertise' : 'contact');
        if (in_array($service, ['recruitment', 'featured_listing', 'employer_branding'], true)) {
            $kind = 'service';
        } elseif (in_array($service, ['advertising', 'newsletter_sponsorship'], true)) {
            $kind = 'advertise';
        } elseif (in_array($service, ['cv_review', 'sop', 'mentorship', 'career_guidance', 'interview_prep', 'linkedin', 'fellowship_application'], true)) {
            $kind = 'career_service';
        }
        $id = DB::insert('contact_messages', [
            'kind' => $kind, 'name' => $name, 'email' => $email,
            'phone' => preg_replace('/[^0-9+ -]/', '', Request::str('phone', 30)) ?: null,
            'organisation' => Request::str('organisation', 200) ?: null,
            'service' => isset(self::SERVICES[$service]) ? $service : null,
            'subject' => Request::str('subject', 200) ?: null,
            'message' => $message,
            'related_url' => \App\Core\Sanitizer::url(Request::str('related_url', 1000)),
            'ip_hash' => Request::ipHash(), 'created_at' => now_utc(), 'updated_at' => now_utc(),
        ]);
        $to = (string) setting('notification_email', '');
        if ($to !== '') {
            Mailer::send($to, '[' . setting('site_name', 'NGO Hiring') . '] New ' . str_replace('_', ' ', $kind) . ' message from ' . $name,
                Mailer::template('New message #' . $id, '<p><strong>' . e($name) . '</strong> &lt;' . e($email) . '&gt;</p>'
                    . ($service ? '<p>Service: ' . e(self::SERVICES[$service] ?? $service) . '</p>' : '')
                    . '<p style="white-space:pre-line">' . e($message) . '</p><p><a href="' . e(admin_url('messages/' . $id)) . '">Open in admin</a></p>'),
                null, ['Reply-To' => $email]);
        }
        $this->formResult(true, 'Thank you, ' . $name . '! Your message has been received — we usually reply within 1–2 working days.', $back);
    }
}
