<?php
include 'auth.php';
redirectIfNotLoggedIn();
include 'koneksi.php';

// Cek apakah ada data checkout dari step sebelumnya
if (!isset($_SESSION['checkout_data'])) {
    header("Location: checkout.php");
    exit();
}

$checkout_data = $_SESSION['checkout_data'];
$user_id = $_SESSION['user_id'];

// Ambil data keranjang
$query_keranjang = "
    SELECT k.*, m.namemotor, m.harga, m.foto 
    FROM keranjang k 
    JOIN motor m ON k.id_motor = m.idmotor 
    WHERE k.id_user = ?
";
$stmt_keranjang = mysqli_prepare($koneksi, $query_keranjang);
mysqli_stmt_bind_param($stmt_keranjang, 'i', $user_id);
mysqli_stmt_execute($stmt_keranjang);
$result_keranjang = mysqli_stmt_get_result($stmt_keranjang);

$keranjang_items = [];
$total_berat = 0; // Estimasi berat total dalam kg

while ($item = mysqli_fetch_assoc($result_keranjang)) {
    $keranjang_items[] = $item;
    // Estimasi: 1 motor = 100kg (sesuaikan dengan kebutuhan)
    $total_berat += $item['quantity'] * 100;
}

// Data layanan kurir (simulasi)
$layanan_kurir = [
    'jne' => [
        'nama' => 'JNE',
        'layanan' => [
            'REG' => ['nama' => 'REG (Reguler)', 'estimasi' => '2-3 hari', 'harga_per_kg' => 10000],
            'YES' => ['nama' => 'YES (Yakin Esok Sampai)', 'estimasi' => '1-2 hari', 'harga_per_kg' => 20000]
        ]
    ],
    'tiki' => [
        'nama' => 'TIKI',
        'layanan' => [
            'REG' => ['nama' => 'REG (Reguler)', 'estimasi' => '2-4 hari', 'harga_per_kg' => 12000],
            'ONS' => ['nama' => 'ONS (Over Night Service)', 'estimasi' => '1 hari', 'harga_per_kg' => 25000]
        ]
    ],
    'pos' => [
        'nama' => 'POS Indonesia',
        'layanan' => [
            'Paket Kilat Khusus' => ['nama' => 'Paket Kilat Khusus', 'estimasi' => '2-3 hari', 'harga_per_kg' => 8000],
            'Express Next Day' => ['nama' => 'Express Next Day', 'estimasi' => '1 hari', 'harga_per_kg' => 22000]
        ]
    ]
];

// Hitung tarif untuk setiap layanan
$tarif_pengiriman = [];
foreach ($layanan_kurir as $kode_kurir => $kurir) {
    foreach ($kurir['layanan'] as $kode_layanan => $layanan) {
        $tarif = $layanan['harga_per_kg'] * $total_berat;
        // Minimum tarif
        if ($tarif < 20000) $tarif = 20000;
        
        $tarif_pengiriman[] = [
            'kurir' => $kurir['nama'],
            'kode_kurir' => $kode_kurir,
            'layanan' => $layanan['nama'],
            'kode_layanan' => $kode_layanan,
            'estimasi' => $layanan['estimasi'],
            'tarif' => $tarif
        ];
    }
}

// Handle pemilihan pengiriman
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['pilih_pengiriman'])) {
    $selected_tarif_index = (int)$_POST['tarif_pengiriman'];
    
    if (isset($tarif_pengiriman[$selected_tarif_index])) {
        $selected_tarif = $tarif_pengiriman[$selected_tarif_index];
        
        // Simpan data pengiriman ke session
        $_SESSION['checkout_data']['pengiriman'] = $selected_tarif;
        $_SESSION['checkout_data']['total_berat'] = $total_berat;
        
        header("Location: checkout_layanan_kurir.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pilih Pengiriman - Daffa Honda Motor</title>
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
.alamat-section {
    background: #f8f9fa;
    padding: 15px;
    border-radius: 6px;
    margin-bottom: 20px;
}
.alamat-section h3 {
    margin-bottom: 10px;
    color: #333;
}
.tarif-option {
    border: 2px solid #ddd;
    border-radius: 6px;
    padding: 15px;
    margin-bottom: 10px;
    cursor: pointer;
    transition: all 0.3s;
}
.tarif-option:hover {
    border-color: #7a0000;
    background: #fff5f5;
}
.tarif-option.selected {
    border-color: #7a0000;
    background: #ffe6e6;
}
.tarif-option input[type="radio"] {
    margin-right: 10px;
}
.tarif-details {
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.tarif-info h4 {
    margin: 0 0 5px 0;
    color: #333;
}
.tarif-info p {
    margin: 0;
    color: #666;
    font-size: 14px;
}
.tarif-harga {
    font-size: 18px;
    font-weight: bold;
    color: #7a0000;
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
.berat-info {
    background: #e7f3ff;
    padding: 10px;
    border-radius: 4px;
    margin-bottom: 15px;
    text-align: center;
    font-size: 14px;
}
</style>
</head>
<body>

<header>
    <div class="left">
        <img src="Logo.png" alt="Logo DHM">
        <h3>DHM - Pilih Pengiriman</h3>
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
            <div class="step active">
                <div class="step-number">2</div>
                <div class="step-label">Pengiriman</div>
            </div>
            <div class="step">
                <div class="step-number">3</div>
                <div class="step-label">Pembayaran</div>
            </div>
        </div>
        
        <div class="alamat-section">
            <h3>Alamat Pengiriman</h3>
            <p><strong><?= htmlspecialchars($checkout_data['nama_penerima']) ?></strong> | <?= htmlspecialchars($checkout_data['telepon']) ?></p>
            <p><?= htmlspecialchars($checkout_data['alamat']) ?></p>
            <p><?= htmlspecialchars($checkout_data['kota']) ?> - <?= htmlspecialchars($checkout_data['kode_pos']) ?></p>
            <?php if (!empty($checkout_data['catatan'])): ?>
                <p><strong>Catatan:</strong> <?= htmlspecialchars($checkout_data['catatan']) ?></p>
            <?php endif; ?>
        </div>
        
        <div class="berat-info">
            📦 Estimasi Berat Pengiriman: <strong><?= $total_berat ?> kg</strong>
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
                <span>Rp <?= number_format($checkout_data['total_keranjang'], 0, ',', '.') ?></span>
            </div>
            <div class="total-row" id="ongkir-row">
                <span>Ongkos Kirim:</span>
                <span>Rp 0</span>
            </div>
            <div class="total-row total-final" id="total-final">
                <span>Total:</span>
                <span>Rp <?= number_format($checkout_data['total_keranjang'], 0, ',', '.') ?></span>
            </div>
        </div>
    </div>
    
    <div class="checkout-form">
        <h2>Pilih Layanan Pengiriman</h2>
        
        <form method="POST" id="pengirimanForm">
            <?php foreach ($tarif_pengiriman as $index => $tarif): ?>
                <div class="tarif-option">
                    <label style="display: block; cursor: pointer;">
                        <input type="radio" name="tarif_pengiriman" value="<?= $index ?>" 
                               onchange="updateTotal(<?= $tarif['tarif'] ?>, <?= $checkout_data['total_keranjang'] ?>)">
                        <div class="tarif-details">
                            <div class="tarif-info">
                                <h4><?= htmlspecialchars($tarif['kurir']) ?> - <?= htmlspecialchars($tarif['layanan']) ?></h4>
                                <p>Estimasi: <?= htmlspecialchars($tarif['estimasi']) ?></p>
                            </div>
                            <div class="tarif-harga">
                                Rp <?= number_format($tarif['tarif'], 0, ',', '.') ?>
                            </div>
                        </div>
                    </label>
                </div>
            <?php endforeach; ?>
            
            <button type="submit" name="pilih_pengiriman" class="btn btn-primary">Lanjut ke Pembayaran</button>
            <a href="checkout.php" class="btn btn-secondary">Kembali ke Alamat</a>
        </form>
    </div>
</div>

<script>
function updateTotal(ongkir, subtotal) {
    const total = subtotal + ongkir;
    document.getElementById('ongkir-row').innerHTML = `<span>Ongkos Kirim:</span><span>Rp ${ongkir.toLocaleString('id-ID')}</span>`;
    document.getElementById('total-final').innerHTML = `<span>Total:</span><span>Rp ${total.toLocaleString('id-ID')}</span>`;
}

// Pilih tarif pertama secara default
document.addEventListener('DOMContentLoaded', function() {
    const firstRadio = document.querySelector('input[name="tarif_pengiriman"]');
    if (firstRadio) {
        const ongkir = <?= $tarif_pengiriman[0]['tarif'] ?>;
        const subtotal = <?= $checkout_data['total_keranjang'] ?>;
        firstRadio.checked = true;
        updateTotal(ongkir, subtotal);
    }
});
</script>

</body>
</html>
<?php mysqli_close($koneksi); ?>