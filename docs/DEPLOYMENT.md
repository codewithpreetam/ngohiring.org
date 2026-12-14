# Deploying NGO Hiring on Hostinger (shared / Business / Cloud hosting)

Requirements: PHP **8.3+** with `pdo_mysql, curl, mbstring, openssl, sodium, fileinfo, gd (WebP), intl, dom`, MySQL 8 / MariaDB 10.6+, SSL. No Node, Docker, Redis or Composer needed.

## Recommended: Hostinger + GitHub auto-deploy

The code lives in the GitHub repository **codewithpreetam/ngohiring.org** (branch `main`). Hostinger pulls it into `public_html`, and every push to GitHub updates the live site automatically. `.env`, uploaded images, CVs and caches stay on the server and are never overwritten by a deployment.

**1. Prepare the website in hPanel**
- **Websites → Add website** for `ngohiring.org` (or open it if it exists), and point the domain to Hostinger (step 5 below).
- **Advanced → PHP Configuration**: choose **PHP 8.3**, and check the extensions listed at the top of this guide are ticked (`intl`, `sodium`, `gd`, `fileinfo`, `curl`, `mbstring`, `pdo_mysql`, `dom`).
- **Files → File Manager → public_html**: it must be **empty** before Git can deploy into it. Delete Hostinger's placeholder files (`default.php`, `index.html`); download a backup first if anything else is there.

**2. Connect GitHub (hPanel → Advanced → GIT)**
- Repository: `https://github.com/codewithpreetam/ngohiring.org.git`
- Branch: `main`
- Directory: leave **empty** (deploys into `public_html`)
- Press **Create**, then **Deploy**. `public_html` now contains `app/`, `public/`, `storage/` and the rest. The `.htaccess` in `public_html` sends visitors to `public/` and blocks the code folders, `.git` and `.env`.

**3. Turn on automatic updates**
- In the same GIT section, open **Auto Deployment** and copy the **Webhook URL**.
- On GitHub: repository → **Settings → Webhooks → Add webhook**. Payload URL: the webhook URL; Content type: `application/json`; event: **Just the push event**; Active ✓ → **Add webhook**.
- From now on: commit and push (VS Code: **Source Control → Commit → Sync Changes**), and Hostinger deploys within a minute. GitHub → Settings → Webhooks → *Recent Deliveries* shows each call (a green tick means it worked).

**4. Database and `.env`**
- **Databases → MySQL Databases**: create a database and user with a strong password. Hostinger adds a prefix (e.g. `u123456789_ngohiring`): copy the full names.
- **File Manager → public_html → New file** named `.env`. Paste the contents of `dist/hostinger.env.txt` from your computer (it already has a fresh `APP_KEY`, `CRON_TOKEN` and `INSTALL_TOKEN`) and fill in `DB_NAME`, `DB_USER` and `DB_PASS`. Save. Keep a private copy: the site cannot read its saved secrets without the same `APP_KEY`.

**5. Install**
- Open `https://ngohiring.org/install/<INSTALL_TOKEN>` (the value from `.env`), enter your name, admin email and a password of 10+ characters, and press **Install / upgrade**.
- Then delete the `INSTALL_TOKEN` line from `.env`, sign in at `https://ngohiring.org/adminhiring` and turn on two-factor authentication (Profile).

**6. Then:** SSL and Force HTTPS (section 5), the two cron jobs (section 6, using the `public_html` path: `/home/USER/domains/ngohiring.org/public_html/cron/run.php` and `.../public_html/cron/mail.php`), email (section 7) and the checklist in section 8.

**When an update changes the database** (new tables or columns; noted in the commit or in this guide), run the upgrade once after it deploys: with SSH, `cd ~/domains/ngohiring.org/public_html && php cli/install.php --no-schema`; without SSH, see "Updating the code" at the end of this guide. Then *System health → Clear caches*.

The manual steps below (sections 1–4) are only needed if you upload files without GitHub.

## 1. Create the database
hPanel → **Databases → MySQL Databases** → create a database + user with a strong password. Note host (usually `localhost`), name, user, password.

## 2. Upload the files
Use the release package `dist/ngohiring-release.zip`: it is the whole site **without** your local `.env`, logs, caches, CVs, test accounts or original photo files. Unzip it on Hostinger (hPanel → File Manager → Extract) into the `ngohiring/` folder below. Never upload your local `.env`: make a new one from `.env.example` (step 3).

Recommended layout (keeps code and `.env` out of the web root):

```
/home/USER/domains/ngohiring.org/
├── ngohiring/          ← upload everything here (app, cli, cron, database, public, resources, routes, storage, tests, docs, .env)
└── public_html/        ← make this point at ngohiring/public
```

Option A (best): in hPanel → **Websites → Advanced → Change website root / Document root**, set it to `ngohiring/public`.

Option B: upload the whole project *into* `public_html/`. The root `.htaccess` forwards every request to `public/` and blocks `app/`, `storage/`, `.env` etc. This is a safety net; option A is still preferred.

Make `storage/` (and its subfolders) and `public/uploads/` writable (755 for folders is enough on Hostinger).

## 3. Configure `.env`
Copy `.env.example` to `.env` (in the project root, **not** inside `public/`) and fill in:

| Key | Value |
|---|---|
| `APP_ENV` | `production` (turns on caching, `robots.txt` allows crawling, hides errors) |
| `APP_DEBUG` | `false` |
| `APP_URL` | `https://ngohiring.org` (no trailing slash) |
| `APP_KEY` | 64 random hex chars: `php -r "echo bin2hex(random_bytes(32));"` — **never change it later**, it encrypts saved SMTP/Razorpay secrets |
| `DISPLAY_TZ` | `Asia/Kolkata` |
| `DB_*` | from step 1 |
| `CRON_TOKEN` | only if you must use the web cron (step 6) |
| `INSTALL_TOKEN` | only for the web installer (step 4, option B) — remove it afterwards |
| `PAGE_CACHE` | leave empty: anonymous pages are cached automatically in production; `0` turns it off |

## 4. Install
**Option A — SSH / Terminal** (hPanel → **Advanced → SSH Access**):

```bash
cd ~/domains/ngohiring.org/ngohiring
php cli/install.php --admin-email=you@your-domain.org --admin-password='A-Long-Unique-Password' --admin-name="Your Name"
# add --demo to load clearly-labelled sample blog posts/opportunities (delete later from the dashboard)
php cli/generate-assets.php     # (re)builds logo sizes, favicons, OG image
php tests/run.php               # should end with "67 passed"
```

**Option B — no SSH (web installer)**
1. In `.env` set `INSTALL_TOKEN=` to 32 random characters (e.g. from a password generator; letters, digits, `-` and `_` only).
2. Open `https://ngohiring.org/install/<your INSTALL_TOKEN>`, enter your name, admin email and a password of 10+ characters, and press **Install / upgrade**.
3. When it says *Installation complete*, delete the `INSTALL_TOKEN` line from `.env`. The installer also locks itself (`storage/installed.lock`) and returns 404 from then on.
4. Logos and favicons are already in `public/assets/img`; `cli/generate-assets.php` is only needed if you change the logo files.

Then sign in at **https://ngohiring.org/adminhiring**, change the password if it is short, and turn on 2-factor authentication (Profile).

## 5. SSL & domain (ngohiring.org)
1. hPanel → **Domains**: point `ngohiring.org` to this hosting (nameservers or A record), and add `www` as an alias.
2. hPanel → **Security → SSL** → install the free SSL and enable *Force HTTPS*.
3. In `public/.htaccess`, remove the `#` from the 4 "Canonical host" lines so `http://` and `www.` always redirect to `https://ngohiring.org`. The app also sends HSTS once it is served over HTTPS. Set `APP_URL=https://ngohiring.org` (no `www`, no trailing slash): the app itself also redirects `www.` and trailing-slash addresses to it.

## 6. Cron jobs (hPanel → Advanced → Cron Jobs)
Hostinger runs cron in UTC.

| Schedule | Command | Purpose |
|---|---|---|
| `0 2,14 * * *` | `/usr/bin/php /home/USER/domains/ngohiring.org/ngohiring/cron/run.php` | Scraper + expiry + sitemap refresh (02:00 & 14:00 UTC = 07:30 & 19:30 IST) |
| `15 * * * *` | `/usr/bin/php /home/USER/domains/ngohiring.org/ngohiring/cron/mail.php` | Newsletter batches, automatic job-alert emails, alert and Spotlight expiry, scheduled publishing, Google Indexing API updates, IndexNow (Bing and others), daily SEO check |

Use the PHP path hPanel shows (e.g. `/opt/alt/php83/usr/bin/php`) if `/usr/bin/php` is an older version. *Admin → System health* shows when each cron last ran.

No CLI cron available? Set `CRON_TOKEN` in `.env` and call `https://ngohiring.org/cron/<CRON_TOKEN>/scrape` and `/cron/<CRON_TOKEN>/mail` from an external scheduler.

## 7. Email
*Admin → Settings → Email delivery* chooses the provider. **Auto** uses Resend when a Resend API key is saved, otherwise SMTP.

**Resend (recommended for alerts and newsletters)**
1. Create an account at resend.com → **Domains → Add domain** `ngohiring.org`, and add the DNS records it shows (hPanel → Domains → DNS). Wait until the domain shows *Verified*.
2. **API keys → Create** (sending access only) and paste it into *Settings → Email delivery → Resend API key*. Set *From address* to e.g. `alerts@ngohiring.org` and, optionally, a *Reply-to* mailbox.
3. Press **Send test**.

**Hostinger SMTP (fallback)** — create a mailbox (e.g. `hello@ngohiring.org`) in hPanel → Emails, then in *Admin → Settings → Email* enter host `smtp.hostinger.com`, port `465`, encryption `SSL`, the full mailbox as username, and its password. Press **Send test**. Add SPF / DKIM / DMARC records (hPanel → Emails → Email deliverability) so newsletters land in the inbox.

## 7b. Google sign-in for job seekers
1. console.cloud.google.com → create a project → **APIs & Services → OAuth consent screen**: External, app name *NGO Hiring*, support email, authorised domain `ngohiring.org`, scopes `openid`, `email`, `profile`. Publish the app.
2. **Credentials → Create credentials → OAuth client ID → Web application**.
   - Authorised JavaScript origin: `https://ngohiring.org`
   - Authorised redirect URI: `https://ngohiring.org/auth/google/callback`
3. Paste the Client ID and Client secret into *Admin → Settings → Job seekers & sign-in*. The "Continue with Google" button appears automatically; email + password sign-in always works.

## 8. After launch
1. *Settings → SEO*: add the Google Search Console verification code, then submit `https://ngohiring.org/sitemap.xml` in Search Console and Bing Webmaster Tools (Bing can import the site from Search Console).
1b. *Settings → SEO & analytics*: tick **IndexNow** and save. A key file is created at `/indexnow-key.txt`; the hourly cron then tells Bing, Yandex and others about every new, changed or removed page. Check *System → SEO* after the next hour: it should say "Accepted".
1c. *System → SEO → Run SEO check now* and look through anything it lists.
2. *Ads & AdSense*: add your `ca-pub-…` ID after AdSense approval; `/ads.txt` is generated automatically.
3. *Settings → Payments*: add Razorpay keys (test keys first). Webhook: `https://ngohiring.org/webhooks/razorpay`, event `payment.captured`. Visitors outside India pay in US dollars: switch on **International payments** in the Razorpay Dashboard (Account & Settings), or dollar payments will be refused.
   - Optional: putting Cloudflare (free plan) in front of the site sends each visitor's country (`CF-IPCountry`), so visitors from abroad see dollars on their very first page instead of after one automatic reload.
4. *Settings → Contact & founder*: check the founder LinkedIn, Topmate and profile links and the social links (filled in on install), and add a WhatsApp phone number if you want the "Message us on WhatsApp" button.
4b. *Settings → SEO & analytics → Google for Jobs*: connect the Google Indexing API (step-by-step guide on that card) so new jobs reach Google within minutes.
4c. The dashboard must **not** show "Search engines are blocked on this copy". If it does, `APP_ENV` in `.env` is not `production`.
5. Review every *Source* (permission + terms) before enabling more.
6. *Settings → Job seekers & sign-in*: choose whether job seekers must sign in before applying (on by default — job pages stay public for Google), set the Spotlight price and duration.
7. A fresh install has no test data: jobs arrive from the scraper's first run (07:30 or 19:30 IST, or press *Sources → Run all enabled*). Only if you imported the development database, delete the local test data (see TEST-REPORT.md → "Test data to remove").

## Speed
- Anonymous visitors get a full-page cache (`storage/cache/pages`, 5–60 min per page type). Any admin save clears it; *System health → Clear caches* also clears it. Signed-in visitors are never served cached pages.
- Fonts are self-hosted (`public/assets/fonts`), images are WebP and lazy-loaded, CSS/JS are versioned and cached for a year by `.htaccess`.
- In hPanel enable **LiteSpeed Cache / CDN** if offered; keep PHP at 8.3 with OPcache on.

## Backup & restore
**Backups** — Hostinger takes daily/weekly backups (hPanel → Files → Backups). In addition:

```bash
# database (run weekly via cron, keep a few copies off-server)
mysqldump --single-transaction -h localhost -u DB_USER -p DB_NAME | gzip > ~/backups/ngohiring-$(date +%F).sql.gz
# uploaded images + .env
tar czf ~/backups/ngohiring-files-$(date +%F).tgz -C ~/domains/ngohiring.org/ngohiring .env public/uploads
```
Store `.env` safely: without the same `APP_KEY`, saved SMTP/Razorpay secrets cannot be decrypted (re-enter them if lost).

**Restore**
1. Upload the code (same version), restore `.env` and `public/uploads/`.
2. `gunzip < ngohiring-YYYY-MM-DD.sql.gz | mysql -h localhost -u DB_USER -p DB_NAME`
3. `php cli/install.php --no-schema` (safe: only adds missing seed rows and upgrades columns), then clear caches in *System health*.

## Updating the code
Upload changed files, then run `php cli/install.php --no-schema` (adds new tables such as `seo_overrides`, `seo_audit` and `indexnow_queue`, upgrades columns and seeds new rows) and *System health → Clear caches*. Without SSH: delete `storage/installed.lock`, set `INSTALL_TOKEN` again, open the installer, tick **Upgrade only**, then remove the token. The schema uses `CREATE TABLE IF NOT EXISTS`; future migrations are listed in `schema_migrations`.
