<?php
include "config/koneksi.php";
include 'include/meta.php';
include 'include/header.php';

$pesan = "";
$error = "";
$kodeBerhasil = "";

$idAwal = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$idAwal) {
    $idAwal = 0;
}

// Proses formulir ketika pengunjung menekan tombol kirim.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama_peminjam'] ?? '');
    $kontak = trim($_POST['kontak'] ?? '');
    $jumlahInput = $_POST['jumlah'] ?? [];

    // Ambil hanya buku yang jumlahnya lebih dari nol.
    $pilihan = [];

    if (is_array($jumlahInput)) {
        foreach ($jumlahInput as $id => $jumlah) {
            $idBuku = filter_var($id, FILTER_VALIDATE_INT);
            $jumlahBuku = filter_var($jumlah, FILTER_VALIDATE_INT);

            if ($idBuku && $jumlahBuku !== false && $jumlahBuku > 0) {
                $pilihan[$idBuku] = $jumlahBuku;
            }
        }
    }

    if ($nama === "" || $kontak === "") {
        $error = "Nama dan kontak wajib diisi.";
    } elseif (count($pilihan) === 0) {
        $error = "Pilih minimal satu buku.";
    } elseif (count($pilihan) > 3) {
        $error = "Maksimal hanya boleh memilih 3 judul buku.";
    } else {
        mysqli_begin_transaction($conn);

        try {
            // Periksa stok semua buku yang dipilih.
            $stmtBuku = mysqli_prepare(
                $conn,
                "SELECT judul, stok_tersedia
                FROM buku
                WHERE id_buku = ?
                FOR UPDATE"
            );

            foreach ($pilihan as $idBuku => $jumlahBuku) {
                mysqli_stmt_bind_param($stmtBuku, "i", $idBuku);
                mysqli_stmt_execute($stmtBuku);

                $resultBuku = mysqli_stmt_get_result($stmtBuku);
                $dataBuku = mysqli_fetch_assoc($resultBuku);

                if (!$dataBuku) {
                    throw new Exception("Ada buku yang tidak ditemukan.");
                }

                if ($jumlahBuku > (int) $dataBuku['stok_tersedia']) {
                    throw new Exception(
                        "Stok buku " . $dataBuku['judul'] .
                        " tidak mencukupi. Stok tersedia: " .
                        $dataBuku['stok_tersedia']
                    );
                }
            }

            mysqli_stmt_close($stmtBuku);

            // Buat kode peminjaman unik.
            $kodePeminjaman = "PL-" . strtoupper(bin2hex(random_bytes(5)));

            // Simpan data utama peminjaman.
            $stmtPinjam = mysqli_prepare(
                $conn,
                "INSERT INTO peminjaman (nama_peminjam, kontak, kode_peminjaman)
                VALUES (?, ?, ?)"
            );

            mysqli_stmt_bind_param($stmtPinjam, "sss", $nama, $kontak, $kodePeminjaman);
            mysqli_stmt_execute($stmtPinjam);

            $idPinjam = mysqli_insert_id($conn);
            mysqli_stmt_close($stmtPinjam);

            // Simpan setiap buku ke tabel detail_peminjaman.
            $stmtDetail = mysqli_prepare(
                $conn,
                "INSERT INTO detail_peminjaman
                (id_pinjam, id_buku, jumlah)
                VALUES (?, ?, ?)"
            );

            foreach ($pilihan as $idBuku => $jumlahBuku) {
                mysqli_stmt_bind_param(
                    $stmtDetail,
                    "iii",
                    $idPinjam,
                    $idBuku,
                    $jumlahBuku
                );

                mysqli_stmt_execute($stmtDetail);
            }

            mysqli_stmt_close($stmtDetail);

            mysqli_commit($conn);

            $kodeBerhasil = $kodePeminjaman;

            $pesan = "Pengajuan peminjaman berhasil dikirim!";

        } catch (Throwable $e) {
            mysqli_rollback($conn);
            $error = $e->getMessage();
        }
    }
}

// Ambil buku yang masih tersedia untuk ditampilkan dalam formulir.
$queryBuku = mysqli_query(
    $conn,
    "SELECT id_buku, judul, penulis, stok_tersedia
    FROM buku
    WHERE stok_tersedia > 0
    ORDER BY judul ASC"
);

if (!$queryBuku) {
    die("Query gagal: " . mysqli_error($conn));
}
?>

    
<main class="form-peminjaman">

    <a href="katalog.php" class="btn-kembali">
        ← Kembali ke Katalog
    </a>

    <section class="form-heading">
        <p class="form-label">BORROW YOUR NEXT STORY</p>
        <h1>Formulir Peminjaman Buku</h1>
        <p>Lengkapi identitas dan pilih buku yang ingin kamu pinjam.</p>
    </section>

    <?php if ($pesan !== ""): ?>
        <div class="pesan-sukses">
            <h3>Pengajuan Berhasil!</h3>

            <p>
                Pengajuan peminjamanmu berhasil dikirim. Silakan simpan kode peminjaman berikut.
            </p>

            <div class="kode-peminjaman">
                <?= htmlspecialchars($kodeBerhasil); ?>
            </div>

            <p>
                Gunakan kode tersebut bersama nomor kontakmu untuk melihat riwayat peminjaman.
            </p>
        </div>
    <?php endif; ?>

    <?php if ($error !== ""): ?>
        <p class="pesan-error">
            <?= htmlspecialchars($error); ?>
        </p>
    <?php endif; ?>

    <?php if ($pesan === ""): ?>

        <form method="POST" action="pinjambuku.php" class="form-konten">

            <section class="identitas-peminjam">
                <h2>Informasi Peminjam</h2>
                <p>Masukkan informasi dirimu agar admin dapat menghubungimu.</p>

                <div class="form-group">
                    <label for="nama_peminjam">Nama Lengkap</label>
                    <input
                        type="text"
                        id="nama_peminjam"
                        name="nama_peminjam"
                        value="<?= htmlspecialchars($_POST['nama_peminjam'] ?? ''); ?>"
                        placeholder="Masukkan nama lengkap"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="kontak">Nomor HP / Kontak</label>
                    <input
                        type="text"
                        id="kontak"
                        name="kontak"
                        value="<?= htmlspecialchars($_POST['kontak'] ?? ''); ?>"
                        placeholder="Masukkan nomor HP atau kontak"
                        required
                    >
                </div>
            </section>

            <section class="pilihan-koleksi">
                <div class="pilihan-heading">
                    <h2>Pilih Buku</h2>
                    <p>Pilih maksimal 3 judul buku yang ingin kamu pinjam.</p>
                </div>

                <?php if (mysqli_num_rows($queryBuku) > 0): ?>

                    <div class="daftar-pilihan">
                        <?php while ($buku = mysqli_fetch_assoc($queryBuku)): ?>
                            <?php
                            $idBuku = (int) $buku['id_buku'];
                            $jumlahSebelumnya = $_POST['jumlah'][$idBuku] ?? '';

                            if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $idAwal === $idBuku) {
                                $jumlahSebelumnya = 1;
                            }
                            ?>

                            <div class="pilihan-buku">
                                <div class="informasi-pilihan">
                                    <h3><?= htmlspecialchars($buku['judul']); ?></h3>
                                    <p>Penulis: <?= htmlspecialchars($buku['penulis']); ?></p>
                                    <span>Stok tersedia: <?= (int) $buku['stok_tersedia']; ?></span>
                                </div>

                                <div class="jumlah-pilihan">
                                    <label for="jumlah_<?= $idBuku; ?>">Jumlah</label>
                                    <input
                                        type="number"
                                        id="jumlah_<?= $idBuku; ?>"
                                        name="jumlah[<?= $idBuku; ?>]"
                                        min="0"
                                        max="<?= (int) $buku['stok_tersedia']; ?>"
                                        value="<?= htmlspecialchars((string) $jumlahSebelumnya); ?>"
                                        placeholder="0"
                                    >
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>

                    <p class="catatan-peminjaman">
                        * Kamu dapat memilih maksimal 3 judul buku berbeda.
                    </p>

                    <button type="submit" class="btn-kirim">
                        KIRIM PENGAJUAN
                    </button>

                <?php else: ?>
                    <p class="katalog-kosong">
                        Belum ada buku yang tersedia untuk dipinjam.
                    </p>
                <?php endif; ?>

            </section>

        </form>

    <?php endif; ?>

</main>


<?php include 'include/footer.php'; ?>