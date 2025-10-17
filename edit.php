<?php
include 'auth.php';
redirectIfNotAdmin();
include 'koneksi.php';

if (!isset($_GET['id'])) {
    echo "ID tidak ditemukan.";
    exit();
}

$idmotor = (int)$_GET['id'];

$stmt = $koneksi->prepare("SELECT * FROM motor WHERE idmotor = ?");
$stmt->bind_param("i", $idmotor);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "Data tidak ditemukan.";
    exit();
}

$row = $result->fetch_assoc();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $namemotor = $_POST['namemotor'];
    $genremotor = $_POST['genremotor'];
    $stockmotor = (int)$_POST['stockmotor'];
    $historymotor = $_POST['historymotor'];
    $tahunmotor = $_POST['tahunmotor'];
    $spekmotor = $_POST['spekmotor'];

   
    $foto = $row['foto'];

    if (isset($_FILES['filemotor']) && $_FILES['filemotor']['error'] === UPLOAD_ERR_OK) {
        $fotoBaru = preg_replace("/[^A-Za-z0-9._-]/", "", basename($_FILES["filemotor"]["name"]));
        $target_dir = "filemotor/";
        $target_file = $target_dir . $fotoBaru;

        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        if (move_uploaded_file($_FILES["filemotor"]["tmp_name"], $target_file)) {
            if (!empty($row['foto']) && $row['foto'] !== $fotoBaru) {
                $old_file = $target_dir . $row['foto'];
                clearstatcache();
                if (file_exists($old_file)) {
                    unlink($old_file);
                }
            }
            $foto = $fotoBaru;
        } else {
            echo "<p>❌ Gagal mengunggah file.</p>";
            exit;
        }
    }

    $stmtUpdate = $koneksi->prepare("UPDATE motor SET namemotor=?, genremotor=?, stockmotor=?, historymotor=?, foto=?, tahunmotor=?, spekmotor=? WHERE idmotor=?");
    $stmtUpdate->bind_param("ssissssi", $namemotor, $genremotor, $stockmotor, $historymotor, $foto, $tahunmotor, $spekmotor, $idmotor);

    if ($stmtUpdate->execute()) {
        echo "✅ Data berhasil diperbarui.<br><a href='index.php'>Kembali</a>";
    } else {
        echo "❌ Error: " . $stmtUpdate->error;
    }
    exit();
}

$tahunmotor_val = date('Y-m-d', strtotime($row['tahunmotor']));
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <title>Edit Data Motor</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: url('gif.gif') no-repeat center center fixed;
            background-size: cover;
            margin: 0;
            padding: 0;
        }

        .container {
            max-width: 750px;
            margin: 40px auto;
            background: #ffffff;
            padding: 30px 40px;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        h2 {
            text-align: center;
            color: #444;
        }

        form table {
            width: 100%;
        }

        table tr {
            margin-bottom: 15px;
        }

        table td {
            padding: 10px 5px;
            vertical-align: top;
        }

        input[type="text"],
        input[type="number"],
        input[type="date"],
        select,
        textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 6px;
            box-sizing: border-box;
            font-size: 14px;
            background: #fdfdfd;
        }

        input[type="file"] {
            margin-top: 8px;
        }

        textarea {
            resize: vertical;
        }

        img {
            margin-top: 10px;
            border-radius: 5px;
            border: 1px solid #ddd;
            max-width: 150px;
        }

        .button-group {
            text-align: center;
            margin-top: 20px;
        }

        input[type="submit"],
        .button-group a {
            display: inline-block;
            padding: 10px 25px;
            font-size: 14px;
            text-decoration: none;
            border-radius: 6px;
            margin: 5px;
            transition: 0.3s ease;
            cursor: pointer;
        }

        input[type="submit"] {
            background-color: #007BFF;
            color: white;
            border: none;
        }

        input[type="submit"]:hover {
            background-color: #0056b3;
        }

        .button-group a {
            background-color: #ccc;
            color: #333;
        }

        .button-group a:hover {
            background-color: #999;
            color: white;
        }

        @media (max-width: 600px) {
            .container {
                padding: 20px;
            }

            table td {
                display: block;
                width: 100%;
            }

            table td:first-child {
                font-weight: bold;
                margin-top: 10px;
            }
        }
    </style>

   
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
</head>
<body>
    <div class="container">
        <h2>Edit Data Motor</h2>
        <form action="" method="post" enctype="multipart/form-data">
            <table>
                <tr>
                    <td>Nama Motor</td>
                    <td><input type="text" name="namemotor" value="<?= htmlspecialchars($row['namemotor']) ?>" required></td>
                </tr>
                <tr>
                    <td>Genre Motor</td>
                    <td>
                        <select name="genremotor" required>
                            <?php
                            $genres = ['Cruiser', 'Sport', 'Naked', 'Scooter', 'Moped', 'Underbone'];
                            foreach ($genres as $genre) {
                                $selected = ($row['genremotor'] === $genre) ? 'selected' : '';
                                echo "<option value=\"" . htmlspecialchars($genre) . "\" $selected>" . htmlspecialchars($genre) . "</option>";
                            }
                            ?>
                        </select>
                    </td>
                </tr>
                <tr>
                    <td>Stock Motor</td>
                    <td><input type="number" name="stockmotor" value="<?= (int)$row['stockmotor'] ?>" min="0" required></td>
                </tr>
                <tr>
                    <td>Harga Motor</td>
                    <td>
                        <input type="number" name="harga" value="<?= isset($row['harga']) ? $row['harga'] : '' ?>" min="0" step="1000" required>
                    </td>
                </tr>
                <tr>
                    <td>Sejarah Motor</td>
                    <td><textarea name="historymotor" rows="4" required><?= htmlspecialchars($row['historymotor']) ?></textarea></td>
                </tr>
                <tr>
                    <td>Foto Motor</td>
                    <td>
                        <input type="file" name="filemotor" accept="image/*"><br>
                        <?php if (!empty($row['foto'])): ?>
                            <div>
                                <strong>Foto saat ini:</strong><br>
                                <img src="filemotor/<?= htmlspecialchars($row['foto']) ?>" alt="Foto Motor"><br>
                                <small><?= htmlspecialchars($row['foto']) ?></small>
                            </div>
                        <?php else: ?>
                            <em>Tidak ada foto</em>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td>Tahun Produksi</td>
                    <td><input type="date" name="tahunmotor" value="<?= $tahunmotor_val ?>" required></td>
                </tr>
                <tr>
                    <td>Spesifikasi Motor</td>
                    <td><textarea name="spekmotor" rows="4" required><?= htmlspecialchars($row['spekmotor']) ?></textarea></td>
                </tr>
            </table>
            <div class="button-group">
                <input type="submit" value="Update">
                <a href="index.php">Batal</a>
            </div>
        </form>
    </div>
</body>
</html>
