<?php
include 'auth.php';
redirectIfNotAdmin(); // Hanya admin yang bisa akses

include 'koneksi.php';
if (!$koneksi) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

// Query untuk mengambil data users
$sql = "SELECT id, username, email, role, created_at FROM users ORDER BY created_at DESC";
$result = mysqli_query($koneksi, $sql);

if (!$result) {
    die("Query gagal: " . mysqli_error($koneksi));
}

// Fungsi untuk format tanggal
function format_tanggal($tanggal) {
    if (empty($tanggal)) return "-";
    return date('d/m/Y H:i', strtotime($tanggal));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Daftar User</title>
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
            color: #333;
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
            padding: 2rem;
            border-radius: 8px;
            box-shadow: 0 0 12px rgba(0,0,0,0.2);
            min-height: 80vh;
        }

        h2 {
            text-align: center;
            margin-bottom: 2rem;
            color: #7a0000;
            font-size: 1.8rem;
        }

        /* Table Styles */
        .table-container {
            overflow-x: auto;
            margin-top: 1.5rem;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        th, td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid #e0e0e0;
        }

        th {
            background: linear-gradient(135deg, #7a0000, #ff0000);
            color: white;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 0.9rem;
        }

        tr:hover {
            background-color: #f8f9fa;
        }

        tr:last-child td {
            border-bottom: none;
        }

        /* Role Badges */
        .role-badge {
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: bold;
            text-transform: uppercase;
        }

        .role-admin {
            background: #dc3545;
            color: white;
        }

        .role-user {
            background: #28a745;
            color: white;
        }

        /* Stats Cards */
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 8px;
            text-align: center;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
            border-left: 4px solid #7a0000;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: #7a0000;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: #666;
            font-size: 0.9rem;
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 0.5rem;
            justify-content: center;
        }

        .btn {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            font-size: 0.8rem;
            transition: all 0.3s;
        }

        .btn-delete {
            background: #dc3545;
            color: white;
        }

        .btn-delete:hover {
            background: #c82333;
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

        /* Status Messages */
        .status-msg {
            padding: 0.75rem;
            margin-bottom: 1rem;
            border-radius: 8px;
            font-weight: bold;
            text-align: center;
        }

        .status-sukses {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .status-gagal {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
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
                padding: 1rem;
            }
            
            th, td {
                padding: 0.7rem 0.5rem;
                font-size: 0.85rem;
            }
            
            .stats-container {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 480px) {
            .table-container {
                font-size: 0.8rem;
            }
            
            th, td {
                padding: 0.5rem 0.3rem;
            }
            
            .role-badge {
                font-size: 0.7rem;
                padding: 0.3rem 0.6rem;
            }
        }
    </style>
</head>
<body>

<header>
    <div class="left">
        <img src="Logo.png" alt="Logo DHM">
        <h3>DHM - Admin Panel</h3>
    </div>
    <div class="center">
        <nav>
            <a href="index.php">🏠 Beranda</a>
        </nav>
    </div>
    <div class="right">
        <nav>
            <a href="profile.php">👤 Profile</a>
            <a href="neksimin.php">📊 Neksmini</a>
            <a href="logout.php" style="color: #ffcc00;">
                🔒 Logout (<?= htmlspecialchars(getUsername()) ?>)
            </a>
            <img src="pal.png" alt="Logo pal">
        </nav>
    </div>
</header>

<main>
    <h2>👥 Daftar User Terdaftar</h2>
    
    <?php if (isset($_GET['status'])): ?>
        <div class="status-msg <?= $_GET['status'] === 'sukses' ? 'status-sukses' : 'status-gagal' ?>">
            <?= isset($_GET['pesan']) ? htmlspecialchars($_GET['pesan']) : ($_GET['status'] === 'sukses' ? '✅ Operasi berhasil.' : '❌ Operasi gagal.') ?>
        </div>
    <?php endif; ?>
    
    <?php 
    $total_users = mysqli_num_rows($result);
    $admin_count = 0;
    $user_count = 0;
    
    // Hitung jumlah admin dan user
    if ($total_users > 0) {
        mysqli_data_seek($result, 0); // Reset pointer
        while ($row = mysqli_fetch_assoc($result)) {
            if ($row['role'] === 'admin') {
                $admin_count++;
            } else {
                $user_count++;
            }
        }
        mysqli_data_seek($result, 0); // Reset pointer lagi untuk loop utama
    }
    ?>
    
    <!-- Statistics Cards -->
    <div class="stats-container">
        <div class="stat-card">
            <div class="stat-number"><?= $total_users ?></div>
            <div class="stat-label">Total User</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?= $admin_count ?></div>
            <div class="stat-label">Admin</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?= $user_count ?></div>
            <div class="stat-label">User Biasa</div>
        </div>
    </div>

    <?php if (mysqli_num_rows($result) > 0): ?>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Tanggal Daftar</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = mysqli_fetch_assoc($result)): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['id']) ?></td>
                            <td><?= htmlspecialchars($row['username']) ?></td>
                            <td><?= htmlspecialchars($row['email']) ?></td>
                            <td>
                                <span class="role-badge <?= $row['role'] === 'admin' ? 'role-admin' : 'role-user' ?>">
                                    <?= htmlspecialchars($row['role']) ?>
                                </span>
                            </td>
                            <td><?= format_tanggal($row['created_at']) ?></td>
                            <td class="action-buttons">
                                <?php if ($row['role'] !== 'admin' || $row['id'] == $_SESSION['user_id']): ?>
                                    <!-- Hanya tampilkan delete untuk user biasa atau akun sendiri -->
                                    <a href="hapus_user.php?id=<?= $row['id'] ?>" 
                                       class="btn btn-delete" 
                                       onclick="return confirm('Yakin ingin menghapus user <?= htmlspecialchars($row['username']) ?>?')">
                                        🗑️ Hapus
                                    </a>
                                <?php else: ?>
                                    <span style="color: #999; font-size: 0.8rem;">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <h3>😔 Tidak ada user terdaftar</h3>
            <p>Belum ada user yang terdaftar dalam sistem.</p>
        </div>
    <?php endif; ?>
</main>

</body>
</html>
<?php mysqli_close($koneksi); ?>