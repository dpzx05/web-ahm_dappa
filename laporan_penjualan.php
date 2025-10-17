<?php
include 'auth.php';
redirectIfNotAdmin();
include 'koneksi.php';

// Filter berdasarkan tanggal
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-d');

// Query laporan penjualan
$query_laporan = "
    SELECT 
        p.*,
        u.username,
        (SELECT COUNT(*) FROM detail_pesanan dp WHERE dp.id_pesanan = p.id_pesanan) as jumlah_item
    FROM pesanan p 
    JOIN users u ON p.id_user = u.id 
    WHERE DATE(p.created_at) BETWEEN '$start_date' AND '$end_date'
    ORDER BY p.created_at DESC
";
$laporan = mysqli_query($koneksi, $query_laporan);

// Total pendapatan periode ini
$query_total = "
    SELECT COALESCE(SUM(total_harga), 0) as total 
    FROM pesanan 
    WHERE status IN ('paid', 'processing', 'shipped', 'delivered')
    AND DATE(created_at) BETWEEN '$start_date' AND '$end_date'
";
$result_total = mysqli_query($koneksi, $query_total);
$total_pendapatan = mysqli_fetch_assoc($result_total)['total'];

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
<title>Laporan Penjualan - Daffa Honda Motor</title>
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
.container {
    max-width: 1200px;
    margin: 2rem auto;
    padding: 0 1rem;
}
.page-header {
    background: white;
    padding: 1.5rem;
    border-radius: 10px;
    box-shadow: 0 3px 10px rgba(0,0,0,0.1);
    margin-bottom: 2rem;
}
.filter-form {
    display: grid;
    grid-template-columns: 1fr 1fr auto;
    gap: 1rem;
    margin-bottom: 1rem;
}
.form-group {
    display: flex;
    flex-direction: column;
}
.form-group label {
    font-weight: bold;
    margin-bottom: 0.5rem;
    color: #7a0000;
}
.form-control {
    padding: 0.5rem;
    border: 1px solid #ddd;
    border-radius: 5px;
}
.btn {
    padding: 0.5rem 1rem;
    background: #7a0000;
    color: white;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    align-self: end;
}
.summary-cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    margin-bottom: 2rem;
}
.summary-card {
    background: white;
    padding: 1.5rem;
    border-radius: 10px;
    box-shadow: 0 3px 10px rgba(0,0,0,0.1);
    text-align: center;
}
.summary-number {
    font-size: 2rem;
    font-weight: bold;
    color: #7a0000;
    margin-bottom: 0.5rem;
}
.laporan-table {
    background: white;
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 3px 10px rgba(0,0,0,0.1);
}
table {
    width: 100%;
    border-collapse: collapse;
}
th, td {
    padding: 1rem;
    text-align: left;
    border-bottom: 1px solid #eee;
}
th {
    background: #7a0000;
    color: white;
    font-weight: bold;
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
.export-buttons {
    margin-top: 1rem;
    text-align: right;
}
.btn-export {
    padding: 10px 20px;
    background: #28a745;
    color: white;
    text-decoration: none;
    border-radius: 5px;
    display: inline-block;
    margin-left: 0.5rem;
}
</style>
</head>
<body>

<header>
    <div class="left">
        <img src="Logo.png" alt="Logo DHM">
        <h3>DHM - Laporan Penjualan</h3>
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

<div class="container">
    <div class="page-header">
        <h1>📊 Laporan Penjualan</h1>
        
        <form method="GET" class="filter-form">
            <div class="form-group">
                <label for="start_date">Dari Tanggal</label>
                <input type="date" id="start_date" name="start_date" class="form-control" value="<?= $start_date ?>">
            </div>
            <div class="form-group">
                <label for="end_date">Sampai Tanggal</label>
                <input type="date" id="end_date" name="end_date" class="form-control" value="<?= $end_date ?>">
            </div>
            <button type="submit" class="btn">🔍 Filter</button>
        </form>
        
        <div class="summary-cards">
            <div class="summary-card">
                <div class="summary-number"><?= format_harga($total_pendapatan) ?></div>
                <div>Total Pendapatan</div>
            </div>
            <div class="summary-card">
                <div class="summary-number"><?= mysqli_num_rows($laporan) ?></div>
                <div>Total Transaksi</div>
            </div>
        </div>
    </div>
    
    <div class="laporan-table">
        <table>
            <thead>
                <tr>
                    <th>No. Pesanan</th>
                    <th>Customer</th>
                    <th>Tanggal</th>
                    <th>Jumlah Item</th>
                    <th>Total</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = mysqli_fetch_assoc($laporan)): ?>
                <tr>
                    <td>#<?= $row['nomor_pesanan'] ?></td>
                    <td><?= $row['username'] ?></td>
                    <td><?= date('d M Y', strtotime($row['created_at'])) ?></td>
                    <td><?= $row['jumlah_item'] ?> item</td>
                    <td><?= format_harga($row['total_harga']) ?></td>
                    <td>
                        <span class="status-badge status-<?= $row['status'] ?>">
                            <?= format_status($row['status']) ?>
                        </span>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    
    <div class="export-buttons">
        <a href="export_pdf.php?start_date=<?= $start_date ?>&end_date=<?= $end_date ?>" class="btn-export">📄 Export PDF</a>
        <a href="export_excel.php?start_date=<?= $start_date ?>&end_date=<?= $end_date ?>" class="btn-export">📊 Export Excel</a>
    </div>
</div>

</body>
</html>
<?php mysqli_close($koneksi); ?>