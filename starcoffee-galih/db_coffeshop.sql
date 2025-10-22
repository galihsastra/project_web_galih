-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 22 Okt 2025 pada 03.13
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_coffeshop`
--

DELIMITER $$
--
-- Prosedur
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_create_order` (IN `p_id_customer` INT, IN `p_alamat_pengiriman` TEXT, IN `p_metode_pembayaran` VARCHAR(50), OUT `p_id_order` INT)   BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;
    
    START TRANSACTION;
    
    INSERT INTO orders (id_customer, alamat_pengiriman, metode_pembayaran, total_harga)
    VALUES (p_id_customer, p_alamat_pengiriman, p_metode_pembayaran, 0);
    
    SET p_id_order = LAST_INSERT_ID();
    
    COMMIT;
END$$

--
-- Fungsi
--
CREATE DEFINER=`root`@`localhost` FUNCTION `fn_calculate_order_total` (`p_id_order` INT) RETURNS DECIMAL(12,2) DETERMINISTIC READS SQL DATA BEGIN
    DECLARE v_total DECIMAL(12,2) DEFAULT 0;
    
    SELECT COALESCE(SUM(subtotal), 0) INTO v_total
    FROM order_items
    WHERE id_order = p_id_order;
    
    RETURN v_total;
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Struktur dari tabel `admin`
--

CREATE TABLE `admin` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `admin`
--

INSERT INTO `admin` (`id`, `username`, `password`, `nama_lengkap`, `email`, `created_at`) VALUES
(1, 'galih', '1', 'galih', 'galihsastra.com', '2025-10-13 04:25:28');

-- --------------------------------------------------------

--
-- Struktur dari tabel `category`
--

CREATE TABLE `category` (
  `id_category` int(11) NOT NULL,
  `nama_category` varchar(100) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `category`
--

INSERT INTO `category` (`id_category`, `nama_category`, `deskripsi`, `created_at`) VALUES
(1, 'Hot Coffee', 'Berbagai macam kopi panas dengan cita rasa terbaik', '2025-09-23 03:34:40'),
(2, 'Cold Coffee', 'Minuman kopi dingin yang menyegarkan', '2025-09-23 03:34:40'),
(3, 'Non Coffee', 'Minuman non kopi seperti teh, coklat, dll', '2025-09-23 03:34:40'),
(4, 'Snacks', 'Makanan ringan pendamping kopi', '2025-09-23 03:34:40'),
(5, 'Pastry', 'Kue dan roti segar', '2025-09-23 03:34:40');

-- --------------------------------------------------------

--
-- Struktur dari tabel `customer`
--

CREATE TABLE `customer` (
  `id_customer` int(11) NOT NULL,
  `username` varchar(50) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `nama_customer` varchar(255) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `telepon` varchar(20) DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `customer`
--

INSERT INTO `customer` (`id_customer`, `username`, `password`, `nama_customer`, `email`, `telepon`, `alamat`, `created_at`) VALUES
(10, 'sastra', 'sastra123', 'sastra', 'sastralaptop@gmail.com', '', 'pojok', '2025-10-14 01:05:14'),
(11, 'galihsastra', 'galihsastra123', 'galihsastra', 'galihsastra@gmail.com', '081230458382', 'kediri', '2025-10-14 01:39:21');

-- --------------------------------------------------------

--
-- Struktur dari tabel `detail_pesanan`
--

CREATE TABLE `detail_pesanan` (
  `id_detail` int(11) NOT NULL,
  `id_produk` int(11) NOT NULL,
  `id_ringkas` int(11) NOT NULL,
  `jumlah_beli` int(11) NOT NULL,
  `total_harga` decimal(10,0) NOT NULL,
  `harga_satuan` decimal(10,0) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `detail_pesanan`
--

INSERT INTO `detail_pesanan` (`id_detail`, `id_produk`, `id_ringkas`, `jumlah_beli`, `total_harga`, `harga_satuan`) VALUES
(4, 1, 3, 1, 25000, 25000),
(5, 5, 3, 1, 23000, 23000),
(6, 3, 3, 2, 60000, 30000),
(7, 4, 3, 2, 50000, 25000),
(8, 2, 3, 1, 30000, 30000),
(9, 8, 3, 1, 20000, 20000),
(10, 7, 3, 1, 50000, 50000),
(11, 9, 3, 1, 15000, 15000),
(12, 1, 4, 1, 25000, 25000),
(13, 2, 4, 1, 30000, 30000);

-- --------------------------------------------------------

--
-- Struktur dari tabel `payment`
--

CREATE TABLE `payment` (
  `id_payment` int(11) NOT NULL,
  `id_order` int(11) DEFAULT NULL,
  `jumlah_bayar` decimal(12,2) NOT NULL,
  `metode_pembayaran` varchar(50) NOT NULL,
  `status_payment` enum('pending','paid','failed','refunded') DEFAULT 'pending',
  `tanggal_bayar` timestamp NULL DEFAULT NULL,
  `bukti_transfer` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `produk`
--

CREATE TABLE `produk` (
  `id_produk` int(11) NOT NULL,
  `nama_produk` varchar(50) NOT NULL,
  `harga_produk` decimal(10,0) NOT NULL,
  `jumlah_stok` int(11) NOT NULL,
  `identitas_produk` text DEFAULT NULL,
  `foto_produk` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `produk`
--

INSERT INTO `produk` (`id_produk`, `nama_produk`, `harga_produk`, `jumlah_stok`, `identitas_produk`, `foto_produk`) VALUES
(1, 'ICED COFFEE MOCHA', 25000, 99, 'Perpaduan sempurna antara kopi, cokelat, dan kesegaran, cocok untuk dinikmati dengan es batu.', 'product_1760328824_68ec7c784a34c.png'),
(2, 'COFFEE WITH CREAM', 30000, 99, 'Kopi klasik yang dipadukan dengan lembutnya krim, menambah kenikmatan dalam setiap tegukan.', NULL),
(3, 'CAPPUCINO COFFEE', 30000, 99, 'Capuccino dengan aroma khas dan foam yang menggoda, cocok untuk segala suasana.', NULL),
(4, 'COFFEE WITH MILK', 25000, 99, 'Kopi susu dengan rasa seimbang, bikin harimu lebih hangat.', NULL),
(5, 'CLASSIC ICED COFFEE', 23000, 99, 'Kesejukan klasik kopi dingin yang tak pernah salah untuk menemani hari Anda.', NULL),
(6, 'COFFEE COFFEE FRAPPE', 25000, 99, 'Minuman es kopi blend yang creamy dan menyegarkan, cocok di cuaca panas.', NULL),
(7, 'COCOLATECAKE', 50000, 99, 'Sayap ayam renyah dengan bumbu pedas menggiurkan. Siap menemani waktu santaimu.', NULL),
(8, 'DONUT\'S CREAMY', 20000, 99, 'Cheesecake lembut dan mewah, mensyapsakan di lidah. Topping lezat di atasnya.', NULL),
(9, 'SANDWICH', 15000, 99, 'Roti panggang klasik dengan topping pilihan, cocok untuk sarapan.', NULL),
(15, 'kopi sastra', 30000, 999, 'enak', 'product_1760406137_68edaa79a5075.png');

-- --------------------------------------------------------

--
-- Struktur dari tabel `ringkas_pesanan`
--

CREATE TABLE `ringkas_pesanan` (
  `id_ringkas` int(11) NOT NULL,
  `nama_customer` varchar(50) NOT NULL,
  `alamat_customer` varchar(255) DEFAULT NULL,
  `metode_pembayaran` enum('tunai','transfer','qris') NOT NULL,
  `waktu_pesan` timestamp NOT NULL DEFAULT current_timestamp(),
  `catatan` text DEFAULT NULL,
  `total_harga` decimal(10,0) NOT NULL,
  `gmail_customer` varchar(50) DEFAULT NULL,
  `status_pesanan` varchar(20) DEFAULT 'pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `ringkas_pesanan`
--

INSERT INTO `ringkas_pesanan` (`id_ringkas`, `nama_customer`, `alamat_customer`, `metode_pembayaran`, `waktu_pesan`, `catatan`, `total_harga`, `gmail_customer`, `status_pesanan`) VALUES
(3, 'sastra', 'biglga', 'tunai', '2025-10-14 01:28:39', 'bba', 303030, 'sastra@gmail.com', 'pending'),
(4, 'sastra', 'o;hpuef', 'tunai', '2025-10-14 01:30:18', 'jblaibiudb', 61050, 'sastra@gmail.com', 'pending');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indeks untuk tabel `category`
--
ALTER TABLE `category`
  ADD PRIMARY KEY (`id_category`);

--
-- Indeks untuk tabel `customer`
--
ALTER TABLE `customer`
  ADD PRIMARY KEY (`id_customer`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indeks untuk tabel `detail_pesanan`
--
ALTER TABLE `detail_pesanan`
  ADD PRIMARY KEY (`id_detail`) USING BTREE,
  ADD KEY `id_produk` (`id_produk`),
  ADD KEY `id_ringkas` (`id_ringkas`);

--
-- Indeks untuk tabel `payment`
--
ALTER TABLE `payment`
  ADD PRIMARY KEY (`id_payment`),
  ADD KEY `id_order` (`id_order`),
  ADD KEY `idx_payment_status` (`status_payment`);

--
-- Indeks untuk tabel `produk`
--
ALTER TABLE `produk`
  ADD PRIMARY KEY (`id_produk`) USING BTREE;

--
-- Indeks untuk tabel `ringkas_pesanan`
--
ALTER TABLE `ringkas_pesanan`
  ADD PRIMARY KEY (`id_ringkas`) USING BTREE;

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `admin`
--
ALTER TABLE `admin`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT untuk tabel `category`
--
ALTER TABLE `category`
  MODIFY `id_category` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT untuk tabel `customer`
--
ALTER TABLE `customer`
  MODIFY `id_customer` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT untuk tabel `detail_pesanan`
--
ALTER TABLE `detail_pesanan`
  MODIFY `id_detail` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT untuk tabel `payment`
--
ALTER TABLE `payment`
  MODIFY `id_payment` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `produk`
--
ALTER TABLE `produk`
  MODIFY `id_produk` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT untuk tabel `ringkas_pesanan`
--
ALTER TABLE `ringkas_pesanan`
  MODIFY `id_ringkas` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `detail_pesanan`
--
ALTER TABLE `detail_pesanan`
  ADD CONSTRAINT `detail_pesanan_ibfk_1` FOREIGN KEY (`id_produk`) REFERENCES `produk` (`id_produk`),
  ADD CONSTRAINT `detail_pesanan_ibfk_2` FOREIGN KEY (`id_ringkas`) REFERENCES `ringkas_pesanan` (`id_ringkas`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
