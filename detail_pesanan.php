<?php
include 'auth.php';
redirectIfNotLoggedIn();
include 'koneksi.php';

if (!isset($_GET['id'])) {
    header("Location: lihat_pesanan.php?status=gagal&pesan=ID pesanan tidak valid");
    exit();
}

$id_pesanan = mysqli_real_escape_string($koneksi, $_GET['id']);
$user_id = $_SESSION['user_id'];

// Ambil detail pesanan - PERBAIKAN: Sesuai struktur database
$query_pesanan = "
    SELECT p.*, u.username, u.email 
    FROM pesanan p 
    JOIN users u ON p.id_user = u.id 
    WHERE p.id_pesanan = ? AND p.id_user = ?
";
$stmt = mysqli_prepare($koneksi, $query_pesanan);
mysqli_stmt_bind_param($stmt, 'ii', $id_pesanan, $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) === 0) {
    header("Location: lihat_pesanan.php?status=gagal&pesan=Pesanan tidak ditemukan");
    exit();
}

$pesanan = mysqli_fetch_assoc($result);

// Ambil items pesanan
$query_items = "
    SELECT d.*, m.namemotor, m.harga, m.foto 
    FROM detail_pesanan d 
    JOIN motor m ON d.id_motor = m.idmotor 
    WHERE d.id_pesanan = ?
";
$stmt_items = mysqli_prepare($koneksi, $query_items);
mysqli_stmt_bind_param($stmt_items, 'i', $id_pesanan);
mysqli_stmt_execute($stmt_items);
$result_items = mysqli_stmt_get_result($stmt_items);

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
    <title>Detail Pesanan #<?= $pesanan['id_pesanan'] ?> - DHM</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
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
            max-width: 1000px;
            margin: 0 auto;
            box-shadow: 0 0 20px rgba(0,0,0,0.3);
            border: 2px solid #7a0000;
        }

        h1 { color: #7a0000; margin-bottom: 20px; }

        .invoice-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 2px solid #7a0000;
        }

        .status-badge {
            padding: 10px 20px;
            border-radius: 20px;
            font-weight: bold;
            font-size: 1.1em;
        }

        .status-pending { background: #fff3cd; color: #856404; }
        .status-paid { background: #d1ecf1; color: #0c5460; }
        .status-processing { background: #ffeaa7; color: #856404; }
        .status-shipped { background: #cce7ff; color: #004085; }
        .status-delivered { background: #d4edda; color: #155724; }
        .status-cancelled { background: #f8d7da; color: #721c24; }

        .customer-info, .order-info {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
        }

        .info-item { margin-bottom: 10px; }
        .info-label { font-weight: bold; color: #7a0000; }

        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }

        .items-table th, .items-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        .items-table th {
            background: #7a0000;
            color: white;
        }

        .total-section {
            text-align: right;
            margin-top: 20px;
            font-size: 1.2em;
            font-weight: bold;
        }

        .btn {
            padding: 10px 20px;
            margin: 5px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }

        .btn-primary { background: #7a0000; color: white; }
        .btn-secondary { background: #6c757d; color: white; }
    </style>
</head>
<body>

<header>
    <div class="left">
        <img src="Logo.png" alt="Logo DHM">
        <h3>DHM - Detail Pesanan</h3>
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
    <div class="invoice-header">
        <div>
            <h1>Invoice Pesanan</h1>
            <p>Tanggal: <?= tgl_indo($pesanan['created_at']) ?></p>
            <p>Nomor Pesanan: <?= $pesanan['nomor_pesanan'] ?></p>
        </div>
        <div class="status-badge status-<?= $pesanan['status'] ?>">
            <?= format_status($pesanan['status']) ?>
        </div>
    </div>

    <div class="info-grid">
        <div class="customer-info">
            <h3>Informasi Customer</h3>
            <div class="info-item">
                <span class="info-label">Nama:</span> <?= $pesanan['username'] ?>
            </div>
            <div class="info-item">
                <span class="info-label">Email:</span> <?= $pesanan['email'] ?>
            </div>
        </div>

        <div class="order-info">
            <h3>Informasi Pengiriman</h3>
            <div class="info-item">
                <span class="info-label">Nama Penerima:</span> <?= $pesanan['nama_penerima'] ?? 'Belum diisi' ?>
            </div>
            <div class="info-item">
                <span class="info-label">Telepon:</span> <?= $pesanan['telepon'] ?? 'Belum diisi' ?>
            </div>
            <div class="info-item">
                <span class="info-label">Alamat:</span> <?= $pesanan['alamat'] ?? 'Belum diisi' ?>
            </div>
            <div class="info-item">
                <span class="info-label">Kota:</span> <?= $pesanan['kota'] ?? 'Belum diisi' ?>
            </div>
        </div>
    </div>

    <h3>Items Pesanan</h3>
    <table class="items-table">
        <thead>
            <tr>
                <th>Item</th>
                <th>Harga</th>
                <th>Qty</th>
                <th>Subtotal</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $total_pesanan = 0;
            while ($item = mysqli_fetch_assoc($result_items)): 
                $subtotal = $item['harga'] * $item['quantity'];
                $total_pesanan += $subtotal;
            ?>
                <tr>
                    <td><?= $item['namemotor'] ?></td>
                    <td><?= format_harga($item['harga']) ?></td>
                    <td><?= $item['quantity'] ?></td>
                    <td><?= format_harga($subtotal) ?></td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>

    <div class="total-section">
        <div>Total Pesanan: <?= format_harga($pesanan['total_harga']) ?></div>
        <?php if ($pesanan['ongkir']): ?>
            <div>Ongkos Kirim: <?= format_harga($pesanan['ongkir']) ?></div>
        <?php endif; ?>
    </div>

    <div style="text-align: center; margin-top: 30px;">
        <a href="lihat_pesanan.php" class="btn btn-secondary">← Kembali</a>
        <?php if ($pesanan['status'] == 'pending'): ?>
            <a href="bayar.php?id=<?= $pesanan['id_pesanan'] ?>" class="btn btn-primary">💳 Bayar Sekarang</a>
        <?php endif; ?>
        <a href="cetak_invoice.php?id=<?= $pesanan['id_pesanan'] ?>" target="_blank" class="btn btn-secondary">🖨️ Cetak Invoice</a>
    </div>
</div>

</body>
</html>
<?php mysqli_close($koneksi); ?>