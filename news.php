<?php
include 'auth.php';
redirectIfNotLoggedIn();
include 'koneksi.php';

// Ambil berita dari database
$sql = "SELECT * FROM berita WHERE status = 'publish' ORDER BY tanggal_publikasi DESC";
$result = mysqli_query($koneksi, $sql);

function potongTeks($teks, $panjang = 150) {
    if (strlen($teks) > $panjang) {
        return substr($teks, 0, $panjang) . '...';
    }
    return $teks;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Berita - Daffa Honda Motor</title>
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
        header .left, header .center, header .right {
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
        main {
            background: rgba(255,255,255,0.95);
            margin: 1rem;
            padding: 2rem;
            border-radius: 8px;
            box-shadow: 0 0 12px rgba(0,0,0,0.2);
        }
        h2 {
            text-align: center;
            margin-bottom: 2rem;
            color: #7a0000;
        }
        .berita-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 2rem;
        }
        .berita-card {
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        .berita-card:hover {
            transform: translateY(-5px);
        }
        .berita-gambar {
            width: 100%;
            height: 200px;
            object-fit: cover;
        }
        .berita-content {
            padding: 1.5rem;
        }
        .berita-judul {
            font-size: 1.2rem;
            margin-bottom: 0.5rem;
            color: #7a0000;
        }
        .berita-tanggal {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 1rem;
        }
        .berita-isi {
            margin-bottom: 1rem;
            line-height: 1.5;
        }
        .btn-baca {
            display: inline-block;
            padding: 8px 16px;
            background: #7a0000;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            font-weight: bold;
        }
        .btn-baca:hover {
            background: #a30000;
        }
        .admin-actions {
            margin-top: 1rem;
            display: flex;
            gap: 0.5rem;
        }
        .admin-actions a {
            padding: 5px 10px;
            border-radius: 4px;
            font-size: 0.85rem;
            color: white;
            text-decoration: none;
        }
        .edit { background: #155724; }
        .hapus { background: #dc3545; }
        .tambah { background: #007bff; }
        .empty-state {
            text-align: center;
            padding: 2rem;
            color: #666;
            grid-column: 1 / -1;
        }
    </style>
</head>
<body>

<header>
    <div class="left">
        <img src="Logo.png" alt="Logo DHM">
        <h3>DHM</h3>
    </div>
    <div class="center">
        <?php if (isAdmin()): ?>
            <nav><a href="tambah_berita.php">+ Tambah Berita</a></nav>
        <?php endif; ?>
    </div>
    <div class="right">
        <nav>
            <a href="index.php">🏠 Beranda</a>
            <a href="news.php">📰 Berita</a>
            <a href="profile.php">👤 Profile</a>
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

<main>
    <h2>Berita Terbaru</h2>
    
    <div class="berita-container">
        <?php if (mysqli_num_rows($result) > 0): ?>
            <?php while ($berita = mysqli_fetch_assoc($result)): ?>
                <div class="berita-card">
                    <?php if (!empty($berita['gambar'])): ?>
                        <img src="berita_images/<?= htmlspecialchars($berita['gambar']) ?>" alt="<?= htmlspecialchars($berita['judul']) ?>" class="berita-gambar">
                    <?php else: ?>
                        <img src="placeholder-news.jpg" alt="Placeholder" class="berita-gambar">
                    <?php endif; ?>
                    
                    <div class="berita-content">
                        <h3 class="berita-judul"><?= htmlspecialchars($berita['judul']) ?></h3>
                        <div class="berita-tanggal">
                            <?= date('d F Y', strtotime($berita['tanggal_publikasi'])) ?> | Oleh: <?= htmlspecialchars($berita['penulis']) ?>
                        </div>
                        <p class="berita-isi"><?= potongTeks(strip_tags($berita['isi'])) ?></p>
                        
                        <a href="lihat_berita.php?id=<?= $berita['id_berita'] ?>" class="btn-baca">Baca Selengkapnya</a>
                        
                        <?php if (isAdmin()): ?>
                            <div class="admin-actions">
                                <a class="edit" href="edit_berita.php?id=<?= $berita['id_berita'] ?>">Edit</a>
                                <a class="hapus" href="hapus_berita.php?id=<?= $berita['id_berita'] ?>" onclick="return confirm('Yakin ingin menghapus berita ini?')">Hapus</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="empty-state">
                <p>Belum ada berita yang tersedia.</p>
                <?php if (isAdmin()): ?>
                    <p><a href="tambah_berita.php" class="tambah">Tambah Berita Pertama</a></p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</main>

</body>
</html>
<?php mysqli_close($koneksi); ?>