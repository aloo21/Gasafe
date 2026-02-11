CREATE TABLE `roles` (
  `role_id` int(11) NOT NULL AUTO_INCREMENT,
  `role_name` varchar(50) NOT NULL,
  `description` text,
  PRIMARY KEY (`role_id`),
  UNIQUE KEY `role_name` (`role_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `roles` (`role_id`, `role_name`, `description`) VALUES
(1, 'Administrator', 'Full access to all system features.'),
(2, 'User', 'Standard user with access to their own devices and data.');

CREATE TABLE IF NOT EXISTS `users` (
  `user_id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role_id` int(11) NOT NULL DEFAULT 2,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `email` (`email`),
  KEY `role_id` (`role_id`),
  CONSTRAINT `users_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`role_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `devices` (
  `device_id` int(11) NOT NULL AUTO_INCREMENT,
  `device_uid` varchar(100) NOT NULL,
  `device_name` varchar(100) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `location` varchar(255) DEFAULT NULL,
  `status` enum('online','offline','alert','unclaimed') NOT NULL DEFAULT 'unclaimed',
  `last_seen` datetime DEFAULT NULL,
  `claimed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`device_id`),
  UNIQUE KEY `device_uid` (`device_uid`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `devices_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `sensor_data` (
  `data_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `device_id` int(11) NOT NULL,
  `lpg_concentration` float DEFAULT NULL,
  `voc_concentration` float DEFAULT NULL,
  `temperature` float DEFAULT NULL,
  `humidity` float DEFAULT NULL,
  `reading_time` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`data_id`),
  KEY `device_id` (`device_id`),
  CONSTRAINT `sensor_data_ibfk_1` FOREIGN KEY (`device_id`) REFERENCES `devices` (`device_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `alerts` (
  `alert_id` int(11) NOT NULL AUTO_INCREMENT,
  `device_id` int(11) NOT NULL,
  `alert_type` enum('leak_detected','high_temp','device_offline') NOT NULL,
  `message` text,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`alert_id`),
  KEY `device_id` (`device_id`),
  CONSTRAINT `alerts_ibfk_1` FOREIGN KEY (`device_id`) REFERENCES `devices` (`device_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `login_attempts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(255) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `success` tinyint(1) NOT NULL,
  `timestamp` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert sample admin user
INSERT INTO `users` (`name`, `email`, `password_hash`, `role_id`) VALUES
('Admin User', 'admin@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1);

INSERT INTO `devices` (`device_uid`, `device_name`, `user_id`, `location`, `status`) VALUES
('GS-001-ABC', NULL, NULL, NULL, 'unclaimed'),
('GS-002-DEF', NULL, NULL, NULL, 'unclaimed'),
('GS-003-GHI', NULL, NULL, NULL, 'unclaimed'),
('GS-004-JKL', NULL, NULL, NULL, 'unclaimed'),
('GS-005-MNO', NULL, NULL, NULL, 'unclaimed'),
('GS-006-PQR', NULL, NULL, NULL, 'unclaimed'),
('GS-007-STU', NULL, NULL, NULL, 'unclaimed'),
('GS-008-VWX', NULL, NULL, NULL, 'unclaimed'),
('GS-009-YZA', NULL, NULL, NULL, 'unclaimed'),
('GS-010-BCD', NULL, NULL, NULL, 'unclaimed'),
('GS-011-EFG', NULL, NULL, NULL, 'unclaimed'),
('GS-012-HIJ', NULL, NULL, NULL, 'unclaimed'),
('GS-013-KLM', NULL, NULL, NULL, 'unclaimed'),
('GS-014-NOP', NULL, NULL, NULL, 'unclaimed'),
('GS-015-QRS', NULL, NULL, NULL, 'unclaimed'),
('GS-016-TUV', NULL, NULL, NULL, 'unclaimed'),
('GS-017-WXY', NULL, NULL, NULL, 'unclaimed'),
('GS-018-ZAB', NULL, NULL, NULL, 'unclaimed'),
('GS-019-CDE', NULL, NULL, NULL, 'unclaimed'),
('GS-020-FGH', NULL, NULL, NULL, 'unclaimed'),
('GS-021-IJK', NULL, NULL, NULL, 'unclaimed'),
('GS-022-LMN', NULL, NULL, NULL, 'unclaimed'),
('GS-023-OPQ', NULL, NULL, NULL, 'unclaimed'),
('GS-024-RST', NULL, NULL, NULL, 'unclaimed'),
('GS-025-UVW', NULL, NULL, NULL, 'unclaimed'),
('GS-026-XYZ', NULL, NULL, NULL, 'unclaimed'),
('GS-027-123', NULL, NULL, NULL, 'unclaimed'),
('GS-028-456', NULL, NULL, NULL, 'unclaimed'),
('GS-029-789', NULL, NULL, NULL, 'unclaimed'),
('GS-030-000', NULL, NULL, NULL, 'unclaimed'),
('GS-031-111', NULL, NULL, NULL, 'unclaimed'),
('GS-032-222', NULL, NULL, NULL, 'unclaimed'),
('GS-033-333', NULL, NULL, NULL, 'unclaimed'),
('GS-034-444', NULL, NULL, NULL, 'unclaimed'),
('GS-035-555', NULL, NULL, NULL, 'unclaimed'),
('GS-036-666', NULL, NULL, NULL, 'unclaimed'),
('GS-037-777', NULL, NULL, NULL, 'unclaimed'),
('GS-038-888', NULL, NULL, NULL, 'unclaimed'),
('GS-039-999', NULL, NULL, NULL, 'unclaimed'),
('GS-040-AAA', NULL, NULL, NULL, 'unclaimed'),
('GS-041-BBB', NULL, NULL, NULL, 'unclaimed'),
('GS-042-CCC', NULL, NULL, NULL, 'unclaimed'),
('GS-043-DDD', NULL, NULL, NULL, 'unclaimed'),
('GS-044-EEE', NULL, NULL, NULL, 'unclaimed'),
('GS-045-FFF', NULL, NULL, NULL, 'unclaimed'),
('GS-046-GGG', NULL, NULL, NULL, 'unclaimed'),
('GS-047-HHH', NULL, NULL, NULL, 'unclaimed'),
('GS-048-III', NULL, NULL, NULL, 'unclaimed'),
('GS-049-JJJ', NULL, NULL, NULL, 'unclaimed'),
('GS-050-KKK', NULL, NULL, NULL, 'unclaimed');
