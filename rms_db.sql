-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jan 24, 2026 at 02:23 PM
-- Server version: 10.4.28-MariaDB
-- PHP Version: 8.2.4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `rms_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `icon` varchar(50) DEFAULT 'fas fa-utensils'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `icon`) VALUES
(1, 'PIZZA COLLECTION', 'fas fa-pizza-slice'),
(2, 'SHAWARMA', 'fas fa-mound'),
(3, 'BURGURS', 'fas fa-hamburger'),
(4, 'PASTA', 'fas fa-plate-wheat'),
(5, 'SIDE ORDER', 'fas fa-cookie'),
(6, 'PAKISTANI MUTTON', 'fas fa-bowl-food'),
(7, 'CHICKEN KARAHI', 'fas fa-bowl-food'),
(8, 'PAKISTANI BEEF', 'fas fa-bowl-food'),
(9, 'BAR.B.Q ITEMS', 'fas fa-fire'),
(10, 'PAKISTANI HANDI BONELESS', 'fas fa-utensils'),
(11, 'CHINESE RICE & BIRYANI', 'fas fa-bowl-rice'),
(12, 'CHINESE DRY', 'fas fa-bowl-rice'),
(13, 'SEA FOOD', 'fas fa-fish'),
(14, 'SOUPS', 'fas fa-soup'),
(15, 'TANDOOR', 'fas fa-bread-slice'),
(16, 'SWEET DISHES', 'fas fa-cookie-bite'),
(17, 'SALAD BAAR', 'fas fa-leaf'),
(18, 'ICE CREAM', 'fas fa-ice-cream'),
(19, 'SHAKES', 'fas fa-glass-whiskey'),
(20, 'JUICES', 'fas fa-glass-citrus'),
(21, 'SOFT DRINK', 'fas fa-bottle-water'),
(22, 'HOT BEVERAGES', 'fas fa-coffee');

-- --------------------------------------------------------

--
-- Table structure for table `categories_temp`
--

CREATE TABLE `categories_temp` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `icon` varchar(50) DEFAULT 'fas fa-utensils'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories_temp`
--

INSERT INTO `categories_temp` (`id`, `name`, `icon`) VALUES
(1, 'All', 'fas fa-th-large'),
(2, 'Food', 'fas fa-utensils'),
(3, 'Water', 'fas fa-tint'),
(4, 'Coffee', 'fas fa-coffee'),
(5, 'Cake', 'fas fa-birthday-cake'),
(6, 'Desert', 'fas fa-ice-cream'),
(7, 'Doughnut', 'fas fa-donut'),
(8, 'Frozen', 'fas fa-snowflake'),
(9, 'Bakery', 'fas fa-bread-slice');

-- --------------------------------------------------------

--
-- Table structure for table `employees`
--

CREATE TABLE `employees` (
  `id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `designation` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `salary` decimal(10,2) DEFAULT NULL,
  `join_date` date DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `employees`
--

INSERT INTO `employees` (`id`, `full_name`, `designation`, `phone`, `salary`, `join_date`, `status`, `created_at`) VALUES
(1, 'Hussnain Ali', 'Waiter', '+92 3117685359', 20000.00, '2026-01-23', 'active', '2026-01-23 05:45:13'),
(2, 'Muhammad Imran', 'Waiter', '03117685359', 200.00, '2026-01-23', 'active', '2026-01-23 19:34:44'),
(3, 'mohsin', 'chef', '+92 3117685359', 100.00, '2026-01-23', 'active', '2026-01-23 21:58:45');

-- --------------------------------------------------------

--
-- Table structure for table `employee_salaries`
--

CREATE TABLE `employee_salaries` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_date` date NOT NULL,
  `month_year` varchar(20) NOT NULL,
  `payment_method` varchar(50) DEFAULT 'Cash',
  `notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `employee_salaries`
--

INSERT INTO `employee_salaries` (`id`, `employee_id`, `amount`, `payment_date`, `month_year`, `payment_method`, `notes`) VALUES
(1, 1, 20000.00, '2026-01-23', 'January 2026', 'Cash', NULL),
(2, 3, 100.00, '2026-01-24', 'January 2026', 'Cash', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `expenses`
--

CREATE TABLE `expenses` (
  `id` int(11) NOT NULL,
  `description` varchar(255) NOT NULL,
  `category` varchar(100) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `expense_date` date DEFAULT curdate(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `expenses`
--

INSERT INTO `expenses` (`id`, `description`, `category`, `amount`, `expense_date`, `created_at`) VALUES
(1, 'Empolyee', 'Food', 100.00, '2026-01-23', '2026-01-23 05:27:07'),
(2, 'Salary Paid: Hussnain Ali (January 2026)', 'Salary', 20000.00, '2026-01-23', '2026-01-23 05:45:21'),
(3, 'Salary Paid: mohsin (January 2026)', 'Salary', 100.00, '2026-01-24', '2026-01-24 12:04:32');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `order_number` varchar(50) NOT NULL,
  `table_id` int(11) DEFAULT NULL,
  `staff_id` int(11) DEFAULT NULL,
  `customer_name` varchar(100) DEFAULT NULL,
  `customer_phone` varchar(20) DEFAULT NULL,
  `customer_address` text DEFAULT NULL,
  `order_type` enum('Dine In','Takeaway','Delivery') NOT NULL,
  `payment_method` enum('Card','Cash','QR Code','Online') NOT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  `tax` decimal(10,2) NOT NULL,
  `grand_total` decimal(10,2) NOT NULL,
  `status` enum('pending','completed','cancelled') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `order_number`, `table_id`, `staff_id`, `customer_name`, `customer_phone`, `customer_address`, `order_type`, `payment_method`, `subtotal`, `tax`, `grand_total`, `status`, `created_at`) VALUES
(1, '1769143686', 1, NULL, NULL, NULL, NULL, 'Dine In', 'Cash', 1300.00, 32.50, 1332.50, 'completed', '2026-01-23 04:48:38'),
(2, '1769144337', 1, NULL, NULL, NULL, NULL, 'Dine In', 'Cash', 920.00, 23.00, 943.00, 'completed', '2026-01-23 04:59:19'),
(4, '1769144337-44', NULL, NULL, 'Hussnain ali', '080909809', NULL, 'Delivery', 'Cash', 920.00, 23.00, 943.00, 'completed', '2026-01-23 05:00:17'),
(5, 'ORD-176914449998164', 2, NULL, NULL, NULL, NULL, 'Dine In', 'Cash', 550.00, 13.75, 563.75, 'completed', '2026-01-23 05:01:58'),
(6, 'ORD-176914555348694', 2, NULL, NULL, NULL, NULL, 'Dine In', 'Cash', 1300.00, 32.50, 1332.50, 'completed', '2026-01-23 05:19:47'),
(7, 'ORD-176914611240389', 3, NULL, NULL, NULL, NULL, 'Dine In', 'Cash', 900.00, 22.50, 922.50, 'completed', '2026-01-23 05:28:44'),
(8, 'ORD-176914630638282', 4, NULL, NULL, NULL, NULL, 'Dine In', 'Cash', 550.00, 13.75, 563.75, 'completed', '2026-01-23 05:32:03'),
(9, 'ORD-17691463854581', 1, NULL, NULL, NULL, NULL, 'Dine In', 'Cash', 550.00, 13.75, 563.75, 'completed', '2026-01-23 05:33:15'),
(10, 'ORD-176914657066125', 3, NULL, NULL, NULL, NULL, 'Dine In', 'Cash', 760.00, 19.00, 779.00, 'completed', '2026-01-23 05:36:23'),
(11, 'ORD-176914659218021', 1, NULL, NULL, NULL, NULL, 'Dine In', 'Cash', 800.00, 20.00, 820.00, 'completed', '2026-01-23 05:37:18'),
(12, '11', 1, NULL, NULL, NULL, NULL, 'Dine In', 'Cash', 1820.00, 45.50, 1865.50, 'completed', '2026-01-23 18:31:58'),
(13, '12', 2, NULL, NULL, NULL, NULL, 'Dine In', 'Online', 4970.00, 124.25, 5094.25, 'completed', '2026-01-23 18:51:42'),
(14, '13', 7, NULL, NULL, NULL, NULL, 'Dine In', 'Cash', 2800.00, 70.00, 2870.00, 'completed', '2026-01-23 19:07:20'),
(15, '14', 1, NULL, NULL, NULL, NULL, 'Dine In', 'Cash', 3600.00, 90.00, 3690.00, 'completed', '2026-01-23 19:12:20'),
(16, '15', 1, 3, NULL, NULL, NULL, 'Dine In', 'Cash', 1750.00, 43.75, 1793.75, 'completed', '2026-01-23 20:14:14'),
(17, '16', 1, 3, NULL, NULL, NULL, 'Dine In', 'Card', 2450.00, 61.25, 2511.25, 'pending', '2026-01-23 20:20:39'),
(18, '17', 1, 3, NULL, NULL, NULL, 'Dine In', 'Card', 550.00, 13.75, 563.75, 'completed', '2026-01-23 20:21:28'),
(19, '18', 2, 3, NULL, NULL, NULL, 'Dine In', 'Cash', 1100.00, 27.50, 1127.50, 'completed', '2026-01-23 20:38:05'),
(20, '19', 4, 3, NULL, NULL, NULL, 'Dine In', 'Card', 1180.00, 29.50, 1209.50, 'pending', '2026-01-23 21:26:49'),
(21, '20', 1, 3, NULL, NULL, NULL, 'Dine In', 'Cash', 4000.00, 100.00, 4100.00, 'pending', '2026-01-23 21:46:00'),
(23, '21', 1, 1, NULL, NULL, NULL, 'Dine In', 'Cash', 550.00, 13.75, 563.75, 'pending', '2026-01-24 11:52:24'),
(24, '22', NULL, 1, NULL, NULL, NULL, 'Dine In', 'Cash', 550.00, 13.75, 563.75, 'completed', '2026-01-24 12:42:19');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `total` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `quantity`, `price`, `total`) VALUES
(1, 1, 2, 1, 400.00, 400.00),
(2, 1, 3, 1, 520.00, 520.00),
(3, 1, 4, 1, 380.00, 380.00),
(4, 2, 2, 1, 400.00, 400.00),
(5, 2, 3, 1, 520.00, 520.00),
(6, 4, 2, 1, 400.00, 400.00),
(7, 4, 3, 1, 520.00, 520.00),
(8, 5, 5, 1, 550.00, 550.00),
(9, 6, 2, 1, 400.00, 400.00),
(10, 6, 3, 1, 520.00, 520.00),
(11, 6, 4, 1, 380.00, 380.00),
(12, 7, 3, 1, 520.00, 520.00),
(13, 7, 4, 1, 380.00, 380.00),
(14, 8, 5, 1, 550.00, 550.00),
(15, 9, 5, 1, 550.00, 550.00),
(16, 10, 4, 2, 380.00, 760.00),
(17, 11, 2, 1, 400.00, 400.00),
(18, 11, 8, 1, 400.00, 400.00),
(19, 12, 8, 1, 400.00, 400.00),
(20, 12, 9, 2, 520.00, 1040.00),
(21, 12, 10, 1, 380.00, 380.00),
(22, 13, 256, 1, 120.00, 120.00),
(23, 13, 257, 1, 70.00, 70.00),
(24, 13, 255, 1, 150.00, 150.00),
(25, 13, 254, 1, 250.00, 250.00),
(26, 13, 226, 1, 450.00, 450.00),
(27, 13, 227, 1, 250.00, 250.00),
(28, 13, 228, 1, 150.00, 150.00),
(29, 13, 225, 1, 900.00, 900.00),
(30, 13, 229, 1, 150.00, 150.00),
(31, 13, 230, 1, 150.00, 150.00),
(32, 13, 232, 1, 230.00, 230.00),
(33, 13, 233, 1, 200.00, 200.00),
(34, 13, 234, 1, 200.00, 200.00),
(35, 13, 235, 1, 200.00, 200.00),
(36, 13, 240, 1, 250.00, 250.00),
(37, 13, 241, 1, 350.00, 350.00),
(38, 13, 242, 1, 150.00, 150.00),
(39, 13, 243, 1, 200.00, 200.00),
(40, 13, 244, 1, 200.00, 200.00),
(41, 13, 245, 1, 200.00, 200.00),
(42, 13, 246, 1, 150.00, 150.00),
(43, 14, 10, 1, 1100.00, 1100.00),
(44, 14, 15, 1, 1700.00, 1700.00),
(45, 15, 3, 1, 1600.00, 1600.00),
(46, 15, 8, 1, 2000.00, 2000.00),
(47, 16, 9, 1, 550.00, 550.00),
(48, 16, 13, 1, 650.00, 650.00),
(49, 16, 5, 1, 550.00, 550.00),
(52, 18, 25, 1, 550.00, 550.00),
(53, 17, 13, 1, 650.00, 650.00),
(54, 17, 5, 1, 550.00, 550.00),
(55, 17, 18, 1, 1250.00, 1250.00),
(56, 19, 5, 1, 550.00, 550.00),
(57, 19, 9, 1, 550.00, 550.00),
(61, 20, 216, 1, 100.00, 100.00),
(62, 20, 220, 1, 30.00, 30.00),
(63, 20, 158, 1, 1050.00, 1050.00),
(64, 21, 8, 1, 2000.00, 2000.00),
(65, 21, 12, 1, 2000.00, 2000.00),
(66, 23, 9, 1, 550.00, 550.00),
(67, 24, 9, 1, 550.00, 550.00);

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `category_id` int(11) DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `stock` int(11) DEFAULT 0,
  `image_url` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `category_id`, `name`, `price`, `stock`, `image_url`) VALUES
(1, 1, 'Alam Special Pizza (S)', 590.00, 100, NULL),
(2, 1, 'Alam Special Pizza (M)', 1150.00, 100, NULL),
(3, 1, 'Alam Special Pizza (L)', 1600.00, 99, NULL),
(4, 1, 'Alam Special Pizza (F)', 2200.00, 100, NULL),
(5, 1, 'Chicken Tikka Pizza (S)', 550.00, 100, NULL),
(6, 1, 'Chicken Tikka Pizza (M)', 1100.00, 100, NULL),
(7, 1, 'Chicken Tikka Pizza (L)', 1500.00, 100, NULL),
(8, 1, 'Chicken Tikka Pizza (F)', 2000.00, 99, NULL),
(9, 1, 'Fajita Chicken Pizza (S)', 550.00, 100, NULL),
(10, 1, 'Fajita Chicken Pizza (M)', 1100.00, 99, NULL),
(11, 1, 'Fajita Chicken Pizza (L)', 1500.00, 100, NULL),
(12, 1, 'Fajita Chicken Pizza (F)', 2000.00, 100, NULL),
(13, 1, 'B.B.Q Pizza (S)', 650.00, 100, NULL),
(14, 1, 'B.B.Q Pizza (M)', 1250.00, 100, NULL),
(15, 1, 'B.B.Q Pizza (L)', 1700.00, 99, NULL),
(16, 1, 'B.B.Q Pizza (F)', 2300.00, 100, NULL),
(17, 1, 'Malai Botti Pizza (S)', 650.00, 100, NULL),
(18, 1, 'Malai Botti Pizza (M)', 1250.00, 100, NULL),
(19, 1, 'Malai Botti Pizza (L)', 1700.00, 100, NULL),
(20, 1, 'Malai Botti Pizza (F)', 2300.00, 100, NULL),
(21, 1, 'Chicken Kabab Pizza (S)', 590.00, 100, NULL),
(22, 1, 'Chicken Kabab Pizza (M)', 1150.00, 100, NULL),
(23, 1, 'Chicken Kabab Pizza (L)', 1600.00, 100, NULL),
(24, 1, 'Chicken Kabab Pizza (F)', 2200.00, 100, NULL),
(25, 1, 'Tandori Pizza (S)', 550.00, 100, NULL),
(26, 1, 'Tandori Pizza (M)', 1100.00, 100, NULL),
(27, 1, 'Tandori Pizza (L)', 1500.00, 100, NULL),
(28, 1, 'Tandori Pizza (F)', 2000.00, 100, NULL),
(29, 1, 'Achari Chicken Pizza (S)', 550.00, 100, NULL),
(30, 1, 'Achari Chicken Pizza (M)', 1100.00, 100, NULL),
(31, 1, 'Achari Chicken Pizza (L)', 1500.00, 100, NULL),
(32, 1, 'Achari Chicken Pizza (F)', 2000.00, 100, NULL),
(33, 1, 'Fish Pizza (S)', 900.00, 100, NULL),
(34, 1, 'Fish Pizza (M)', 1600.00, 100, NULL),
(35, 1, 'Fish Pizza (L)', 2000.00, 100, NULL),
(36, 1, 'Fish Pizza (F)', 2600.00, 100, NULL),
(37, 1, 'Hot & Spicy Pizza (S)', 570.00, 100, NULL),
(38, 1, 'Hot & Spicy Pizza (M)', 1100.00, 100, NULL),
(39, 1, 'Hot & Spicy Pizza (L)', 1500.00, 100, NULL),
(40, 1, 'Hot & Spicy Pizza (F)', 2000.00, 100, NULL),
(41, 1, 'Crown Crust Pizza (S)', 600.00, 100, NULL),
(42, 1, 'Crown Crust Pizza (M)', 1250.00, 100, NULL),
(43, 1, 'Crown Crust Pizza (L)', 1700.00, 100, NULL),
(44, 1, 'Crown Crust Pizza (F)', 2400.00, 100, NULL),
(45, 1, 'Kabab Crust Pizza (S)', 600.00, 100, NULL),
(46, 1, 'Kabab Crust Pizza (M)', 1250.00, 100, NULL),
(47, 1, 'Kabab Crust Pizza (L)', 1700.00, 100, NULL),
(48, 1, 'Kabab Crust Pizza (F)', 2400.00, 100, NULL),
(49, 1, 'Plane Cheese Pizza (S)', 400.00, 100, NULL),
(50, 1, 'Plane Cheese Pizza (M)', 750.00, 100, NULL),
(51, 1, 'Plane Cheese Pizza (L)', 1100.00, 100, NULL),
(52, 1, 'Plane Cheese Pizza (F)', 1400.00, 100, NULL),
(53, 1, 'Vegetable Pizza (S)', 450.00, 100, NULL),
(54, 1, 'Vegetable Pizza (M)', 900.00, 100, NULL),
(55, 1, 'Vegetable Pizza (L)', 1250.00, 100, NULL),
(56, 1, 'Vegetable Pizza (F)', 1600.00, 100, NULL),
(57, 1, '1 Meter Long Pizza', 3000.00, 100, NULL),
(58, 2, 'Chicken Shawarma (S)', 150.00, 100, NULL),
(59, 2, 'Chicken Shawarma (L)', 200.00, 100, NULL),
(60, 2, 'Zinger Shawarma (S)', 350.00, 100, NULL),
(61, 2, 'Zinger Shawarma (L)', 400.00, 100, NULL),
(62, 2, 'Tikka Boti Shawarma (S)', 350.00, 100, NULL),
(63, 2, 'Tikka Boti Shawarma (L)', 400.00, 100, NULL),
(64, 2, 'Malai Boti Shawarma (S)', 400.00, 100, NULL),
(65, 2, 'Malai Boti Shawarma (L)', 450.00, 100, NULL),
(66, 2, 'Chicken Paratha (S)', 350.00, 100, NULL),
(67, 2, 'Chicken Paratha (L)', 400.00, 100, NULL),
(68, 2, 'Zinger Paratha (S)', 350.00, 100, NULL),
(69, 2, 'Zinger Paratha (L)', 400.00, 100, NULL),
(70, 2, 'Tikka Boti Paratha (S)', 400.00, 100, NULL),
(71, 2, 'Tikka Boti Paratha (L)', 450.00, 100, NULL),
(72, 2, 'Malai Boti Paratha (S)', 430.00, 100, NULL),
(73, 2, 'Malai Boti Paratha (L)', 480.00, 100, NULL),
(74, 2, 'Tortilla Wraps (S)', 550.00, 100, NULL),
(75, 2, 'Tortilla Wraps (L)', 600.00, 100, NULL),
(76, 2, 'Grill Wraps (S)', 600.00, 100, NULL),
(77, 2, 'Grill Wraps (L)', 650.00, 100, NULL),
(78, 3, 'Fish Burgur (with Cheese)', 800.00, 100, NULL),
(79, 3, 'Fish Burgur (No Cheese)', 700.00, 100, NULL),
(80, 3, 'Zinger Burgur (with Cheese)', 400.00, 100, NULL),
(81, 3, 'Zinger Burgur (No Cheese)', 350.00, 100, NULL),
(82, 3, 'Chicken Petty Burgur (with Cheese)', 300.00, 100, NULL),
(83, 3, 'Chicken Petty Burgur (No Cheese)', 250.00, 100, NULL),
(84, 3, 'Chicken Chapli Burgur (with Cheese)', 300.00, 100, NULL),
(85, 3, 'Chicken Chapli Burgur (No Cheese)', 250.00, 100, NULL),
(86, 3, 'Tower Burgur (with Cheese)', 600.00, 100, NULL),
(87, 3, 'Tower Burgur (No Cheese)', 550.00, 100, NULL),
(88, 3, 'Grill Burgur (with Cheese)', 400.00, 100, NULL),
(89, 3, 'Grill Burgur (No Cheese)', 350.00, 100, NULL),
(90, 3, 'Beef Burgur (with Cheese)', 500.00, 100, NULL),
(91, 3, 'Beef Burgur (No Cheese)', 450.00, 100, NULL),
(92, 3, 'Regular Burgur (with Cheese)', 200.00, 100, NULL),
(93, 3, 'Regular Burgur (No Cheese)', 150.00, 100, NULL),
(94, 4, 'Alam Special Pasta', 950.00, 100, NULL),
(95, 4, 'White Sauce Pasta', 800.00, 100, NULL),
(96, 5, 'Hot Wings (6 pcs)', 300.00, 100, NULL),
(97, 5, 'Hot Wings (12 pcs)', 600.00, 100, NULL),
(98, 5, 'Oven Bake Wings (6 pcs)', 300.00, 100, NULL),
(99, 5, 'Oven Bake Wings (12 pcs)', 600.00, 100, NULL),
(100, 5, 'Chicken Nuggets (6 pcs)', 300.00, 100, NULL),
(101, 5, 'Chicken Nuggets (12 pcs)', 600.00, 100, NULL),
(102, 5, 'French Fries (S)', 180.00, 100, NULL),
(103, 5, 'French Fries (L)', 300.00, 100, NULL),
(104, 5, 'Loaded Fries (S)', 550.00, 100, NULL),
(105, 5, 'Loaded Fries (L)', 950.00, 100, NULL),
(106, 5, 'Chicken Sandwich', 250.00, 100, NULL),
(107, 5, 'CLUB Sandwich', 400.00, 100, NULL),
(108, 5, 'Chicken Hot Grill Sandwich', 400.00, 100, NULL),
(109, 6, 'Mutton Desi Ghee Karahi (Full)', 3600.00, 100, NULL),
(110, 6, 'Mutton Desi Ghee Karahi (Half)', 1900.00, 100, NULL),
(111, 6, 'Mutton White Karahi (Full)', 3800.00, 100, NULL),
(112, 6, 'Mutton White Karahi (Half)', 2100.00, 100, NULL),
(113, 6, 'Mutton Achari Karahi (Full)', 3600.00, 100, NULL),
(114, 6, 'Mutton Achari Karahi (Half)', 1900.00, 100, NULL),
(115, 6, 'Mutton Shanwari Karahi (Full)', 3600.00, 100, NULL),
(116, 6, 'Mutton Shanwari Karahi (Half)', 1900.00, 100, NULL),
(117, 6, 'Mutton Sufemani Karahi (Full)', 3800.00, 100, NULL),
(118, 6, 'Mutton Sufemani Karahi (Half)', 2100.00, 100, NULL),
(119, 7, 'Chicken Special Karahi (Full)', 1800.00, 100, NULL),
(120, 7, 'Chicken Special Karahi (Half)', 1000.00, 100, NULL),
(121, 7, 'Chicken Desi Ghee Karahi (Full)', 1800.00, 100, NULL),
(122, 7, 'Chicken Desi Ghee Karahi (Half)', 1000.00, 100, NULL),
(123, 7, 'Chicken Black Pepper Karahi (Full)', 1700.00, 100, NULL),
(124, 7, 'Chicken Black Pepper Karahi (Half)', 950.00, 100, NULL),
(125, 7, 'Chicken White Special Karahi (Full)', 1900.00, 100, NULL),
(126, 7, 'Chicken White Special Karahi (Half)', 1050.00, 100, NULL),
(127, 7, 'Chicken Tikka Boti Karahi (Full)', 1900.00, 100, NULL),
(128, 7, 'Chicken Tikka Boti Karahi (Half)', 1000.00, 100, NULL),
(129, 7, 'Chicken Kababish Karahi (Full)', 1900.00, 100, NULL),
(130, 7, 'Chicken Kababish Karahi (Half)', 1000.00, 100, NULL),
(131, 7, 'Alam Special Shanwari Karahi (Full)', 1700.00, 100, NULL),
(132, 7, 'Alam Special Shanwari Karahi (Half)', 1000.00, 100, NULL),
(133, 7, 'Chicken Achari Karahi (Full)', 1700.00, 100, NULL),
(134, 7, 'Chicken Achari Karahi (Half)', 950.00, 100, NULL),
(135, 8, 'Beef Special Desi Ghee Karahi (Full)', 2400.00, 100, NULL),
(136, 8, 'Beef Special Desi Ghee Karahi (Half)', 1200.00, 100, NULL),
(137, 8, 'Beef Special White Karahi (Full)', 2600.00, 100, NULL),
(138, 8, 'Beef Special White Karahi (Half)', 1350.00, 100, NULL),
(139, 8, 'Beef Achari Karahi (Full)', 2500.00, 100, NULL),
(140, 8, 'Beef Achari Karahi (Half)', 1300.00, 100, NULL),
(141, 8, 'Beef Boneless Karahi (Full)', 2800.00, 100, NULL),
(142, 8, 'Beef Boneless Karahi (Half)', 1500.00, 100, NULL),
(143, 8, 'Beef Kabab Karahi (Full)', 1500.00, 100, NULL),
(144, 8, 'Beef Kabab Karahi (Half)', 800.00, 100, NULL),
(145, 9, 'Chicken Tikka Boti', 180.00, 100, NULL),
(146, 9, 'Chicken Malai Boti', 330.00, 100, NULL),
(147, 9, 'Achari Boti', 200.00, 100, NULL),
(148, 9, 'Green Tikka Boti', 200.00, 100, NULL),
(149, 9, 'Chicken Kasturi Boti', 430.00, 100, NULL),
(150, 9, 'Chicken Leg Piece', 350.00, 100, NULL),
(151, 9, 'Chicken Seekh Kabab', 180.00, 100, NULL),
(152, 9, 'Chicken Reshmi Kabab', 250.00, 100, NULL),
(153, 9, 'Beef Kabab', 200.00, 100, NULL),
(154, 9, 'Fish Tikka', 750.00, 100, NULL),
(155, 10, 'Alam Chicken Handi (Full)', 1900.00, 100, NULL),
(156, 10, 'Alam Chicken Handi (Half)', 1000.00, 100, NULL),
(157, 10, 'White Chicken Handi (Full)', 2000.00, 100, NULL),
(158, 10, 'White Chicken Handi (Half)', 1050.00, 100, NULL),
(159, 10, 'Chicken Nawabi Handi (Full)', 2200.00, 100, NULL),
(160, 10, 'Chicken Nawabi Handi (Half)', 1100.00, 100, NULL),
(161, 10, 'Chicken Achari Handi (Full)', 1850.00, 100, NULL),
(162, 10, 'Chicken Achari Handi (Half)', 1000.00, 100, NULL),
(163, 10, 'Chicken Makhni Handi (Full)', 2100.00, 100, NULL),
(164, 10, 'Chicken Makhni Handi (Half)', 1100.00, 100, NULL),
(165, 10, 'Chicken Jalfarezi', 900.00, 100, NULL),
(166, 10, 'Chicken Jinger Handi', 900.00, 100, NULL),
(167, 10, 'Chicken Kabab Handi (Full)', 1900.00, 100, NULL),
(168, 10, 'Chicken Kabab Handi (Half)', 1000.00, 100, NULL),
(169, 10, 'Muttar Qeema (Beef)', 550.00, 100, NULL),
(170, 10, 'Mix Vegetable', 400.00, 100, NULL),
(171, 10, 'Daal Mash', 450.00, 100, NULL),
(172, 10, 'Shahi Daal', 600.00, 100, NULL),
(173, 11, 'Mutton Biryani (Full)', 1000.00, 100, NULL),
(174, 11, 'Mutton Biryani (Half)', 600.00, 100, NULL),
(175, 11, 'Chicken Biryani (Full)', 700.00, 100, NULL),
(176, 11, 'Chicken Biryani (Half)', 350.00, 100, NULL),
(177, 11, 'Chicken Masala Rice (Full)', 750.00, 100, NULL),
(178, 11, 'Chicken Masala Rice (Half)', 400.00, 100, NULL),
(179, 11, 'Egg Fried Rice (Full)', 750.00, 100, NULL),
(180, 11, 'Egg Fried Rice (Half)', 450.00, 100, NULL),
(181, 11, 'Alam Special Rice (Full)', 1000.00, 100, NULL),
(182, 11, 'Alam Special Rice (Half)', 600.00, 100, NULL),
(183, 11, 'Chicken Fried Rice (Full)', 750.00, 100, NULL),
(184, 11, 'Chicken Fried Rice (Half)', 400.00, 100, NULL),
(185, 11, 'Plain White Boiled Rice (Full)', 450.00, 100, NULL),
(186, 11, 'Plain White Boiled Rice (Half)', 300.00, 100, NULL),
(187, 11, 'Zarda Rice (Full)', 700.00, 100, NULL),
(188, 11, 'Zarda Rice (Half)', 400.00, 100, NULL),
(189, 12, 'Chicken Tempora (8pcs)', 1100.00, 100, NULL),
(190, 12, 'Chicken Dhaka (Full)', 1200.00, 100, NULL),
(191, 12, 'Chicken Dhaka (Half)', 700.00, 100, NULL),
(192, 12, 'Chicken Adabu (Full)', 1500.00, 100, NULL),
(193, 12, 'Chicken Adabu (Half)', 830.00, 100, NULL),
(194, 12, 'Dhaka Fish (Full)', 1800.00, 100, NULL),
(195, 12, 'Dhaka Fish (Half)', 1100.00, 100, NULL),
(196, 13, 'Alam Special Fish (Full)', 2600.00, 100, NULL),
(197, 13, 'Alam Special Fish (Half)', 1300.00, 100, NULL),
(198, 13, 'Finger Fish (Full)', 2600.00, 100, NULL),
(199, 13, 'Finger Fish (Med)', 1300.00, 100, NULL),
(200, 13, 'Finger Fish (Small)', 650.00, 100, NULL),
(201, 13, 'Cheese Fish (Full)', 2700.00, 100, NULL),
(202, 13, 'Cheese Fish (Half)', 1350.00, 100, NULL),
(203, 13, 'Baam Fish (Seasonal)', 2000.00, 100, NULL),
(204, 13, 'Raun Fish (Seasonal)', 1800.00, 100, NULL),
(205, 14, 'Alam Special Soup (Full)', 1100.00, 100, NULL),
(206, 14, 'Alam Special Soup (Half)', 750.00, 100, NULL),
(207, 14, 'Hot & Sour Soup (Full)', 900.00, 100, NULL),
(208, 14, 'Hot & Sour Soup (Half)', 550.00, 100, NULL),
(209, 14, 'Chicken Corn Soup (Full)', 800.00, 100, NULL),
(210, 14, 'Chicken Corn Soup (Half)', 500.00, 100, NULL),
(211, 14, 'Chicken Vegetable Soup (Full)', 750.00, 100, NULL),
(212, 14, 'Chicken Vegetable Soup (Half)', 450.00, 100, NULL),
(213, 14, 'Fish Cracker', 250.00, 100, NULL),
(214, 15, 'Special Roghni Naan', 70.00, 100, NULL),
(215, 15, 'Garlic Naan', 100.00, 100, NULL),
(216, 15, 'Ginger Naan', 100.00, 100, NULL),
(217, 15, 'Kalwanji Naan', 100.00, 100, NULL),
(218, 15, 'Tandoori Paratha', 100.00, 100, NULL),
(219, 15, 'Cheese Naan', 300.00, 100, NULL),
(220, 15, 'Khamiri Roti', 30.00, 100, NULL),
(221, 15, 'Roti per Head', 80.00, 100, NULL),
(222, 16, 'Gulab Jaman (2pcs)', 120.00, 100, NULL),
(223, 16, 'Shahi Kheer Special', 300.00, 100, NULL),
(224, 16, 'Gajar Halwa', 300.00, 100, NULL),
(225, 17, 'Russian Salad (Full)', 900.00, 99, NULL),
(226, 17, 'Russian Salad (Half)', 450.00, 99, NULL),
(227, 17, 'Kachumer Salad', 250.00, 99, NULL),
(228, 17, 'Fresh Salad', 150.00, 99, NULL),
(229, 17, 'Mint Raita', 150.00, 99, NULL),
(230, 17, 'Zeera Raita', 150.00, 99, NULL),
(231, 18, 'Vanila (2 Scoop)', 200.00, 100, NULL),
(232, 18, 'Kulfa (2 Scoop)', 230.00, 99, NULL),
(233, 18, 'Chocolate (2 Scoop)', 200.00, 99, NULL),
(234, 18, 'Strawberry (2 Scoop)', 200.00, 99, NULL),
(235, 18, 'Mango (2 Scoop)', 200.00, 99, NULL),
(236, 19, 'Mango Shake', 200.00, 100, NULL),
(237, 19, 'Banana Shake', 200.00, 100, NULL),
(238, 19, 'Strawberry Shake', 200.00, 100, NULL),
(239, 19, 'Khoya Khajoor Shake', 350.00, 100, NULL),
(240, 20, 'Mango Juice', 250.00, 99, NULL),
(241, 20, 'Apple Juice', 350.00, 99, NULL),
(242, 20, 'Falsa Juice', 150.00, 99, NULL),
(243, 20, 'Orange Juice', 200.00, 99, NULL),
(244, 20, 'Pine Apple Juice', 200.00, 99, NULL),
(245, 20, 'Chokatra Juice', 200.00, 99, NULL),
(246, 20, 'Carrot Juice', 150.00, 99, NULL),
(247, 21, 'Mineral Water (Half)', 70.00, 100, NULL),
(248, 21, 'Mineral Water (Full)', 130.00, 100, NULL),
(249, 21, 'Tin Pak', 150.00, 100, NULL),
(250, 21, 'Cold Drink 1.5 Ltr', 220.00, 100, NULL),
(251, 21, 'Cold Drink 1 Ltr', 180.00, 100, NULL),
(252, 21, 'Mint Margrita', 250.00, 100, NULL),
(253, 21, 'Fresh Lime', 150.00, 100, NULL),
(254, 22, 'Cappuccino Coffee', 250.00, 99, NULL),
(255, 22, 'Cardamom Chai', 150.00, 99, NULL),
(256, 22, 'Gurh Chai', 120.00, 99, NULL),
(257, 22, 'Tea', 70.00, 99, NULL),
(258, 22, 'Green Tea', 70.00, 100, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `restaurant_tables`
--

CREATE TABLE `restaurant_tables` (
  `id` int(11) NOT NULL,
  `table_number` varchar(20) NOT NULL,
  `status` enum('available','occupied','reserved') DEFAULT 'available',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `restaurant_tables`
--

INSERT INTO `restaurant_tables` (`id`, `table_number`, `status`, `created_at`) VALUES
(1, 'Table 1', 'available', '2026-01-23 18:41:15'),
(2, 'Table 2', 'available', '2026-01-23 18:41:15'),
(3, 'Table 3', 'available', '2026-01-23 18:41:15'),
(4, 'Table 4', 'available', '2026-01-23 18:41:15'),
(5, 'Table 5', 'available', '2026-01-23 18:41:15'),
(6, 'Table 6', 'available', '2026-01-23 18:41:15'),
(7, 'Table 7', 'available', '2026-01-23 18:41:15'),
(8, 'Table 8', 'available', '2026-01-23 18:41:15'),
(9, 'Table 9', 'available', '2026-01-23 18:41:15'),
(10, 'Table 10', 'available', '2026-01-23 18:41:15');

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `setting_key` varchar(50) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`setting_key`, `setting_value`, `updated_at`) VALUES
('currency_symbol', 'Rs.', '2026-01-23 05:15:00'),
('restaurant_address', 'Loray Fathapur Road Gujrat', '2026-01-23 05:19:07'),
('restaurant_logo', 'assets/img/logo_1769145547.png', '2026-01-23 05:19:07'),
('restaurant_name', 'BERGGIN', '2026-01-23 05:19:07'),
('restaurant_phone', '+92 117685359', '2026-01-23 05:19:07'),
('tax_percentage', '2.5', '2026-01-23 05:15:00');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) DEFAULT NULL,
  `role` enum('admin','staff') DEFAULT 'staff',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `full_name`, `role`, `created_at`) VALUES
(2, 'admin', '$2y$10$Urghke9NSRU8FyXny.HoFOpofEsNvoxReRcz1bWAKdcX5oo5fAKzy', 'Admin User', 'admin', '2026-01-23 04:37:20'),
(3, 'test', '$2y$10$RqCIltWOz.7pSg5x5nD89O3nc9qYZJQHnWDF8iwWGAndrt1MOE4Fq', 'Hussnain Ali', 'staff', '2026-01-23 04:44:09');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `categories_temp`
--
ALTER TABLE `categories_temp`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `employees`
--
ALTER TABLE `employees`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `employee_salaries`
--
ALTER TABLE `employee_salaries`
  ADD PRIMARY KEY (`id`),
  ADD KEY `employee_id` (`employee_id`);

--
-- Indexes for table `expenses`
--
ALTER TABLE `expenses`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_number` (`order_number`),
  ADD KEY `table_id` (`table_id`),
  ADD KEY `fk_staff` (`staff_id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `restaurant_tables`
--
ALTER TABLE `restaurant_tables`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `table_number` (`table_number`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`setting_key`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `categories_temp`
--
ALTER TABLE `categories_temp`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `employees`
--
ALTER TABLE `employees`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `employee_salaries`
--
ALTER TABLE `employee_salaries`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `expenses`
--
ALTER TABLE `expenses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=68;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=259;

--
-- AUTO_INCREMENT for table `restaurant_tables`
--
ALTER TABLE `restaurant_tables`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `employee_salaries`
--
ALTER TABLE `employee_salaries`
  ADD CONSTRAINT `employee_salaries_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `fk_staff` FOREIGN KEY (`staff_id`) REFERENCES `employees` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`table_id`) REFERENCES `restaurant_tables` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

-- Updates matching current system state
ALTER TABLE orders ADD COLUMN discount DECIMAL(10,2) DEFAULT 0 AFTER tax;
ALTER TABLE orders ADD COLUMN created_by INT(11) NULL AFTER staff_id;
ALTER TABLE orders ADD INDEX fk_created_by (created_by);
INSERT INTO categories (name, icon) VALUES ('DEALS', 'fas fa-fire-alt');

CREATE TABLE IF NOT EXISTS deals (
  id int(11) NOT NULL AUTO_INCREMENT,
  name varchar(255) NOT NULL,
  deal_size ENUM('Small', 'Medium', 'Large') NOT NULL,
  price decimal(10,2) NOT NULL,
  persons int(11) DEFAULT 1,
  image_url varchar(255) DEFAULT NULL,
  ingredients TEXT DEFAULT NULL,
  created_at timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE order_items DROP FOREIGN KEY order_items_ibfk_2;
ALTER TABLE order_items ADD COLUMN item_type ENUM('product', 'deal') DEFAULT 'product' AFTER product_id;

