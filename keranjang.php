<?php
include 'auth.php';
redirectIfNotLoggedIn();
include 'koneksi.php';

$user_id = $_SESSION['user_id'];

// Handle actions untuk keranjang
if (isset($_POST['action'])) {
    if (isset($_POST['id_motor'])) {
        $id_motor = (int)$_POST['id_motor'];
        
        switch ($_POST['action']) {
            case 'tambah':
                // Cek apakah motor sudah ada di keranjang
                $check = mysqli_prepare($koneksi, "SELECT * FROM keranjang WHERE id_user = ? AND id_motor = ?");
                mysqli_stmt_bind_param($check, 'ii', $user_id, $id_motor);
                mysqli_stmt_execute($check);
                $result_check = mysqli_stmt_get_result($check);
                
                if (mysqli_num_rows($result_check) > 0) {
                    // Update quantity
                    $update = mysqli_prepare($koneksi, "UPDATE keranjang SET quantity = quantity + 1 WHERE id_user = ? AND id_motor = ?");
                    mysqli_stmt_bind_param($update, 'ii', $user_id, $id_motor);
                    mysqli_stmt_execute($update);
                } else {
                    // Tambah baru
                    $insert = mysqli_prepare($koneksi, "INSERT INTO keranjang (id_user, id_motor, quantity) VALUES (?, ?, 1)");
                    mysqli_stmt_bind_param($insert, 'ii', $user_id, $id_motor);
                    mysqli_stmt_execute($insert);
                }
                break;
                
            case 'hapus':
                $delete = mysqli_prepare($koneksi, "DELETE FROM keranjang WHERE id_user = ? AND id_motor = ?");
                mysqli_stmt_bind_param($delete, 'ii', $user_id, $id_motor);
                mysqli_stmt_execute($delete);
                break;
                
            case 'update':
                $quantity = (int)$_POST['quantity'];
                if ($quantity > 0) {
                    $update = mysqli_prepare($koneksi, "UPDATE keranjang SET quantity = ? WHERE id_user = ? AND id_motor = ?");
                    mysqli_stmt_bind_param($update, 'iii', $quantity, $user_id, $id_motor);
                    mysqli_stmt_execute($update);
                } else {
                    $delete = mysqli_prepare($koneksi, "DELETE FROM keranjang WHERE id_user = ? AND id_motor = ?");
                    mysqli_stmt_bind_param($delete, 'ii', $user_id, $id_motor);
                    mysqli_stmt_execute($delete);
                }
                break;
                
            case 'kosongkan':
                $delete_all = mysqli_prepare($koneksi, "DELETE FROM keranjang WHERE id_user = ?");
                mysqli_stmt_bind_param($delete_all, 'i', $user_id);
                mysqli_stmt_execute($delete_all);
                break;
        }
        
        // Redirect untuk menghindari resubmission
        header("Location: keranjang.php");
        exit();
    }
}

// Ambil data keranjang dari database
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
$total_keranjang = 0;

while ($item = mysqli_fetch_assoc($result_keranjang)) {
    $subtotal = $item['harga'] * $item['quantity'];
    $keranjang_items[] = [
        'id_keranjang' => $item['id_keranjang'],
        'id_motor' => $item['id_motor'],
        'nama' => $item['namemotor'],
        'harga' => $item['harga'],
        'quantity' => $item['quantity'],
        'foto' => $item['foto'],
        'subtotal' => $subtotal
    ];
    $total_keranjang += $subtotal;
}

// Hitung total item dalam keranjang
$total_items = count($keranjang_items);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang - Daffa Honda Motor</title>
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
            max-width: 1200px;
            margin: 0 auto;
            box-shadow: 0 0 20px rgba(0,0,0,0.3);
            border: 2px solid #7a0000;
        }

        h1 {
            color: #7a0000;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #7a0000;
        }

        .keranjang-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .keranjang-stats {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            font-size: 1.1em;
        }

        .keranjang-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        .keranjang-table th, .keranjang-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        .keranjang-table th {
            background: #7a0000;
            color: white;
            font-weight: bold;
        }

        .keranjang-product {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .keranjang-item-img {
            width: 80px;
            height: 60px;
            object-fit: cover;
            border-radius: 6px;
        }

        .quantity-controls {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .quantity-input {
            width: 60px;
            text-align: center;
            padding: 8px;
            border: 2px solid #ddd;
            border-radius: 4px;
            font-size: 1em;
        }

        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: bold;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.3s;
        }

        .btn-primary {
            background: #7a0000;
            color: white;
        }

        .btn-primary:hover {
            background: #a30000;
        }

        .btn-danger {
            background: #dc3545;
            color: white;
        }

        .btn-danger:hover {
            background: #c82333;
        }

        .btn-success {
            background: #28a745;
            color: white;
        }

        .btn-success:hover {
            background: #218838;
        }

        .keranjang-total {
            text-align: right;
            font-size: 1.3em;
            font-weight: bold;
            color: #7a0000;
            margin: 20px 0;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
        }

        .keranjang-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 20px;
        }

        .empty-cart {
            text-align: center;
            padding: 50px;
            color: #666;
        }

        .empty-cart img {
            max-width: 150px;
            margin-bottom: 20px;
        }

        @media (max-width: 768px) {
            .keranjang-table {
                font-size: 0.9em;
            }
            
            .keranjang-product {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .keranjang-actions {
                flex-direction: column;
                gap: 10px;
            }
            
            .quantity-controls {
                flex-wrap: wrap;
            }
        }
    </style>
</head>
<body>

<header>
    <div class="left">
        <img src="Logo.png" alt="Logo DHM">
        <h3>DHM - Keranjang</h3>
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
    <div class="keranjang-header">
        <h1>🛒 Keranjang Belanja</h1>
        <div class="keranjang-stats">
            Total Items: <strong><?= $total_items ?></strong> | 
            Total Harga: <strong>Rp <?= number_format($total_keranjang, 0, ',', '.') ?></strong>
        </div>
    </div>

    <?php if ($total_items > 0): ?>
        <form method="POST">
            <table class="keranjang-table">
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th>Harga</th>
                        <th>Quantity</th>
                        <th>Subtotal</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($keranjang_items as $item): ?>
                        <tr>
                            <td>
                                <div class="keranjang-product">
                                    <?php if (!empty($item['foto'])): ?>
                                        <img src="filemotor/<?= htmlspecialchars($item['foto']) ?>" 
                                             alt="<?= htmlspecialchars($item['nama']) ?>" 
                                             class="keranjang-item-img"
                                             onerror="this.src='placeholder.jpg'">
                                    <?php endif; ?>
                                    <div>
                                        <strong><?= htmlspecialchars($item['nama']) ?></strong>
                                    </div>
                                </div>
                            </td>
                            <td>Rp <?= number_format($item['harga'], 0, ',', '.') ?></td>
                            <td>
                                <div class="quantity-controls">
                                    <button type="button" class="btn btn-primary" 
                                            onclick="changeQuantity(<?= $item['id_motor'] ?>, -1)">-</button>
                                    <input type="number" name="quantity_<?= $item['id_motor'] ?>" 
                                           value="<?= $item['quantity'] ?>" min="1" 
                                           class="quantity-input"
                                           onchange="updateQuantity(<?= $item['id_motor'] ?>, this.value)">
                                    <button type="button" class="btn btn-primary" 
                                            onclick="changeQuantity(<?= $item['id_motor'] ?>, 1)">+</button>
                                </div>
                            </td>
                            <td>Rp <?= number_format($item['subtotal'], 0, ',', '.') ?></td>
                            <td>
                                <button type="submit" class="btn btn-danger" name="action" value="hapus">
                                    🗑️ Hapus
                                </button>
                                <input type="hidden" name="id_motor" value="<?= $item['id_motor'] ?>">
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <div class="keranjang-total">
                Total Keranjang: Rp <?= number_format($total_keranjang, 0, ',', '.') ?>
            </div>
            
            <div class="keranjang-actions">
                <a href="index.php" class="btn btn-primary">← Lanjutkan Belanja</a>
                <div>
                    <button type="submit" class="btn btn-danger" name="action" value="kosongkan"
                            onclick="return confirm('Yakin ingin mengosongkan keranjang?')">
                        🗑️ Kosongkan Keranjang
                    </button>
                    <a href="checkout.php" class="btn btn-success">🚀 Checkout →</a>
                </div>
            </div>
        </form>
    <?php else: ?>
        <div class="empty-cart">
            <div style="font-size: 4em;">🛒</div>
            <h2>Keranjang Belanja Kosong</h2>
            <p>Belum ada item dalam keranjang belanja Anda.</p>
            <a href="index.php" class="btn btn-primary" style="margin-top: 20px;">
                🏍️ Mulai Belanja
            </a>
        </div>
    <?php endif; ?>
</div>

<script>
function changeQuantity(id_motor, change) {
    const input = document.querySelector(`input[name="quantity_${id_motor}"]`);
    const newQuantity = parseInt(input.value) + change;
    
    if (newQuantity >= 1) {
        input.value = newQuantity;
        updateQuantity(id_motor, newQuantity);
    }
}

function updateQuantity(id_motor, quantity) {
    // Submit form untuk update quantity
    const form = document.createElement('form');
    form.method = 'POST';
    form.style.display = 'none';
    
    const actionInput = document.createElement('input');
    actionInput.type = 'hidden';
    actionInput.name = 'action';
    actionInput.value = 'update';
    form.appendChild(actionInput);
    
    const idInput = document.createElement('input');
    idInput.type = 'hidden';
    idInput.name = 'id_motor';
    idInput.value = id_motor;
    form.appendChild(idInput);
    
    const quantityInput = document.createElement('input');
    quantityInput.type = 'hidden';
    quantityInput.name = 'quantity';
    quantityInput.value = quantity;
    form.appendChild(quantityInput);
    
    document.body.appendChild(form);
    form.submit();
}
</script>

</body>
</html>
<?php mysqli_close($koneksi); ?>