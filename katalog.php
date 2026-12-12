<?php
$currentPage = 'katalog';

include "config/koneksi.php";
include 'include/meta.php';
include 'include/header.php';

$query = mysqli_query($conn, "
    SELECT id_buku, judul, penulis, tahun_terbit, cover, stok_tersedia
    FROM buku
    WHERE stok_tersedia > 0
    ORDER BY judul ASC
");

if (!$query) {
    die("Query gagal: " . mysqli_error($conn));
}
?>

    <nav class="navbar-pengunjung">
        <ul>
            <li><a href="index.php">Beranda</a></li>
            <li><a href="katalog.php" class="<?php echo ($currentPage == 'katalog') ? 'active' : ''; ?>">Katalog</a></li>
            <li><a href="riwayat.php">Riwayat</a></li>
            <li><a href="admin/login.php">Admin</a></li>
        </ul>
    </nav>

    <main class="katalog-page">

        <section class="katalog-heading">
            <p class="katalog-label">EXPLORE OUR COLLECTION</p>
            <h1>Katalog Buku</h1>
            <p class="katalog-deskripsi">Temukan buku yang ingin kamu baca!</p>
        </section>

        <section class="katalog-grid">

            <?php if (mysqli_num_rows($query) > 0): ?>

                <?php while ($buku = mysqli_fetch_assoc($query)): ?>

                    <article class="kartu-buku">

                        <?php if (!empty($buku['cover'])): ?>
                            <img src="uploads/<?= htmlspecialchars($buku['cover']); ?>" alt="Cover <?= htmlspecialchars($buku['judul']); ?>" class="book-cover">
                        <?php else: ?>
                            <div class="cover-kosong">
                                Cover belum tersedia
                            </div>
                        <?php endif; ?>

                        <div class="info-buku">
                            <h3><?= htmlspecialchars($buku['judul']); ?></h3>

                            <p class="penulis-buku">
                                <?= htmlspecialchars($buku['penulis']); ?>
                            </p>

                            <p class="tahun-buku">
                                Tahun terbit: <?= htmlspecialchars($buku['tahun_terbit'] ?? '-'); ?>
                            </p>

                            <p class="stok-buku">
                                Stok tersedia: <?= (int) $buku['stok_tersedia']; ?>
                            </p>

                            <a href="detailbuku.php?id=<?= (int) $buku['id_buku']; ?>" class="btn-detail">
                                LIHAT DETAIL
                            </a>
                        </div>

                    </article>

                <?php endwhile; ?>

            <?php else: ?>

                <p class="katalog-kosong">
                    Belum ada buku yang tersedia saat ini.
                </p>

            <?php endif; ?>

        </section>

    </main>

<?php include 'include/footer.php'; ?>