-- phpMyAdmin SQL Dump
-- Database: `campusfix_db`

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

-- --------------------------------------------------------
-- Table structure for table `categories`
-- --------------------------------------------------------

CREATE TABLE `categories` (
  `category_id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(80) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`category_id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `categories` (`category_id`, `name`, `is_active`) VALUES
(1, 'Plumbing & Water', 1),
(2, 'Electrical & Lighting', 1),
(3, 'Furniture & Doors', 1),
(4, 'HVAC & Fans', 1),
(5, 'Washrooms & Sanitation', 1),
(6, 'ICT & Network', 1);

-- --------------------------------------------------------
-- Table structure for table `locations`
-- --------------------------------------------------------

CREATE TABLE `locations` (
  `location_id` int(11) NOT NULL AUTO_INCREMENT,
  `building` varchar(100) NOT NULL,
  `room` varchar(50) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`location_id`),
  UNIQUE KEY `uq_building_room` (`building`,`room`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `locations` (`location_id`, `building`, `room`, `is_active`) VALUES
(1, 'Kilele Tuition Block', 'Room 104', 1),
(2, 'Kilele Tuition Block', 'Computer Lab 2', 1),
(3, 'Hostel Block C', 'Room 212', 1),
(4, 'Main Library', 'Ground Floor', 1),
(5, 'Administration Block', 'Washroom 1', 1);

-- --------------------------------------------------------
-- Table structure for table `users`
-- --------------------------------------------------------

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(190) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('reporter','technician','coordinator') NOT NULL DEFAULT 'reporter',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` (`user_id`, `name`, `email`, `password_hash`, `role`, `is_active`, `created_at`) VALUES
(1, 'David Coordinator', 'coordinator@kyu.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'coordinator', 1, '2026-12-07 07:47:12'),
(2, 'James Mwangi', 'tech.mwangi@kyu.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'technician', 1, '2026-12-07 07:47:12'),
(3, 'Grace Wambui', 'tech.wambui@kyu.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'technician', 1, '2026-12-07 07:47:12'),
(4, 'Cynthia Gitau', 'cynthia.students@kyu.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'reporter', 1, '2026-12-07 07:47:12');

-- --------------------------------------------------------
-- Table structure for table `requests`
-- --------------------------------------------------------

CREATE TABLE `requests` (
  `request_id` int(11) NOT NULL AUTO_INCREMENT,
  `reporter_id` int(11) NOT NULL,
  `technician_id` int(11) DEFAULT NULL,
  `category_id` int(11) NOT NULL,
  `location_id` int(11) NOT NULL,
  `title` varchar(150) NOT NULL,
  `description` text NOT NULL,
  `priority` enum('Low','Medium','High') NOT NULL DEFAULT 'Medium',
  `status` enum('Submitted','Assigned','In progress','Resolved','Closed') NOT NULL DEFAULT 'Submitted',
  `target_date` date DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `resolved_at` datetime DEFAULT NULL,
  `closed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`request_id`),
  KEY `idx_status` (`status`),
  KEY `idx_created` (`created_at`),
  KEY `fk_req_reporter` (`reporter_id`),
  KEY `fk_req_tech` (`technician_id`),
  KEY `fk_req_cat` (`category_id`),
  KEY `fk_req_loc` (`location_id`),
  CONSTRAINT `fk_req_cat` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`),
  CONSTRAINT `fk_req_loc` FOREIGN KEY (`location_id`) REFERENCES `locations` (`location_id`),
  CONSTRAINT `fk_req_reporter` FOREIGN KEY (`reporter_id`) REFERENCES `users` (`user_id`),
  CONSTRAINT `fk_req_tech` FOREIGN KEY (`technician_id`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `requests` (`request_id`, `reporter_id`, `technician_id`, `category_id`, `location_id`, `title`, `description`, `priority`, `status`, `target_date`, `created_at`, `updated_at`, `resolved_at`, `closed_at`) VALUES
(1, 4, 2, 1, 3, 'Leaking sink tap in Hostel C', 'Water drips continuously from the cold tap even when tightly closed.', 'Medium', 'Assigned', '2026-12-09', '2026-12-07 07:47:12', '2026-12-07 07:47:12', NULL, NULL),
(2, 4, NULL, 2, 1, 'Flickering fluorescent tubes in Kilele 104', 'Two overhead lights near the whiteboard flicker during evening lectures.', 'High', 'Submitted', NULL, '2026-12-07 07:47:12', '2026-12-07 07:47:12', NULL, NULL),
(3, 4, 3, 6, 2, 'No internet access on Lab 2 workstation 14', 'Ethernet port has no link light during practicals.', 'High', 'In progress', '2026-12-08', '2026-12-07 09:15:00', '2026-12-07 09:30:00', NULL, NULL);

-- --------------------------------------------------------
-- Table structure for table `request_events`
-- --------------------------------------------------------

CREATE TABLE `request_events` (
  `event_id` int(11) NOT NULL AUTO_INCREMENT,
  `request_id` int(11) NOT NULL,
  `actor_id` int(11) NOT NULL,
  `event_type` varchar(30) NOT NULL,
  `old_value` varchar(100) DEFAULT NULL,
  `new_value` varchar(100) DEFAULT NULL,
  `note` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`event_id`),
  KEY `fk_evt_req` (`request_id`),
  KEY `fk_evt_actor` (`actor_id`),
  CONSTRAINT `fk_evt_actor` FOREIGN KEY (`actor_id`) REFERENCES `users` (`user_id`),
  CONSTRAINT `fk_evt_req` FOREIGN KEY (`request_id`) REFERENCES `requests` (`request_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `request_events` (`event_id`, `request_id`, `actor_id`, `event_type`, `old_value`, `new_value`, `note`, `created_at`) VALUES
(1, 1, 4, 'Submitted', NULL, 'Submitted', 'Initial fault report submitted.', '2026-12-07 07:47:12'),
(2, 1, 1, 'Assigned', 'Submitted', 'Assigned', 'Assigned to James Mwangi with Medium priority.', '2026-12-07 07:47:12'),
(3, 2, 4, 'Submitted', NULL, 'Submitted', 'Initial fault report submitted.', '2026-12-07 07:47:12'),
(4, 3, 4, 'Submitted', NULL, 'Submitted', 'Initial fault report submitted.', '2026-12-07 09:15:00'),
(5, 3, 1, 'Assigned', 'Submitted', 'Assigned', 'Assigned to Grace Wambui.', '2026-12-07 09:20:00'),
(6, 3, 3, 'Status Change', 'Assigned', 'In progress', 'Inspecting wall jack and patch panel.', '2026-12-07 09:30:00');

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;