<?php
session_start();
include 'koneksi.php';

if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    
    // Log logout admin
    $log_query = "INSERT INTO admin_log (user_id, action, description) VALUES (?, 'logout', 'Admin logout dari sistem')";
    $log_stmt = mysqli_prepare($koneksi, $log_query);
    mysqli_stmt_bind_param($log_stmt, 'i', $user_id);
    mysqli_stmt_execute($log_stmt);
}

// Hapus semua session
session_unset();
session_destroy();

// Redirect ke halaman login
header("Location: admin_login.php");
exit();
?>