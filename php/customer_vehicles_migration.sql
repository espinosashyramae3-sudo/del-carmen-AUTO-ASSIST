CREATE TABLE IF NOT EXISTS customer_vehicles (
  vehicle_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  customer_id INT UNSIGNED NOT NULL,
  vehicle_type VARCHAR(80) NOT NULL,
  vehicle_brand VARCHAR(100) DEFAULT NULL,
  vehicle_model VARCHAR(100) NOT NULL,
  vehicle_color VARCHAR(50) DEFAULT NULL,
  plate_number VARCHAR(30) DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (vehicle_id),
  KEY idx_customer_vehicles_customer (customer_id),
  CONSTRAINT fk_customer_vehicles_customer
    FOREIGN KEY (customer_id) REFERENCES users (user_id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
