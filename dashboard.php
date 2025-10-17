<?php
include 'auth.php';
redirectIfNotLoggedIn();
include 'koneksi.php';

$user_id = $_SESSION['user_id'];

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
$query_keranjang = "SELECT COUNT(*) as total FROM keranjang WHERE id_user = ?";
$stmt = mysqli_prepare($koneksi, $query_keranjang);
mysqli_stmt_bind_param($stmt, 'i', $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$stats['total_keranjang'] = mysqli_fetch_assoc($result)['total'];

// Total pengeluaran
$query_pengeluaran = "SELECT SUM(total_harga) as total FROM pesanan WHERE id_user = ? AND status != 'cancelled'";
$stmt = mysqli_prepare($koneksi, $query_pengeluaran);
mysqli_stmt_bind_param($stmt, 'i', $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$stats['total_pengeluaran'] = mysqli_fetch_assoc($result)['total'] ?? 0;

// Pesanan terbaru
$query_pesanan_terbaru = "
    SELECT p.*, COUNT(d.id_detail) as jumlah_item 
    FROM pesanan p 
    LEFT JOIN detail_pesanan d ON p.id_pesanan = d.id_pesanan 
    WHERE p.id_user = ? 
    GROUP BY p.id_pesanan 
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
<title>Dashboard - Daffa Honda Motor</title>
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
body {
    font-family: Arial, sans-serif;
    background: url('gif.gif') no-repeat center center fixed;
    background-size: cover;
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
    background: rgba(255,255,255,0.95);
    margin: 1rem;
    padding: 2rem;
    border-radius: 10px;
    box-shadow: 0 0 20px rgba(0,0,0,0.2);
}
.welcome-section {
    text-align: center;
    margin-bottom: 2rem;
    padding: 2rem;
    background: linear-gradient(135deg, #7a0000, #ff0000);
    color: white;
    border-radius: 10px;
}
.welcome-section h1 {
    font-size: 2.5rem;
    margin-bottom: 0.5rem;
}
.welcome-section p {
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
    padding: 1.5rem;
    border-radius: 10px;
    box-shadow: 0 3px 10px rgba(0,0,0,0.1);
    text-align: center;
    border-left: 5px solid #7a0000;
    transition: transform 0.3s;
}
.stat-card:hover {
    transform: translateY(-5px);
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
    font-size: 1rem;
}
.dashboard-sections {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 2rem;
}
.section-card {
    background: white;
    padding: 1.5rem;
    border-radius: 10px;
    box-shadow: 0 3px 10px rgba(0,0,0,0.1);
}
.section-card h3 {
    color: #7a0000;
    margin-bottom: 1rem;
    padding-bottom: 0.5rem;
    border-bottom: 2px solid #7a0000;
}
.quick-actions {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 1rem;
}
.action-btn {
    display: flex;
    flex-direction: column;
    align-items: center;
    padding: 1rem;
    background: #f8f9fa;
    border: 2px solid #7a0000;
    border-radius: 8px;
    text-decoration: none;
    color: #7a0000;
    transition: all 0.3s;
    text-align: center;
}
.action-btn:hover {
    background: #7a0000;
    color: white;
    transform: translateY(-2px);
}
.action-icon {
    font-size: 2rem;
    margin-bottom: 0.5rem;
}
.pesanan-list {
    list-style: none;
}
.pesanan-item {
    padding: 1rem;
    border-bottom: 1px solid #eee;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.pesanan-item:last-child {
    border-bottom: none;
}
.pesanan-info h4 {
    margin-bottom: 0.5rem;
    color: #333;
}
.pesanan-meta {
    font-size: 0.9rem;
    color: #666;
}
.status-badge {
    padding: 0.3rem 0.8rem;
    border-radius: 15px;
    font-size: 0.8rem;
    font-weight: bold;
}
.status-pending { background: #fff3cd; color: #856404; }
.status-paid { background: #d1ecf1; color: #0c5460; }
.status-processing { background: #ffeaa7; color: #e17055; }
.status-shipped { background: #cce7ff; color: #004085; }
.status-delivered { background: #d4edda; color: #155724; }
.status-cancelled { background: #f8d7da; color: #721c24; }
.btn {
    padding: 8px 16px;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-weight: bold;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    transition: all 0.3s;
}
.btn-primary {
    background: #7a0000;
    color: white;
}
.btn-primary:hover {
    background: #a30000;
}
.btn-outline {
    background: transparent;
    border: 2px solid #7a0000;
    color: #7a0000;
}
.btn-outline:hover {
    background: #7a0000;
    color: white;
}
.empty-state {
    text-align: center;
    padding: 2rem;
    color: #666;
}
.empty-state .icon {
    font-size: 3rem;
    margin-bottom: 1rem;
    opacity: 0.5;
}
@media (max-width: 768px) {
    .dashboard-sections {
        grid-template-columns: 1fr;
    }
    .stats-grid {
        grid-template-columns: 1fr;
    }
    .quick-actions {
        grid-template-columns: repeat(2, 1fr);
    }
}
</style>
</head>
<body>

<header>
    <div class="left">
        <img src="Logo.png" alt="Logo DHM">
        <h3>DHM - Dashboard</h3>
    </div>
    <div class="right">
        <nav>
            <a href="index.php">🏠 Beranda</a>
            <a href="profile.php">👤 Profile</a>
            <a href="logout.php" onclick="return confirm('Yakin ingin logout?')">🚪 Logout</a>
            <img src="pal.png" alt="Logo pal">
        </nav>
    </div>
</header>

<div class="dashboard-container">
    <div class="welcome-section">
        <h1>Selamat Datang, <?= htmlspecialchars($_SESSION['username']) ?>! 👋</h1>
        <p>Kelola akun dan pesanan Anda dengan mudah</p>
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
    </div>
    
    <div class="dashboard-sections">
        <div class="section-card">
            <h3>📋 Pesanan Terbaru</h3>
            <?php if (mysqli_num_rows($pesanan_terbaru) > 0): ?>
                <ul class="pesanan-list">
                    <?php while ($pesanan = mysqli_fetch_assoc($pesanan_terbaru)): ?>
                        <li class="pesanan-item">
                            <div class="pesanan-info">
                                <h4>#<?= $pesanan['nomor_pesanan'] ?></h4>
                                <div class="pesanan-meta">
                                    <?= tgl_indo($pesanan['created_at']) ?> • 
                                    <?= $pesanan['jumlah_item'] ?> item • 
                                    <?= format_harga($pesanan['total_harga']) ?>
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
            <?php else: ?>
                <div class="empty-state">
                    <div class="icon">📭</div>
                    <p>Belum ada pesanan</p>
                    <a href="index.php" class="btn btn-primary" style="margin-top: 1rem;">
                        🛍️ Mulai Belanja
                    </a>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="section-card">
            <h3>⚡ Akses Cepat</h3>
            <div class="quick-actions">
                <a href="index.php" class="action-btn">
                    <div class="action-icon">🛍️</div>
                    <span>Belanja</span>
                </a>
                <a href="keranjang.php" class="action-btn">
                    <div class="action-icon">🛒</div>
                    <span>Keranjang</span>
                </a>
                <a href="pesanan_saya.php" class="action-btn">
                    <div class="action-icon">📦</div>
                    <span>Pesanan</span>
                </a>
                <a href="profile.php" class="action-btn">
                    <div class="action-icon">👤</div>
                    <span>Profile</span>
                </a>
                <a href="edit_profile.php" class="action-btn">
                    <div class="action-icon">⚙️</div>
                    <span>Edit Profile</span>
                </a>
                <a href="news.php" class="action-btn">
                    <div class="action-icon">📰</div>
                    <span>Berita</span>
                </a>
            </div>
        </div>
    </div>
</div>

</body>
</html>
<?php mysqli_close($koneksi); ?>