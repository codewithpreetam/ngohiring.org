<?php
declare(strict_types=1);

/**
 * Optional sample content for a fresh install (php cli/install.php --demo).
 * Everything here is flagged is_demo = 1 and can be removed in one click from
 * the admin dashboard ("Delete sample content"). Opportunities are clearly
 * labelled as samples so they are never mistaken for real calls.
 */

use App\Core\DB;

$now = gmdate('Y-m-d H:i:s');
$blogCat = DB::val("SELECT id FROM categories WHERE kind = 'content' ORDER BY sort_order, id LIMIT 1");

$posts = [
    ['How to write an NGO CV that gets shortlisted', 'Recruiters in the development sector scan for impact, not duties. Here is a simple structure that works.',
        '<p>Most CVs we see list responsibilities. Hiring managers at NGOs want to know what changed because you were there.</p><h2>Lead with outcomes</h2><p>For each role, write two or three bullets that start with a verb and end with a number: people reached, funds raised, villages covered, reports delivered.</p><h2>Match the language of the job</h2><p>Use the same words the job description uses for core skills — “MEAL”, “stakeholder engagement”, “grant management”. Many organisations screen with simple keyword filters.</p><h2>Keep it to two pages</h2><p>Put fieldwork, languages and tools (Excel, KoboToolbox, STATA, Tally) in a short skills block. Add a one-line summary at the top that says which role you want.</p><h2>Get feedback</h2><p>Ask someone already working in the sector to read it, or book a CV review with our team.</p>'],
    ['Fellowships vs. jobs: which is right for your first step into the social sector?', 'A practical comparison of stipends, learning, networks and what happens after the programme ends.',
        '<p>Fellowships are structured programmes with mentoring and a cohort; jobs give you a defined role and usually a higher salary.</p><h2>When a fellowship makes sense</h2><ul><li>You are changing careers and need field exposure fast.</li><li>You want a peer network and mentors.</li><li>You can manage on a stipend for 1–2 years.</li></ul><h2>When a job makes sense</h2><ul><li>You already know the issue area and the kind of role you want.</li><li>You need a stable income.</li></ul><p>Either way, read the eligibility and selection process carefully and apply early — many programmes review applications on a rolling basis.</p>'],
    ['10 interview questions NGOs ask — and how to answer them', 'From “Why this cause?” to budgeting scenarios, prepare with examples from your own work.',
        '<p>Development-sector interviews mix motivation, field judgement and practical skills.</p><h2>Common questions</h2><ol><li>Why do you want to work on this issue?</li><li>Tell us about a time a programme did not go to plan.</li><li>How would you build trust with a new community?</li><li>How do you measure whether a project worked?</li><li>How have you managed a budget or a donor report?</li></ol><p>Answer with a short situation, what you did, and the result. Be honest about what you learned.</p>'],
];
foreach ($posts as $i => [$title, $excerpt, $body]) {
    DB::run('INSERT IGNORE INTO posts (type, title, slug, excerpt, body, author_name, category_id, status, publish_at, is_demo, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,1,?,?)', [
        'blog', $title, slugify($title), $excerpt, $body, 'NGO Hiring Team', $blogCat ?: null, 'published', gmdate('Y-m-d H:i:s', time() - ($i + 1) * 86400 * 3), $now, $now,
    ]);
}

$opps = [
    ['fellowship', 'Sample fellowship listing (demo)', 'Example of how a fellowship appears on the site. Replace with real programmes from the admin panel.', 'India'],
    ['scholarship', 'Sample scholarship listing (demo)', 'Example of how a scholarship for postgraduate study appears on the site.', 'India / Abroad'],
    ['grant', 'Sample grant call for NGOs (demo)', 'Example of a grant / CSR funding call for registered non-profits.', 'India'],
    ['scheme', 'Sample government scheme explainer (demo)', 'Example of a scheme page explaining who benefits and how to apply.', 'India'],
];
foreach ($opps as $i => [$type, $title, $overview, $loc]) {
    DB::run('INSERT IGNORE INTO opportunities (type, title, slug, provider, overview, description, eligibility, location, deadline, status, publish_at, is_demo, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,1,?,?)', [
        $type, $title, slugify($title), 'NGO Hiring (sample)', $overview,
        '<p>This is sample content created by the installer so you can see the layout. Delete it from the admin dashboard once you add real listings.</p>',
        '<ul><li>Eligibility criteria go here.</li></ul>', $loc, gmdate('Y-m-d 18:29:00', time() + (30 + $i * 10) * 86400), 'published', $now, $now, $now,
    ]);
}
