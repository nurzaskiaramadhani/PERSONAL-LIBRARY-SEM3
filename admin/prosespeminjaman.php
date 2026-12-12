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

$idPinjam = filter_input(INPUT_POST, 'id_pinjam', FILTER_VALIDATE_INT);
$aksi = $_POST['aksi'] ?? '';

if (!$idPinjam || !in_array($aksi, ['setujui', 'tolak'], true)) {
    header("Location: peminjaman.php");
    exit;
}

mysqli_begin_transaction($conn);

try {
    // Periksa pengajuan dan kunci datanya selama proses berlangsung.
    $stmt = mysqli_prepare(
        $conn,
        "SELECT status FROM peminjaman
         WHERE id_pinjam = ? FOR UPDATE"
    );
    mysqli_stmt_bind_param($stmt, "i", $idPinjam);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $pinjam = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if (!$pinjam || $pinjam['status'] !== 'menunggu') {
        throw new Exception("Pengajuan tidak ditemukan atau sudah diproses.");
    }

    if ($aksi === 'tolak') {
        $stmt = mysqli_prepare(
            $conn,
            "UPDATE peminjaman
             SET status = 'ditolak', id_admin = ?
             WHERE id_pinjam = ?"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "ii",
            $_SESSION['id_admin'],
            $idPinjam
        );
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

    } else {
        // Ambil daftar buku dalam pengajuan.
        $stmt = mysqli_prepare(
            $conn,
            "SELECT id_buku, jumlah
             FROM detail_peminjaman
             WHERE id_pinjam = ?
             FOR UPDATE"
        );
        mysqli_stmt_bind_param($stmt, "i", $idPinjam);
        mysqli_stmt_execute($stmt);

        $resultDetail = mysqli_stmt_get_result($stmt);
        $daftarBuku = [];

        while ($detail = mysqli_fetch_assoc($resultDetail)) {
            $daftarBuku[] = $detail;
        }
        mysqli_stmt_close($stmt);

        if (count($daftarBuku) === 0) {
            throw new Exception("Pengajuan tidak memiliki detail buku.");
        }

        // Periksa dan kurangi stok setiap buku.
        $stmtStok = mysqli_prepare(
            $conn,
            "UPDATE buku
             SET stok_tersedia = stok_tersedia - ?
             WHERE id_buku = ? AND stok_tersedia >= ?"
        );

        foreach ($daftarBuku as $buku) {
            $jumlah = (int) $buku['jumlah'];
            $idBuku = (int) $buku['id_buku'];

            mysqli_stmt_bind_param(
                $stmtStok,
                "iii",
                $jumlah,
                $idBuku,
                $jumlah
            );
            mysqli_stmt_execute($stmtStok);

            if (mysqli_stmt_affected_rows($stmtStok) !== 1) {
                throw new Exception(
                    "Stok salah satu buku tidak mencukupi."
                );
            }
        }

        mysqli_stmt_close($stmtStok);

        // Ubah status detail menjadi dipinjam.
        $stmt = mysqli_prepare(
            $conn,
            "UPDATE detail_peminjaman
             SET status_detail = 'dipinjam'
             WHERE id_pinjam = ?"
        );
        mysqli_stmt_bind_param($stmt, "i", $idPinjam);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        // Simpan tanggal peminjaman dan admin yang menyetujui.
        $stmt = mysqli_prepare(
            $conn,
            "UPDATE peminjaman
             SET status = 'disetujui',
                 tanggal_pinjam = CURDATE(),
                 id_admin = ?
             WHERE id_pinjam = ?"
        );
        mysqli_stmt_bind_param(
            $stmt,
            "ii",
            $_SESSION['id_admin'],
            $idPinjam
        );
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