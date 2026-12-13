<?php
session_start();

if (!isset($_SESSION['id_admin'])) {
    header("Location: login.php");
    exit;
}

include "../config/koneksi.php";

$error = "";

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    die("ID buku tidak valid!");
}

$stmt = mysqli_prepare($conn, "SELECT * FROM buku WHERE id_buku = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$buku = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$buku) {
    die("Buku tidak ditemukan!");
}

if (isset($_POST['simpan'])) {

    $judul = trim($_POST['judul']);
    $penulis = trim($_POST['penulis']);
    $penerbit = trim($_POST['penerbit']);
    $tahun = $_POST['tahun_terbit'] !== '' ? $_POST['tahun_terbit'] : null;
    $genre = trim($_POST['genre']);
    $sinopsis = trim($_POST['sinopsis']);
    $total_stok = filter_var($_POST['total_stok'], FILTER_VALIDATE_INT);
    $is_rekomendasi = isset($_POST['is_rekomendasi']) ? 1 : 0;

    if ($judul === "" || $penulis === "" || $total_stok === false || $total_stok < 0) {
        $error = "Judul, penulis, dan stok harus diisi dengan benar!";
    } else {

        // Menghitung jumlah buku yang masih dipinjam
        $stmt = mysqli_prepare($conn,
            "SELECT COALESCE(SUM(jumlah), 0) AS sedang_dipinjam
             FROM detail_peminjaman
             WHERE id_buku = ? AND status_detail IN ('dipinjam', 'menunggu_verifikasi')"
        );

        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $dataPinjam = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        $sedangDipinjam = (int) $dataPinjam['sedang_dipinjam'];

        // Memeriksa jumlah buku yang sudah direkomendasikan
        if ($is_rekomendasi == 1) {

            $stmtRekomendasi = mysqli_prepare(
                $conn,
                "SELECT COUNT(*) AS total_rekomendasi
                 FROM buku
                 WHERE is_rekomendasi = 1
                 AND id_buku != ?"
            );

            mysqli_stmt_bind_param($stmtRekomendasi, "i", $id);
            mysqli_stmt_execute($stmtRekomendasi);

            $dataRekomendasi = mysqli_fetch_assoc(
                mysqli_stmt_get_result($stmtRekomendasi)
            );

            mysqli_stmt_close($stmtRekomendasi);

            if ($dataRekomendasi['total_rekomendasi'] >= 4) {
                $error = "Maksimal hanya boleh ada 4 buku rekomendasi!";
            }
        }

        if ($error === "" && $total_stok < $sedangDipinjam) {
            $error = "Total stok tidak boleh lebih kecil dari jumlah buku yang sedang dipinjam!";
        } elseif ($error === "") {

            $coverLama = $buku['cover'];
            $coverBaru = $coverLama;
            $fileBaru = false;

            // Memeriksa apakah admin mengunggah cover baru
            if (isset($_FILES['cover']) && $_FILES['cover']['error'] !== UPLOAD_ERR_NO_FILE) {

                if ($_FILES['cover']['error'] !== UPLOAD_ERR_OK) {
                    $error = "Upload cover gagal!";
                } else {
                    $namaFile = $_FILES['cover']['name'];
                    $tmpFile = $_FILES['cover']['tmp_name'];
                    $ukuranFile = $_FILES['cover']['size'];

                    $ekstensi = strtolower(pathinfo($namaFile, PATHINFO_EXTENSION));
                    $ekstensiValid = ['jpg', 'jpeg', 'png', 'webp'];

                    if (!in_array($ekstensi, $ekstensiValid, true)) {
                        $error = "Format cover harus JPG, JPEG, PNG, atau WEBP!";
                    } elseif ($ukuranFile > 2 * 1024 * 1024) {
                        $error = "Ukuran cover maksimal 2 MB!";
                    } else {
                        $folderUpload = "../uploads/";

                        if (!is_dir($folderUpload)) {
                            mkdir($folderUpload, 0755, true);
                        }

                        $namaBaru = bin2hex(random_bytes(16)) . "." . $ekstensi;

                        if (move_uploaded_file($tmpFile, $folderUpload . $namaBaru)) {
                            $coverBaru = $namaBaru;
                            $fileBaru = true;
                        } else {
                            $error = "Gagal menyimpan cover baru!";
                        }
                    }
                }
            }

            if ($error === "") {

                // Stok tersedia = total stok - jumlah yang sedang dipinjam
                $stokTersedia = $total_stok - $sedangDipinjam;

                $query = "UPDATE buku SET
                    judul = ?,
                    penulis = ?,
                    penerbit = ?,
                    tahun_terbit = ?,
                    genre = ?,
                    sinopsis = ?,
                    cover = ?,
                    total_stok = ?,
                    stok_tersedia = ?,
                    is_rekomendasi = ?
                    WHERE id_buku = ?";

                $stmt = mysqli_prepare($conn, $query);

                if ($stmt) {
                    mysqli_stmt_bind_param(
                        $stmt,
                        "sssssssiiii",
                        $judul,
                        $penulis,
                        $penerbit,
                        $tahun,
                        $genre,
                        $sinopsis,
                        $coverBaru,
                        $total_stok,
                        $stokTersedia,
                        $is_rekomendasi,
                        $id
                    );

                    if (mysqli_stmt_execute($stmt)) {
                        mysqli_stmt_close($stmt);

                        // Hapus cover lama setelah data berhasil diperbarui
                        if ($fileBaru && !empty($coverLama)) {
                            $pathLama = "../uploads/" . basename($coverLama);

                            if (is_file($pathLama)) {
                                unlink($pathLama);
                            }
                        }

                        header("Location: buku.php");
                        exit;

                    } else {
                        $error = "Gagal memperbarui buku: " . mysqli_stmt_error($stmt);
                        mysqli_stmt_close($stmt);
                    }
                } else {
                    $error = "Query gagal disiapkan: " . mysqli_error($conn);
                }

                // Jika update gagal, hapus file cover baru
                if ($error !== "" && $fileBaru) {
                    if (is_file("../uploads/" . $coverBaru)) {
                        unlink("../uploads/" . $coverBaru);
                    }
                }
            }
        }
    }
}

$judulTampil = $_POST['judul'] ?? $buku['judul'];
$penulisTampil = $_POST['penulis'] ?? $buku['penulis'];
$penerbitTampil = $_POST['penerbit'] ?? $buku['penerbit'];
$tahunTampil = $_POST['tahun_terbit'] ?? $buku['tahun_terbit'];
$genreTampil = $_POST['genre'] ?? $buku['genre'];
$sinopsisTampil = $_POST['sinopsis'] ?? $buku['sinopsis'];
$stokTampil = $_POST['total_stok'] ?? $buku['total_stok'];

$currentPage = 'buku';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Buku</title>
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
            <li><a href="buku.php" class="<?php echo ($currentPage == 'buku') ? 'active' : ''; ?>">Kelola Buku</a></li>
            <li><a href="peminjaman.php">Peminjaman</a></li>
            <li><a href="../index.php">Beranda</a></li>
            <li><a href="logout.php">Logout</a></li>
        </ul>
    </nav>

    
    <main class="form-buku">

        <div class="form-buku-header">
            <p class="buku-label">LIBRARY COLLECTION</p>
            <h1>Edit Buku</h1>
            <p>Perbarui informasi buku yang tersimpan di koleksi perpustakaan.</p>
        </div>

        <?php if ($error !== ""): ?>
            <p class="pesan-error">
                <?= htmlspecialchars($error); ?>
            </p>
        <?php endif; ?>

        <div class="form-buku-container">
            <form action="" method="POST" enctype="multipart/form-data">

            <!-- INFORMASI BUKU -->
                <div class="form-section">
                    <h2>Informasi Buku</h2>
                    <p>Perbarui informasi dasar mengenai buku.</p>

                    <div class="form-grid">

                        <div class="form-group full-width">
                            <label for="judul">Judul Buku</label>
                            <input type="text" id="judul" name="judul" value="<?= htmlspecialchars($judulTampil ?? ''); ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="penulis">Penulis</label>
                            <input type="text" id="penulis" name="penulis" value="<?= htmlspecialchars($penulisTampil ?? ''); ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="penerbit">Penerbit</label>
                            <input type="text" id="penerbit" name="penerbit" value="<?= htmlspecialchars($penerbitTampil ?? ''); ?>">
                        </div>

                        <div class="form-group">
                            <label for="tahun_terbit">Tahun Terbit</label>
                            <input type="number" id="tahun_terbit" name="tahun_terbit" min="1901" max="2155" value="<?= htmlspecialchars($tahunTampil ?? ''); ?>">
                        </div>

                        <div class="form-group">
                            <label for="genre">Genre</label>
                            <input type="text" id="genre" name="genre" value="<?= htmlspecialchars($genreTampil ?? ''); ?>">
                        </div>

                        <div class="form-group full-width">
                            <label for="sinopsis">Sinopsis</label>
                            <textarea id="sinopsis" name="sinopsis" rows="5"><?= htmlspecialchars($sinopsisTampil ?? ''); ?></textarea>
                        </div>

                    </div>
                </div>

            <!-- COVER DAN PERSEDIAAN -->
                <div class="form-section">
                    <h2>Cover dan Persediaan</h2>
                    <p>Perbarui sampul buku dan jumlah persediaan.</p>

                    <div class="form-grid">

                        <div class="form-group full-width">
                            <label>Cover Saat Ini</label>

                            <div class="cover-preview-container">
                                <?php if (!empty($buku['cover'])): ?>
                                    <img src="../uploads/<?= htmlspecialchars($buku['cover']); ?>" alt="Cover <?= htmlspecialchars($buku['judul']); ?>" class="cover-preview">
                                <?php else: ?>
                                    <p class="tanpa-cover-edit">
                                        Belum ada cover buku.
                                    </p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="form-group full-width">
                            <label for="cover">Ganti Cover (Opsional)</label>
                            <input type="file" id="cover" name="cover" accept=".jpg,.jpeg,.png,.webp">
                            <small>
                                Kosongkan jika tidak ingin mengganti cover.
                                Format JPG, JPEG, PNG, atau WEBP. Maksimal 2 MB.
                            </small>
                        </div>

                        <div class="form-group">
                            <label for="total_stok">Total Stok</label>
                            <input type="number" id="total_stok" name="total_stok" min="0" value="<?= htmlspecialchars((string)$stokTampil); ?>" required>
                            <small>
                                Jumlah seluruh buku yang dimiliki.
                            </small>
                        </div>

                    </div>
                </div>

            <!-- REKOMENDASI -->
                <div class="form-section">
                    <h2>Rekomendasi Buku</h2>
                    <p>
                        Pilih buku jika ingin menampilkannya di bagian 'Rekomendasi Buku Bulan Ini' pada halaman utama.
                    </p>

                    <label class="rekomendasi-option">
                        <input type="checkbox" name="is_rekomendasi" value="1"<?= (isset($_POST['simpan']) ? isset($_POST['is_rekomendasi']) : (int)$buku['is_rekomendasi'] === 1) ? 'checked' : ''; ?>>

                        <span>
                            Tampilkan sebagai Rekomendasi Buku Bulan Ini
                        </span>
                    </label>

                    <small class="rekomendasi-note">
                        Maksimal 4 buku dapat ditampilkan sebagai rekomendasi.
                    </small>
                </div>

            <!-- TOMBOL AKSI -->
                <div class="form-actions">
                    <a href="buku.php" class="btn-batal">
                        Batal
                    </a>

                    <button type="submit" name="simpan" class="btn-simpan">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </main>
</body>
</html>