<?php
include 'auth.php';
redirectIfNotLoggedIn();
include 'koneksi.php';

$user_id = $_SESSION['user_id'];
$success_msg = '';
$error_msg = '';

// Ambil data user saat ini
$query_user = "SELECT * FROM users WHERE id = ?";
$stmt_user = mysqli_prepare($koneksi, $query_user);
mysqli_stmt_bind_param($stmt_user, 'i', $user_id);
mysqli_stmt_execute($stmt_user);
$result_user = mysqli_stmt_get_result($stmt_user);
$user = mysqli_fetch_assoc($result_user);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = mysqli_real_escape_string($koneksi, $_POST['username']);
    $email = mysqli_real_escape_string($koneksi, $_POST['email']);
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validasi input
    if (empty($username) || empty($email)) {
        $error_msg = "Username dan email harus diisi!";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_msg = "Format email tidak valid!";
    } else {
        // Cek apakah username sudah digunakan oleh user lain
        $check_username = "SELECT id FROM users WHERE username = ? AND id != ?";
        $stmt_check = mysqli_prepare($koneksi, $check_username);
        mysqli_stmt_bind_param($stmt_check, 'si', $username, $user_id);
        mysqli_stmt_execute($stmt_check);
        $result_check = mysqli_stmt_get_result($stmt_check);
        
        if (mysqli_num_rows($result_check) > 0) {
            $error_msg = "Username sudah digunakan!";
        } else {
            // Update data dasar
            $update_query = "UPDATE users SET username = ?, email = ? WHERE id = ?";
            $stmt_update = mysqli_prepare($koneksi, $update_query);
            mysqli_stmt_bind_param($stmt_update, 'ssi', $username, $email, $user_id);
            
            if (mysqli_stmt_execute($stmt_update)) {
                // Update session
                $_SESSION['username'] = $username;
                $success_msg = "Profile berhasil diupdate!";
                
                // Update password jika diisi
                if (!empty($current_password) && !empty($new_password)) {
                    // Verifikasi password saat ini
                    if (password_verify($current_password, $user['password_hash'])) {
                        if ($new_password === $confirm_password) {
                            if (strlen($new_password) >= 6) {
                                $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
                                $update_password = "UPDATE users SET password_hash = ? WHERE id = ?";
                                $stmt_password = mysqli_prepare($koneksi, $update_password);
                                mysqli_stmt_bind_param($stmt_password, 'si', $new_password_hash, $user_id);
                                
                                if (mysqli_stmt_execute($stmt_password)) {
                                    $success_msg = "Profile dan password berhasil diupdate!";
                                } else {
                                    $error_msg = "Gagal mengupdate password!";
                                }
                            } else {
                                $error_msg = "Password baru minimal 6 karakter!";
                            }
                        } else {
                            $error_msg = "Konfirmasi password tidak cocok!";
                        }
                    } else {
                        $error_msg = "Password saat ini salah!";
                    }
                }
                
                // Refresh data user
                $query_user = "SELECT * FROM users WHERE id = ?";
                $stmt_user = mysqli_prepare($koneksi, $query_user);
                mysqli_stmt_bind_param($stmt_user, 'i', $user_id);
                mysqli_stmt_execute($stmt_user);
                $result_user = mysqli_stmt_get_result($stmt_user);
                $user = mysqli_fetch_assoc($result_user);
                
            } else {
                $error_msg = "Gagal mengupdate profile!";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit Profile - Daffa Honda Motor</title>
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

.edit-profile-container {
    max-width: 800px;
    margin: 2rem auto;
    padding: 0 1rem;
}

.profile-card {
    background: white;
    border-radius: 15px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.2);
    overflow: hidden;
}

.profile-header {
    background: linear-gradient(135deg, #7a0000, #ff0000);
    color: white;
    padding: 2rem;
    text-align: center;
}

.profile-header h1 {
    font-size: 2rem;
    margin-bottom: 0.5rem;
}

.profile-header p {
    opacity: 0.9;
}

.profile-content {
    padding: 2rem;
}

.alert {
    padding: 1rem;
    border-radius: 8px;
    margin-bottom: 1.5rem;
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

.user-info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    margin-bottom: 2rem;
    padding: 1.5rem;
    background: #f8f9fa;
    border-radius: 10px;
}

.info-item {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}

.info-label {
    font-weight: bold;
    color: #7a0000;
    font-size: 0.9rem;
}

.info-value {
    color: #333;
    font-size: 1rem;
}

.form-section {
    margin-bottom: 2rem;
}

.section-title {
    color: #7a0000;
    font-size: 1.3rem;
    margin-bottom: 1rem;
    padding-bottom: 0.5rem;
    border-bottom: 2px solid #7a0000;
}

.form-group {
    margin-bottom: 1.5rem;
}

.form-group label {
    display: block;
    margin-bottom: 0.5rem;
    font-weight: bold;
    color: #333;
}

.form-control {
    width: 100%;
    padding: 12px;
    border: 2px solid #ddd;
    border-radius: 8px;
    font-size: 1rem;
    transition: border-color 0.3s;
}

.form-control:focus {
    outline: none;
    border-color: #7a0000;
}

.password-section {
    background: #f8f9fa;
    padding: 1.5rem;
    border-radius: 10px;
    border-left: 4px solid #7a0000;
}

.form-note {
    font-size: 0.9rem;
    color: #666;
    margin-top: 0.5rem;
}

.btn-group {
    display: flex;
    gap: 1rem;
    margin-top: 2rem;
}

.btn {
    padding: 12px 24px;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    font-weight: bold;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s;
    font-size: 1rem;
    flex: 1;
    justify-content: center;
}

.btn-primary {
    background: #7a0000;
    color: white;
}

.btn-primary:hover {
    background: #a30000;
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(122, 0, 0, 0.3);
}

.btn-outline {
    background: transparent;
    border: 2px solid #6c757d;
    color: #6c757d;
}

.btn-outline:hover {
    background: #6c757d;
    color: white;
    transform: translateY(-2px);
}

.danger-zone {
    background: #f8d7da;
    padding: 1.5rem;
    border-radius: 10px;
    border: 2px solid #f5c6cb;
    margin-top: 2rem;
}

.danger-title {
    color: #721c24;
    font-size: 1.2rem;
    margin-bottom: 1rem;
}

.danger-text {
    color: #721c24;
    margin-bottom: 1rem;
}

.btn-danger {
    background: #dc3545;
    color: white;
}

.btn-danger:hover {
    background: #c82333;
    transform: translateY(-2px);
}

@media (max-width: 768px) {
    .btn-group {
        flex-direction: column;
    }
    
    .user-info-grid {
        grid-template-columns: 1fr;
    }
    
    .profile-content {
        padding: 1rem;
    }
}
</style>
</head>
<body>

<header>
    <div class="left">
        <img src="Logo.png" alt="Logo DHM">
        <h3>DHM - Edit Profile</h3>
    </div>
    <div class="right">
        <nav>
            <a href="index.php">🏠 Beranda</a>
            <a href="user_dashboard.php">📊 Dashboard</a>
            <a href="profile.php">👤 Profile</a>
            <a href="logout.php" style="color: #ffcc00;">🚪 Logout</a>
            <img src="pal.png" alt="Logo pal">
        </nav>
    </div>
</header>

<div class="edit-profile-container">
    <div class="profile-card">
        <div class="profile-header">
            <h1>✏️ Edit Profile</h1>
            <p>Kelola informasi akun Anda</p>
        </div>
        
        <div class="profile-content">
            <?php if ($success_msg): ?>
                <div class="alert alert-success">
                    ✅ <?= $success_msg ?>
                </div>
            <?php endif; ?>
            
            <?php if ($error_msg): ?>
                <div class="alert alert-error">
                    ❌ <?= $error_msg ?>
                </div>
            <?php endif; ?>
            
            <div class="user-info-grid">
                <div class="info-item">
                    <span class="info-label">ID User</span>
                    <span class="info-value">#<?= $user['id'] ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Role</span>
                    <span class="info-value"><?= ucfirst($user['role']) ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Bergabung</span>
                    <span class="info-value"><?= date('d M Y', strtotime($user['created_at'])) ?></span>
                </div>
            </div>
            
            <form method="POST" action="">
                <div class="form-section">
                    <h3 class="section-title">👤 Informasi Dasar</h3>
                    
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" class="form-control" 
                               value="<?= htmlspecialchars($user['username']) ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" class="form-control" 
                               value="<?= htmlspecialchars($user['email']) ?>" required>
                    </div>
                </div>
                
                <div class="form-section">
                    <div class="password-section">
                        <h3 class="section-title">🔒 Ubah Password</h3>
                        <p class="form-note">Kosongkan field password jika tidak ingin mengubah password</p>
                        
                        <div class="form-group">
                            <label for="current_password">Password Saat Ini</label>
                            <input type="password" id="current_password" name="current_password" class="form-control">
                        </div>
                        
                        <div class="form-group">
                            <label for="new_password">Password Baru</label>
                            <input type="password" id="new_password" name="new_password" class="form-control">
                            <p class="form-note">Minimal 6 karakter</p>
                        </div>
                        
                        <div class="form-group">
                            <label for="confirm_password">Konfirmasi Password Baru</label>
                            <input type="password" id="confirm_password" name="confirm_password" class="form-control">
                        </div>
                    </div>
                </div>
                
                <div class="btn-group">
                    <button type="submit" class="btn btn-primary">
                        💾 Simpan Perubahan
                    </button>
                    <a href="profile.php" class="btn btn-outline">
                        ← Kembali ke Profile
                    </a>
                </div>
            </form>
            
            <div class="danger-zone">
                <h3 class="danger-title">⚠️ Zona Berbahaya</h3>
                <p class="danger-text">Tindakan ini tidak dapat dibatalkan. Semua data Anda akan dihapus secara permanen.</p>
                <button class="btn btn-danger" onclick="confirmDelete()">
                    🗑️ Hapus Akun
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function confirmDelete() {
    if (confirm('⚠️ PERINGATAN!\\n\\nAnda akan menghapus akun secara permanen.\\nSemua data pesanan dan keranjang akan hilang.\\n\\nYakin ingin melanjutkan?')) {
        alert('Fitur hapus akun sedang dalam pengembangan.');
        // window.location.href = 'delete_account.php';
    }
}
</script>

</body>
</html>
<?php mysqli_close($koneksi); ?>