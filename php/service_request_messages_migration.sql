CREATE TABLE IF NOT EXISTS service_request_messages (
  message_id INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  request_id INT(10) UNSIGNED NOT NULL,
  sender_id INT(10) UNSIGNED NOT NULL,
  receiver_id INT(10) UNSIGNED NOT NULL,
  message TEXT NOT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (message_id),
  KEY idx_request_messages_thread (request_id, created_at, message_id),
  KEY idx_request_messages_receiver (receiver_id, is_read, created_at),
  CONSTRAINT fk_request_messages_request
    FOREIGN KEY (request_id) REFERENCES service_requests (request_id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_request_messages_sender
    FOREIGN KEY (sender_id) REFERENCES users (user_id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_request_messages_receiver
    FOREIGN KEY (receiver_id) REFERENCES users (user_id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
