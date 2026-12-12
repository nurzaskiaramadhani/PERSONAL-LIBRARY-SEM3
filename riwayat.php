<?php
include "config/koneksi.php";
include "include/meta.php";
include "include/header.php";

$currentPage = 'riwayat';

$riwayat = null;
$daftarBuku = [];
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $kode = strtoupper(trim($_POST['kode_peminjaman'] ?? ''));
    $kontak = trim($_POST['kontak'] ?? '');

    if ($kode === "" || $kontak === "") {
        $error = "Kode peminjaman dan nomor kontak wajib diisi.";
    } else {

        // Cari data peminjaman berdasarkan kode dan kontak.
        $stmt = mysqli_prepare(
            $conn,
            "SELECT *
             FROM peminjaman
             WHERE kode_peminjaman = ?
             AND kontak = ?"
        );

        mysqli_stmt_bind_param($stmt, "ss", $kode, $kontak);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);
        $riwayat = mysqli_fetch_assoc($result);

        mysqli_stmt_close($stmt);

        if ($riwayat) {

            // Ambil daftar buku dalam transaksi tersebut.
            $stmtDetail = mysqli_prepare(
                $conn,
                "SELECT
                    detail_peminjaman.id_detail,
                    buku.judul,
                    buku.penulis,
                    detail_peminjaman.jumlah,
                    detail_peminjaman.status_detail,
                    detail_peminjaman.tanggal_kembali
                 FROM detail_peminjaman
                 JOIN buku
                    ON detail_peminjaman.id_buku = buku.id_buku
                 WHERE detail_peminjaman.id_pinjam = ?"
            );

            mysqli_stmt_bind_param(
                $stmtDetail,
                "i",
                $riwayat['id_pinjam']
            );

            mysqli_stmt_execute($stmtDetail);

            $resultDetail = mysqli_stmt_get_result($stmtDetail);

            while ($detail = mysqli_fetch_assoc($resultDetail)) {
                $daftarBuku[] = $detail;
            }

            mysqli_stmt_close($stmtDetail);

        } else {
            $error = "Riwayat tidak ditemukan. Periksa kembali kode peminjaman dan nomor kontakmu.";
        }
    }
}
?>

<nav class="navbar-pengunjung">
        <ul>
            <li><a href="index.php" class="<?php echo ($currentPage == 'index') ? 'active' : ''; ?>">Beranda</a></li>
            <li><a href="katalog.php">Katalog</a></li>
            <li><a href="riwayat.php" class="<?php echo ($currentPage == 'riwayat') ? 'active' : ''; ?>">Riwayat</a></li>
            <li><a href="admin/login.php">Admin</a></li>
        </ul>
    </nav>

<main class="halaman-riwayat">

    <section class="riwayat-header">
        <p class="riwayat-label">YOUR READING JOURNEY</p>
        <h1>Riwayat Peminjaman</h1>
        <p>
            Masukkan kode peminjaman dan nomor kontak
            untuk melihat riwayat peminjaman bukumu.
        </p>
    </section>

    <?php if (isset($_GET['status']) && $_GET['status'] === 'konfirmasi'): ?>
        <p class="pesan-sukses">
            Konfirmasi pengembalian berhasil dikirim. Silakan tunggu pemeriksaan dari admin.
        </p>
    <?php endif; ?>

    <section class="form-riwayat">

        <form method="POST" action="riwayat.php">

            <div class="form-group">
                <label for="kode_peminjaman">
                    Kode Peminjaman
                </label>

                <input
                    type="text"
                    id="kode_peminjaman"
                    name="kode_peminjaman"
                    placeholder="Contoh: PL-FB10B9D823"
                    value="<?= htmlspecialchars($_POST['kode_peminjaman'] ?? ''); ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="kontak">
                    Nomor HP / Kontak
                </label>

                <input
                    type="text"
                    id="kontak"
                    name="kontak"
                    placeholder="Masukkan nomor kontak"
                    value="<?= htmlspecialchars($_POST['kontak'] ?? ''); ?>"
                    required
                >
            </div>

            <button type="submit" class="btn-cari-riwayat">
                CARI RIWAYAT
            </button>

        </form>

        <?php if ($error !== ""): ?>
            <p class="pesan-error">
                <?= htmlspecialchars($error); ?>
            </p>
        <?php endif; ?>

    </section>

    <?php if ($riwayat): ?>

        <section class="hasil-riwayat">

            <div class="riwayat-detail-header">
                <h2>Detail Peminjaman</h2>

                <span class="status-peminjaman">
                    <?= htmlspecialchars(ucfirst($riwayat['status'])); ?>
                </span>
            </div>

            <div class="informasi-riwayat">

                <div>
                    <span>Kode Peminjaman</span>
                    <p><?= htmlspecialchars($riwayat['kode_peminjaman']); ?></p>
                </div>

                <div>
                    <span>Nama Peminjam</span>
                    <p><?= htmlspecialchars($riwayat['nama_peminjam']); ?></p>
                </div>

                <div>
                    <span>Tanggal Pengajuan</span>
                    <p><?= htmlspecialchars($riwayat['tanggal_pengajuan']); ?></p>
                </div>

                <div>
                    <span>Tanggal Peminjaman</span>
                    <p>
                        <?= $riwayat['tanggal_pinjam']
                            ? htmlspecialchars($riwayat['tanggal_pinjam'])
                            : '-'; ?>
                    </p>
                </div>

            </div>

            <div class="buku-riwayat">
                <h3>Daftar Buku</h3>

                <?php foreach ($daftarBuku as $buku): ?>

                    <div class="item-buku-riwayat">

                        <div>
                            <h4><?= htmlspecialchars($buku['judul']); ?></h4>

                            <p>
                                Penulis:
                                <?= htmlspecialchars($buku['penulis']); ?>
                            </p>

                            <p>
                                Jumlah:
                                <?= (int) $buku['jumlah']; ?> eksemplar
                            </p>
                        </div>

                        <div>
                            <span>
                                <?= htmlspecialchars(
                                    ucfirst(str_replace('_', ' ', $buku['status_detail']))
                                ); ?>
                            </span>

                            <p>
                                Tanggal Kembali:
                                <?= $buku['tanggal_kembali']
                                    ? htmlspecialchars($buku['tanggal_kembali'])
                                    : '-'; ?>
                            </p>

                            <?php if ($buku['status_detail'] === 'dipinjam'): ?>

                                <form action="proses_pengembalian.php" method="POST" onsubmit="return confirm('Apakah kamu yakin ingin mengonfirmasi pengembalian buku ini?');">
                                    <input type="hidden" name="kode_peminjaman" value="<?= htmlspecialchars($riwayat['kode_peminjaman']); ?>">

                                    <input type="hidden" name="kontak" value="<?= htmlspecialchars($riwayat['kontak']); ?>">

                                    <input type="hidden" name="id_detail" value="<?= (int) $buku['id_detail']; ?>">

                                    <button type="submit">
                                        Konfirmasi Pengembalian
                                    </button>
                                </form>
                            <?php elseif ($buku['status_detail'] === 'menunggu_verifikasi'): ?>
                                <p>Pengembalian sedang menunggu pemeriksaan admin.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</main>

<?php include "include/footer.php"; ?>