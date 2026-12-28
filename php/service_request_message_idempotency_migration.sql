ALTER TABLE service_request_messages
  ADD COLUMN client_message_id CHAR(32) NULL,
  ADD UNIQUE KEY uq_request_messages_sender_client_id (sender_id, client_message_id);
