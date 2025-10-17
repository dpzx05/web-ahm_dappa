<?php
include 'auth.php';
redirectIfNotLoggedIn();
include 'koneksi.php';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['id_motor'])) {
    $id_motor = mysqli_real_escape_string($koneksi, $_POST['id_motor']);
    
    // Ambil data motor
    $sql = "SELECT * FROM motor WHERE idmotor = '$id_motor'";
    $result = mysqli_query($koneksi, $sql);
    
    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        $quantity = 1;
        $harga = isset($row['harga']) ? $row['harga'] : 0;
        
        // Simpan data checkout ke session
        $_SESSION['checkout_langsung'] = [
            'id_motor' => $row['idmotor'],
            'nama_motor' => $row['namemotor'],
            'harga' => $harga,
            'foto' => $row['foto'],
            'quantity' => $quantity,
            'subtotal' => $harga * $quantity
        ];
        
        header("Location: checkout_langsung.php");
        exit();
    } else {
        header("Location: index.php?status=gagal");
        exit();
    }
} else {
    header("Location: index.php");
    exit();
}
?>