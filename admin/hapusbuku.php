<?php
session_start();

if (!isset($_SESSION['id_admin'])) {
    header("Location: login.php");
    exit;
}

include "../config/koneksi.php";

// Memastikan permintaan menggunakan POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: buku.php");
    exit;
}

$id = filter_input(INPUT_POST, 'id_buku', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    die("ID buku tidak valid!");
}

// Mengambil data buku
$stmt = mysqli_prepare($conn,
    "SELECT cover FROM buku WHERE id_buku = ?"
);

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$buku = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$buku) {
    die("Buku tidak ditemukan!");
}

// Memeriksa apakah buku pernah masuk transaksi
$stmt = mysqli_prepare($conn,
    "SELECT COUNT(*) AS jumlah_transaksi
     FROM detail_peminjaman
     WHERE id_buku = ?"
);

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if ($data['jumlah_transaksi'] > 0) {
    die("Buku tidak dapat dihapus karena sudah memiliki riwayat peminjaman.");
}

// Menghapus data buku
$stmt = mysqli_prepare($conn,
    "DELETE FROM buku WHERE id_buku = ?"
);

mysqli_stmt_bind_param($stmt, "i", $id);

if (mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);

    // Menghapus file cover jika tersedia
    if (!empty($buku['cover'])) {
        $pathCover = "../uploads/" . basename($buku['cover']);

        if (is_file($pathCover)) {
            unlink($pathCover);
        }
    }

    header("Location: buku.php");
    exit;

} else {
    $error = mysqli_stmt_error($stmt);
    mysqli_stmt_close($stmt);
    die("Gagal menghapus buku: " . htmlspecialchars($error));
}
?>
