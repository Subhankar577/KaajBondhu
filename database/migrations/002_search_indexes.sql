-- ============================================================
-- KaajBondhu migration 002 — search performance indexes (Phase 4.4)
--
-- UP (MySQL): run once against the target DB. Re-running fails
--   harmlessly if the index already exists (MySQL has no
--   CREATE INDEX IF NOT EXISTS); check information_schema first
--   if you need a guarded deploy.
--   Covered predicates: wage sorts (daily_wage), experience sort
--   (experience). Category/verification/location/availability
--   indexes already exist from schema.sql:
--     idx_workers_category (category_id)
--     idx_workers_verification (verification_status)
--     idx_workers_location (district, pin_code, village, town)
--     idx_availability_date_status (available_date, status)
--     uq_availability_worker_date (worker_id, available_date)
--
-- DOWN: drops ONLY the two indexes added here — no tables, no rows.
-- ============================================================

-- ---------------- UP (MySQL) ----------------
CREATE INDEX idx_workers_wage ON workers (daily_wage);
CREATE INDEX idx_workers_experience ON workers (experience);

-- ---------------- UP (SQLite preview seam) ----------------
-- CREATE INDEX IF NOT EXISTS idx_workers_wage ON workers (daily_wage);
-- CREATE INDEX IF NOT EXISTS idx_workers_experience ON workers (experience);

-- ---------------- DOWN ----------------
-- MySQL:   DROP INDEX idx_workers_wage ON workers;
--          DROP INDEX idx_workers_experience ON workers;
-- SQLite:  DROP INDEX IF EXISTS idx_workers_wage;
--          DROP INDEX IF EXISTS idx_workers_experience;
