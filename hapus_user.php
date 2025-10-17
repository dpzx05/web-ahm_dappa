<?php
include 'auth.php';
redirectIfNotAdmin(); // Hanya admin yang bisa akses

include 'koneksi.php';
if (!$koneksi) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

if (isset($_GET['id'])) {
    $user_id = intval($_GET['id']);
    
    // Cek apakah user ada
    $check_sql = "SELECT role, username FROM users WHERE id = ?";
    $check_stmt = mysqli_prepare($koneksi, $check_sql);
    mysqli_stmt_bind_param($check_stmt, "i", $user_id);
    mysqli_stmt_execute($check_stmt);
    $check_result = mysqli_stmt_get_result($check_stmt);
    $user_data = mysqli_fetch_assoc($check_result);
    
    if ($user_data) {
        // Cegah admin menghapus admin lain
        if ($user_data['role'] === 'admin' && $user_id != $_SESSION['user_id']) {
            header("Location: admin_users.php?status=gagal&pesan=Tidak bisa menghapus admin lain");
            exit();
        }
        
        // Hapus user
        $delete_sql = "DELETE FROM users WHERE id = ?";
        $delete_stmt = mysqli_prepare($koneksi, $delete_sql);
        mysqli_stmt_bind_param($delete_stmt, "i", $user_id);
        
        if (mysqli_stmt_execute($delete_stmt)) {
            header("Location: admin_users.php?status=sukses&pesan=User " . urlencode($user_data['username']) . " berhasil dihapus");
        } else {
            header("Location: admin_users.php?status=gagal&pesan=Gagal menghapus user");
        }
    } else {
        header("Location: admin_users.php?status=gagal&pesan=User tidak ditemukan");
    }
} else {
    header("Location: admin_users.php?status=gagal&pesan=ID user tidak valid");
}

mysqli_close($koneksi);
?>