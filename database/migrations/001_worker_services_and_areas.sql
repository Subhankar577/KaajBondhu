-- ============================================================
-- KaajBondhu migration 001 — worker_services + worker_service_areas
-- Phase 3 (worker supply): multi-services & service areas.
--
-- UP:  idempotent (safe to run twice). Adds the two tables and
--      backfills ONE primary service row per existing worker from
--      workers.category_id. NEVER modifies workers rows, never
--      touches workers.is_demo, copies other_category verbatim.
-- DOWN: drops ONLY the two new tables. Original worker rows,
--      availability and all legacy columns are untouched.
--
-- MySQL target; statements are written so the same UP section can
-- be executed through the SQLite preview seam after the usual
-- type translation (see tools/preview/convert.py rules).
-- ============================================================

-- ---------------- UP ----------------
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

-- Idempotent backfill: one primary row per worker that has a category
-- and does not already have any worker_services row.
INSERT INTO worker_services (worker_id, category_id, other_label, is_primary, sort_order)
SELECT w.id, w.category_id, w.other_category, 1, 0
FROM workers w
WHERE w.category_id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM worker_services s WHERE s.worker_id = w.id);

-- ---------------- DOWN ----------------
-- Drops new tables only; never deletes original worker rows.
-- DROP TABLE IF EXISTS worker_service_areas;
-- DROP TABLE IF EXISTS worker_services;
