<?php
include 'auth.php';
redirectIfNotLoggedIn();
include 'koneksi.php';

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];

// Ambil statistik user
$stats = [];

// Total pesanan
$query_pesanan = "SELECT COUNT(*) as total FROM pesanan WHERE id_user = ?";
$stmt = mysqli_prepare($koneksi, $query_pesanan);
mysqli_stmt_bind_param($stmt, 'i', $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$stats['total_pesanan'] = mysqli_fetch_assoc($result)['total'];

// Total item di keranjang
$query_keranjang = "SELECT COALESCE(SUM(quantity), 0) as total FROM keranjang WHERE id_user = ?";
$stmt = mysqli_prepare($koneksi, $query_keranjang);
mysqli_stmt_bind_param($stmt, 'i', $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$stats['total_keranjang'] = mysqli_fetch_assoc($result)['total'];

// Total pengeluaran
$query_pengeluaran = "SELECT COALESCE(SUM(total_harga), 0) as total FROM pesanan WHERE id_user = ? AND status IN ('paid', 'processing', 'shipped', 'delivered')";
$stmt = mysqli_prepare($koneksi, $query_pengeluaran);
mysqli_stmt_bind_param($stmt, 'i', $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$stats['total_pengeluaran'] = mysqli_fetch_assoc($result)['total'];

// Pesanan pending
$query_pending = "SELECT COUNT(*) as total FROM pesanan WHERE id_user = ? AND status = 'pending'";
$stmt = mysqli_prepare($koneksi, $query_pending);
mysqli_stmt_bind_param($stmt, 'i', $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$stats['pesanan_pending'] = mysqli_fetch_assoc($result)['total'];

// Pesanan terbaru
$query_pesanan_terbaru = "
    SELECT p.*, 
           (SELECT COUNT(*) FROM detail_pesanan dp WHERE dp.id_pesanan = p.id_pesanan) as jumlah_item
    FROM pesanan p 
    WHERE p.id_user = ? 
    ORDER BY p.created_at DESC 
    LIMIT 5
";
$stmt = mysqli_prepare($koneksi, $query_pesanan_terbaru);
mysqli_stmt_bind_param($stmt, 'i', $user_id);
mysqli_stmt_execute($stmt);
$pesanan_terbaru = mysqli_stmt_get_result($stmt);

function format_status($status) {
    $statuses = [
        'pending' => '🟡 Menunggu Pembayaran',
        'paid' => '🔵 Sudah Dibayar',
        'processing' => '🟠 Diproses',
        'shipped' => '🚚 Dikirim',
        'delivered' => '✅ Selesai',
        'cancelled' => '❌ Dibatalkan'
    ];
    return $statuses[$status] ?? $status;
}

function format_harga($harga) {
    return 'Rp ' . number_format($harga, 0, ',', '.');
}

function tgl_indo($tanggal) {
    $bulan = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret',
        4 => 'April', 5 => 'Mei', 6 => 'Juni',
        7 => 'Juli', 8 => 'Agustus', 9 => 'September',
        10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];
    if (empty($tanggal)) return "";
    $parts = explode(' ', $tanggal);
    $tanggal_only = $parts[0];
    $date_parts = explode('-', $tanggal_only);
    if (count($date_parts) < 3) return $tanggal;
    return $date_parts[2] . ' ' . $bulan[(int)$date_parts[1]] . ' ' . $date_parts[0];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard User - Daffa Honda Motor</title>
<style>
* { 
    box-sizing: border-box; 
    margin: 0; 
    padding: 0; 
}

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
    box-shadow: 0 2px 10px rgba(0,0,0,0.3);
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
    padding: 3rem 2rem;
    border-radius: 15px;
    text-align: center;
    margin-bottom: 2rem;
    box-shadow: 0 5px 15px rgba(122, 0, 0, 0.3);
}

.welcome-banner h1 {
    font-size: 2.5rem;
    margin-bottom: 0.5rem;
}

.welcome-banner p {
    font-size: 1.2rem;
    opacity: 0.9;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.stat-card {
    background: white;
    padding: 2rem;
    border-radius: 15px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    text-align: center;
    border-left: 5px solid #7a0000;
    transition: transform 0.3s, box-shadow 0.3s;
}

.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 25px rgba(0,0,0,0.15);
}

.stat-icon {
    font-size: 3rem;
    margin-bottom: 1rem;
}

.stat-number {
    font-size: 2.5rem;
    font-weight: bold;
    color: #7a0000;
    margin-bottom: 0.5rem;
}

.stat-label {
    color: #666;
    font-size: 1.1rem;
    font-weight: 500;
}

.dashboard-content {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 2rem;
    margin-bottom: 2rem;
}

.content-card {
    background: white;
    padding: 2rem;
    border-radius: 15px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}

.content-card h2 {
    color: #7a0000;
    margin-bottom: 1.5rem;
    padding-bottom: 0.5rem;
    border-bottom: 3px solid #7a0000;
    font-size: 1.5rem;
}

.quick-actions {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 1rem;
}

.action-card {
    background: #f8f9fa;
    padding: 1.5rem;
    border-radius: 10px;
    text-decoration: none;
    color: #333;
    text-align: center;
    transition: all 0.3s;
    border: 2px solid transparent;
}

.action-card:hover {
    background: #7a0000;
    color: white;
    transform: translateY(-3px);
    box-shadow: 0 5px 15px rgba(122, 0, 0, 0.3);
    border-color: #7a0000;
}

.action-icon {
    font-size: 2.5rem;
    margin-bottom: 0.5rem;
    display: block;
}

.action-label {
    font-weight: bold;
    font-size: 0.9rem;
}

.pesanan-list {
    list-style: none;
}

.pesanan-item {
    padding: 1.5rem;
    border-bottom: 1px solid #eee;
    display: flex;
    justify-content: space-between;
    align-items: center;
    transition: background 0.3s;
}

.pesanan-item:hover {
    background: #f8f9fa;
}

.pesanan-item:last-child {
    border-bottom: none;
}

.pesanan-info h4 {
    margin-bottom: 0.5rem;
    color: #333;
    font-size: 1.1rem;
}

.pesanan-meta {
    font-size: 0.9rem;
    color: #666;
}

.status-badge {
    padding: 0.5rem 1rem;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: bold;
    text-align: center;
    min-width: 120px;
}

.status-pending { background: #fff3cd; color: #856404; }
.status-paid { background: #d1ecf1; color: #0c5460; }
.status-processing { background: #ffeaa7; color: #856404; }
.status-shipped { background: #cce7ff; color: #004085; }
.status-delivered { background: #d4edda; color: #155724; }
.status-cancelled { background: #f8d7da; color: #721c24; }

.empty-state {
    text-align: center;
    padding: 3rem 2rem;
    color: #666;
}

.empty-state .icon {
    font-size: 4rem;
    margin-bottom: 1rem;
    opacity: 0.5;
}

.empty-state p {
    font-size: 1.1rem;
    margin-bottom: 1.5rem;
}

.btn {
    padding: 12px 24px;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    font-weight: bold;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s;
    font-size: 1rem;
}

.btn-primary {
    background: #7a0000;
    color: white;
}

.btn-primary:hover {
    background: #a30000;
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(122, 0, 0, 0.3);
}

.btn-outline {
    background: transparent;
    border: 2px solid #7a0000;
    color: #7a0000;
}

.btn-outline:hover {
    background: #7a0000;
    color: white;
    transform: translateY(-2px);
}

.recent-activity {
    margin-top: 2rem;
}

.activity-item {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1rem;
    border-bottom: 1px solid #eee;
}

.activity-item:last-child {
    border-bottom: none;
}

.activity-icon {
    font-size: 1.5rem;
    width: 40px;
    text-align: center;
}

.activity-content {
    flex: 1;
}

.activity-title {
    font-weight: bold;
    margin-bottom: 0.2rem;
}

.activity-time {
    font-size: 0.8rem;
    color: #666;
}

@media (max-width: 768px) {
    .dashboard-content {
        grid-template-columns: 1fr;
    }
    
    .stats-grid {
        grid-template-columns: 1fr;
    }
    
    .quick-actions {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .pesanan-item {
        flex-direction: column;
        align-items: flex-start;
        gap: 1rem;
    }
    
    .welcome-banner {
        padding: 2rem 1rem;
    }
    
    .welcome-banner h1 {
        font-size: 2rem;
    }
}
</style>
</head>
<body>

<header>
    <div class="left">
        <img src="Logo.png" alt="Logo DHM">
        <h3>DHM - Dashboard User</h3>
    </div>
    <div class="right">
        <nav>
            <a href="index.php">🏠 Beranda</a>
            <a href="profile.php">👤 Profile</a>
            <a href="lihat_pesanan.php">📦 Pesanan Saya</a>
            <a href="logout.php" style="color: #ffcc00;">🚪 Logout (<?= htmlspecialchars($username) ?>)</a>
            <img src="pal.png" alt="Logo pal">
        </nav>
    </div>
</header>

<div class="dashboard-container">
    <div class="welcome-banner">
        <h1>Selamat Datang, <?= htmlspecialchars($username) ?>! 👋</h1>
        <p>Kelola akun dan monitor aktivitas belanja Anda di Daffa Honda Motor</p>
    </div>
    
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">📦</div>
            <div class="stat-number"><?= $stats['total_pesanan'] ?></div>
            <div class="stat-label">Total Pesanan</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">🛒</div>
            <div class="stat-number"><?= $stats['total_keranjang'] ?></div>
            <div class="stat-label">Item di Keranjang</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">💰</div>
            <div class="stat-number"><?= format_harga($stats['total_pengeluaran']) ?></div>
            <div class="stat-label">Total Pengeluaran</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">⏳</div>
            <div class="stat-number"><?= $stats['pesanan_pending'] ?></div>
            <div class="stat-label">Menunggu Pembayaran</div>
        </div>
    </div>
    
    <div class="dashboard-content">
        <div class="content-card">
            <h2>📋 Pesanan Terbaru</h2>
            <?php if (mysqli_num_rows($pesanan_terbaru) > 0): ?>
                <ul class="pesanan-list">
                    <?php while ($pesanan = mysqli_fetch_assoc($pesanan_terbaru)): ?>
                        <li class="pesanan-item">
                            <div class="pesanan-info">
                                <h4>Pesanan #<?= $pesanan['nomor_pesanan'] ?></h4>
                                <div class="pesanan-meta">
                                    📅 <?= tgl_indo($pesanan['created_at']) ?> • 
                                    📦 <?= $pesanan['jumlah_item'] ?> item • 
                                    💰 <?= format_harga($pesanan['total_harga']) ?>
                                </div>
                            </div>
                            <div>
                                <span class="status-badge status-<?= $pesanan['status'] ?>">
                                    <?= format_status($pesanan['status']) ?>
                                </span>
                            </div>
                        </li>
                    <?php endwhile; ?>
                </ul>
                <div style="text-align: center; margin-top: 1.5rem;">
                    <a href="lihat_pesanan.php" class="btn btn-outline">
                        📋 Lihat Semua Pesanan
                    </a>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="icon">📭</div>
                    <p>Belum ada pesanan</p>
                    <p style="font-size: 0.9rem; margin-bottom: 1.5rem;">Mulai belanja motor impian Anda!</p>
                    <a href="index.php" class="btn btn-primary">
                        🛍️ Mulai Belanja
                    </a>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="content-card">
            <h2>⚡ Akses Cepat</h2>
            <div class="quick-actions">
                <a href="index.php" class="action-card">
                    <span class="action-icon">🛍️</span>
                    <span class="action-label">Belanja Motor</span>
                </a>
                
                <a href="profile.php" class="action-card">
                    <span class="action-icon">🛒</span>
                    <span class="action-label">Keranjang Saya</span>
                </a>
                
                <a href="lihat_pesanan.php" class="action-card">
                    <span class="action-icon">📦</span>
                    <span class="action-label">Pesanan Saya</span>
                </a>
                
                <a href="edit_profile.php" class="action-card">
                    <span class="action-icon">👤</span>
                    <span class="action-label">Edit Profile</span>
                </a>
                
                <a href="news.php" class="action-card">
                    <span class="action-icon">📰</span>
                    <span class="action-label">Berita Terbaru</span>
                </a>
                
                <a href="logout.php" class="action-card" onclick="return confirm('Yakin ingin logout?')">
                    <span class="action-icon">🚪</span>
                    <span class="action-label">Logout</span>
                </a>
            </div>
            
            <div class="recent-activity">
                <h3 style="color: #7a0000; margin-bottom: 1rem;">📈 Aktivitas Terbaru</h3>
                <div class="activity-item">
                    <div class="activity-icon">📦</div>
                    <div class="activity-content">
                        <div class="activity-title">Pesanan Baru</div>
                        <div class="activity-time">Hari ini</div>
                    </div>
                </div>
                <div class="activity-item">
                    <div class="activity-icon">👤</div>
                    <div class="activity-content">
                        <div class="activity-title">Profile Diupdate</div>
                        <div class="activity-time">2 hari lalu</div>
                    </div>
                </div>
                <div class="activity-item">
                    <div class="activity-icon">🛒</div>
                    <div class="activity-content">
                        <div class="activity-title">Item ditambahkan ke keranjang</div>
                        <div class="activity-time">3 hari lalu</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>
<?php mysqli_close($koneksi); ?>