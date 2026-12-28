ALTER TABLE payments
  ADD COLUMN customer_id INT(10) UNSIGNED NULL AFTER request_id,
  ADD COLUMN labor_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER amount,
  ADD COLUMN parts_cost DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER labor_fee,
  ADD COLUMN additional_charges DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER parts_cost,
  ADD COLUMN payment_category ENUM('ONLINE','OVER_THE_COUNTER') NULL AFTER additional_charges,
  ADD COLUMN rejection_reason TEXT NULL AFTER transaction_reference,
  ADD COLUMN verified_by INT(10) UNSIGNED NULL AFTER rejection_reason,
  ADD COLUMN verified_at DATETIME NULL AFTER payment_date,
  ADD COLUMN receipt_number VARCHAR(50) NULL AFTER verified_at,
  ADD COLUMN final_amount_confirmed TINYINT(1) NOT NULL DEFAULT 0 AFTER receipt_number,
  ADD COLUMN final_amount_confirmed_by INT(10) UNSIGNED NULL AFTER final_amount_confirmed,
  ADD COLUMN final_amount_confirmed_at DATETIME NULL AFTER final_amount_confirmed_by,
  ADD COLUMN repair_completed_at DATETIME NULL AFTER final_amount_confirmed_at,
  ADD COLUMN paid_at DATETIME NULL AFTER repair_completed_at,
  ADD COLUMN updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP() ON UPDATE CURRENT_TIMESTAMP() AFTER created_at,
  ADD UNIQUE KEY uq_payments_request (request_id),
  ADD KEY idx_payments_customer (customer_id),
  ADD KEY idx_payments_category (payment_category),
  ADD KEY idx_payments_receipt (receipt_number);

ALTER TABLE payments
  MODIFY payment_method ENUM('cash','gcash','bank_transfer','other') NULL,
  MODIFY payment_status ENUM('Unpaid','Pending','For Verification','Paid','Rejected','Failed') NOT NULL DEFAULT 'Unpaid';

ALTER TABLE payments
  ADD CONSTRAINT fk_payments_customer FOREIGN KEY (customer_id)
    REFERENCES users(user_id) ON UPDATE CASCADE,
  ADD CONSTRAINT fk_payments_verified_by FOREIGN KEY (verified_by)
    REFERENCES users(user_id) ON UPDATE CASCADE,
  ADD CONSTRAINT fk_payments_confirmed_by FOREIGN KEY (final_amount_confirmed_by)
    REFERENCES users(user_id) ON UPDATE CASCADE;

CREATE TABLE IF NOT EXISTS payment_submission_history (
  submission_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  payment_id INT UNSIGNED NOT NULL,
  reference_number VARCHAR(150) NULL,
  proof_of_payment VARCHAR(255) NULL,
  submission_status ENUM('For Verification','Rejected','Paid') NOT NULL,
  rejection_reason TEXT NULL,
  submitted_at DATETIME NOT NULL,
  reviewed_by INT UNSIGNED NULL,
  reviewed_at DATETIME NULL,
  PRIMARY KEY (submission_id),
  KEY idx_submission_payment (payment_id),
  KEY idx_submission_status (submission_status),
  CONSTRAINT fk_submission_payment FOREIGN KEY (payment_id)
    REFERENCES payments(payment_id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_submission_reviewer FOREIGN KEY (reviewed_by)
    REFERENCES users(user_id) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

