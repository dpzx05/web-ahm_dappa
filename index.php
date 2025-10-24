<?php
include 'auth.php';
// Tidak ada redirect, jadi semua orang bisa lihat
include 'koneksi.php';
if (!$koneksi) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

$sql = "SELECT * FROM motor";
$result = mysqli_query($koneksi, $sql);
if (!$result) {
    die("Query gagal: " . mysqli_error($koneksi));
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

// Fungsi untuk cek dan tampilkan foto
function tampilkan_foto($nama_foto, $nama_motor) {
    $folder_foto = 'filemotor/';
    $path_foto = $folder_foto . $nama_foto;
    
    // Cek file exists
    if (!empty($nama_foto) && file_exists($path_foto)) {
        return '<img src="' . $path_foto . '" alt="' . htmlspecialchars($nama_motor) . '" style="width: 100%; height: 200px; object-fit: cover; border-radius: 8px; border: 2px solid #ddd;">';
    } else {
        // Tampilkan placeholder jika foto tidak ada
        return '<div style="height: 200px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center; border-radius: 8px; border: 2px solid #ddd;">
                    <div style="text-align: center; color: white;">
                        <div style="font-size: 3rem;">🏍️</div>
                        <div style="font-size: 0.9rem; margin-top: 10px;">' . htmlspecialchars($nama_motor) . '</div>
                        <div style="font-size: 0.7rem; opacity: 0.8;">No Photo</div>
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
<title>Daffa Honda Motor</title>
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

/* Header Styles */
header {
    background: linear-gradient(90deg, #7a0000, #ff0000);
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 1rem;
    color: white;
    flex-wrap: wrap;
}

header .left, header .center, header .right {
    display: flex;
    align-items: center;
    gap: 1rem;
    flex-wrap: wrap;
}

header img {
    height: 50px;
    border-radius: 6px;
}

header h3 {
    font-size: 1.2rem;
    font-weight: bold;
}

nav {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
}

nav a {
    color: white;
    text-decoration: none;
    font-weight: bold;
    padding: 0.5rem;
    border-radius: 4px;
    transition: background 0.2s;
    font-size: 0.9rem;
}

nav a:hover {
    background: rgba(255,255,255,0.2);
}

/* Main Content */
main {
    background: rgba(255,255,255,0.95);
    margin: 1rem;
    padding: 1rem;
    border-radius: 8px;
    box-shadow: 0 0 12px rgba(0,0,0,0.2);
}

h2 {
    text-align: center;
    margin-bottom: 1rem;
    color: #7a0000;
    font-size: 1.5rem;
}

/* Card Layout */
.motor-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 1.5rem;
    margin-top: 1rem;
}

.motor-card {
    background: white;
    border-radius: 12px;
    padding: 1.5rem;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    border: 1px solid #e0e0e0;
    transition: transform 0.3s, box-shadow 0.3s;
}

.motor-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 8px 25px rgba(122,0,0,0.15);
}

.motor-image {
    text-align: center;
    margin-bottom: 1rem;
}

.motor-info h3 {
    color: #7a0000;
    margin-bottom: 0.8rem;
    font-size: 1.3rem;
    text-align: center;
}

.motor-detail {
    margin-bottom: 0.6rem;
    font-size: 0.95rem;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.motor-detail strong {
    color: #7a0000;
    min-width: 80px;
}

.harga {
    font-size: 1.4rem;
    font-weight: bold;
    color: #7a0000;
    text-align: center;
    margin: 1.2rem 0;
    padding: 0.8rem;
    background: linear-gradient(135deg, #ffe6e6, #ffcccc);
    border-radius: 8px;
    border: 2px solid #ff0000;
}

.stock-info {
    font-size: 0.8rem;
    padding: 4px 10px;
    border-radius: 20px;
    font-weight: bold;
}

.in-stock { background: #d4edda; color: #155724; }
.low-stock { background: #fff3cd; color: #856404; }
.out-of-stock { background: #f8d7da; color: #721c24; }

.action-buttons {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0.8rem;
    margin-top: 1.2rem;
}

.btn {
    padding: 0.8rem;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    font-size: 0.85rem;
    text-decoration: none;
    text-align: center;
    transition: all 0.3s;
    font-weight: bold;
}

.btn-edit { background: #155724; color: white; }
.btn-hapus { background: #dc3545; color: white; }
.btn-lihat { background: purple; color: white; }
.btn-checkout { background: #28a745; color: white; }
.btn-keranjang { background: #007bff; color: white; }
.btn-login { background: #ffc107; color: black; }

.btn:hover {
    opacity: 0.9;
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.2);
}

/* Status Messages */
.status-msg {
    padding: 0.75rem;
    margin-bottom: 1rem;
    border-radius: 8px;
    font-weight: bold;
    text-align: center;
}

.status-sukses {
    background: #d4edda; color: #155724; border: 1px solid #c3e6cb;
}

.status-gagal {
    background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb;
}

/* Empty State */
.empty-state {
    text-align: center;
    padding: 3rem;
    background: #f8f9fa;
    border-radius: 12px;
    border: 2px dashed #ddd;
}

.empty-state h3 {
    color: #7a0000;
    margin-bottom: 1rem;
}

/* Responsive Design */
@media (max-width: 768px) {
    header {
        flex-direction: column;
        text-align: center;
        gap: 1rem;
    }
    
    header .left, header .center, header .right {
        justify-content: center;
    }
    
    nav {
        justify-content: center;
    }
    
    main {
        margin: 0.5rem;
        padding: 0.8rem;
    }
    
    .motor-grid {
        grid-template-columns: 1fr;
        gap: 1rem;
    }
    
    .action-buttons {
        grid-template-columns: 1fr;
    }
    
    .btn {
        padding: 1rem;
        font-size: 0.9rem;
    }
}

@media (min-width: 1200px) {
    .motor-grid {
        grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
    }
}
</style>
</head>
<body>

<header>
    <div class="left">
        <img src="Logo.png" alt="Logo DHM">
        <h3>DHM - Home</h3>
    </div>
    <div class="center">
        <?php if (isAdmin()): ?>
            <nav><a href="tambah.php">+ Tambah Data</a></nav>
            <nav><a href="admin_users.php">👥 Kelola User</a></nav>
            <nav><a href="neksimin.php"> Dashboard Admin</a></nav>
        <?php endif; ?>
    </div>
    <div class="right">
        <nav>
            
            <?php if (isLoggedIn()): ?>
                <a href="profile.php">👤 Profile</a>
                <a href="keranjang.php">🛒 Keranjang</a>
                <a href="lihat_pesanan.php">📦 Pesanan</a>
                <a href="logout.php" style="color: #ffcc00;">
                    🔒 Logout (<?= htmlspecialchars(getUsername()) ?> - <?= htmlspecialchars($_SESSION['role']) ?>)
                </a>
            <?php else: ?>
                <a href="login.php">🔑 Login</a>
                <a href="register.php">📝 Register</a>
            <?php endif; ?>
            
            <img src="pal.png" alt="Logo pal">
        </nav>
    </div>
</header>

<main id="mainContent">
    <div id="mainData">
        <h2>🏍️ Daftar Motor Honda</h2>
        
        <?php if (isset($_GET['status'])): ?>
            <div class="status-msg <?= $_GET['status'] === 'sukses' ? 'status-sukses' : 'status-gagal' ?>">
                <?= $_GET['status'] === 'sukses' ? '✅ Data berhasil dihapus.' : '❌ Gagal menghapus data.' ?>
            </div>
        <?php endif; ?>

        <?php if (mysqli_num_rows($result) > 0): ?>
            
            <!-- Card View -->
            <div class="motor-grid">
                <?php 
                while ($row = mysqli_fetch_assoc($result)): 
                ?>
                    <div class="motor-card">
                        <div class="motor-image">
                            <?= tampilkan_foto($row['foto'], $row['namemotor']) ?>
                        </div>
                        
                        <div class="motor-info">
                            <h3><?= htmlspecialchars($row['namemotor']) ?></h3>
                            
                            <div class="motor-detail">
                                <strong>Kategori:</strong> 
                                <span><?= htmlspecialchars($row['genremotor']) ?></span>
                            </div>
                            
                            <div class="motor-detail">
                                <strong>Stok:</strong> 
                                <span>
                                    <?= htmlspecialchars($row['stockmotor']) ?>
                                    <?php 
                                    $stock = $row['stockmotor'];
                                    if ($stock > 10): ?>
                                        <span class="stock-info in-stock">Tersedia</span>
                                    <?php elseif ($stock > 0): ?>
                                        <span class="stock-info low-stock">Terbatas</span>
                                    <?php else: ?>
                                        <span class="stock-info out-of-stock">Habis</span>
                                    <?php endif; ?>
                                </span>
                            </div>
                            
                            <div class="motor-detail">
                                <strong>Tahun:</strong> 
                                <span><?= tgl_indo($row['tahunmotor']) ?></span>
                            </div>
                            
                            <div class="harga">
                                <?= format_harga($row['harga']) ?>
                            </div>
                            
                            <div class="action-buttons">
                                <!-- LIHTAN BISA DIAKSES SEMUA ORANG TANPA LOGIN -->
                                <a class="btn btn-lihat" href="lihat.php?id=<?= urlencode($row['idmotor']) ?>">
                                    👁️ Lihat Detail
                                </a>
                                
                                <?php if ($row['stockmotor'] > 0): ?>
                                    <?php if (isLoggedIn()): ?>
                                        <!-- Hanya tampilkan jika user sudah login -->
                                        <form method="POST" action="checkout_langsung_setup.php" style="display: inline;">
                                            <input type="hidden" name="id_motor" value="<?= $row['idmotor'] ?>">
                                            <button type="submit" class="btn btn-checkout">
                                                🚀 Checkout
                                            </button>
                                        </form>
                                        
                                        <form method="POST" action="profile.php" style="display: inline;">
                                            <input type="hidden" name="action" value="tambah">
                                            <input type="hidden" name="id_motor" value="<?= $row['idmotor'] ?>">
                                            <button type="submit" class="btn btn-keranjang">
                                                🛒 Keranjang
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <!-- Tampilkan tombol login jika belum login -->
                                        <a class="btn btn-login" href="login.php" style="grid-column: 1 / -1;">
                                            🔐 Login untuk Beli
                                        </a>
                                    <?php endif; ?>
                                    
                                    <?php if (isAdmin()): ?>
                                        <a class="btn btn-edit" href="edit.php?id=<?= urlencode($row['idmotor']) ?>">
                                            ✏️ Edit
                                        </a>
                                        <a class="btn btn-hapus" href="hapus.php?id=<?= urlencode($row['idmotor']) ?>" onclick="return confirm('Yakin ingin menghapus?')">
                                            🗑️ Hapus
                                        </a>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <button class="btn" style="background: #6c757d; color: white; grid-column: 1 / -1;" disabled>
                                        ⚠ Stok Habis
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
            
        <?php else: ?>
            <div class="empty-state">
                <h3>😔 Tidak ada data motor</h3>
                <p>Belum ada motor yang terdaftar dalam sistem.</p>
                <?php if (isAdmin()): ?>
                    <a href="tambah.php" class="btn" style="background: #7a0000; color: white; padding: 12px 24px; margin-top: 15px; display: inline-block; text-decoration: none; border-radius: 8px;">
                        ➕ Tambah Motor Pertama
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</main>

</body>
</html>
<?php mysqli_close($koneksi); ?>