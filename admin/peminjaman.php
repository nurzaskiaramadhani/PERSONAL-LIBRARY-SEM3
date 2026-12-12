<?php
session_start();

if (!isset($_SESSION['id_admin'])) {
    header("Location: login.php");
    exit;
}

include "../config/koneksi.php";

$query = mysqli_query($conn, "
    SELECT * FROM peminjaman
    ORDER BY tanggal_pengajuan DESC
");

if (!$query) {
    die("Query gagal: " . mysqli_error($conn));
}

$currentPage = 'peminjaman';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Peminjaman</title>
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
            <li><a href="peminjaman.php" class="<?php echo ($currentPage == 'peminjaman') ? 'active' : ''; ?>">Peminjaman</a></li>
            <li><a href="../index.php">Beranda</a></li>
            <li><a href="logout.php">Logout</a></li>
        </ul>
    </nav>

    <main class="halaman-peminjaman">
        <div class="peminjaman-header">
            <div>
                <p class="peminjaman-label">MANAJEMEN PERPUSTAKAAN</p>
                <h1>Kelola Peminjaman</h1>
                <p class="peminjaman-deskripsi">Kelola dan pantau seluruh pengajuan peminjaman buku dari pengunjung.</p>
            </div>
        </div>

        <?php if (mysqli_num_rows($query) > 0): ?>

            <div class="daftar-peminjaman">
                <?php while ($pinjam = mysqli_fetch_assoc($query)): ?>
                    <section class="kartu-peminjaman">
                        <div class="kartu-peminjaman-header">
                            <h2>
                                Pengajuan #<?= (int) $pinjam['id_pinjam']; ?>
                            </h2>

                            <span class="status-peminjaman status-<?= htmlspecialchars($pinjam['status']); ?>">
                                <?= htmlspecialchars(ucfirst($pinjam['status'])); ?>
                            </span>
                        </div>

                        <div class="info-peminjaman">
                            <div>
                                <span>Nama Peminjam</span>
                                <p><?= htmlspecialchars($pinjam['nama_peminjam']); ?></p>
                            </div>

                            <div>
                                <span>Kontak</span>
                                <p><?= htmlspecialchars($pinjam['kontak']); ?></p>
                            </div>

                            <div>
                                <span>Tanggal Pengajuan</span>
                                <p><?= htmlspecialchars($pinjam['tanggal_pengajuan']); ?></p>
                            </div>
                        </div>

                        <div class="detail-buku-peminjaman">
                            <h3>Buku yang Diajukan</h3>

                            <?php
                            $idPinjam = (int) $pinjam['id_pinjam'];

                            $queryDetail = mysqli_query($conn, "
                                SELECT
                                    detail_peminjaman.id_detail,
                                    detail_peminjaman.jumlah,
                                    detail_peminjaman.status_detail,
                                    detail_peminjaman.tanggal_kembali,
                                    buku.judul,
                                    buku.penulis
                                FROM detail_peminjaman
                                JOIN buku
                                    ON detail_peminjaman.id_buku = buku.id_buku
                                WHERE detail_peminjaman.id_pinjam = $idPinjam
                            ");
                            ?>

                            <?php if ($queryDetail && mysqli_num_rows($queryDetail) > 0): ?>
                                <div class="daftar-detail-admin">

                                    <?php while ($detail = mysqli_fetch_assoc($queryDetail)): ?>

                                        <div class="item-detail-admin">

                                            <div>
                                                <h4>
                                                    <?= htmlspecialchars($detail['judul']); ?>
                                                </h4>

                                                <p>
                                                    Penulis:
                                                    <?= htmlspecialchars($detail['penulis']); ?>
                                                </p>

                                                <p>
                                                    Jumlah:
                                                    <?= (int) $detail['jumlah']; ?> eksemplar
                                                </p>

                                                <p>
                                                    Status:
                                                    <?= htmlspecialchars(ucfirst(str_replace('_', ' ', $detail['status_detail']))); ?>
                                                </p>

                                                <p>
                                                    Tanggal Kembali:
                                                    <?= $detail['tanggal_kembali']? htmlspecialchars($detail['tanggal_kembali']): '-'; ?>
                                                </p>
                                            </div>

                                            <?php if ($detail['status_detail'] === 'menunggu_verifikasi'): ?>

                                                <form action="proses_verifikasi_pengembalian.php" method="POST" onsubmit="return confirm('Pastikan buku sudah diterima. Konfirmasi pengembalian ini?');">

                                                    <input type="hidden" name="id_detail" value="<?= (int) $detail['id_detail']; ?>">

                                                    <button type="submit" class="btn-setujui">
                                                        Konfirmasi Pengembalian
                                                    </button>
                                                </form>

                                            <?php endif; ?>
                                        </div>
                                    <?php endwhile; ?>
                                </div>
                            <?php else: ?>
                                <p>Belum ada detail buku.</p>
                            <?php endif; ?> 
                        </div>

                        <?php if ($pinjam['status'] === 'menunggu'): ?>
                            <div class="aksi-peminjaman">
                                <form action="prosespeminjaman.php" method="POST">
                                    <input type="hidden"  name="id_pinjam" value="<?= (int) $pinjam['id_pinjam']; ?>">

                                    <button type="submit" name="aksi" value="setujui" class="btn-setujui">
                                        Setujui Pengajuan
                                    </button>

                                    <button type="submit" name="aksi" value="tolak" class="btn-tolak" onclick="return confirm('Yakin ingin menolak pengajuan ini?');">
                                        Tolak
                                    </button>
                                </form>
                            </div>
                        <?php endif; ?>

                    </section>

                <?php endwhile; ?>
            </div>

        <?php else: ?>
            <div class="peminjaman-kosong">
                <span>📚</span>
                <h2>Belum Ada Pengajuan</h2>
                <p>Pengajuan peminjaman dari pengunjung akan muncul di sini.</p>
            </div>
        <?php endif; ?>

    </main>
</body>
</html>