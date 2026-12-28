ALTER TABLE service_requests
  MODIFY request_status ENUM(
    'pending',
    'accepted',
    'confirmed',
    'processing',
    'ongoing',
    'completed',
    'canceled'
  ) NOT NULL DEFAULT 'pending';
