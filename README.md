# NGO Hiring — ngohiring.org

India's job board for NGO, development-sector and social-impact careers: jobs, fellowships, scholarships, grants and government schemes, plus career services (CV review, SOP guidance, mentorship), paid opportunity alerts and a newsletter.

Plain PHP 8.3 + MySQL/MariaDB, server-rendered, no build step — built for Hostinger shared hosting.

## Quick start (local)
```bash
cp .env.example .env            # fill DB_* and APP_KEY (php -r "echo bin2hex(random_bytes(32));")
php cli/install.php --admin-email=you@example.org --admin-password='long-unique-password' --demo   # or the web installer: /install/<INSTALL_TOKEN>
php cli/generate-assets.php
php -S localhost:8080 -t public public/index.php
php tests/run.php
```
Website: http://localhost:8080 · Admin: http://localhost:8080/adminhiring

## Highlights
- **SEO like the big job portals**: clean URLs for every search people make — `/jobs-in-delhi`, `/public-health-jobs`, `/education-jobs-in-mumbai`, `/jobs-in-maharashtra`, `/remote-ngo-jobs`, `/ngo-internships`, `/organisations/<name>`; Google **JobPosting** structured data on eligible jobs; Breadcrumb, Organization and WebSite/SearchAction schema; XML sitemaps (index + jobs/landings/organisations/content), RSS job feed, canonical URLs, thin-page `noindex` protection.
- **Scraper**: adapters for Greenhouse, Lever, ReliefWeb, JobPosting JSON-LD career pages, sitemaps and RSS; keeps raw records; validates each job against Google's required properties; normalises locations (Indian cities/states + world); deduplicates; auto-classifies into 19 sector categories; expires jobs. Runs by cron at 02:00 & 14:00 UTC.
- **Job seeker accounts**: email + password or Google sign-in; dashboard with profile & CV, saved jobs (synced across devices), applications, suggested jobs from the profile, job alerts, Pro services (mentorship, CV review, SOP, mock interviews…) and paid **Candidate Spotlight** (homepage + `/candidates`, contacts hidden from signed-out visitors).
- **Recruitment services** page for NGOs and social sector organisations, `/advertise` for event/job/course promotions, **Promotions & strips** managed from admin, AdSense-ready placements.
- **Automatic job alerts** with an email designer; Resend or SMTP delivery.
- **Fast**: anonymous full-page cache, self-hosted fonts, WebP images, long-lived asset caching.
- **Advanced job search**: keyword + location autocomplete, category, work mode, job type, experience, salary, posting date, region, organisation filters; saved jobs; mobile filter drawer.
- **Admin** (`/adminhiring`): dashboard, jobs/opportunities/blog/pages/organisations/categories/media, sources & runs & raw records & duplicates, messages, job reports, newsletter (subscribers, import/export, campaigns), paid alerts (Razorpay or manual), AdSense manager, team members with roles, settings, audit log, system health, 2FA.
- **Security**: strict CSP with nonces, CSRF on every form, honeypot + timing + rate limits on public forms, output escaping and HTML sanitiser, SSRF-safe fetcher (blocks private IPs, obeys robots.txt), bcrypt password hashing, account lockout, TOTP 2FA, encrypted secrets, image re-encoding, hardened `.htaccess`.

## Docs
- [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md) — Hostinger setup, cron, email, backups & restore
- [docs/ADMIN-GUIDE.md](docs/ADMIN-GUIDE.md) — using the admin panel
- [docs/SOURCES.md](docs/SOURCES.md) — source register and how to add sources
- [docs/TEST-REPORT.md](docs/TEST-REPORT.md) — what was tested

## Layout
```
app/            Core (router, DB, security…), Controllers (public + Admin), Services (Scraper, SEO, Ads, alerts…)
resources/views public and admin templates
routes/         web.php (public), admin.php (/adminhiring)
public/         web root: index.php, assets, uploads
database/       schema.sql, seeds, pages, sources, demo
cli/ cron/      installer, asset generator, scheduled jobs
tests/run.php   dependency-free test runner
```
