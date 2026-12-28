-- Run once against an existing del_carmen_auto_assist database.
ALTER TABLE `services`
  ADD COLUMN `service_image` varchar(255) DEFAULT NULL AFTER `base_price`,
  ADD COLUMN `estimated_duration` varchar(100) DEFAULT NULL AFTER `service_image`,
  ADD COLUMN `vehicle_compatibility` varchar(255) DEFAULT NULL AFTER `estimated_duration`,
  ADD COLUMN `service_includes` text DEFAULT NULL AFTER `vehicle_compatibility`,
  ADD COLUMN `service_notes` text DEFAULT NULL AFTER `service_includes`,
  ADD COLUMN `display_order` int(10) UNSIGNED NOT NULL DEFAULT 0 AFTER `service_notes`;

UPDATE `services`
SET
  `service_name` = CASE `service_id`
    WHEN 7 THEN 'Spark Plug Replacement'
    ELSE `service_name`
  END,
  `category` = CASE `service_id`
    WHEN 1 THEN 'Oil and Fluids'
    WHEN 2 THEN 'Engine Repair'
    WHEN 3 THEN 'Brake Service'
    WHEN 4 THEN 'Tires and Wheels'
    WHEN 5 THEN 'Battery and Starting'
    WHEN 6 THEN 'Clutch and Transmission'
    WHEN 7 THEN 'Routine Care'
    WHEN 8 THEN 'On-road Help'
    ELSE `category`
  END,
  `description` = CASE `service_id`
    WHEN 1 THEN 'Engine oil replacement and a basic leak and fluid check.'
    WHEN 2 THEN 'Initial assessment of engine symptoms and recommended diagnostics.'
    WHEN 3 THEN 'Brake operation and visible component inspection; parts are quoted separately.'
    WHEN 4 THEN 'Check tire condition and pressure, with repair options based on inspection.'
    WHEN 5 THEN 'Battery condition, terminal and basic starting-system check.'
    WHEN 6 THEN 'Clutch operation and adjustment check, including Toktok units.'
    WHEN 7 THEN 'Spark plug inspection and replacement to help keep your vehicle in good condition.'
    WHEN 8 THEN 'Tell us your location and issue so the team can assess the help needed.'
    ELSE `description`
  END,
  `service_image` = CASE `service_id`
    WHEN 1 THEN 'assets/images/banner.img/Oil Change.jpg'
    WHEN 2 THEN 'assets/images/banner.img/Engine Repair.jpg'
    WHEN 3 THEN 'assets/images/banner.img/Brake Service.jpg'
    WHEN 4 THEN 'assets/images/banner.img/Tire Service.jpeg'
    WHEN 5 THEN 'assets/images/banner.img/Battery Service.jpg'
    WHEN 6 THEN 'assets/images/banner.img/Clutch Inspection.jpg'
    WHEN 7 THEN 'assets/images/banner.img/Spark Plug Replacement.jpg'
    WHEN 8 THEN 'assets/images/banner.img/Roadside Assistance.jpg'
    ELSE `service_image`
  END,
  `estimated_duration` = CASE `service_id`
    WHEN 1 THEN 'About 30-60 minutes for common motorcycles.'
    WHEN 2 THEN 'About 30-120 minutes; diagnosis may take longer.'
    WHEN 3 THEN 'About 30-90 minutes for inspection.'
    WHEN 4 THEN 'About 20-60 minutes for a basic check.'
    WHEN 5 THEN 'About 20-60 minutes for an initial check.'
    WHEN 6 THEN 'About 30-100 minutes for an initial inspection.'
    WHEN 7 THEN 'About 20-45 minutes; varies by model.'
    WHEN 8 THEN 'Depends on location and availability.'
    ELSE `estimated_duration`
  END,
  `vehicle_compatibility` = CASE `service_id`
    WHEN 1 THEN 'Motorcycles; confirm model and oil grade.'
    WHEN 2 THEN 'Motorcycles; confirm the vehicle model.'
    WHEN 3 THEN 'Motorcycles and compatible vehicles; confirm model.'
    WHEN 4 THEN 'Motorcycles and compatible vehicles; confirm model.'
    WHEN 5 THEN 'Motorcycles and compatible vehicles; confirm model.'
    WHEN 6 THEN 'Motorcycles and Toktok units; confirm model.'
    WHEN 7 THEN 'Motorcycles; confirm the required plug specification.'
    WHEN 8 THEN 'Confirm vehicle and location with the shop.'
    ELSE `vehicle_compatibility`
  END,
  `service_includes` = CASE `service_id`
    WHEN 1 THEN 'Engine oil replacement, fluid-level check and visible leak inspection.'
    WHEN 2 THEN 'Initial engine symptom assessment and recommended next diagnostic steps.'
    WHEN 3 THEN 'Brake operation and visible component inspection.'
    WHEN 4 THEN 'Tire condition and pressure check with repair recommendations.'
    WHEN 5 THEN 'Battery and terminal inspection with a basic starting-system check.'
    WHEN 6 THEN 'Initial check of clutch operation, adjustment and shifting symptoms.'
    WHEN 7 THEN 'Spark plug inspection and replacement when approved.'
    WHEN 8 THEN 'Assessment of the reported issue and location.'
    ELSE `service_includes`
  END,
  `service_notes` = CASE `service_id`
    WHEN 1 THEN 'Oil, filters and parts are quoted separately when required.'
    WHEN 2 THEN 'In-depth diagnostics, parts and repairs are quoted separately.'
    WHEN 3 THEN 'Replacement parts and additional repairs are quoted separately.'
    WHEN 4 THEN 'Tires, tubes, patching and replacement work are quoted separately.'
    WHEN 5 THEN 'Replacement batteries and electrical repairs are quoted separately.'
    WHEN 6 THEN 'Parts and internal repairs are quoted separately.'
    WHEN 7 THEN 'Parts and additional ignition diagnosis are quoted separately.'
    WHEN 8 THEN 'Dispatch, travel, towing and repair availability must be confirmed.'
    ELSE `service_notes`
  END,
  `display_order` = `service_id`;
