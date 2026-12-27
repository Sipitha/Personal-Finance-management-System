-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 27, 2026 at 08:08 AM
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
-- Database: `pfms_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `budgets`
--

CREATE TABLE `budgets` (
  `budget_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `category_id` int(10) UNSIGNED NOT NULL,
  `budget_amount` decimal(12,2) NOT NULL,
  `budget_month` tinyint(3) UNSIGNED NOT NULL,
  `budget_year` smallint(5) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `budgets`
--

INSERT INTO `budgets` (`budget_id`, `user_id`, `category_id`, `budget_amount`, `budget_month`, `budget_year`, `created_at`) VALUES
(1, 1, 6, 20000.00, 12, 2026, '2026-12-27 06:16:53'),
(2, 1, 7, 10000.00, 12, 2026, '2026-12-27 06:17:42'),
(3, 1, 8, 15000.00, 12, 2026, '2026-12-27 06:17:55');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `category_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `category_name` varchar(100) NOT NULL,
  `category_type` enum('income','expense') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`category_id`, `user_id`, `category_name`, `category_type`, `created_at`) VALUES
(1, 1, 'Salary', 'income', '2026-12-25 15:34:42'),
(2, 1, 'Freelance', 'income', '2026-12-25 15:34:42'),
(3, 1, 'Business', 'income', '2026-12-25 15:34:42'),
(4, 1, 'Investments', 'income', '2026-12-25 15:34:42'),
(5, 1, 'Other Income', 'income', '2026-12-25 15:34:42'),
(6, 1, 'Food', 'expense', '2026-12-25 15:34:42'),
(7, 1, 'Transport', 'expense', '2026-12-25 15:34:42'),
(8, 1, 'Education', 'expense', '2026-12-25 15:34:42'),
(9, 1, 'Bills', 'expense', '2026-12-25 15:34:42'),
(10, 1, 'Shopping', 'expense', '2026-12-25 15:34:42'),
(11, 1, 'Healthcare', 'expense', '2026-12-25 15:34:42'),
(12, 1, 'Entertainment', 'expense', '2026-12-25 15:34:42'),
(13, 1, 'Other Expenses', 'expense', '2026-12-25 15:34:42'),
(14, 1, 'Part-time Salary', 'income', '2026-12-27 06:10:47');

-- --------------------------------------------------------

--
-- Table structure for table `savings_contributions`
--

CREATE TABLE `savings_contributions` (
  `contribution_id` int(10) UNSIGNED NOT NULL,
  `goal_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `contribution_date` date NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `savings_goals`
--

CREATE TABLE `savings_goals` (
  `goal_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `goal_name` varchar(150) NOT NULL,
  `target_amount` decimal(12,2) NOT NULL,
  `start_date` date NOT NULL,
  `target_date` date DEFAULT NULL,
  `goal_status` enum('active','completed','paused') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `transactions`
--

CREATE TABLE `transactions` (
  `transaction_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `category_id` int(10) UNSIGNED NOT NULL,
  `transaction_type` enum('income','expense') NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `transaction_date` date NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `transactions`
--

INSERT INTO `transactions` (`transaction_id`, `user_id`, `category_id`, `transaction_type`, `amount`, `description`, `transaction_date`, `created_at`) VALUES
(4, 1, 1, 'income', 55000.00, 'December salary', '2026-12-20', '2026-12-25 15:52:29'),
(6, 1, 6, 'expense', 12000.00, 'Grocery shopping', '2026-12-25', '2026-12-27 06:03:12'),
(8, 1, 7, 'expense', 4000.00, NULL, '2026-12-27', '2026-12-27 06:22:48'),
(9, 1, 8, 'expense', 5000.00, NULL, '2026-12-27', '2026-12-27 06:23:08');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(10) UNSIGNED NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `full_name`, `email`, `password`, `created_at`) VALUES
(1, 'Sipitha Test', 'sipitha.test@example.com', '$2y$10$mmK8KMfsuDcYmwVIQyDsG.dnFRpPjBV3N4dGB4aWFuumeiuJ/pe4K', '2026-12-25 15:34:42');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `budgets`
--
ALTER TABLE `budgets`
  ADD PRIMARY KEY (`budget_id`),
  ADD UNIQUE KEY `unique_monthly_budget` (`user_id`,`category_id`,`budget_month`,`budget_year`),
  ADD KEY `fk_budgets_category` (`category_id`,`user_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`category_id`),
  ADD UNIQUE KEY `unique_category` (`user_id`,`category_type`,`category_name`),
  ADD UNIQUE KEY `unique_category_owner` (`category_id`,`user_id`);

--
-- Indexes for table `savings_contributions`
--
ALTER TABLE `savings_contributions`
  ADD PRIMARY KEY (`contribution_id`),
  ADD KEY `idx_contribution_date` (`goal_id`,`contribution_date`),
  ADD KEY `fk_contributions_goal` (`goal_id`,`user_id`);

--
-- Indexes for table `savings_goals`
--
ALTER TABLE `savings_goals`
  ADD PRIMARY KEY (`goal_id`),
  ADD UNIQUE KEY `unique_goal_owner` (`goal_id`,`user_id`),
  ADD KEY `fk_savings_goals_user` (`user_id`);

--
-- Indexes for table `transactions`
--
ALTER TABLE `transactions`
  ADD PRIMARY KEY (`transaction_id`),
  ADD KEY `idx_transaction_date` (`user_id`,`transaction_date`),
  ADD KEY `idx_transaction_type` (`user_id`,`transaction_type`),
  ADD KEY `fk_transactions_category` (`category_id`,`user_id`);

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
-- AUTO_INCREMENT for table `budgets`
--
ALTER TABLE `budgets`
  MODIFY `budget_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `category_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `savings_contributions`
--
ALTER TABLE `savings_contributions`
  MODIFY `contribution_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `savings_goals`
--
ALTER TABLE `savings_goals`
  MODIFY `goal_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `transactions`
--
ALTER TABLE `transactions`
  MODIFY `transaction_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `budgets`
--
ALTER TABLE `budgets`
  ADD CONSTRAINT `fk_budgets_category` FOREIGN KEY (`category_id`,`user_id`) REFERENCES `categories` (`category_id`, `user_id`),
  ADD CONSTRAINT `fk_budgets_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `categories`
--
ALTER TABLE `categories`
  ADD CONSTRAINT `fk_categories_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `savings_contributions`
--
ALTER TABLE `savings_contributions`
  ADD CONSTRAINT `fk_contributions_goal` FOREIGN KEY (`goal_id`,`user_id`) REFERENCES `savings_goals` (`goal_id`, `user_id`) ON DELETE CASCADE;

--
-- Constraints for table `savings_goals`
--
ALTER TABLE `savings_goals`
  ADD CONSTRAINT `fk_savings_goals_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `transactions`
--
ALTER TABLE `transactions`
  ADD CONSTRAINT `fk_transactions_category` FOREIGN KEY (`category_id`,`user_id`) REFERENCES `categories` (`category_id`, `user_id`),
  ADD CONSTRAINT `fk_transactions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
