<?php
include "config/koneksi.php";
include 'include/meta.php';
include 'include/header.php';

$idBuku = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$idBuku) {
    die("ID buku tidak valid.");
}

$stmt = mysqli_prepare(
    $conn,
    "SELECT * FROM buku WHERE id_buku = ?"
);

mysqli_stmt_bind_param($stmt, "i", $idBuku);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$buku = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$buku) {
    die("Buku tidak ditemukan.");
}

$tersedia = (int) $buku['stok_tersedia'] > 0;
?>

    <main class="detail-buku">

        <a href="katalog.php" class="btn-kembali">← Kembali ke Katalog</a>

        <div class="detail-konten">

            <?php if (!empty($buku['cover'])): ?>
                <img
                    src="uploads/<?= htmlspecialchars($buku['cover']); ?>"
                    alt="Cover <?= htmlspecialchars($buku['judul']); ?>"
                    class="cover-detail"
                >
            <?php else: ?>
                <div class="cover-kosong">Cover belum tersedia</div>
            <?php endif; ?>

            <div class="informasi-buku">

                <h1><?= htmlspecialchars($buku['judul']); ?></h1>

                <p>
                    <strong>Penulis:</strong>
                    <?= htmlspecialchars($buku['penulis']); ?>
                </p>

                <p>
                    <strong>Genre:</strong>
                    <?= htmlspecialchars($buku['genre'] ?? '-'); ?>
                </p>

                <p>
                    <strong>Penerbit:</strong>
                    <?= htmlspecialchars($buku['penerbit'] ?? '-'); ?>
                </p>

                <p>
                    <strong>Tahun Terbit:</strong>
                    <?= htmlspecialchars($buku['tahun_terbit'] ?? '-'); ?>
                </p>

                <p>
                    <strong>Status:</strong>
                    <span class="<?= $tersedia ? 'status-tersedia' : 'status-habis'; ?>"> <?= $tersedia ? 'Tersedia' : 'Stok Habis'; ?>
                    </span>
                </p>

                <p>
                    <strong>Stok Tersedia:</strong>
                    <?= (int) $buku['stok_tersedia']; ?>
                </p>

                <h3>Sinopsis</h3>
                <p>
                    <?= nl2br(htmlspecialchars($buku['sinopsis'] ?? 'Sinopsis belum tersedia.')); ?>
                </p>

                <?php if ($tersedia): ?>
                    <a href="pinjambuku.php?id=<?= (int) $buku['id_buku']; ?>" class="btn-pinjam">
                        PINJAM BUKU
                    </a>
                <?php else: ?>
                    <button type="button" class="btn-stok-habis" disabled>
                        Stok Habis
                    </button>
                <?php endif; ?>

            </div>
        </div>

    </main>

<?php include 'include/footer.php'; ?>