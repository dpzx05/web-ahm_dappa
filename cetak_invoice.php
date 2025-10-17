<?php
include 'auth.php';
redirectIfNotLoggedIn();
include 'koneksi.php';

if (!isset($_GET['id'])) {
    die("ID pesanan tidak valid");
}

$id_pesanan = mysqli_real_escape_string($koneksi, $_GET['id']);
$user_id = $_SESSION['user_id'];

// Query yang sama seperti di detail_pesanan.php
$query_pesanan = "SELECT p.*, u.username, u.email FROM pesanan p JOIN users u ON p.id_user = u.id WHERE p.id_pesanan = ? AND p.id_user = ?";
$stmt = mysqli_prepare($koneksi, $query_pesanan);
mysqli_stmt_bind_param($stmt, 'ii', $id_pesanan, $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) === 0) {
    die("Pesanan tidak ditemukan");
}

$pesanan = mysqli_fetch_assoc($result);

// Ambil items
$query_items = "SELECT d.*, m.namemotor, m.harga FROM detail_pesanan d JOIN motor m ON d.id_motor = m.idmotor WHERE d.id_pesanan = ?";
$stmt_items = mysqli_prepare($koneksi, $query_items);
mysqli_stmt_bind_param($stmt_items, 'i', $id_pesanan);
mysqli_stmt_execute($stmt_items);
$result_items = mysqli_stmt_get_result($stmt_items);

function format_harga($harga) {
    return 'Rp ' . number_format($harga, 0, ',', '.');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice #<?= $pesanan['nomor_pesanan'] ?></title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #7a0000; padding-bottom: 20px; }
        .info-section { margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th, td { padding: 10px; border: 1px solid #ddd; text-align: left; }
        th { background: #7a0000; color: white; }
        .total { text-align: right; font-weight: bold; font-size: 1.2em; margin-top: 20px; }
        @media print {
            .no-print { display: none; }
            body { margin: 0; }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>DAFFA HONDA MOTOR</h1>
        <h2>INVOICE</h2>
        <p>Nomor: <?= $pesanan['nomor_pesanan'] ?></p>
        <p>Tanggal: <?= date('d/m/Y', strtotime($pesanan['created_at'])) ?></p>
    </div>

    <div class="info-section">
        <h3>Informasi Customer</h3>
        <p>Nama: <?= $pesanan['username'] ?></p>
        <p>Email: <?= $pesanan['email'] ?></p>
    </div>

    <table>
        <thead>
            <tr>
                <th>Item</th>
                <th>Harga</th>
                <th>Qty</th>
                <th>Subtotal</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $total = 0;
            while ($item = mysqli_fetch_assoc($result_items)): 
                $subtotal = $item['harga'] * $item['quantity'];
                $total += $subtotal;
            ?>
            <tr>
                <td><?= $item['namemotor'] ?></td>
                <td><?= format_harga($item['harga']) ?></td>
                <td><?= $item['quantity'] ?></td>
                <td><?= format_harga($subtotal) ?></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>

    <div class="total">
        Total: <?= format_harga($pesanan['total_harga']) ?>
    </div>

    <div class="no-print" style="text-align: center; margin-top: 30px;">
        <button onclick="window.print()">🖨️ Cetak Invoice</button>
        <button onclick="window.close()">Tutup</button>
    </div>

    <script>
        window.onload = function() {
            window.print();
        }
    </script>
</body>
</html>
<?php mysqli_close($koneksi); ?>