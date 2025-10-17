<?php
include 'auth.php';
redirectIfNotLoggedIn();
include 'koneksi.php';

// Ambil data user
$user_id = $_SESSION['user_id'];
$query_user = "SELECT username, email, created_at, role FROM users WHERE id = ?";
$stmt_user = mysqli_prepare($koneksi, $query_user);
mysqli_stmt_bind_param($stmt_user, 'i', $user_id);
mysqli_stmt_execute($stmt_user);
$result_user = mysqli_stmt_get_result($stmt_user);
$user = mysqli_fetch_assoc($result_user);

// Handle update profile
if (isset($_POST['action']) && $_POST['action'] == 'update_profile') {
    $new_username = mysqli_real_escape_string($koneksi, $_POST['username']);
    $new_email = mysqli_real_escape_string($koneksi, $_POST['email']);
    
    // Validasi email
    if (!filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Format email tidak valid!";
    } else {
        // Cek apakah username sudah digunakan oleh user lain
        $check_username = mysqli_prepare($koneksi, "SELECT id FROM users WHERE username = ? AND id != ?");
        mysqli_stmt_bind_param($check_username, 'si', $new_username, $user_id);
        mysqli_stmt_execute($check_username);
        $result_check_username = mysqli_stmt_get_result($check_username);
        
        // Cek apakah email sudah digunakan oleh user lain
        $check_email = mysqli_prepare($koneksi, "SELECT id FROM users WHERE email = ? AND id != ?");
        mysqli_stmt_bind_param($check_email, 'si', $new_email, $user_id);
        mysqli_stmt_execute($check_email);
        $result_check_email = mysqli_stmt_get_result($check_email);
        
        if (mysqli_num_rows($result_check_username) > 0) {
            $error_message = "Username sudah digunakan!";
        } elseif (mysqli_num_rows($result_check_email) > 0) {
            $error_message = "Email sudah digunakan!";
        } else {
            // Update data user
            $update_profile = mysqli_prepare($koneksi, "UPDATE users SET username = ?, email = ? WHERE id = ?");
            mysqli_stmt_bind_param($update_profile, 'ssi', $new_username, $new_email, $user_id);
            
            if (mysqli_stmt_execute($update_profile)) {
                $success_message = "Profil berhasil diperbarui!";
                // Perbarui data user di session
                $_SESSION['username'] = $new_username;
                // Refresh data user
                $user['username'] = $new_username;
                $user['email'] = $new_email;
            } else {
                $error_message = "Terjadi kesalahan saat memperbarui profil!";
            }
        }
    }
}

// Handle update password
if (isset($_POST['action']) && $_POST['action'] == 'update_password') {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validasi input
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $password_error = "Semua field password harus diisi!";
    } elseif ($new_password !== $confirm_password) {
        $password_error = "Password baru dan konfirmasi password tidak cocok!";
    } elseif (strlen($new_password) < 6) {
        $password_error = "Password baru harus minimal 6 karakter!";
    } else {
        // Ambil password saat ini dari database
        $query_password = mysqli_prepare($koneksi, "SELECT password_hash FROM users WHERE id = ?");
        mysqli_stmt_bind_param($query_password, 'i', $user_id);
        mysqli_stmt_execute($query_password);
        $result_password = mysqli_stmt_get_result($query_password);
        $user_data = mysqli_fetch_assoc($result_password);
        
        // Verifikasi password saat ini
        if (password_verify($current_password, $user_data['password_hash'])) {
            // Hash password baru
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            // Update password
            $update_password = mysqli_prepare($koneksi, "UPDATE users SET password_hash = ? WHERE id = ?");
            mysqli_stmt_bind_param($update_password, 'si', $hashed_password, $user_id);
            
            if (mysqli_stmt_execute($update_password)) {
                $password_success = "Password berhasil diperbarui!";
            } else {
                $password_error = "Terjadi kesalahan saat memperbarui password!";
            }
        } else {
            $password_error = "Password saat ini tidak valid!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - Daffa Honda Motor</title>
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
            max-width: 1000px;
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

        .user-info {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }

        .info-item {
            background: white;
            padding: 15px;
            border-radius: 5px;
            border-left: 4px solid #7a0000;
        }

        .info-label {
            font-weight: bold;
            color: #7a0000;
            font-size: 0.9em;
        }

        .info-value {
            font-size: 1.1em;
        }

        .tab-container {
            margin-top: 30px;
        }

        .tab-buttons {
            display: flex;
            border-bottom: 2px solid #7a0000;
            margin-bottom: 20px;
        }

        .tab-button {
            padding: 12px 24px;
            background: #f8f9fa;
            border: none;
            cursor: pointer;
            font-weight: bold;
            border-top-left-radius: 8px;
            border-top-right-radius: 8px;
            margin-right: 5px;
            transition: all 0.3s;
        }

        .tab-button.active {
            background: #7a0000;
            color: white;
        }

        .tab-content {
            display: none;
            padding: 25px;
            background: #f8f9fa;
            border-radius: 0 8px 8px 8px;
        }

        .tab-content.active {
            display: block;
        }

        .profile-form {
            max-width: 500px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #333;
        }

        .form-group input {
            width: 100%;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
            transition: border-color 0.3s;
        }

        .form-group input:focus {
            outline: none;
            border-color: #7a0000;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
        }

        .btn-primary {
            background: #7a0000;
            color: white;
        }

        .btn-primary:hover {
            background: #a30000;
        }

        .alert {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            font-weight: bold;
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

        .quick-links {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 30px;
        }

        .quick-link {
            display: block;
            background: #7a0000;
            color: white;
            padding: 20px;
            text-align: center;
            border-radius: 8px;
            text-decoration: none;
            font-weight: bold;
            transition: all 0.3s;
        }

        .quick-link:hover {
            background: #a30000;
            transform: translateY(-2px);
        }
    </style>
</head>
<body>

<header>
    <div class="left">
        <img src="Logo.png" alt="Logo DHM">
        <h3>DHM - Profile</h3>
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
    <h1>👤 Profile Pengguna</h1>
    
    <div class="user-info">
        <h2>Informasi Akun</h2>
        <div class="info-grid">
            <div class="info-item">
                <div class="info-label">Username</div>
                <div class="info-value"><?= htmlspecialchars($user['username']) ?></div>
            </div>
            <div class="info-item">
                <div class="info-label">Email</div>
                <div class="info-value"><?= htmlspecialchars($user['email']) ?></div>
            </div>
            <div class="info-item">
                <div class="info-label">Role</div>
                <div class="info-value"><?= htmlspecialchars($user['role']) ?></div>
            </div>
            <div class="info-item">
                <div class="info-label">Bergabung Sejak</div>
                <div class="info-value"><?= date('d F Y', strtotime($user['created_at'])) ?></div>
            </div>
        </div>
    </div>

    <div class="tab-container">
        <div class="tab-buttons">
            <button class="tab-button active" onclick="showTab('edit-profile')">✏️ Edit Profil</button>
            <button class="tab-button" onclick="showTab('change-password')">🔒 Ubah Password</button>
        </div>
        
        <!-- Tab Edit Profil -->
        <div id="edit-profile" class="tab-content active">
            <h3>Edit Informasi Profil</h3>
            
            <?php if (isset($success_message)): ?>
                <div class="alert alert-success">
                    ✅ <?= $success_message ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($error_message)): ?>
                <div class="alert alert-error">
                    ❌ <?= $error_message ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" class="profile-form">
                <input type="hidden" name="action" value="update_profile">
                
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" value="<?= htmlspecialchars($user['username']) ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
                </div>
                
                <button type="submit" class="btn btn-primary">💾 Simpan Perubahan</button>
            </form>
        </div>
        
        <!-- Tab Ubah Password -->
        <div id="change-password" class="tab-content">
            <h3>Ubah Password</h3>
            
            <?php if (isset($password_success)): ?>
                <div class="alert alert-success">
                    ✅ <?= $password_success ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($password_error)): ?>
                <div class="alert alert-error">
                    ❌ <?= $password_error ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" class="profile-form">
                <input type="hidden" name="action" value="update_password">
                
                <div class="form-group">
                    <label for="current_password">Password Saat Ini</label>
                    <input type="password" id="current_password" name="current_password" required>
                </div>
                
                <div class="form-group">
                    <label for="new_password">Password Baru</label>
                    <input type="password" id="new_password" name="new_password" required>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Konfirmasi Password Baru</label>
                    <input type="password" id="confirm_password" name="confirm_password" required>
                </div>
                
                <button type="submit" class="btn btn-primary">🔑 Ubah Password</button>
            </form>
        </div>
    </div>
</div>

<script>
function showTab(tabId) {
    // Sembunyikan semua tab content
    document.querySelectorAll('.tab-content').forEach(tab => {
        tab.classList.remove('active');
    });
    
    // Nonaktifkan semua tab buttons
    document.querySelectorAll('.tab-button').forEach(button => {
        button.classList.remove('active');
    });
    
    // Tampilkan tab yang dipilih
    document.getElementById(tabId).classList.add('active');
    
    // Aktifkan tab button yang dipilih
    document.querySelector(`.tab-button[onclick="showTab('${tabId}')"]`).classList.add('active');
}
</script>

</body>
</html>
<?php mysqli_close($koneksi); ?>