<?php
session_start();
include 'koneksi.php';

// Biarkan user yang sudah login tetap bisa akses register page
// Tidak ada redirect

$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Validasi
    if (empty($username) || empty($email) || empty($password)) {
        $error = "Semua field harus diisi!";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Format email tidak valid!";
    } elseif ($password !== $confirm_password) {
        $error = "Konfirmasi password tidak sama!";
    } elseif (strlen($password) < 5) {
        $error = "Password minimal 5 karakter!";
    } else {
        // Cek username dan email sudah ada
        $check = mysqli_prepare($koneksi, "SELECT id FROM users WHERE username = ? OR email = ?");
        mysqli_stmt_bind_param($check, 'ss', $username, $email);
        mysqli_stmt_execute($check);
        mysqli_stmt_store_result($check);
        
        if (mysqli_stmt_num_rows($check) > 0) {
            $error = "Username atau email sudah digunakan!";
        } else {
            // Hash password
            $password_hash = password_hash($password, PASSWORD_BCRYPT);
            
            // Simpan ke database
            $query = "INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)";
            $stmt = mysqli_prepare($koneksi, $query);
            mysqli_stmt_bind_param($stmt, 'sss', $username, $email, $password_hash);
            
            if (mysqli_stmt_execute($stmt)) {
                header("Location: login.php?registered=1");
                exit();
            } else {
                $error = "Gagal melakukan registrasi: " . mysqli_error($koneksi);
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
    <title>Register - Astra Honda</title>
    <style>
        /* Gunakan style yang sama dengan login.php */
        body {
            font-family: Arial, sans-serif;
            background: url('gif.gif') no-repeat center center fixed;
            background-size: cover;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
        }
        .auth-container {
            background: white;
            padding: 2rem;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
            width: 320px;
            text-align: center;
        }
        .auth-container h2 {
            margin-top: 0;
            color: #cc0000;
        }
        .auth-container input {
            width: 100%;
            padding: 10px;
            margin: 8px 0;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
        }
        .auth-container button {
            width: 100%;
            padding: 10px;
            background-color: #cc0000;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: bold;
            margin-top: 5px;
        }
        .auth-container button:hover {
            background-color: #a30000;
        }
        .error {
            color: #dc3545;
            margin-bottom: 10px;
            padding: 8px;
            background-color: #f8d7da;
            border-radius: 4px;
        }
        .switch-auth {
            margin-top: 15px;
            font-size: 14px;
        }
        .switch-auth a {
            color: #cc0000;
            text-decoration: none;
            font-weight: bold;
        }
        .switch-auth a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <h2>Registrasi Akun</h2>
        <?php if (!empty($error)): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        <form method="POST">
            <input type="text" name="username" placeholder="Username" required>
            <input type="email" name="email" placeholder="Email" required>
            <input type="password" name="password" placeholder="Password" required>
            <input type="password" name="confirm_password" placeholder="Konfirmasi Password" required>
            <button type="submit">Daftar</button>
        </form>
        <div class="switch-auth">
            <a href="index.php">← Kembali ke Beranda</a> | 
            Sudah punya akun? <a href="login.php">Login disini</a>
        </div>
    </div>
</body>
</html>