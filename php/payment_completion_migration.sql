ALTER TABLE payments
  MODIFY payment_status ENUM(
    'Unpaid',
    'Pending Cash',
    'For Verification',
    'Paid',
    'Rejected',
    'Failed'
  ) NOT NULL DEFAULT 'Unpaid';

UPDATE payments SET payment_status='Pending Cash'
WHERE payment_status='Pending';

ALTER TABLE payments
  MODIFY payment_status ENUM(
    'Unpaid',
    'Pending Cash',
    'For Verification',
    'Paid',
    'Rejected',
    'Failed'
  ) NOT NULL DEFAULT 'Unpaid';

CREATE TABLE IF NOT EXISTS gcash_payment_config (
  config_id TINYINT UNSIGNED NOT NULL DEFAULT 1,
  account_name VARCHAR(150) NULL,
  account_number VARCHAR(50) NULL,
  qr_image_path VARCHAR(255) NULL,
  updated_by INT UNSIGNED NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP() ON UPDATE CURRENT_TIMESTAMP(),
  PRIMARY KEY (config_id),
  CONSTRAINT fk_gcash_config_admin
    FOREIGN KEY (updated_by) REFERENCES users(user_id) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO gcash_payment_config (config_id, account_name, account_number)
VALUES (1, NULL, NULL)
ON DUPLICATE KEY UPDATE config_id=config_id;
