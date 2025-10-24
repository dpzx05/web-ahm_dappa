<?php
include 'auth.php';
redirectIfNotAdmin();
include 'koneksi.php';

// Ambil data untuk konten dashboard
$query_recent_orders = "
    SELECT p.*, u.username 
    FROM pesanan p 
    JOIN users u ON p.id_user = u.id 
    ORDER BY p.created_at DESC 
    LIMIT 10
";
$recent_orders = mysqli_query($koneksi, $query_recent_orders);

$query_low_stock = "SELECT * FROM motor WHERE stockmotor < 5 ORDER BY stockmotor ASC LIMIT 10";
$low_stock = mysqli_query($koneksi, $query_low_stock);

$query_recent_users = "SELECT * FROM users ORDER BY created_at DESC LIMIT 10";
$recent_users = mysqli_query($koneksi, $query_recent_users);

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

function tgl_indo($tanggal) {
    $bulan = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
        7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
    ];
    if (empty($tanggal)) return "";
    $parts = explode(' ', $tanggal);
    $date_parts = explode('-', $parts[0]);
    if (count($date_parts) < 3) return $tanggal;
    return $date_parts[2] . ' ' . $bulan[(int)$date_parts[1]] . ' ' . $date_parts[0];
}
?>

<div class="dashboard-konten">
    <div class="konten-grid">
        <div class="konten-card">
            <h3>📦 Pesanan Terbaru</h3>
            <div class="konten-list">
                <?php if (mysqli_num_rows($recent_orders) > 0): ?>
                    <?php while ($order = mysqli_fetch_assoc($recent_orders)): ?>
                        <div class="konten-item">
                            <div class="item-info">
                                <strong>#<?= $order['nomor_pesanan'] ?></strong>
                                <small><?= $order['username'] ?></small>
                            </div>
                            <div class="item-meta">
                                <span class="status-badge status-<?= $order['status'] ?>">
                                    <?= format_status($order['status']) ?>
                                </span>
                                <small><?= format_harga($order['total_harga']) ?></small>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="empty-state">Tidak ada pesanan</p>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="konten-card">
            <h3>⚠️ Stok Menipis</h3>
            <div class="konten-list">
                <?php if (mysqli_num_rows($low_stock) > 0): ?>
                    <?php while ($motor = mysqli_fetch_assoc($low_stock)): ?>
                        <div class="konten-item">
                            <div class="item-info">
                                <strong><?= htmlspecialchars($motor['namemotor']) ?></strong>
                                <small><?= $motor['genremotor'] ?></small>
                            </div>
                            <div class="item-meta">
                                <span class="stock-warning"><?= $motor['stockmotor'] ?> unit</span>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="empty-state">Semua stok aman</p>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="konten-card">
            <h3>👥 User Terbaru</h3>
            <div class="konten-list">
                <?php if (mysqli_num_rows($recent_users) > 0): ?>
                    <?php while ($user = mysqli_fetch_assoc($recent_users)): ?>
                        <div class="konten-item">
                            <div class="item-info">
                                <strong><?= htmlspecialchars($user['username']) ?></strong>
                                <small><?= $user['email'] ?></small>
                            </div>
                            <div class="item-meta">
                                <span class="role-badge <?= $user['role'] === 'admin' ? 'role-admin' : 'role-user' ?>">
                                    <?= $user['role'] ?>
                                </span>
                                <small><?= tgl_indo($user['created_at']) ?></small>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="empty-state">Tidak ada user baru</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<style>
.konten-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}
.konten-card {
    background: white;
    padding: 1.5rem;
    border-radius: 10px;
    box-shadow: 0 3px 10px rgba(0,0,0,0.1);
}
.konten-card h3 {
    color: #7a0000;
    margin-bottom: 1rem;
    padding-bottom: 0.5rem;
    border-bottom: 2px solid #7a0000;
}
.konten-list {
    max-height: 400px;
    overflow-y: auto;
}
.konten-item {
    padding: 1rem;
    border-bottom: 1px solid #eee;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.konten-item:last-child {
    border-bottom: none;
}
.item-info {
    flex: 1;
}
.item-info strong {
    display: block;
    margin-bottom: 0.25rem;
}
.item-info small {
    color: #666;
    font-size: 0.8rem;
}
.item-meta {
    text-align: right;
}
.stock-warning {
    background: #f8d7da;
    color: #721c24;
    padding: 0.3rem 0.6rem;
    border-radius: 12px;
    font-size: 0.8rem;
    font-weight: bold;
}
.role-badge {
    padding: 0.3rem 0.6rem;
    border-radius: 12px;
    font-size: 0.8rem;
    font-weight: bold;
    color: white;
}
.role-admin { background: #dc3545; }
.role-user { background: #28a745; }
.empty-state {
    text-align: center;
    color: #666;
    padding: 2rem;
    font-style: italic;
}
</style>

<?php mysqli_close($koneksi); ?>