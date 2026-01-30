<?php
require "session.php";
require "../koneksi.php";

/* ================= VARIABEL NOTIFIKASI ================= */
$errorProduk = '';
$successProduk = isset($_GET['success']);

/* ================= FUNCTION ================= */
function generateRandomString($length = 20)
{
    return substr(str_shuffle('0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ'), 0, $length);
}

/* ================= INSERT PRODUK ================= */
if (isset($_POST['simpan_produk'])) {

    $foto = null;

    if (!empty($_FILES['foto']['name'])) {

        $fileName = $_FILES['foto']['name'];
        $fileTmp = $_FILES['foto']['tmp_name'];
        $fileSize = $_FILES['foto']['size'];
        $fileErr = $_FILES['foto']['error'];

        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
        $allowedMime = ['image/jpeg', 'image/png', 'image/webp'];
        $maxSize = 2 * 1024 * 1024;

        /* ===== PENANGANAN ERROR UPLOAD (INI INTINYA) ===== */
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
                $foto = generateRandomString() . "." . $ext;
                move_uploaded_file($fileTmp, "../image/" . $foto);
            }
        }
    }

    /* ===== INSERT HANYA JIKA TIDAK ADA ERROR ===== */
    if ($errorProduk === '') {

        $stmt = $pdo->prepare("
            INSERT INTO produk
            (kategori_id, nama, harga, foto, detail, ketersediaan_stok)
            VALUES (?, ?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $_POST['kategori'],
            $_POST['nama'],
            $_POST['harga'],
            $foto,
            $_POST['detail'],
            $_POST['ketersediaan_stok']
        ]);

        header("Location: produk.php?success=1");
        exit;
    }
}

/* ================= SEARCH PRODUK ================= */
$keyword = '';

if (isset($_GET['keyword']) && trim($_GET['keyword']) !== '') {

    $keyword = trim($_GET['keyword']);

    $stmtProduk = $pdo->prepare("
        SELECT 
            p.*, 
            k.nama AS nama_kategori
        FROM produk p
        LEFT JOIN kategori k ON p.kategori_id = k.id
        WHERE 
            p.nama LIKE :kw1
            OR k.nama LIKE :kw2
        ORDER BY p.id DESC
    ");

    $stmtProduk->bindValue(':kw1', '%' . $keyword . '%', PDO::PARAM_STR);
    $stmtProduk->bindValue(':kw2', '%' . $keyword . '%', PDO::PARAM_STR);
    $stmtProduk->execute();

} else {

    $stmtProduk = $pdo->query("
        SELECT 
            p.*, 
            k.nama AS nama_kategori
        FROM produk p
        LEFT JOIN kategori k ON p.kategori_id = k.id
        ORDER BY p.id DESC
    ");
}

$produk = $stmtProduk->fetchAll(PDO::FETCH_ASSOC);



/* ================= KATEGORI ================= */
$stmtKategori = $pdo->query("SELECT * FROM kategori");
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Produk</title>

    <link rel="stylesheet" href="../bootstrap5/css/bootstrap.min.css">
    <link rel="stylesheet" href="../fontawesome/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css">
</head>

<body>

    <?php require "navbar.php"; ?>

    <div class="container mt-5">
        <div class="row">

            <!-- ================= TAMBAH PRODUK ================= -->
            <div class="col-12 col-lg-7 mb-5">
                <div class="card-custom p-4">

                    <h3 class="mb-4">Tambah Produk</h3>

                    <form method="post" enctype="multipart/form-data" id="produkForm">

                        <div class="mb-3">
                            <label>Nama</label>
                            <input type="text" name="nama" class="form-control" autocomplete="off" required>
                        </div>

                        <div class="mb-3">
                            <label>Kategori</label>
                            <select name="kategori" class="form-control" required>
                                <option value="">Pilih satu</option>
                                <?php while ($k = $stmtKategori->fetch(PDO::FETCH_ASSOC)) { ?>
                                    <option value="<?= $k['id']; ?>">
                                        <?= htmlspecialchars($k['nama']); ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label>Harga</label>
                            <input type="number" name="harga" class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label>Foto Produk</label>
                            <input type="file" name="foto" id="fotoInput" class="form-control"
                                accept=".jpg,.jpeg,.png,.webp">
                            <small class="text-muted">JPG, PNG, WEBP • Maks 2MB</small>
                        </div>

                        <div class="mb-3">
                            <label>Detail</label>
                            <textarea name="detail" class="form-control"></textarea>
                        </div>

                        <div class="mb-4">
                            <label>Ketersediaan</label>
                            <select name="ketersediaan_stok" class="form-control">
                                <option value="tersedia">Tersedia</option>
                                <option value="habis">Habis</option>
                            </select>
                        </div>

                        <button type="submit" name="simpan_produk" class="btn btn-simpan">
                            Simpan
                        </button>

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
                            Produk berhasil disimpan.
                        </div>
                    <?php endif; ?>

                </div>
            </div>

            <!-- ================= LIST PRODUK ================= -->
            <div class="col-12">
                <div class="card-custom p-4">

                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
                        <h3 class="mb-3 mb-md-0">List Produk</h3>

                        <form method="get" class="d-flex col-12 col-md-6 col-lg-4">
                            <input type="text" name="keyword" class="form-control me-2" placeholder="Cari produk..."
                                value="<?= htmlspecialchars($keyword); ?>">

                            <button type="submit" class="btn btn-secondary">
                                <i class="fas fa-search"></i>
                            </button>
                        </form>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-sm align-middle">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nama</th>
                                    <th class="d-none d-md-table-cell">Kategori</th>
                                    <th class="d-none d-md-table-cell">Harga</th>
                                    <th>Stok</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>

                                <?php if (count($produk) === 0) { ?>
                                    <tr>
                                        <td colspan="6" class="text-center">Data produk tidak ditemukan</td>
                                    </tr>
                                <?php } else {
                                    $no = 1;
                                    foreach ($produk as $p) { ?>
                                        <tr>
                                            <td><?= $no++; ?></td>
                                            <td><?= htmlspecialchars($p['nama']); ?></td>
                                            <td class="d-none d-md-table-cell"><?= htmlspecialchars($p['nama_kategori']); ?>
                                            </td>
                                            <td class="d-none d-md-table-cell"><?= $p['harga']; ?></td>
                                            <td><?= ucfirst($p['ketersediaan_stok']); ?></td>
                                            <td class="text-center">
                                                <a href="produk-detail.php?p=<?= $p['id']; ?>" class="btn btn-action btn-sm">
                                                    <i class="fas fa-search"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php }
                                } ?>

                            </tbody>
                        </table>
                    </div>

                </div>
            </div>

        </div>
    </div>

    <?php require "footer.php"; ?>

    <script src="../bootstrap5/js/bootstrap.bundle.min.js"></script>
    <script src="../fontawesome/js/all.min.js"></script>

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