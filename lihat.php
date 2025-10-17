<?php
include 'auth.php';
include 'koneksi.php';

if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$id = $_GET['id'];
$query = "SELECT * FROM motor WHERE idmotor = ?";
$stmt = mysqli_prepare($koneksi, $query);
mysqli_stmt_bind_param($stmt, 's', $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$motor = mysqli_fetch_assoc($result);

if (!$motor) {
    header("Location: index.php");
    exit();
}

function tgl_indo($tanggal) {
    $bulan = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret',
        4 => 'April', 5 => 'Mei', 6 => 'Juni',
        7 => 'Juli', 8 => 'Agustus', 9 => 'September',
        10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];
    if (empty($tanggal)) return "";
    $parts = explode('-', $tanggal);
    if (count($parts) < 3) return $tanggal;
    return $parts[2] . ' ' . $bulan[(int)$parts[1]] . ' ' . $parts[0];
}

function format_harga($harga) {
    if (empty($harga) || $harga == 0) {
        return 'Harga belum ditentukan';
    }
    return 'Rp ' . number_format($harga, 0, ',', '.');
}

// Fungsi untuk tampilkan foto
function tampilkan_foto_detail($nama_foto, $nama_motor) {
    $folder_foto = 'filemotor/';
    $path_foto = $folder_foto . $nama_foto;
    
    if (!empty($nama_foto) && file_exists($path_foto)) {
        return '<img src="' . $path_foto . '" alt="' . htmlspecialchars($nama_motor) . '" style="max-width: 100%; height: 400px; object-fit: contain; border-radius: 8px; border: 2px solid #ddd;">';
    } else {
        return '<div style="height: 400px; background: linear-gradient(135deg, #f0f0f0, #e0e0e0); display: flex; align-items: center; justify-content: center; border-radius: 8px; border: 2px dashed #ccc;">
                    <div style="text-align: center; color: #666;">
                        <div style="font-size: 3rem;">🏍️</div>
                        <div style="font-size: 1rem; margin-top: 10px;">No Photo Available</div>
                    </div>
                </div>';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($motor['namemotor']) ?> - Detail Motor</title>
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
            line-height: 1.6;
        }
        header {
            background: linear-gradient(90deg, #7a0000, #ff0000);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 1rem;
            color: white;
            flex-wrap: wrap;
        }
        header .left, header .right {
            display: flex;
            align-items: center;
            gap: 1rem;
            flex-wrap: wrap;
        }
        header img {
            height: 50px;
            border-radius: 6px;
        }
        nav a {
            color: white;
            text-decoration: none;
            font-weight: bold;
            padding: 0.5rem;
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
        .detail-card {
            background: white;
            border-radius: 10px;
            padding: 2rem;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }
        .detail-header {
            display: flex;
            gap: 2rem;
            margin-bottom: 2rem;
        }
        .detail-image {
            flex: 1;
            text-align: center;
        }
        .detail-info {
            flex: 1;
        }
        .detail-info h1 {
            color: #7a0000;
            margin-bottom: 1rem;
            font-size: 2rem;
        }
        .detail-item {
            margin-bottom: 1rem;
            padding: 0.5rem 0;
            border-bottom: 1px solid #eee;
        }
        .detail-item strong {
            color: #7a0000;
            display: inline-block;
            min-width: 120px;
        }
        .harga {
            font-size: 2rem;
            font-weight: bold;
            color: #7a0000;
            text-align: center;
            margin: 2rem 0;
            padding: 1rem;
            background: #ffe6e6;
            border-radius: 10px;
        }
        .stock-info {
            padding: 5px 10px;
            border-radius: 5px;
            font-weight: bold;
        }
        .in-stock { background: #d4edda; color: #155724; }
        .low-stock { background: #fff3cd; color: #856404; }
        .out-of-stock { background: #f8d7da; color: #721c24; }
        .action-buttons {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
            flex-wrap: wrap;
        }
        .btn {
            padding: 1rem 2rem;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            text-align: center;
            transition: all 0.3s;
            font-weight: bold;
            font-size: 1rem;
        }
        .btn-back { background: #6c757d; color: white; }
        .btn-checkout { background: #28a745; color: white; }
        .btn-keranjang { background: #007bff; color: white; }
        .btn-login { background: #ffc107; color: black; }
        .btn:hover {
            opacity: 0.9;
            transform: translateY(-2px);
        }
        .history-content {
            margin-top: 2rem;
            padding: 1.5rem;
            background: #f8f9fa;
            border-radius: 8px;
            line-height: 1.8;
        }
        .history-content h3 {
            color: #7a0000;
            margin-bottom: 1rem;
            font-size: 1.5rem;
        }
        @media (max-width: 768px) {
            .detail-header {
                flex-direction: column;
            }
            .action-buttons {
                flex-direction: column;
            }
            .btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="left">
            <img src="Logo.png" alt="Logo DHM">
            <h3>DHM</h3>
        </div>
        <div class="right">
            <nav>
                <a href="index.php">🏠 Kembali ke Beranda</a>
            </nav>
        </div>
    </header>

    <div class="container">
        <div class="detail-card">
            <div class="detail-header">
                <div class="detail-image">
                    <?= tampilkan_foto_detail($motor['foto'], $motor['namemotor']) ?>
                </div>
                <div class="detail-info">
                    <h1><?= htmlspecialchars($motor['namemotor']) ?></h1>
                    
                    <div class="detail-item">
                        <strong>Kategori:</strong> <?= htmlspecialchars($motor['genremotor']) ?>
                    </div>
                    
                    <div class="detail-item">
                        <strong>Stok:</strong> <?= htmlspecialchars($motor['stockmotor']) ?>
                        <?php 
                        $stock = $motor['stockmotor'];
                        if ($stock > 10): ?>
                            <span class="stock-info in-stock">Tersedia</span>
                        <?php elseif ($stock > 0): ?>
                            <span class="stock-info low-stock">Stok Terbatas</span>
                        <?php else: ?>
                            <span class="stock-info out-of-stock">Stok Habis</span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="detail-item">
                        <strong>Tahun Produksi:</strong> <?= tgl_indo($motor['tahunmotor']) ?>
                    </div>
                    
                    <div class="harga">
                        <?= format_harga($motor['harga']) ?>
                    </div>

                    <div class="action-buttons">
                        <a href="index.php" class="btn btn-back">← Kembali</a>
                        
                        <?php if ($motor['stockmotor'] > 0): ?>
                            <?php if (isLoggedIn()): ?>
                                <form method="POST" action="checkout_langsung_setup.php" style="display: inline;">
                                    <input type="hidden" name="id_motor" value="<?= $motor['idmotor'] ?>">
                                    <button type="submit" class="btn btn-checkout">🚀 Checkout Langsung</button>
                                </form>
                                
                                <form method="POST" action="profile.php" style="display: inline;">
                                    <input type="hidden" name="action" value="tambah">
                                    <input type="hidden" name="id_motor" value="<?= $motor['idmotor'] ?>">
                                    <button type="submit" class="btn btn-keranjang">🛒 Tambah ke Keranjang</button>
                                </form>
                            <?php else: ?>
                                <a href="login.php" class="btn btn-login">🔐 Login untuk Membeli</a>
                            <?php endif; ?>
                        <?php else: ?>
                            <button class="btn" style="background: #6c757d; color: white;" disabled>⚠ Stok Habis</button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <?php if (!empty($motor['historymotor'])): ?>
                <div class="history-content">
                    <h3>📖 Sejarah & Spesifikasi</h3>
                    <div><?= nl2br(htmlspecialchars($motor['historymotor'])) ?></div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
<?php mysqli_close($koneksi); ?>