<?php
session_start();

function isAdminLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function requireAdminLogin() {
    if (!isAdminLoggedIn()) {
        header("Location: admin_login.php");
        exit();
    }
}

function getAdminUsername() {
    return isset($_SESSION['username']) ? $_SESSION['username'] : 'Admin';
}

function logAdminAction($action, $description = '') {
    include 'koneksi.php';
    
    if (isset($_SESSION['user_id'])) {
        $user_id = $_SESSION['user_id'];
        $log_query = "INSERT INTO admin_log (user_id, action, description) VALUES (?, ?, ?)";
        $log_stmt = mysqli_prepare($koneksi, $log_query);
        mysqli_stmt_bind_param($log_stmt, 'iss', $user_id, $action, $description);
        mysqli_stmt_execute($log_stmt);
    }
    
    mysqli_close($koneksi);
}
?>