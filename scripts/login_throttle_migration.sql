-- Chọn database Flora hiện tại trước khi chạy file này.
CREATE TABLE IF NOT EXISTS login_throttle (
    bucket_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
    attempts INT UNSIGNED NOT NULL,
    expires_at BIGINT UNSIGNED NOT NULL,
    KEY idx_login_throttle_expiry (expires_at)
) ENGINE=InnoDB;
