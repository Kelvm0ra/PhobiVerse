-- Keamanan akun terapis (jalankan SEKALI, setelah membuat cadangan database).
-- Token API kini disimpan sebagai hash SHA-256 dengan waktu kedaluwarsa; token lama otomatis tidak berlaku
-- (semua terapis/pasien harus masuk lagi). Kolom Google/email untuk "Masuk dengan Google".

ALTER TABLE therapists
    ADD COLUMN api_token_expires DATETIME NULL,
    ADD COLUMN email VARCHAR(255) NULL,
    ADD COLUMN google_sub VARCHAR(64) NULL,
    ADD UNIQUE KEY uq_therapists_email (email),
    ADD UNIQUE KEY uq_therapists_google_sub (google_sub);

ALTER TABLE patients
    ADD COLUMN api_token_expires DATETIME NULL;

-- Pembatas percobaan masuk (bucket = hash username/IP).
CREATE TABLE IF NOT EXISTS login_attempts (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    bucket CHAR(64) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_login_attempts_bucket (bucket, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Ganti kata sandi database (jangan pakai root tanpa kata sandi). Ganti nilai di bawah, lalu isi config.local.php:
--   CREATE USER 'phobiverse'@'localhost' IDENTIFIED BY 'GANTI_DENGAN_KATA_SANDI_PANJANG';
--   GRANT SELECT, INSERT, UPDATE, DELETE ON phobiverse.* TO 'phobiverse'@'localhost';
--   FLUSH PRIVILEGES;

-- Headset milik terapis (kunci pairing disimpan terenkripsi; lihat headset_key_secret di config.local.php).
CREATE TABLE IF NOT EXISTS therapist_headsets (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    therapist_id BIGINT UNSIGNED NOT NULL,
    device_id VARCHAR(32) NOT NULL,
    name VARCHAR(60) NOT NULL DEFAULT 'Headset',
    key_enc TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_seen TIMESTAMP NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_therapist_headset (therapist_id, device_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
