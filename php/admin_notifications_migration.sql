CREATE TABLE IF NOT EXISTS admin_notifications (
  notification_id INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  admin_id INT(10) UNSIGNED NOT NULL,
  message TEXT NOT NULL,
  notification_type VARCHAR(50) NOT NULL,
  related_id INT(10) UNSIGNED DEFAULT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (notification_id),
  UNIQUE KEY uq_admin_notification_event (admin_id, notification_type, related_id),
  KEY idx_admin_notifications_unread (admin_id, is_read, created_at),
  CONSTRAINT fk_admin_notifications_admin
    FOREIGN KEY (admin_id) REFERENCES users (user_id)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO admin_notifications
  (admin_id, message, notification_type, related_id, is_read, created_at)
SELECT n.user_id, n.message, 'service_request', n.request_id, n.is_read, n.created_at
FROM notifications AS n
INNER JOIN users AS u ON u.user_id = n.user_id
WHERE u.role = 'admin' AND n.request_id IS NOT NULL
ON DUPLICATE KEY UPDATE notification_id = admin_notifications.notification_id;
