<?php
include 'koneksi.php';

// Query untuk membuat tabel yang belum ada
$queries = [
    // Tabel berita
    "CREATE TABLE IF NOT EXISTS berita (
        id_berita INT(11) NOT NULL AUTO_INCREMENT,
        judul VARCHAR(255) NOT NULL,
        isi TEXT NOT NULL,
        gambar VARCHAR(255) DEFAULT NULL,
        tanggal_publikasi DATETIME DEFAULT CURRENT_TIMESTAMP(),
        penulis VARCHAR(100) DEFAULT 'Admin',
        status ENUM('draft','publish') DEFAULT 'publish',
        PRIMARY KEY (id_berita)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;",
    
    // Tabel detail_pesanan
    "CREATE TABLE IF NOT EXISTS detail_pesanan (
        id_detail INT(11) NOT NULL AUTO_INCREMENT,
        id_pesanan INT(11) NOT NULL,
        id_motor INT(11) NOT NULL,
        quantity INT(11) NOT NULL,
        harga DECIMAL(12,2) NOT NULL,
        PRIMARY KEY (id_detail),
        FOREIGN KEY (id_pesanan) REFERENCES pesanan(id_pesanan) ON DELETE CASCADE,
        FOREIGN KEY (id_motor) REFERENCES motor(idmotor) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;",
    
    // Tabel keranjang
    "CREATE TABLE IF NOT EXISTS keranjang (
        id_keranjang INT(11) NOT NULL AUTO_INCREMENT,
        id_user INT(11) NOT NULL,
        id_motor INT(11) NOT NULL,
        quantity INT(11) NOT NULL DEFAULT 1,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP(),
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP() ON UPDATE CURRENT_TIMESTAMP(),
        PRIMARY KEY (id_keranjang),
        UNIQUE KEY unique_keranjang (id_user, id_motor),
        FOREIGN KEY (id_user) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (id_motor) REFERENCES motor(idmotor) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;",
    
    // Tabel motor
    "CREATE TABLE IF NOT EXISTS motor (
        idmotor INT(11) NOT NULL AUTO_INCREMENT,
        namemotor TEXT NOT NULL,
        genremotor ENUM('Sport','Naked','Scooter','Cruiser','Moped','Underbone') NOT NULL,
        stockmotor INT(11) NOT NULL,
        harga DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        historymotor TEXT NOT NULL,
        foto VARCHAR(255) NOT NULL,
        tahunmotor DATE NOT NULL,
        spekmotor TEXT NOT NULL,
        PRIMARY KEY (idmotor)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;",
    
    // Tabel pesanan
    "CREATE TABLE IF NOT EXISTS pesanan (
        id_pesanan INT(11) NOT NULL AUTO_INCREMENT,
        nomor_pesanan VARCHAR(20) NOT NULL,
        id_user INT(11) NOT NULL,
        nama_penerima VARCHAR(100) DEFAULT NULL,
        telepon VARCHAR(20) DEFAULT NULL,
        alamat TEXT DEFAULT NULL,
        kota VARCHAR(100) DEFAULT NULL,
        kode_pos VARCHAR(10) DEFAULT NULL,
        catatan TEXT DEFAULT NULL,
        kurir VARCHAR(50) DEFAULT NULL,
        layanan VARCHAR(50) DEFAULT NULL,
        ongkir DECIMAL(12,2) DEFAULT NULL,
        metode_bayar VARCHAR(50) DEFAULT NULL,
        total_harga DECIMAL(12,2) NOT NULL,
        status ENUM('pending','paid','processing','shipped','delivered','cancelled') DEFAULT 'pending',
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP(),
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP() ON UPDATE CURRENT_TIMESTAMP(),
        PRIMARY KEY (id_pesanan),
        UNIQUE KEY nomor_pesanan (nomor_pesanan),
        FOREIGN KEY (id_user) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;",
    
    // Tabel users
    "CREATE TABLE IF NOT EXISTS users (
        id INT(11) NOT NULL AUTO_INCREMENT,
        username VARCHAR(50) NOT NULL,
        email VARCHAR(100) NOT NULL,
        password_hash VARCHAR(255) NOT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP(),
        role ENUM('admin','user') DEFAULT 'user',
        PRIMARY KEY (id),
        UNIQUE KEY username (username)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;"
];

// Eksekusi semua query
foreach ($queries as $query) {
    if (mysqli_query($koneksi, $query)) {
        echo "Tabel berhasil dibuat/dicek<br>";
    } else {
        echo "Error: " . mysqli_error($koneksi) . "<br>";
    }
}

echo "Semua tabel sudah siap!";
mysqli_close($koneksi);
?>