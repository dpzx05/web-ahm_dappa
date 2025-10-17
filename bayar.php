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

// Cek apakah pesanan milik user dan status pending
$query = "SELECT * FROM pesanan WHERE id_pesanan = ? AND id_user = ? AND status = 'pending'";
$stmt = mysqli_prepare($koneksi, $query);
mysqli_stmt_bind_param($stmt, 'ii', $id_pesanan, $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) === 0) {
    header("Location: lihat_pesanan.php?status=gagal&pesan=Pesanan tidak ditemukan atau sudah dibayar");
    exit();
}

$pesanan = mysqli_fetch_assoc($result);

// Proses pembayaran (simulasi)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $update_query = "UPDATE pesanan SET status = 'paid' WHERE id_pesanan = ?";
    $update_stmt = mysqli_prepare($koneksi, $update_query);
    mysqli_stmt_bind_param($update_stmt, 'i', $id_pesanan);
    
    if (mysqli_stmt_execute($update_stmt)) {
        header("Location: lihat_pesanan.php?status=sukses&pesan=Pembayaran berhasil");
        exit();
    } else {
        header("Location: bayar.php?id=$id_pesanan&status=gagal&pesan=Gagal memproses pembayaran");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bayar Pesanan - DHM</title>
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
            max-width: 600px;
            margin: 0 auto;
            box-shadow: 0 0 20px rgba(0,0,0,0.3);
            border: 2px solid #7a0000;
        }
        
        h1 { color: #7a0000; text-align: center; margin-bottom: 20px; }
        
        .btn { 
            padding: 10px 20px; 
            background: #7a0000; 
            color: white; 
            border: none; 
            border-radius: 5px; 
            cursor: pointer; 
            width: 100%;
            font-size: 1.1em;
        }
        
        .payment-info {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin: 20px 0;
        }
    </style>
</head>
<body>

<header>
    <div class="left">
        <img src="Logo.png" alt="Logo DHM">
        <h3>DHM - Pembayaran</h3>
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
    <h1>💳 Pembayaran Pesanan</h1>
    
    <div class="payment-info">
        <p><strong>Nomor Pesanan:</strong> <?= $pesanan['nomor_pesanan'] ?></p>
        <p><strong>Total yang harus dibayar:</strong> Rp <?= number_format($pesanan['total_harga'], 0, ',', '.') ?></p>
    </div>
    
    <form method="POST">
        <h3>Pilih Metode Pembayaran:</h3>
        <div style="margin: 15px 0;">
            <input type="radio" id="bank" name="metode" value="bank" checked>
            <label for="bank">Transfer Bank</label><br>
            
            <input type="radio" id="ewallet" name="metode" value="ewallet">
            <label for="ewallet">E-Wallet</label><br>
            
            <input type="radio" id="cod" name="metode" value="cod">
            <label for="cod">Cash on Delivery (COD)</label>
        </div>
        
        <button type="submit" class="btn" onclick="return confirm('Konfirmasi pembayaran?')">
            💳 Konfirmasi Pembayaran
        </button>
    </form>
    
    <div style="text-align: center; margin-top: 15px;">
        <a href="detail_pesanan.php?id=<?= $id_pesanan ?>">← Kembali ke Detail Pesanan</a>
    </div>
</div>

</body>
</html>
<?php mysqli_close($koneksi); ?>