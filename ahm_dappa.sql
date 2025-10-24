-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 17 Okt 2025 pada 04.15
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `ahm_dappa`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `detail_pesanan`
--

CREATE TABLE `detail_pesanan` (
  `id_detail` int(11) NOT NULL,
  `id_pesanan` int(11) NOT NULL,
  `id_motor` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `harga` decimal(12,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `keranjang`
--

CREATE TABLE `keranjang` (
  `id_keranjang` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `id_motor` int(11) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `motor`
--

CREATE TABLE `motor` (
  `idmotor` int(11) NOT NULL,
  `namemotor` text NOT NULL,
  `genremotor` enum('Sport','Naked','Scooter','Cruiser','Moped','Underbone') NOT NULL,
  `stockmotor` int(11) NOT NULL,
  `harga` decimal(12,2) NOT NULL DEFAULT 0.00,
  `historymotor` text NOT NULL,
  `foto` varchar(255) NOT NULL,
  `tahunmotor` date NOT NULL,
  `spekmotor` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `motor`
--

INSERT INTO `motor` (`idmotor`, `namemotor`, `genremotor`, `stockmotor`, `harga`, `historymotor`, `foto`, `tahunmotor`, `spekmotor`) VALUES
(1, 'Honda Megapro 1600', 'Naked', 45, 25000000.00, '<p>Dikenal juga sebagai GL1600, diproduksi antara tahun 1995-2009. Motor ini sangat populer di Indonesia karena kehandalan dan kenyamanannya untuk touring.</p>', 'mp2-removebg-preview.png', '2009-03-03', '<ul><li>Mesin 4-langkah SOHC, pendingin udara, 156,9 cc</li><li>Tenaga sekitar 14,7 hp @ 8 500 rpm</li><li>Sistem SASS dan katalis untuk emisi EURO 2</li><li>Kapasitas tangki 12 liter</li><li>Transmisi manual 5 percepatan</li></ul>'),
(2, 'Honda Tiger Revo', 'Cruiser', 32, 28000000.00, '<p>Debut awal di awal 1990-an sebagai GL200; sangat populer di Indonesia. Tiger Revo dikenal sebagai motor cruiser yang tangguh dan nyaman untuk perjalanan jarak jauh.</p>', 'tg-removebg-preview.png', '2000-01-01', '<ul><li>Mesin SOHC 200 cc, 6-percepatan</li><li>Tenaga sekitar 17 hp @ 8.000 rpm</li><li>Dimensi: Panjang 2029 mm, Lebar 747 mm</li><li>Berat kosong 137 kg</li><li>Suspensi telescopic fork depan dan twin shock belakang</li></ul>'),
(3, 'Honda GL Pro', 'Naked', 28, 22000000.00, '<p>Diproduksi oleh Honda Vietnam antara akhir 2006 hingga 2013. GL Pro merupakan penerus dari seri GL yang legendaris dengan penyempurnaan di berbagai aspek.</p>', 'image-removebg-preview.png', '2006-02-02', '<ul><li>Mesin 156,7 cc, SOHC udara</li><li>Tenaga 13,8 hp @ 8 500 rpm</li><li>Torsi 1,3 kgf·m @ 6 500 rpm</li><li>Berat 114 kg</li><li>Kerangka diamond steel</li></ul>'),
(4, 'Honda CB 100', 'Naked', 15, 15000000.00, '<p>Pertama kali diperkenalkan tahun 1970, terutama untuk pasar Asia, termasuk Indonesia. Di Indonesia, model ini diproduksi oleh PT. Federal Motor hingga sekitar 1982.</p>', 'cb100-removebg-preview.png', '1970-04-04', '<ul><li>Mesin: 99 cc, SOHC 2-valve</li><li>Daya ~11.5 hp @ 11 000 rpm</li><li>Transmisi: 5-speed manual</li><li>Final drive rantai</li><li>Pendinginan udara</li></ul>'),
(5, 'Honda C70', 'Moped', 60, 8000000.00, '<p>C70 diproduksi antara 1969-1980. Motor ini menjadi ikon di masanya dan masih dicari kolektor hingga sekarang karena desainnya yang klasik.</p>', 'c70-removebg-preview.png', '1969-01-01', '<ul><li>Mesin 72 cc udara, 3-speed semi-automatic</li><li>Output sekitar 6 hp dan torsi 5 Nm</li><li>Konsumsi bahan bakar sangat irit</li><li>Desain simple dan mudah perawatan</li><li>Legenda motor bebek klasik</li></ul>'),
(6, 'Honda Astrea Grand', 'Moped', 55, 12000000.00, '<p>Termasuk dalam keluarga Super Cub (Astrea), \"Astrea Grand\" adalah nama pasar untuk model Cub (misalnya C50-C110) di Indonesia.</p>', 'astrea-removebg-preview.png', '1999-02-02', '<ul><li>Mesin 90cc - 110cc</li><li>Tenaga 4-8 hp</li><li>Transmisi 3-4-speed</li><li>Poros rangka underbone</li><li>Rem tromol depan belakang</li></ul>'),
(7, 'Honda GL 100', 'Naked', 20, 16000000.00, '<p>Diperkenalkan sebagai penerus CB100 K5 pada sekitar 1979, di Indonesia. Basis mesinnya sangat mirip dengan CB100, termasuk kesamaan pada tangki bahan bakar.</p>', 'gl100-removebg-preview.png', '1979-03-03', '<ul><li>Mesin: 105 cc, SOHC 2-valve</li><li>Sistem pengapian CDI</li><li>Tenaga sekitar 12 hp @ 10 000 rpm</li><li>Transmisi 5-speed manual</li><li>Pendinginan udara</li></ul>'),
(8, 'Honda Phantom 200', 'Cruiser', 25, 27000000.00, '<p>Cruiser retro yang diproduksi di Thailand antara 2001-2010. Phantom 200 memiliki desain yang khas dan menjadi favorit penggemar motor cruiser.</p>', 'phantom200-removebg-preview.png', '2001-05-05', '<ul><li>Mesin 196,9 cc SOHC 2-valve</li><li>Transmisi 6-speed</li><li>Tenaga 16,5 hp @ 8 000 rpm</li><li>Torsi 16,2 Nm @ 6 500 rpm</li><li>Kapasitas tangki 9,7 L</li></ul>'),
(9, 'Honda Win 100', 'Underbone', 40, 9500000.00, '<p>Honda Win pertama kali dirilis di Indonesia pada tahun 1984 dan diproduksi hingga 2005. Sempat menjadi motor dinas berbagai instansi pemerintah.</p>', 'image-removebg-preview1.png', '1984-01-01', '<ul>\r\n<li>Mesin 4-tak OHC 97,2 cc</li>\r\n<li>Transmisi manual 4-percepatan</li>\r\n<li>Tenaga 10,8 HP @ 8000 rpm</li>\r\n<li>Torsi 7,45 Nm @ 5.000 rpm</li>\r\n<li>Tangki bensin 8 liter</li>\r\n</ul>'),
(10, 'Honda Supra X 125', 'Underbone', 75, 18500000.00, '<p>Motor bebek sport yang sangat populer di kalangan anak muda. Diluncurkan tahun 2006 dan menjadi best seller di kelasnya.</p>', 'image-removebg-preview2.png', '2006-02-02', '<ul>\r\n<li>Mesin 124,8 cc SOHC 4-langkah</li>\r\n<li>Tenaga 10,8 hp @ 8.500 rpm</li>\r\n<li>Torsi 10,8 Nm @ 5.500 rpm</li>\r\n<li>Transmisi manual 5 percepatan</li>\r\n<li>Kapasitas tangki 4,2 liter</li>\r\n</ul>'),
(11, 'Honda Beat Street', 'Scooter', 120, 16500000.00, '<p>Scooter matic ekonomis yang dirancang untuk perkotaan. Diluncurkan tahun 2008 dan langsung menjadi favorit.</p>', 'produk-thumbnail-white-400x300pxl-1-24072025-010431.webp', '2008-01-01', '<ul>\r\n<li>Mesin 109,1 cc eSP</li>\r\n<li>Transmisi otomatis V-Matic</li>\r\n<li>Tenaga 8,31 hp @ 8.000 rpm</li>\r\n<li>Torsi 9,01 Nm @ 6.000 rpm</li>\r\n<li>Konsumsi BBM 63,5 km/liter</li>\r\n</ul>'),
(12, 'Honda CBR 150R', 'Sport', 35, 35000000.00, '<p>Sport bike 150cc dengan performa tinggi. Generasi pertama diluncurkan tahun 2002 dan terus mengalami penyempurnaan.</p>', 'thumbnail-cbr150r-550x413px-tr-new-2-21112024-100742.webp', '2002-01-01', '<ul>\r\n<li>Mesin 149,4 cc DOHC 4-valve</li>\r\n<li>Tenaga 21,2 hp @ 11.000 rpm</li>\r\n<li>Torsi 14,4 Nm @ 8.500 rpm</li>\r\n<li>Transmisi manual 6 percepatan</li>\r\n<li>Rem cakram depan-belakang</li>\r\n</ul>'),
(13, 'Honda Vario 125', 'Scooter', 90, 21000000.00, '<p>Scooter premium dengan teknologi canggih. Diluncurkan tahun 2006 dan menjadi trendsetter di kelas skuter.</p>', 'ahm-v125-sideview-400x300px-28032024-041429-2-02042024-061810.webp', '2006-01-01', '<ul>\r\n<li>Mesin 124,8 cc eSP</li>\r\n<li>Transmisi otomatis</li>\r\n<li>Tenaga 11,1 hp @ 8.500 rpm</li>\r\n<li>Torsi 10,8 Nm @ 5.000 rpm</li>\r\n<li>Fitur ISS (Idling Stop System)</li>\r\n</ul>'),
(14, 'Honda Revo FI', 'Underbone', 65, 17500000.00, '<p>Motor bebek modern dengan sistem injeksi. Penerus dari legenda Honda Supra dengan teknologi lebih canggih.</p>', 'RevoFit_GB3_BR.png', '2014-01-01', '<ul>\r\n<li>Mesin 110 cc PGM-FI</li>\r\n<li>Transmisi manual 4 percepatan</li>\r\n<li>Tenaga 8,72 hp @ 7.500 rpm</li>\r\n<li>Torsi 9,3 Nm @ 5.500 rpm</li>\r\n<li>Konsumsi BBM 64,9 km/liter</li>\r\n</ul>'),
(15, 'Honda PCX 150', 'Scooter', 30, 32000000.00, '<p>Scooter maxi premium dengan desain elegan. Diluncurkan tahun 2010 dan menjadi ikon scuter premium Honda.</p>', 'product-thumbnail-400x300px-red-metallic-06122024-030208.webp', '2010-01-01', '<ul>\r\n<li>Mesin 149,3 cc eSP</li>\r\n<li>Transmisi otomatis</li>\r\n<li>Tenaga 15,1 hp @ 8.500 rpm</li>\r\n<li>Torsi 13,5 Nm @ 6.500 rpm</li>\r\n<li>Fitur Smart Key system</li>\r\n</ul>'),
(16, 'Honda CB150 Verza', 'Cruiser', 25, 26500000.00, '<p>Motor street fighter dengan desain simple dan performa handal. Cocok untuk harian dan touring ringan.</p>', 'thumbnail-motor-cb150-verza-18102021-120701.webp', '2013-01-01', '<ul>\r\n<li>Mesin 149,16 cc SOHC</li>\r\n<li>Transmisi manual 5 percepatan</li>\r\n<li>Tenaga 12,6 hp @ 8.000 rpm</li>\r\n<li>Torsi 12,5 Nm @ 6.000 rpm</li>\r\n<li>Kapasitas tangki 12 liter</li>\r\n</ul>'),
(17, 'Honda Sonic 150R', 'Sport', 18, 28500000.00, '<p>Sport bike underbone dengan performa racing. Diluncurkan tahun 2004 dan menjadi favorit di ajang balap.</p>', 'sonic-150r-3-18102021-120417.webp', '2004-01-01', '<ul>\r\n<li>Mesin 149,4 cc DOHC</li>\r\n<li>Transmisi manual 6 percepatan</li>\r\n<li>Tenaga 20,5 hp @ 11.000 rpm</li>\r\n<li>Torsi 13,5 Nm @ 8.500 rpm</li>\r\n<li>Rem cakram depan besar</li>\r\n</ul>'),
(18, 'Honda MegaPro New', 'Naked', 22, 23500000.00, '<p>Motor naked dengan karakter touring yang kuat. Penerus dari seri Megapro dengan penyempurnaan fitur.</p>', 'image-removebg-3.png', '2010-01-01', '<ul>\r\n<li>Mesin 150 cc SOHC</li>\r\n<li>Transmisi manual 5 percepatan</li>\r\n<li>Tenaga 13,5 hp @ 8.000 rpm</li>\r\n<li>Torsi 13,4 Nm @ 6.000 rpm</li>\r\n<li>Kapasitas tangki 13,5 liter</li>\r\n</ul>'),
(19, 'Honda CS1', 'Cruiser', 12, 19500000.00, '<p>Motor street dengan desain futuristik. Diluncurkan terbatas dan menjadi koleksi langka yang diminati.</p>', 'image-removebg-4.png', '2005-01-01', '<ul>\r\n<li>Mesin 124,7 cc SOHC</li>\r\n<li>Transmisi manual 5 percepatan</li>\r\n<li>Tenaga 11,5 hp @ 9.000 rpm</li>\r\n<li>Torsi 10,8 Nm @ 6.500 rpm</li>\r\n<li>Desain naked bike modern</li>\r\n</ul>'),
(20, 'Honda Blade 110', 'Underbone', 85, 15500000.00, '<p>Motor bebek dengan desain sporty dan ekonomis. Sangat populer di kalangan muda dan tua.</p>', 'image-removebg-5.png', '2009-01-01', '<ul>\r\n<li>Mesin 110 cc SOHC</li>\r\n<li>Transmisi manual 4 percepatan</li>\r\n<li>Tenaga 8,9 hp @ 8.000 rpm</li>\r\n<li>Torsi 9,3 Nm @ 5.500 rpm</li>\r\n<li>Konsumsi BBM 65 km/liter</li>\r\n</ul>'),
(21, 'Honda Genio', 'Scooter', 50, 18500000.00, '<p>Scooter stylish dengan desain modern dan fitur lengkap. Cocok untuk wanita dan pria.</p>', 'thumbnail-acc-7-25072023-093822.webp', '2019-01-01', '<ul>\r\n<li>Mesin 110 cc eSP</li>\r\n<li>Transmisi otomatis</li>\r\n<li>Tenaga 8,8 hp @ 8.000 rpm</li>\r\n<li>Torsi 9,3 Nm @ 5.500 rpm</li>\r\n<li>Fitur Combi Brake System</li>\r\n</ul>'),
(22, 'Honda ADV 150', 'Cruiser', 28, 33500000.00, '<p>Adventure scooter dengan kemampuan segala medan. Kombinasi kenyamanan scuter dan kemampuan adventure.</p>', 'product-thumbnail-400x300px-08092025-030701.webp', '2019-01-01', '<ul>\r\n<li>Mesin 149,3 cc eSP</li>\r\n<li>Transmisi otomatis</li>\r\n<li>Tenaga 14,5 hp @ 8.500 rpm</li>\r\n<li>Torsi 13,8 Nm @ 6.500 rpm</li>\r\n<li>Suspensi adventure</li>\r\n</ul>'),
(23, 'Honda CRF150L', 'Cruiser', 15, 29500000.00, '<p>Dual sport bike dengan kemampuan off-road. Cocok untuk adventure dan trail riding.</p>', 'Honda-CRF150L-Extreme-Green.png', '2018-01-01', '<ul>\r\n<li>Mesin 149,15 cc SOHC</li>\r\n<li>Transmisi manual 5 percepatan</li>\r\n<li>Tenaga 12,8 hp @ 8.500 rpm</li>\r\n<li>Torsi 12,5 Nm @ 6.500 rpm</li>\r\n<li>Suspensi long travel</li>\r\n</ul>'),
(24, 'Honda Scoopy', 'Scooter', 110, 19500000.00, '<p>Scooter retro dengan desain klasik yang timeless. Sangat populer di kalangan wanita dan anak muda.</p>', 'Honda-Scoopy-Energetic-Silver.png', '2009-01-01', '<ul>\r\n<li>Mesin 110 cc eSP</li>\r\n<li>Transmisi otomatis</li>\r\n<li>Tenaga 8,8 hp @ 8.000 rpm</li>\r\n<li>Torsi 9,3 Nm @ 5.500 rpm</li>\r\n<li>Desain retro modern</li>\r\n</ul>');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pesanan`
--

CREATE TABLE `pesanan` (
  `id_pesanan` int(11) NOT NULL,
  `nomor_pesanan` varchar(20) NOT NULL,
  `id_user` int(11) NOT NULL,
  `nama_penerima` varchar(100) DEFAULT NULL,
  `telepon` varchar(20) DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `kota` varchar(100) DEFAULT NULL,
  `kode_pos` varchar(10) DEFAULT NULL,
  `catatan` text DEFAULT NULL,
  `kurir` varchar(50) DEFAULT NULL,
  `layanan` varchar(50) DEFAULT NULL,
  `ongkir` decimal(12,2) DEFAULT NULL,
  `metode_bayar` varchar(50) DEFAULT NULL,
  `total_harga` decimal(12,2) NOT NULL,
  `status` enum('pending','paid','processing','shipped','delivered','cancelled') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data untuk tabel `pesanan`
--

INSERT INTO `pesanan` (`id_pesanan`, `nomor_pesanan`, `id_user`, `nama_penerima`, `telepon`, `alamat`, `kota`, `kode_pos`, `catatan`, `kurir`, `layanan`, `ongkir`, `metode_bayar`, `total_harga`, `status`, `created_at`, `updated_at`) VALUES
(1, 'DHM2025092600021201', 2, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 29000000.00, 'pending', '2025-09-26 01:45:09', '2025-09-26 01:45:09'),
(3, 'DHM2025101000027732', 2, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 28020000.00, 'pending', '2025-10-10 02:43:32', '2025-10-10 02:43:32');

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `role` enum('admin','user') DEFAULT 'user'
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password_hash`, `created_at`, `role`) VALUES
(1, 'admin', 'admin@gmail.com', '$2y$10$UpAt2v5wL/Dk4sED.VceAu8cIzIBxnImIAUpEvl42j2WmVmYyV.Ei', '2025-08-01 02:35:39', 'admin'),
(2, 'dpzx', 'dpzx@gmail.com', '$2y$10$.Hn7J/xThuxLDglxVN6U8.upWa1iEtvhZbwyQjCryQOcBNA4ZPnNG', '2025-08-08 00:30:21', 'user'),
(3, 'dppzx', 'dppzx@gmail.com', '$2y$10$Lw3j8vVKNeK2NqYgcbDbO.LWI.j7ByuhKmxlrJM5hatcRliuUREuS', '2025-08-15 10:15:55', 'user'),
(6, 'Kevin', 'kevin@gmail.com', '$2y$10$K7d2qYMVZW96wEbhYT061.jvpYYpzXOPv/IK/vWZlCcYrlwvIGCeq', '2025-08-27 08:04:44', 'user'),
(10, 'halo', 'halo@gmail.com', '$2y$10$D/ml/iH5izc7vKmfhPch7eloQgHdT88uaf3IS.UYQSUGIDG2BMabK', '2025-09-12 00:36:36', 'user'),
(11, 'test', 'test@gmail.com', '$2y$10$Z.0maDvXJGX3jdOnnIaQMehjf9nrxOswY0kGEpWRdAJPA6bUKOWaW', '2025-09-19 00:44:49', 'user');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `detail_pesanan`
--
ALTER TABLE `detail_pesanan`
  ADD PRIMARY KEY (`id_detail`),
  ADD KEY `id_pesanan` (`id_pesanan`),
  ADD KEY `id_motor` (`id_motor`);

--
-- Indeks untuk tabel `keranjang`
--
ALTER TABLE `keranjang`
  ADD PRIMARY KEY (`id_keranjang`),
  ADD UNIQUE KEY `unique_keranjang` (`id_user`,`id_motor`),
  ADD KEY `id_motor` (`id_motor`);

--
-- Indeks untuk tabel `motor`
--
ALTER TABLE `motor`
  ADD PRIMARY KEY (`idmotor`);

--
-- Indeks untuk tabel `pesanan`
--
ALTER TABLE `pesanan`
  ADD PRIMARY KEY (`id_pesanan`),
  ADD UNIQUE KEY `nomor_pesanan` (`nomor_pesanan`),
  ADD KEY `id_user` (`id_user`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `detail_pesanan`
--
ALTER TABLE `detail_pesanan`
  MODIFY `id_detail` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `keranjang`
--
ALTER TABLE `keranjang`
  MODIFY `id_keranjang` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT untuk tabel `motor`
--
ALTER TABLE `motor`
  MODIFY `idmotor` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT untuk tabel `pesanan`
--
ALTER TABLE `pesanan`
  MODIFY `id_pesanan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `detail_pesanan`
--
ALTER TABLE `detail_pesanan`
  ADD CONSTRAINT `detail_pesanan_ibfk_1` FOREIGN KEY (`id_pesanan`) REFERENCES `pesanan` (`id_pesanan`) ON DELETE CASCADE,
  ADD CONSTRAINT `detail_pesanan_ibfk_2` FOREIGN KEY (`id_motor`) REFERENCES `motor` (`idmotor`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `keranjang`
--
ALTER TABLE `keranjang`
  ADD CONSTRAINT `keranjang_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `keranjang_ibfk_2` FOREIGN KEY (`id_motor`) REFERENCES `motor` (`idmotor`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `pesanan`
--
ALTER TABLE `pesanan`
  ADD CONSTRAINT `pesanan_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
