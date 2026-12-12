<?php
include "config/koneksi.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: riwayat.php");
    exit;
}

$kode = strtoupper(trim($_POST['kode_peminjaman'] ?? ''));
$kontak = trim($_POST['kontak'] ?? '');
$idDetail = filter_input(INPUT_POST, 'id_detail', FILTER_VALIDATE_INT);

if ($kode === '' || $kontak === '' || !$idDetail) {
    die("Data konfirmasi tidak lengkap.");
}

mysqli_begin_transaction($conn);

try {

    // Pastikan transaksi cocok dengan kode dan kontak pengunjung.
    $stmt = mysqli_prepare(
        $conn,
        "SELECT id_pinjam
         FROM peminjaman
         WHERE kode_peminjaman = ?
         AND kontak = ?
         AND status = 'disetujui'
         FOR UPDATE"
    );

    mysqli_stmt_bind_param($stmt, "ss", $kode, $kontak);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $pinjam = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if (!$pinjam) {
        throw new Exception("Data peminjaman tidak ditemukan.");
    }

    // Pastikan detail buku termasuk dalam transaksi tersebut.
    $stmt = mysqli_prepare(
        $conn,
        "SELECT status_detail
         FROM detail_peminjaman
         WHERE id_detail = ?
         AND id_pinjam = ?
         FOR UPDATE"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "ii",
        $idDetail,
        $pinjam['id_pinjam']
    );

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $detail = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if (!$detail || $detail['status_detail'] !== 'dipinjam') {
        throw new Exception(
            "Buku tidak ditemukan atau sudah dikonfirmasi sebelumnya."
        );
    }

    // Kirim permintaan konfirmasi pengembalian.
    $stmt = mysqli_prepare(
        $conn,
        "UPDATE detail_peminjaman
         SET status_detail = 'menunggu_verifikasi'
         WHERE id_detail = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $idDetail);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    mysqli_commit($conn);

    header(
        "Location: riwayat.php?status=konfirmasi"
    );
    exit;

} catch (Throwable $e) {

    mysqli_rollback($conn);

    die("Konfirmasi gagal: " . htmlspecialchars($e->getMessage()));
}