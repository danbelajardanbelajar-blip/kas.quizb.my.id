-- Hanya untuk database MySQL yang dibuat sebelum ada login username. Impor sekali.
-- Pemasangan baru cukup memakai schema.sql.
ALTER TABLE users
    MODIFY google_id VARCHAR(64) NULL,
    ADD username VARCHAR(30) NULL UNIQUE AFTER google_id,
    ADD password_hash VARCHAR(255) NULL AFTER username,
    ADD gagal_masuk INT UNSIGNED NOT NULL DEFAULT 0 AFTER password_hash,
    ADD kunci_sampai DATETIME NULL AFTER gagal_masuk;
