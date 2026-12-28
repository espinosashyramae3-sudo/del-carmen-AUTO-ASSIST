ALTER TABLE service_requests
  ADD COLUMN submission_token CHAR(32) NULL,
  ADD UNIQUE KEY uq_service_requests_submission_token (submission_token);
