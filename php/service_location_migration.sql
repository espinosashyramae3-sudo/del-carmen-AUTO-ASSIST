ALTER TABLE service_requests
  ADD COLUMN IF NOT EXISTS latitude DECIMAL(10,7) NULL,
  ADD COLUMN IF NOT EXISTS longitude DECIMAL(10,7) NULL,
  ADD COLUMN IF NOT EXISTS location_landmark VARCHAR(255) NULL;

CREATE TABLE IF NOT EXISTS breakdown_locations (
  location_id INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  customer_id INT(10) UNSIGNED NOT NULL,
  address VARCHAR(160) NOT NULL,
  landmark VARCHAR(255) DEFAULT NULL,
  latitude DECIMAL(10,7) NOT NULL,
  longitude DECIMAL(10,7) NOT NULL,
  status VARCHAR(30) NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (location_id),
  KEY idx_breakdown_locations_customer_created (customer_id, created_at),
  CONSTRAINT fk_breakdown_locations_customer
    FOREIGN KEY (customer_id) REFERENCES users (user_id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
