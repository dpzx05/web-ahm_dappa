<?php
include 'auth.php';
redirectIfNotAdmin();
include 'koneksi.php';

// Ambil statistik untuk admin
$stats = [];

// Total motor
$query_motor = "SELECT COUNT(*) as total FROM motor";
$result = mysqli_query($koneksi, $query_motor);
$stats['total_motor'] = mysqli_fetch_assoc($result)['total'];

// Total users
$query_users = "SELECT COUNT(*) as total FROM users";
$result = mysqli_query($koneksi, $query_users);
$stats['total_users'] = mysqli_fetch_assoc($result)['total'];

// Total pesanan
$query_pesanan = "SELECT COUNT(*) as total FROM pesanan";
$result = mysqli_query($koneksi, $query_pesanan);
$stats['total_pesanan'] = mysqli_fetch_assoc($result)['total'];

// Total pendapatan
$query_pendapatan = "SELECT COALESCE(SUM(total_harga), 0) as total FROM pesanan WHERE status IN ('paid', 'processing', 'shipped', 'delivered')";
$result = mysqli_query($koneksi, $query_pendapatan);
$stats['total_pendapatan'] = mysqli_fetch_assoc($result)['total'];

// Pesanan terbaru
$query_pesanan_terbaru = "
    SELECT p.*, u.username 
    FROM pesanan p 
    JOIN users u ON p.id_user = u.id 
    ORDER BY p.created_at DESC 
    LIMIT 5
";
$pesanan_terbaru = mysqli_query($koneksi, $query_pesanan_terbaru);

// Motor low stock
$query_low_stock = "SELECT * FROM motor WHERE stockmotor < 10 ORDER BY stockmotor ASC LIMIT 5";
$low_stock = mysqli_query($koneksi, $query_low_stock);

function format_status($status) {
    $statuses = [
        'pending' => '🟡 Pending',
        'paid' => '🔵 Paid',
        'processing' => '🟠 Processing',
        'shipped' => '🚚 Shipped',
        'delivered' => '✅ Delivered',
        'cancelled' => '❌ Cancelled'
    ];
    return $statuses[$status] ?? $status;
}

function format_harga($harga) {
    return 'Rp ' . number_format($harga, 0, ',', '.');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard - Daffa Honda Motor</title>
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
.dashboard-container {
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
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}
.stat-card {
    background: white;
    padding: 1.5rem;
    border-radius: 10px;
    box-shadow: 0 3px 10px rgba(0,0,0,0.1);
    text-align: center;
    border-left: 5px solid #7a0000;
}
.stat-icon {
    font-size: 2.5rem;
    margin-bottom: 1rem;
}
.stat-number {
    font-size: 2rem;
    font-weight: bold;
    color: #7a0000;
    margin-bottom: 0.5rem;
}
.stat-label {
    color: #666;
}
.dashboard-content {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 2rem;
}
.content-card {
    background: white;
    padding: 1.5rem;
    border-radius: 10px;
    box-shadow: 0 3px 10px rgba(0,0,0,0.1);
}
.content-card h3 {
    color: #7a0000;
    margin-bottom: 1rem;
    padding-bottom: 0.5rem;
    border-bottom: 2px solid #7a0000;
}
.pesanan-list, .stock-list {
    list-style: none;
}
.pesanan-item, .stock-item {
    padding: 1rem;
    border-bottom: 1px solid #eee;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.pesanan-item:last-child, .stock-item:last-child {
    border-bottom: none;
}
.status-badge {
    padding: 0.3rem 0.8rem;
    border-radius: 15px;
    font-size: 0.8rem;
    font-weight: bold;
}
.status-pending { background: #fff3cd; color: #856404; }
.status-paid { background: #d1ecf1; color: #0c5460; }
.stock-warning { background: #f8d7da; color: #721c24; }
.btn {
    padding: 10px 20px;
    background: #7a0000;
    color: white;
    text-decoration: none;
    border-radius: 5px;
    display: inline-block;
    margin-top: 1rem;
}
.quick-actions {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 1rem;
    margin-top: 2rem;
}
.action-btn {
    background: #f8f9fa;
    padding: 1rem;
    border-radius: 8px;
    text-decoration: none;
    color: #333;
    text-align: center;
    border: 2px solid #7a0000;
    transition: all 0.3s;
}
.action-btn:hover {
    background: #7a0000;
    color: white;
}
</style>
</head>
<body>

<header>
    <div class="left">
        <img src="Logo.png" alt="Logo DHM">
        <h3>DHM - Admin Dashboard</h3>
    </div>
    <div class="right">
        <nav>
            <a href="index.php">🏠 Beranda</a>
            <a href="admin_dashboard.php">📊 Admin</a>
            <a href="logout.php">🚪 Logout</a>
            <img src="pal.png" alt="Logo pal">
        </nav>
    </div>
</header>

<div class="dashboard-container">
    <div class="welcome-banner">
        <h1>Selamat Datang, Admin! 👋</h1>
        <p>Kelola sistem Daffa Honda Motor</p>
    </div>
    
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">🏍️</div>
            <div class="stat-number"><?= $stats['total_motor'] ?></div>
            <div class="stat-label">Total Motor</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">👥</div>
            <div class="stat-number"><?= $stats['total_users'] ?></div>
            <div class="stat-label">Total Users</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">📦</div>
            <div class="stat-number"><?= $stats['total_pesanan'] ?></div>
            <div class="stat-label">Total Pesanan</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">💰</div>
            <div class="stat-number"><?= format_harga($stats['total_pendapatan']) ?></div>
            <div class="stat-label">Total Pendapatan</div>
        </div>
    </div>
    
    <div class="dashboard-content">
        <div class="content-card">
            <h3>📦 Pesanan Terbaru</h3>
            <?php if (mysqli_num_rows($pesanan_terbaru) > 0): ?>
                <ul class="pesanan-list">
                    <?php while ($pesanan = mysqli_fetch_assoc($pesanan_terbaru)): ?>
                        <li class="pesanan-item">
                            <div>
                                <strong>#<?= $pesanan['nomor_pesanan'] ?></strong>
                                <div style="font-size: 0.9rem; color: #666;"><?= $pesanan['username'] ?></div>
                            </div>
                            <span class="status-badge status-<?= $pesanan['status'] ?>">
                                <?= format_status($pesanan['status']) ?>
                            </span>
                        </li>
                    <?php endwhile; ?>
                </ul>
                <a href="kelola_pesanan.php" class="btn">Lihat Semua Pesanan</a>
            <?php else: ?>
                <p>Tidak ada pesanan</p>
            <?php endif; ?>
        </div>
        
        <div class="content-card">
            <h3>⚠️ Stok Menipis</h3>
            <?php if (mysqli_num_rows($low_stock) > 0): ?>
                <ul class="stock-list">
                    <?php while ($motor = mysqli_fetch_assoc($low_stock)): ?>
                        <li class="stock-item">
                            <div><?= $motor['namemotor'] ?></div>
                            <span class="status-badge stock-warning"><?= $motor['stockmotor'] ?> unit</span>
                        </li>
                    <?php endwhile; ?>
                </ul>
                <a href="tambah.php" class="btn">Tambah Stok</a>
            <?php else: ?>
                <p>Semua stok aman</p>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="quick-actions">
        <a href="tambah.php" class="action-btn">➕ Tambah Motor</a>
        <a href="kelola_motor.php" class="action-btn">🏍️ Kelola Motor</a>
        <a href="kelola_user.php" class="action-btn">👥 Kelola User</a>
        <a href="kelola_pesanan.php" class="action-btn">📦 Kelola Pesanan</a>
    </div>
</div>

</body>
</html>
<?php mysqli_close($koneksi); ?>