CREATE DATABASE IF NOT EXISTS `expense_tracker` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `expense_tracker`;

-- Table structure for table `users`
CREATE TABLE IF NOT EXISTS `users` (
  `user_id` INT AUTO_INCREMENT PRIMARY KEY,
  `fullname` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role` VARCHAR(20) DEFAULT 'user',
  `profile_pic` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table structure for table `categories`
CREATE TABLE IF NOT EXISTS `categories` (
  `category_id` INT AUTO_INCREMENT PRIMARY KEY,
  `category_name` VARCHAR(100) NOT NULL,
  `user_id` INT DEFAULT NULL,
  FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table structure for table `income`
CREATE TABLE IF NOT EXISTS `income` (
  `income_id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `source` VARCHAR(100) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `income_date` DATE NOT NULL,
  FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table structure for table `expense`
CREATE TABLE IF NOT EXISTS `expense` (
  `expense_id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `category_id` INT NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `payment_method` VARCHAR(50) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `expense_date` DATE NOT NULL,
  FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table structure for table `budget`
CREATE TABLE IF NOT EXISTS `budget` (
  `budget_id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `month` VARCHAR(20) NOT NULL,
  `budget_amount` DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  UNIQUE KEY `user_month` (`user_id`, `month`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert default categories (only global categories where user_id is NULL)
INSERT INTO `categories` (`category_name`, `user_id`) VALUES
('Food', NULL),
('Transport', NULL),
('Shopping', NULL),
('Rent', NULL),
('Bills', NULL),
('Healthcare', NULL),
('Entertainment', NULL),
('Education', NULL),
('Salary', NULL),
('Business', NULL),
('Investment', NULL),
('Others', NULL)
ON DUPLICATE KEY UPDATE `category_name`=`category_name`;

-- Insert a default admin and a default demo user
-- Passwords are hashed with bcrypt (cost = 10)
-- 'admin123' -> '$2y$10$uj0srQXygFeieeFLvnQDgusyLy2M7.DbSx/4AXgo5TQ/AJMQm7cs.'
-- 'user123'  -> '$2y$10$HqLpJ6VtEogJMy7JSdlwM.CyUzGmDYeuqdZ47S7okJ.pgcix8b/jK'
INSERT INTO `users` (`fullname`, `email`, `password`, `role`, `profile_pic`) VALUES
('Administrator', 'admin@expensetracker.com', '$2y$10$uj0srQXygFeieeFLvnQDgusyLy2M7.DbSx/4AXgo5TQ/AJMQm7cs.', 'admin', NULL),
('John Doe Demo', 'demo@expensetracker.com', '$2y$10$HqLpJ6VtEogJMy7JSdlwM.CyUzGmDYeuqdZ47S7okJ.pgcix8b/jK', 'user', NULL)
ON DUPLICATE KEY UPDATE `email`=`email`;
