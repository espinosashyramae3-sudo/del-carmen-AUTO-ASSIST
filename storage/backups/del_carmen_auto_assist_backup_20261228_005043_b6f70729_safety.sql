-- Del Carmen Poblacion Auto Assist Database Backup
-- Database: del_carmen_auto_assist
-- Created: 2026-12-28 00:50:43
-- Includes table structures and records.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS=0;

DROP TABLE IF EXISTS `admin_notifications`;
DROP TABLE IF EXISTS `breakdown_locations`;
DROP TABLE IF EXISTS `customer_vehicles`;
DROP TABLE IF EXISTS `gcash_payment_config`;
DROP TABLE IF EXISTS `mechanic_profiles`;
DROP TABLE IF EXISTS `mechanics`;
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `password_reset_tokens`;
DROP TABLE IF EXISTS `payment_submission_history`;
DROP TABLE IF EXISTS `payment_transactions`;
DROP TABLE IF EXISTS `payments`;
DROP TABLE IF EXISTS `request_services`;
DROP TABLE IF EXISTS `request_status_history`;
DROP TABLE IF EXISTS `reviews`;
DROP TABLE IF EXISTS `schedules`;
DROP TABLE IF EXISTS `service_request_messages`;
DROP TABLE IF EXISTS `service_requests`;
DROP TABLE IF EXISTS `services`;
DROP TABLE IF EXISTS `shop_services`;
DROP TABLE IF EXISTS `shops`;
DROP TABLE IF EXISTS `staff_members`;
DROP TABLE IF EXISTS `users`;

CREATE TABLE `admin_notifications` (
  `notification_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `admin_id` int(10) unsigned NOT NULL,
  `message` text NOT NULL,
  `notification_type` varchar(50) NOT NULL,
  `related_id` int(10) unsigned DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`notification_id`),
  UNIQUE KEY `uq_admin_notification_event` (`admin_id`,`notification_type`,`related_id`),
  KEY `idx_admin_notifications_unread` (`admin_id`,`is_read`,`created_at`),
  CONSTRAINT `fk_admin_notifications_admin` FOREIGN KEY (`admin_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=225 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `breakdown_locations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) NOT NULL,
  `address` varchar(160) NOT NULL,
  `landmark` varchar(255) DEFAULT NULL,
  `latitude` decimal(10,7) NOT NULL,
  `longitude` decimal(10,7) NOT NULL,
  `status` varchar(30) DEFAULT 'confirmed',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=72 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `customer_vehicles` (
  `vehicle_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `customer_id` int(10) unsigned NOT NULL,
  `vehicle_type` varchar(80) NOT NULL,
  `vehicle_brand` varchar(100) DEFAULT NULL,
  `vehicle_model` varchar(100) NOT NULL,
  `vehicle_color` varchar(50) DEFAULT NULL,
  `plate_number` varchar(30) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`vehicle_id`),
  KEY `idx_customer_vehicles_customer` (`customer_id`),
  CONSTRAINT `fk_customer_vehicles_customer` FOREIGN KEY (`customer_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `gcash_payment_config` (
  `config_id` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `account_name` varchar(150) DEFAULT NULL,
  `account_number` varchar(50) DEFAULT NULL,
  `qr_image_path` varchar(255) DEFAULT NULL,
  `updated_by` int(10) unsigned DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`config_id`),
  KEY `fk_gcash_config_admin` (`updated_by`),
  CONSTRAINT `fk_gcash_config_admin` FOREIGN KEY (`updated_by`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `mechanic_profiles` (
  `mechanic_profile_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `specialization` varchar(150) DEFAULT NULL,
  `years_experience` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `availability` enum('available','busy','unavailable') NOT NULL DEFAULT 'available',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`mechanic_profile_id`),
  UNIQUE KEY `user_id` (`user_id`),
  CONSTRAINT `fk_mechanic_profile_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `mechanics` (
  `mechanic_id` int(11) NOT NULL AUTO_INCREMENT,
  `full_name` varchar(150) NOT NULL,
  `role` varchar(100) NOT NULL DEFAULT 'Mechanic',
  `specialization` varchar(150) NOT NULL,
  `contact_number` varchar(30) DEFAULT NULL,
  `profile_image` varchar(255) DEFAULT NULL,
  `availability_status` enum('Available','Busy','Offline') NOT NULL DEFAULT 'Available',
  `account_status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',
  `years_experience` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`mechanic_id`),
  KEY `idx_mechanic_availability` (`availability_status`,`account_status`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `notifications` (
  `notification_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `request_id` int(10) unsigned DEFAULT NULL,
  `title` varchar(150) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`notification_id`),
  KEY `fk_notification_request` (`request_id`),
  KEY `idx_notifications_user_read` (`user_id`,`is_read`,`created_at`),
  CONSTRAINT `fk_notification_request` FOREIGN KEY (`request_id`) REFERENCES `service_requests` (`request_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_notification_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=655 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `password_reset_tokens` (
  `token_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `token_hash` char(64) NOT NULL,
  `created_at` datetime NOT NULL,
  `expires_at` datetime NOT NULL,
  PRIMARY KEY (`token_id`),
  UNIQUE KEY `uq_password_reset_user` (`user_id`),
  UNIQUE KEY `uq_password_reset_hash` (`token_hash`),
  KEY `idx_password_reset_expiry` (`expires_at`),
  CONSTRAINT `fk_password_reset_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `payment_submission_history` (
  `submission_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `payment_id` int(10) unsigned NOT NULL,
  `reference_number` varchar(150) DEFAULT NULL,
  `proof_of_payment` varchar(255) DEFAULT NULL,
  `submission_status` enum('For Verification','Rejected','Paid') NOT NULL,
  `rejection_reason` text DEFAULT NULL,
  `submitted_at` datetime NOT NULL,
  `reviewed_by` int(10) unsigned DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`submission_id`),
  UNIQUE KEY `uq_submission_reference` (`reference_number`),
  KEY `idx_submission_payment` (`payment_id`),
  KEY `idx_submission_status` (`submission_status`),
  KEY `fk_submission_reviewer` (`reviewed_by`),
  CONSTRAINT `fk_submission_payment` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`payment_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_submission_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `payment_transactions` (
  `transaction_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `payment_id` bigint(20) unsigned NOT NULL,
  `request_id` bigint(20) unsigned NOT NULL,
  `customer_id` bigint(20) unsigned NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `currency` varchar(3) NOT NULL DEFAULT 'PHP',
  `payment_method` enum('Cash','GCash') NOT NULL,
  `payment_status` enum('Unpaid','Pending','For Verification','Paid','Rejected','Failed') NOT NULL DEFAULT 'Unpaid',
  `reference_number` varchar(150) DEFAULT NULL,
  `proof_of_payment` varchar(255) DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `verified_by` bigint(20) unsigned DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`transaction_id`),
  UNIQUE KEY `unique_payment_id` (`payment_id`),
  KEY `idx_request_id` (`request_id`),
  KEY `idx_customer_id` (`customer_id`),
  KEY `idx_payment_status` (`payment_status`),
  KEY `idx_payment_method` (`payment_method`),
  KEY `idx_paid_at` (`paid_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `payments` (
  `payment_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `request_id` int(10) unsigned NOT NULL,
  `customer_id` int(10) unsigned DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `labor_fee` decimal(10,2) NOT NULL DEFAULT 0.00,
  `parts_cost` decimal(10,2) NOT NULL DEFAULT 0.00,
  `additional_charges` decimal(10,2) NOT NULL DEFAULT 0.00,
  `payment_category` enum('ONLINE','OVER_THE_COUNTER') DEFAULT NULL,
  `payment_method` enum('cash','gcash','bank_transfer','other') DEFAULT NULL,
  `payment_status` enum('Unpaid','Pending Cash','For Verification','Paid','Rejected','Failed') NOT NULL DEFAULT 'Unpaid',
  `transaction_reference` varchar(150) DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `verified_by` int(10) unsigned DEFAULT NULL,
  `payment_date` datetime DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `receipt_number` varchar(50) DEFAULT NULL,
  `final_amount_confirmed` tinyint(1) NOT NULL DEFAULT 0,
  `final_amount_confirmed_by` int(10) unsigned DEFAULT NULL,
  `final_amount_confirmed_at` datetime DEFAULT NULL,
  `repair_completed_at` datetime DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`payment_id`),
  UNIQUE KEY `uq_payments_request` (`request_id`),
  KEY `idx_payments_request` (`request_id`),
  KEY `idx_payments_status` (`payment_status`),
  KEY `idx_payments_customer` (`customer_id`),
  KEY `idx_payments_category` (`payment_category`),
  KEY `idx_payments_receipt` (`receipt_number`),
  KEY `fk_payments_verified_by` (`verified_by`),
  KEY `fk_payments_confirmed_by` (`final_amount_confirmed_by`),
  CONSTRAINT `fk_payment_request` FOREIGN KEY (`request_id`) REFERENCES `service_requests` (`request_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_payments_confirmed_by` FOREIGN KEY (`final_amount_confirmed_by`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_payments_customer` FOREIGN KEY (`customer_id`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_payments_verified_by` FOREIGN KEY (`verified_by`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE,
  CONSTRAINT `chk_payment_amount` CHECK (`amount` >= 0)
) ENGINE=InnoDB AUTO_INCREMENT=39 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `request_services` (
  `request_service_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `request_id` int(10) unsigned NOT NULL,
  `service_id` int(10) unsigned NOT NULL,
  `quantity` smallint(5) unsigned NOT NULL DEFAULT 1,
  `service_price` decimal(10,2) NOT NULL,
  PRIMARY KEY (`request_service_id`),
  UNIQUE KEY `uq_request_service` (`request_id`,`service_id`),
  KEY `fk_request_services_service` (`service_id`),
  CONSTRAINT `fk_request_services_request` FOREIGN KEY (`request_id`) REFERENCES `service_requests` (`request_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_request_services_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`service_id`) ON UPDATE CASCADE,
  CONSTRAINT `chk_request_service_quantity` CHECK (`quantity` > 0),
  CONSTRAINT `chk_request_service_price` CHECK (`service_price` >= 0)
) ENGINE=InnoDB AUTO_INCREMENT=109 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `request_status_history` (
  `history_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `request_id` int(10) unsigned NOT NULL,
  `updated_by` int(10) unsigned NOT NULL,
  `previous_status` varchar(30) DEFAULT NULL,
  `new_status` varchar(30) NOT NULL,
  `remarks` text DEFAULT NULL,
  `changed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`history_id`),
  KEY `fk_status_history_user` (`updated_by`),
  KEY `idx_status_history_request` (`request_id`,`changed_at`),
  CONSTRAINT `fk_status_history_request` FOREIGN KEY (`request_id`) REFERENCES `service_requests` (`request_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_status_history_user` FOREIGN KEY (`updated_by`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=225 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `reviews` (
  `review_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `request_id` int(10) unsigned NOT NULL,
  `customer_id` int(10) unsigned NOT NULL,
  `rating` tinyint(3) unsigned NOT NULL,
  `comments` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`review_id`),
  UNIQUE KEY `uq_review_request` (`request_id`),
  KEY `fk_review_customer` (`customer_id`),
  CONSTRAINT `fk_review_customer` FOREIGN KEY (`customer_id`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_review_request` FOREIGN KEY (`request_id`) REFERENCES `service_requests` (`request_id`) ON UPDATE CASCADE,
  CONSTRAINT `chk_review_rating` CHECK (`rating` between 1 and 5)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `schedules` (
  `schedule_id` int(11) NOT NULL AUTO_INCREMENT,
  `request_id` int(10) unsigned DEFAULT NULL,
  `customer_id` int(10) unsigned DEFAULT NULL,
  `mechanic_id` int(11) NOT NULL,
  `service_name` varchar(255) NOT NULL,
  `vehicle_info` varchar(255) NOT NULL,
  `schedule_date` date NOT NULL,
  `schedule_time` time NOT NULL,
  `status` varchar(50) DEFAULT 'Pending',
  `request_number` varchar(50) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`schedule_id`),
  UNIQUE KEY `uq_schedules_request` (`request_id`),
  KEY `idx_schedules_customer` (`customer_id`),
  CONSTRAINT `fk_schedule_customer` FOREIGN KEY (`customer_id`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_schedule_request` FOREIGN KEY (`request_id`) REFERENCES `service_requests` (`request_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=95 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `service_request_messages` (
  `message_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `request_id` int(10) unsigned NOT NULL,
  `sender_id` int(10) unsigned NOT NULL,
  `receiver_id` int(10) unsigned NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `client_message_id` char(32) DEFAULT NULL,
  PRIMARY KEY (`message_id`),
  UNIQUE KEY `uq_request_messages_sender_client_id` (`sender_id`,`client_message_id`),
  KEY `idx_request_messages_thread` (`request_id`,`created_at`,`message_id`),
  KEY `idx_request_messages_receiver` (`receiver_id`,`is_read`,`created_at`),
  CONSTRAINT `fk_request_messages_receiver` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_request_messages_request` FOREIGN KEY (`request_id`) REFERENCES `service_requests` (`request_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_request_messages_sender` FOREIGN KEY (`sender_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `service_requests` (
  `request_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `customer_id` int(10) unsigned NOT NULL,
  `mechanic_id` int(10) unsigned DEFAULT NULL,
  `vehicle_type` varchar(80) NOT NULL,
  `vehicle_brand` varchar(100) DEFAULT NULL,
  `vehicle_model` varchar(100) DEFAULT NULL,
  `vehicle_color` varchar(50) DEFAULT NULL,
  `plate_number` varchar(30) DEFAULT NULL,
  `problem_description` text NOT NULL,
  `service_location` text NOT NULL,
  `preferred_schedule` datetime DEFAULT NULL,
  `estimated_min` decimal(10,2) DEFAULT NULL,
  `estimated_max` decimal(10,2) DEFAULT NULL,
  `final_amount` decimal(10,2) DEFAULT NULL,
  `request_status` enum('pending','accepted','confirmed','processing','ongoing','completed','canceled') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `location_landmark` varchar(255) DEFAULT NULL,
  `submission_token` char(32) DEFAULT NULL,
  `shop_id` int(10) unsigned DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `deleted_by` int(11) DEFAULT NULL,
  PRIMARY KEY (`request_id`),
  UNIQUE KEY `uq_service_requests_submission_token` (`submission_token`),
  KEY `idx_requests_customer` (`customer_id`),
  KEY `idx_requests_mechanic` (`mechanic_id`),
  KEY `idx_requests_status` (`request_status`),
  KEY `idx_requests_created` (`created_at`),
  KEY `idx_requests_shop_created` (`shop_id`,`created_at`),
  KEY `idx_deleted_at` (`deleted_at`),
  CONSTRAINT `fk_request_customer` FOREIGN KEY (`customer_id`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_request_mechanic` FOREIGN KEY (`mechanic_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_request_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`shop_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `chk_request_estimates` CHECK ((`estimated_min` is null or `estimated_min` >= 0) and (`estimated_max` is null or `estimated_max` >= 0) and (`final_amount` is null or `final_amount` >= 0) and (`estimated_min` is null or `estimated_max` is null or `estimated_min` <= `estimated_max`))
) ENGINE=InnoDB AUTO_INCREMENT=111 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `services` (
  `service_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `service_name` varchar(150) NOT NULL,
  `category` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `base_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `service_image` varchar(255) DEFAULT NULL,
  `estimated_duration` varchar(100) DEFAULT NULL,
  `vehicle_compatibility` varchar(255) DEFAULT NULL,
  `service_includes` text DEFAULT NULL,
  `service_notes` text DEFAULT NULL,
  `display_order` int(10) unsigned NOT NULL DEFAULT 0,
  `availability` enum('available','unavailable') NOT NULL DEFAULT 'available',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`service_id`),
  CONSTRAINT `chk_service_base_price` CHECK (`base_price` >= 0)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `shop_services` (
  `shop_id` int(10) unsigned NOT NULL,
  `service_id` int(10) unsigned NOT NULL,
  PRIMARY KEY (`shop_id`,`service_id`),
  KEY `idx_shop_services_service` (`service_id`),
  CONSTRAINT `fk_shop_services_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`service_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_shop_services_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`shop_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `shops` (
  `shop_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `shop_key` varchar(80) NOT NULL,
  `shop_name` varchar(150) NOT NULL,
  `marker_label` varchar(100) NOT NULL,
  `address` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `latitude` decimal(10,7) NOT NULL,
  `longitude` decimal(10,7) NOT NULL,
  `is_sample` tinyint(1) NOT NULL DEFAULT 0,
  `is_verified` tinyint(1) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `admin_id` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`shop_id`),
  UNIQUE KEY `uq_shops_key` (`shop_key`),
  UNIQUE KEY `uq_shops_admin` (`admin_id`),
  CONSTRAINT `fk_shops_admin` FOREIGN KEY (`admin_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `staff_members` (
  `staff_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `full_name` varchar(150) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `phone_number` varchar(25) DEFAULT NULL,
  `specialization` varchar(150) DEFAULT NULL,
  `years_experience` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `availability` enum('available','busy','unavailable') NOT NULL DEFAULT 'available',
  `staff_status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`staff_id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `users` (
  `user_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `full_name` varchar(150) NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone_number` varchar(25) DEFAULT NULL,
  `password_hash` varchar(255) DEFAULT NULL,
  `google_id` varchar(255) DEFAULT NULL,
  `auth_provider` varchar(20) NOT NULL DEFAULT 'local',
  `address` text DEFAULT NULL,
  `role` enum('customer','admin','mechanic') NOT NULL DEFAULT 'customer',
  `account_status` enum('active','inactive','suspended') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `google_subject` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `uq_users_google_subject` (`google_subject`),
  UNIQUE KEY `google_id` (`google_id`)
) ENGINE=InnoDB AUTO_INCREMENT=42 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `admin_notifications` (`notification_id`, `admin_id`, `message`, `notification_type`, `related_id`, `is_read`, `created_at`) VALUES ('192', '40', 'Jairen A. Matig-aldao confirmed a vehicle breakdown location at DOLFENAHHHHH.', 'breakdown_location', '59', '1', '2026-12-09 21:41:27');
INSERT INTO `admin_notifications` (`notification_id`, `admin_id`, `message`, `notification_type`, `related_id`, `is_read`, `created_at`) VALUES ('193', '41', 'Jairen A. Matig-aldao confirmed a vehicle breakdown location at DOLFENAHHHHH.', 'breakdown_location', '59', '0', '2026-12-09 21:41:27');
INSERT INTO `admin_notifications` (`notification_id`, `admin_id`, `message`, `notification_type`, `related_id`, `is_read`, `created_at`) VALUES ('194', '40', 'Jairen A. Matig-aldao confirmed a vehicle breakdown location at Tamaya.', 'breakdown_location', '60', '0', '2026-12-10 08:25:04');
INSERT INTO `admin_notifications` (`notification_id`, `admin_id`, `message`, `notification_type`, `related_id`, `is_read`, `created_at`) VALUES ('195', '41', 'Jairen A. Matig-aldao confirmed a vehicle breakdown location at Tamaya.', 'breakdown_location', '60', '0', '2026-12-10 08:25:04');
INSERT INTO `admin_notifications` (`notification_id`, `admin_id`, `message`, `notification_type`, `related_id`, `is_read`, `created_at`) VALUES ('197', '40', 'Jairen A. Matig-aldao confirmed a vehicle breakdown location at mmmmm.', 'breakdown_location', '61', '1', '2026-12-10 08:41:59');
INSERT INTO `admin_notifications` (`notification_id`, `admin_id`, `message`, `notification_type`, `related_id`, `is_read`, `created_at`) VALUES ('198', '41', 'Jairen A. Matig-aldao confirmed a vehicle breakdown location at mmmmm.', 'breakdown_location', '61', '0', '2026-12-10 08:41:59');
INSERT INTO `admin_notifications` (`notification_id`, `admin_id`, `message`, `notification_type`, `related_id`, `is_read`, `created_at`) VALUES ('199', '40', 'Jairen A. Matig-aldao confirmed a vehicle breakdown location at SSS.', 'breakdown_location', '62', '0', '2026-12-10 18:08:37');
INSERT INTO `admin_notifications` (`notification_id`, `admin_id`, `message`, `notification_type`, `related_id`, `is_read`, `created_at`) VALUES ('200', '41', 'Jairen A. Matig-aldao confirmed a vehicle breakdown location at SSS.', 'breakdown_location', '62', '0', '2026-12-10 18:08:37');
INSERT INTO `admin_notifications` (`notification_id`, `admin_id`, `message`, `notification_type`, `related_id`, `is_read`, `created_at`) VALUES ('201', '40', 'Jairen A. Matig-aldao confirmed a vehicle breakdown location at DELETE SERVICE - ADMIN ONLY.', 'breakdown_location', '63', '1', '2026-12-12 20:33:37');
INSERT INTO `admin_notifications` (`notification_id`, `admin_id`, `message`, `notification_type`, `related_id`, `is_read`, `created_at`) VALUES ('202', '41', 'Jairen A. Matig-aldao confirmed a vehicle breakdown location at DELETE SERVICE - ADMIN ONLY.', 'breakdown_location', '63', '0', '2026-12-12 20:33:37');
INSERT INTO `admin_notifications` (`notification_id`, `admin_id`, `message`, `notification_type`, `related_id`, `is_read`, `created_at`) VALUES ('204', '40', 'Jairen A. Matig-aldao confirmed a vehicle breakdown location at nn.', 'breakdown_location', '64', '0', '2026-12-12 22:05:52');
INSERT INTO `admin_notifications` (`notification_id`, `admin_id`, `message`, `notification_type`, `related_id`, `is_read`, `created_at`) VALUES ('205', '41', 'Jairen A. Matig-aldao confirmed a vehicle breakdown location at nn.', 'breakdown_location', '64', '0', '2026-12-12 22:05:52');
INSERT INTO `admin_notifications` (`notification_id`, `admin_id`, `message`, `notification_type`, `related_id`, `is_read`, `created_at`) VALUES ('206', '40', 'Jairen A. Matig-aldao confirmed a vehicle breakdown location at akkk.', 'breakdown_location', '65', '0', '2026-12-13 21:13:19');
INSERT INTO `admin_notifications` (`notification_id`, `admin_id`, `message`, `notification_type`, `related_id`, `is_read`, `created_at`) VALUES ('207', '41', 'Jairen A. Matig-aldao confirmed a vehicle breakdown location at akkk.', 'breakdown_location', '65', '0', '2026-12-13 21:13:19');
INSERT INTO `admin_notifications` (`notification_id`, `admin_id`, `message`, `notification_type`, `related_id`, `is_read`, `created_at`) VALUES ('208', '40', 'Jairen A. Matig-aldao confirmed a vehicle breakdown location at del carmen.', 'breakdown_location', '66', '0', '2026-12-20 19:58:11');
INSERT INTO `admin_notifications` (`notification_id`, `admin_id`, `message`, `notification_type`, `related_id`, `is_read`, `created_at`) VALUES ('209', '41', 'Jairen A. Matig-aldao confirmed a vehicle breakdown location at del carmen.', 'breakdown_location', '66', '0', '2026-12-20 19:58:11');
INSERT INTO `admin_notifications` (`notification_id`, `admin_id`, `message`, `notification_type`, `related_id`, `is_read`, `created_at`) VALUES ('210', '40', 'Jairen A. Matig-aldao confirmed a vehicle breakdown location at highway elementary.', 'breakdown_location', '67', '1', '2026-12-28 00:00:34');
INSERT INTO `admin_notifications` (`notification_id`, `admin_id`, `message`, `notification_type`, `related_id`, `is_read`, `created_at`) VALUES ('211', '41', 'Jairen A. Matig-aldao confirmed a vehicle breakdown location at highway elementary.', 'breakdown_location', '67', '0', '2026-12-28 00:00:34');
INSERT INTO `admin_notifications` (`notification_id`, `admin_id`, `message`, `notification_type`, `related_id`, `is_read`, `created_at`) VALUES ('213', '40', 'Jairen A. Matig-aldao confirmed a vehicle breakdown location at highway elementary.', 'breakdown_location', '68', '0', '2026-12-28 00:08:10');
INSERT INTO `admin_notifications` (`notification_id`, `admin_id`, `message`, `notification_type`, `related_id`, `is_read`, `created_at`) VALUES ('214', '41', 'Jairen A. Matig-aldao confirmed a vehicle breakdown location at highway elementary.', 'breakdown_location', '68', '0', '2026-12-28 00:08:10');
INSERT INTO `admin_notifications` (`notification_id`, `admin_id`, `message`, `notification_type`, `related_id`, `is_read`, `created_at`) VALUES ('216', '40', 'Jairen A. Matig-aldao confirmed a vehicle breakdown location at highway elementary.', 'breakdown_location', '69', '0', '2026-12-28 00:18:08');
INSERT INTO `admin_notifications` (`notification_id`, `admin_id`, `message`, `notification_type`, `related_id`, `is_read`, `created_at`) VALUES ('217', '41', 'Jairen A. Matig-aldao confirmed a vehicle breakdown location at highway elementary.', 'breakdown_location', '69', '0', '2026-12-28 00:18:08');
INSERT INTO `admin_notifications` (`notification_id`, `admin_id`, `message`, `notification_type`, `related_id`, `is_read`, `created_at`) VALUES ('219', '40', 'Jairen A. Matig-aldao confirmed a vehicle breakdown location at college highway.', 'breakdown_location', '70', '1', '2026-12-28 00:22:17');
INSERT INTO `admin_notifications` (`notification_id`, `admin_id`, `message`, `notification_type`, `related_id`, `is_read`, `created_at`) VALUES ('220', '41', 'Jairen A. Matig-aldao confirmed a vehicle breakdown location at college highway.', 'breakdown_location', '70', '0', '2026-12-28 00:22:17');
INSERT INTO `admin_notifications` (`notification_id`, `admin_id`, `message`, `notification_type`, `related_id`, `is_read`, `created_at`) VALUES ('222', '40', 'Jairen A. Matig-aldao confirmed a vehicle breakdown location at college highway.', 'breakdown_location', '71', '0', '2026-12-28 00:32:15');
INSERT INTO `admin_notifications` (`notification_id`, `admin_id`, `message`, `notification_type`, `related_id`, `is_read`, `created_at`) VALUES ('223', '41', 'Jairen A. Matig-aldao confirmed a vehicle breakdown location at college highway.', 'breakdown_location', '71', '0', '2026-12-28 00:32:15');

INSERT INTO `breakdown_locations` (`id`, `customer_id`, `address`, `landmark`, `latitude`, `longitude`, `status`, `created_at`) VALUES ('59', '39', 'DOLFENAHHHHH', 'DOLFENAHHHHH', '9.8738482', '125.9767313', 'pending', '2026-12-09 21:41:27');
INSERT INTO `breakdown_locations` (`id`, `customer_id`, `address`, `landmark`, `latitude`, `longitude`, `status`, `created_at`) VALUES ('60', '39', 'Tamaya', 'Sumando', '9.8728701', '125.9617610', 'pending', '2026-12-10 08:25:04');
INSERT INTO `breakdown_locations` (`id`, `customer_id`, `address`, `landmark`, `latitude`, `longitude`, `status`, `created_at`) VALUES ('61', '39', 'mmmmm', 'mmmmm', '9.8667824', '125.9603454', 'pending', '2026-12-10 08:41:59');
INSERT INTO `breakdown_locations` (`id`, `customer_id`, `address`, `landmark`, `latitude`, `longitude`, `status`, `created_at`) VALUES ('62', '39', 'SSS', 'SSS', '9.8693993', '125.9594446', 'pending', '2026-12-10 18:08:37');
INSERT INTO `breakdown_locations` (`id`, `customer_id`, `address`, `landmark`, `latitude`, `longitude`, `status`, `created_at`) VALUES ('63', '39', 'DELETE SERVICE - ADMIN ONLY', 'DELETE SERVICE - ADMIN ONLY', '9.8638121', '125.9633052', 'pending', '2026-12-12 20:33:37');
INSERT INTO `breakdown_locations` (`id`, `customer_id`, `address`, `landmark`, `latitude`, `longitude`, `status`, `created_at`) VALUES ('64', '39', 'nn', 'nn', '9.8710924', '125.9557985', 'pending', '2026-12-12 22:05:52');
INSERT INTO `breakdown_locations` (`id`, `customer_id`, `address`, `landmark`, `latitude`, `longitude`, `status`, `created_at`) VALUES ('65', '39', 'akkk', 'akkk', '9.8648279', '125.9544259', 'pending', '2026-12-13 21:13:19');
INSERT INTO `breakdown_locations` (`id`, `customer_id`, `address`, `landmark`, `latitude`, `longitude`, `status`, `created_at`) VALUES ('66', '39', 'del carmen', 'delcamen purok 3', '9.8700280', '125.9670434', 'pending', '2026-12-20 19:58:11');
INSERT INTO `breakdown_locations` (`id`, `customer_id`, `address`, `landmark`, `latitude`, `longitude`, `status`, `created_at`) VALUES ('67', '39', 'highway elementary', 'elementary', '9.8688708', '125.9695897', 'pending', '2026-12-28 00:00:34');
INSERT INTO `breakdown_locations` (`id`, `customer_id`, `address`, `landmark`, `latitude`, `longitude`, `status`, `created_at`) VALUES ('68', '39', 'highway elementary', 'elementary', '9.8670060', '125.9721295', 'pending', '2026-12-28 00:08:10');
INSERT INTO `breakdown_locations` (`id`, `customer_id`, `address`, `landmark`, `latitude`, `longitude`, `status`, `created_at`) VALUES ('69', '39', 'highway elementary', 'elementary', '9.8712257', '125.9681094', 'pending', '2026-12-28 00:18:08');
INSERT INTO `breakdown_locations` (`id`, `customer_id`, `address`, `landmark`, `latitude`, `longitude`, `status`, `created_at`) VALUES ('70', '39', 'college highway', 'elementary', '9.8716489', '125.9687528', 'pending', '2026-12-28 00:22:17');
INSERT INTO `breakdown_locations` (`id`, `customer_id`, `address`, `landmark`, `latitude`, `longitude`, `status`, `created_at`) VALUES ('71', '39', 'college highway', 'elementary', '9.8688067', '125.9677234', 'pending', '2026-12-28 00:32:15');




INSERT INTO `mechanics` (`mechanic_id`, `full_name`, `role`, `specialization`, `contact_number`, `profile_image`, `availability_status`, `account_status`, `years_experience`, `created_at`, `updated_at`) VALUES ('1', 'Juan Dela Cruz', 'Mechanic', 'Motorcycle Repair', '09562180200', NULL, 'Available', 'Active', '1', '2026-12-09 19:54:44', '2026-12-09 20:32:07');
INSERT INTO `mechanics` (`mechanic_id`, `full_name`, `role`, `specialization`, `contact_number`, `profile_image`, `availability_status`, `account_status`, `years_experience`, `created_at`, `updated_at`) VALUES ('2', 'Pedro Santos', 'Mechanic', 'Engine Repair', '09562180211', NULL, 'Available', 'Active', '2', '2026-12-09 19:54:44', '2026-12-09 20:32:27');
INSERT INTO `mechanics` (`mechanic_id`, `full_name`, `role`, `specialization`, `contact_number`, `profile_image`, `availability_status`, `account_status`, `years_experience`, `created_at`, `updated_at`) VALUES ('3', 'Mark Reyes', 'Mechanic', 'Brake and Tire Services', '09562180222', NULL, 'Available', 'Active', '3', '2026-12-09 19:54:44', '2026-12-09 20:32:44');
INSERT INTO `mechanics` (`mechanic_id`, `full_name`, `role`, `specialization`, `contact_number`, `profile_image`, `availability_status`, `account_status`, `years_experience`, `created_at`, `updated_at`) VALUES ('4', 'Carlos Mendoza', 'Mechanic', 'Battery and Electrical Repair', '09562180444', NULL, 'Available', 'Active', '4', '2026-12-09 19:54:44', '2026-12-09 20:33:07');
INSERT INTO `mechanics` (`mechanic_id`, `full_name`, `role`, `specialization`, `contact_number`, `profile_image`, `availability_status`, `account_status`, `years_experience`, `created_at`, `updated_at`) VALUES ('5', 'Jose Garcia', 'Mechanic', 'General Maintenance', '095621802090', NULL, 'Available', 'Active', '4', '2026-12-09 19:54:44', '2026-12-09 20:33:30');

INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('482', '40', '91', 'New Customer Service Request', 'Jairen A. Matig-aldao submitted request #91 for Brake service (Passenger tricycle DOLFENAHHHHH). Location: DOLFENAHHHHH — DOLFENAHHHHH. Status: Pending.', '0', '2026-12-09 21:41:46');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('483', '41', '91', 'New Customer Service Request', 'Jairen A. Matig-aldao submitted request #91 for Brake service (Passenger tricycle DOLFENAHHHHH). Location: DOLFENAHHHHH — DOLFENAHHHHH. Status: Pending.', '0', '2026-12-09 21:41:46');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('485', '39', '91', 'Repair request submitted', 'Your request #91 for Brake service (Passenger tricycle DOLFENAHHHHH) was submitted and is pending review.', '0', '2026-12-09 21:41:46');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('486', '39', '91', 'Request Accepted', 'Your service request has been accepted by the service team.', '0', '2026-12-09 21:42:24');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('487', '39', '91', 'Schedule confirmed', 'Your Brake Service appointment for request #91 is confirmed for December 18, 2026 at 9:49 PM.', '0', '2026-12-09 21:42:43');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('488', '39', '91', 'Request Processing', 'Your repair request is now being processed.', '0', '2026-12-09 21:42:45');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('489', '39', '91', 'Request Ongoing', 'The repair service is now in progress.', '0', '2026-12-09 21:42:47');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('490', '39', '91', 'Request Completed', 'Your repair request has been marked as completed.', '0', '2026-12-09 21:42:51');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('491', '40', '91', 'New customer review', 'Jairen A. Matig-aldao reviewed Brake Service for request #91 (4/5 stars).', '0', '2026-12-09 21:43:37');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('492', '41', '91', 'New customer review', 'Jairen A. Matig-aldao reviewed Brake Service for request #91 (4/5 stars).', '0', '2026-12-09 21:43:37');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('494', '40', '91', 'Customer sent a service request message', 'New message about service request #91.', '0', '2026-12-09 21:44:19');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('495', '39', '91', 'Message from the service team', 'New message about service request #91.', '1', '2026-12-09 21:44:36');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('496', '39', '91', 'Cash payment selected', 'Cash payment has been selected for your service request. Please pay the authorized mechanic.', '1', '2026-12-09 21:45:39');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('497', '40', '91', 'Cash payment selected', 'A customer selected Cash payment for Service Request #91.', '0', '2026-12-09 21:45:39');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('498', '41', '91', 'Cash payment selected', 'A customer selected Cash payment for Service Request #91.', '0', '2026-12-09 21:45:39');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('500', '39', '91', 'Cash payment confirmed', 'Your cash payment has been successfully received and confirmed. Thank you for choosing Del Carmen Poblacion Auto Assist!', '0', '2026-12-09 22:01:07');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('501', '40', '92', 'New Customer Service Request', 'Jairen A. Matig-aldao submitted request #92 for Oil Change (Pickup truck Honda). Location: Tamaya — Sumando. Status: Pending.', '0', '2026-12-10 08:25:17');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('502', '41', '92', 'New Customer Service Request', 'Jairen A. Matig-aldao submitted request #92 for Oil Change (Pickup truck Honda). Location: Tamaya — Sumando. Status: Pending.', '0', '2026-12-10 08:25:17');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('504', '39', '92', 'Repair request submitted', 'Your request #92 for Oil Change (Pickup truck Honda) was submitted and is pending review.', '0', '2026-12-10 08:25:17');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('505', '39', '92', 'Request Accepted', 'Your service request has been accepted by the service team.', '0', '2026-12-10 08:26:00');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('506', '39', '92', 'Request Confirmed', 'Your service request has been confirmed. Please wait for further updates.', '0', '2026-12-10 08:26:03');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('507', '39', '92', 'Request Processing', 'Your repair request is now being processed.', '0', '2026-12-10 08:26:06');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('508', '39', '92', 'Request Ongoing', 'The repair service is now in progress.', '0', '2026-12-10 08:26:12');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('509', '39', '92', 'Request Completed', 'Your repair request has been marked as completed.', '0', '2026-12-10 08:26:16');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('510', '39', '92', 'GCash payment submitted', 'Your GCash payment has been submitted successfully and is awaiting verification.', '0', '2026-12-10 08:32:15');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('511', '40', '92', 'GCash payment for verification', 'A new GCash payment requires verification for Service Request #92.', '0', '2026-12-10 08:32:15');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('512', '41', '92', 'GCash payment for verification', 'A new GCash payment requires verification for Service Request #92.', '0', '2026-12-10 08:32:15');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('514', '39', '92', 'GCash payment approved', 'Your GCash payment has been successfully verified. Thank you for choosing Del Carmen Poblacion Auto Assist!', '0', '2026-12-10 08:32:26');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('515', '40', '93', 'New Customer Service Request', 'Jairen A. Matig-aldao submitted request #93 for Oil Change (Scooter / automatic motorcycle eyy). Location: eyy. Status: Pending.', '0', '2026-12-10 08:35:00');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('516', '41', '93', 'New Customer Service Request', 'Jairen A. Matig-aldao submitted request #93 for Oil Change (Scooter / automatic motorcycle eyy). Location: eyy. Status: Pending.', '0', '2026-12-10 08:35:00');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('518', '39', '93', 'Repair request submitted', 'Your request #93 for Oil Change (Scooter / automatic motorcycle eyy) was submitted and is pending review.', '0', '2026-12-10 08:35:00');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('519', '39', '93', 'Request Accepted', 'Your service request has been accepted by the service team.', '0', '2026-12-10 08:35:11');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('520', '39', '93', 'Request Confirmed', 'Your service request has been confirmed. Please wait for further updates.', '0', '2026-12-10 08:35:14');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('521', '39', '93', 'Request Processing', 'Your repair request is now being processed.', '0', '2026-12-10 08:35:16');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('522', '39', '93', 'Request Ongoing', 'The repair service is now in progress.', '0', '2026-12-10 08:35:18');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('523', '39', '93', 'Request Completed', 'Your repair request has been marked as completed.', '0', '2026-12-10 08:35:21');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('524', '40', '94', 'New Customer Service Request', 'Jairen A. Matig-aldao submitted request #94 for Oil Change (Scooter / automatic motorcycle mmmmm). Location: mmmmm — mmmmm. Status: Pending.', '0', '2026-12-10 08:42:07');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('525', '41', '94', 'New Customer Service Request', 'Jairen A. Matig-aldao submitted request #94 for Oil Change (Scooter / automatic motorcycle mmmmm). Location: mmmmm — mmmmm. Status: Pending.', '0', '2026-12-10 08:42:07');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('527', '39', '94', 'Repair request submitted', 'Your request #94 for Oil Change (Scooter / automatic motorcycle mmmmm) was submitted and is pending review.', '0', '2026-12-10 08:42:07');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('528', '39', '94', 'Request Accepted', 'Your service request has been accepted by the service team.', '0', '2026-12-10 08:42:29');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('529', '39', '94', 'Request Confirmed', 'Your service request has been confirmed. Please wait for further updates.', '0', '2026-12-10 08:42:32');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('530', '39', '94', 'Request Processing', 'Your repair request is now being processed.', '0', '2026-12-10 08:42:35');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('531', '39', '94', 'Request Ongoing', 'The repair service is now in progress.', '0', '2026-12-10 08:42:37');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('532', '39', '94', 'Request Completed', 'Your repair request has been marked as completed.', '0', '2026-12-10 08:42:40');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('533', '39', '94', 'GCash payment submitted', 'Your GCash payment has been submitted successfully and is awaiting verification.', '0', '2026-12-10 08:43:16');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('534', '40', '94', 'GCash payment for verification', 'A new GCash payment requires verification for Service Request #94.', '0', '2026-12-10 08:43:16');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('535', '41', '94', 'GCash payment for verification', 'A new GCash payment requires verification for Service Request #94.', '0', '2026-12-10 08:43:16');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('537', '40', '94', 'New customer review', 'Jairen A. Matig-aldao reviewed Oil Change for request #94 (3/5 stars).', '0', '2026-12-10 08:45:22');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('538', '41', '94', 'New customer review', 'Jairen A. Matig-aldao reviewed Oil Change for request #94 (3/5 stars).', '0', '2026-12-10 08:45:22');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('540', '39', '94', 'GCash payment approved', 'Your GCash payment has been successfully verified. Thank you for choosing Del Carmen Poblacion Auto Assist!', '0', '2026-12-10 08:47:41');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('541', '40', '95', 'New Customer Service Request', 'Jairen A. Matig-aldao submitted request #95 for Oil Change (Bajaj / three-wheeler SSS). Location: SSS — SSS. Status: Pending.', '0', '2026-12-10 18:08:41');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('542', '41', '95', 'New Customer Service Request', 'Jairen A. Matig-aldao submitted request #95 for Oil Change (Bajaj / three-wheeler SSS). Location: SSS — SSS. Status: Pending.', '0', '2026-12-10 18:08:41');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('544', '39', '95', 'Repair request submitted', 'Your request #95 for Oil Change (Bajaj / three-wheeler SSS) was submitted and is pending review.', '0', '2026-12-10 18:08:41');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('545', '39', '95', 'Request Canceled', 'Your service request has been canceled. Please contact the service team if you need assistance.', '0', '2026-12-10 19:20:30');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('546', '40', '96', 'New Customer Service Request', 'Jairen A. Matig-aldao submitted request #96 for JAIREN (Passenger tricycle DELETE SERVICE - ADMIN ONLY). Location: DELETE SERVICE - ADMIN ONLY — DELETE SERVICE - ADMIN ONLY. Status: Pending.', '0', '2026-12-12 20:33:41');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('547', '41', '96', 'New Customer Service Request', 'Jairen A. Matig-aldao submitted request #96 for JAIREN (Passenger tricycle DELETE SERVICE - ADMIN ONLY). Location: DELETE SERVICE - ADMIN ONLY — DELETE SERVICE - ADMIN ONLY. Status: Pending.', '0', '2026-12-12 20:33:41');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('549', '39', '96', 'Repair request submitted', 'Your request #96 for JAIREN (Passenger tricycle DELETE SERVICE - ADMIN ONLY) was submitted and is pending review.', '0', '2026-12-12 20:33:41');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('550', '40', '96', 'Customer sent a service request message', 'New message about service request #96.', '0', '2026-12-12 20:33:52');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('551', '39', '96', 'Request Accepted', 'Your service request has been accepted by the service team.', '0', '2026-12-12 20:34:11');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('552', '39', '96', 'Request Confirmed', 'Your service request has been confirmed. Please wait for further updates.', '0', '2026-12-12 20:34:14');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('553', '39', '96', 'Request Processing', 'Your repair request is now being processed.', '0', '2026-12-12 20:34:16');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('554', '39', '96', 'Request Ongoing', 'The repair service is now in progress.', '0', '2026-12-12 20:34:19');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('555', '39', '96', 'Request Completed', 'Your repair request has been marked as completed.', '0', '2026-12-12 20:34:22');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('556', '40', '96', 'New customer review', 'Jairen A. Matig-aldao reviewed JAIREN for request #96 (5/5 stars).', '0', '2026-12-12 20:34:45');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('557', '41', '96', 'New customer review', 'Jairen A. Matig-aldao reviewed JAIREN for request #96 (5/5 stars).', '0', '2026-12-12 20:34:45');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('559', '39', '96', 'Cash payment selected', 'Cash payment has been selected for your service request. Please pay the authorized mechanic.', '0', '2026-12-12 20:35:33');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('560', '40', '96', 'Cash payment selected', 'A customer selected Cash payment for Service Request #96.', '0', '2026-12-12 20:35:33');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('561', '41', '96', 'Cash payment selected', 'A customer selected Cash payment for Service Request #96.', '0', '2026-12-12 20:35:33');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('563', '39', '96', 'Cash payment confirmed', 'Your cash payment has been successfully received and confirmed. Thank you for choosing Del Carmen Poblacion Auto Assist!', '0', '2026-12-12 20:35:46');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('564', '40', NULL, 'New Customer Service Request', 'Jairen A. Matig-aldao submitted request #97 for JAIREN (Motorcycle (standard / sport) nn). Location: nn — nn. Status: Pending.', '0', '2026-12-12 22:05:56');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('565', '41', NULL, 'New Customer Service Request', 'Jairen A. Matig-aldao submitted request #97 for JAIREN (Motorcycle (standard / sport) nn). Location: nn — nn. Status: Pending.', '0', '2026-12-12 22:05:56');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('567', '39', NULL, 'Repair request submitted', 'Your request #97 for JAIREN (Motorcycle (standard / sport) nn) was submitted and is pending review.', '0', '2026-12-12 22:05:56');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('568', '40', NULL, 'New Customer Service Request', 'Jairen A. Matig-aldao submitted request #98 for JAIREN (Passenger tricycle NN). Location: NN. Status: Pending.', '0', '2026-12-12 22:45:30');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('569', '41', NULL, 'New Customer Service Request', 'Jairen A. Matig-aldao submitted request #98 for JAIREN (Passenger tricycle NN). Location: NN. Status: Pending.', '0', '2026-12-12 22:45:30');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('571', '39', NULL, 'Repair request submitted', 'Your request #98 for JAIREN (Passenger tricycle NN) was submitted and is pending review.', '0', '2026-12-12 22:45:30');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('572', '40', NULL, 'New Customer Service Request', 'Jairen A. Matig-aldao submitted request #99 for DELETE SERVICE - ADMIN ONLY (Bicycle MM). Location: MM. Status: Pending.', '0', '2026-12-12 23:06:44');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('573', '41', NULL, 'New Customer Service Request', 'Jairen A. Matig-aldao submitted request #99 for DELETE SERVICE - ADMIN ONLY (Bicycle MM). Location: MM. Status: Pending.', '0', '2026-12-12 23:06:44');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('575', '39', NULL, 'Repair request submitted', 'Your request #99 for DELETE SERVICE - ADMIN ONLY (Bicycle MM) was submitted and is pending review.', '0', '2026-12-12 23:06:44');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('576', '40', NULL, 'New Customer Service Request', 'Jairen A. Matig-aldao submitted request #100 for DELETE SERVICE - ADMIN ONLY (Passenger tricycle nn). Location: M. Status: Pending.', '0', '2026-12-12 23:11:03');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('577', '41', NULL, 'New Customer Service Request', 'Jairen A. Matig-aldao submitted request #100 for DELETE SERVICE - ADMIN ONLY (Passenger tricycle nn). Location: M. Status: Pending.', '0', '2026-12-12 23:11:03');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('579', '39', NULL, 'Repair request submitted', 'Your request #100 for DELETE SERVICE - ADMIN ONLY (Passenger tricycle nn) was submitted and is pending review.', '0', '2026-12-12 23:11:03');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('580', '40', NULL, 'New Customer Service Request', 'Jairen A. Matig-aldao submitted request #101 for DELETE SERVICE - ADMIN ONLY (Motorcycle (standard / sport) akkk). Location: akkk — akkk. Status: Pending.', '0', '2026-12-13 21:13:23');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('581', '41', NULL, 'New Customer Service Request', 'Jairen A. Matig-aldao submitted request #101 for DELETE SERVICE - ADMIN ONLY (Motorcycle (standard / sport) akkk). Location: akkk — akkk. Status: Pending.', '0', '2026-12-13 21:13:23');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('583', '39', NULL, 'Repair request submitted', 'Your request #101 for DELETE SERVICE - ADMIN ONLY (Motorcycle (standard / sport) akkk) was submitted and is pending review.', '0', '2026-12-13 21:13:23');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('584', '39', NULL, 'Request Accepted', 'Your service request has been accepted by the service team.', '0', '2026-12-13 21:13:46');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('585', '40', NULL, 'New Customer Service Request', 'Jairen A. Matig-aldao submitted request #102 for baboy ramo (Scooter / automatic motorcycle baboy ramo). Location: baboy ramo. Status: Pending.', '0', '2026-12-13 23:16:40');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('586', '41', NULL, 'New Customer Service Request', 'Jairen A. Matig-aldao submitted request #102 for baboy ramo (Scooter / automatic motorcycle baboy ramo). Location: baboy ramo. Status: Pending.', '0', '2026-12-13 23:16:40');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('588', '39', NULL, 'Repair request submitted', 'Your request #102 for baboy ramo (Scooter / automatic motorcycle baboy ramo) was submitted and is pending review.', '0', '2026-12-13 23:16:40');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('589', '40', NULL, 'New Customer Service Request', 'Jairen A. Matig-aldao submitted request #103 for Roadside Assistance (Scooter / automatic motorcycle mmmm). Location: mmmm. Status: Pending.', '0', '2026-12-14 00:03:07');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('590', '41', NULL, 'New Customer Service Request', 'Jairen A. Matig-aldao submitted request #103 for Roadside Assistance (Scooter / automatic motorcycle mmmm). Location: mmmm. Status: Pending.', '0', '2026-12-14 00:03:07');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('592', '39', NULL, 'Repair request submitted', 'Your request #103 for Roadside Assistance (Scooter / automatic motorcycle mmmm) was submitted and is pending review.', '1', '2026-12-14 00:03:07');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('593', '40', NULL, 'New Customer Service Request', 'Jairen A. Matig-aldao submitted request #104 for DELETE SERVICE - ADMIN ONLY (Bicycle BOUNJOURR). Location: BOUNJOURR. Status: Pending.', '0', '2026-12-14 00:03:32');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('594', '41', NULL, 'New Customer Service Request', 'Jairen A. Matig-aldao submitted request #104 for DELETE SERVICE - ADMIN ONLY (Bicycle BOUNJOURR). Location: BOUNJOURR. Status: Pending.', '0', '2026-12-14 00:03:32');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('596', '39', NULL, 'Repair request submitted', 'Your request #104 for DELETE SERVICE - ADMIN ONLY (Bicycle BOUNJOURR) was submitted and is pending review.', '1', '2026-12-14 00:03:32');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('597', '40', '105', 'New Customer Service Request', 'Jairen A. Matig-aldao submitted request #105 for Engine Inspection (Scooter / automatic motorcycle lunching). Location: del carmen — delcamen purok 3. Status: Pending.', '0', '2026-12-20 19:58:14');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('598', '41', '105', 'New Customer Service Request', 'Jairen A. Matig-aldao submitted request #105 for Engine Inspection (Scooter / automatic motorcycle lunching). Location: del carmen — delcamen purok 3. Status: Pending.', '0', '2026-12-20 19:58:14');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('600', '39', '105', 'Repair request submitted', 'Your request #105 for Engine Inspection (Scooter / automatic motorcycle lunching) was submitted and is pending review.', '1', '2026-12-20 19:58:14');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('601', '40', '106', 'New Customer Service Request', 'Jairen A. Matig-aldao submitted request #106 for Oil Change (Motorcycle (standard / sport) honda). Location: highway elementary — elementary. Status: Pending.', '0', '2026-12-28 00:00:41');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('602', '41', '106', 'New Customer Service Request', 'Jairen A. Matig-aldao submitted request #106 for Oil Change (Motorcycle (standard / sport) honda). Location: highway elementary — elementary. Status: Pending.', '0', '2026-12-28 00:00:41');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('604', '39', '106', 'Repair request submitted', 'Your request #106 for Oil Change (Motorcycle (standard / sport) honda) was submitted and is pending review.', '0', '2026-12-28 00:00:41');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('605', '39', '106', 'Request Accepted', 'Your service request has been accepted by the service team.', '0', '2026-12-28 00:02:18');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('606', '39', '106', 'Request Confirmed', 'Your service request has been confirmed. Please wait for further updates.', '0', '2026-12-28 00:02:24');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('607', '39', '106', 'Request Processing', 'Your repair request is now being processed.', '0', '2026-12-28 00:02:28');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('608', '39', '106', 'Request Ongoing', 'The repair service is now in progress.', '0', '2026-12-28 00:02:32');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('609', '39', '106', 'Request Completed', 'Your repair request has been marked as completed.', '1', '2026-12-28 00:02:36');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('610', '40', '106', 'Customer sent a service request message', 'New message about service request #106.', '0', '2026-12-28 00:03:41');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('611', '40', '106', 'New customer review', 'Jairen A. Matig-aldao reviewed Oil Change for request #106 (5/5 stars).', '0', '2026-12-28 00:03:57');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('612', '41', '106', 'New customer review', 'Jairen A. Matig-aldao reviewed Oil Change for request #106 (5/5 stars).', '0', '2026-12-28 00:03:57');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('614', '40', '107', 'New Customer Service Request', 'Jairen A. Matig-aldao submitted request #107 for Oil Change (Bicycle honda). Location: highway elementary — elementary. Status: Pending.', '0', '2026-12-28 00:08:17');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('615', '41', '107', 'New Customer Service Request', 'Jairen A. Matig-aldao submitted request #107 for Oil Change (Bicycle honda). Location: highway elementary — elementary. Status: Pending.', '0', '2026-12-28 00:08:17');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('617', '39', '107', 'Repair request submitted', 'Your request #107 for Oil Change (Bicycle honda) was submitted and is pending review.', '0', '2026-12-28 00:08:17');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('618', '40', '108', 'New Customer Service Request', 'Jairen A. Matig-aldao submitted request #108 for Oil Change (Bicycle honda). Location: highway elementary — elementary. Status: Pending.', '0', '2026-12-28 00:18:19');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('619', '41', '108', 'New Customer Service Request', 'Jairen A. Matig-aldao submitted request #108 for Oil Change (Bicycle honda). Location: highway elementary — elementary. Status: Pending.', '0', '2026-12-28 00:18:19');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('621', '39', '108', 'Repair request submitted', 'Your request #108 for Oil Change (Bicycle honda) was submitted and is pending review.', '0', '2026-12-28 00:18:19');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('622', '40', '109', 'New Customer Service Request', 'Jairen A. Matig-aldao submitted request #109 for Oil Change (Bicycle honda). Location: college highway — elementary. Status: Pending.', '0', '2026-12-28 00:22:20');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('623', '41', '109', 'New Customer Service Request', 'Jairen A. Matig-aldao submitted request #109 for Oil Change (Bicycle honda). Location: college highway — elementary. Status: Pending.', '0', '2026-12-28 00:22:20');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('625', '39', '109', 'Repair request submitted', 'Your request #109 for Oil Change (Bicycle honda) was submitted and is pending review.', '0', '2026-12-28 00:22:20');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('626', '39', '109', 'Request Accepted', 'Your service request has been accepted by the service team.', '0', '2026-12-28 00:23:48');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('627', '39', '109', 'Request Confirmed', 'Your service request has been confirmed. Please wait for further updates.', '0', '2026-12-28 00:23:51');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('628', '39', '109', 'Request Processing', 'Your repair request is now being processed.', '0', '2026-12-28 00:23:58');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('629', '39', '109', 'Request Ongoing', 'The repair service is now in progress.', '0', '2026-12-28 00:24:02');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('630', '39', '109', 'Request Completed', 'Your repair request has been marked as completed.', '0', '2026-12-28 00:24:05');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('631', '39', '108', 'Request Accepted', 'Your service request has been accepted by the service team.', '0', '2026-12-28 00:24:35');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('632', '39', '108', 'Request Confirmed', 'Your service request has been confirmed. Please wait for further updates.', '0', '2026-12-28 00:24:38');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('633', '39', '108', 'Request Processing', 'Your repair request is now being processed.', '0', '2026-12-28 00:24:42');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('634', '39', '108', 'Request Ongoing', 'The repair service is now in progress.', '0', '2026-12-28 00:24:44');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('635', '39', '108', 'Request Completed', 'Your repair request has been marked as completed.', '0', '2026-12-28 00:24:47');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('636', '39', '109', 'GCash payment submitted', 'Your GCash payment has been submitted successfully and is awaiting verification.', '0', '2026-12-28 00:25:59');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('637', '40', '109', 'GCash payment for verification', 'A new GCash payment requires verification for Service Request #109.', '0', '2026-12-28 00:25:59');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('638', '41', '109', 'GCash payment for verification', 'A new GCash payment requires verification for Service Request #109.', '0', '2026-12-28 00:25:59');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('640', '39', '109', 'GCash payment approved', 'Your GCash payment has been successfully verified. Thank you for choosing Del Carmen Poblacion Auto Assist!', '0', '2026-12-28 00:26:25');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('641', '40', '110', 'New Customer Service Request', 'Jairen A. Matig-aldao submitted request #110 for Oil Change (Bicycle honda). Location: college highway — elementary. Status: Pending.', '0', '2026-12-28 00:32:22');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('642', '41', '110', 'New Customer Service Request', 'Jairen A. Matig-aldao submitted request #110 for Oil Change (Bicycle honda). Location: college highway — elementary. Status: Pending.', '0', '2026-12-28 00:32:22');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('644', '39', '110', 'Repair request submitted', 'Your request #110 for Oil Change (Bicycle honda) was submitted and is pending review.', '0', '2026-12-28 00:32:22');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('645', '39', '110', 'Request Accepted', 'Your service request has been accepted by the service team.', '0', '2026-12-28 00:33:16');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('646', '39', '110', 'Request Confirmed', 'Your service request has been confirmed. Please wait for further updates.', '0', '2026-12-28 00:33:20');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('647', '39', '110', 'Request Processing', 'Your repair request is now being processed.', '0', '2026-12-28 00:33:23');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('648', '39', '110', 'Request Ongoing', 'The repair service is now in progress.', '0', '2026-12-28 00:33:26');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('649', '39', '110', 'Request Completed', 'Your repair request has been marked as completed.', '0', '2026-12-28 00:33:29');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('650', '39', '93', 'GCash payment submitted', 'Your GCash payment has been submitted successfully and is awaiting verification.', '0', '2026-12-28 00:34:34');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('651', '40', '93', 'GCash payment for verification', 'A new GCash payment requires verification for Service Request #93.', '0', '2026-12-28 00:34:34');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('652', '41', '93', 'GCash payment for verification', 'A new GCash payment requires verification for Service Request #93.', '0', '2026-12-28 00:34:34');
INSERT INTO `notifications` (`notification_id`, `user_id`, `request_id`, `title`, `message`, `is_read`, `created_at`) VALUES ('654', '39', '93', 'GCash payment approved', 'Your GCash payment has been successfully verified. Thank you for choosing Del Carmen Poblacion Auto Assist!', '1', '2026-12-28 00:34:59');


INSERT INTO `payment_submission_history` (`submission_id`, `payment_id`, `reference_number`, `proof_of_payment`, `submission_status`, `rejection_reason`, `submitted_at`, `reviewed_by`, `reviewed_at`) VALUES ('2', '26', '09562180197', 'uploads/payment/proofs/3b4a0903e69f37eead91accf6846e65c.jpg', 'Paid', NULL, '2026-12-10 08:32:15', '40', '2026-12-10 08:32:26');
INSERT INTO `payment_submission_history` (`submission_id`, `payment_id`, `reference_number`, `proof_of_payment`, `submission_status`, `rejection_reason`, `submitted_at`, `reviewed_by`, `reviewed_at`) VALUES ('3', '30', '0000', 'uploads/payment/proofs/2068d11190e5634aa412fa48362adaf8.jpg', 'Paid', NULL, '2026-12-10 08:43:16', '40', '2026-12-10 08:47:41');
INSERT INTO `payment_submission_history` (`submission_id`, `payment_id`, `reference_number`, `proof_of_payment`, `submission_status`, `rejection_reason`, `submitted_at`, `reviewed_by`, `reviewed_at`) VALUES ('4', '35', '12345', 'uploads/payment/proofs/1888d235c25805f45b1863980c2298e5.png', 'Paid', NULL, '2026-12-28 00:25:59', '40', '2026-12-28 00:26:25');
INSERT INTO `payment_submission_history` (`submission_id`, `payment_id`, `reference_number`, `proof_of_payment`, `submission_status`, `rejection_reason`, `submitted_at`, `reviewed_by`, `reviewed_at`) VALUES ('5', '28', '1256', 'uploads/payment/proofs/fb14d46ff67de25c9f0b7b18281d2740.png', 'Paid', NULL, '2026-12-28 00:34:34', '40', '2026-12-28 00:34:59');


INSERT INTO `payments` (`payment_id`, `request_id`, `customer_id`, `amount`, `labor_fee`, `parts_cost`, `additional_charges`, `payment_category`, `payment_method`, `payment_status`, `transaction_reference`, `rejection_reason`, `verified_by`, `payment_date`, `verified_at`, `receipt_number`, `final_amount_confirmed`, `final_amount_confirmed_by`, `final_amount_confirmed_at`, `repair_completed_at`, `paid_at`, `created_at`, `updated_at`) VALUES ('23', '91', '39', '300.00', '100.00', '100.00', '100.00', 'OVER_THE_COUNTER', 'cash', 'Paid', NULL, NULL, '40', '2026-12-09 22:01:07', '2026-12-09 22:01:07', 'RCP-2026-00023', '1', '40', '2026-12-09 21:55:48', '2026-12-09 21:55:48', '2026-12-09 22:01:07', '2026-12-09 21:42:51', '2026-12-09 22:01:07');
INSERT INTO `payments` (`payment_id`, `request_id`, `customer_id`, `amount`, `labor_fee`, `parts_cost`, `additional_charges`, `payment_category`, `payment_method`, `payment_status`, `transaction_reference`, `rejection_reason`, `verified_by`, `payment_date`, `verified_at`, `receipt_number`, `final_amount_confirmed`, `final_amount_confirmed_by`, `final_amount_confirmed_at`, `repair_completed_at`, `paid_at`, `created_at`, `updated_at`) VALUES ('26', '92', '39', '300.00', '100.00', '100.00', '100.00', 'ONLINE', 'gcash', 'Paid', '09562180197', NULL, '40', '2026-12-10 08:32:26', '2026-12-10 08:32:26', 'RCP-2026-00026', '1', '40', '2026-12-10 08:26:32', '2026-12-10 08:26:32', '2026-12-10 08:32:26', '2026-12-10 08:26:16', '2026-12-10 08:32:26');
INSERT INTO `payments` (`payment_id`, `request_id`, `customer_id`, `amount`, `labor_fee`, `parts_cost`, `additional_charges`, `payment_category`, `payment_method`, `payment_status`, `transaction_reference`, `rejection_reason`, `verified_by`, `payment_date`, `verified_at`, `receipt_number`, `final_amount_confirmed`, `final_amount_confirmed_by`, `final_amount_confirmed_at`, `repair_completed_at`, `paid_at`, `created_at`, `updated_at`) VALUES ('28', '93', '39', '600.00', '200.00', '200.00', '200.00', 'ONLINE', 'gcash', 'Paid', '1256', NULL, '40', '2026-12-28 00:34:59', '2026-12-28 00:34:59', 'RCP-2026-00028', '1', '40', '2026-12-10 08:35:32', '2026-12-10 08:35:32', '2026-12-28 00:34:59', '2026-12-10 08:35:21', '2026-12-28 00:34:59');
INSERT INTO `payments` (`payment_id`, `request_id`, `customer_id`, `amount`, `labor_fee`, `parts_cost`, `additional_charges`, `payment_category`, `payment_method`, `payment_status`, `transaction_reference`, `rejection_reason`, `verified_by`, `payment_date`, `verified_at`, `receipt_number`, `final_amount_confirmed`, `final_amount_confirmed_by`, `final_amount_confirmed_at`, `repair_completed_at`, `paid_at`, `created_at`, `updated_at`) VALUES ('30', '94', '39', '300.00', '100.00', '100.00', '100.00', 'ONLINE', 'gcash', 'Paid', '0000', NULL, '40', '2026-12-10 08:47:41', '2026-12-10 08:47:41', 'RCP-2026-00030', '1', '40', '2026-12-10 08:42:50', '2026-12-10 08:42:50', '2026-12-10 08:47:41', '2026-12-10 08:42:40', '2026-12-10 08:47:41');
INSERT INTO `payments` (`payment_id`, `request_id`, `customer_id`, `amount`, `labor_fee`, `parts_cost`, `additional_charges`, `payment_category`, `payment_method`, `payment_status`, `transaction_reference`, `rejection_reason`, `verified_by`, `payment_date`, `verified_at`, `receipt_number`, `final_amount_confirmed`, `final_amount_confirmed_by`, `final_amount_confirmed_at`, `repair_completed_at`, `paid_at`, `created_at`, `updated_at`) VALUES ('32', '96', '39', '300.00', '100.00', '100.00', '100.00', 'OVER_THE_COUNTER', 'cash', 'Paid', NULL, NULL, '40', '2026-12-12 20:35:46', '2026-12-12 20:35:46', 'RCP-2026-00032', '1', '40', '2026-12-12 20:34:32', '2026-12-12 20:34:32', '2026-12-12 20:35:46', '2026-12-12 20:34:22', '2026-12-12 20:35:46');
INSERT INTO `payments` (`payment_id`, `request_id`, `customer_id`, `amount`, `labor_fee`, `parts_cost`, `additional_charges`, `payment_category`, `payment_method`, `payment_status`, `transaction_reference`, `rejection_reason`, `verified_by`, `payment_date`, `verified_at`, `receipt_number`, `final_amount_confirmed`, `final_amount_confirmed_by`, `final_amount_confirmed_at`, `repair_completed_at`, `paid_at`, `created_at`, `updated_at`) VALUES ('34', '106', '39', '400.00', '0.00', '0.00', '0.00', NULL, NULL, 'Unpaid', NULL, NULL, NULL, NULL, NULL, NULL, '0', NULL, NULL, '2026-12-28 00:02:36', NULL, '2026-12-28 00:02:36', '2026-12-28 00:02:36');
INSERT INTO `payments` (`payment_id`, `request_id`, `customer_id`, `amount`, `labor_fee`, `parts_cost`, `additional_charges`, `payment_category`, `payment_method`, `payment_status`, `transaction_reference`, `rejection_reason`, `verified_by`, `payment_date`, `verified_at`, `receipt_number`, `final_amount_confirmed`, `final_amount_confirmed_by`, `final_amount_confirmed_at`, `repair_completed_at`, `paid_at`, `created_at`, `updated_at`) VALUES ('35', '109', '39', '300.00', '100.00', '100.00', '100.00', 'ONLINE', 'gcash', 'Paid', '12345', NULL, '40', '2026-12-28 00:26:25', '2026-12-28 00:26:25', 'RCP-2026-00035', '1', '40', '2026-12-28 00:24:17', '2026-12-28 00:24:17', '2026-12-28 00:26:25', '2026-12-28 00:24:05', '2026-12-28 00:26:25');
INSERT INTO `payments` (`payment_id`, `request_id`, `customer_id`, `amount`, `labor_fee`, `parts_cost`, `additional_charges`, `payment_category`, `payment_method`, `payment_status`, `transaction_reference`, `rejection_reason`, `verified_by`, `payment_date`, `verified_at`, `receipt_number`, `final_amount_confirmed`, `final_amount_confirmed_by`, `final_amount_confirmed_at`, `repair_completed_at`, `paid_at`, `created_at`, `updated_at`) VALUES ('37', '108', '39', '400.00', '0.00', '0.00', '0.00', NULL, NULL, 'Unpaid', NULL, NULL, NULL, NULL, NULL, NULL, '0', NULL, NULL, '2026-12-28 00:24:47', NULL, '2026-12-28 00:24:47', '2026-12-28 00:24:47');
INSERT INTO `payments` (`payment_id`, `request_id`, `customer_id`, `amount`, `labor_fee`, `parts_cost`, `additional_charges`, `payment_category`, `payment_method`, `payment_status`, `transaction_reference`, `rejection_reason`, `verified_by`, `payment_date`, `verified_at`, `receipt_number`, `final_amount_confirmed`, `final_amount_confirmed_by`, `final_amount_confirmed_at`, `repair_completed_at`, `paid_at`, `created_at`, `updated_at`) VALUES ('38', '110', '39', '400.00', '0.00', '0.00', '0.00', NULL, NULL, 'Unpaid', NULL, NULL, NULL, NULL, NULL, NULL, '0', NULL, NULL, '2026-12-28 00:33:29', NULL, '2026-12-28 00:33:29', '2026-12-28 00:33:29');

INSERT INTO `request_services` (`request_service_id`, `request_id`, `service_id`, `quantity`, `service_price`) VALUES ('89', '91', '3', '1', '200.00');
INSERT INTO `request_services` (`request_service_id`, `request_id`, `service_id`, `quantity`, `service_price`) VALUES ('90', '92', '1', '1', '400.00');
INSERT INTO `request_services` (`request_service_id`, `request_id`, `service_id`, `quantity`, `service_price`) VALUES ('91', '93', '1', '1', '400.00');
INSERT INTO `request_services` (`request_service_id`, `request_id`, `service_id`, `quantity`, `service_price`) VALUES ('92', '94', '1', '1', '400.00');
INSERT INTO `request_services` (`request_service_id`, `request_id`, `service_id`, `quantity`, `service_price`) VALUES ('93', '95', '1', '1', '400.00');
INSERT INTO `request_services` (`request_service_id`, `request_id`, `service_id`, `quantity`, `service_price`) VALUES ('103', '105', '2', '1', '250.00');
INSERT INTO `request_services` (`request_service_id`, `request_id`, `service_id`, `quantity`, `service_price`) VALUES ('104', '106', '1', '1', '400.00');
INSERT INTO `request_services` (`request_service_id`, `request_id`, `service_id`, `quantity`, `service_price`) VALUES ('105', '107', '1', '1', '400.00');
INSERT INTO `request_services` (`request_service_id`, `request_id`, `service_id`, `quantity`, `service_price`) VALUES ('106', '108', '1', '1', '400.00');
INSERT INTO `request_services` (`request_service_id`, `request_id`, `service_id`, `quantity`, `service_price`) VALUES ('107', '109', '1', '1', '400.00');
INSERT INTO `request_services` (`request_service_id`, `request_id`, `service_id`, `quantity`, `service_price`) VALUES ('108', '110', '1', '1', '400.00');

INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('158', '91', '39', NULL, 'pending', 'Request submitted by customer.', '2026-12-09 21:41:46');
INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('159', '91', '41', 'pending', 'accepted', 'Request status changed to Accepted by administrator.', '2026-12-09 21:42:24');
INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('160', '91', '41', 'accepted', 'confirmed', 'Appointment confirmed by administrator.', '2026-12-09 21:42:43');
INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('161', '91', '41', 'confirmed', 'processing', 'Request status changed to Processing by administrator.', '2026-12-09 21:42:45');
INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('162', '91', '41', 'processing', 'ongoing', 'Request status changed to Ongoing by administrator.', '2026-12-09 21:42:47');
INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('163', '91', '41', 'ongoing', 'completed', 'Request status changed to Completed by administrator.', '2026-12-09 21:42:51');
INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('164', '92', '39', NULL, 'pending', 'Request submitted by customer.', '2026-12-10 08:25:17');
INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('165', '92', '40', 'pending', 'accepted', 'Request status changed to Accepted by administrator.', '2026-12-10 08:26:00');
INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('166', '92', '40', 'accepted', 'confirmed', 'Request status changed to Confirmed by administrator.', '2026-12-10 08:26:03');
INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('167', '92', '40', 'confirmed', 'processing', 'Request status changed to Processing by administrator.', '2026-12-10 08:26:06');
INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('168', '92', '40', 'processing', 'ongoing', 'Request status changed to Ongoing by administrator.', '2026-12-10 08:26:12');
INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('169', '92', '40', 'ongoing', 'completed', 'Request status changed to Completed by administrator.', '2026-12-10 08:26:16');
INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('170', '93', '39', NULL, 'pending', 'Request submitted by customer.', '2026-12-10 08:35:00');
INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('171', '93', '40', 'pending', 'accepted', 'Request status changed to Accepted by administrator.', '2026-12-10 08:35:11');
INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('172', '93', '40', 'accepted', 'confirmed', 'Request status changed to Confirmed by administrator.', '2026-12-10 08:35:14');
INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('173', '93', '40', 'confirmed', 'processing', 'Request status changed to Processing by administrator.', '2026-12-10 08:35:16');
INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('174', '93', '40', 'processing', 'ongoing', 'Request status changed to Ongoing by administrator.', '2026-12-10 08:35:18');
INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('175', '93', '40', 'ongoing', 'completed', 'Request status changed to Completed by administrator.', '2026-12-10 08:35:21');
INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('176', '94', '39', NULL, 'pending', 'Request submitted by customer.', '2026-12-10 08:42:07');
INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('177', '94', '40', 'pending', 'accepted', 'Request status changed to Accepted by administrator.', '2026-12-10 08:42:29');
INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('178', '94', '40', 'accepted', 'confirmed', 'Request status changed to Confirmed by administrator.', '2026-12-10 08:42:32');
INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('179', '94', '40', 'confirmed', 'processing', 'Request status changed to Processing by administrator.', '2026-12-10 08:42:35');
INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('180', '94', '40', 'processing', 'ongoing', 'Request status changed to Ongoing by administrator.', '2026-12-10 08:42:37');
INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('181', '94', '40', 'ongoing', 'completed', 'Request status changed to Completed by administrator.', '2026-12-10 08:42:40');
INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('182', '95', '39', NULL, 'pending', 'Request submitted by customer.', '2026-12-10 18:08:41');
INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('183', '95', '40', 'pending', 'canceled', 'Request status changed to Canceled by administrator.', '2026-12-10 19:20:30');
INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('184', '96', '39', NULL, 'pending', 'Request submitted by customer.', '2026-12-12 20:33:41');
INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('185', '96', '40', 'pending', 'accepted', 'Request status changed to Accepted by administrator.', '2026-12-12 20:34:11');
INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('186', '96', '40', 'accepted', 'confirmed', 'Request status changed to Confirmed by administrator.', '2026-12-12 20:34:14');
INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('187', '96', '40', 'confirmed', 'processing', 'Request status changed to Processing by administrator.', '2026-12-12 20:34:16');
INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('188', '96', '40', 'processing', 'ongoing', 'Request status changed to Ongoing by administrator.', '2026-12-12 20:34:19');
INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('189', '96', '40', 'ongoing', 'completed', 'Request status changed to Completed by administrator.', '2026-12-12 20:34:22');
INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('199', '105', '39', NULL, 'pending', 'Request submitted by customer.', '2026-12-20 19:58:14');
INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('200', '106', '39', NULL, 'pending', 'Request submitted by customer.', '2026-12-28 00:00:41');
INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('201', '106', '40', 'pending', 'accepted', 'Request status changed to Accepted by administrator.', '2026-12-28 00:02:18');
INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('202', '106', '40', 'accepted', 'confirmed', 'Request status changed to Confirmed by administrator.', '2026-12-28 00:02:24');
INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('203', '106', '40', 'confirmed', 'processing', 'Request status changed to Processing by administrator.', '2026-12-28 00:02:28');
INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('204', '106', '40', 'processing', 'ongoing', 'Request status changed to Ongoing by administrator.', '2026-12-28 00:02:32');
INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('205', '106', '40', 'ongoing', 'completed', 'Request status changed to Completed by administrator.', '2026-12-28 00:02:36');
INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('206', '107', '39', NULL, 'pending', 'Request submitted by customer.', '2026-12-28 00:08:17');
INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('207', '108', '39', NULL, 'pending', 'Request submitted by customer.', '2026-12-28 00:18:19');
INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('208', '109', '39', NULL, 'pending', 'Request submitted by customer.', '2026-12-28 00:22:20');
INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('209', '109', '40', 'pending', 'accepted', 'Request status changed to Accepted by administrator.', '2026-12-28 00:23:48');
INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('210', '109', '40', 'accepted', 'confirmed', 'Request status changed to Confirmed by administrator.', '2026-12-28 00:23:51');
INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('211', '109', '40', 'confirmed', 'processing', 'Request status changed to Processing by administrator.', '2026-12-28 00:23:58');
INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('212', '109', '40', 'processing', 'ongoing', 'Request status changed to Ongoing by administrator.', '2026-12-28 00:24:02');
INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('213', '109', '40', 'ongoing', 'completed', 'Request status changed to Completed by administrator.', '2026-12-28 00:24:05');
INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('214', '108', '40', 'pending', 'accepted', 'Request status changed to Accepted by administrator.', '2026-12-28 00:24:35');
INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('215', '108', '40', 'accepted', 'confirmed', 'Request status changed to Confirmed by administrator.', '2026-12-28 00:24:38');
INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('216', '108', '40', 'confirmed', 'processing', 'Request status changed to Processing by administrator.', '2026-12-28 00:24:42');
INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('217', '108', '40', 'processing', 'ongoing', 'Request status changed to Ongoing by administrator.', '2026-12-28 00:24:44');
INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('218', '108', '40', 'ongoing', 'completed', 'Request status changed to Completed by administrator.', '2026-12-28 00:24:47');
INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('219', '110', '39', NULL, 'pending', 'Request submitted by customer.', '2026-12-28 00:32:22');
INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('220', '110', '40', 'pending', 'accepted', 'Request status changed to Accepted by administrator.', '2026-12-28 00:33:16');
INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('221', '110', '40', 'accepted', 'confirmed', 'Request status changed to Confirmed by administrator.', '2026-12-28 00:33:20');
INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('222', '110', '40', 'confirmed', 'processing', 'Request status changed to Processing by administrator.', '2026-12-28 00:33:23');
INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('223', '110', '40', 'processing', 'ongoing', 'Request status changed to Ongoing by administrator.', '2026-12-28 00:33:26');
INSERT INTO `request_status_history` (`history_id`, `request_id`, `updated_by`, `previous_status`, `new_status`, `remarks`, `changed_at`) VALUES ('224', '110', '40', 'ongoing', 'completed', 'Request status changed to Completed by administrator.', '2026-12-28 00:33:29');

INSERT INTO `reviews` (`review_id`, `request_id`, `customer_id`, `rating`, `comments`, `created_at`) VALUES ('6', '91', '39', '4', 'holahh', '2026-12-09 21:43:37');
INSERT INTO `reviews` (`review_id`, `request_id`, `customer_id`, `rating`, `comments`, `created_at`) VALUES ('7', '94', '39', '3', 'bbbbb', '2026-12-10 08:45:22');
INSERT INTO `reviews` (`review_id`, `request_id`, `customer_id`, `rating`, `comments`, `created_at`) VALUES ('8', '96', '39', '5', 'nn', '2026-12-12 20:34:45');
INSERT INTO `reviews` (`review_id`, `request_id`, `customer_id`, `rating`, `comments`, `created_at`) VALUES ('9', '106', '39', '5', 'highly recommended', '2026-12-28 00:03:57');

INSERT INTO `schedules` (`schedule_id`, `request_id`, `customer_id`, `mechanic_id`, `service_name`, `vehicle_info`, `schedule_date`, `schedule_time`, `status`, `request_number`, `created_at`) VALUES ('75', '91', '39', '0', 'Brake Service', 'Passenger tricycle DOLFENAHHHHH', '2026-12-18', '21:49:00', 'Completed', 'Request #91', '2026-12-09 21:42:43');
INSERT INTO `schedules` (`schedule_id`, `request_id`, `customer_id`, `mechanic_id`, `service_name`, `vehicle_info`, `schedule_date`, `schedule_time`, `status`, `request_number`, `created_at`) VALUES ('76', '92', '39', '0', 'Oil Change', 'Pickup truck / Honda', '2026-12-10', '11:27:00', 'Completed', 'Request #92', '2026-12-10 08:25:17');
INSERT INTO `schedules` (`schedule_id`, `request_id`, `customer_id`, `mechanic_id`, `service_name`, `vehicle_info`, `schedule_date`, `schedule_time`, `status`, `request_number`, `created_at`) VALUES ('77', '93', '39', '0', 'Oil Change', 'Scooter / automatic motorcycle / eyy', '2026-12-10', '02:34:00', 'Completed', 'Request #93', '2026-12-10 08:35:00');
INSERT INTO `schedules` (`schedule_id`, `request_id`, `customer_id`, `mechanic_id`, `service_name`, `vehicle_info`, `schedule_date`, `schedule_time`, `status`, `request_number`, `created_at`) VALUES ('78', '94', '39', '0', 'Oil Change', 'Scooter / automatic motorcycle / mmmmm', '2026-12-31', '08:46:00', 'Completed', 'Request #94', '2026-12-10 08:42:07');
INSERT INTO `schedules` (`schedule_id`, `request_id`, `customer_id`, `mechanic_id`, `service_name`, `vehicle_info`, `schedule_date`, `schedule_time`, `status`, `request_number`, `created_at`) VALUES ('79', '95', '39', '0', 'Oil Change', 'Bajaj / three-wheeler / SSS', '2026-12-10', '23:15:00', 'Canceled', 'Request #95', '2026-12-10 18:08:41');
INSERT INTO `schedules` (`schedule_id`, `request_id`, `customer_id`, `mechanic_id`, `service_name`, `vehicle_info`, `schedule_date`, `schedule_time`, `status`, `request_number`, `created_at`) VALUES ('80', '96', '39', '0', 'JAIREN', 'Passenger tricycle / DELETE SERVICE - ADMIN ONLY', '2026-12-12', '20:38:00', 'Completed', 'Request #96', '2026-12-12 20:33:41');
INSERT INTO `schedules` (`schedule_id`, `request_id`, `customer_id`, `mechanic_id`, `service_name`, `vehicle_info`, `schedule_date`, `schedule_time`, `status`, `request_number`, `created_at`) VALUES ('89', '105', '39', '0', 'Engine Inspection', 'Scooter / automatic motorcycle / lunching', '2026-12-20', '19:56:00', 'Pending', 'Request #105', '2026-12-20 19:58:14');
INSERT INTO `schedules` (`schedule_id`, `request_id`, `customer_id`, `mechanic_id`, `service_name`, `vehicle_info`, `schedule_date`, `schedule_time`, `status`, `request_number`, `created_at`) VALUES ('90', '106', '39', '0', 'Oil Change', 'Motorcycle (standard / sport) / honda', '2026-12-28', '13:03:00', 'Completed', 'Request #106', '2026-12-28 00:00:41');
INSERT INTO `schedules` (`schedule_id`, `request_id`, `customer_id`, `mechanic_id`, `service_name`, `vehicle_info`, `schedule_date`, `schedule_time`, `status`, `request_number`, `created_at`) VALUES ('91', '107', '39', '0', 'Oil Change', 'Bicycle / honda', '2026-12-28', '00:11:00', 'Pending', 'Request #107', '2026-12-28 00:08:17');
INSERT INTO `schedules` (`schedule_id`, `request_id`, `customer_id`, `mechanic_id`, `service_name`, `vehicle_info`, `schedule_date`, `schedule_time`, `status`, `request_number`, `created_at`) VALUES ('92', '108', '39', '0', 'Oil Change', 'Bicycle / honda', '2026-12-28', '00:19:00', 'Completed', 'Request #108', '2026-12-28 00:18:19');
INSERT INTO `schedules` (`schedule_id`, `request_id`, `customer_id`, `mechanic_id`, `service_name`, `vehicle_info`, `schedule_date`, `schedule_time`, `status`, `request_number`, `created_at`) VALUES ('93', '109', '39', '0', 'Oil Change', 'Bicycle / honda', '2026-12-28', '00:22:00', 'Completed', 'Request #109', '2026-12-28 00:22:20');
INSERT INTO `schedules` (`schedule_id`, `request_id`, `customer_id`, `mechanic_id`, `service_name`, `vehicle_info`, `schedule_date`, `schedule_time`, `status`, `request_number`, `created_at`) VALUES ('94', '110', '39', '0', 'Oil Change', 'Bicycle / honda', '2026-12-28', '00:33:00', 'Completed', 'Request #110', '2026-12-28 00:32:22');

INSERT INTO `service_request_messages` (`message_id`, `request_id`, `sender_id`, `receiver_id`, `message`, `is_read`, `created_at`, `client_message_id`) VALUES ('7', '91', '39', '40', 'HAIII', '0', '2026-12-09 21:44:19', 'f0595192b1444ed76286fd6726c0afbf');
INSERT INTO `service_request_messages` (`message_id`, `request_id`, `sender_id`, `receiver_id`, `message`, `is_read`, `created_at`, `client_message_id`) VALUES ('8', '91', '41', '39', 'HAIII99', '1', '2026-12-09 21:44:36', '2434ae8c1acb4a63679ef01c15ab0b3e');
INSERT INTO `service_request_messages` (`message_id`, `request_id`, `sender_id`, `receiver_id`, `message`, `is_read`, `created_at`, `client_message_id`) VALUES ('9', '96', '39', '40', 'halohhh', '0', '2026-12-12 20:33:52', '93efd461a6e28adcc4a281d6686c4118');
INSERT INTO `service_request_messages` (`message_id`, `request_id`, `sender_id`, `receiver_id`, `message`, `is_read`, `created_at`, `client_message_id`) VALUES ('10', '106', '39', '40', 'thank you', '0', '2026-12-28 00:03:41', '3d95121d79ac0cd01c1e48a952d01d4e');

INSERT INTO `service_requests` (`request_id`, `customer_id`, `mechanic_id`, `vehicle_type`, `vehicle_brand`, `vehicle_model`, `vehicle_color`, `plate_number`, `problem_description`, `service_location`, `preferred_schedule`, `estimated_min`, `estimated_max`, `final_amount`, `request_status`, `created_at`, `updated_at`, `latitude`, `longitude`, `location_landmark`, `submission_token`, `shop_id`, `deleted_at`, `deleted_by`) VALUES ('91', '39', NULL, 'Passenger tricycle', NULL, 'DOLFENAHHHHH', NULL, NULL, 'Poblacion Motorcycle Repair (Sample) — sample, not verified: DOLFENAHHHHH', 'DOLFENAHHHHH', '2026-12-18 21:49:00', '200.00', NULL, NULL, 'completed', '2026-12-09 21:41:46', '2026-12-09 21:42:51', '9.8738482', '125.9767313', 'DOLFENAHHHHH', 'a3c920eece264786e5b75797b84ada3c', NULL, NULL, NULL);
INSERT INTO `service_requests` (`request_id`, `customer_id`, `mechanic_id`, `vehicle_type`, `vehicle_brand`, `vehicle_model`, `vehicle_color`, `plate_number`, `problem_description`, `service_location`, `preferred_schedule`, `estimated_min`, `estimated_max`, `final_amount`, `request_status`, `created_at`, `updated_at`, `latitude`, `longitude`, `location_landmark`, `submission_token`, `shop_id`, `deleted_at`, `deleted_by`) VALUES ('92', '39', NULL, 'Pickup truck', NULL, 'Honda', NULL, NULL, 'Tire', 'Tamaya', '2026-12-10 11:27:00', '400.00', NULL, NULL, 'completed', '2026-12-10 08:25:17', '2026-12-10 08:26:16', '9.8728701', '125.9617610', 'Sumando', 'aa1a3dd1a76e9b820596187f58b657a8', NULL, NULL, NULL);
INSERT INTO `service_requests` (`request_id`, `customer_id`, `mechanic_id`, `vehicle_type`, `vehicle_brand`, `vehicle_model`, `vehicle_color`, `plate_number`, `problem_description`, `service_location`, `preferred_schedule`, `estimated_min`, `estimated_max`, `final_amount`, `request_status`, `created_at`, `updated_at`, `latitude`, `longitude`, `location_landmark`, `submission_token`, `shop_id`, `deleted_at`, `deleted_by`) VALUES ('93', '39', NULL, 'Scooter / automatic motorcycle', NULL, 'eyy', NULL, NULL, 'eyy', 'eyy', '2026-12-10 02:34:00', '400.00', NULL, NULL, 'completed', '2026-12-10 08:35:00', '2026-12-10 08:35:21', NULL, NULL, NULL, '187699699c9102080cca1499d029fefc', NULL, NULL, NULL);
INSERT INTO `service_requests` (`request_id`, `customer_id`, `mechanic_id`, `vehicle_type`, `vehicle_brand`, `vehicle_model`, `vehicle_color`, `plate_number`, `problem_description`, `service_location`, `preferred_schedule`, `estimated_min`, `estimated_max`, `final_amount`, `request_status`, `created_at`, `updated_at`, `latitude`, `longitude`, `location_landmark`, `submission_token`, `shop_id`, `deleted_at`, `deleted_by`) VALUES ('94', '39', NULL, 'Scooter / automatic motorcycle', NULL, 'mmmmm', NULL, NULL, 'mmmmm', 'mmmmm', '2026-12-31 08:46:00', '400.00', NULL, NULL, 'completed', '2026-12-10 08:42:07', '2026-12-10 08:42:40', '9.8667824', '125.9603454', 'mmmmm', 'df2404227dddd6a2926a12141af95c01', NULL, NULL, NULL);
INSERT INTO `service_requests` (`request_id`, `customer_id`, `mechanic_id`, `vehicle_type`, `vehicle_brand`, `vehicle_model`, `vehicle_color`, `plate_number`, `problem_description`, `service_location`, `preferred_schedule`, `estimated_min`, `estimated_max`, `final_amount`, `request_status`, `created_at`, `updated_at`, `latitude`, `longitude`, `location_landmark`, `submission_token`, `shop_id`, `deleted_at`, `deleted_by`) VALUES ('95', '39', NULL, 'Bajaj / three-wheeler', NULL, 'SSS', NULL, NULL, 'SSS', 'SSS', '2026-12-10 23:15:00', '400.00', NULL, NULL, 'canceled', '2026-12-10 18:08:41', '2026-12-15 21:49:59', '9.8693993', '125.9594446', 'SSS', '5f089e683a6e7feea95c8624e3c34950', NULL, NULL, '40');
INSERT INTO `service_requests` (`request_id`, `customer_id`, `mechanic_id`, `vehicle_type`, `vehicle_brand`, `vehicle_model`, `vehicle_color`, `plate_number`, `problem_description`, `service_location`, `preferred_schedule`, `estimated_min`, `estimated_max`, `final_amount`, `request_status`, `created_at`, `updated_at`, `latitude`, `longitude`, `location_landmark`, `submission_token`, `shop_id`, `deleted_at`, `deleted_by`) VALUES ('96', '39', NULL, 'Passenger tricycle', NULL, 'DELETE SERVICE - ADMIN ONLY', NULL, NULL, 'DELETE SERVICE - ADMIN ONLY', 'DELETE SERVICE - ADMIN ONLY', '2026-12-12 20:38:00', '0.01', NULL, NULL, 'completed', '2026-12-12 20:33:41', '2026-12-17 18:09:46', '9.8638121', '125.9633052', 'DELETE SERVICE - ADMIN ONLY', '2e6d93b216ee31c4a9b8769b4a6d0f7c', NULL, NULL, '40');
INSERT INTO `service_requests` (`request_id`, `customer_id`, `mechanic_id`, `vehicle_type`, `vehicle_brand`, `vehicle_model`, `vehicle_color`, `plate_number`, `problem_description`, `service_location`, `preferred_schedule`, `estimated_min`, `estimated_max`, `final_amount`, `request_status`, `created_at`, `updated_at`, `latitude`, `longitude`, `location_landmark`, `submission_token`, `shop_id`, `deleted_at`, `deleted_by`) VALUES ('105', '39', NULL, 'Scooter / automatic motorcycle', NULL, 'lunching', NULL, NULL, 'lunching', 'del carmen', '2026-12-20 19:56:00', '250.00', NULL, NULL, 'pending', '2026-12-20 19:58:14', '2026-12-20 19:58:14', '9.8700280', '125.9670434', 'delcamen purok 3', '430ec5371d21d7619a346b6b9557b4c5', NULL, NULL, NULL);
INSERT INTO `service_requests` (`request_id`, `customer_id`, `mechanic_id`, `vehicle_type`, `vehicle_brand`, `vehicle_model`, `vehicle_color`, `plate_number`, `problem_description`, `service_location`, `preferred_schedule`, `estimated_min`, `estimated_max`, `final_amount`, `request_status`, `created_at`, `updated_at`, `latitude`, `longitude`, `location_landmark`, `submission_token`, `shop_id`, `deleted_at`, `deleted_by`) VALUES ('106', '39', NULL, 'Motorcycle (standard / sport)', NULL, 'honda', NULL, NULL, 'HJAGD', 'highway elementary', '2026-12-28 13:03:00', '400.00', NULL, NULL, 'completed', '2026-12-28 00:00:41', '2026-12-28 00:02:36', '9.8688708', '125.9695897', 'elementary', 'a1bcd03aca39c57c18201a094d808df7', NULL, NULL, NULL);
INSERT INTO `service_requests` (`request_id`, `customer_id`, `mechanic_id`, `vehicle_type`, `vehicle_brand`, `vehicle_model`, `vehicle_color`, `plate_number`, `problem_description`, `service_location`, `preferred_schedule`, `estimated_min`, `estimated_max`, `final_amount`, `request_status`, `created_at`, `updated_at`, `latitude`, `longitude`, `location_landmark`, `submission_token`, `shop_id`, `deleted_at`, `deleted_by`) VALUES ('107', '39', NULL, 'Bicycle', NULL, 'honda', NULL, NULL, 'fhdf', 'highway elementary', '2026-12-28 00:11:00', '400.00', NULL, NULL, 'pending', '2026-12-28 00:08:17', '2026-12-28 00:08:17', '9.8670060', '125.9721295', 'elementary', 'b0d201677c328e0f4d727ce9601d9145', NULL, NULL, NULL);
INSERT INTO `service_requests` (`request_id`, `customer_id`, `mechanic_id`, `vehicle_type`, `vehicle_brand`, `vehicle_model`, `vehicle_color`, `plate_number`, `problem_description`, `service_location`, `preferred_schedule`, `estimated_min`, `estimated_max`, `final_amount`, `request_status`, `created_at`, `updated_at`, `latitude`, `longitude`, `location_landmark`, `submission_token`, `shop_id`, `deleted_at`, `deleted_by`) VALUES ('108', '39', NULL, 'Bicycle', NULL, 'honda', NULL, NULL, 'ffhg', 'highway elementary', '2026-12-28 00:19:00', '400.00', NULL, NULL, 'completed', '2026-12-28 00:18:19', '2026-12-28 00:24:47', '9.8712257', '125.9681094', 'elementary', '5644622f27282ebee0aa52d8083dc05f', NULL, NULL, NULL);
INSERT INTO `service_requests` (`request_id`, `customer_id`, `mechanic_id`, `vehicle_type`, `vehicle_brand`, `vehicle_model`, `vehicle_color`, `plate_number`, `problem_description`, `service_location`, `preferred_schedule`, `estimated_min`, `estimated_max`, `final_amount`, `request_status`, `created_at`, `updated_at`, `latitude`, `longitude`, `location_landmark`, `submission_token`, `shop_id`, `deleted_at`, `deleted_by`) VALUES ('109', '39', NULL, 'Bicycle', NULL, 'honda', NULL, NULL, 'hfhghb', 'college highway', '2026-12-28 00:22:00', '400.00', NULL, NULL, 'completed', '2026-12-28 00:22:20', '2026-12-28 00:24:05', '9.8716489', '125.9687528', 'elementary', 'b6c73edc28da9c15c111780ee4fb7970', NULL, NULL, NULL);
INSERT INTO `service_requests` (`request_id`, `customer_id`, `mechanic_id`, `vehicle_type`, `vehicle_brand`, `vehicle_model`, `vehicle_color`, `plate_number`, `problem_description`, `service_location`, `preferred_schedule`, `estimated_min`, `estimated_max`, `final_amount`, `request_status`, `created_at`, `updated_at`, `latitude`, `longitude`, `location_landmark`, `submission_token`, `shop_id`, `deleted_at`, `deleted_by`) VALUES ('110', '39', NULL, 'Bicycle', NULL, 'honda', NULL, NULL, 'hdgh', 'college highway', '2026-12-28 00:33:00', '400.00', NULL, NULL, 'completed', '2026-12-28 00:32:22', '2026-12-28 00:50:31', '9.8688067', '125.9677234', 'elementary', 'aba19cdfa1476e76865ae9095f752c99', NULL, '2026-12-28 00:50:31', '40');

INSERT INTO `services` (`service_id`, `service_name`, `category`, `description`, `base_price`, `service_image`, `estimated_duration`, `vehicle_compatibility`, `service_includes`, `service_notes`, `display_order`, `availability`, `created_at`, `deleted_at`) VALUES ('1', 'Oil Change', 'Oil and Fluids', 'Engine oil replacement and a basic leak and fluid check.', '400.00', 'assets/images/banner.img/Oil Change.jpg', 'About 30-60 minutes for common motorcycles.', 'Motorcycles; confirm model and oil grade.', 'Engine oil replacement, fluid-level check and visible leak inspection.', 'Oil, filters and parts are quoted separately when required.', '1', 'available', '2026-11-11 22:32:33', NULL);
INSERT INTO `services` (`service_id`, `service_name`, `category`, `description`, `base_price`, `service_image`, `estimated_duration`, `vehicle_compatibility`, `service_includes`, `service_notes`, `display_order`, `availability`, `created_at`, `deleted_at`) VALUES ('2', 'Engine Inspection', 'Engine Repair', 'Initial assessment of engine symptoms and recommended diagnostics.', '250.00', 'assets/images/banner.img/Engine Repair.jpg', 'About 30-120 minutes; diagnosis may take longer.', 'Motorcycles; confirm the vehicle model.', 'Initial engine symptom assessment and recommended next diagnostic steps.', 'In-depth diagnostics, parts and repairs are quoted separately.', '2', 'available', '2026-11-11 22:32:33', NULL);
INSERT INTO `services` (`service_id`, `service_name`, `category`, `description`, `base_price`, `service_image`, `estimated_duration`, `vehicle_compatibility`, `service_includes`, `service_notes`, `display_order`, `availability`, `created_at`, `deleted_at`) VALUES ('3', 'Brake Service', 'Brake Service', 'Brake operation and visible component inspection; parts are quoted separately.', '200.00', 'assets/images/banner.img/Brake Service.jpg', 'About 30-90 minutes for inspection.', 'Motorcycles and compatible vehicles; confirm model.', 'Brake operation and visible component inspection.', 'Replacement parts and additional repairs are quoted separately.', '3', 'available', '2026-11-11 22:32:33', NULL);
INSERT INTO `services` (`service_id`, `service_name`, `category`, `description`, `base_price`, `service_image`, `estimated_duration`, `vehicle_compatibility`, `service_includes`, `service_notes`, `display_order`, `availability`, `created_at`, `deleted_at`) VALUES ('4', 'Tire Service', 'Tires and Wheels', 'Check tire condition and pressure, with repair options based on inspection.', '150.00', 'assets/images/banner.img/Tire Service.jpeg', 'About 20-60 minutes for a basic check.', 'Motorcycles and compatible vehicles; confirm model.', 'Tire condition and pressure check with repair recommendations.', 'Tires, tubes, patching and replacement work are quoted separately.', '4', 'available', '2026-11-11 22:32:33', NULL);
INSERT INTO `services` (`service_id`, `service_name`, `category`, `description`, `base_price`, `service_image`, `estimated_duration`, `vehicle_compatibility`, `service_includes`, `service_notes`, `display_order`, `availability`, `created_at`, `deleted_at`) VALUES ('5', 'Battery Service', 'Battery and Starting', 'Battery condition, terminal and basic starting-system check.', '200.00', 'assets/images/banner.img/Battery Service.jpg', 'About 20-60 minutes for an initial check.', 'Motorcycles and compatible vehicles; confirm model.', 'Battery and terminal inspection with a basic starting-system check.', 'Replacement batteries and electrical repairs are quoted separately.', '5', 'available', '2026-11-11 22:32:33', NULL);
INSERT INTO `services` (`service_id`, `service_name`, `category`, `description`, `base_price`, `service_image`, `estimated_duration`, `vehicle_compatibility`, `service_includes`, `service_notes`, `display_order`, `availability`, `created_at`, `deleted_at`) VALUES ('6', 'Clutch Inspection', 'Clutch and Transmission', 'Clutch operation and adjustment check, including Toktok units.', '250.00', 'assets/images/banner.img/Clutch Inspection.jpg', 'About 30-100 minutes for an initial inspection.', 'Motorcycles and Toktok units; confirm model.', 'Initial check of clutch operation, adjustment and shifting symptoms.', 'Parts and internal repairs are quoted separately.', '6', 'available', '2026-11-11 22:32:33', NULL);
INSERT INTO `services` (`service_id`, `service_name`, `category`, `description`, `base_price`, `service_image`, `estimated_duration`, `vehicle_compatibility`, `service_includes`, `service_notes`, `display_order`, `availability`, `created_at`, `deleted_at`) VALUES ('7', 'Spark Plug Replacement', 'Routine Care', 'Spark plug inspection and replacement to help keep your vehicle in good condition.', '300.00', 'assets/images/banner.img/Spark Plug Replacement.jpg', 'About 20-45 minutes; varies by model.', 'Motorcycles; confirm the required plug specification.', 'Spark plug inspection and replacement when approved.', 'Parts and additional ignition diagnosis are quoted separately.', '7', 'available', '2026-11-11 22:32:33', NULL);
INSERT INTO `services` (`service_id`, `service_name`, `category`, `description`, `base_price`, `service_image`, `estimated_duration`, `vehicle_compatibility`, `service_includes`, `service_notes`, `display_order`, `availability`, `created_at`, `deleted_at`) VALUES ('8', 'Roadside Assistance', 'On-road Help', 'Tell us your location and issue so the team can assess the help needed.', '0.00', 'assets/images/banner.img/Roadside Assistance.jpg', 'Depends on location and availability.', 'Confirm vehicle and location with the shop.', 'Assessment of the reported issue and location.', 'Dispatch, travel, towing and repair availability must be confirmed.', '8', 'available', '2026-11-11 22:32:33', NULL);
INSERT INTO `services` (`service_id`, `service_name`, `category`, `description`, `base_price`, `service_image`, `estimated_duration`, `vehicle_compatibility`, `service_includes`, `service_notes`, `display_order`, `availability`, `created_at`, `deleted_at`) VALUES ('15', 'DELETE SERVICE - ADMIN ONLY', 'DELETE SERVICE - ADMIN ONLY', 'DELETE SERVICE - ADMIN ONLY', '0.01', 'assets/uploads/services/service_bf585d47be4fcea4425a3503900c196b.jpg', 'DELETE SERVICE - ADMIN ONLY', 'DELETE SERVICE - ADMIN ONLY', 'DELETE SERVICE - ADMIN ONLY', 'DELETE SERVICE - ADMIN ONLY', '8', 'available', '2026-12-12 20:28:12', NULL);
INSERT INTO `services` (`service_id`, `service_name`, `category`, `description`, `base_price`, `service_image`, `estimated_duration`, `vehicle_compatibility`, `service_includes`, `service_notes`, `display_order`, `availability`, `created_at`, `deleted_at`) VALUES ('17', 'baboy ramo', 'baboy ramo', 'baboy ramo', '0.00', 'assets/uploads/services/service_36a26ca607f01e2d9b830cc3c96e2dc9.jpg', 'baboy ramo', 'baboy ramo', 'baboy ramo', 'baboy ramo', '8', 'available', '2026-12-13 23:15:26', NULL);

INSERT INTO `shop_services` (`shop_id`, `service_id`) VALUES ('1', '1');
INSERT INTO `shop_services` (`shop_id`, `service_id`) VALUES ('1', '2');
INSERT INTO `shop_services` (`shop_id`, `service_id`) VALUES ('1', '3');
INSERT INTO `shop_services` (`shop_id`, `service_id`) VALUES ('1', '4');
INSERT INTO `shop_services` (`shop_id`, `service_id`) VALUES ('1', '5');
INSERT INTO `shop_services` (`shop_id`, `service_id`) VALUES ('1', '6');
INSERT INTO `shop_services` (`shop_id`, `service_id`) VALUES ('1', '7');
INSERT INTO `shop_services` (`shop_id`, `service_id`) VALUES ('1', '8');
INSERT INTO `shop_services` (`shop_id`, `service_id`) VALUES ('2', '1');
INSERT INTO `shop_services` (`shop_id`, `service_id`) VALUES ('2', '2');
INSERT INTO `shop_services` (`shop_id`, `service_id`) VALUES ('2', '3');
INSERT INTO `shop_services` (`shop_id`, `service_id`) VALUES ('2', '6');
INSERT INTO `shop_services` (`shop_id`, `service_id`) VALUES ('3', '4');
INSERT INTO `shop_services` (`shop_id`, `service_id`) VALUES ('3', '5');
INSERT INTO `shop_services` (`shop_id`, `service_id`) VALUES ('3', '8');
INSERT INTO `shop_services` (`shop_id`, `service_id`) VALUES ('4', '2');
INSERT INTO `shop_services` (`shop_id`, `service_id`) VALUES ('4', '3');
INSERT INTO `shop_services` (`shop_id`, `service_id`) VALUES ('4', '6');
INSERT INTO `shop_services` (`shop_id`, `service_id`) VALUES ('5', '2');
INSERT INTO `shop_services` (`shop_id`, `service_id`) VALUES ('5', '4');
INSERT INTO `shop_services` (`shop_id`, `service_id`) VALUES ('5', '5');
INSERT INTO `shop_services` (`shop_id`, `service_id`) VALUES ('5', '8');

INSERT INTO `shops` (`shop_id`, `shop_key`, `shop_name`, `marker_label`, `address`, `description`, `latitude`, `longitude`, `is_sample`, `is_verified`, `is_active`, `admin_id`, `created_at`, `updated_at`) VALUES ('1', 'auto-assist', 'Del Carmen Poblacion Auto Assist', 'Auto Assist', 'Poblacion, Del Carmen, Siargao, Surigao del Norte, Philippines', 'This listing identifies an approximate service area, not a verified storefront. Confirm service capability, availability, exact meeting point, and travel fees with the service team before traveling.', '9.8686509', '125.9697828', '0', '0', '1', NULL, '2026-12-07 23:56:54', '2026-12-07 23:56:54');
INSERT INTO `shops` (`shop_id`, `shop_key`, `shop_name`, `marker_label`, `address`, `description`, `latitude`, `longitude`, `is_sample`, `is_verified`, `is_active`, `admin_id`, `created_at`, `updated_at`) VALUES ('2', 'sample-motorcycle', 'Poblacion Motorcycle Repair (Sample)', 'Moto Repair · sample', 'Approximate sample point in Poblacion, Del Carmen', 'Illustrative shop name and approximate map point for this demo. This is not a verified business; do not travel there or rely on its listed services.', '9.8712000', '125.9655000', '1', '0', '1', NULL, '2026-12-07 23:56:54', '2026-12-07 23:56:54');
INSERT INTO `shops` (`shop_id`, `shop_key`, `shop_name`, `marker_label`, `address`, `description`, `latitude`, `longitude`, `is_sample`, `is_verified`, `is_active`, `admin_id`, `created_at`, `updated_at`) VALUES ('3', 'sample-tire-battery', 'Del Carmen Tire & Battery Shop (Sample)', 'Tire Shop · sample', 'Approximate sample point in Poblacion, Del Carmen', 'Illustrative shop name and approximate map point for this demo. This is not a verified business; do not travel there or rely on its listed services.', '9.8662000', '125.9740000', '1', '0', '1', NULL, '2026-12-07 23:56:54', '2026-12-07 23:56:54');
INSERT INTO `shops` (`shop_id`, `shop_key`, `shop_name`, `marker_label`, `address`, `description`, `latitude`, `longitude`, `is_sample`, `is_verified`, `is_active`, `admin_id`, `created_at`, `updated_at`) VALUES ('4', 'sample-tricycle', 'Siargao Tricycle Service Center (Sample)', 'Tricycle · sample', 'Approximate sample point in Poblacion, Del Carmen', 'Illustrative shop name and approximate map point for this demo. This is not a verified business; do not travel there or rely on its listed services.', '9.8648000', '125.9660000', '1', '0', '1', NULL, '2026-12-07 23:56:54', '2026-12-07 23:56:54');
INSERT INTO `shops` (`shop_id`, `shop_key`, `shop_name`, `marker_label`, `address`, `description`, `latitude`, `longitude`, `is_sample`, `is_verified`, `is_active`, `admin_id`, `created_at`, `updated_at`) VALUES ('5', 'sample-roadside', 'Island Roadside Auto Care (Sample)', 'Roadside · sample', 'Approximate sample point in Poblacion, Del Carmen', 'Illustrative shop name and approximate map point for this demo. This is not a verified business; do not travel there or rely on its listed services.', '9.8721000', '125.9750000', '1', '0', '1', NULL, '2026-12-07 23:56:54', '2026-12-07 23:56:54');

INSERT INTO `staff_members` (`staff_id`, `full_name`, `email`, `phone_number`, `specialization`, `years_experience`, `availability`, `staff_status`, `created_at`, `updated_at`) VALUES ('1', 'Mark Anthony Reyes', 'mark.reyes@example.com', '09171234501', 'Motorcycle Mechanic', '3', 'available', 'active', '2026-12-08 21:13:13', '2026-12-08 21:13:13');
INSERT INTO `staff_members` (`staff_id`, `full_name`, `email`, `phone_number`, `specialization`, `years_experience`, `availability`, `staff_status`, `created_at`, `updated_at`) VALUES ('2', 'John Michael Santos', 'john.santos@example.com', '09171234502', 'Engine Repair Specialist', '5', 'available', 'active', '2026-12-08 21:13:13', '2026-12-08 21:13:13');
INSERT INTO `staff_members` (`staff_id`, `full_name`, `email`, `phone_number`, `specialization`, `years_experience`, `availability`, `staff_status`, `created_at`, `updated_at`) VALUES ('3', 'Carlo D. Mendoza', 'carlo.mendoza@example.com', '09171234503', 'Brake and Tire Specialist', '4', 'available', 'active', '2026-12-08 21:13:13', '2026-12-08 21:13:13');
INSERT INTO `staff_members` (`staff_id`, `full_name`, `email`, `phone_number`, `specialization`, `years_experience`, `availability`, `staff_status`, `created_at`, `updated_at`) VALUES ('4', 'Rafael Cruz', 'rafael.cruz@example.com', '09171234504', 'Electrical and Battery Specialist', '6', 'available', 'active', '2026-12-08 21:13:13', '2026-12-08 21:13:13');
INSERT INTO `staff_members` (`staff_id`, `full_name`, `email`, `phone_number`, `specialization`, `years_experience`, `availability`, `staff_status`, `created_at`, `updated_at`) VALUES ('5', 'Joshua Villanueva', 'joshua.villanueva@example.com', '09171234505', 'General Automotive Mechanic', '2', 'available', 'active', '2026-12-08 21:13:13', '2026-12-08 21:13:13');

INSERT INTO `users` (`user_id`, `full_name`, `email`, `phone_number`, `password_hash`, `google_id`, `auth_provider`, `address`, `role`, `account_status`, `created_at`, `updated_at`, `google_subject`) VALUES ('39', 'Jairen A. Matig-aldao', 'jairen@gmail.com', '09562180197', '$2y$10$mLKKnCfrs1.dPkdqEpGmj.LfW/NhczpGTvh1lz6OZqPdKvaKq/PyK', NULL, 'local', '', 'customer', 'active', '2026-12-09 19:45:17', '2026-12-09 21:41:46', NULL);
INSERT INTO `users` (`user_id`, `full_name`, `email`, `phone_number`, `password_hash`, `google_id`, `auth_provider`, `address`, `role`, `account_status`, `created_at`, `updated_at`, `google_subject`) VALUES ('40', 'Shyramae S. Espinosa', 'espinosa@gmail.com', '', '$2y$10$rhPB4FMoXvqfoipi68J27.VakdfBpMbr6f0ZwlOWa2XfJhdgfZIZy', NULL, 'local', '', 'admin', 'active', '2026-12-09 19:46:00', '2026-12-09 19:46:00', NULL);
INSERT INTO `users` (`user_id`, `full_name`, `email`, `phone_number`, `password_hash`, `google_id`, `auth_provider`, `address`, `role`, `account_status`, `created_at`, `updated_at`, `google_subject`) VALUES ('41', 'Crisna A. Matig-aldao', 'crisna@gmail.com', '', '$2y$10$ygKnzPLZ6v7UlTbjIASXJusjta8ZlcNpSrmL37OcJtpSK1CQtcbF2', NULL, 'local', '', 'admin', 'active', '2026-12-09 21:40:27', '2026-12-09 21:40:27', NULL);

SET FOREIGN_KEY_CHECKS=1;
