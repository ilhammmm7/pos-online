-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 11, 2025 at 12:05 AM
-- Server version: 10.4.24-MariaDB
-- PHP Version: 8.1.6

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `pos-online`
--

-- --------------------------------------------------------

--
-- Table structure for table `activity_logs`
--

CREATE TABLE `activity_logs` (
  `id` int(11) NOT NULL,
  `tenant_id` int(11) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `activity_logs`
--

INSERT INTO `activity_logs` (`id`, `tenant_id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES
(1, NULL, 1, 'login', 'User admin logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-10 20:26:39'),
(2, 2, 3, 'login', 'User ilham logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', '2025-11-10 20:29:19'),
(3, 3, 4, 'login', 'User hakiki logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', '2025-11-10 20:33:58'),
(4, 1, 2, 'login', 'User manager logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', '2025-11-10 20:52:33'),
(5, 2, 3, 'login', 'User ilham logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', '2025-11-10 21:11:10'),
(6, 3, 4, 'login', 'User hakiki logged in', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', '2025-11-10 21:12:33');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `tenant_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `tenant_id`, `name`, `description`, `created_at`) VALUES
(1, 1, 'Elektronik', 'Produk elektronik dan gadget', '2025-11-10 20:26:08'),
(2, 1, 'Pakaian', 'Pakaian pria, wanita, dan anak', '2025-11-10 20:26:08'),
(3, 1, 'Makanan & Minuman', 'Makanan dan minuman', '2025-11-10 20:26:08'),
(4, 1, 'Aksesoris', 'Aksesoris dan perlengkapan', '2025-11-10 20:26:08'),
(5, 1, 'Lainnya', 'Kategori lainnya', '2025-11-10 20:26:08'),
(6, 2, 'Elektronik', 'Produk elektronik dan gadget', '2025-11-10 20:28:51'),
(7, 2, 'Pakaian', 'Pakaian pria, wanita, dan anak', '2025-11-10 20:28:51'),
(8, 2, 'Makanan', 'Makanan dan minuman', '2025-11-10 20:28:51'),
(9, 2, 'Aksesoris', 'Aksesoris dan perlengkapan', '2025-11-10 20:28:51'),
(10, 2, 'Lainnya', 'Kategori lainnya', '2025-11-10 20:28:51'),
(11, 3, 'Elektronik', 'Produk elektronik dan gadget', '2025-11-10 20:33:37'),
(12, 3, 'Pakaian', 'Pakaian pria, wanita, dan anak', '2025-11-10 20:33:37'),
(13, 3, 'Makanan', 'Makanan dan minuman', '2025-11-10 20:33:37'),
(14, 3, 'Aksesoris', 'Aksesoris dan perlengkapan', '2025-11-10 20:33:37'),
(15, 3, 'Lainnya', 'Kategori lainnya', '2025-11-10 20:33:37');

-- --------------------------------------------------------

--
-- Table structure for table `customers`
--

CREATE TABLE `customers` (
  `id` int(11) NOT NULL,
  `tenant_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `total_purchases` decimal(15,2) DEFAULT 0.00,
  `loyalty_points` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `expenses`
--

CREATE TABLE `expenses` (
  `id` int(11) NOT NULL,
  `tenant_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `category` varchar(100) NOT NULL,
  `description` text NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `payment_method` enum('cash','card','transfer','other') DEFAULT 'cash',
  `receipt_number` varchar(100) DEFAULT NULL,
  `expense_date` date NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `tenant_id` int(11) NOT NULL,
  `category_id` int(11) DEFAULT NULL,
  `supplier_id` int(11) DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `barcode` varchar(100) DEFAULT NULL,
  `price` decimal(15,2) NOT NULL DEFAULT 0.00,
  `cost_price` decimal(15,2) NOT NULL DEFAULT 0.00,
  `stock` int(11) NOT NULL DEFAULT 0,
  `min_stock` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `tenant_id`, `category_id`, `supplier_id`, `name`, `barcode`, `price`, `cost_price`, `stock`, `min_stock`, `created_at`, `updated_at`) VALUES
(1, 1, 1, NULL, 'Produk A', '1001', '50000.00', '40000.00', 100, 10, '2025-11-10 20:26:08', '2025-11-10 20:26:08'),
(2, 1, 1, NULL, 'Produk B', '1002', '75000.00', '60000.00', 50, 5, '2025-11-10 20:26:08', '2025-11-10 20:26:08'),
(3, 1, 1, NULL, 'Produk C', '1003', '100000.00', '80000.00', 75, 10, '2025-11-10 20:26:08', '2025-11-10 20:26:08'),
(4, 2, 7, 3, 'Kemeja Pria', '1291839', '200000.00', '180000.00', 9, 1, '2025-11-10 20:31:11', '2025-11-10 20:31:53'),
(5, 3, 12, 4, 'Kaos Oversize', '273247', '60000.00', '50000.00', 9, 1, '2025-11-10 20:35:30', '2025-11-10 20:35:46'),
(6, 3, 1, 1, 'Smartphone Samsung A15', '89972155510', '2500000.00', '2000000.00', 50, 5, '2025-11-10 21:14:07', '2025-11-10 21:14:07'),
(7, 3, 1, 1, 'TV LED 32 Inch Sharp', '89972155511', '2800000.00', '2300000.00', 25, 3, '2025-11-10 21:14:07', '2025-11-10 21:14:07'),
(8, 3, 1, 1, 'Laptop ASUS X441BA', '89972155512', '6500000.00', '5500000.00', 15, 2, '2025-11-10 21:14:07', '2025-11-10 21:14:07'),
(9, 3, 1, 1, 'Kipas Angin Cosmos', '89972155513', '350000.00', '250000.00', 100, 10, '2025-11-10 21:14:07', '2025-11-10 21:14:07'),
(10, 3, 1, 1, 'Rice Cooker Philips', '89972155514', '450000.00', '350000.00', 75, 8, '2025-11-10 21:14:07', '2025-11-10 21:14:07'),
(11, 3, 1, 1, 'Blender Miyako', '89972155515', '280000.00', '200000.00', 60, 6, '2025-11-10 21:14:07', '2025-11-10 21:14:07'),
(12, 3, 2, 2, 'Kaos Polos Cotton Combed', '89972155516', '75000.00', '45000.00', 200, 20, '2025-11-10 21:14:07', '2025-11-10 21:14:07'),
(13, 3, 2, 2, 'Celana Jeans Levi\'s', '89972155517', '350000.00', '250000.00', 80, 10, '2025-11-10 21:14:07', '2025-11-10 21:14:07'),
(14, 3, 2, 2, 'Kemeja Flanel Pria', '89972155518', '150000.00', '100000.00', 120, 15, '2025-11-10 21:14:07', '2025-11-10 21:14:07'),
(15, 3, 2, 2, 'Dress Wanita Muslimah', '89972155519', '280000.00', '180000.00', 60, 8, '2025-11-10 21:14:07', '2025-11-10 21:14:07'),
(16, 3, 2, 2, 'Jaket Hoodie Unisex', '89972155520', '220000.00', '150000.00', 90, 12, '2025-11-10 21:14:07', '2025-11-10 21:14:07'),
(17, 3, 2, 2, 'Rok Span Dewasa', '89972155521', '120000.00', '80000.00', 150, 18, '2025-11-10 21:14:07', '2025-11-10 21:14:07'),
(18, 3, 3, 3, 'Beras Ramos 5kg', '89972155522', '65000.00', '55000.00', 299, 30, '2025-11-10 21:14:07', '2025-11-10 21:40:56'),
(19, 3, 3, 3, 'Minyak Goreng Bimoli 2L', '89972155523', '32000.00', '26000.00', 249, 25, '2025-11-10 21:14:07', '2025-11-10 21:14:46'),
(20, 3, 3, 3, 'Gula Gulaku 1kg', '89972155524', '15000.00', '12000.00', 180, 20, '2025-11-10 21:14:07', '2025-11-10 21:14:07'),
(21, 3, 3, 3, 'Teh Celup Sariwangi', '89972155525', '12000.00', '9000.00', 200, 22, '2025-11-10 21:14:07', '2025-11-10 21:14:07'),
(22, 3, 3, 3, 'Kopi Kapal Api 200gr', '89972155526', '18000.00', '14000.00', 150, 15, '2025-11-10 21:14:07', '2025-11-10 21:14:07'),
(23, 3, 3, 3, 'Susu Ultra Milk 1L', '89972155527', '16000.00', '13000.00', 120, 12, '2025-11-10 21:14:07', '2025-11-10 21:14:07'),
(24, 3, 4, 4, 'Tas Ransel Wanita', '89972155528', '180000.00', '120000.00', 70, 8, '2025-11-10 21:14:07', '2025-11-10 21:14:07'),
(25, 3, 4, 4, 'Dompet Kulit Pria', '89972155529', '220000.00', '160000.00', 50, 6, '2025-11-10 21:14:07', '2025-11-10 21:14:07'),
(26, 3, 4, 4, 'Jam Tangan Casio', '89972155530', '450000.00', '350000.00', 30, 4, '2025-11-10 21:14:07', '2025-11-10 21:14:07'),
(27, 3, 4, 4, 'Kacamata Ray-Ban', '89972155531', '850000.00', '650000.00', 20, 3, '2025-11-10 21:14:07', '2025-11-10 21:14:07'),
(28, 3, 4, 4, 'Kalung Silver 925', '89972155532', '320000.00', '220000.00', 40, 5, '2025-11-10 21:14:07', '2025-11-10 21:14:07'),
(29, 3, 4, 4, 'Gelang Kayu Ukir', '89972155533', '85000.00', '50000.00', 100, 10, '2025-11-10 21:14:07', '2025-11-10 21:14:07'),
(30, 3, 5, 5, 'Panci Stainless 24cm', '89972155534', '120000.00', '80000.00', 80, 8, '2025-11-10 21:14:07', '2025-11-10 21:14:07'),
(31, 3, 5, 5, 'Wajan Teflon Royal', '89972155535', '95000.00', '65000.00', 90, 9, '2025-11-10 21:14:07', '2025-11-10 21:14:07'),
(32, 3, 5, 5, 'Sapu Lidi Premium', '89972155536', '25000.00', '15000.00', 150, 15, '2025-11-10 21:14:07', '2025-11-10 21:14:07'),
(33, 3, 5, 5, 'Ember Plastik 20L', '89972155537', '35000.00', '22000.00', 120, 12, '2025-11-10 21:14:07', '2025-11-10 21:14:07'),
(34, 3, 5, 5, 'Keset Karet Motif', '89972155538', '28000.00', '18000.00', 100, 10, '2025-11-10 21:14:07', '2025-11-10 21:14:07'),
(35, 3, 5, 5, 'Tikar Plastik Roll', '89972155539', '45000.00', '30000.00', 60, 6, '2025-11-10 21:14:07', '2025-11-10 21:14:07'),
(36, 3, 12, 9, 'Kaos Oversize', '42920901', '55000.00', '50000.00', 10, 1, '2025-11-10 21:18:23', '2025-11-10 21:18:23');

-- --------------------------------------------------------

--
-- Table structure for table `returns`
--

CREATE TABLE `returns` (
  `id` int(11) NOT NULL,
  `tenant_id` int(11) NOT NULL,
  `transaction_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `reason` varchar(255) NOT NULL,
  `notes` text DEFAULT NULL,
  `refund_amount` decimal(15,2) NOT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `processed_by` int(11) DEFAULT NULL,
  `return_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `suppliers`
--

CREATE TABLE `suppliers` (
  `id` int(11) NOT NULL,
  `tenant_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `contact_person` varchar(255) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `suppliers`
--

INSERT INTO `suppliers` (`id`, `tenant_id`, `name`, `contact_person`, `phone`, `address`, `created_at`) VALUES
(1, 1, 'PT. Supplier A', 'Budi', '021-111111', 'Jakarta', '2025-11-10 20:26:08'),
(2, 1, 'PT. Supplier B', 'Andi', '021-222222', 'Bandung', '2025-11-10 20:26:08'),
(3, 2, 'maju jaya', 'hihi', '13213123', 'kelapa dua', '2025-11-10 20:29:52'),
(4, 3, 'jaya abadi', 'abadi', '121323929', 'Bogor', '2025-11-10 20:34:37'),
(5, 3, 'PT. Elektronik Maju Jaya', 'Budi Santoso', '021-1234567', 'Jl. Sudirman No. 123, Jakarta', '2025-11-10 21:10:54'),
(6, 3, 'CV. Fashion Indonesia', 'Sari Dewi', '021-2345678', 'Jl. Thamrin No. 45, Jakarta', '2025-11-10 21:10:54'),
(7, 3, 'UD. Sembako Murah', 'Ahmad Hasan', '021-3456789', 'Jl. Pasar Baru No. 67, Jakarta', '2025-11-10 21:10:54'),
(8, 3, 'PT. Alat Tulis Mandiri', 'Dewi Lestari', '021-4567890', 'Jl. Gajah Mada No. 89, Jakarta', '2025-11-10 21:10:54'),
(9, 3, 'CV. Perabot Rumah Tangga', 'Joko Widodo', '021-5678901', 'Jl. Hayam Wuruk No. 12, Jakarta', '2025-11-10 21:10:54'),
(10, 3, 'PT. Kosmetik Sehat', 'Maya Sari', '021-6789012', 'Jl. Gatot Subroto No. 34, Jakarta', '2025-11-10 21:10:54'),
(11, 3, 'UD. Mainan Anak', 'Rina Melati', '021-7890123', 'Jl. Rasuna Said No. 56, Jakarta', '2025-11-10 21:10:54'),
(12, 3, 'CV. Bahan Bangunan', 'Hendra Kurniawan', '021-8901234', 'Jl. Casablanca No. 78, Jakarta', '2025-11-10 21:10:54'),
(13, 3, 'PT. Olahraga Sehat', 'Fajar Ramadan', '021-9012345', 'Jl. Kuningan No. 90, Jakarta', '2025-11-10 21:10:54'),
(14, 3, 'UD. Kebutuhan Bayi', 'Linda Hartati', '021-0123456', 'Jl. Kemang No. 11, Jakarta', '2025-11-10 21:10:54');

-- --------------------------------------------------------

--
-- Table structure for table `tenants`
--

CREATE TABLE `tenants` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `settings` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `tenants`
--

INSERT INTO `tenants` (`id`, `name`, `email`, `phone`, `address`, `settings`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Cabang Utama', 'admin@posonline.com', '021-123456', 'Jl. Contoh No. 123, Jakarta', '{\"receipt_header\":\"TOKO ABC UTAMA\",\"receipt_footer\":\"Terima kasih atas kunjungan Anda\",\"tax_enabled\":false,\"tax_rate\":0}', 1, '2025-11-10 20:26:08', '2025-11-10 20:26:08'),
(2, 'Cabang 2', 'ilham@gmail.com', '23432432', 'kelapa dua', '{\"receipt_header\":\"Cabang 2\",\"receipt_footer\":\"Terima kasih atas kunjungan Anda\",\"tax_enabled\":false,\"tax_rate\":0,\"currency\":\"IDR\",\"timezone\":\"Asia\\/Jakarta\"}', 1, '2025-11-10 20:28:51', '2025-11-10 20:28:51'),
(3, 'Cabang 3', 'hakiki@gmail.com', '2424131', 'sukabumi', '{\"receipt_header\":\"Cabang 3\",\"receipt_footer\":\"Terima kasih atas kunjungan Anda\",\"tax_enabled\":false,\"tax_rate\":0,\"currency\":\"IDR\",\"timezone\":\"Asia\\/Jakarta\"}', 1, '2025-11-10 20:33:37', '2025-11-10 20:33:37');

-- --------------------------------------------------------

--
-- Table structure for table `tenant_registrations`
--

CREATE TABLE `tenant_registrations` (
  `id` int(11) NOT NULL,
  `company_name` varchar(255) NOT NULL,
  `owner_name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(50) NOT NULL,
  `address` text NOT NULL,
  `username` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `verification_code` varchar(10) NOT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `approved_at` timestamp NULL DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `tenant_registrations`
--

INSERT INTO `tenant_registrations` (`id`, `company_name`, `owner_name`, `email`, `phone`, `address`, `username`, `password_hash`, `verification_code`, `status`, `approved_at`, `approved_by`, `notes`, `created_at`) VALUES
(1, 'Cabang 2', 'Ilham', 'ilham@gmail.com', '23432432', 'kelapa dua', 'ilham', '$2y$10$giNrkaMCud4/wmSn7gGtoOvmZfniGuzy7/ULjymvawbR0ApZbmeeK', '2F602A', 'approved', '2025-11-10 20:28:51', 1, 'Disetujui oleh admin. Tenant ID: 2, User ID: 3', '2025-11-10 20:28:41'),
(2, 'Cabang 3', 'hakiki', 'hakiki@gmail.com', '2424131', 'sukabumi', 'hakiki', '$2y$10$LIEoBm3IpOzUyDeNZp.z0.2GoorI0SXqFdGhU5OHg8CX85r6XSNEG', '2E4E93', 'approved', '2025-11-10 20:33:37', 1, 'Disetujui oleh admin. Tenant ID: 3, User ID: 4', '2025-11-10 20:33:29');

-- --------------------------------------------------------

--
-- Table structure for table `transactions`
--

CREATE TABLE `transactions` (
  `id` int(11) NOT NULL,
  `tenant_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `transaction_code` varchar(50) NOT NULL,
  `transaction_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `total_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `cash_paid` decimal(15,2) NOT NULL DEFAULT 0.00,
  `change_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `transactions`
--

INSERT INTO `transactions` (`id`, `tenant_id`, `user_id`, `transaction_code`, `transaction_date`, `total_amount`, `cash_paid`, `change_amount`, `created_at`) VALUES
(1, 2, 3, 'TRX-20251110-315', '2025-11-10 20:31:53', '200000.00', '200000.00', '0.00', '2025-11-10 20:31:53'),
(2, 3, 4, 'TRX-20251110-499', '2025-11-10 20:35:46', '60000.00', '100000.00', '40000.00', '2025-11-10 20:35:46'),
(3, 3, 4, 'TRX-20251110-487', '2025-11-10 21:14:46', '32000.00', '50000.00', '18000.00', '2025-11-10 21:14:46'),
(4, 3, 4, 'TRX-20251110-210', '2025-11-10 21:40:56', '65000.00', '100000.00', '35000.00', '2025-11-10 21:40:56');

-- --------------------------------------------------------

--
-- Table structure for table `transaction_details`
--

CREATE TABLE `transaction_details` (
  `id` int(11) NOT NULL,
  `transaction_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `price` decimal(15,2) NOT NULL,
  `subtotal` decimal(15,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `transaction_details`
--

INSERT INTO `transaction_details` (`id`, `transaction_id`, `product_id`, `quantity`, `price`, `subtotal`) VALUES
(1, 1, 4, 1, '200000.00', '200000.00'),
(2, 2, 5, 1, '60000.00', '60000.00'),
(3, 3, 19, 1, '32000.00', '32000.00'),
(4, 4, 18, 1, '65000.00', '65000.00');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `tenant_id` int(11) DEFAULT NULL,
  `username` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `role` enum('admin','manager','cashier') NOT NULL DEFAULT 'cashier',
  `is_active` tinyint(1) DEFAULT 1,
  `last_login` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `tenant_id`, `username`, `password`, `name`, `role`, `is_active`, `last_login`, `created_at`, `updated_at`) VALUES
(1, NULL, 'admin', '$2y$10$FI1pn30K6ZviGlraPDIII.Ms8KqCTP8Pw3lrJB/z3DVufCNuJCwIa', 'Administrator Global', 'admin', 1, '2025-11-10 20:26:39', '2025-11-10 20:26:08', '2025-11-10 20:26:39'),
(2, 1, 'manager', '$2y$10$poOAyC6Upiy7zgjds4oTXuh7cav.fFaalPdHniGaa0yPGljKBa6G.', 'Manager Cabang Utama', 'manager', 1, '2025-11-10 20:52:33', '2025-11-10 20:26:08', '2025-11-10 20:52:33'),
(3, 2, 'ilham', '$2y$10$giNrkaMCud4/wmSn7gGtoOvmZfniGuzy7/ULjymvawbR0ApZbmeeK', 'Ilham', 'manager', 1, '2025-11-10 21:11:10', '2025-11-10 20:28:51', '2025-11-10 21:11:10'),
(4, 3, 'hakiki', '$2y$10$LIEoBm3IpOzUyDeNZp.z0.2GoorI0SXqFdGhU5OHg8CX85r6XSNEG', 'hakiki', 'manager', 1, '2025-11-10 21:12:33', '2025-11-10 20:33:37', '2025-11-10 21:12:33');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_tenant_id` (`tenant_id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_action` (`action`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_tenant_id` (`tenant_id`);

--
-- Indexes for table `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_tenant_id` (`tenant_id`);

--
-- Indexes for table `expenses`
--
ALTER TABLE `expenses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_tenant_id` (`tenant_id`),
  ADD KEY `idx_expense_date` (`expense_date`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_tenant_id` (`tenant_id`),
  ADD KEY `idx_category_id` (`category_id`),
  ADD KEY `idx_supplier_id` (`supplier_id`),
  ADD KEY `idx_barcode` (`barcode`);

--
-- Indexes for table `returns`
--
ALTER TABLE `returns`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_tenant_id` (`tenant_id`),
  ADD KEY `idx_transaction_id` (`transaction_id`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `suppliers`
--
ALTER TABLE `suppliers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_tenant_id` (`tenant_id`);

--
-- Indexes for table `tenants`
--
ALTER TABLE `tenants`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_is_active` (`is_active`);

--
-- Indexes for table `tenant_registrations`
--
ALTER TABLE `tenant_registrations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_email` (`email`);

--
-- Indexes for table `transactions`
--
ALTER TABLE `transactions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_transaction_code` (`transaction_code`),
  ADD KEY `idx_tenant_id` (`tenant_id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_transaction_date` (`transaction_date`);

--
-- Indexes for table `transaction_details`
--
ALTER TABLE `transaction_details`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_transaction_id` (`transaction_id`),
  ADD KEY `idx_product_id` (`product_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_username` (`username`),
  ADD KEY `idx_tenant_id` (`tenant_id`),
  ADD KEY `idx_role` (`role`),
  ADD KEY `idx_is_active` (`is_active`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `customers`
--
ALTER TABLE `customers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `expenses`
--
ALTER TABLE `expenses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- AUTO_INCREMENT for table `returns`
--
ALTER TABLE `returns`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `suppliers`
--
ALTER TABLE `suppliers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `tenants`
--
ALTER TABLE `tenants`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `tenant_registrations`
--
ALTER TABLE `tenant_registrations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `transactions`
--
ALTER TABLE `transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `transaction_details`
--
ALTER TABLE `transaction_details`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `categories`
--
ALTER TABLE `categories`
  ADD CONSTRAINT `fk_categories_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `customers`
--
ALTER TABLE `customers`
  ADD CONSTRAINT `fk_customers_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `expenses`
--
ALTER TABLE `expenses`
  ADD CONSTRAINT `fk_expenses_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_products_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_products_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `returns`
--
ALTER TABLE `returns`
  ADD CONSTRAINT `fk_returns_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_returns_transaction` FOREIGN KEY (`transaction_id`) REFERENCES `transactions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `suppliers`
--
ALTER TABLE `suppliers`
  ADD CONSTRAINT `fk_suppliers_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `transactions`
--
ALTER TABLE `transactions`
  ADD CONSTRAINT `fk_transactions_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_transactions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `transaction_details`
--
ALTER TABLE `transaction_details`
  ADD CONSTRAINT `fk_transaction_details_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  ADD CONSTRAINT `fk_transaction_details_transaction` FOREIGN KEY (`transaction_id`) REFERENCES `transactions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
