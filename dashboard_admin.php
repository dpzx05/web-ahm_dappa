<?php
include 'auth.php';
redirectIfNotAdmin();
include 'koneksi.php';

// Ambil statistik untuk dashboard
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

// Pesanan per status
$query_status = "SELECT status, COUNT(*) as count FROM pesanan GROUP BY status";
$result = mysqli_query($koneksi, $query_status);
$pesanan_status = [];
while ($row = mysqli_fetch_assoc($result)) {
    $pesanan_status[$row['status']] = $row['count'];
}

// Motor terpopuler (berdasarkan jumlah pesanan)
$query_populer = "
    SELECT m.namemotor, COUNT(d.id_motor) as jumlah 
    FROM detail_pesanan d 
    JOIN motor m ON d.id_motor = m.idmotor 
    GROUP BY d.id_motor 
    ORDER BY jumlah DESC 
    LIMIT 5
";
$motor_populer = mysqli_query($koneksi, $query_populer);

function format_harga($harga) {
    return 'Rp ' . number_format($harga, 0, ',', '.');
}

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
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard Admin - Daffa Honda Motor</title>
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
    margin-bottom: 2rem;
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
.status-list, .populer-list {
    list-style: none;
}
.status-item, .populer-item {
    padding: 1rem;
    border-bottom: 1px solid #eee;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.status-item:last-child, .populer-item:last-child {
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
.status-processing { background: #ffeaa7; color: #856404; }
.status-shipped { background: #cce7ff; color: #004085; }
.status-delivered { background: #d4edda; color: #155724; }
.status-cancelled { background: #f8d7da; color: #721c24; }
.quick-actions {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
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
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 0.5rem;
}
.action-btn:hover {
    background: #7a0000;
    color: white;
}
.action-icon {
    font-size: 2rem;
}
</style>
</head>
<body>

<header>
    <div class="left">
        <img src="Logo.png" alt="Logo DHM">
        <h3>DHM - Dashboard Admin</h3>
    </div>
    <div class="right">
        <nav>
            <a href="neksimin.php">🏠 Neksimin</a>
            <a href="index.php">🌐 Beranda</a>
            <a href="admin_logout.php">🚪 Logout</a>
            <img src="pal.png" alt="Logo pal">
        </nav>
    </div>
</header>

<div class="dashboard-container">
    <div class="welcome-banner">
        <h1>Dashboard Admin 👑</h1>
        <p>Selamat datang, <?= htmlspecialchars($_SESSION['username']) ?>!</p>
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
            <h3>📊 Status Pesanan</h3>
            <ul class="status-list">
                <?php foreach ($pesanan_status as $status => $count): ?>
                    <li class="status-item">
                        <span><?= format_status($status) ?></span>
                        <span class="status-badge status-<?= $status ?>"><?= $count ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
        
        <div class="content-card">
            <h3>🔥 Motor Terpopuler</h3>
            <?php if (mysqli_num_rows($motor_populer) > 0): ?>
                <ul class="populer-list">
                    <?php while ($motor = mysqli_fetch_assoc($motor_populer)): ?>
                        <li class="populer-item">
                            <span><?= htmlspecialchars($motor['namemotor']) ?></span>
                            <span style="color: #7a0000; font-weight: bold;"><?= $motor['jumlah'] ?> pesanan</span>
                        </li>
                    <?php endwhile; ?>
                </ul>
            <?php else: ?>
                <p>Belum ada data pesanan</p>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="quick-actions">
        <a href="kelola_motor.php" class="action-btn">
            <div class="action-icon">🏍️</div>
            <span>Kelola Motor</span>
        </a>
        <a href="admin_users.php" class="action-btn">
            <div class="action-icon">👥</div>
            <span>Kelola User</span>
        </a>
        <a href="kelola_pesanan.php" class="action-btn">
            <div class="action-icon">📦</div>
            <span>Kelola Pesanan</span>
        </a>
        <a href="tambah.php" class="action-btn">
            <div class="action-icon">➕</div>
            <span>Tambah Motor</span>
        </a>
        <a href="admin_log.php" class="action-btn">
            <div class="action-icon">📝</div>
            <span>Log Aktivitas</span>
        </a>
        <a href="neksimin.php" class="action-btn">
            <div class="action-icon">👑</div>
            <span>Neksimin Panel</span>
        </a>
    </div>
</div>

</body>
</html>
<?php mysqli_close($koneksi); ?>