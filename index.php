<?php
$currentPage = 'index';

include "config/koneksi.php";
include 'include/meta.php';
include 'include/header.php'; 

$query = "SELECT * FROM buku
          WHERE is_rekomendasi = 1
          ORDER BY judul ASC
          LIMIT 4";
$result = mysqli_query($conn, $query);

if(!$result) {
    die("Query gagal : " . mysqli_error($conn));
}

$queryHero = "SELECT judul, penulis, cover
              FROM buku
              WHERE cover IS NOT NULL
              AND cover != ''
              ORDER BY id_buku DESC
              LIMIT 3";

$resultHero = mysqli_query($conn, $queryHero);

if (!$resultHero) {
    die("Query hero gagal : " . mysqli_error($conn));
}
?>

    <nav class="navbar-pengunjung">
        <ul>
            <li><a href="index.php" class="<?php echo ($currentPage == 'index') ? 'active' : ''; ?>">Beranda</a></li>
            <li><a href="katalog.php">Katalog</a></li>
            <li><a href="riwayat.php">Riwayat</a></li>
            <li><a href="admin/login.php">Admin</a></li>
        </ul>
    </nav>

    <section class="hero">
        <div class="hero-content">
            <p class="hero-label">SELAMAT DATANG DI PERPUSTAKAAN PRIBADI KAMI</p>

            <h2>
                Tempat Nyaman untuk<br>
                Berbagi Setiap Cerita.
            </h2>

            <p class="hero-description">
                Singkap cerita-cerita menarik, jelajahi wawasan baru, dan temukan bacaan favoritmu selanjutnya di perpustakaan kecil kami.
            </p>

            <a href="katalog.php" class="hero-button">
                LIHAT KOLEKSI
            </a>
        </div>

        <div class="hero-illustration">
            <div class="hero-books">

                <?php if (mysqli_num_rows($resultHero) > 0): ?>

                    <?php while ($bukuHero = mysqli_fetch_assoc($resultHero)): ?>

                        <div class="hero-book-card">
                            <img src="uploads/<?= htmlspecialchars($bukuHero['cover']); ?>" alt="Cover buku" class="book-cover">
                        </div>

                    <?php endwhile; ?>

                <?php else: ?>

                    <p>Belum ada cover buku tersedia.</p>

                <?php endif; ?>
            </div>
        </div>
    </section>


    <section class="rekomendasi">
        <h2>Rekomendasi Buku Bulan Ini</h2>
        <p>Temukan bacaan pilihan kami bulan ini!</p>

        <div class="book-container">
            <?php if (mysqli_num_rows($result) > 0): ?>

                <?php while ($buku = mysqli_fetch_assoc($result)): ?>

                    <div class="book-card">
                        <?php if (!empty($buku['cover'])): ?>
                            <img src="uploads/<?= htmlspecialchars($buku['cover']); ?>" alt="Cover <?= htmlspecialchars($buku['judul']); ?>">
                        <?php endif; ?>

                        <h3>
                            <?= htmlspecialchars($buku['judul']); ?>
                        </h3>

                        <p>
                            <?= htmlspecialchars($buku['penulis']); ?>
                        </p>

                        <p>
                            <?= htmlspecialchars($buku['genre'] ?? 'Genre belum tersedia'); ?>
                        </p>

                        <a href="detailbuku.php?id=<?= $buku['id_buku']; ?>">
                            LIHAT DETAIL
                        </a>
                    </div>

                <?php endwhile; ?>

            <?php else: ?>
                <p>Belum ada buku yang direkomendasikan.</p>
            <?php endif; ?>
        </div>
    </section>

<?php include 'include/footer.php'; ?>