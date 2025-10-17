<?php
include 'auth.php';
redirectIfNotAdmin();
include 'koneksi.php';

// Handle delete motor
if (isset($_GET['delete_id'])) {
    $delete_id = mysqli_real_escape_string($koneksi, $_GET['delete_id']);
    $delete_query = "DELETE FROM motor WHERE idmotor = '$delete_id'";
    if (mysqli_query($koneksi, $delete_query)) {
        header("Location: kelola_motor.php?success=1");
        exit();
    } else {
        header("Location: kelola_motor.php?error=1");
        exit();
    }
}

// Ambil semua data motor
$query = "SELECT * FROM motor ORDER BY idmotor DESC";
$result = mysqli_query($koneksi, $query);

function format_harga($harga) {
    return 'Rp ' . number_format($harga, 0, ',', '.');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Kelola Motor - Daffa Honda Motor</title>
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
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
    max-width: 1200px;
    margin: 2rem auto;
    padding: 0 1rem;
}
.page-header {
    display: flex;
    justify-content: between;
    align-items: center;
    margin-bottom: 2rem;
    background: white;
    padding: 1.5rem;
    border-radius: 10px;
    box-shadow: 0 3px 10px rgba(0,0,0,0.1);
}
.btn {
    padding: 10px 20px;
    background: #7a0000;
    color: white;
    text-decoration: none;
    border-radius: 5px;
    display: inline-block;
}
.motor-table {
    background: white;
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 3px 10px rgba(0,0,0,0.1);
}
table {
    width: 100%;
    border-collapse: collapse;
}
th, td {
    padding: 1rem;
    text-align: left;
    border-bottom: 1px solid #eee;
}
th {
    background: #7a0000;
    color: white;
    font-weight: bold;
}
.motor-image {
    width: 80px;
    height: 60px;
    object-fit: cover;
    border-radius: 5px;
}
.action-buttons {
    display: flex;
    gap: 0.5rem;
}
.btn-edit {
    padding: 5px 10px;
    background: #28a745;
    color: white;
    text-decoration: none;
    border-radius: 3px;
    font-size: 0.8rem;
}
.btn-delete {
    padding: 5px 10px;
    background: #dc3545;
    color: white;
    text-decoration: none;
    border-radius: 3px;
    font-size: 0.8rem;
}
.alert {
    padding: 1rem;
    margin-bottom: 1rem;
    border-radius: 5px;
}
.alert-success {
    background: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}
.alert-error {
    background: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}
.stock-low {
    color: #dc3545;
    font-weight: bold;
}
.stock-ok {
    color: #28a745;
}
</style>
</head>
<body>

<header>
    <div class="left">
        <img src="Logo.png" alt="Logo DHM">
        <h3>DHM - Kelola Motor</h3>
    </div>
    <div class="right">
        <nav>
            <a href="index.php">🏠 Beranda</a>
            <a href="admin_dashboard.php">📊 Admin</a>
            <a href="logout.php">🚪 Logout</a>
            <img src="pal.png" alt="Logo pal">
        </nav>
    </div>
</header>

<div class="container">
    <div class="page-header">
        <h1>🏍️ Kelola Data Motor</h1>
        <a href="tambah.php" class="btn">➕ Tambah Motor Baru</a>
    </div>
    
    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success">
            ✅ Data motor berhasil dihapus!
        </div>
    <?php endif; ?>
    
    <?php if (isset($_GET['error'])): ?>
        <div class="alert alert-error">
            ❌ Gagal menghapus data motor!
        </div>
    <?php endif; ?>
    
    <div class="motor-table">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Gambar</th>
                    <th>Nama Motor</th>
                    <th>Kategori</th>
                    <th>Harga</th>
                    <th>Stok</th>
                    <th>Tahun</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($motor = mysqli_fetch_assoc($result)): ?>
                <tr>
                    <td>#<?= $motor['idmotor'] ?></td>
                    <td>
                        <?php if (!empty($motor['foto'])): ?>
                            <img src="filemotor/<?= $motor['foto'] ?>" alt="<?= $motor['namemotor'] ?>" class="motor-image">
                        <?php else: ?>
                            <span>No Image</span>
                        <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($motor['namemotor']) ?></td>
                    <td><?= $motor['genremotor'] ?></td>
                    <td><?= format_harga($motor['harga']) ?></td>
                    <td class="<?= $motor['stockmotor'] < 10 ? 'stock-low' : 'stock-ok' ?>">
                        <?= $motor['stockmotor'] ?> unit
                    </td>
                    <td><?= date('Y', strtotime($motor['tahunmotor'])) ?></td>
                    <td class="action-buttons">
                        <a href="edit.php?id=<?= $motor['idmotor'] ?>" class="btn-edit">✏️ Edit</a>
                        <a href="kelola_motor.php?delete_id=<?= $motor['idmotor'] ?>" class="btn-delete" onclick="return confirm('Yakin ingin menghapus motor ini?')">🗑️ Hapus</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>
<?php mysqli_close($koneksi); ?>