-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Apr 08, 2026 at 07:51 AM
-- Server version: 8.0.30
-- PHP Version: 8.3.26

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_tiket_konser`
--

DELIMITER $$
--
-- Procedures
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `hapus_tiket` (IN `p_id_tiket` INT, OUT `p_result` VARCHAR(100))   BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN 
        ROLLBACK; 
        SET p_result = 'ERROR: Gagal menghapus tiket.'; 
    END;

    START TRANSACTION;

    IF NOT EXISTS (SELECT 1 FROM tiket WHERE id_tiket = p_id_tiket) THEN
        SET p_result = 'ERROR: Tiket tidak ditemukan.'; 
        ROLLBACK;
    
    ELSEIF EXISTS (SELECT 1 FROM detail_transaksi WHERE id_tiket = p_id_tiket) THEN
        SET p_result = 'ERROR: Tiket tidak dapat dihapus karena sudah ada transaksi.'; 
        ROLLBACK;
    
    ELSE
        DELETE FROM tiket WHERE id_tiket = p_id_tiket;
        SET p_result = CONCAT('SUCCESS: Tiket ID ', p_id_tiket, ' berhasil dihapus.');
        COMMIT;
    END IF;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `listRiwayatbyID` (IN `user_id` INT)   BEGIN
SELECT tr.id_transaksi, dt.jumlah_tiket, tr.total_harga, tr.tanggal, 
           k.nama as nama_konser, t.kategori 
    FROM transaksi tr
    JOIN detail_transaksi dt ON dt.id_transaksi = tr.id_transaksi
    JOIN tiket t ON t.id_tiket = dt.id_tiket
    JOIN konser k ON k.id_konser = t.id_konser
    WHERE tr.id_user = user_id
    ORDER BY tr.tanggal DESC;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_detail_transaksi` (IN `p_id_transaksi` VARCHAR(250), IN `p_id_tiket` INT, IN `p_harga_satuan` INT, IN `p_qty` INT)   BEGIN
    INSERT INTO detail_transaksi(id_transaksi, id_tiket, harga_satuan, jumlah_tiket)
    VALUES (p_id_transaksi, p_id_tiket, p_harga_satuan, p_qty);
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_transaksi` (IN `p_id_transaksi` VARCHAR(200), IN `p_id_user` INT, IN `p_qty` INT, IN `p_total_harga` INT)   BEGIN
    INSERT INTO transaksi(id_transaksi, id_user, jumlah_tiket, total_harga, tanggal) 
    VALUES (p_id_transaksi, p_id_user, p_qty, p_total_harga, NOW());
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `tambahTransaksi` (IN `p_id_user` INT, IN `p_id_tiket` INT, IN `p_jumlah_tiket` INT, IN `p_total_harga` INT)   BEGIN
    DECLARE v_id_transaksi INT;
    DECLARE v_harga_satuan INT;

    -- 1. Ambil harga satuan dari tabel tiket
    SELECT harga INTO v_harga_satuan FROM tiket WHERE id_tiket = p_id_tiket;

    -- 2. Insert ke tabel transaksi utama 
    -- (Asumsi di tabel transaksi utama kamu juga ada kolom jumlah_tiket)
    INSERT INTO transaksi (id_user, jumlah_tiket, total_harga, tanggal)
    VALUES (p_id_user, p_jumlah_tiket, p_total_harga, NOW());

    -- 3. Ambil ID Transaksi yang baru dibuat
    SET v_id_transaksi = LAST_INSERT_ID();

    -- 4. Insert ke tabel detail_transaksi 
    -- (NAH! DI SINI KITA TAMBAHKAN jumlah_tiket AGAR TIDAK ERROR LAGI)
    INSERT INTO detail_transaksi (id_transaksi, id_tiket, harga_satuan, jumlah_tiket)
    VALUES (v_id_transaksi, p_id_tiket, v_harga_satuan, p_jumlah_tiket);
    
    -- 5. Kurangi stok tiket
    UPDATE tiket SET stok = stok - p_jumlah_tiket WHERE id_tiket = p_id_tiket;

END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `tambah_tiket` (IN `p_id_konser` INT, IN `p_kategori` VARCHAR(50), IN `p_harga` DECIMAL(12,2), IN `p_stok` INT, OUT `p_result` VARCHAR(100))   BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN ROLLBACK; SET p_result = 'ERROR: Gagal menambahkan tiket.'; END;
    START TRANSACTION;
    IF NOT EXISTS (SELECT 1 FROM konser WHERE id_konser = p_id_konser) THEN
        SET p_result = 'ERROR: Konser tidak ditemukan.'; ROLLBACK;
    ELSEIF p_harga < 0 THEN SET p_result = 'ERROR: Harga tidak boleh negatif.'; ROLLBACK;
    ELSEIF p_stok  < 0 THEN SET p_result = 'ERROR: Stok tidak boleh negatif.';  ROLLBACK;
    ELSE
        INSERT INTO tiket (id_konser, kategori, harga, stok)
        VALUES (p_id_konser, p_kategori, p_harga, p_stok);
        SET p_result = CONCAT('SUCCESS: Tiket berhasil ditambahkan. ID = ', LAST_INSERT_ID());
        COMMIT;
    END IF;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `tampil_tiket` (IN `p_id_tiket` INT, IN `p_id_konser` INT)   BEGIN
    IF p_id_tiket IS NOT NULL THEN
        SELECT t.id_tiket, t.id_konser, k.nama AS nama_konser, k.tanggal, k.lokasi,
               t.kategori, t.harga, t.stok,
               CASE WHEN t.stok=0 THEN 'Habis' WHEN t.stok<=10 THEN 'Hampir Habis' ELSE 'Tersedia' END AS status_stok
        FROM tiket t JOIN konser k ON t.id_konser = k.id_konser
        WHERE t.id_tiket = p_id_tiket;
    ELSEIF p_id_konser IS NOT NULL THEN
        SELECT t.id_tiket, t.id_konser, k.nama AS nama_konser, k.tanggal, k.lokasi,
               t.kategori, t.harga, t.stok,
               CASE WHEN t.stok=0 THEN 'Habis' WHEN t.stok<=10 THEN 'Hampir Habis' ELSE 'Tersedia' END AS status_stok
        FROM tiket t JOIN konser k ON t.id_konser = k.id_konser
        WHERE t.id_konser = p_id_konser ORDER BY t.kategori;
    ELSE
        SELECT t.id_tiket, t.id_konser, k.nama AS nama_konser, k.tanggal, k.lokasi,
               t.kategori, t.harga, t.stok,
               CASE WHEN t.stok=0 THEN 'Habis' WHEN t.stok<=10 THEN 'Hampir Habis' ELSE 'Tersedia' END AS status_stok
        FROM tiket t JOIN konser k ON t.id_konser = k.id_konser
        ORDER BY k.tanggal, k.nama, t.kategori;
    END IF;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `update_tiket` (IN `p_id_tiket` INT, IN `p_id_konser` INT, IN `p_kategori` VARCHAR(50), IN `p_harga` DECIMAL(12,2), IN `p_stok` INT, OUT `p_result` VARCHAR(100))   BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN 
        ROLLBACK; 
        SET p_result = 'ERROR: Gagal mengupdate tiket.'; 
    END;

    START TRANSACTION;

    IF NOT EXISTS (SELECT 1 FROM tiket WHERE id_tiket = p_id_tiket) THEN 
        SET p_result = 'ERROR: Tiket tidak ditemukan.'; 
        ROLLBACK;
    
    ELSEIF NOT EXISTS (SELECT 1 FROM konser WHERE id_konser = p_id_konser) THEN 
        SET p_result = 'ERROR: Konser tidak ditemukan.'; 
        ROLLBACK;
    
    ELSEIF p_harga < 0 THEN 
        SET p_result = 'ERROR: Harga tidak boleh negatif.'; 
        ROLLBACK;
    
    ELSEIF p_stok < 0 THEN 
        SET p_result = 'ERROR: Stok tidak boleh negatif.';  
        ROLLBACK;
    
    ELSE
        UPDATE tiket 
        SET id_konser = p_id_konser, 
            kategori = p_kategori, 
            harga = p_harga, 
            stok = p_stok
        WHERE id_tiket = p_id_tiket;
        
        SET p_result = CONCAT('SUCCESS: Tiket ID ', p_id_tiket, ' berhasil diupdate.');
        COMMIT;
    END IF;
END$$

--
-- Functions
--
CREATE DEFINER=`root`@`localhost` FUNCTION `f_harga_setelah_pajak` (`harga_asli` INT) RETURNS INT DETERMINISTIC BEGIN
    RETURN harga_asli + (harga_asli * 10 / 100);
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `detail_transaksi`
--

CREATE TABLE `detail_transaksi` (
  `id_detail` int NOT NULL,
  `id_transaksi` varchar(250) NOT NULL,
  `id_tiket` int NOT NULL,
  `harga_satuan` int UNSIGNED NOT NULL,
  `jumlah_tiket` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `detail_transaksi`
--

INSERT INTO `detail_transaksi` (`id_detail`, `id_transaksi`, `id_tiket`, `harga_satuan`, `jumlah_tiket`) VALUES
(20, 'TRAN4021010', 14, 2500000, 1),
(21, 'TRAN4021010', 22, 25000000, 4),
(22, 'TRAN30567', 14, 2500000, 1),
(23, 'TRAN30567', 22, 25000000, 2),
(24, 'TRAN3265351', 14, 2500000, 2),
(25, 'TRAN3265351', 22, 25000000, 1),
(26, 'TRAN3795111', 11, 11000000, 1),
(27, 'TRAN3795111', 12, 4000000, 1),
(28, 'TRAN398311', 18, 2000000, 1),
(29, 'TRAN9865045', 24, 200000, 5),
(30, 'TRAN8041948', 24, 200000, 5),
(31, 'TRAN7998434', 25, 25000000, 5),
(32, 'TRAN7998434', 26, 25000000, 3),
(33, 'TRAN7998434', 27, 200000, 5),
(34, 'TRAN9186169', 11, 12100000, 1),
(35, 'TRAN9186169', 12, 4400000, 2);

-- --------------------------------------------------------

--
-- Table structure for table `konser`
--

CREATE TABLE `konser` (
  `id_konser` int NOT NULL,
  `nama` varchar(100) NOT NULL,
  `lokasi` varchar(255) NOT NULL,
  `tanggal` date NOT NULL,
  `status` enum('mendatang','selesai','dibatalkan') DEFAULT 'mendatang'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `konser`
--

INSERT INTO `konser` (`id_konser`, `nama`, `lokasi`, `tanggal`, `status`) VALUES
(1, 'Coldplay Music of the Spheres', 'Gelora Bung Karno, Jakarta', '2023-11-15', 'selesai'),
(2, 'Sheila On 7 Tunggu Aku Di', 'Stadion Siliwangi, Bandung', '2024-05-20', 'mendatang'),
(3, 'Ed Sheeran Mathematics Tour', 'JIS, Jakarta', '2024-03-02', 'selesai'),
(4, 'Blackpink Born Pink', 'Gelora Bung Karno, Jakarta', '2023-03-11', 'selesai'),
(5, 'Dewa 19 Pesta Rakyat', 'Stadion Manahan, Solo', '2024-06-15', 'mendatang'),
(6, 'Taylor Swift Eras Tour', 'National Stadium, Singapore', '2024-03-07', 'selesai'),
(7, 'Noah The Final Show', 'Beach City International Stadium, Jakarta', '2023-12-03', 'selesai'),
(8, 'Bruno Mars Live in Jakarta', 'JIS, Jakarta', '2024-09-13', 'mendatang'),
(9, 'Tulus Tur Manusia', 'Candi Prambanan, Yogyakarta', '2024-08-10', 'mendatang'),
(10, 'Paramore South East Asia', 'ICE BSD, Tangerang', '2024-11-25', 'dibatalkan'),
(11, 'serana', 'bandar lampung', '2027-11-15', 'mendatang'),
(12, 'Konser Festival Seni ITB', 'Bandung', '2026-04-30', 'mendatang'),
(13, 'NCT DREAM', 'UNILA', '2027-07-07', 'selesai'),
(14, 'NCT WISH', 'UNILA', '2030-02-10', 'mendatang');

-- --------------------------------------------------------

--
-- Stand-in structure for view `listtransaksiadmin`
-- (See below for the actual view)
--
CREATE TABLE `listtransaksiadmin` (
`id_transaksi` varchar(250)
,`jumlah_tiket` int
,`kategori` varchar(100)
,`nama_konser` varchar(100)
,`nama_pembeli` varchar(150)
,`tanggal` datetime
,`total_harga` decimal(15,2)
);

-- --------------------------------------------------------

--
-- Table structure for table `tiket`
--

CREATE TABLE `tiket` (
  `id_tiket` int NOT NULL,
  `id_konser` int NOT NULL,
  `kategori` varchar(100) NOT NULL,
  `harga` decimal(15,2) NOT NULL,
  `stok` int UNSIGNED NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `tiket`
--

INSERT INTO `tiket` (`id_tiket`, `id_konser`, `kategori`, `harga`, `stok`) VALUES
(11, 1, 'Ultimate Experience (VIP)', '11000000.00', 48),
(12, 1, 'Festival (Standing)', '4000000.00', 4995),
(13, 2, 'Festival A', '750000.00', 2000),
(14, 3, 'CAT 1', '2500000.00', 1496),
(15, 4, 'VIP (Seating)', '3800000.00', 1000),
(16, 5, 'Tribune Barat', '500000.00', 3000),
(18, 7, 'VIP', '2000000.00', 499),
(19, 8, 'Festival B', '1800000.00', 2500),
(20, 9, 'Festival', '350000.00', 3499),
(21, 10, 'Festival', '500000.00', 197),
(22, 3, 'VVVIP', '25000000.00', 193),
(23, 8, 'duduk', '1000.00', 200),
(24, 13, 'VIP', '200000.00', 0),
(25, 14, 'Festival', '25000000.00', 195),
(26, 14, 'VVVIP', '25000000.00', 0),
(27, 14, 'duduk', '200000.00', 195);

-- --------------------------------------------------------

--
-- Table structure for table `transaksi`
--

CREATE TABLE `transaksi` (
  `id_transaksi` varchar(250) NOT NULL,
  `id_user` int NOT NULL,
  `jumlah_tiket` int NOT NULL,
  `total_harga` decimal(15,2) NOT NULL,
  `tanggal` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `transaksi`
--

INSERT INTO `transaksi` (`id_transaksi`, `id_user`, `jumlah_tiket`, `total_harga`, `tanggal`) VALUES
('TRAN30567', 13, 3, '52500000.00', '2026-04-07 13:07:49'),
('TRAN3265351', 21, 3, '30000000.00', '2026-04-07 13:09:45'),
('TRAN3795111', 21, 2, '15000000.00', '2026-04-07 13:17:47'),
('TRAN398311', 21, 1, '2000000.00', '2026-04-07 13:18:44'),
('TRAN4021010', 13, 5, '102500000.00', '2026-04-07 13:07:06'),
('TRAN7998434', 13, 13, '201000000.00', '2026-04-07 14:22:59'),
('TRAN8041948', 13, 5, '1000000.00', '2026-04-07 14:17:13'),
('TRAN9186169', 13, 3, '20900000.00', '2026-04-07 16:13:20'),
('TRAN9865045', 13, 5, '1000000.00', '2026-04-07 14:17:07');

-- --------------------------------------------------------

--
-- Table structure for table `user`
--

CREATE TABLE `user` (
  `id_user` int NOT NULL,
  `nama` varchar(150) NOT NULL,
  `password` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `role` enum('pembeli','admin') NOT NULL DEFAULT 'pembeli'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `user`
--

INSERT INTO `user` (`id_user`, `nama`, `password`, `role`) VALUES
(11, 'Admin', 'admin123', 'admin'),
(12, 'Budi Santoso', 'budi123', 'pembeli'),
(13, 'rara', '123', 'pembeli'),
(14, 'Andi Wijaya', 'andi123', 'pembeli'),
(15, 'Dewi Lestari', 'dewi123', 'pembeli'),
(16, 'Reza Rahadian', 'reza123', 'pembeli'),
(17, 'Ayu Ting Ting', 'ayu123', 'pembeli'),
(18, 'Rizky Febian', 'rizky123', 'pembeli'),
(19, 'Putri Tanjung', 'putri123', 'pembeli'),
(20, 'Kevin Sanjaya', 'kevin123', 'pembeli'),
(21, 'Via', '321', 'pembeli');

-- --------------------------------------------------------

--
-- Structure for view `listtransaksiadmin`
--
DROP TABLE IF EXISTS `listtransaksiadmin`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `listtransaksiadmin`  AS SELECT `tr`.`id_transaksi` AS `id_transaksi`, `u`.`nama` AS `nama_pembeli`, `k`.`nama` AS `nama_konser`, `t`.`kategori` AS `kategori`, `tr`.`jumlah_tiket` AS `jumlah_tiket`, `tr`.`total_harga` AS `total_harga`, `tr`.`tanggal` AS `tanggal` FROM ((((`transaksi` `tr` join `user` `u` on((`tr`.`id_user` = `u`.`id_user`))) join `detail_transaksi` `dt` on((`dt`.`id_transaksi` = `tr`.`id_transaksi`))) join `tiket` `t` on((`t`.`id_tiket` = `dt`.`id_tiket`))) join `konser` `k` on((`t`.`id_konser` = `k`.`id_konser`))) ORDER BY `tr`.`tanggal` AS `DESCdesc` ASC  ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `detail_transaksi`
--
ALTER TABLE `detail_transaksi`
  ADD PRIMARY KEY (`id_detail`),
  ADD KEY `fk_tiket_detail` (`id_tiket`),
  ADD KEY `fk_transaksi_detail` (`id_transaksi`);

--
-- Indexes for table `konser`
--
ALTER TABLE `konser`
  ADD PRIMARY KEY (`id_konser`);

--
-- Indexes for table `tiket`
--
ALTER TABLE `tiket`
  ADD PRIMARY KEY (`id_tiket`),
  ADD KEY `fk_konser_tiket` (`id_konser`);

--
-- Indexes for table `transaksi`
--
ALTER TABLE `transaksi`
  ADD PRIMARY KEY (`id_transaksi`),
  ADD KEY `fk_transaksi_user` (`id_user`);

--
-- Indexes for table `user`
--
ALTER TABLE `user`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `email` (`password`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `detail_transaksi`
--
ALTER TABLE `detail_transaksi`
  MODIFY `id_detail` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=36;

--
-- AUTO_INCREMENT for table `konser`
--
ALTER TABLE `konser`
  MODIFY `id_konser` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `tiket`
--
ALTER TABLE `tiket`
  MODIFY `id_tiket` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT for table `user`
--
ALTER TABLE `user`
  MODIFY `id_user` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `detail_transaksi`
--
ALTER TABLE `detail_transaksi`
  ADD CONSTRAINT `fk_tiket_detail` FOREIGN KEY (`id_tiket`) REFERENCES `tiket` (`id_tiket`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_transaksi_detail` FOREIGN KEY (`id_transaksi`) REFERENCES `transaksi` (`id_transaksi`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `tiket`
--
ALTER TABLE `tiket`
  ADD CONSTRAINT `fk_konser_tiket` FOREIGN KEY (`id_konser`) REFERENCES `konser` (`id_konser`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `transaksi`
--
ALTER TABLE `transaksi`
  ADD CONSTRAINT `fk_transaksi_user` FOREIGN KEY (`id_user`) REFERENCES `user` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
