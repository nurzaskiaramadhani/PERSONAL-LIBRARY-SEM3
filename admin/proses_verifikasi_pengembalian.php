<?php
session_start();

if (!isset($_SESSION['id_admin'])) {
    header("Location: login.php");
    exit;
}

include "../config/koneksi.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: peminjaman.php");
    exit;
}

$idDetail = filter_input(INPUT_POST, 'id_detail', FILTER_VALIDATE_INT);

if (!$idDetail) {
    die("ID detail peminjaman tidak valid.");
}

mysqli_begin_transaction($conn);

try {

    // Ambil detail buku dan kunci datanya.
    $stmt = mysqli_prepare(
        $conn,
        "SELECT id_pinjam, id_buku, jumlah, status_detail
         FROM detail_peminjaman
         WHERE id_detail = ?
         FOR UPDATE"
    );

    mysqli_stmt_bind_param($stmt, "i", $idDetail);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $detail = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if (!$detail || $detail['status_detail'] !== 'menunggu_verifikasi') {
        throw new Exception(
            "Data tidak ditemukan atau pengembalian sudah diproses."
        );
    }

    $idPinjam = (int) $detail['id_pinjam'];
    $idBuku = (int) $detail['id_buku'];
    $jumlah = (int) $detail['jumlah'];

    // Ubah status buku dan catat tanggal pengembalian.
    $stmt = mysqli_prepare(
        $conn,
        "UPDATE detail_peminjaman
         SET status_detail = 'dikembalikan',
             tanggal_kembali = CURDATE()
         WHERE id_detail = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $idDetail);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    // Tambahkan kembali stok buku.
    $stmt = mysqli_prepare(
        $conn,
        "UPDATE buku
         SET stok_tersedia = stok_tersedia + ?
         WHERE id_buku = ?"
    );

    mysqli_stmt_bind_param($stmt, "ii", $jumlah, $idBuku);
    mysqli_stmt_execute($stmt);

    if (mysqli_stmt_affected_rows($stmt) !== 1) {
        throw new Exception("Gagal memperbarui stok buku.");
    }

    mysqli_stmt_close($stmt);

    // Periksa apakah semua buku dalam transaksi sudah dikembalikan.
    $stmt = mysqli_prepare(
        $conn,
        "SELECT COUNT(*) AS belum_kembali
         FROM detail_peminjaman
         WHERE id_pinjam = ?
         AND status_detail <> 'dikembalikan'"
    );

    mysqli_stmt_bind_param($stmt, "i", $idPinjam);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $sisa = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    // Jika semuanya sudah dikembalikan, selesaikan transaksi.
    if ((int) $sisa['belum_kembali'] === 0) {

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE peminjaman
             SET status = 'selesai'
             WHERE id_pinjam = ?"
        );

        mysqli_stmt_bind_param($stmt, "i", $idPinjam);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }

    mysqli_commit($conn);

    header("Location: peminjaman.php");
    exit;

} catch (Throwable $e) {

    mysqli_rollback($conn);

    die("Proses gagal: " . htmlspecialchars($e->getMessage()));
}
