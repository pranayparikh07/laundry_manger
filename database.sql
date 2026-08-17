-- Database creation and setup script
CREATE DATABASE IF NOT EXISTS `laundry_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `laundry_db`;

-- 1. Settings table for dynamic shop configurations
CREATE TABLE IF NOT EXISTS `settings` (
  `settings_key` VARCHAR(100) PRIMARY KEY,
  `settings_value` TEXT NOT NULL
) ENGINE=InnoDB;

-- Insert initial shop settings (can be modified by Super Admin)
INSERT INTO `settings` (`settings_key`, `settings_value`) VALUES
('shop_name', 'Laundrify'),
('entity_name', 'M/s Anish Enterprise'),
('address', 'Shop 6, Dev Prayag, Koteshwar Bhat Rd, opposite Dev Pride, Motera, Ahmedabad, Gujarat - 380005'),
('phone', '8080809334'),
('gstin', '24FLCPS3403R1ZP')
ON DUPLICATE KEY UPDATE `settings_value` = VALUES(`settings_value`);

-- 2. Users table (simplified login system)
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('super_admin', 'staff') NOT NULL DEFAULT 'staff',
  `name` VARCHAR(100) NOT NULL,
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Insert default admin and staff
-- Passwords: admin123 and staff123 (hashed with bcrypt)
INSERT INTO `users` (`id`, `username`, `email`, `password`, `role`, `name`, `status`) VALUES
(1, 'admin', 'admin@quickdryclean.com', '$2y$10$YYYO40WcbzFcqnGl.p/FlexWSxkOYoQ7uOgAOlhB/xA9vEpM/9Od2', 'super_admin', 'System Administrator', 'active'),
(2, 'staff', 'staff@quickdryclean.com', '$2y$10$TXWd2sxiTUECnGMq0g5HGeOjCL4UgJaKyAbH/LeAWVXeS.pjptFXi', 'staff', 'Vishwajeet Operator', 'active')
ON DUPLICATE KEY UPDATE `password` = VALUES(`password`);

-- 3. Customers table
CREATE TABLE IF NOT EXISTS `customers` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `address` TEXT DEFAULT NULL,
  `mobile` VARCHAR(15) NOT NULL UNIQUE,
  `email` VARCHAR(100) DEFAULT NULL,
  `rating` DECIMAL(3,2) DEFAULT 5.00,
  `loyalty_points` INT DEFAULT 0,
  `available_credits` DECIMAL(10,2) DEFAULT 0.00,
  `outstanding_amount` DECIMAL(10,2) DEFAULT 0.00,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Insert sample customer (from PDF Page 4)
INSERT INTO `customers` (`id`, `name`, `address`, `mobile`, `email`, `rating`, `loyalty_points`, `available_credits`, `outstanding_amount`) VALUES
(1, 'Vishwajeet Vala', 'Sabarmati Ahmedabad Gujarat', '7624070611', '7624070611@gmail.com', 4.5, 120, 0.00, 230.00)
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- 4. Categories table
CREATE TABLE IF NOT EXISTS `categories` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

INSERT INTO `categories` (`id`, `name`) VALUES
(1, 'Men'),
(2, 'Women'),
(3, 'Kids'),
(4, 'Household'),
(5, 'Shoes'),
(6, 'Others'),
(7, 'Weight Based')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- 5. Services table
CREATE TABLE IF NOT EXISTS `services` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(50) NOT NULL UNIQUE,
  `rate_type` ENUM('piece', 'weight') NOT NULL DEFAULT 'piece'
) ENGINE=InnoDB;

INSERT INTO `services` (`id`, `name`, `rate_type`) VALUES
(1, 'Dry Clean', 'piece'),
(2, 'Steam Iron', 'piece'),
(3, 'Reprocess Cleaning', 'piece'),
(4, 'Shoe Cleaning', 'piece'),
(5, 'Starching Dc', 'piece'),
(6, 'Wash and Steam Iron', 'weight'),
(7, 'Wash and Fold', 'weight'),
(8, 'Premium Laundry', 'weight'),
(9, 'Woolen Laundry', 'weight'),
(10, 'Laundry for Whites', 'weight')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- 6. Garments table
CREATE TABLE IF NOT EXISTS `garments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `category_id` INT NOT NULL,
  `image_path` VARCHAR(255) DEFAULT NULL,
  FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Insert common garments with images (Men)
INSERT INTO `garments` (`id`, `name`, `category_id`, `image_path`) VALUES
-- Men items
(1, 'Pant', 1, 'assets/garments/pant.svg'),
(2, 'T-Shirt', 1, 'assets/garments/tshirt.svg'),
(3, 'Jeans', 1, 'assets/garments/jeans.svg'),
(4, 'Shirt', 1, 'assets/garments/shirt.svg'),
(5, 'Sweat Pants', 1, 'assets/garments/sweatpants.svg'),
(6, 'Pyjama', 1, 'assets/garments/pyjama.svg'),
(7, 'Safari Suit Coat', 1, 'assets/garments/suit.svg'),
(8, 'Safari Suit Pant', 1, 'assets/garments/pant.svg'),
(9, 'Shirt Silk', 1, 'assets/garments/shirt.svg'),
(10, 'Shirt Woolen', 1, 'assets/garments/sweater.svg'),
(11, 'Dhoti', 1, 'assets/garments/dhoti.svg'),
(12, 'Under Wear', 1, 'assets/garments/underwear.svg'),
-- Women items
(13, 'Saree', 2, 'assets/garments/saree.svg'),
(14, 'Lehenga', 2, 'assets/garments/lehenga.svg'),
(15, 'Kurti', 2, 'assets/garments/kurti.svg'),
(16, 'Dupatta', 2, 'assets/garments/dupatta.svg'),
-- Kids
(17, 'Kids Frock', 3, 'assets/garments/frock.svg'),
(18, 'Kids Shorts', 3, 'assets/garments/shorts.svg'),
-- Household
(19, 'Pillow Covers', 4, 'assets/garments/pillow.svg'),
(20, 'Bedsheet Double', 4, 'assets/garments/bedsheet.svg'),
(21, 'Curtain', 4, 'assets/garments/curtain.svg'),
-- Shoes
(22, 'Leather Shoes', 5, 'assets/garments/shoes.svg'),
(23, 'Sneakers', 5, 'assets/garments/sneakers.svg')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- 7. Garment pricing table
CREATE TABLE IF NOT EXISTS `garment_pricing` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `garment_id` INT NOT NULL,
  `service_id` INT NOT NULL,
  `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  UNIQUE KEY `garment_service` (`garment_id`, `service_id`),
  FOREIGN KEY (`garment_id`) REFERENCES `garments`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`service_id`) REFERENCES `services`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Pricing setup mimicking PDF screenshots
INSERT INTO `garment_pricing` (`garment_id`, `service_id`, `price`) VALUES
-- Men items prices
(1, 1, 105.00), -- Pant Dry Clean
(1, 2, 45.00),  -- Pant Steam Iron
(2, 1, 105.00), -- T-Shirt Dry Clean
(3, 1, 105.00), -- Jeans Dry Clean
(4, 1, 105.00), -- Shirt Dry Clean
(4, 2, 45.00),  -- Shirt Steam Iron
(5, 1, 140.00), -- Sweat Pants Dry Clean
(6, 1, 105.00), -- Pyjama Dry Clean
(7, 1, 295.00), -- Safari Suit Coat Dry Clean
(8, 1, 105.00), -- Safari Suit Pant Dry Clean
(9, 1, 150.00), -- Shirt Silk Dry Clean
(10, 1, 150.00),-- Shirt Woolen Dry Clean
(11, 1, 105.00),-- Dhoti Dry Clean
(12, 1, 55.00), -- Underwear Dry Clean
-- Household
(19, 1, 55.00), -- Pillow Covers Dry Clean
(20, 1, 180.00),-- Bedsheet Double Dry Clean
(21, 1, 220.00)
ON DUPLICATE KEY UPDATE `price` = VALUES(`price`);

-- 8. Top ups table
CREATE TABLE IF NOT EXISTS `top_ups` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active'
) ENGINE=InnoDB;

INSERT INTO `top_ups` (`id`, `name`, `price`, `status`) VALUES
(1, 'Delivery Charges', 50.00, 'active'),
(2, 'Fold Packing', 0.00, 'active'),
(3, 'Hanger Packing', 20.00, 'active'),
(4, 'Spot Cleaning', 20.00, 'active'),
(5, 'Starching With L...', 20.00, 'active'),
(6, 'Express Delivery', 0.00, 'active'),
(7, 'Pickup & Deliver', 50.00, 'active'),
(8, 'Premium Packaging', 20.00, 'active')
ON DUPLICATE KEY UPDATE `price` = VALUES(`price`);

-- 9. Expenses table (New Feature)
CREATE TABLE IF NOT EXISTS `expenses` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(150) NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `category` ENUM('Utility Bills', 'Rent', 'Detergents/Chemicals', 'Salaries', 'Others') NOT NULL DEFAULT 'Others',
  `expense_date` DATE NOT NULL,
  `notes` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Insert sample expense entries
INSERT INTO `expenses` (`title`, `amount`, `category`, `expense_date`, `notes`) VALUES
('Store Detergent Supply', 450.00, 'Detergents/Chemicals', CURDATE(), 'Bulk purchase laundry detergent'),
('Shop Monthly Electricity', 2800.00, 'Utility Bills', CURDATE(), 'Branch electricity bill payment');

-- 10. Orders table
CREATE TABLE IF NOT EXISTS `orders` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_number` VARCHAR(50) NOT NULL UNIQUE,
  `customer_id` INT NOT NULL,
  `user_id` INT NOT NULL,
  `order_type` ENUM('piece', 'weight') NOT NULL DEFAULT 'piece',
  `order_date` DATE NOT NULL,
  `due_date` DATETIME NOT NULL,
  `status` ENUM('Pending', 'Processing', 'Ready', 'Completed', 'Cancelled') NOT NULL DEFAULT 'Pending',
  `subtotal` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `tax_rate` DECIMAL(5,2) DEFAULT 18.00,
  `tax_amount` DECIMAL(10,2) DEFAULT 0.00,
  `discount_type` ENUM('flat', 'percentage') DEFAULT 'flat',
  `discount_value` DECIMAL(10,2) DEFAULT 0.00,
  `discount_amount` DECIMAL(10,2) DEFAULT 0.00,
  `grand_total` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `advance_paid` DECIMAL(10,2) DEFAULT 0.00,
  `balance_due` DECIMAL(10,2) DEFAULT 0.00,
  `notes` TEXT DEFAULT NULL,
  `home_delivery` TINYINT(1) DEFAULT 0,
  `send_sms` TINYINT(1) DEFAULT 0,
  `send_email` TINYINT(1) DEFAULT 0,
  `print_tags` TINYINT(1) DEFAULT 0,
  `express_service` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`customer_id`) REFERENCES `customers`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 11. Order items table
CREATE TABLE IF NOT EXISTS `order_items` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_id` INT NOT NULL,
  `garment_id` INT DEFAULT NULL,
  `service_id` INT NOT NULL,
  `quantity` INT DEFAULT 1,
  `rate` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  -- For weight-based
  `weight` DECIMAL(6,2) DEFAULT NULL,
  `number_of_garments` INT DEFAULT NULL,
  -- Garment details
  `brand` VARCHAR(100) DEFAULT NULL,
  `color` VARCHAR(50) DEFAULT NULL,
  `defect_description` VARCHAR(255) DEFAULT NULL,
  FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`garment_id`) REFERENCES `garments`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`service_id`) REFERENCES `services`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 12. Order top ups table
CREATE TABLE IF NOT EXISTS `order_top_ups` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_id` INT NOT NULL,
  `top_up_id` INT NOT NULL,
  `quantity` INT DEFAULT 1,
  `rate` DECIMAL(10,2) NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`top_up_id`) REFERENCES `top_ups`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 13. Payments table
CREATE TABLE IF NOT EXISTS `payments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_id` INT NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `payment_method` VARCHAR(100) NOT NULL DEFAULT 'Cash',
  `payment_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `transaction_id` VARCHAR(100) DEFAULT NULL,
  FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Insert a sample order
INSERT INTO `orders` (`id`, `order_number`, `customer_id`, `user_id`, `order_type`, `order_date`, `due_date`, `status`, `subtotal`, `tax_rate`, `tax_amount`, `discount_type`, `discount_value`, `discount_amount`, `grand_total`, `advance_paid`, `balance_due`, `notes`, `home_delivery`, `send_sms`, `send_email`, `print_tags`, `express_service`) VALUES
(1, 'T7108', 1, 2, 'piece', '2026-07-29', '2026-08-01 20:00:00', 'Pending', 55.00, 0.00, 0.00, 'flat', 0.00, 0.00, 55.00, 0.00, 55.00, 'Order notes to be printed on the order ticket', 1, 0, 0, 1, 0)
ON DUPLICATE KEY UPDATE `order_number` = VALUES(`order_number`);

-- Insert sample order items (Pillow Cover Dry Clean for 55.00)
INSERT INTO `order_items` (`id`, `order_id`, `garment_id`, `service_id`, `quantity`, `rate`, `amount`, `brand`, `color`, `defect_description`) VALUES
(1, 1, 19, 1, 1, 55.00, 55.00, 'BrandName', 'Blue', 'None')
ON DUPLICATE KEY UPDATE `brand` = VALUES(`brand`);
