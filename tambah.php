<?php
include 'auth.php';
redirectIfNotAdmin();
include 'koneksi.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $namemotor = mysqli_real_escape_string($koneksi, $_POST['namemotor']);
    $genremotor = mysqli_real_escape_string($koneksi, $_POST['genremotor']);
    $stockmotor = (int)$_POST['stockmotor'];
    $historymotor = mysqli_real_escape_string($koneksi, $_POST['historymotor']);
    $tahunmotor = mysqli_real_escape_string($koneksi, $_POST['tahunmotor']);
    $spekmotor = mysqli_real_escape_string($koneksi, $_POST['spekmotor']);

    if (!isset($_FILES['filemotor']) || $_FILES['filemotor']['error'] !== UPLOAD_ERR_OK) {
        echo "<p>❌ File tidak terkirim atau terjadi kesalahan upload.</p>";
        exit;
    }

    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
    $fileType = mime_content_type($_FILES['filemotor']['tmp_name']);

    if (!in_array($fileType, $allowedTypes)) {
        echo "<p>❌ File harus berupa gambar JPG, PNG, atau GIF.</p>";
        exit;
    }

    $ext = pathinfo($_FILES['filemotor']['name'], PATHINFO_EXTENSION);
    $foto = uniqid('motor_', true) . "." . $ext;
    $target_dir = "filemotor/";

    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0777, true);
    }

    if (!is_writable($target_dir)) {
        echo "<p>❌ Folder 'filemotor' tidak bisa ditulisi. Ubah izin folder.</p>";
        exit;
    }

    $target_file = $target_dir . $foto;

    if (move_uploaded_file($_FILES["filemotor"]["tmp_name"], $target_file)) {
        $sql = "INSERT INTO motor (namemotor, genremotor, stockmotor, historymotor, tahunmotor, spekmotor, foto) 
                VALUES ('$namemotor', '$genremotor', $stockmotor, '$historymotor', '$tahunmotor', '$spekmotor', '$foto')";

        if ($koneksi->query($sql) === TRUE) {
           header("Location: tambah.php");
            exit;
        } else {
            if (file_exists($target_file)) {
                unlink($target_file);
            }
            echo "<p>❌ Gagal menyimpan ke database: " . htmlspecialchars($koneksi->error) . "</p>";
        }
    } else {
        echo "<p>❌ Gagal upload file ke server.</p>";
    }
}
$koneksi->close();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tambah Data Motor</title>
    <script src="tinymce/js/tinymce/tinymce.min.js"></script>
    <script>
        tinymce.init({
            selector: 'textarea',
            height: 300,
            menubar: false,
            plugins: 'lists link image preview fullscreen',
            toolbar: 'undo redo | formatselect | bold italic underline | bullist numlist | link image | preview fullscreen',
            branding: false,
            content_style: "body { font-family: 'Segoe UI', sans-serif; font-size: 14px; }"
        });
    </script>
    <style>
        
        body { font-family: 'Segoe UI', sans-serif; background-color: #f9f9f9; margin: 0; padding: 0; }
        header { background-color: #c62828; color: white; padding: 20px; text-align: center; }
        nav ul { list-style: none; padding: 0; margin: 10px 0 0; display: flex; justify-content: center; gap: 20px; }
        nav ul li { display: inline; }
        nav ul li a { color: white; text-decoration: none; font-weight: bold; }
        nav ul li a:hover { text-decoration: underline; }
        h2 { color: #333; margin-top: 30px; text-align: center; }
        form { max-width: 700px; margin: 30px auto; background: white; padding: 25px; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1); border-radius: 10px; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 12px; vertical-align: top; }
        input[type="text"], input[type="number"], input[type="date"], textarea, select {
            width: 100%; padding: 10px; border-radius: 6px; border: 1px solid #ccc; font-size: 14px; box-sizing: border-box;
        }
        input[type="file"] { border: none; }
        input[type="submit"] {
            background-color: #2e7d32; color: white; border: none; padding: 12px 25px; font-size: 16px;
            border-radius: 6px; cursor: pointer; transition: background-color 0.3s ease;
        }
        input[type="submit"]:hover { background-color: #1b5e20; }
        p { text-align: center; font-weight: bold; margin-top: 20px; }
        a { color: #1565c0; text-decoration: none; }
        a:hover { text-decoration: underline; }

        .hv:hover{
            background-color:rgba(249, 0, 0, 0.61);
            cursor: pointer;
            transition: all 200ms ease-in-out;
        }
    </style>
</head>
<body>

<h2>Tambah Data Motor</h2>

<form method="post" action="" enctype="multipart/form-data" id="motorForm">
    <table>
        <tr class="hv" >
            <td>Nama Motor</td>
            <td><input type="text" name="namemotor" required></td>
        </tr>
        <tr class="hv" >
            <td>Genre Motor</td>
            <td>
                <select name="genremotor" required>
                    <option value="">--Pilih Genre--</option>
                    <option value="Sport">Sport</option>
                    <option value="Naked">Naked</option>
                    <option value="Scooter">Scooter</option>
                    <option value="Cruiser">Cruiser</option>
                    <option value="Moped">Moped</option>
                    <option value="Underbone">Underbone</option>
                </select>
            </td>
        </tr>
        <tr class="hv" >
            <td>Stock Motor</td>
            <td><input type="number" name="stockmotor" min="0" required></td>
        </tr>
        <tr>
            <td>Harga Motor</td>
            <td>
                <input type="number" name="harga" value="<?= isset($row['harga']) ? $row['harga'] : '' ?>" min="0" step="1000" required>
            </td>
        </tr>
        <tr class="hv" >
            <td>Sejarah Motor</td>
            <td><textarea name="historymotor" id="historymotor"></textarea></td>
        </tr>
        <tr class="hv" >
            <td>Foto Motor</td>
            <td><input type="file" name="filemotor" accept="image/jpeg, image/png, image/gif" required></td>
        </tr>
        <tr class="hv" >
            <td>Tahun Produksi</td>
            <td><input type="date" name="tahunmotor" required></td>
        </tr>
        <tr class="hv" >
            <td>Spesifikasi Motor</td>
            <td><textarea name="spekmotor" id="spekmotor"></textarea></td>
        </tr>
        <tr class="hv" >
            <td colspan="2" style="text-align:center">
                <input type="submit" value="Tambah Data">
            </td>
        </tr>
    </table>
    <p><a href="index.php">Kembali</a></p>
</form>

<script>
    document.getElementById('motorForm').addEventListener('submit', function (e) {
        const historyContent = tinymce.get('historymotor').getContent({ format: 'text' }).trim();
        const spekContent = tinymce.get('spekmotor').getContent({ format: 'text' }).trim();

        if (!historyContent) {
            alert("Sejarah Motor tidak boleh kosong.");
            tinymce.get('historymotor').focus();
            e.preventDefault();
            return;
        }

        if (!spekContent) {
            alert("Spesifikasi Motor tidak boleh kosong.");
            tinymce.get('spekmotor').focus();
            e.preventDefault();
        }
    });
</script>

</body>
</html>
