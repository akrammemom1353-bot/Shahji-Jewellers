-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 22, 2025 at 04:41 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `shahji`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `username`, `password_hash`, `created_at`) VALUES
(1, 'admin', '$2y$10$RxseGzaL5KMS1zbD/XieJ.P6gpIFpg72Jhvwz9T7L3vtWHW84weo6', '2025-11-22 20:56:04');

-- --------------------------------------------------------

--
-- Table structure for table `appointments`
--

CREATE TABLE `appointments` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `date` date NOT NULL,
  `time` time NOT NULL,
  `service` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `appointments`
--

INSERT INTO `appointments` (`id`, `name`, `email`, `phone`, `date`, `time`, `service`, `created_at`) VALUES
(1, 'as', 'q@gmail.com', '226511115121', '0010-10-10', '10:10:00', 'Gold Jewellery Consultation', '2025-10-09 12:21:23'),
(2, 'as', 'q@gmail.com', '226511115121', '0010-10-10', '07:58:00', 'Gold Jewellery Consultation', '2025-10-11 13:11:52'),
(3, 'akrammemon', 'akram@gmail.com', '6355090297', '2025-12-12', '10:00:00', 'Gold Jewellery Consultation', '2025-10-13 12:43:22'),
(4, 'akrammemon', 'akram@gmail.com', '6355090297', '2025-12-12', '16:00:00', 'Gold Jewellery Consultation', '2025-10-15 12:53:48'),
(5, 'akram malla ', 'm@gmail.com', '6355090297', '2025-10-10', '10:00:00', 'Gold Jewellery Consultation', '2025-11-07 16:04:32');

-- --------------------------------------------------------

--
-- Table structure for table `cart`
--

CREATE TABLE `cart` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) DEFAULT 1,
  `added_on` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `cart`
--

INSERT INTO `cart` (`id`, `product_id`, `quantity`, `added_on`) VALUES
(1, 14, 2, '2025-11-13 14:03:02'),
(2, 13, 1, '2025-11-13 14:03:18');

-- --------------------------------------------------------

--
-- Table structure for table `contact`
--

CREATE TABLE `contact` (
  `Name` varchar(10) NOT NULL,
  `Email` varchar(25) NOT NULL,
  `Phone` int(12) NOT NULL,
  `Subject` varchar(50) NOT NULL,
  `Message` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `contact`
--

INSERT INTO `contact` (`Name`, `Email`, `Phone`, `Subject`, `Message`) VALUES
('memon moha', 'akram@gmail.com', 2147483647, 'hello', 'Thank you'),
('as', 'as@gmail.com', 2147483647, 'jewellery', 'welcome back'),
('akram memo', 'akrammemom1353@gmail.com', 2147483647, 'jewellery', 'hello $'),
('q', 'q@gmail.com', 0, 'nice', 'very nice website '),
('memon', 'memon@gmail.com', 2147483647, 'jewelllery', 'welcome pack'),
('akram', 'akram@gmail.com', 2147483647, 'jewellery', 'bb'),
('akram', 'akram@gmail.com', 2147483647, 'jewellery', 'Nice Store');

-- --------------------------------------------------------

--
-- Table structure for table `feedback`
--

CREATE TABLE `feedback` (
  `id` int(11) NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `subject` varchar(255) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `feedback`
--

INSERT INTO `feedback` (`id`, `name`, `email`, `phone`, `subject`, `message`, `created_at`) VALUES
(1, 'akram malla', 'm@gmail.com', '06355090297', 'Ring', 'Nice jewellery plaese order deliver for 3 days', '2025-11-20 21:14:36'),
(2, 'Asad  Shaikh', 'Asad@gmail.com', '1211121212', '', 'good', '2025-11-22 13:26:12'),
(3, 'Asad  Shaikh', 'Asad@gmail.com', '1211121212', 'kndklmblkj', 'knwkjvnjvn', '2025-11-22 21:00:01');

-- --------------------------------------------------------

--
-- Table structure for table `login`
--

CREATE TABLE `login` (
  `Username` varchar(10) NOT NULL,
  `Password` varchar(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `login`
--

INSERT INTO `login` (`Username`, `Password`) VALUES
('memon', 'memon'),
('q', 'q'),
('as', 'as'),
('akram', 'akram'),
('admin', 'admin'),
('q', 'q'),
('memon', 'memon'),
('w', 'w'),
('a', 'a'),
('a', 'aaaa'),
('akram', 'akram'),
('akram', 'akram'),
('a', 'a'),
('a', 'a'),
('MemonAkram', 'MemonAkram');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `order_code` varchar(64) DEFAULT NULL,
  `customer_name` varchar(255) DEFAULT NULL,
  `customer_email` varchar(255) DEFAULT NULL,
  `customer_phone` varchar(50) DEFAULT NULL,
  `customer_address` text DEFAULT NULL,
  `payment_method` varchar(100) DEFAULT NULL,
  `product_name` varchar(255) DEFAULT NULL,
  `price` int(11) DEFAULT NULL,
  `status` varchar(50) DEFAULT 'Pending',
  `order_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `order_code`, `customer_name`, `customer_email`, `customer_phone`, `customer_address`, `payment_method`, `product_name`, `price`, `status`, `order_date`) VALUES
(1, NULL, 'akram', 'akrammemon@gmail.com', '01212121212', 'vatva alkuba park', 'Wallet', NULL, 100000, 'Completed', '2025-11-22 07:35:38'),
(2, NULL, 'akram', 'akrammemon@gmail.com', '01212121212', 'albasr park vatva', 'Netbanking', NULL, 30000, 'Completed', '2025-11-22 07:39:41'),
(3, NULL, 'MEMON MOHMMAD AKRAM AARIF BHAI', 'memonljku@gmail.con', '4525625555', 'vatva', 'Netbanking', NULL, 15000, 'Completed', '2025-11-22 07:43:46'),
(4, 'ORD20251122-0004', 'MEMON MOHMMAD AKRAM AARIF BHAI', 'memonljku@gmail.con', '4525625555', 'kalima  park vatva', 'UPI', NULL, 15000, 'Completed', '2025-11-22 14:39:48'),
(5, 'ORD20251122-0005', 'memon malla', 'memonljku@gmail.con', '04525625555', 'kalima  park vatva', 'Netbanking', NULL, 65000, 'Completed', '2025-11-22 15:34:08');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) DEFAULT NULL,
  `product_id` int(11) DEFAULT NULL,
  `product_name` varchar(255) DEFAULT NULL,
  `product_price` decimal(12,2) DEFAULT NULL,
  `quantity` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `product_name`, `product_price`, `quantity`) VALUES
(1, 1, 6, 'Gold Ring', 50000.00, 1),
(2, 1, 5, 'Gold chain', 50000.00, 1),
(3, 2, 7, 'Silver Ring', 15000.00, 2),
(4, 3, 7, 'Silver Ring', 15000.00, 1),
(5, 4, 8, 'Silver Gold Ring', 15000.00, 1),
(6, 5, 6, 'Gold Ring', 50000.00, 1),
(7, 5, 7, 'Silver Ring', 15000.00, 1);

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `category` varchar(100) DEFAULT NULL,
  `price` int(11) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `name`, `category`, `price`, `image`) VALUES
(5, 'Gold chain', 'Diamond', 50000, '1763650847_1763269557_b1.jpg'),
(6, 'Gold Ring', 'Silver', 50000, '1763650896_1763216883_1763129694_1762530118_diamond solitaire ring.png'),
(7, 'Silver Ring', 'Silver', 15000, '1763653343_1763218754_b2.jpg'),
(9, 'Soft Gold Ring', 'Gold', 50000, '1763824496_Ring.png'),
(10, 'Soft Gold Ring(2)', 'Silver', 50000, '1763824761_gemstone necklace copy.png'),
(11, 'Soft Gold Ring(2)', 'Gold', 50000, '1763824793_1763216439_1763129694_1762530118_diamond solitaire ring.png');

-- --------------------------------------------------------

--
-- Table structure for table `sign up`
--

CREATE TABLE `sign up` (
  `Username` varchar(10) NOT NULL,
  `Email` varchar(20) NOT NULL,
  `Password` varchar(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `sign up`
--

INSERT INTO `sign up` (`Username`, `Email`, `Password`) VALUES
('akram', 'akram', 'akram'),
('a', 'a', 'a'),
('memon', 'memon@gmail.com', 'memon'),
('q', 'q', 'q'),
('as', 'as', 'as'),
('akram', 'akram@gmail.com', 'akram'),
('admin', 'admin', 'admin'),
('q', 'q@gmail.com', 'q'),
('memon', 'memon@gmail.com', 'memon'),
('w', 'w', 'w'),
('a', 'a', 'a'),
('a', 'ffff', 'aaaa'),
('akram', 'memonljku@gmail.con', 'akram'),
('akram', 'memonljku@gmail.con', 'akram'),
('a', 'a', 'a'),
('a', 'akrammemon@gmail.com', 'a'),
('MemonAkram', 'MemonAkram@gmail.com', 'MemonAkram');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `appointments`
--
ALTER TABLE `appointments`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `cart`
--
ALTER TABLE `cart`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `feedback`
--
ALTER TABLE `feedback`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `appointments`
--
ALTER TABLE `appointments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `cart`
--
ALTER TABLE `cart`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `feedback`
--
ALTER TABLE `feedback`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
