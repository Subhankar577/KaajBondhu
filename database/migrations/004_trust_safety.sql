-- ============================================================
-- KaajBondhu migration 004 — trust, safety & administration
-- Phase 6: evidence-based verification record, report enum/SLA,
--          audit snapshots.
--
-- UP:  idempotent-ish ALTERs (guarded comments note re-run safety:
--      MySQL has no ADD COLUMN IF NOT EXISTS, so re-running errors —
--      run ONCE per environment; the SQLite preview seam applies it
--      to a fresh copy). Adds:
--        workers:  verified_by, verified_at, verification_note,
--                  recheck_flag, is_suspended
--        reports:  reason_enum, first_actioned_at
--                  (reporter_id already exists — no duplicate column)
--        admin_logs: before_json, after_json, session_ref
--      No rows are modified; no columns are dropped.
--
-- DOWN: drops ONLY the columns added here (commented; run in order).
--       reports.reporter_id (pre-existing) is untouched.
--
-- Statements are written portably: plain ADD COLUMN works on both
-- MySQL and the SQLite preview seam after convert.py type translation.
-- ============================================================

-- ---------------- UP ----------------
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

-- ---------------- DOWN ----------------
-- SQLite seam (uncomment to roll back; MySQL: same statements):
-- ALTER TABLE admin_logs DROP COLUMN session_ref;
-- ALTER TABLE admin_logs DROP COLUMN after_json;
-- ALTER TABLE admin_logs DROP COLUMN before_json;
-- ALTER TABLE reports DROP COLUMN first_actioned_at;
-- ALTER TABLE reports DROP COLUMN reason_enum;
-- ALTER TABLE workers DROP COLUMN is_suspended;
-- ALTER TABLE workers DROP COLUMN recheck_flag;
-- ALTER TABLE workers DROP COLUMN verification_note;
-- ALTER TABLE workers DROP COLUMN verified_at;
-- ALTER TABLE workers DROP COLUMN verified_by;
