<?php
require "session.php";
require "../koneksi.php";

$id = $_GET['p'] ?? null;
if (!$id || !is_numeric($id)) {
    header("Location: produk.php");
    exit;
}

/* ================= NOTIFIKASI ================= */
$errorProduk = '';
$successProduk = isset($_GET['success']);

/* ================= AMBIL DATA PRODUK ================= */
$stmt = $pdo->prepare("
    SELECT p.*, k.nama AS nama_kategori
    FROM produk p
    JOIN kategori k ON p.kategori_id = k.id
    WHERE p.id = ?
");
$stmt->execute([$id]);
$data = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$data) {
    header("Location: produk.php");
    exit;
}

/* ================= KATEGORI LAIN ================= */
$stmtKategori = $pdo->prepare("SELECT * FROM kategori WHERE id != ?");
$stmtKategori->execute([$data['kategori_id']]);

function generateRandomString($length = 20)
{
    return substr(str_shuffle('0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ'), 0, $length);
}

/* ================= UPDATE PRODUK ================= */
if (isset($_POST['simpan'])) {

    if (!empty($_FILES['foto']['name'])) {

        $fileTmp = $_FILES['foto']['tmp_name'];
        $fileSize = $_FILES['foto']['size'];
        $fileErr = $_FILES['foto']['error'];
        $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));

        $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
        $allowedMime = ['image/jpeg', 'image/png', 'image/webp'];
        $maxSize = 2 * 1024 * 1024;

        if ($fileErr === UPLOAD_ERR_INI_SIZE || $fileErr === UPLOAD_ERR_FORM_SIZE) {
            $errorProduk = "Ukuran gambar maksimal 2MB.";
        } elseif ($fileErr !== UPLOAD_ERR_OK) {
            $errorProduk = "Upload gambar gagal.";
        } elseif (!in_array($ext, $allowedExt)) {
            $errorProduk = "Format gambar tidak diizinkan.";
        } elseif ($fileSize > $maxSize) {
            $errorProduk = "Ukuran gambar maksimal 2MB.";
        } else {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $fileTmp);
            finfo_close($finfo);

            if (!in_array($mime, $allowedMime)) {
                $errorProduk = "File yang diupload bukan gambar valid.";
            } else {
                $newName = generateRandomString() . "." . $ext;
                move_uploaded_file($fileTmp, "../image/" . $newName);

                $stmtFoto = $pdo->prepare("UPDATE produk SET foto=? WHERE id=?");
                $stmtFoto->execute([$newName, $id]);
            }
        }
    }

    if ($errorProduk === '') {

        $stmt = $pdo->prepare("
            UPDATE produk SET
            kategori_id = ?,
            nama = ?,
            harga = ?,
            detail = ?,
            ketersediaan_stok = ?
            WHERE id = ?
        ");
        $stmt->execute([
            $_POST['kategori'],
            $_POST['nama'],
            $_POST['harga'],
            $_POST['detail'],
            $_POST['ketersediaan_stok'],
            $id
        ]);

        header("Location: produk-detail.php?p=$id&success=1");
        exit;
    }
}

/* ================= DELETE ================= */
if (isset($_POST['hapus'])) {
    $stmt = $pdo->prepare("DELETE FROM produk WHERE id=?");
    $stmt->execute([$id]);
    header("Location: produk.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Detail Produk</title>

    <link rel="stylesheet" href="../bootstrap5/css/bootstrap.min.css">
    <link rel="stylesheet" href="../fontawesome/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css">
</head>

<body class="d-flex flex-column min-vh-100">

    <?php require "navbar.php"; ?>

    <main class="container mt-5 flex-grow-1">

        <div class="row justify-content-center">
            <div class="col-12 col-lg-8 mb-5">

                <div class="card-custom p-4">
                    <h3 class="mb-4">Detail Produk</h3>

                    <form method="post" enctype="multipart/form-data" id="produkForm">

                        <div class="mb-3">
                            <label>Nama</label>
                            <input type="text" name="nama" class="form-control"
                                value="<?= htmlspecialchars($data['nama']); ?>" required>
                        </div>

                        <div class="mb-3">
                            <label>Kategori</label>
                            <select name="kategori" class="form-control">
                                <option value="<?= $data['kategori_id']; ?>">
                                    <?= htmlspecialchars($data['nama_kategori']); ?>
                                </option>
                                <?php while ($k = $stmtKategori->fetch(PDO::FETCH_ASSOC)) { ?>
                                    <option value="<?= $k['id']; ?>">
                                        <?= htmlspecialchars($k['nama']); ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label>Harga</label>
                            <input type="number" name="harga" class="form-control" value="<?= $data['harga']; ?>"
                                required>
                        </div>

                        <div class="row mb-4">
                            <div class="col-md-6">
                                <img src="../image/<?= htmlspecialchars($data['foto']); ?>"
                                    class="img-fluid rounded border">
                            </div>
                            <div class="col-md-6">
                                <label>Ganti Foto</label>
                                <input type="file" name="foto" id="fotoInput" class="form-control"
                                    accept=".jpg,.jpeg,.png,.webp">
                                <small class="text-muted">JPG, PNG, WEBP • Maks 2MB</small>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label>Detail</label>
                            <textarea name="detail"
                                class="form-control"><?= htmlspecialchars($data['detail']); ?></textarea>
                        </div>

                        <div class="mb-4">
                            <label>Ketersediaan</label>
                            <select name="ketersediaan_stok" class="form-control">
                                <option value="tersedia" <?= $data['ketersediaan_stok'] == 'tersedia' ? 'selected' : ''; ?>>
                                    Tersedia</option>
                                <option value="habis" <?= $data['ketersediaan_stok'] == 'habis' ? 'selected' : ''; ?>>Habis
                                </option>
                            </select>
                        </div>

                        <button type="submit" name="simpan" class="btn btn-simpan">Simpan</button>
                        <button type="submit" name="hapus" class="btn btn-hapus"
                            onclick="return confirm('Yakin ingin menghapus produk ini?')">Hapus</button>

                    </form>

                    <!-- Div untuk notifikasi error (akan ditampilkan oleh JS atau PHP) -->
                    <div id="errorAlert" class="alert alert-danger mt-3 alert-highlight" style="display: none;"></div>

                    <?php if ($errorProduk): ?>
                        <div class="alert alert-danger mt-3 alert-highlight">
                            <?= $errorProduk; ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($successProduk): ?>
                        <div class="alert alert-success mt-3 alert-highlight">
                            Produk berhasil diperbarui.
                        </div>
                    <?php endif; ?>

                </div>
            </div>
        </div>

    </main>

    <?php require "footer.php"; ?>

    <script src="../bootstrap5/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            const alertBox = document.querySelector(".alert-highlight");
            if (alertBox) {
                alertBox.scrollIntoView({ behavior: "smooth", block: "center" });
            }

            // Validasi client-side untuk file gambar
            const fotoInput = document.getElementById('fotoInput');
            const errorAlert = document.getElementById('errorAlert');
            const produkForm = document.getElementById('produkForm');

            fotoInput.addEventListener('change', function () {
                const file = this.files[0];
                if (file) {
                    const allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
                    const maxSize = 2 * 1024 * 1024; // 2MB
                    const ext = file.name.split('.').pop().toLowerCase();

                    // Reset notifikasi
                    errorAlert.style.display = 'none';
                    errorAlert.textContent = '';

                    if (!allowedExt.includes(ext)) {
                        errorAlert.textContent = 'Format gambar tidak diizinkan.';
                        errorAlert.style.display = 'block';
                        this.value = ''; // Reset input
                        return;
                    }

                    if (file.size > maxSize) {
                        errorAlert.textContent = 'Ukuran gambar maksimal 2MB.';
                        errorAlert.style.display = 'block';
                        this.value = ''; // Reset input
                        return;
                    }
                }
            });

            // Validasi sebelum submit (opsional, untuk memastikan)
            produkForm.addEventListener('submit', function (e) {
                const file = fotoInput.files[0];
                if (file) {
                    const allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
                    const maxSize = 2 * 1024 * 1024;
                    const ext = file.name.split('.').pop().toLowerCase();

                    if (!allowedExt.includes(ext) || file.size > maxSize) {
                        e.preventDefault();
                        errorAlert.textContent = file.size > maxSize ? 'Ukuran gambar maksimal 2MB.' : 'Format gambar tidak diizinkan.';
                        errorAlert.style.display = 'block';
                        return false;
                    }
                }
            });
        });
    </script>
</body>

</html>