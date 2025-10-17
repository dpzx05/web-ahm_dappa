<?php
include 'auth.php';
redirectIfNotLoggedIn();

if (!isset($_SESSION['nomor_pesanan'])) {
    header("Location: profile.php");
    exit();
}

$nomor_pesanan = $_SESSION['nomor_pesanan'];
// Clear session data setelah digunakan
unset($_SESSION['nomor_pesanan']);
unset($_SESSION['checkout_data']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pesanan Berhasil - Daffa Honda Motor</title>
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
body {
    font-family: Arial, sans-serif;
    background: url('gif.gif') no-repeat center center fixed;
    background-size: cover;
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 100vh;
}
.success-container {
    background: rgba(255,255,255,0.95);
    border-radius: 10px;
    padding: 2rem;
    box-shadow: 0 0 20px rgba(0,0,0,0.2);
    text-align: center;
    max-width: 500px;
    width: 90%;
}
.success-icon {
    font-size: 4rem;
    color: #28a745;
    margin-bottom: 1rem;
}
h1 {
    color: #28a745;
    margin-bottom: 1rem;
}
.nomor-pesanan {
    background: #f8f9fa;
    padding: 1rem;
    border-radius: 5px;
    margin: 1rem 0;
    font-size: 1.2rem;
    font-weight: bold;
}
.btn {
    display: inline-block;
    padding: 10px 20px;
    background: #7a0000;
    color: white;
    text-decoration: none;
    border-radius: 5px;
    margin: 5px;
    transition: background 0.3s;
}
.btn:hover {
    background: #a30000;
}
</style>
</head>
<body>
    <div class="success-container">
        <div class="success-icon">✅</div>
        <h1>Pesanan Berhasil!</h1>
        <p>Terima kasih telah berbelanja di Daffa Honda Motor</p>
        
        <div class="nomor-pesanan">
            Nomor Pesanan: <?= htmlspecialchars($nomor_pesanan) ?>
        </div>
        
        <p>Kami akan mengirimkan konfirmasi pembayaran melalui email.</p>
        
        <div>
            <a href="index.php" class="btn">Kembali ke Beranda</a>
            <a href="profile.php" class="btn">Lihat Pesanan</a>
        </div>
    </div>
</body>
</html>