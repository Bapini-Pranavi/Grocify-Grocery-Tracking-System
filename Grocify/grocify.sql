-- Grocify Database Schema & Demo Seed
-- Compatible with MySQL 8+, MariaDB 10.4+, and TiDB Cloud Serverless.
-- Warning: Running this script recreates the tables and resets demo data.

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

-- Drop in reverse foreign-key order for clean re-imports
DROP TABLE IF EXISTS `grocery_logs`;
DROP TABLE IF EXISTS `groceries`;
DROP TABLE IF EXISTS `users`;

-- --------------------------------------------------------
-- Table structure for table `users`
-- --------------------------------------------------------

CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `password` text NOT NULL,
  `otp` varchar(6) DEFAULT NULL,
  `otp_expiry` datetime DEFAULT NULL,
  `is_verified` tinyint(1) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `phone` (`phone`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Fictional demo account
-- Login email:    demo@grocify.app
-- Login password: DemoUser@2026
INSERT INTO `users` (`id`, `name`, `email`, `phone`, `password`, `otp`, `otp_expiry`, `is_verified`, `created_at`) VALUES
(1, 'Demo User', 'demo@grocify.app', '5550100123', '$2y$10$id00yCoQ8ABN14ueVvjAk..ZR5u69qz8VaPothal9dl2kWxzD0m1W', NULL, NULL, 1, DATE_SUB(NOW(), INTERVAL 14 DAY));

-- --------------------------------------------------------
-- Table structure for table `groceries`
-- --------------------------------------------------------

CREATE TABLE `groceries` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `unit` varchar(20) NOT NULL,
  `current_quantity` float NOT NULL DEFAULT 0,
  `low_limit` float NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`, `name`),
  CONSTRAINT `groceries_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Preloaded demo groceries (Whole Milk, Eggs, and Olive Oil are below low_limit to trigger alerts)
INSERT INTO `groceries` (`id`, `user_id`, `name`, `unit`, `current_quantity`, `low_limit`, `created_at`) VALUES
(1, 1, 'Whole Milk', 'litre', 0.5, 1.5, DATE_SUB(NOW(), INTERVAL 9 DAY)),
(2, 1, 'Eggs', 'pieces', 3, 6, DATE_SUB(NOW(), INTERVAL 10 DAY)),
(3, 1, 'Olive Oil', 'litre', 0.25, 0.5, DATE_SUB(NOW(), INTERVAL 9 DAY)),
(4, 1, 'Tomatoes', 'kg', 2.5, 1, DATE_SUB(NOW(), INTERVAL 8 DAY)),
(5, 1, 'Basmati Rice', 'kg', 4.5, 1.5, DATE_SUB(NOW(), INTERVAL 10 DAY)),
(6, 1, 'Greek Yogurt', 'kg', 1.2, 0.5, DATE_SUB(NOW(), INTERVAL 7 DAY)),
(7, 1, 'Apples', 'pieces', 8, 3, DATE_SUB(NOW(), INTERVAL 8 DAY)),
(8, 1, 'Rolled Oats', 'kg', 1.5, 0.5, DATE_SUB(NOW(), INTERVAL 6 DAY)),
(9, 1, 'Chicken Breast', 'kg', 1.75, 0.75, DATE_SUB(NOW(), INTERVAL 5 DAY));

-- --------------------------------------------------------
-- Table structure for table `grocery_logs`
-- --------------------------------------------------------

CREATE TABLE `grocery_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `grocery_id` int(11) NOT NULL,
  `action` enum('edit','usage','delete') NOT NULL,
  `previous_quantity` float DEFAULT NULL,
  `new_quantity` float DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `log_time` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 10 days of relative purchase and usage logs so reports and Chart.js populate immediately
INSERT INTO `grocery_logs` (`user_id`, `grocery_id`, `action`, `previous_quantity`, `new_quantity`, `remarks`, `log_time`) VALUES
(1, 2, 'edit', 0, 12, 'Bought 12 pieces (initial)', DATE_SUB(NOW(), INTERVAL 10 DAY)),
(1, 5, 'edit', 0, 5, 'Bought 5 kg (initial)', DATE_SUB(NOW(), INTERVAL 10 DAY)),
(1, 1, 'edit', 0, 2, 'Bought 2 litre (initial)', DATE_SUB(NOW(), INTERVAL 9 DAY)),
(1, 3, 'edit', 0, 1, 'Bought 1 litre (initial)', DATE_SUB(NOW(), INTERVAL 9 DAY)),
(1, 4, 'edit', 0, 3, 'Bought 3 kg (initial)', DATE_SUB(NOW(), INTERVAL 8 DAY)),
(1, 7, 'edit', 0, 10, 'Bought 10 pieces (initial)', DATE_SUB(NOW(), INTERVAL 8 DAY)),
(1, 2, 'usage', 12, 8, 'Used 4 pieces', DATE_SUB(NOW(), INTERVAL 7 DAY)),
(1, 6, 'edit', 0, 2, 'Bought 2 kg (initial)', DATE_SUB(NOW(), INTERVAL 7 DAY)),
(1, 1, 'usage', 2, 1.25, 'Used 0.75 litre', DATE_SUB(NOW(), INTERVAL 6 DAY)),
(1, 8, 'edit', 0, 2, 'Bought 2 kg (initial)', DATE_SUB(NOW(), INTERVAL 6 DAY)),
(1, 3, 'usage', 1, 0.6, 'Used 0.4 litre', DATE_SUB(NOW(), INTERVAL 5 DAY)),
(1, 4, 'usage', 3, 1.5, 'Used 1.5 kg', DATE_SUB(NOW(), INTERVAL 5 DAY)),
(1, 7, 'usage', 10, 6, 'Used 4 pieces', DATE_SUB(NOW(), INTERVAL 5 DAY)),
(1, 9, 'edit', 0, 2.5, 'Bought 2.5 kg (initial)', DATE_SUB(NOW(), INTERVAL 5 DAY)),
(1, 2, 'usage', 8, 5, 'Used 3 pieces', DATE_SUB(NOW(), INTERVAL 4 DAY)),
(1, 5, 'usage', 5, 4.5, 'Used 0.5 kg', DATE_SUB(NOW(), INTERVAL 4 DAY)),
(1, 1, 'edit', 1.25, 2, 'Bought 0.75 litre', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(1, 6, 'usage', 2, 1.2, 'Used 0.8 kg', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(1, 3, 'usage', 0.6, 0.25, 'Used 0.35 litre', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(1, 4, 'edit', 1.5, 3, 'Bought 1.5 kg', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(1, 7, 'edit', 6, 10, 'Bought 4 pieces', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(1, 8, 'usage', 2, 1.5, 'Used 0.5 kg', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(1, 9, 'usage', 2.5, 1.75, 'Used 0.75 kg', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(1, 1, 'usage', 2, 0.5, 'Used 1.5 litre', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(1, 2, 'usage', 5, 3, 'Used 2 pieces', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(1, 4, 'usage', 3, 2.5, 'Used 0.5 kg', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(1, 7, 'usage', 10, 8, 'Used 2 pieces', DATE_SUB(NOW(), INTERVAL 1 DAY));

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
