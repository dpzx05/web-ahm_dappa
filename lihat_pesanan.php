<?php
include 'auth.php';
redirectIfNotLoggedIn();
include 'koneksi.php';

// Ambil data pesanan user
$user_id = $_SESSION['user_id'];

// PERBAIKAN: Query yang benar sesuai struktur database
$query = "
    SELECT p.*, 
           GROUP_CONCAT(CONCAT(m.namemotor, ' (Qty: ', d.quantity, ')') SEPARATOR ', ') as items,
           COUNT(d.id_detail) as total_items
    FROM pesanan p 
    LEFT JOIN detail_pesanan d ON p.id_pesanan = d.id_pesanan 
    LEFT JOIN motor m ON d.id_motor = m.idmotor 
    WHERE p.id_user = ? 
    GROUP BY p.id_pesanan 
    ORDER BY p.created_at DESC  -- PERBAIKAN: Kolom yang benar adalah created_at
";

$stmt = mysqli_prepare($koneksi, $query);
mysqli_stmt_bind_param($stmt, 'i', $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

function format_status($status) {
    $statuses = [
        'pending' => '🟡 Menunggu Pembayaran',
        'paid' => '🔵 Sudah Dibayar',
        'processing' => '🟠 Diproses',  // PERBAIKAN: Sesuai enum di database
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
    
    // Handle timestamp format
    if (strpos($tanggal, ' ') !== false) {
        $parts = explode(' ', $tanggal);
        $tanggal = $parts[0];
    }
    
    $parts = explode('-', $tanggal);
    if (count($parts) < 3) return $tanggal;
    
    return $parts[2] . ' ' . $bulan[(int)$parts[1]] . ' ' . $parts[0];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lihat Pesanan - Daffa Honda Motor</title>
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
            color: #000;
            padding: 20px;
            min-height: 100vh;
        }

        header {
            background: linear-gradient(90deg, #7a0000, #ff0000);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 1rem 2rem;
            color: white;
            margin-bottom: 20px;
            border-radius: 10px;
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
            background-color: #ffffff;
            border-radius: 15px;
            padding: 30px;
            max-width: 1200px;
            margin: 0 auto;
            box-shadow: 0 0 20px rgba(0,0,0,0.3);
            border: 2px solid #7a0000;
        }

        h1 {
            text-align: center;
            color: #7a0000;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 3px solid #7a0000;
        }

        .pesanan-card {
            background: #f9f9f9;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            border: 2px solid #ddd;
            transition: all 0.3s;
        }

        .pesanan-card:hover {
            border-color: #7a0000;
            box-shadow: 0 5px 15px rgba(122, 0, 0, 0.2);
        }

        .pesanan-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid #ddd;
        }

        .pesanan-id {
            font-size: 1.2em;
            font-weight: bold;
            color: #7a0000;
        }

        .pesanan-status {
            padding: 5px 15px;
            border-radius: 20px;
            font-weight: bold;
            font-size: 0.9em;
        }

        .status-pending { background: #fff3cd; color: #856404; }
        .status-paid { background: #d1ecf1; color: #0c5460; }
        .status-processing { background: #ffeaa7; color: #856404; }
        .status-shipped { background: #cce7ff; color: #004085; }
        .status-delivered { background: #d4edda; color: #155724; }
        .status-cancelled { background: #f8d7da; color: #721c24; }

        .pesanan-detail {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
            margin-bottom: 15px;
        }

        .detail-item {
            background: white;
            padding: 10px;
            border-radius: 5px;
            border-left: 4px solid #7a0000;
        }

        .detail-label {
            font-weight: bold;
            color: #7a0000;
            font-size: 0.9em;
        }

        .detail-value {
            font-size: 1em;
        }

        .pesanan-items {
            background: white;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 15px;
        }

        .items-title {
            font-weight: bold;
            color: #7a0000;
            margin-bottom: 10px;
        }

        .pesanan-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
        }

        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            text-decoration: none;
            text-align: center;
            transition: all 0.3s;
            font-size: 0.9em;
        }

        .btn-detail {
            background: #007bff;
            color: white;
        }

        .btn-detail:hover {
            background: #0056b3;
        }

        .btn-bayar {
            background: #28a745;
            color: white;
        }

        .btn-bayar:hover {
            background: #218838;
        }

        .btn-cetak {
            background: #6c757d;
            color: white;
        }

        .btn-cetak:hover {
            background: #545b62;
        }

        .empty-state {
            text-align: center;
            padding: 50px;
            background: #f8f9fa;
            border-radius: 10px;
            border: 2px dashed #ddd;
        }

        .empty-state img {
            max-width: 100px;
            margin-bottom: 20px;
        }

        .filter-section {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            gap: 15px;
            align-items: center;
            flex-wrap: wrap;
        }

        .filter-select {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            background: white;
        }

        .btn-filter {
            background: #7a0000;
            color: white;
            padding: 8px 16px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        @media (max-width: 768px) {
            .pesanan-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
            
            .pesanan-detail {
                grid-template-columns: 1fr;
            }
            
            .pesanan-actions {
                justify-content: center;
                flex-wrap: wrap;
            }
            
            .filter-section {
                flex-direction: column;
                align-items: stretch;
            }
        }
    </style>
</head>
<body>

<header>
    <div class="left">
        <img src="Logo.png" alt="Logo DHM">
        <h3>DHM - Lihat Pesanan</h3>
    </div>
    <div class="right">
        <nav>
            <a href="index.php">🏠 Beranda</a>
            <a href="profile.php">👤 Profile</a>
            <a href="keranjang.php">🛒 Keranjang</a>
            <a href="lihat_pesanan.php">📦 Pesanan</a>
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="logout.php" style="color: #ffcc00;">🔒 Logout (<?= htmlspecialchars($_SESSION['role']) ?>)</a>
            <?php else: ?>
                <a href="login.php">🔑 Login</a>
            <?php endif; ?>
            <img src="pal.png" alt="Logo pal">
        </nav>
    </div>
</header>

<div class="container">
    <h1>📦 Daftar Pesanan Anda</h1>
    
    <?php if (isset($_GET['status'])): ?>
        <div style="padding: 15px; margin-bottom: 20px; border-radius: 5px; background: <?= $_GET['status'] === 'sukses' ? '#d4edda' : '#f8d7da' ?>; color: <?= $_GET['status'] === 'sukses' ? '#155724' : '#721c24' ?>;">
            <?= $_GET['status'] === 'sukses' ? '✅ ' . ($_GET['pesan'] ?? 'Operasi berhasil') : '❌ ' . ($_GET['pesan'] ?? 'Terjadi kesalahan') ?>
        </div>
    <?php endif; ?>

    <div class="filter-section">
        <label><strong>Filter Status:</strong></label>
        <select class="filter-select" onchange="filterPesanan(this.value)">
            <option value="">Semua Status</option>
            <option value="pending">Menunggu Pembayaran</option>
            <option value="paid">Sudah Dibayar</option>
            <option value="processing">Diproses</option>
            <option value="shipped">Dikirim</option>
            <option value="delivered">Selesai</option>
            <option value="cancelled">Dibatalkan</option>
        </select>
        
        <label><strong>Urutkan:</strong></label>
        <select class="filter-select" onchange="sortPesanan(this.value)">
            <option value="terbaru">Terbaru</option>
            <option value="terlama">Terlama</option>
            <option value="harga-tinggi">Harga Tertinggi</option>
            <option value="harga-rendah">Harga Terendah</option>
        </select>
    </div>

    <?php if (mysqli_num_rows($result) > 0): ?>
        <?php while ($pesanan = mysqli_fetch_assoc($result)): ?>
            <div class="pesanan-card" data-status="<?= $pesanan['status'] ?>">
                <div class="pesanan-header">
                    <div class="pesanan-id">Pesanan #<?= $pesanan['id_pesanan'] ?></div>
                    <div class="pesanan-status status-<?= $pesanan['status'] ?>">
                        <?= format_status($pesanan['status']) ?>
                    </div>
                </div>
                
                <div class="pesanan-detail">
                    <div class="detail-item">
                        <div class="detail-label">Nomor Pesanan</div>
                        <div class="detail-value"><?= $pesanan['nomor_pesanan'] ?></div>
                    </div>
                    
                    <div class="detail-item">
                        <div class="detail-label">Tanggal Pesanan</div>
                        <div class="detail-value"><?= tgl_indo($pesanan['created_at']) ?></div>
                    </div>
                    
                    <div class="detail-item">
                        <div class="detail-label">Total Pesanan</div>
                        <div class="detail-value"><?= format_harga($pesanan['total_harga']) ?></div>
                    </div>
                    
                    <div class="detail-item">
                        <div class="detail-label">Jumlah Item</div>
                        <div class="detail-value"><?= $pesanan['total_items'] ?> item</div>
                    </div>
                </div>
                
                <div class="pesanan-items">
                    <div class="items-title">📋 Item Pesanan:</div>
                    <div><?= $pesanan['items'] ?? 'Tidak ada item' ?></div>
                </div>
                
                <div class="pesanan-actions">
                    <a href="detail_pesanan.php?id=<?= $pesanan['id_pesanan'] ?>" class="btn btn-detail">
                        👁️ Detail Pesanan
                    </a>
                    
                    <?php if ($pesanan['status'] == 'pending'): ?>
                        <a href="bayar.php?id=<?= $pesanan['id_pesanan'] ?>" class="btn btn-bayar">
                            💳 Bayar Sekarang
                        </a>
                    <?php endif; ?>
                    
                    <a href="cetak_invoice.php?id=<?= $pesanan['id_pesanan'] ?>" target="_blank" class="btn btn-cetak">
                        🖨️ Cetak Invoice
                    </a>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="empty-state">
            <div style="font-size: 4em;">📦</div>
            <h3>Belum ada pesanan</h3>
            <p>Anda belum melakukan pemesanan motor.</p>
            <a href="index.php" class="btn" style="background: #7a0000; color: white; padding: 10px 20px; margin-top: 15px;">
                🏍️ Lihat Daftar Motor
            </a>
        </div>
    <?php endif; ?>
</div>

<script>
function filterPesanan(status) {
    const cards = document.querySelectorAll('.pesanan-card');
    cards.forEach(card => {
        if (status === '' || card.getAttribute('data-status') === status) {
            card.style.display = 'block';
        } else {
            card.style.display = 'none';
        }
    });
}

function sortPesanan(urut) {
    // Implementasi sorting bisa ditambahkan jika diperlukan
    alert('Fitur sorting akan datang!');
}
</script>

</body>
</html>
<?php mysqli_close($koneksi); ?>