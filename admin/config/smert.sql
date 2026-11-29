-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Sep 28, 2026 at 10:17 AM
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
-- Database: `smert`
--

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `table_name` varchar(100) DEFAULT NULL,
  `record_id` bigint(20) UNSIGNED DEFAULT NULL,
  `description` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `deployments`
--

CREATE TABLE `deployments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `incident_id` bigint(20) UNSIGNED NOT NULL,
  `responder_id` int(10) UNSIGNED NOT NULL,
  `assigned_by` int(10) UNSIGNED DEFAULT NULL,
  `status` enum('assigned','accepted','en_route','on_scene','completed','cancelled') NOT NULL DEFAULT 'assigned',
  `notes` text DEFAULT NULL,
  `assigned_at` datetime NOT NULL DEFAULT current_timestamp(),
  `accepted_at` datetime DEFAULT NULL,
  `arrived_at` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Triggers `deployments`
--
DELIMITER $$
CREATE TRIGGER `trg_deployments_notify_after_insert` AFTER INSERT ON `deployments` FOR EACH ROW BEGIN
    INSERT INTO notifications (user_id, title, message, type, incident_id, is_read, created_at)
    SELECT u.id,
           'Responder Assigned',
           CONCAT('You have been assigned to Incident #', NEW.incident_id, '.'),
           'assignment',
           NEW.incident_id,
           0,
           NOW()
    FROM users u
    WHERE u.id = NEW.responder_id
      AND u.status = 'active'
      AND NOT EXISTS (
          SELECT 1 FROM notifications n
          WHERE n.user_id = u.id
            AND n.incident_id = NEW.incident_id
            AND n.type = 'assignment'
            AND n.created_at >= DATE_SUB(NOW(), INTERVAL 2 SECOND)
      );

    INSERT INTO notifications (user_id, title, message, type, incident_id, is_read, created_at)
    SELECT u.id,
           'Responder Deployment Updated',
           CONCAT('Responder ', COALESCE(r.full_name, r.username, 'Unknown'),
                  ' was assigned to Incident #', NEW.incident_id, '.'),
           'responder',
           NEW.incident_id,
           0,
           NOW()
    FROM users u
    LEFT JOIN users r ON r.id = NEW.responder_id
    WHERE u.role = 'admin'
      AND u.status = 'active'
      AND NOT EXISTS (
          SELECT 1 FROM notifications n
          WHERE n.user_id = u.id
            AND n.incident_id = NEW.incident_id
            AND n.type = 'responder'
            AND n.created_at >= DATE_SUB(NOW(), INTERVAL 2 SECOND)
      );
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_deployments_notify_after_update` AFTER UPDATE ON `deployments` FOR EACH ROW BEGIN
    IF NOT (NEW.status <=> OLD.status) THEN
        INSERT INTO notifications (user_id, title, message, type, incident_id, is_read, created_at)
        SELECT u.id,
               'Responder Status Updated',
               CONCAT('Responder ', COALESCE(r.full_name, r.username, 'Unknown'),
                      ' changed Incident #', NEW.incident_id,
                      ' deployment status from ', OLD.status, ' to ', NEW.status, '.'),
               'responder',
               NEW.incident_id,
               0,
               NOW()
        FROM users u
        LEFT JOIN users r ON r.id = NEW.responder_id
        WHERE (u.role = 'admin' OR u.id = NEW.responder_id)
          AND u.status = 'active'
          AND NOT EXISTS (
              SELECT 1 FROM notifications n
              WHERE n.user_id = u.id
                AND n.incident_id = NEW.incident_id
                AND n.type = 'responder'
                AND n.created_at >= DATE_SUB(NOW(), INTERVAL 2 SECOND)
          );
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `facebook_posts`
--

CREATE TABLE `facebook_posts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `facebook_post_id` varchar(255) NOT NULL,
  `page_id` varchar(255) DEFAULT NULL,
  `page_name` varchar(255) DEFAULT NULL,
  `author_id` varchar(255) DEFAULT NULL,
  `author_name` varchar(255) DEFAULT NULL,
  `message` longtext DEFAULT NULL,
  `permalink_url` varchar(1000) DEFAULT NULL,
  `created_time` datetime DEFAULT NULL,
  `raw_payload` longtext DEFAULT NULL,
  `detected` tinyint(1) NOT NULL DEFAULT 0,
  `confidence` decimal(5,4) DEFAULT NULL,
  `category` varchar(100) DEFAULT NULL,
  `priority` enum('low','medium','high','critical') DEFAULT NULL,
  `matched_keywords` text DEFAULT NULL,
  `incident_id` bigint(20) UNSIGNED DEFAULT NULL,
  `sync_status` enum('new','processed','ignored','error') NOT NULL DEFAULT 'new',
  `error_message` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `incidents`
--

CREATE TABLE `incidents` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `location` varchar(500) DEFAULT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `category` varchar(100) DEFAULT NULL,
  `priority` enum('low','medium','high','critical') NOT NULL DEFAULT 'medium',
  `status` enum('new','reported','pending','assigned','responding','on_scene','in_progress','resolved','completed','closed','cancelled') NOT NULL DEFAULT 'pending',
  `source` enum('manual','facebook','phone','radio','web','other') NOT NULL DEFAULT 'manual',
  `source_reference` varchar(255) DEFAULT NULL,
  `reported_by` int(10) UNSIGNED DEFAULT NULL,
  `assigned_to` int(10) UNSIGNED DEFAULT NULL,
  `responder_id` int(10) UNSIGNED DEFAULT NULL,
  `assigned_at` datetime DEFAULT NULL,
  `resolved_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `facebook_post_id` varchar(100) DEFAULT NULL,
  `facebook_post_url` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `incidents`
--

INSERT INTO `incidents` (`id`, `title`, `description`, `location`, `latitude`, `longitude`, `category`, `priority`, `status`, `source`, `source_reference`, `reported_by`, `assigned_to`, `responder_id`, `assigned_at`, `resolved_at`, `created_at`, `updated_at`, `facebook_post_id`, `facebook_post_url`) VALUES
(4, 'may kidnap sa magosilom', 'may kidnap sa magosilom', 'Magosilom (Poblacion)', NULL, NULL, 'Crime', 'medium', 'assigned', 'facebook', NULL, NULL, 4, 4, '2026-09-28 15:39:32', NULL, '2026-09-26 01:57:36', '2026-09-28 07:44:32', '1298989779970020_122097783981492387', 'https://www.facebook.com/122093629047492387/posts/122097783981492387'),
(5, 'fire in magosilom', 'fire in magosilom', 'Magosilom (Poblacion)', NULL, NULL, 'Fire', 'high', 'assigned', 'facebook', NULL, NULL, 2, 2, '2026-09-28 15:39:32', NULL, '2026-09-26 00:19:10', '2026-09-28 07:44:32', '1298989779970020_122097732669492387', 'https://www.facebook.com/122093629047492387/posts/122097732669492387'),
(6, 'flooding in linintian', 'flooding in linintian', 'Lininti-an (Poblacion)', NULL, NULL, 'Flood', 'high', 'assigned', 'facebook', NULL, NULL, 3, 3, '2026-09-28 15:39:32', NULL, '2026-09-26 00:14:21', '2026-09-28 07:44:32', '1298989779970020_122097731409492387', 'https://www.facebook.com/122093629047492387/posts/122097731409492387');

--
-- Triggers `incidents`
--
DELIMITER $$
CREATE TRIGGER `trg_incidents_before_insert` BEFORE INSERT ON `incidents` FOR EACH ROW BEGIN
    IF NEW.assigned_to IS NULL AND NEW.responder_id IS NOT NULL THEN
        SET NEW.assigned_to = NEW.responder_id;
    ELSEIF NEW.responder_id IS NULL AND NEW.assigned_to IS NOT NULL THEN
        SET NEW.responder_id = NEW.assigned_to;
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_incidents_before_update` BEFORE UPDATE ON `incidents` FOR EACH ROW BEGIN
    IF NOT (NEW.assigned_to <=> OLD.assigned_to)
       AND (NEW.responder_id <=> OLD.responder_id) THEN
        SET NEW.responder_id = NEW.assigned_to;
    ELSEIF (NEW.assigned_to <=> OLD.assigned_to)
       AND NOT (NEW.responder_id <=> OLD.responder_id) THEN
        SET NEW.assigned_to = NEW.responder_id;
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_incidents_notify_after_insert` AFTER INSERT ON `incidents` FOR EACH ROW BEGIN
    INSERT INTO notifications (user_id, title, message, type, incident_id, is_read, created_at)
    SELECT u.id,
           'New Incident Received',
           CONCAT('Incident #', NEW.id, ': ', NEW.title,
                  CASE WHEN NEW.location IS NOT NULL AND NEW.location <> ''
                       THEN CONCAT(' at ', NEW.location) ELSE '' END),
           'incident',
           NEW.id,
           0,
           NOW()
    FROM users u
    WHERE u.role = 'admin'
      AND u.status = 'active'
      AND NOT EXISTS (
          SELECT 1 FROM notifications n
          WHERE n.user_id = u.id
            AND n.incident_id = NEW.id
            AND n.type = 'incident'
            AND n.title = 'New Incident Received'
            AND n.created_at >= DATE_SUB(NOW(), INTERVAL 2 SECOND)
      );
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_incidents_notify_after_update` AFTER UPDATE ON `incidents` FOR EACH ROW BEGIN
    /* Assignment changed */
    IF NOT (NEW.assigned_to <=> OLD.assigned_to) THEN
        INSERT INTO notifications (user_id, title, message, type, incident_id, is_read, created_at)
        SELECT u.id,
               'Incident Assigned',
               CONCAT('Incident #', NEW.id, ' has been assigned to ',
                      COALESCE(u.full_name, u.username), '.'),
               'assignment',
               NEW.id,
               0,
               NOW()
        FROM users u
        WHERE u.id = NEW.assigned_to
          AND u.status = 'active'
          AND NOT EXISTS (
              SELECT 1 FROM notifications n
              WHERE n.user_id = u.id
                AND n.incident_id = NEW.id
                AND n.type = 'assignment'
                AND n.created_at >= DATE_SUB(NOW(), INTERVAL 2 SECOND)
          );

        INSERT INTO notifications (user_id, title, message, type, incident_id, is_read, created_at)
        SELECT u.id,
               'Responder Assignment Updated',
               CONCAT('Incident #', NEW.id, ' assignment changed to ',
                      COALESCE(r.full_name, r.username, 'Unassigned'), '.'),
               'responder',
               NEW.id,
               0,
               NOW()
        FROM users u
        LEFT JOIN users r ON r.id = NEW.assigned_to
        WHERE u.role = 'admin'
          AND u.status = 'active'
          AND NOT EXISTS (
              SELECT 1 FROM notifications n
              WHERE n.user_id = u.id
                AND n.incident_id = NEW.id
                AND n.type = 'responder'
                AND n.created_at >= DATE_SUB(NOW(), INTERVAL 2 SECOND)
          );
    END IF;

    /* Every incident status change */
    IF NOT (NEW.status <=> OLD.status) THEN
        INSERT INTO notifications (user_id, title, message, type, incident_id, is_read, created_at)
        SELECT u.id,
               'Incident Status Updated',
               CONCAT('Incident #', NEW.id, ' status changed from ',
                      COALESCE(OLD.status, 'unknown'), ' to ', NEW.status, '.'),
               'status',
               NEW.id,
               0,
               NOW()
        FROM users u
        WHERE (u.role = 'admin' OR u.id = NEW.assigned_to)
          AND u.status = 'active'
          AND NOT EXISTS (
              SELECT 1 FROM notifications n
              WHERE n.user_id = u.id
                AND n.incident_id = NEW.id
                AND n.type = 'status'
                AND n.created_at >= DATE_SUB(NOW(), INTERVAL 2 SECOND)
          );
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `incident_updates`
--

CREATE TABLE `incident_updates` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `incident_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `old_status` varchar(50) DEFAULT NULL,
  `new_status` varchar(50) NOT NULL,
  `note` text DEFAULT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `type` varchar(50) NOT NULL DEFAULT 'system',
  `incident_id` bigint(20) UNSIGNED DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `read_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `title`, `message`, `type`, `incident_id`, `is_read`, `read_at`, `created_at`) VALUES
(1, 1, 'Incident Status Updated', 'Incident #2 status changed to Responding.', 'incident', NULL, 1, '2026-09-28 16:16:07', '2026-08-24 12:25:07'),
(2, 1, 'Incident Status Updated', 'Incident #2 status changed to Responding.', 'incident', NULL, 1, '2026-09-28 16:16:07', '2026-08-24 12:27:14');

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--

CREATE TABLE `system_settings` (
  `id` int(10) UNSIGNED NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `updated_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `system_settings`
--

INSERT INTO `system_settings` (`id`, `setting_key`, `setting_value`, `description`, `updated_by`, `created_at`, `updated_at`) VALUES
(1, 'system_name', 'SMERT - Social Media Emergency Response Tracker', 'System name', NULL, '2026-08-23 08:57:47', '2026-08-23 08:57:47'),
(2, 'system_version', '1.0.0', 'Current system version', NULL, '2026-08-23 08:57:47', '2026-08-23 08:57:47'),
(3, 'facebook_sync_enabled', '1', 'Enable Facebook synchronization', NULL, '2026-08-23 08:57:47', '2026-08-23 08:57:47'),
(4, 'facebook_auto_detect_enabled', '1', 'Enable automatic emergency detection from Facebook posts', NULL, '2026-08-23 08:57:47', '2026-08-23 08:57:47'),
(5, 'notification_new_incident', '1', 'Notify administrators about new incidents', NULL, '2026-08-23 08:57:47', '2026-08-23 08:57:47'),
(6, 'notification_status_update', '1', 'Notify administrators about incident status updates', NULL, '2026-08-23 08:57:47', '2026-08-23 08:57:47'),
(7, 'notification_responder_activity', '1', 'Notify administrators about responder activity', NULL, '2026-08-23 08:57:47', '2026-08-23 08:57:47');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `username` varchar(100) NOT NULL,
  `email` varchar(190) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','responder') NOT NULL DEFAULT 'responder',
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `phone` varchar(30) DEFAULT NULL,
  `agency` varchar(150) DEFAULT NULL,
  `position` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `full_name`, `username`, `email`, `password`, `role`, `status`, `phone`, `agency`, `position`, `created_at`, `updated_at`) VALUES
(1, 'System Administrator', 'System Administrator', 'admin', 'admin@smert.local', '$2y$10$a09MAP2P91Pbi0zWNMRNVeFJ58RRMD6OOcg1R9gNAmQ4h2RpTqH9K', 'admin', 'active', NULL, NULL, NULL, '2026-08-24 12:00:49', '2026-08-24 12:05:56'),
(2, 'BFP - Cantilan', 'Emergency Responder', 'bfp', 'responder@smert.local', '$2y$10$Vh92ZjCvPrtwu4ITDEk59ePCbYFW5/UnBdswe8bPyIjiVLkZq1q1W', 'responder', 'active', NULL, 'SMERT Emergency Unit', 'Responder', '2026-08-24 12:00:49', '2026-09-28 07:29:57'),
(3, 'MDRRMO - Cantilan', '', 'mdrrmo', 'mdrrmo@gmail.com', '$2y$10$SCRK.SPb/PiCsflH4Fdp5OewdEh3efFghtSXN1Tj7FMMW8n7CIwYW', 'responder', 'active', NULL, NULL, NULL, '2026-09-28 07:30:22', '2026-09-28 07:30:22'),
(4, 'PNP - Cantilan', '', 'pnp', 'pnpcantilan@gmail.com', '$2y$10$uluJjNScxDkk8FKc6mHNY.H8xNdmR.Oilzu341UFdx6sKpQDRBxa6', 'responder', 'active', NULL, NULL, NULL, '2026-09-28 07:30:40', '2026-09-28 07:30:40');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_audit_user` (`user_id`),
  ADD KEY `idx_audit_action` (`action`),
  ADD KEY `idx_audit_table_record` (`table_name`,`record_id`),
  ADD KEY `idx_audit_created` (`created_at`);

--
-- Indexes for table `deployments`
--
ALTER TABLE `deployments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_deployments_incident` (`incident_id`),
  ADD KEY `idx_deployments_responder` (`responder_id`),
  ADD KEY `idx_deployments_status` (`status`),
  ADD KEY `fk_deployments_assigned_by` (`assigned_by`);

--
-- Indexes for table `facebook_posts`
--
ALTER TABLE `facebook_posts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_facebook_post_id` (`facebook_post_id`),
  ADD KEY `idx_facebook_created_time` (`created_time`),
  ADD KEY `idx_facebook_detected` (`detected`),
  ADD KEY `idx_facebook_sync_status` (`sync_status`),
  ADD KEY `idx_facebook_incident_id` (`incident_id`);

--
-- Indexes for table `incidents`
--
ALTER TABLE `incidents`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `facebook_post_id` (`facebook_post_id`),
  ADD KEY `idx_incidents_status` (`status`),
  ADD KEY `idx_incidents_priority` (`priority`),
  ADD KEY `idx_incidents_category` (`category`),
  ADD KEY `idx_incidents_source` (`source`),
  ADD KEY `idx_incidents_created_at` (`created_at`),
  ADD KEY `idx_incidents_assigned_to` (`assigned_to`),
  ADD KEY `idx_incidents_responder_id` (`responder_id`),
  ADD KEY `fk_incidents_reported_by` (`reported_by`);

--
-- Indexes for table `incident_updates`
--
ALTER TABLE `incident_updates`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_incident_updates_incident` (`incident_id`),
  ADD KEY `idx_incident_updates_user` (`user_id`),
  ADD KEY `idx_incident_updates_created` (`created_at`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_notifications_user` (`user_id`),
  ADD KEY `idx_notifications_read` (`is_read`),
  ADD KEY `idx_notifications_incident` (`incident_id`),
  ADD KEY `idx_notifications_created` (`created_at`);

--
-- Indexes for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_system_settings_key` (`setting_key`),
  ADD KEY `fk_system_settings_user` (`updated_by`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_users_username` (`username`),
  ADD UNIQUE KEY `uq_users_email` (`email`),
  ADD KEY `idx_users_role` (`role`),
  ADD KEY `idx_users_status` (`status`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `deployments`
--
ALTER TABLE `deployments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `facebook_posts`
--
ALTER TABLE `facebook_posts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `incidents`
--
ALTER TABLE `incidents`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `incident_updates`
--
ALTER TABLE `incident_updates`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `system_settings`
--
ALTER TABLE `system_settings`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `fk_audit_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `deployments`
--
ALTER TABLE `deployments`
  ADD CONSTRAINT `fk_deployments_assigned_by` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_deployments_incident` FOREIGN KEY (`incident_id`) REFERENCES `incidents` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_deployments_responder` FOREIGN KEY (`responder_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `facebook_posts`
--
ALTER TABLE `facebook_posts`
  ADD CONSTRAINT `fk_facebook_incident` FOREIGN KEY (`incident_id`) REFERENCES `incidents` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `incidents`
--
ALTER TABLE `incidents`
  ADD CONSTRAINT `fk_incidents_assigned_to` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_incidents_reported_by` FOREIGN KEY (`reported_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_incidents_responder_id` FOREIGN KEY (`responder_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `incident_updates`
--
ALTER TABLE `incident_updates`
  ADD CONSTRAINT `fk_incident_updates_incident` FOREIGN KEY (`incident_id`) REFERENCES `incidents` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_incident_updates_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `fk_notifications_incident` FOREIGN KEY (`incident_id`) REFERENCES `incidents` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD CONSTRAINT `fk_system_settings_user` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
