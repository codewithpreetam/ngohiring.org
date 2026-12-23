<?php
declare(strict_types=1);

/**
 * Official, open sources of social-sector opportunities, collected automatically with the job scraper.
 * Each is added once by the installer if missing (matched by name); after that, Admin → Job sources →
 * Opportunity sources controls them. All were checked in Dec 2026: public APIs or a sitemap that
 * robots.txt allows; nothing behind logins or bot protection.
 */
return [
    [
        'name' => 'Development Wala: fellowships, grants, RFPs, scholarships & events',
        'method' => 'developmentwala',
        'types' => 'fellowship,grant,tender,scholarship,event',
        'config' => json_encode(['base_url' => 'https://developmentwala.org', 'refresh_per_run' => 15, 'default_country' => 'IN', 'default_location' => 'India']),
        'enabled' => 1, 'every_hours' => 6, 'max_items' => 60,
    ],
    [
        'name' => 'World Bank: procurement notices (EOIs, bids)',
        'method' => 'worldbank',
        'types' => 'tender',
        'config' => '{}',
        'enabled' => 1, 'every_hours' => 6, 'max_items' => 300,
    ],
    [
        'name' => 'European Union: EuropeAid calls, social-sector grants & info days',
        'method' => 'eu_funding',
        'types' => 'grant,fellowship,tender,event',
        'config' => json_encode(['events' => true]),
        'enabled' => 1, 'every_hours' => 12, 'max_items' => 400,
    ],
    [
        'name' => 'Grants.gov: US State Department & international labour grants',
        'method' => 'grants_gov',
        'types' => 'grant,fellowship',
        'config' => json_encode(['agencies' => ['DOS', 'DOL-ILAB', 'USAID', 'IAF', 'USADF'], 'details_per_run' => 25]),
        'enabled' => 1, 'every_hours' => 12, 'max_items' => 300,
    ],
    [
        'name' => 'ReliefWeb: humanitarian trainings, workshops & conferences',
        'method' => 'reliefweb_training',
        'types' => 'event',
        'config' => '{}',
        'enabled' => 1, 'every_hours' => 12, 'max_items' => 200,
    ],
];
