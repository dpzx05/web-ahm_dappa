<?php
include 'auth.php';
redirectIfNotAdmin();
include 'koneksi.php';

if (isset($_GET['id'])) {
    $idmotor = (int)$_GET['id'];
    $sql = "DELETE FROM motor WHERE idmotor = $idmotor";

    if ($koneksi->query($sql) === TRUE) {
        header("Location: index.php?status=sukses");
    } else {
        header("Location: index.php?status=gagal");
    }
    exit();
} else {
    echo "ID tidak ditemukan.";
}
?>
