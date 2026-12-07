-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 07, 2026 at 10:22 AM
-- Server version: 10.11.16-MariaDB
-- PHP Version: 8.3.36

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `campusfix_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `category_id` int(11) NOT NULL,
  `name` varchar(80) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`category_id`, `name`, `is_active`) VALUES
(1, 'Plumbing & Water', 1),
(2, 'Electrical & Lighting', 1),
(3, 'Furniture & Doors', 1),
(4, 'HVAC & Fans', 1),
(5, 'Washrooms & Sanitation', 1);

-- --------------------------------------------------------

--
-- Table structure for table `locations`
--

CREATE TABLE `locations` (
  `location_id` int(11) NOT NULL,
  `building` varchar(100) NOT NULL,
  `room` varchar(50) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `locations`
--

INSERT INTO `locations` (`location_id`, `building`, `room`, `is_active`) VALUES
(1, 'Kilele Tuition Block', 'Room 104', 1),
(2, 'Kilele Tuition Block', 'Computer Lab 2', 1),
(3, 'Hostel Block C', 'Room 212', 1),
(4, 'Main Library', 'Ground Floor', 1),
(5, 'Administration Block', 'Washroom 1', 1);

-- --------------------------------------------------------

--
-- Table structure for table `requests`
--

CREATE TABLE `requests` (
  `request_id` int(11) NOT NULL,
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
  `closed_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `requests`
--

INSERT INTO `requests` (`request_id`, `reporter_id`, `technician_id`, `category_id`, `location_id`, `title`, `description`, `priority`, `status`, `target_date`, `created_at`, `updated_at`, `resolved_at`, `closed_at`) VALUES
(1, 4, 2, 1, 3, 'Leaking sink tap in Hostel C', 'Water drips continuously from the cold tap even when tightly closed.', 'Medium', 'Assigned', '2026-12-09', '2026-12-07 07:47:12', '2026-12-07 07:47:12', NULL, NULL),
(2, 4, NULL, 2, 1, 'Flickering fluorescent tubes in Kilele 104', 'Two overhead lights near the whiteboard flicker during evening lectures.', 'High', 'Submitted', NULL, '2026-12-07 07:47:12', '2026-12-07 07:47:12', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `request_events`
--

CREATE TABLE `request_events` (
  `event_id` int(11) NOT NULL,
  `request_id` int(11) NOT NULL,
  `actor_id` int(11) NOT NULL,
  `event_type` varchar(30) NOT NULL,
  `old_value` varchar(100) DEFAULT NULL,
  `new_value` varchar(100) DEFAULT NULL,
  `note` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `request_events`
--

INSERT INTO `request_events` (`event_id`, `request_id`, `actor_id`, `event_type`, `old_value`, `new_value`, `note`, `created_at`) VALUES
(1, 1, 4, 'Submitted', NULL, 'Submitted', 'Initial fault report submitted.', '2026-12-07 07:47:12'),
(2, 1, 1, 'Assigned', 'Submitted', 'Assigned', 'Assigned to James Mwangi with Medium priority.', '2026-12-07 07:47:12'),
(3, 2, 4, 'Submitted', NULL, 'Submitted', 'Initial fault report submitted.', '2026-12-07 07:47:12');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(190) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('reporter','technician','coordinator') NOT NULL DEFAULT 'reporter',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `name`, `email`, `password_hash`, `role`, `is_active`, `created_at`) VALUES
(1, 'David Coordinator', 'coordinator@kyu.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'coordinator', 1, '2026-12-07 07:47:12'),
(2, 'James Mwangi', 'tech.mwangi@kyu.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'technician', 1, '2026-12-07 07:47:12'),
(3, 'Grace Wambui', 'tech.wambui@kyu.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'technician', 1, '2026-12-07 07:47:12'),
(4, 'Cynthia Gitau', 'cynthia.student@kyu.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'reporter', 1, '2026-12-07 07:47:12'),
(5, 'Rushi Cynthia', 'rushi.student@kyu.ac.ke', '$2y$10$hGkCZZZ.WxJA5iNwW/pI0eDfdM7e5yJp5VAzn26B8aV9E4DjJ4nye', 'reporter', 1, '2026-12-07 08:30:06'),
(6, 'AMOS MAINA', 'amos.student@kyu.ac.ke', '$2y$10$CucGbeqz4I5/I5QvV5a29.yX2tHGr1XIJL3C6udc586V4gIhQXWza', 'reporter', 1, '2026-12-07 08:47:39');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`category_id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `locations`
--
ALTER TABLE `locations`
  ADD PRIMARY KEY (`location_id`),
  ADD UNIQUE KEY `uq_building_room` (`building`,`room`);

--
-- Indexes for table `requests`
--
ALTER TABLE `requests`
  ADD PRIMARY KEY (`request_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_created` (`created_at`),
  ADD KEY `fk_req_reporter` (`reporter_id`),
  ADD KEY `fk_req_tech` (`technician_id`),
  ADD KEY `fk_req_cat` (`category_id`),
  ADD KEY `fk_req_loc` (`location_id`);

--
-- Indexes for table `request_events`
--
ALTER TABLE `request_events`
  ADD PRIMARY KEY (`event_id`),
  ADD KEY `fk_evt_req` (`request_id`),
  ADD KEY `fk_evt_actor` (`actor_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `category_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `locations`
--
ALTER TABLE `locations`
  MODIFY `location_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `requests`
--
ALTER TABLE `requests`
  MODIFY `request_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `request_events`
--
ALTER TABLE `request_events`
  MODIFY `event_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `requests`
--
ALTER TABLE `requests`
  ADD CONSTRAINT `fk_req_cat` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`),
  ADD CONSTRAINT `fk_req_loc` FOREIGN KEY (`location_id`) REFERENCES `locations` (`location_id`),
  ADD CONSTRAINT `fk_req_reporter` FOREIGN KEY (`reporter_id`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `fk_req_tech` FOREIGN KEY (`technician_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `request_events`
--
ALTER TABLE `request_events`
  ADD CONSTRAINT `fk_evt_actor` FOREIGN KEY (`actor_id`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `fk_evt_req` FOREIGN KEY (`request_id`) REFERENCES `requests` (`request_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
