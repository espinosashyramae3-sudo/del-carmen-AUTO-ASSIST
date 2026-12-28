ALTER TABLE users
  ADD COLUMN google_subject VARCHAR(255) NULL,
  ADD UNIQUE KEY uq_users_google_subject (google_subject);

CREATE TABLE password_reset_tokens (
  token_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL,
  created_at DATETIME NOT NULL,
  expires_at DATETIME NOT NULL,
  PRIMARY KEY (token_id),
  UNIQUE KEY uq_password_reset_user (user_id),
  UNIQUE KEY uq_password_reset_hash (token_hash),
  KEY idx_password_reset_expiry (expires_at),
  CONSTRAINT fk_password_reset_user
    FOREIGN KEY (user_id) REFERENCES users (user_id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
