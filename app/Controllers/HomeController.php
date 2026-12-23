<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\DB;
use App\Services\JobQuery;
use App\Services\Seo;

final class HomeController extends Controller
{
    /** Homepage SEO title and description (an admin can override both in SEO → Page overrides). */
    public const TITLE = 'NGO & International Development Jobs in Asia & Worldwide | NGOHiring';
    public const DESCRIPTION = 'Discover NGO jobs, global social sector careers, international development opportunities, UN jobs, fellowships, internships, grants and nonprofit opportunities across Asia and worldwide.';

    public function index(): void
    {
        $jobsTotal = JobQuery::visibleCount();
        $latest = JobQuery::fromFilters([])->forVisitor()->fetch(9);
        $featured = JobQuery::fromFilters(['featured' => 1])->fetch(6);
        $cats = JobQuery::categoryCounts();
        $locs = JobQuery::locations(1);
        $orgs = DB::all("SELECT o.name, o.slug, o.logo_url, COUNT(j.id) n FROM organisations o JOIN jobs j ON j.organisation_id = o.id AND " . JobQuery::VISIBLE . " GROUP BY o.id ORDER BY n DESC LIMIT 12");
        $opps = DB::all("SELECT * FROM opportunities WHERE status = 'published' AND (publish_at IS NULL OR publish_at <= UTC_TIMESTAMP()) ORDER BY is_featured DESC, COALESCE(deadline, '2999-01-01') ASC LIMIT 6");
        // Every organisation that has ever listed with us (for the homepage carousel), most recent first.
        $everOrgs = DB::all("SELECT o.name, o.slug, o.logo_url, MAX(j.created_at) last_at FROM organisations o JOIN jobs j ON j.organisation_id = o.id WHERE j.is_demo = 0 GROUP BY o.id ORDER BY last_at DESC LIMIT 40");
        if (count($everOrgs) < 6) {
            $everOrgs = DB::all("SELECT o.name, o.slug, o.logo_url, MAX(j.created_at) last_at FROM organisations o JOIN jobs j ON j.organisation_id = o.id GROUP BY o.id ORDER BY last_at DESC LIMIT 40");
        }
        $spotlight = \App\Services\CandidateService::spotlight(8);
        $posts = DB::all("SELECT * FROM posts WHERE status = 'published' AND (publish_at IS NULL OR publish_at <= UTC_TIMESTAMP()) ORDER BY publish_at DESC LIMIT 3");
        $stats = [
            'jobs' => $jobsTotal,
            'orgs' => (int) DB::val('SELECT COUNT(DISTINCT organisation_id) FROM jobs j WHERE ' . JobQuery::VISIBLE),
            'cities' => count($locs['cities']),
            'week' => (int) DB::val('SELECT COUNT(*) FROM jobs j WHERE ' . JobQuery::VISIBLE . ' AND j.date_posted >= UTC_TIMESTAMP() - INTERVAL 7 DAY'),
            'opps' => (int) DB::val("SELECT COUNT(*) FROM opportunities WHERE status = 'published'"),
        ];
        $this->render('home', [
            'seo' => ['title' => self::TITLE, 'description' => self::DESCRIPTION, 'description_keep' => true, 'canonical' => url('/')],
            'ld' => [Seo::websiteLd(), Seo::faqLd(self::faq())],
            'latest' => $latest, 'featured' => $featured, 'cats' => $cats, 'locs' => $locs, 'orgs' => $orgs,
            'opps' => $opps, 'posts' => $posts, 'stats' => $stats, 'everOrgs' => $everOrgs, 'spotlight' => $spotlight, 'faq' => self::faq(),
        ], 'home', 300);
    }

    public static function faq(): array
    {
        $site = e((string) setting('site_name', 'NGO Hiring'));
        return [
            ['How do I find an NGO or international development job?', "Search by cause area, country, city and experience on {$site}, save the roles you like and set up a job alert so new openings reach you first. Create a free account to apply, track applications and get suggestions matched to your profile. Tailor your CV to show field experience, community engagement and measurable results."],
            ['Is it free to search and apply for jobs on ' . $site . '?', 'Yes. Searching, saving and applying are completely free. Every listing links to the employer’s own application page or email. Genuine employers never charge candidates a fee — please <a href="' . e(url('report')) . '">report</a> any listing that asks for money.'],
            ['Do NGO jobs pay well?', 'Salaries vary with the size of the organisation and the role. Programme, M&E, research, fundraising and CSR roles at larger NGOs, foundations and international organisations are often competitive. Where an employer publishes a salary, we show it on the listing.'],
            ['How often are new jobs added?', 'Our collectors check employer career pages twice a day and our editors add opportunities manually throughout the day. Expired roles are removed automatically.'],
            ['Can freshers get jobs in the development sector?', 'Absolutely. Start with <a href="' . e(url('ngo-internships')) . '">NGO internships</a>, <a href="' . e(url('fellowships')) . '">fellowships</a> and <a href="' . e(url('fresher-ngo-jobs')) . '">fresher roles</a>, and consider a <a href="' . e(url('career-services')) . '">CV review or mentorship</a> to stand out.'],
            ['Which types of opportunities can I find here?', 'Full-time and part-time NGO jobs, CSR roles, consultancies, internships, volunteering, fellowships, scholarships, grants for NGOs and government schemes — from NGOs, foundations, CSR teams, social enterprises, UN agencies and development organisations across Asia, Africa and the rest of the world.'],
            ['How can my organisation hire through ' . $site . '?', 'We offer end-to-end <a href="' . e(url('services')) . '">recruitment services for NGOs and social sector organisations</a>, featured job listings and the <a href="' . e(url('candidates')) . '">Candidate Spotlight</a> directory of job seekers who are open to work.'],
        ];
    }
}
