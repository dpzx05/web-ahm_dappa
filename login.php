<?php
session_start();
include 'koneksi.php';

// Biarkan user yang sudah login tetap bisa akses login page
// Tidak ada redirect

$message = '';
if (isset($_GET['registered'])) {
    $message = "<div class='success'>Registrasi berhasil! Silakan login.</div>";
}
if (isset($_GET['error'])) {
    $message = "<div class='error'>".htmlspecialchars($_GET['error'])."</div>";
}
if (isset($_GET['message']) && $_GET['message'] == 'logout_success') {
    $message = "<div class='success'>Logout berhasil!</div>";
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login'])) {
    $username = $_POST['username'];
    $email = $_POST['email'];
    $password = $_POST['password'];

    // Bisa login dengan username ATAU email
    $query = "SELECT id, username, password_hash, role FROM users WHERE username = ? OR email = ?";
    $stmt = mysqli_prepare($koneksi, $query);
    mysqli_stmt_bind_param($stmt, 'ss', $username, $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);

    if ($user && password_verify($password, $user['password_hash'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        header("Location: index.php");
        exit();
    } else {
        $message = "<div class='error'>Username/Email atau password salah!</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Dappa Astra Honda</title>
    <style>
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
        .success {
            color: #155724;
            margin-bottom: 10px;
            padding: 8px;
            background-color: #d4edda;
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
        .info-text {
            font-size: 12px;
            color: #666;
            margin-bottom: 10px;
            text-align: left;
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <h2>Login</h2>
        <?php echo $message; ?>
        <form method="POST">
            <input type="text" name="username" placeholder="Username" required>
            <div class="info-text">Atau gunakan email:</div>
            <input type="email" name="email" placeholder="Email">
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit" name="login">Login</button>
        </form>
        <div class="switch-auth">
            <a href="index.php">← Kembali ke Beranda</a> | 
            Belum punya akun? <a href="register.php">Daftar disini</a>
        </div>
    </div>
</body>
</html>