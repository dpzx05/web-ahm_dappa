<?php
include 'auth.php';
redirectIfNotAdmin();
include 'koneksi.php';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Neksimin - Admin Panel</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: Arial, sans-serif;
            background: url('gif.gif') no-repeat center center fixed;
            background-size: cover;
            min-height: 100vh;
        }
        header {
            background: linear-gradient(90deg, #7a0000, #ff0000);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 1rem 2rem;
            color: white;
        }
        header .left, header .right {
            display: flex;
            align-items: center;
            gap: 2rem;
        }
        header img {
            height: 60px;
            border-radius: 6px;
        }
        header h3 {
            font-size: 1.5rem;
            font-weight: bold;
        }
        nav a {
            color: white;
            text-decoration: none;
            font-weight: bold;
            padding: 0.5rem 1rem;
            border-radius: 4px;
            transition: background 0.2s;
        }
        nav a:hover {
            background: rgba(255,255,255,0.2);
        }
        .admin-container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 1rem;
        }
        .welcome-banner {
            background: linear-gradient(135deg, #7a0000, #ff0000);
            color: white;
            padding: 2rem;
            border-radius: 15px;
            margin-bottom: 2rem;
            text-align: center;
        }
        .admin-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        .admin-card {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
            text-align: center;
            border-left: 5px solid #7a0000;
            transition: transform 0.3s;
        }
        .admin-card:hover {
            transform: translateY(-5px);
        }
        .card-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
        }
        .card-title {
            font-size: 1.2rem;
            font-weight: bold;
            color: #7a0000;
            margin-bottom: 1rem;
        }
        .card-desc {
            color: #666;
            margin-bottom: 1.5rem;
        }
        .btn {
            padding: 10px 20px;
            background: #7a0000;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            display: inline-block;
            transition: background 0.3s;
        }
        .btn:hover {
            background: #a30000;
        }
        .quick-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        .stat-item {
            background: white;
            padding: 1rem;
            border-radius: 8px;
            text-align: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .stat-number {
            font-size: 1.5rem;
            font-weight: bold;
            color: #7a0000;
        }
        .stat-label {
            font-size: 0.9rem;
            color: #666;
        }
    </style>
</head>
<body>

<header>
    <div class="left">
        <img src="Logo.png" alt="Logo DHM">
        <h3>DHM - Neksimin Panel</h3>
    </div>
    <div class="right">
        <nav>
            <a href="index.php">🏠 Beranda</a>
            <a href="admin_logout.php">🚪 Logout</a>
            <img src="pal.png" alt="Logo pal">
        </nav>
    </div>
</header>

<div class="admin-container">
    <div class="welcome-banner">
        <h1>Selamat Datang di Neksimin! 👑</h1>
        <p>Panel Administrasi Daffa Honda Motor</p>
    </div>
    
    <?php
    // Ambil statistik cepat
    $total_motor = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM motor"))['total'];
    $total_users = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM users"))['total'];
    $total_pesanan = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM pesanan"))['total'];
    $pesanan_pending = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM pesanan WHERE status='pending'"))['total'];
    ?>
    
    <div class="quick-stats">
        <div class="stat-item">
            <div class="stat-number"><?= $total_motor ?></div>
            <div class="stat-label">Total Motor</div>
        </div>
        <div class="stat-item">
            <div class="stat-number"><?= $total_users ?></div>
            <div class="stat-label">Total Users</div>
        </div>
        <div class="stat-item">
            <div class="stat-number"><?= $total_pesanan ?></div>
            <div class="stat-label">Total Pesanan</div>
        </div>
        <div class="stat-item">
            <div class="stat-number"><?= $pesanan_pending ?></div>
            <div class="stat-label">Pending</div>
        </div>
    </div>
    
    <div class="admin-grid">
        <div class="admin-card">
            <div class="card-icon">🏍️</div>
            <div class="card-title">Kelola Motor</div>
            <div class="card-desc">Tambah, edit, dan hapus data motor</div>
            <a href="kelola_motor.php" class="btn">Kelola Motor</a>
        </div>
        
        <div class="admin-card">
            <div class="card-icon">👥</div>
            <div class="card-title">Kelola User</div>
            <div class="card-desc">Kelola data pengguna dan admin</div>
            <a href="admin_users.php" class="btn">Kelola User</a>
        </div>
        
        <div class="admin-card">
            <div class="card-icon">📦</div>
            <div class="card-title">Kelola Pesanan</div>
            <div class="card-desc">Lihat dan kelola semua pesanan</div>
            <a href="kelola_pesanan.php" class="btn">Kelola Pesanan</a>
        </div>
        
        <div class="admin-card">
            <div class="card-icon">📊</div>
            <div class="card-title">Dashboard</div>
            <div class="card-desc">Lihat statistik lengkap sistem</div>
            <a href="admin_dashboard.php" class="btn">Lihat Dashboard</a>
        </div>
        
        <div class="admin-card">
            <div class="card-icon">📝</div>
            <div class="card-title">Tambah Motor</div>
            <div class="card-desc">Tambah data motor baru</div>
            <a href="tambah.php" class="btn">Tambah Motor</a>
        </div>
        
        <div class="admin-card">
            <div class="card-icon">🔄</div>
            <div class="card-title">Log Aktivitas</div>
            <div class="card-desc">Lihat log aktivitas sistem</div>
            <a href="admin_log.php" class="btn">Lihat Log</a>
        </div>
    </div>
</div>

</body>
</html>
<?php mysqli_close($koneksi); ?>