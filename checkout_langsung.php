<?php
include 'auth.php';
redirectIfNotLoggedIn();
include 'koneksi.php';

// Cek apakah ada data checkout langsung
if (!isset($_SESSION['checkout_langsung'])) {
    header("Location: index.php");
    exit();
}

$checkout_data = $_SESSION['checkout_langsung'];
$user_id = $_SESSION['user_id'];

// Ambil data user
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
    
    // Validasi data
    if (empty($nama_penerima) || empty($telepon) || empty($alamat) || empty($kota)) {
        $error = "Harap lengkapi semua field yang wajib diisi!";
    } else {
        // Simpan data checkout
        $_SESSION['checkout_data'] = [
            'nama_penerima' => $nama_penerima,
            'telepon' => $telepon,
            'alamat' => $alamat,
            'kota' => $kota,
            'kode_pos' => $kode_pos,
            'catatan' => $catatan,
            'total_keranjang' => $checkout_data['subtotal'],
            'total_items' => $checkout_data['quantity'],
            'checkout_langsung' => true,
            'items' => [$checkout_data]
        ];
        
        header("Location: checkout_tarif_pengiriman.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Checkout Langsung - Daffa Honda Motor</title>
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
    min-height: 100vh;
}

header {
    background: linear-gradient(90deg, #7a0000, #ff0000);
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 1rem 2rem;
    color: white;
    box-shadow: 0 2px 10px rgba(0,0,0,0.3);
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
    flex-wrap: wrap;
}

.checkout-summary {
    flex: 1;
    background: #ffffff;
    border-radius: 15px;
    padding: 2rem;
    box-shadow: 0 0 20px rgba(0,0,0,0.2);
    min-width: 300px;
    border: 2px solid #7a0000;
}

.checkout-form {
    flex: 1;
    background: #ffffff;
    border-radius: 15px;
    padding: 2rem;
    box-shadow: 0 0 20px rgba(0,0,0,0.2);
    min-width: 300px;
    border: 2px solid #7a0000;
}

h2 {
    color: #7a0000;
    margin-bottom: 1.5rem;
    padding-bottom: 10px;
    border-bottom: 3px solid #7a0000;
    text-align: center;
}

.keranjang-item {
    display: flex;
    align-items: center;
    padding: 20px;
    border-bottom: 2px solid #eee;
    background: linear-gradient(135deg, #f8f9fa, #e9ecef);
    border-radius: 10px;
    margin-bottom: 15px;
    border: 1px solid #ddd;
}

.keranjang-item-img {
    max-width: 120px;
    border-radius: 8px;
    margin-right: 20px;
    border: 3px solid #7a0000;
}

.item-details {
    flex: 1;
}

.item-name {
    font-weight: bold;
    margin-bottom: 8px;
    font-size: 1.3em;
    color: #7a0000;
}

.item-price {
    color: #28a745;
    font-weight: bold;
    font-size: 1.2em;
}

.total-section {
    margin-top: 25px;
    padding-top: 20px;
    border-top: 3px solid #7a0000;
    text-align: center;
    font-size: 1.5rem;
    font-weight: bold;
    background: linear-gradient(135deg, #ffe6e6, #ffcccc);
    padding: 20px;
    border-radius: 10px;
    color: #7a0000;
    border: 2px solid #7a0000;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: bold;
    color: #7a0000;
}

.form-group input, .form-group textarea, .form-group select {
    width: 100%;
    padding: 12px;
    border: 2px solid #ddd;
    border-radius: 8px;
    font-size: 16px;
    transition: border-color 0.3s;
}

.form-group input:focus, .form-group textarea:focus, .form-group select:focus {
    border-color: #7a0000;
    outline: none;
}

.form-group textarea {
    height: 100px;
    resize: vertical;
}

.btn {
    padding: 15px 30px;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    font-weight: bold;
    text-decoration: none;
    display: inline-block;
    text-align: center;
    transition: all 0.3s;
    font-size: 1.1em;
    width: 100%;
    margin-bottom: 10px;
}

.btn-primary {
    background: linear-gradient(135deg, #28a745, #20c997);
    color: white;
    box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);
}

.btn-primary:hover {
    background: linear-gradient(135deg, #218838, #1e9e8a);
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(40, 167, 69, 0.4);
}

.btn-secondary {
    background: linear-gradient(135deg, #6c757d, #495057);
    color: white;
    box-shadow: 0 4px 15px rgba(108, 117, 125, 0.3);
}

.btn-secondary:hover {
    background: linear-gradient(135deg, #545b62, #343a40);
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(108, 117, 125, 0.4);
}

.checkout-steps {
    display: flex;
    justify-content: space-between;
    margin-bottom: 30px;
    position: relative;
}

.checkout-steps::before {
    content: '';
    position: absolute;
    top: 20px;
    left: 10%;
    right: 10%;
    height: 3px;
    background: #ddd;
    z-index: 1;
}

.step {
    text-align: center;
    position: relative;
    z-index: 2;
    background: white;
    padding: 0 15px;
    flex: 1;
}

.step-number {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: #ddd;
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 8px;
    font-weight: bold;
    font-size: 1.2em;
    border: 3px solid white;
}

.step.active .step-number {
    background: #28a745;
    border-color: #28a745;
}

.step-label {
    font-size: 14px;
    color: #666;
    font-weight: bold;
}

.step.active .step-label {
    color: #28a745;
}

.quick-checkout-notice {
    background: linear-gradient(135deg, #d4edda, #c3e6cb);
    color: #155724;
    padding: 15px;
    border-radius: 8px;
    margin-bottom: 20px;
    text-align: center;
    border: 2px solid #c3e6cb;
    font-weight: bold;
}

.error-message {
    background: #f8d7da;
    color: #721c24;
    padding: 12px;
    border-radius: 5px;
    margin-bottom: 15px;
    border: 1px solid #f5c6cb;
}

/* Responsive Design */
@media (max-width: 768px) {
    .checkout-container {
        flex-direction: column;
        margin: 10px;
    }
    
    .checkout-summary, .checkout-form {
        min-width: auto;
    }
    
    .checkout-steps {
        flex-direction: column;
        gap: 10px;
    }
    
    .checkout-steps::before {
        display: none;
    }
    
    .keranjang-item {
        flex-direction: column;
        text-align: center;
    }
    
    .keranjang-item-img {
        margin-right: 0;
        margin-bottom: 15px;
    }
}
</style>
</head>
<body>

<header>
    <div class="left">
        <img src="Logo.png" alt="Logo DHM">
        <h3>DHM - Checkout Langsung</h3>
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
        
        <div class="quick-checkout-notice">
            ✅ Checkout Langsung - Proses Cepat & Mudah
        </div>
        
        <div class="checkout-steps">
            <div class="step active">
                <div class="step-number">1</div>
                <div class="step-label">Alamat</div>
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
        
        <div class="keranjang-item">
            <?php if (!empty($checkout_data['foto']) && file_exists('filemotor/' . $checkout_data['foto'])): ?>
                <img src="filemotor/<?= htmlspecialchars($checkout_data['foto']) ?>" alt="<?= htmlspecialchars($checkout_data['nama_motor']) ?>" class="keranjang-item-img">
            <?php endif; ?>
            <div class="item-details">
                <div class="item-name"><?= htmlspecialchars($checkout_data['nama_motor']) ?></div>
                <div style="margin: 8px 0; font-size: 1.1em;"><strong>Quantity:</strong> <?= $checkout_data['quantity'] ?></div>
                <div class="item-price">Harga: Rp <?= number_format($checkout_data['harga'], 0, ',', '.') ?></div>
            </div>
        </div>
        
        <div class="total-section">
            Total: Rp <?= number_format($checkout_data['subtotal'], 0, ',', '.') ?>
        </div>
    </div>
    
    <div class="checkout-form">
        <h2>Alamat Pengiriman</h2>
        
        <?php if (isset($error)): ?>
            <div class="error-message"><?= $error ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label for="nama_penerima">Nama Penerima *</label>
                <input type="text" id="nama_penerima" name="nama_penerima" 
                       value="<?= isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : '' ?>" 
                       required placeholder="Masukkan nama lengkap penerima">
            </div>
            
            <div class="form-group">
                <label for="telepon">Nomor Telepon *</label>
                <input type="tel" id="telepon" name="telepon" 
                       placeholder="08xxxxxxxxxx" required 
                       pattern="[0-9]{10,13}">
            </div>
            
            <div class="form-group">
                <label for="alamat">Alamat Lengkap *</label>
                <textarea id="alamat" name="alamat" 
                          placeholder="Contoh: Jl. Merdeka No. 123, RT 01/RW 02, Kelurahan Sukajadi" 
                          required></textarea>
            </div>
            
            <div class="form-group">
                <label for="kota">Kota/Kabupaten *</label>
                <input type="text" id="kota" name="kota" 
                       placeholder="Contoh: Bandung, Jakarta Selatan" required>
            </div>
            
            <div class="form-group">
                <label for="kode_pos">Kode Pos</label>
                <input type="text" id="kode_pos" name="kode_pos" 
                       placeholder="Contoh: 40151" pattern="[0-9]{5}">
            </div>
            
            <div class="form-group">
                <label for="catatan">Catatan Pengiriman (Opsional)</label>
                <textarea id="catatan" name="catatan" 
                          placeholder="Contoh: Rumah warna hijau, dekat minimarket, etc."></textarea>
            </div>
            
            <button type="submit" name="proses_checkout" class="btn btn-primary">
                🚀 Lanjut ke Pengiriman
            </button>
            <a href="lihat.php?id=<?= $checkout_data['id_motor'] ?>" class="btn btn-secondary">
                ↩ Kembali ke Detail Motor
            </a>
        </form>
    </div>
</div>

</body>
</html>
<?php mysqli_close($koneksi); ?>