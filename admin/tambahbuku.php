
<?php
session_start();

if (!isset($_SESSION['id_admin'])) {
    header("Location: login.php");
    exit;
}

include "../config/koneksi.php";

$error = "";

if (isset($_POST['tambah'])) {

    $judul = trim($_POST['judul']);
    $penulis = trim($_POST['penulis']);
    $penerbit = trim($_POST['penerbit']);
    $tahun = $_POST['tahun_terbit'];
    $genre = trim($_POST['genre']);
    $sinopsis = trim($_POST['sinopsis']);
    $total_stok = (int) $_POST['total_stok'];

    // Validasi stok
    if ($total_stok < 0) {
        $error = "Stok tidak boleh negatif!";
    } else {

        // Upload cover
        $cover = "";

        if (isset($_FILES['cover']) && $_FILES['cover']['error'] !== UPLOAD_ERR_NO_FILE) {

            if ($_FILES['cover']['error'] !== UPLOAD_ERR_OK) {
                $error = "Upload cover gagal!";
            } else {
                $namaFile = $_FILES['cover']['name'];
                $tmpFile = $_FILES['cover']['tmp_name'];
                $ukuranFile = $_FILES['cover']['size'];

                $ekstensi = strtolower(pathinfo($namaFile, PATHINFO_EXTENSION));
                $ekstensiValid = ['jpg', 'jpeg', 'png', 'webp'];

                if (!in_array($ekstensi, $ekstensiValid)) {
                    $error = "Format cover harus JPG, JPEG, PNG, atau WEBP!";
                } elseif ($ukuranFile > 2 * 1024 * 1024) {
                    $error = "Ukuran cover maksimal 2 MB!";
                } else {

                    $folderUpload = "../uploads/";

                    if (!is_dir($folderUpload)) {
                        mkdir($folderUpload, 0755, true);
                    }

                    // Nama file unik agar tidak tertimpa
                    $namaBaru = bin2hex(random_bytes(16)) . "." . $ekstensi;

                    if (move_uploaded_file($tmpFile, $folderUpload . $namaBaru)) {
                        $cover = $namaBaru;
                    } else {
                        $error = "Gagal menyimpan file cover!";
                    }
                }
            }
        }

        // Simpan data buku
        if ($error === "") {

            $query = "INSERT INTO buku
                (judul, penulis, penerbit, tahun_terbit, genre,
                sinopsis, cover, total_stok, stok_tersedia)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmt = mysqli_prepare($conn, $query);

            if (!$stmt) {
                $error = "Query gagal: " . mysqli_error($conn);
            } else {

                mysqli_stmt_bind_param(
                    $stmt,
                    "sssssssii",
                    $judul,
                    $penulis,
                    $penerbit,
                    $tahun,
                    $genre,
                    $sinopsis,
                    $cover,
                    $total_stok,
                    $total_stok
                );

                if (mysqli_stmt_execute($stmt)) {
                    mysqli_stmt_close($stmt);
                    header("Location: buku.php");
                    exit;
                } else {
                    $error = "Gagal menambahkan buku: " . mysqli_stmt_error($stmt);
                }

                mysqli_stmt_close($stmt);
            }

            // Hapus file jika penyimpanan database gagal
            if ($error !== "" && $cover !== "") {
                if (file_exists("../uploads/" . $cover)) {
                    unlink("../uploads/" . $cover);
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Buku</title>
    <link rel="stylesheet" href="../assets/admin.css">
</head>
<body>

    <nav class="navbar-admin">
        <div class="logo-admin">
            <h2>
                <span>ADMIN</span>
                <span>LIBRARY</span>
            </h2>
        </div>

        <ul>
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="buku.php">Kelola Buku</a></li>
            <li><a href="peminjaman.php">Peminjaman</a></li>
            <li><a href="../index.php">Beranda</a></li>
            <li><a href="logout.php">Logout</a></li>
        </ul>
    </nav>

    <main class="form-buku">

        <div class="form-buku-header">
            <p class="buku-label">LIBRARY COLLECTION</p>
            <h1>Tambah Buku</h1>
            <p>Masukkan informasi buku baru ke dalam koleksi perpustakaan.</p>
        </div>

        <?php if ($error !== ""): ?>
            <p class="pesan-error">
                <?= htmlspecialchars($error); ?>
            </p>
        <?php endif; ?>

        <div class="form-buku-container">

            <form action="" method="POST" enctype="multipart/form-data">

                <div class="form-section">
                    <h2>Informasi Buku</h2>
                    <p>Lengkapi informasi dasar mengenai buku.</p>

                    <div class="form-grid">

                        <div class="form-group full-width">
                            <label for="judul">Judul Buku</label>
                            <input type="text" id="judul" name="judul" placeholder="Masukkan judul buku" value="<?= htmlspecialchars($_POST['judul'] ?? ''); ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="penulis">Penulis</label>
                            <input type="text" id="penulis" name="penulis" placeholder="Nama penulis" value="<?= htmlspecialchars($_POST['penulis'] ?? ''); ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="penerbit">Penerbit</label>
                            <input type="text" id="penerbit" name="penerbit" placeholder="Nama penerbit" value="<?= htmlspecialchars($_POST['penerbit'] ?? ''); ?>">
                        </div>

                        <div class="form-group">
                            <label for="tahun_terbit">Tahun Terbit</label>
                            <input type="number" id="tahun_terbit" name="tahun_terbit" min="1901" max="2155" placeholder="Contoh: 2024" value="<?= htmlspecialchars($_POST['tahun_terbit'] ?? ''); ?>">
                        </div>

                        <div class="form-group">
                            <label for="genre">Genre</label>
                            <input type="text" id="genre" name="genre" placeholder="Contoh: Fiction, Romance" value="<?= htmlspecialchars($_POST['genre'] ?? ''); ?>">
                        </div>

                        <div class="form-group full-width">
                            <label for="sinopsis">Sinopsis</label>
                            <textarea id="sinopsis" name="sinopsis" rows="5" placeholder="Tuliskan sinopsis buku..."><?= htmlspecialchars($_POST['sinopsis'] ?? ''); ?></textarea>
                        </div>

                    </div>
                </div>

                <div class="form-section">
                    <h2>Cover dan Persediaan</h2>
                    <p>Tambahkan sampul buku dan jumlah persediaan.</p>

                    <div class="form-grid">

                        <div class="form-group full-width">
                            <label for="cover">Cover Buku</label>
                            <input type="file" id="cover" name="cover" accept=".jpg,.jpeg,.png,.webp">
                            <small>Format JPG, JPEG, PNG, atau WEBP. Maksimal 2 MB.</small>
                        </div>

                        <div class="form-group">
                            <label for="total_stok">Total Stok</label>
                            <input type="number" id="total_stok" name="total_stok" min="0" value="<?= htmlspecialchars($_POST['total_stok'] ?? '0'); ?>" required>
                            <small>Jumlah seluruh buku yang dimiliki.</small>
                        </div>
                    </div>
                </div>

                <div class="form-actions">
                    <a href="buku.php" class="btn-batal">Batal</a>

                    <button type="submit" name="tambah" class="btn-simpan">
                        Simpan Buku
                    </button>
                </div>
            </form>
        </div>
    </main>
</body>
</html>