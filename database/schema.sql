-- NGOHiring database schema (MySQL 5.7+/MariaDB 10.4+). All timestamps are UTC.
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS schema_migrations (
  version VARCHAR(50) NOT NULL PRIMARY KEY,
  applied_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admin_users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('super_admin','admin','editor','content_manager') NOT NULL DEFAULT 'editor',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  totp_secret VARCHAR(255) NULL,
  avatar_url VARCHAR(500) NULL,
  session_version INT UNSIGNED NOT NULL DEFAULT 1,
  failed_attempts INT UNSIGNED NOT NULL DEFAULT 0,
  locked_until DATETIME NULL,
  last_login_at DATETIME NULL,
  last_login_ip VARCHAR(64) NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  UNIQUE KEY uq_admin_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rate_limits (
  k VARCHAR(64) NOT NULL PRIMARY KEY,
  hits INT UNSIGNED NOT NULL DEFAULT 0,
  reset_at DATETIME NOT NULL,
  KEY idx_rl_reset (reset_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS settings (
  k VARCHAR(100) NOT NULL PRIMARY KEY,
  v MEDIUMTEXT NULL,
  updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admin_activity_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  admin_id INT UNSIGNED NULL,
  action VARCHAR(100) NOT NULL,
  entity_type VARCHAR(50) NULL,
  entity_id BIGINT UNSIGNED NULL,
  details TEXT NULL,
  ip_hash VARCHAR(64) NULL,
  created_at DATETIME NOT NULL,
  KEY idx_log_admin (admin_id),
  KEY idx_log_entity (entity_type, entity_id),
  KEY idx_log_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS countries (
  code CHAR(2) NOT NULL PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  slug VARCHAR(100) NOT NULL,
  region VARCHAR(50) NOT NULL,
  UNIQUE KEY uq_country_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS organisations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(200) NOT NULL,
  slug VARCHAR(200) NOT NULL,
  website VARCHAR(500) NULL,
  logo_url VARCHAR(500) NULL,
  logo_origin VARCHAR(500) NULL,
  logo_source VARCHAR(20) NULL,
  logo_checked_at DATETIME NULL,
  wd_checked_at DATETIME NULL,
  description TEXT NULL,
  org_type VARCHAR(60) NULL,
  city VARCHAR(100) NULL,
  country_code CHAR(2) NULL,
  linkedin_url VARCHAR(500) NULL,
  is_verified TINYINT(1) NOT NULL DEFAULT 0,
  is_featured TINYINT(1) NOT NULL DEFAULT 0,
  is_demo TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  UNIQUE KEY uq_org_slug (slug),
  KEY idx_org_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  slug VARCHAR(120) NOT NULL,
  kind ENUM('job','content') NOT NULL DEFAULT 'job',
  icon VARCHAR(40) NULL,
  description TEXT NULL,
  keywords TEXT NULL COMMENT 'Comma-separated classification keywords (editable)',
  sort_order INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  UNIQUE KEY uq_cat_slug (kind, slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sources (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  organisation VARCHAR(200) NULL,
  base_url VARCHAR(500) NOT NULL,
  careers_url VARCHAR(500) NULL,
  source_type ENUM('employer','government','multilateral','aggregator_api','other') NOT NULL DEFAULT 'employer',
  method ENUM('jsonld','sitemap','greenhouse','lever','ashby','rss','reliefweb','oracle','workable','bamboohr','recruitee','personio') NOT NULL DEFAULT 'jsonld',
  config TEXT NULL COMMENT 'JSON adapter configuration',
  allowed_hosts VARCHAR(500) NULL,
  terms_notes TEXT NULL,
  republish_permission ENUM('unknown','summary_only','full') NOT NULL DEFAULT 'summary_only',
  rate_limit_ms INT UNSIGNED NOT NULL DEFAULT 1500,
  max_items INT UNSIGNED NOT NULL DEFAULT 50,
  auto_publish TINYINT(1) NOT NULL DEFAULT 1,
  enabled TINYINT(1) NOT NULL DEFAULT 0,
  last_run_at DATETIME NULL,
  last_success_at DATETIME NULL,
  last_status VARCHAR(20) NULL,
  last_error TEXT NULL,
  consecutive_failures INT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  KEY idx_src_enabled (enabled, last_run_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS source_rules (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  source_id INT UNSIGNED NOT NULL,
  rule_key VARCHAR(80) NOT NULL,
  rule_value TEXT NULL,
  updated_at DATETIME NOT NULL,
  UNIQUE KEY uq_rule (source_id, rule_key),
  CONSTRAINT fk_rule_source FOREIGN KEY (source_id) REFERENCES sources(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS source_permissions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  source_id INT UNSIGNED NOT NULL,
  permission ENUM('unknown','summary_only','full') NOT NULL,
  evidence TEXT NULL,
  recorded_by INT UNSIGNED NULL,
  recorded_at DATETIME NOT NULL,
  KEY idx_perm_source (source_id),
  CONSTRAINT fk_perm_source FOREIGN KEY (source_id) REFERENCES sources(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS scraper_runs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  trigger_type ENUM('cron','manual','test') NOT NULL DEFAULT 'cron',
  source_id INT UNSIGNED NULL,
  status ENUM('running','success','partial','failed','skipped') NOT NULL DEFAULT 'running',
  started_at DATETIME NOT NULL,
  finished_at DATETIME NULL,
  sources_processed INT UNSIGNED NOT NULL DEFAULT 0,
  items_found INT UNSIGNED NOT NULL DEFAULT 0,
  items_valid INT UNSIGNED NOT NULL DEFAULT 0,
  items_invalid INT UNSIGNED NOT NULL DEFAULT 0,
  items_published INT UNSIGNED NOT NULL DEFAULT 0,
  items_updated INT UNSIGNED NOT NULL DEFAULT 0,
  items_duplicate INT UNSIGNED NOT NULL DEFAULT 0,
  items_skipped INT UNSIGNED NOT NULL DEFAULT 0,
  errors INT UNSIGNED NOT NULL DEFAULT 0,
  expired INT UNSIGNED NOT NULL DEFAULT 0,
  checkpoint TEXT NULL,
  triggered_by INT UNSIGNED NULL,
  KEY idx_run_started (started_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS scraper_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  run_id INT UNSIGNED NULL,
  source_id INT UNSIGNED NULL,
  level ENUM('debug','info','warning','error') NOT NULL DEFAULT 'info',
  message VARCHAR(1000) NOT NULL,
  context TEXT NULL,
  created_at DATETIME NOT NULL,
  KEY idx_slog_run (run_id),
  KEY idx_slog_source (source_id, created_at),
  KEY idx_slog_level (level, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS jobs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(220) NOT NULL,
  title VARCHAR(250) NOT NULL,
  organisation_id INT UNSIGNED NULL,
  org_name VARCHAR(200) NOT NULL,
  description MEDIUMTEXT NULL,
  summary TEXT NULL,
  responsibilities MEDIUMTEXT NULL,
  requirements MEDIUMTEXT NULL,
  qualifications TEXT NULL,
  experience_min TINYINT UNSIGNED NULL,
  experience_max TINYINT UNSIGNED NULL,
  experience_text VARCHAR(200) NULL,
  education VARCHAR(200) NULL,
  city VARCHAR(100) NULL,
  city_slug VARCHAR(100) NULL,
  state VARCHAR(100) NULL,
  state_slug VARCHAR(100) NULL,
  country_code CHAR(2) NULL,
  region VARCHAR(50) NULL,
  postal_code VARCHAR(20) NULL,
  street_address VARCHAR(255) NULL,
  work_mode ENUM('onsite','remote','hybrid') NULL,
  employment_type VARCHAR(20) NULL,
  salary_min DECIMAL(14,2) NULL,
  salary_max DECIMAL(14,2) NULL,
  salary_currency CHAR(3) NULL,
  salary_unit ENUM('HOUR','DAY','WEEK','MONTH','YEAR') NULL,
  vacancies SMALLINT UNSIGNED NULL,
  date_posted DATETIME NULL,
  valid_through DATETIME NULL,
  apply_url VARCHAR(1000) NULL,
  apply_email VARCHAR(190) NULL,
  source_url VARCHAR(1000) NULL,
  external_id VARCHAR(190) NULL,
  posting_type ENUM('automated','manual') NOT NULL DEFAULT 'manual',
  status ENUM('draft','review','scheduled','published','expired','closed','archived') NOT NULL DEFAULT 'draft',
  publish_at DATETIME NULL,
  is_featured TINYINT(1) NOT NULL DEFAULT 0,
  is_urgent TINYINT(1) NOT NULL DEFAULT 0,
  is_demo TINYINT(1) NOT NULL DEFAULT 0,
  full_description_allowed TINYINT(1) NOT NULL DEFAULT 1,
  fingerprint CHAR(40) NULL,
  admin_overrides TEXT NULL COMMENT 'JSON array of fields edited by admin; scraper will not overwrite these',
  classification_meta TEXT NULL,
  seo_title VARCHAR(200) NULL,
  seo_description VARCHAR(320) NULL,
  views INT UNSIGNED NOT NULL DEFAULT 0,
  apply_clicks INT UNSIGNED NOT NULL DEFAULT 0,
  last_checked_at DATETIME NULL,
  check_failures TINYINT UNSIGNED NOT NULL DEFAULT 0,
  closed_reason VARCHAR(200) NULL,
  created_by INT UNSIGNED NULL,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  UNIQUE KEY uq_job_slug (slug),
  KEY idx_job_status (status, publish_at, date_posted),
  KEY idx_job_fp (fingerprint),
  KEY idx_job_org (organisation_id),
  KEY idx_job_city (city_slug),
  KEY idx_job_state (state_slug),
  KEY idx_job_country (country_code),
  KEY idx_job_type (employment_type),
  KEY idx_job_mode (work_mode),
  KEY idx_job_valid (valid_through),
  KEY idx_job_featured (is_featured),
  FULLTEXT KEY ft_job (title, org_name, summary, city, state),
  CONSTRAINT fk_job_org FOREIGN KEY (organisation_id) REFERENCES organisations(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS raw_jobs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  source_id INT UNSIGNED NOT NULL,
  run_id INT UNSIGNED NULL,
  external_id VARCHAR(190) NULL,
  source_url VARCHAR(1000) NOT NULL,
  url_hash CHAR(40) NOT NULL,
  payload MEDIUMTEXT NOT NULL,
  payload_hash CHAR(40) NOT NULL,
  validation_status ENUM('valid','invalid','expired') NOT NULL,
  validation_errors TEXT NULL,
  job_id INT UNSIGNED NULL,
  fetched_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  UNIQUE KEY uq_raw (source_id, url_hash),
  KEY idx_raw_job (job_id),
  KEY idx_raw_status (validation_status),
  CONSTRAINT fk_raw_source FOREIGN KEY (source_id) REFERENCES sources(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS job_sources (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  job_id INT UNSIGNED NOT NULL,
  source_id INT UNSIGNED NOT NULL,
  raw_job_id BIGINT UNSIGNED NULL,
  source_url VARCHAR(1000) NOT NULL,
  url_hash CHAR(40) NOT NULL,
  external_id VARCHAR(190) NULL,
  first_seen_at DATETIME NOT NULL,
  last_seen_at DATETIME NOT NULL,
  UNIQUE KEY uq_job_source (source_id, url_hash),
  KEY idx_js_job (job_id),
  CONSTRAINT fk_js_job FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE CASCADE,
  CONSTRAINT fk_js_source FOREIGN KEY (source_id) REFERENCES sources(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS duplicate_candidates (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  job_id INT UNSIGNED NOT NULL,
  candidate_job_id INT UNSIGNED NOT NULL,
  score DECIMAL(5,2) NOT NULL,
  reasons VARCHAR(500) NULL,
  status ENUM('pending','merged','dismissed') NOT NULL DEFAULT 'pending',
  decided_by INT UNSIGNED NULL,
  decided_at DATETIME NULL,
  merge_snapshot MEDIUMTEXT NULL,
  created_at DATETIME NOT NULL,
  UNIQUE KEY uq_dup (job_id, candidate_job_id),
  KEY idx_dup_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS job_categories (
  job_id INT UNSIGNED NOT NULL,
  category_id INT UNSIGNED NOT NULL,
  confidence DECIMAL(4,2) NOT NULL DEFAULT 1.00,
  is_manual TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (job_id, category_id),
  KEY idx_jc_cat (category_id),
  CONSTRAINT fk_jc_job FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE CASCADE,
  CONSTRAINT fk_jc_cat FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS job_locations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  job_id INT UNSIGNED NOT NULL,
  city VARCHAR(100) NULL,
  city_slug VARCHAR(100) NULL,
  state VARCHAR(100) NULL,
  country_code CHAR(2) NULL,
  KEY idx_jl_job (job_id),
  KEY idx_jl_city (city_slug),
  CONSTRAINT fk_jl_job FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS skills (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  slug VARCHAR(100) NOT NULL,
  UNIQUE KEY uq_skill_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS job_skills (
  job_id INT UNSIGNED NOT NULL,
  skill_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (job_id, skill_id),
  CONSTRAINT fk_jsk_job FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE CASCADE,
  CONSTRAINT fk_jsk_skill FOREIGN KEY (skill_id) REFERENCES skills(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- "schemes" in the brief: unified table for schemes, fellowships, scholarships and grants.
CREATE TABLE IF NOT EXISTS opportunities (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  type ENUM('scheme','fellowship','scholarship','grant','tender','event') NOT NULL,
  title VARCHAR(250) NOT NULL,
  slug VARCHAR(220) NOT NULL,
  provider VARCHAR(200) NULL,
  organisation_id INT UNSIGNED NULL,
  overview TEXT NULL,
  description MEDIUMTEXT NULL,
  eligibility MEDIUMTEXT NULL,
  beneficiaries TEXT NULL,
  benefits TEXT NULL,
  funding_amount DECIMAL(14,2) NULL,
  currency CHAR(3) NULL,
  location VARCHAR(200) NULL,
  opening_date DATE NULL,
  deadline DATETIME NULL,
  apply_url VARCHAR(1000) NULL,
  source_url VARCHAR(1000) NULL,
  featured_image VARCHAR(500) NULL,
  category_id INT UNSIGNED NULL,
  status ENUM('draft','scheduled','published','expired','closed','archived') NOT NULL DEFAULT 'draft',
  publish_at DATETIME NULL,
  review_date DATE NULL,
  is_featured TINYINT(1) NOT NULL DEFAULT 0,
  is_demo TINYINT(1) NOT NULL DEFAULT 0,
  seo_title VARCHAR(200) NULL,
  seo_description VARCHAR(320) NULL,
  notice_type VARCHAR(60) NULL,
  reference_no VARCHAR(150) NULL,
  procurement_method VARCHAR(150) NULL,
  country_code CHAR(2) NULL,
  region VARCHAR(60) NULL,
  external_id VARCHAR(80) NULL,
  source_id INT UNSIGNED NULL,
  last_seen_at DATETIME NULL,
  event_start DATETIME NULL,
  event_end DATETIME NULL,
  event_mode VARCHAR(20) NULL,
  views INT UNSIGNED NOT NULL DEFAULT 0,
  created_by INT UNSIGNED NULL,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  UNIQUE KEY uq_opp_slug (type, slug),
  KEY idx_opp_status (type, status, publish_at),
  KEY idx_opp_deadline (deadline),
  KEY idx_opp_ext (external_id),
  FULLTEXT KEY ft_opp (title, provider, overview)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Blogs and news share one table distinguished by type (blog | news).
CREATE TABLE IF NOT EXISTS posts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  type ENUM('blog','news') NOT NULL,
  title VARCHAR(250) NOT NULL,
  slug VARCHAR(220) NOT NULL,
  excerpt TEXT NULL,
  body MEDIUMTEXT NULL,
  featured_image VARCHAR(500) NULL,
  author_name VARCHAR(120) NULL,
  category_id INT UNSIGNED NULL,
  source_name VARCHAR(200) NULL,
  source_url VARCHAR(1000) NULL,
  canonical_url VARCHAR(1000) NULL,
  status ENUM('draft','scheduled','published','archived') NOT NULL DEFAULT 'draft',
  publish_at DATETIME NULL,
  is_featured TINYINT(1) NOT NULL DEFAULT 0,
  is_demo TINYINT(1) NOT NULL DEFAULT 0,
  correction_note TEXT NULL,
  seo_title VARCHAR(200) NULL,
  seo_description VARCHAR(320) NULL,
  views INT UNSIGNED NOT NULL DEFAULT 0,
  created_by INT UNSIGNED NULL,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  UNIQUE KEY uq_post_slug (type, slug),
  KEY idx_post_status (type, status, publish_at),
  FULLTEXT KEY ft_post (title, excerpt)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS content_tags (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  slug VARCHAR(100) NOT NULL,
  UNIQUE KEY uq_tag_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS content_tag_relations (
  tag_id INT UNSIGNED NOT NULL,
  entity_type ENUM('post','opportunity','job') NOT NULL,
  entity_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (tag_id, entity_type, entity_id),
  KEY idx_ctr_entity (entity_type, entity_id),
  CONSTRAINT fk_ctr_tag FOREIGN KEY (tag_id) REFERENCES content_tags(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS content_revisions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  entity_type VARCHAR(30) NOT NULL,
  entity_id INT UNSIGNED NOT NULL,
  data MEDIUMTEXT NOT NULL,
  admin_id INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  KEY idx_rev_entity (entity_type, entity_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS media_library (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  path VARCHAR(500) NOT NULL,
  original_name VARCHAR(255) NULL,
  mime VARCHAR(60) NOT NULL,
  size INT UNSIGNED NOT NULL,
  width INT UNSIGNED NULL,
  height INT UNSIGNED NULL,
  alt_text VARCHAR(255) NULL,
  uploaded_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(120) NOT NULL,
  title VARCHAR(200) NOT NULL,
  body MEDIUMTEXT NULL,
  blocks MEDIUMTEXT NULL,
  seo_title VARCHAR(200) NULL,
  seo_description VARCHAR(320) NULL,
  show_in_footer TINYINT(1) NOT NULL DEFAULT 1,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  UNIQUE KEY uq_page_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS contact_messages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kind ENUM('contact','service','career_service','report','advertise') NOT NULL DEFAULT 'contact',
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL,
  phone VARCHAR(30) NULL,
  organisation VARCHAR(200) NULL,
  service VARCHAR(100) NULL,
  subject VARCHAR(200) NULL,
  message TEXT NOT NULL,
  related_url VARCHAR(1000) NULL,
  status ENUM('new','read','replied','archived','spam') NOT NULL DEFAULT 'new',
  admin_notes TEXT NULL,
  ip_hash VARCHAR(64) NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  KEY idx_msg_status (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS newsletter_subscribers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL,
  name VARCHAR(120) NULL,
  status ENUM('pending','subscribed','unsubscribed','bounced') NOT NULL DEFAULT 'pending',
  token CHAR(40) NOT NULL,
  source VARCHAR(60) NULL,
  interests VARCHAR(255) NULL,
  ip_hash VARCHAR(64) NULL,
  confirmed_at DATETIME NULL,
  unsubscribed_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  UNIQUE KEY uq_sub_email (email),
  UNIQUE KEY uq_sub_token (token),
  KEY idx_sub_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS newsletter_campaigns (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  subject VARCHAR(200) NOT NULL,
  preheader VARCHAR(200) NULL,
  body_html MEDIUMTEXT NOT NULL,
  blocks MEDIUMTEXT NULL,
  include_latest_jobs TINYINT(1) NOT NULL DEFAULT 0,
  status ENUM('draft','scheduled','recurring','queued','sending','sent','cancelled') NOT NULL DEFAULT 'draft',
  repeat_weeks TINYINT UNSIGNED NOT NULL DEFAULT 1,
  repeat_day TINYINT UNSIGNED NOT NULL DEFAULT 1,
  repeat_time CHAR(5) NOT NULL DEFAULT '09:00',
  skip_if_empty TINYINT(1) NOT NULL DEFAULT 1,
  next_run_at DATETIME NULL,
  last_run_at DATETIME NULL,
  parent_id INT UNSIGNED NULL,
  recipients_total INT UNSIGNED NOT NULL DEFAULT 0,
  sent_count INT UNSIGNED NOT NULL DEFAULT 0,
  failed_count INT UNSIGNED NOT NULL DEFAULT 0,
  scheduled_at DATETIME NULL,
  sent_at DATETIME NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS newsletter_queue (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  campaign_id INT UNSIGNED NOT NULL,
  subscriber_id INT UNSIGNED NOT NULL,
  status ENUM('pending','sent','failed') NOT NULL DEFAULT 'pending',
  attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  error VARCHAR(500) NULL,
  sent_at DATETIME NULL,
  UNIQUE KEY uq_queue (campaign_id, subscriber_id),
  KEY idx_queue_status (status, campaign_id),
  CONSTRAINT fk_q_campaign FOREIGN KEY (campaign_id) REFERENCES newsletter_campaigns(id) ON DELETE CASCADE,
  CONSTRAINT fk_q_sub FOREIGN KEY (subscriber_id) REFERENCES newsletter_subscribers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS job_alerts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL,
  phone VARCHAR(30) NULL,
  plan ENUM('free','weekly','monthly') NOT NULL,
  frequency ENUM('daily','weekly','monthly') NOT NULL DEFAULT 'daily',
  price DECIMAL(10,2) NOT NULL,
  currency CHAR(3) NOT NULL DEFAULT 'INR',
  opportunity_types VARCHAR(200) NULL,
  categories VARCHAR(500) NULL,
  locations VARCHAR(500) NULL,
  work_modes VARCHAR(100) NULL,
  employment_types VARCHAR(200) NULL,
  experience VARCHAR(20) NULL,
  keywords VARCHAR(255) NULL,
  positions VARCHAR(500) NULL,
  status ENUM('unconfirmed','pending_payment','active','paused','expired','cancelled') NOT NULL DEFAULT 'pending_payment',
  candidate_id INT UNSIGNED NULL,
  token CHAR(40) NOT NULL,
  starts_at DATETIME NULL,
  expires_at DATETIME NULL,
  last_sent_at DATETIME NULL,
  sent_count INT UNSIGNED NOT NULL DEFAULT 0,
  admin_notes TEXT NULL,
  ip_hash VARCHAR(64) NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  UNIQUE KEY uq_alert_token (token),
  KEY idx_alert_status (status, expires_at),
  KEY idx_alert_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  alert_id INT UNSIGNED NULL,
  candidate_id INT UNSIGNED NULL,
  purpose VARCHAR(20) NOT NULL DEFAULT 'alert',
  provider VARCHAR(30) NOT NULL DEFAULT 'razorpay',
  order_id VARCHAR(100) NULL,
  payment_id VARCHAR(100) NULL,
  amount DECIMAL(10,2) NOT NULL,
  currency CHAR(3) NOT NULL DEFAULT 'INR',
  status ENUM('created','paid','failed','refunded','manual') NOT NULL DEFAULT 'created',
  notes VARCHAR(500) NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  UNIQUE KEY uq_pay_order (order_id),
  KEY idx_pay_alert (alert_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ad_slots (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  placement VARCHAR(60) NOT NULL,
  name VARCHAR(120) NOT NULL,
  description VARCHAR(255) NULL,
  ad_type ENUM('adsense','custom') NOT NULL DEFAULT 'adsense',
  adsense_slot VARCHAR(40) NULL,
  ad_format VARCHAR(30) NOT NULL DEFAULT 'auto',
  custom_html TEXT NULL,
  pages VARCHAR(255) NOT NULL DEFAULT 'all',
  device ENUM('all','desktop','mobile') NOT NULL DEFAULT 'all',
  enabled TINYINT(1) NOT NULL DEFAULT 0,
  impressions_note VARCHAR(255) NULL,
  updated_at DATETIME NOT NULL,
  UNIQUE KEY uq_ad_placement (placement)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS job_reports (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  job_id INT UNSIGNED NULL,
  reason VARCHAR(60) NOT NULL,
  details TEXT NULL,
  email VARCHAR(190) NULL,
  status ENUM('new','reviewed','actioned') NOT NULL DEFAULT 'new',
  ip_hash VARCHAR(64) NULL,
  created_at DATETIME NOT NULL,
  KEY idx_rep_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------------
-- Candidate accounts (job seekers)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS candidates (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NULL,
  google_sub VARCHAR(64) NULL,
  email_verified_at DATETIME NULL,
  slug VARCHAR(140) NULL,
  headline VARCHAR(160) NULL,
  phone VARCHAR(30) NULL,
  city VARCHAR(100) NULL,
  state VARCHAR(100) NULL,
  country_code CHAR(2) NULL DEFAULT 'IN',
  experience_years TINYINT UNSIGNED NULL,
  job_title VARCHAR(160) NULL,
  employer VARCHAR(160) NULL,
  education VARCHAR(255) NULL,
  preferred_categories VARCHAR(300) NULL,
  preferred_locations VARCHAR(300) NULL,
  work_modes VARCHAR(60) NULL,
  skills VARCHAR(1000) NULL,
  languages VARCHAR(255) NULL,
  bio TEXT NULL,
  linkedin_url VARCHAR(300) NULL,
  portfolio_url VARCHAR(300) NULL,
  photo_url VARCHAR(500) NULL,
  cv_path VARCHAR(255) NULL,
  cv_name VARCHAR(190) NULL,
  cv_uploaded_at DATETIME NULL,
  employment MEDIUMTEXT NULL,
  education_list TEXT NULL,
  certifications TEXT NULL,
  volunteering TEXT NULL,
  awards TEXT NULL,
  languages_list VARCHAR(600) NULL,
  job_prefs TEXT NULL,
  cv_url VARCHAR(500) NULL,
  open_to_work TINYINT(1) NOT NULL DEFAULT 1,
  spotlight_status ENUM('none','pending_payment','active','paused','expired') NOT NULL DEFAULT 'none',
  spotlight_until DATETIME NULL,
  spotlight_consent_at DATETIME NULL,
  spotlight_views INT UNSIGNED NOT NULL DEFAULT 0,
  marketing_opt_in TINYINT(1) NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  session_version INT UNSIGNED NOT NULL DEFAULT 1,
  failed_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  locked_until DATETIME NULL,
  last_login_at DATETIME NULL,
  admin_notes TEXT NULL,
  ip_hash VARCHAR(64) NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  UNIQUE KEY uq_cand_email (email),
  UNIQUE KEY uq_cand_google (google_sub),
  UNIQUE KEY uq_cand_slug (slug),
  KEY idx_cand_spot (spotlight_status, spotlight_until)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS candidate_tokens (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  candidate_id INT UNSIGNED NOT NULL,
  purpose ENUM('verify','reset') NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  UNIQUE KEY uq_ctok (token_hash),
  KEY idx_ctok_cand (candidate_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS candidate_saved_jobs (
  candidate_id INT UNSIGNED NOT NULL,
  job_id INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (candidate_id, job_id),
  KEY idx_csj_job (job_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS candidate_applications (
  candidate_id INT UNSIGNED NOT NULL,
  job_id INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (candidate_id, job_id),
  KEY idx_capp_job (job_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pro_requests (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  candidate_id INT UNSIGNED NOT NULL,
  service VARCHAR(40) NOT NULL,
  message TEXT NULL,
  preferred_time VARCHAR(120) NULL,
  status ENUM('new','contacted','scheduled','completed','cancelled') NOT NULL DEFAULT 'new',
  admin_notes TEXT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  KEY idx_pro_status (status),
  KEY idx_pro_cand (candidate_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Promotions: sponsored strips / banners sold directly (events, jobs, courses…)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS promotions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(160) NOT NULL,
  body VARCHAR(400) NULL,
  cta_label VARCHAR(40) NULL,
  url VARCHAR(1000) NULL,
  image_url VARCHAR(500) NULL,
  label VARCHAR(30) NULL,
  theme VARCHAR(20) NOT NULL DEFAULT 'maroon',
  placement VARCHAR(30) NOT NULL DEFAULT 'top_strip',
  pages VARCHAR(100) NOT NULL DEFAULT 'all',
  device ENUM('all','desktop','mobile') NOT NULL DEFAULT 'all',
  starts_at DATETIME NULL,
  ends_at DATETIME NULL,
  status ENUM('draft','active','paused') NOT NULL DEFAULT 'draft',
  priority INT NOT NULL DEFAULT 0,
  dismissible TINYINT(1) NOT NULL DEFAULT 1,
  advertiser_name VARCHAR(160) NULL,
  advertiser_email VARCHAR(190) NULL,
  amount DECIMAL(10,2) NULL,
  notes TEXT NULL,
  impressions INT UNSIGNED NOT NULL DEFAULT 0,
  clicks INT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  KEY idx_promo_live (status, placement, starts_at, ends_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS google_indexing (
  job_id INT UNSIGNED NOT NULL PRIMARY KEY,
  url VARCHAR(500) NOT NULL,
  notified_type ENUM('URL_UPDATED','URL_DELETED') NOT NULL,
  hash CHAR(32) NOT NULL DEFAULT '',
  ok TINYINT(1) NOT NULL DEFAULT 0,
  attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  status_code SMALLINT NULL,
  error VARCHAR(255) NULL,
  notified_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS google_indexing_log (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  url VARCHAR(500) NOT NULL,
  type VARCHAR(12) NOT NULL,
  status_code SMALLINT NULL,
  created_at DATETIME NOT NULL,
  KEY idx_gil_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS seo_overrides (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  path VARCHAR(500) NOT NULL,
  path_hash CHAR(40) NOT NULL,
  title VARCHAR(200) NULL,
  description VARCHAR(320) NULL,
  h1 VARCHAR(200) NULL,
  intro TEXT NULL,
  canonical_url VARCHAR(500) NULL,
  robots VARCHAR(60) NULL,
  og_title VARCHAR(200) NULL,
  og_description VARCHAR(320) NULL,
  og_image VARCHAR(500) NULL,
  focus_keyword VARCHAR(120) NULL,
  schema_json MEDIUMTEXT NULL,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  UNIQUE KEY uq_seo_path (path_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS seo_audit (
  url_hash CHAR(40) NOT NULL PRIMARY KEY,
  url VARCHAR(1000) NOT NULL,
  page_type VARCHAR(40) NULL,
  in_sitemap TINYINT(1) NOT NULL DEFAULT 0,
  status_code SMALLINT NULL,
  title VARCHAR(300) NULL,
  description VARCHAR(500) NULL,
  canonical VARCHAR(1000) NULL,
  robots VARCHAR(120) NULL,
  h1_count TINYINT UNSIGNED NOT NULL DEFAULT 0,
  h1 VARCHAR(300) NULL,
  img_no_alt SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  ld_types VARCHAR(300) NULL,
  issues TEXT NULL,
  checked_at DATETIME NOT NULL,
  KEY idx_seo_audit_checked (checked_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS indexnow_queue (
  url_hash CHAR(40) NOT NULL PRIMARY KEY,
  url VARCHAR(1000) NOT NULL,
  lastmod DATETIME NULL,
  in_sitemap TINYINT(1) NOT NULL DEFAULT 1,
  queued_at DATETIME NOT NULL,
  sent_at DATETIME NULL,
  status_code SMALLINT NULL,
  KEY idx_indexnow_sent (sent_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- Careers pages submitted by organisations; an approved one becomes a scraper source.
-- Where fellowships, grants, tenders and events are collected from automatically (Admin → Job sources).
CREATE TABLE IF NOT EXISTS opportunity_sources (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  method VARCHAR(30) NOT NULL,
  config TEXT NULL,
  types VARCHAR(120) NULL,
  enabled TINYINT(1) NOT NULL DEFAULT 1,
  every_hours SMALLINT UNSIGNED NOT NULL DEFAULT 6,
  max_items SMALLINT UNSIGNED NOT NULL DEFAULT 200,
  last_run_at DATETIME NULL,
  last_status VARCHAR(20) NULL,
  last_message VARCHAR(500) NULL,
  last_found INT UNSIGNED NOT NULL DEFAULT 0,
  last_added INT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  UNIQUE KEY uq_oppsrc_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS source_requests (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  organisation VARCHAR(200) NOT NULL,
  website VARCHAR(500) NULL,
  careers_url VARCHAR(500) NOT NULL,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL,
  phone VARCHAR(30) NULL,
  note TEXT NULL,
  status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  source_id INT UNSIGNED NULL,
  decided_by INT UNSIGNED NULL,
  decided_at DATETIME NULL,
  ip_hash CHAR(64) NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  KEY idx_sr_status (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Organisations behind fellowships, grants, tenders and events (matched to opportunities by name) and their logos.
CREATE TABLE IF NOT EXISTS providers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(200) NOT NULL,
  name_key VARCHAR(190) NOT NULL,
  website VARCHAR(500) NULL,
  logo_url VARCHAR(500) NULL,
  logo_origin VARCHAR(500) NULL,
  logo_source VARCHAR(20) NULL,
  checked_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  UNIQUE KEY uq_provider_key (name_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
