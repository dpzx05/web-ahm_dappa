<?php
include 'auth.php';
redirectIfNotLoggedIn();
include 'koneksi.php';

// Di bagian simpan pesanan, perbaiki querynya:
$query_pesanan = "INSERT INTO pesanan (nomor_pesanan, id_user, nama_penerima, telepon, alamat, kota, kode_pos, catatan, kurir, layanan, ongkir, metode_bayar, total_harga, status, created_at) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())";

$stmt_pesanan = mysqli_prepare($koneksi, $query_pesanan);
mysqli_stmt_bind_param($stmt_pesanan, 'sissssssssdsd', 
    $nomor_pesanan, 
    $user_id,
    $checkout_data['nama_penerima'],
    $checkout_data['telepon'],
    $checkout_data['alamat'],
    $checkout_data['kota'],
    $checkout_data['kode_pos'],
    $checkout_data['catatan'],
    $checkout_data['pengiriman']['kurir'],
    $checkout_data['pengiriman']['layanan'],
    $checkout_data['pengiriman']['tarif'],
    $metode_bayar,
    $total_bayar
);

// Cek apakah ada data checkout dari step sebelumnya
if (!isset($_SESSION['checkout_data']) || !isset($_SESSION['checkout_data']['pengiriman'])) {
    header("Location: checkout.php");
    exit();
}

$checkout_data = $_SESSION['checkout_data'];
$user_id = $_SESSION['user_id'];

// Ambil data keranjang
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
$total_keranjang = $checkout_data['total_keranjang'];
$ongkir = $checkout_data['pengiriman']['tarif'];
$total_bayar = $total_keranjang + $ongkir;

while ($item = mysqli_fetch_assoc($result_keranjang)) {
    $keranjang_items[] = $item;
}

// Metode pembayaran
$metode_pembayaran = [
    'transfer' => [
        'nama' => 'Transfer Bank',
        'bank' => ['BCA', 'BNI', 'BRI', 'Mandiri'],
        'instruksi' => 'Transfer ke rekening yang akan ditampilkan setelah konfirmasi'
    ],
    'cod' => [
        'nama' => 'Cash on Delivery (COD)',
        'instruksi' => 'Bayar tunai ketika barang sampai (biaya tambahan Rp 50.000)'
    ],
    'kredit' => [
        'nama' => 'Kartu Kredit',
        'instruksi' => 'Pembayaran dengan kartu kredit (biaya admin 2%)'
    ]
];

// Handle konfirmasi checkout
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['konfirmasi_checkout'])) {
    $metode_bayar = mysqli_real_escape_string($koneksi, $_POST['metode_bayar']);
    
    // Simpan data pembayaran ke session
    $_SESSION['checkout_data']['metode_bayar'] = $metode_bayar;
    $_SESSION['checkout_data']['total_bayar'] = $total_bayar;
    
    // Generate nomor pesanan
    $nomor_pesanan = 'DHM' . date('Ymd') . str_pad($user_id, 4, '0', STR_PAD_LEFT) . rand(1000, 9999);
    
    // Mulai transaction
    mysqli_begin_transaction($koneksi);
    
    try {
        // 1. Simpan data pesanan
        $query_pesanan = "INSERT INTO pesanan (nomor_pesanan, id_user, total_harga, status, created_at) VALUES (?, ?, ?, 'pending', NOW())";
        $stmt_pesanan = mysqli_prepare($koneksi, $query_pesanan);
        mysqli_stmt_bind_param($stmt_pesanan, 'sid', $nomor_pesanan, $user_id, $total_bayar);
        mysqli_stmt_execute($stmt_pesanan);
        $id_pesanan = mysqli_insert_id($koneksi);
        
        // 2. Simpan detail pesanan
        foreach ($keranjang_items as $item) {
            $query_detail = "INSERT INTO detail_pesanan (id_pesanan, id_motor, quantity, harga) VALUES (?, ?, ?, ?)";
            $stmt_detail = mysqli_prepare($koneksi, $query_detail);
            mysqli_stmt_bind_param($stmt_detail, 'iiid', $id_pesanan, $item['id_motor'], $item['quantity'], $item['harga']);
            mysqli_stmt_execute($stmt_detail);
            
            // Update stok motor
            $query_update_stok = "UPDATE motor SET stockmotor = stockmotor - ? WHERE idmotor = ?";
            $stmt_update = mysqli_prepare($koneksi, $query_update_stok);
            mysqli_stmt_bind_param($stmt_update, 'ii', $item['quantity'], $item['id_motor']);
            mysqli_stmt_execute($stmt_update);
        }
        
        // 3. Kosongkan keranjang
        $query_kosongkan = "DELETE FROM keranjang WHERE id_user = ?";
        $stmt_kosongkan = mysqli_prepare($koneksi, $query_kosongkan);
        mysqli_stmt_bind_param($stmt_kosongkan, 'i', $user_id);
        mysqli_stmt_execute($stmt_kosongkan);
        
        // Commit transaction
        mysqli_commit($koneksi);
        
        // Redirect ke halaman konfirmasi
        $_SESSION['nomor_pesanan'] = $nomor_pesanan;
        header("Location: konfirmasi_pesanan.php");
        exit();
        
    } catch (Exception $e) {
        // Rollback transaction jika error
        mysqli_rollback($koneksi);
        $error_message = "Terjadi kesalahan saat memproses pesanan: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Konfirmasi Pembayaran - Daffa Honda Motor</title>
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
.alamat-section, .pengiriman-section {
    background: #f8f9fa;
    padding: 15px;
    border-radius: 6px;
    margin-bottom: 20px;
}
.alamat-section h3, .pengiriman-section h3 {
    margin-bottom: 10px;
    color: #333;
}
.metode-bayar-option {
    border: 2px solid #ddd;
    border-radius: 6px;
    padding: 15px;
    margin-bottom: 10px;
    cursor: pointer;
    transition: all 0.3s;
}
.metode-bayar-option:hover {
    border-color: #7a0000;
    background: #fff5f5;
}
.metode-bayar-option.selected {
    border-color: #7a0000;
    background: #ffe6e6;
}
.metode-bayar-option input[type="radio"] {
    margin-right: 10px;
}
.metode-details h4 {
    margin: 0 0 5px 0;
    color: #333;
}
.metode-details p {
    margin: 0;
    color: #666;
    font-size: 14px;
}
.total-section {
    margin-top: 20px;
    padding-top: 15px;
    border-top: 2px solid #7a0000;
}
.total-row {
    display: flex;
    justify-content: space-between;
    margin-bottom: 10px;
}
.total-final {
    font-size: 1.2rem;
    font-weight: bold;
    color: #7a0000;
    border-top: 2px solid #7a0000;
    padding-top: 10px;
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
.step.completed .step-number {
    background: #28a745;
}
.step-label {
    font-size: 12px;
    color: #666;
}
.step.active .step-label {
    color: #7a0000;
    font-weight: bold;
}
.step.completed .step-label {
    color: #28a745;
}
.alert {
    padding: 10px;
    margin-bottom: 15px;
    border-radius: 4px;
}
.alert-error {
    background-color: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}
.terms {
    margin-top: 15px;
    font-size: 12px;
    color: #666;
}
.terms input {
    margin-right: 5px;
}
</style>
</head>
<body>

<header>
    <div class="left">
        <img src="Logo.png" alt="Logo DHM">
        <h3>DHM - Konfirmasi Pembayaran</h3>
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
            <div class="step completed">
                <div class="step-number">✓</div>
                <div class="step-label">Alamat Pengiriman</div>
            </div>
            <div class="step completed">
                <div class="step-number">✓</div>
                <div class="step-label">Pengiriman</div>
            </div>
            <div class="step active">
                <div class="step-number">3</div>
                <div class="step-label">Pembayaran</div>
            </div>
        </div>
        
        <div class="alamat-section">
            <h3>Alamat Pengiriman</h3>
            <p><strong><?= htmlspecialchars($checkout_data['nama_penerima']) ?></strong> | <?= htmlspecialchars($checkout_data['telepon']) ?></p>
            <p><?= htmlspecialchars($checkout_data['alamat']) ?></p>
            <p><?= htmlspecialchars($checkout_data['kota']) ?> - <?= htmlspecialchars($checkout_data['kode_pos']) ?></p>
        </div>
        
        <div class="pengiriman-section">
            <h3>Pengiriman</h3>
            <p><strong><?= htmlspecialchars($checkout_data['pengiriman']['kurir']) ?> - <?= htmlspecialchars($checkout_data['pengiriman']['layanan']) ?></strong></p>
            <p>Estimasi: <?= htmlspecialchars($checkout_data['pengiriman']['estimasi']) ?></p>
            <p>Berat: <?= $checkout_data['total_berat'] ?> kg</p>
        </div>
        
        <?php foreach ($keranjang_items as $item): ?>
            <div class="keranjang-item">
                <div class="item-details">
                    <div class="item-name"><?= htmlspecialchars($item['namemotor']) ?></div>
                    <div>Qty: <?= $item['quantity'] ?> × Rp <?= number_format($item['harga'], 0, ',', '.') ?></div>
                </div>
                <div class="item-subtotal">
                    Rp <?= number_format($item['harga'] * $item['quantity'], 0, ',', '.') ?>
                </div>
            </div>
        <?php endforeach; ?>
        
        <div class="total-section">
            <div class="total-row">
                <span>Subtotal:</span>
                <span>Rp <?= number_format($total_keranjang, 0, ',', '.') ?></span>
            </div>
            <div class="total-row">
                <span>Ongkos Kirim:</span>
                <span>Rp <?= number_format($ongkir, 0, ',', '.') ?></span>
            </div>
            <div class="total-row total-final">
                <span>Total Pembayaran:</span>
                <span>Rp <?= number_format($total_bayar, 0, ',', '.') ?></span>
            </div>
        </div>
    </div>
    
    <div class="checkout-form">
        <h2>Pilih Metode Pembayaran</h2>
        
        <?php if (isset($error_message)): ?>
            <div class="alert alert-error">
                <?= $error_message ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" id="pembayaranForm">
            <?php foreach ($metode_pembayaran as $kode => $metode): ?>
                <div class="metode-bayar-option">
                    <label style="display: block; cursor: pointer;">
                        <input type="radio" name="metode_bayar" value="<?= $kode ?>" required>
                        <div class="metode-details">
                            <h4><?= htmlspecialchars($metode['nama']) ?></h4>
                            <p><?= htmlspecialchars($metode['instruksi']) ?></p>
                        </div>
                    </label>
                </div>
            <?php endforeach; ?>
            
            <div class="terms">
                <label>
                    <input type="checkbox" name="agree_terms" required>
                    Saya menyetujui <a href="#">Syarat dan Ketentuan</a> yang berlaku
                </label>
            </div>
            
            <button type="submit" name="konfirmasi_checkout" class="btn btn-primary">Konfirmasi & Bayar</button>
            <a href="checkout_tarif_pengiriman.php" class="btn btn-secondary">Kembali ke Pengiriman</a>
        </form>
    </div>
</div>

<script>
document.getElementById('pembayaranForm').addEventListener('submit', function(e) {
    const metodeBayar = document.querySelector('input[name="metode_bayar"]:checked');
    const agreeTerms = document.querySelector('input[name="agree_terms"]:checked');
    
    if (!metodeBayar) {
        alert('Pilih metode pembayaran terlebih dahulu!');
        e.preventDefault();
        return;
    }
    
    if (!agreeTerms) {
        alert('Anda harus menyetujui syarat dan ketentuan!');
        e.preventDefault();
        return;
    }
    
    if (!confirm('Apakah Anda yakin ingin melanjutkan pembayaran?')) {
        e.preventDefault();
        return;
    }
});
</script>

</body>
</html>
<?php mysqli_close($koneksi); ?>