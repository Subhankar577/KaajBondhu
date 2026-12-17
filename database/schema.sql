-- ============================================================
-- KaajBondhu - MySQL Database Schema (MySQL 8+ / MariaDB)
-- Database: kaajbondhu_db | Charset: utf8mb4
-- Import via phpMyAdmin: select DB -> Import -> schema.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS kaajbondhu_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE kaajbondhu_db;

SET FOREIGN_KEY_CHECKS = 0;

-- ---------- 1. users ----------
CREATE TABLE IF NOT EXISTS users (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(120) NOT NULL,
  mobile VARCHAR(20) NOT NULL,
  email VARCHAR(190) NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('user','worker','admin') NOT NULL DEFAULT 'user',
  status ENUM('active','suspended','pending') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_mobile (mobile),
  UNIQUE KEY uq_users_email (email),
  KEY idx_users_role (role),
  KEY idx_users_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- 2. categories ----------
CREATE TABLE IF NOT EXISTS categories (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  category_name VARCHAR(100) NOT NULL,
  slug VARCHAR(100) NOT NULL,
  description TEXT NULL,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_categories_slug (slug),
  KEY idx_categories_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- 3. workers ----------
CREATE TABLE IF NOT EXISTS workers (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  category_id BIGINT UNSIGNED NULL,
  other_category VARCHAR(120) NULL,
  profile_photo VARCHAR(255) NULL,
  village VARCHAR(120) NULL,
  post_office VARCHAR(120) NULL,
  pin_code VARCHAR(10) NULL,
  block VARCHAR(120) NULL,
  town VARCHAR(120) NULL,
  district VARCHAR(120) NULL,
  state VARCHAR(120) NULL,
  country VARCHAR(80) NOT NULL DEFAULT 'India',
  latitude DECIMAL(10,7) NULL,
  longitude DECIMAL(10,7) NULL,
  experience INT NOT NULL DEFAULT 0,
  daily_wage DECIMAL(10,2) NULL,
  skills TEXT NULL,
  description TEXT NULL,
  verification_status ENUM('pending','verified','rejected') NOT NULL DEFAULT 'pending',
  contact_visibility ENUM('public','request_only','hidden') NOT NULL DEFAULT 'request_only',
  is_demo TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_workers_user (user_id),
  KEY idx_workers_category (category_id),
  KEY idx_workers_location (district, pin_code, village, town),
  KEY idx_workers_verification (verification_status),
  KEY idx_workers_demo (is_demo),
  CONSTRAINT fk_workers_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_workers_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- 4. availability ----------
CREATE TABLE IF NOT EXISTS availability (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  worker_id BIGINT UNSIGNED NOT NULL,
  available_date DATE NOT NULL,
  status ENUM('available','partial','not_available') NOT NULL DEFAULT 'available',
  start_time TIME NULL,
  end_time TIME NULL,
  daily_wage DECIMAL(10,2) NULL,
  note VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_availability_worker_date (worker_id, available_date),
  KEY idx_availability_date_status (available_date, status),
  CONSTRAINT fk_availability_worker FOREIGN KEY (worker_id) REFERENCES workers(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- 5. ai_conversations ----------
CREATE TABLE IF NOT EXISTS ai_conversations (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NULL,
  title VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_ai_conv_user (user_id),
  CONSTRAINT fk_ai_conv_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- 6. ai_messages ----------
CREATE TABLE IF NOT EXISTS ai_messages (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  conversation_id BIGINT UNSIGNED NOT NULL,
  sender ENUM('user','assistant','system') NOT NULL,
  message TEXT NOT NULL,
  category VARCHAR(100) NULL,
  image_path VARCHAR(255) NULL,
  safety_warning TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_ai_msg_conv (conversation_id),
  CONSTRAINT fk_ai_msg_conv FOREIGN KEY (conversation_id) REFERENCES ai_conversations(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- 7. saved_workers ----------
CREATE TABLE IF NOT EXISTS saved_workers (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  worker_id BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_saved_user_worker (user_id, worker_id),
  KEY idx_saved_worker (worker_id),
  CONSTRAINT fk_saved_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_saved_worker FOREIGN KEY (worker_id) REFERENCES workers(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- 8. reports ----------
CREATE TABLE IF NOT EXISTS reports (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  reporter_id BIGINT UNSIGNED NULL,
  worker_id BIGINT UNSIGNED NOT NULL,
  reason VARCHAR(255) NOT NULL,
  description TEXT NULL,
  status ENUM('open','reviewed','resolved','dismissed') NOT NULL DEFAULT 'open',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_reports_worker (worker_id),
  KEY idx_reports_status (status),
  CONSTRAINT fk_reports_reporter FOREIGN KEY (reporter_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_reports_worker FOREIGN KEY (worker_id) REFERENCES workers(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- 9. contact_requests ----------
CREATE TABLE IF NOT EXISTS contact_requests (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  worker_id BIGINT UNSIGNED NOT NULL,
  message TEXT NULL,
  status ENUM('new','seen','replied','closed') NOT NULL DEFAULT 'new',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_contact_worker (worker_id),
  KEY idx_contact_user (user_id),
  CONSTRAINT fk_contact_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_contact_worker FOREIGN KEY (worker_id) REFERENCES workers(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- 10. admin_logs ----------
CREATE TABLE IF NOT EXISTS admin_logs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  admin_id BIGINT UNSIGNED NOT NULL,
  action VARCHAR(255) NOT NULL,
  target_type VARCHAR(100) NULL,
  target_id BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_admin_logs_admin (admin_id),
  KEY idx_admin_logs_created (created_at),
  CONSTRAINT fk_admin_logs_admin FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Phase 6 (trust & safety): verification record + report SLA/enum + audit snapshots
ALTER TABLE workers ADD COLUMN verified_by BIGINT UNSIGNED NULL;
ALTER TABLE workers ADD COLUMN verified_at TIMESTAMP NULL;
ALTER TABLE workers ADD COLUMN verification_note VARCHAR(255) NULL;
ALTER TABLE workers ADD COLUMN recheck_flag TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE workers ADD COLUMN is_suspended TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE reports ADD COLUMN reason_enum VARCHAR(32) NULL;
ALTER TABLE reports ADD COLUMN first_actioned_at TIMESTAMP NULL;
ALTER TABLE admin_logs ADD COLUMN before_json TEXT NULL;
ALTER TABLE admin_logs ADD COLUMN after_json TEXT NULL;
ALTER TABLE admin_logs ADD COLUMN session_ref VARCHAR(64) NULL;

-- ---------- 11. settings ----------
CREATE TABLE IF NOT EXISTS settings (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  setting_key VARCHAR(100) NOT NULL,
  setting_value TEXT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_settings_key (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- 12. search_history (supports user recent searches) ----------
CREATE TABLE IF NOT EXISTS search_history (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  query_summary VARCHAR(255) NOT NULL,
  query_string VARCHAR(500) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_search_history_user (user_id, created_at),
  CONSTRAINT fk_search_history_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------- Seed: service categories ----------
INSERT INTO categories (category_name, slug, description, status) VALUES
  ('Plumbing', 'plumber', 'Tap, pipe, bathroom and water-line repair.', 'active'),
  ('Electrical', 'electrician', 'Wiring, switches, fans, lights and appliances.', 'active'),
  ('Carpentry', 'carpenter', 'Furniture, doors, windows and wood work.', 'active'),
  ('Painting', 'painter', 'House painting, putty and finishing work.', 'active'),
  ('Masonry', 'mason', 'Brick, plaster, tiles and construction finishing.', 'active'),
  ('Construction Labour', 'construction-labour', 'Daily-wage construction support work.', 'active'),
  ('Mechanical Repair', 'mechanic', 'Bicycle, motorbike and small machine repair.', 'active'),
  ('Agricultural Work', 'agriculture', 'Field work, harvesting and farm support.', 'active'),
  ('Cleaning', 'cleaning', 'House and premises cleaning services.', 'active'),
  ('Other Services', 'other', 'Other local services not listed above.', 'active')
ON DUPLICATE KEY UPDATE category_name = VALUES(category_name);

-- ---------- Seed: default settings ----------
INSERT INTO settings (setting_key, setting_value) VALUES
  ('app_name', 'KaajBondhu'),
  ('pilot_location', 'Debra'),
  ('pilot_district', 'Paschim Medinipur'),
  ('pilot_state', 'West Bengal'),
  ('country', 'India'),
  ('currency', 'INR'),
  ('timezone', 'Asia/Kolkata'),
  ('contact_email', 'support@kaajbondhu.example'),
  ('demo_mode', '0')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);

-- ---------- Phase 3: worker services & service areas (migration 001) ----------
-- See database/migrations/001_worker_services_and_areas.sql (up/down + idempotent backfill).
CREATE TABLE IF NOT EXISTS worker_services (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  worker_id BIGINT UNSIGNED NOT NULL,
  category_id BIGINT UNSIGNED NOT NULL,
  other_label VARCHAR(120) NULL,
  is_primary TINYINT(1) NOT NULL DEFAULT 0,
  sort_order INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_worker_service (worker_id, category_id),
  KEY idx_ws_worker (worker_id),
  KEY idx_ws_category (category_id),
  CONSTRAINT fk_ws_worker FOREIGN KEY (worker_id) REFERENCES workers(id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_ws_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS worker_service_areas (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  worker_id BIGINT UNSIGNED NOT NULL,
  area_type ENUM('village','town','block','district','pin') NOT NULL,
  value VARCHAR(120) NOT NULL,
  radius_km INT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_worker_area (worker_id, area_type, value),
  KEY idx_wsa_worker (worker_id),
  CONSTRAINT fk_wsa_worker FOREIGN KEY (worker_id) REFERENCES workers(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Phase 5: job request lifecycle (migration 003) ----------
-- See database/migrations/003_job_requests.sql (up/down). contact_requests stays
-- untouched for the simple quick-contact flow; job_requests is the structured lifecycle.
CREATE TABLE IF NOT EXISTS job_requests (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  requester_user_id BIGINT UNSIGNED NOT NULL,
  worker_id BIGINT UNSIGNED NOT NULL,
  category_id BIGINT UNSIGNED NULL,
  description TEXT NOT NULL,
  preferred_date_start DATE NULL,
  preferred_date_end DATE NULL,
  locality VARCHAR(120) NULL,
  contact_preference ENUM('phone','whatsapp','either') NOT NULL DEFAULT 'either',
  status ENUM('draft','submitted','accepted','declined','expired','in_progress','completed','cancelled') NOT NULL DEFAULT 'draft',
  agreed_date DATE NULL,
  agreed_note VARCHAR(255) NULL,
  decline_reason ENUM('too_far','not_my_trade','unavailable','other') NULL,
  cancelled_by ENUM('resident','worker') NULL,
  cancel_reason ENUM('no_longer_needed','found_someone_else','schedule_conflict','other') NULL,
  worker_completed_at TIMESTAMP NULL,
  requester_hidden TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_jr_requester (requester_user_id),
  KEY idx_jr_worker (worker_id),
  KEY idx_jr_status (status, created_at),
  CONSTRAINT fk_jr_requester FOREIGN KEY (requester_user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_jr_worker FOREIGN KEY (worker_id) REFERENCES workers(id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_jr_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS job_request_events (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  request_id BIGINT UNSIGNED NOT NULL,
  actor_user_id BIGINT UNSIGNED NULL,
  actor_role ENUM('resident','worker','system') NOT NULL,
  event ENUM('created','submitted','accepted','declined','expired','started','completion_confirmed_worker','completed','cancelled','reply','override_used','auto_completed') NOT NULL,
  note VARCHAR(500) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_jre_request (request_id, id),
  CONSTRAINT fk_jre_request FOREIGN KEY (request_id) REFERENCES job_requests(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
