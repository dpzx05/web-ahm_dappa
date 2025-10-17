<?php
include 'auth.php';
redirectIfNotLoggedIn();
include 'koneksi.php';

// Cek apakah keranjang tidak kosong
$user_id = $_SESSION['user_id'];
$query_keranjang = "
    SELECT k.*, m.namemotor, m.harga, m.foto, m.stockmotor 
    FROM keranjang k 
    JOIN motor m ON k.id_motor = m.idmotor 
    WHERE k.id_user = ?
";
$stmt_keranjang = mysqli_prepare($koneksi, $query_keranjang);
mysqli_stmt_bind_param($stmt_keranjang, 'i', $user_id);
mysqli_stmt_execute($stmt_keranjang);
$result_keranjang = mysqli_stmt_get_result($stmt_keranjang);

$keranjang_items = [];
$total_keranjang = 0;
$total_items = 0;

while ($item = mysqli_fetch_assoc($result_keranjang)) {
    $subtotal = $item['harga'] * $item['quantity'];
    $keranjang_items[] = [
        'id_motor' => $item['id_motor'],
        'nama' => $item['namemotor'],
        'harga' => $item['harga'],
        'quantity' => $item['quantity'],
        'foto' => $item['foto'],
        'stock' => $item['stockmotor'],
        'subtotal' => $subtotal
    ];
    $total_keranjang += $subtotal;
    $total_items += $item['quantity'];
}

// Jika keranjang kosong, redirect ke profile
if ($total_items == 0) {
    header("Location: profile.php");
    exit();
}

// Ambil data user untuk alamat pengiriman
$query_user = "SELECT username, email FROM users WHERE id = ?";
$stmt_user = mysqli_prepare($koneksi, $query_user);
mysqli_stmt_bind_param($stmt_user, 'i', $user_id);
mysqli_stmt_execute($stmt_user);
$result_user = mysqli_stmt_get_result($stmt_user);
$user = mysqli_fetch_assoc($result_user);

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['proses_checkout'])) {
    $nama_penerima = mysqli_real_escape_string($koneksi, $_POST['nama_penerima']);
    $telepon = mysqli_real_escape_string($koneksi, $_POST['telepon']);
    $alamat = mysqli_real_escape_string($koneksi, $_POST['alamat']);
    $kota = mysqli_real_escape_string($koneksi, $_POST['kota']);
    $kode_pos = mysqli_real_escape_string($koneksi, $_POST['kode_pos']);
    $catatan = mysqli_real_escape_string($koneksi, $_POST['catatan']);
    
    // Simpan data alamat ke session untuk proses selanjutnya
    $_SESSION['checkout_data'] = [
        'nama_penerima' => $nama_penerima,
        'telepon' => $telepon,
        'alamat' => $alamat,
        'kota' => $kota,
        'kode_pos' => $kode_pos,
        'catatan' => $catatan,
        'total_keranjang' => $total_keranjang,
        'total_items' => $total_items
    ];
    
    header("Location: checkout_tarif_pengiriman.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Checkout - Daffa Honda Motor</title>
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
.checkout-container {
    display: flex;
    gap: 20px;
    margin: 1rem;
}
.checkout-summary {
    flex: 1;
    background: rgba(255,255,255,0.95);
    border-radius: 8px;
    padding: 1rem;
    box-shadow: 0 0 12px rgba(0,0,0,0.2);
}
.checkout-form {
    flex: 1;
    background: rgba(255,255,255,0.95);
    border-radius: 8px;
    padding: 1rem;
    box-shadow: 0 0 12px rgba(0,0,0,0.2);
}
h2 {
    color: #7a0000;
    margin-bottom: 1rem;
    padding-bottom: 10px;
    border-bottom: 2px solid #7a0000;
}
.keranjang-item {
    display: flex;
    align-items: center;
    padding: 10px;
    border-bottom: 1px solid #ddd;
}
.keranjang-item-img {
    max-width: 80px;
    border-radius: 4px;
    margin-right: 15px;
}
.item-details {
    flex: 1;
}
.item-name {
    font-weight: bold;
    margin-bottom: 5px;
}
.item-price {
    color: #7a0000;
    font-weight: bold;
}
.total-section {
    margin-top: 20px;
    padding-top: 15px;
    border-top: 2px solid #7a0000;
    text-align: right;
    font-size: 1.2rem;
    font-weight: bold;
}
.form-group {
    margin-bottom: 15px;
}
.form-group label {
    display: block;
    margin-bottom: 5px;
    font-weight: bold;
}
.form-group input, .form-group textarea, .form-group select {
    width: 100%;
    padding: 10px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 14px;
}
.form-group textarea {
    height: 80px;
    resize: vertical;
}
.btn {
    padding: 12px 25px;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    font-weight: bold;
    text-decoration: none;
    display: inline-block;
    text-align: center;
}
.btn-primary {
    background: #7a0000;
    color: white;
    width: 100%;
    font-size: 16px;
}
.btn-primary:hover {
    background: #a30000;
}
.btn-secondary {
    background: #6c757d;
    color: white;
    margin-top: 10px;
}
.btn-secondary:hover {
    background: #545b62;
}
.alert {
    padding: 10px;
    margin-bottom: 15px;
    border-radius: 4px;
}
.alert-warning {
    background-color: #fff3cd;
    color: #856404;
    border: 1px solid #ffeaa7;
}
.checkout-steps {
    display: flex;
    justify-content: space-between;
    margin-bottom: 20px;
    position: relative;
}
.checkout-steps::before {
    content: '';
    position: absolute;
    top: 15px;
    left: 0;
    right: 0;
    height: 2px;
    background: #ddd;
    z-index: 1;
}
.step {
    text-align: center;
    position: relative;
    z-index: 2;
    background: white;
    padding: 0 10px;
}
.step-number {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    background: #ddd;
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 5px;
    font-weight: bold;
}
.step.active .step-number {
    background: #7a0000;
}
.step-label {
    font-size: 12px;
    color: #666;
}
.step.active .step-label {
    color: #7a0000;
    font-weight: bold;
}
</style>
</head>
<body>

<header>
    <div class="left">
        <img src="Logo.png" alt="Logo DHM">
        <h3>DHM - Checkout</h3>
    </div>
    <div class="right">
        <nav>
            <a href="index.php">🏠 Beranda</a>
            <a href="profile.php">👤 Profile</a>
            <img src="pal.png" alt="Logo pal">
        </nav>
    </div>
</header>

<div class="checkout-container">
    <div class="checkout-summary">
        <h2>Ringkasan Pesanan</h2>
        
        <div class="checkout-steps">
            <div class="step active">
                <div class="step-number">1</div>
                <div class="step-label">Alamat Pengiriman</div>
            </div>
            <div class="step">
                <div class="step-number">2</div>
                <div class="step-label">Pengiriman</div>
            </div>
            <div class="step">
                <div class="step-number">3</div>
                <div class="step-label">Pembayaran</div>
            </div>
        </div>
        
        <?php foreach ($keranjang_items as $item): ?>
            <div class="keranjang-item">
                <?php if (!empty($item['foto']) && file_exists('filemotor/' . $item['foto'])): ?>
                    <img src="filemotor/<?= htmlspecialchars($item['foto']) ?>" alt="<?= htmlspecialchars($item['nama']) ?>" class="keranjang-item-img">
                <?php endif; ?>
                <div class="item-details">
                    <div class="item-name"><?= htmlspecialchars($item['nama']) ?></div>
                    <div>Qty: <?= $item['quantity'] ?></div>
                    <div class="item-price">Rp <?= number_format($item['harga'], 0, ',', '.') ?></div>
                </div>
                <div class="item-subtotal">
                    Rp <?= number_format($item['subtotal'], 0, ',', '.') ?>
                </div>
            </div>
        <?php endforeach; ?>
        
        <div class="total-section">
            Total: Rp <?= number_format($total_keranjang, 0, ',', '.') ?>
        </div>
    </div>
    
    <div class="checkout-form">
        <h2>Alamat Pengiriman</h2>
        
        <form method="POST">
            <div class="form-group">
                <label for="nama_penerima">Nama Penerima *</label>
                <input type="text" id="nama_penerima" name="nama_penerima" value="<?= isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : '' ?>" required>
            </div>
            
            <div class="form-group">
                <label for="telepon">Nomor Telepon *</label>
                <input type="tel" id="telepon" name="telepon" placeholder="08xxxxxxxxxx" required>
            </div>
            
            <div class="form-group">
                <label for="alamat">Alamat Lengkap *</label>
                <textarea id="alamat" name="alamat" placeholder="Jl. Nama Jalan No. XX, RT/RW, Kelurahan" required></textarea>
            </div>
            
            <div class="form-group">
                <label for="kota">Kota/Kabupaten *</label>
                <input type="text" id="kota" name="kota" required>
            </div>
            
            <div class="form-group">
                <label for="kode_pos">Kode Pos</label>
                <input type="text" id="kode_pos" name="kode_pos" placeholder="xxxxx">
            </div>
            
            <div class="form-group">
                <label for="catatan">Catatan Pengiriman (Opsional)</label>
                <textarea id="catatan" name="catatan" placeholder="Contoh: Tinggal di perumahan, dekat masjid, dll."></textarea>
            </div>
            
            <button type="submit" name="proses_checkout" class="btn btn-primary">Lanjut ke Pengiriman</button>
            <a href="profile.php" class="btn btn-secondary">Kembali ke Keranjang</a>
        </form>
    </div>
</div>

</body>
</html>
<?php mysqli_close($koneksi); ?>