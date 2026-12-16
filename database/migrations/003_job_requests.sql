-- ============================================================
-- KaajBondhu migration 003 — job request lifecycle (Phase 5)
--
-- UP: idempotent (CREATE IF NOT EXISTS). Two tables:
--   job_requests       — one row per structured resident request (state machine column)
--   job_request_events — append-only timeline (actor, event, note, timestamp)
-- DOWN: drops ONLY these two tables (FK cascade); users/workers/
--   contact_requests and every other table untouched.
-- Same CREATEs live in database/schema.sql for fresh installs;
-- demo showcase rows are seeded in database/demo-data.sql.
-- ============================================================

-- ---------------- UP ----------------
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

-- ---------------- DOWN ----------------
-- DROP TABLE IF EXISTS job_request_events;
-- DROP TABLE IF EXISTS job_requests;
