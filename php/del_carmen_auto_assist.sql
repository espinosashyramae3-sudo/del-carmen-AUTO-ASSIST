-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 16, 2026 at 11:27 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `del_carmen_auto_assist`
--

-- --------------------------------------------------------

--
-- Table structure for table `mechanic_profiles`
--

CREATE TABLE `mechanic_profiles` (
  `mechanic_profile_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `specialization` varchar(150) DEFAULT NULL,
  `years_experience` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `availability` enum('available','busy','unavailable') NOT NULL DEFAULT 'available',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `notification_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `request_id` int(10) UNSIGNED DEFAULT NULL,
  `title` varchar(150) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `payment_id` int(10) UNSIGNED NOT NULL,
  `request_id` int(10) UNSIGNED NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` enum('cash','gcash','bank_transfer','other') NOT NULL DEFAULT 'cash',
  `payment_status` enum('pending','paid','failed','refunded') NOT NULL DEFAULT 'pending',
  `transaction_reference` varchar(150) DEFAULT NULL,
  `payment_date` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ;

-- --------------------------------------------------------

--
-- Table structure for table `request_services`
--

CREATE TABLE `request_services` (
  `request_service_id` int(10) UNSIGNED NOT NULL,
  `request_id` int(10) UNSIGNED NOT NULL,
  `service_id` int(10) UNSIGNED NOT NULL,
  `quantity` smallint(5) UNSIGNED NOT NULL DEFAULT 1,
  `service_price` decimal(10,2) NOT NULL
) ;

--
-- Dumping data for table `request_services`
--

INSERT INTO `request_services` (`request_service_id`, `request_id`, `service_id`, `quantity`, `service_price`) VALUES
(1, 1, 3, 1, 200.00);

-- --------------------------------------------------------

--
-- Table structure for table `request_status_history`
--

CREATE TABLE `request_status_history` (
  `history_id` int(10) UNSIGNED NOT NULL,
  `request_id` int(10) UNSIGNED NOT NULL,
  `updated_by` int(10) UNSIGNED NOT NULL,
  `previous_status` varchar(30) DEFAULT NULL,
  `new_status` varchar(30) NOT NULL,
  `remarks` text DEFAULT NULL,
  `changed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reviews`
--

CREATE TABLE `reviews` (
  `review_id` int(10) UNSIGNED NOT NULL,
  `request_id` int(10) UNSIGNED NOT NULL,
  `customer_id` int(10) UNSIGNED NOT NULL,
  `rating` tinyint(3) UNSIGNED NOT NULL,
  `comments` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ;

-- --------------------------------------------------------

--
-- Table structure for table `services`
--

CREATE TABLE `services` (
  `service_id` int(10) UNSIGNED NOT NULL,
  `service_name` varchar(150) NOT NULL,
  `category` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `base_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `service_image` varchar(255) DEFAULT NULL,
  `estimated_duration` varchar(100) DEFAULT NULL,
  `vehicle_compatibility` varchar(255) DEFAULT NULL,
  `service_includes` text DEFAULT NULL,
  `service_notes` text DEFAULT NULL,
  `display_order` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `availability` enum('available','unavailable') NOT NULL DEFAULT 'available',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ;

--
-- Dumping data for table `services`
--

INSERT INTO `services` (`service_id`, `service_name`, `category`, `description`, `base_price`, `service_image`, `estimated_duration`, `vehicle_compatibility`, `service_includes`, `service_notes`, `display_order`, `availability`, `created_at`) VALUES
(1, 'Oil Change', 'Oil and Fluids', 'Engine oil replacement and a basic leak and fluid check.', 350.00, 'assets/images/banner.img/Oil Change.jpg', 'About 30-60 minutes for common motorcycles.', 'Motorcycles; confirm model and oil grade.', 'Engine oil replacement, fluid-level check and visible leak inspection.', 'Oil, filters and parts are quoted separately when required.', 1, 'available', '2026-11-11 14:32:33'),
(2, 'Engine Inspection', 'Engine Repair', 'Initial assessment of engine symptoms and recommended diagnostics.', 250.00, 'assets/images/banner.img/Engine Repair.jpg', 'About 30-120 minutes; diagnosis may take longer.', 'Motorcycles; confirm the vehicle model.', 'Initial engine symptom assessment and recommended next diagnostic steps.', 'In-depth diagnostics, parts and repairs are quoted separately.', 2, 'available', '2026-11-11 14:32:33'),
(3, 'Brake Service', 'Brake Service', 'Brake operation and visible component inspection; parts are quoted separately.', 200.00, 'assets/images/banner.img/Brake Service.jpg', 'About 30-90 minutes for inspection.', 'Motorcycles and compatible vehicles; confirm model.', 'Brake operation and visible component inspection.', 'Replacement parts and additional repairs are quoted separately.', 3, 'available', '2026-11-11 14:32:33'),
(4, 'Tire Service', 'Tires and Wheels', 'Check tire condition and pressure, with repair options based on inspection.', 150.00, 'assets/images/banner.img/Tire Service.jpeg', 'About 20-60 minutes for a basic check.', 'Motorcycles and compatible vehicles; confirm model.', 'Tire condition and pressure check with repair recommendations.', 'Tires, tubes, patching and replacement work are quoted separately.', 4, 'available', '2026-11-11 14:32:33'),
(5, 'Battery Service', 'Battery and Starting', 'Battery condition, terminal and basic starting-system check.', 200.00, 'assets/images/banner.img/Battery Service.jpg', 'About 20-60 minutes for an initial check.', 'Motorcycles and compatible vehicles; confirm model.', 'Battery and terminal inspection with a basic starting-system check.', 'Replacement batteries and electrical repairs are quoted separately.', 5, 'available', '2026-11-11 14:32:33'),
(6, 'Clutch Inspection', 'Clutch and Transmission', 'Clutch operation and adjustment check, including Toktok units.', 250.00, 'assets/images/banner.img/Clutch Inspection.jpg', 'About 30-100 minutes for an initial inspection.', 'Motorcycles and Toktok units; confirm model.', 'Initial check of clutch operation, adjustment and shifting symptoms.', 'Parts and internal repairs are quoted separately.', 6, 'available', '2026-11-11 14:32:33'),
(7, 'Spark Plug Replacement', 'Routine Care', 'Spark plug inspection and replacement to help keep your vehicle in good condition.', 300.00, 'assets/images/banner.img/Spark Plug Replacement.jpg', 'About 20-45 minutes; varies by model.', 'Motorcycles; confirm the required plug specification.', 'Spark plug inspection and replacement when approved.', 'Parts and additional ignition diagnosis are quoted separately.', 7, 'available', '2026-11-11 14:32:33'),
(8, 'Roadside Assistance', 'On-road Help', 'Tell us your location and issue so the team can assess the help needed.', 0.00, 'assets/images/banner.img/Roadside Assistance.jpg', 'Depends on location and availability.', 'Confirm vehicle and location with the shop.', 'Assessment of the reported issue and location.', 'Dispatch, travel, towing and repair availability must be confirmed.', 8, 'available', '2026-11-11 14:32:33');

-- --------------------------------------------------------

--
-- Table structure for table `schedules`
--

CREATE TABLE `schedules` (
  `schedule_id` int(11) NOT NULL,
  `request_id` int(10) UNSIGNED DEFAULT NULL,
  `customer_id` int(10) UNSIGNED DEFAULT NULL,
  `mechanic_id` int(11) NOT NULL,
  `service_name` varchar(255) NOT NULL,
  `vehicle_info` varchar(255) NOT NULL,
  `schedule_date` date NOT NULL,
  `schedule_time` time NOT NULL,
  `status` varchar(50) DEFAULT 'Pending',
  `request_number` varchar(50) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `service_requests`
--

CREATE TABLE `service_requests` (
  `request_id` int(10) UNSIGNED NOT NULL,
  `customer_id` int(10) UNSIGNED NOT NULL,
  `mechanic_id` int(10) UNSIGNED DEFAULT NULL,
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
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

--
-- Dumping data for table `service_requests`
--

INSERT INTO `service_requests` (`request_id`, `customer_id`, `mechanic_id`, `vehicle_type`, `vehicle_brand`, `vehicle_model`, `vehicle_color`, `plate_number`, `problem_description`, `service_location`, `preferred_schedule`, `estimated_min`, `estimated_max`, `final_amount`, `request_status`, `created_at`, `updated_at`) VALUES
(1, 1, NULL, 'Motorcycle', 'honda', '99', 'red', '08359', 'jgdj', 'ahddfghv', '2026-11-19 02:51:00', 200.00, 200.00, NULL, 'pending', '2026-11-12 15:48:29', '2026-11-12 15:48:29');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(10) UNSIGNED NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone_number` varchar(25) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `google_subject` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `role` enum('customer','admin','mechanic') NOT NULL DEFAULT 'customer',
  `account_status` enum('active','inactive','suspended') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `token_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `token_hash` char(64) NOT NULL,
  `created_at` datetime NOT NULL,
  `expires_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `full_name`, `email`, `phone_number`, `password_hash`, `address`, `role`, `account_status`, `created_at`, `updated_at`) VALUES
(1, 'shyramae', 'pangpangga@gmail.com', '0987536890', '12345\r\n', 'halohh', 'admin', 'active', '2026-11-12 15:33:20', '2026-11-16 08:35:11'),
(2, 'jairen', 'jairenmatigaldao@gmail.com', '0967807646', '678910', 'J-Imnida', 'customer', 'active', '2026-11-12 16:10:17', '2026-11-16 08:35:35');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `mechanic_profiles`
--
ALTER TABLE `mechanic_profiles`
  ADD PRIMARY KEY (`mechanic_profile_id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`notification_id`),
  ADD KEY `fk_notification_request` (`request_id`),
  ADD KEY `idx_notifications_user_read` (`user_id`,`is_read`,`created_at`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`payment_id`),
  ADD KEY `idx_payments_request` (`request_id`),
  ADD KEY `idx_payments_status` (`payment_status`);

--
-- Indexes for table `request_services`
--
ALTER TABLE `request_services`
  ADD PRIMARY KEY (`request_service_id`),
  ADD UNIQUE KEY `uq_request_service` (`request_id`,`service_id`),
  ADD KEY `fk_request_services_service` (`service_id`);

--
-- Indexes for table `request_status_history`
--
ALTER TABLE `request_status_history`
  ADD PRIMARY KEY (`history_id`),
  ADD KEY `fk_status_history_user` (`updated_by`),
  ADD KEY `idx_status_history_request` (`request_id`,`changed_at`);

--
-- Indexes for table `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`review_id`),
  ADD UNIQUE KEY `uq_review_request` (`request_id`),
  ADD KEY `fk_review_customer` (`customer_id`);

--
-- Indexes for table `services`
--
ALTER TABLE `services`
  ADD PRIMARY KEY (`service_id`);

--
-- Indexes for table `service_requests`
--
--
-- Indexes for table `schedules`
--
ALTER TABLE `schedules`
  ADD PRIMARY KEY (`schedule_id`),
  ADD UNIQUE KEY `uq_schedules_request` (`request_id`),
  ADD KEY `idx_schedules_customer` (`customer_id`);

ALTER TABLE `service_requests`
  ADD PRIMARY KEY (`request_id`),
  ADD KEY `idx_requests_customer` (`customer_id`),
  ADD KEY `idx_requests_mechanic` (`mechanic_id`),
  ADD KEY `idx_requests_status` (`request_status`),
  ADD KEY `idx_requests_created` (`created_at`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `uq_users_google_subject` (`google_subject`);

--
-- Indexes for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`token_id`),
  ADD UNIQUE KEY `uq_password_reset_user` (`user_id`),
  ADD UNIQUE KEY `uq_password_reset_hash` (`token_hash`),
  ADD KEY `idx_password_reset_expiry` (`expires_at`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `mechanic_profiles`
--
ALTER TABLE `mechanic_profiles`
  MODIFY `mechanic_profile_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `notification_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `payment_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `request_services`
--
ALTER TABLE `request_services`
  MODIFY `request_service_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `request_status_history`
--
ALTER TABLE `request_status_history`
  MODIFY `history_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `reviews`
--
ALTER TABLE `reviews`
  MODIFY `review_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `services`
--
ALTER TABLE `services`
  MODIFY `service_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `schedules`
--
ALTER TABLE `schedules`
  MODIFY `schedule_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `service_requests`
--
ALTER TABLE `service_requests`
  MODIFY `request_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  MODIFY `token_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `mechanic_profiles`
--
ALTER TABLE `mechanic_profiles`
  ADD CONSTRAINT `fk_mechanic_profile_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD CONSTRAINT `fk_password_reset_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `schedules`
--
ALTER TABLE `schedules`
  ADD CONSTRAINT `fk_schedule_request` FOREIGN KEY (`request_id`) REFERENCES `service_requests` (`request_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_schedule_customer` FOREIGN KEY (`customer_id`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `fk_notification_request` FOREIGN KEY (`request_id`) REFERENCES `service_requests` (`request_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_notification_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `fk_payment_request` FOREIGN KEY (`request_id`) REFERENCES `service_requests` (`request_id`) ON UPDATE CASCADE;

--
-- Constraints for table `request_services`
--
ALTER TABLE `request_services`
  ADD CONSTRAINT `fk_request_services_request` FOREIGN KEY (`request_id`) REFERENCES `service_requests` (`request_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_request_services_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`service_id`) ON UPDATE CASCADE;

--
-- Constraints for table `request_status_history`
--
ALTER TABLE `request_status_history`
  ADD CONSTRAINT `fk_status_history_request` FOREIGN KEY (`request_id`) REFERENCES `service_requests` (`request_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_status_history_user` FOREIGN KEY (`updated_by`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE;

--
-- Constraints for table `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `fk_review_customer` FOREIGN KEY (`customer_id`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_review_request` FOREIGN KEY (`request_id`) REFERENCES `service_requests` (`request_id`) ON UPDATE CASCADE;

--
-- Constraints for table `service_requests`
--
ALTER TABLE `service_requests`
  ADD CONSTRAINT `fk_request_customer` FOREIGN KEY (`customer_id`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_request_mechanic` FOREIGN KEY (`mechanic_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
