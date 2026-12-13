<?php
session_start();
if (!isset($_SESSION['id_admin'])) {
    header("Location: login.php");
    exit;
}

include "../config/koneksi.php";

// Mengambil kata kunci pencarian
$keyword = isset($_GET['keyword']) ? trim($_GET['keyword']) : '';

// Query pencarian buku
$sql = "
    SELECT * FROM buku
    WHERE judul LIKE ? OR penulis LIKE ?
    ORDER BY judul ASC
";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Query gagal: " . mysqli_error($conn));
}

$kataKunci = "%" . $keyword . "%";

mysqli_stmt_bind_param($stmt, "ss", $kataKunci, $kataKunci);
mysqli_stmt_execute($stmt);

$query = mysqli_stmt_get_result($stmt);

if (!$query) {
    die("Query gagal: " . mysqli_error($conn));
}

$currentPage = 'buku';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Buku</title>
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
            <li><a href="buku.php" class="<?php echo ($currentPage == 'buku') ? 'active' : ''; ?>">Kelola Buku</a></li>
            <li><a href="peminjaman.php">Peminjaman</a></li>
            <li><a href="../index.php">Beranda</a></li>
            <li><a href="logout.php">Logout</a></li>
        </ul>
    </nav>

    <main class="halaman-buku">

        <div class="buku-header">
            <div>
                <p class="buku-label">LIBRARY COLLECTION</p>
                <h1>Kelola Buku</h1>
                <p class="buku-deskripsi">
                    Kelola dan pantau seluruh koleksi buku Personal Library.
                </p>
            </div>

            <a href="tambahbuku.php" class="btn-tambah">
                + TAMBAH BUKU
            </a>
        </div>

        <div class="search-buku">
            <form action="buku.php" method="GET">
                <input type="text" name="keyword" placeholder="Cari judul atau nama penulis..." value="<?= htmlspecialchars($keyword); ?>">
                <button type="submit">CARI</button>
            </form>
        </div>

        <div class="tabel-container">
            <table class="tabel-buku">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Judul Buku</th>
                        <th>Cover</th>
                        <th>Penulis</th>
                        <th>Penerbit</th>
                        <th>Tahun Terbit</th>
                        <th>Genre</th>
                        <th>Total Stok</th>
                        <th>Stok Tersedia</th>
                        <th>Kelola</th>
                    </tr>
                </thead>

                <tbody>
                    <?php
                    $no = 1;

                    if (mysqli_num_rows($query) > 0):
                        while ($buku = mysqli_fetch_assoc($query)):
                    ?>

                        <tr>
                            <td><?= $no++; ?></td>

                            <td class="judul-buku">
                                <?= htmlspecialchars($buku['judul']); ?>
                            </td>

                            <td>
                                <?php if (!empty($buku['cover'])): ?>
                                    <img src="../uploads/<?= htmlspecialchars($buku['cover']); ?>" alt="Cover <?= htmlspecialchars($buku['judul']); ?>" class="cover-buku">
                                <?php else: ?>
                                    <span class="tanpa-cover">Belum ada cover</span>
                                <?php endif; ?>
                            </td>

                            <td><?= htmlspecialchars($buku['penulis']); ?></td>
                            <td><?= htmlspecialchars($buku['penerbit'] ?? '-'); ?></td>
                            <td><?= htmlspecialchars($buku['tahun_terbit'] ?? '-'); ?></td>
                            <td><?= htmlspecialchars($buku['genre'] ?? '-'); ?></td>
                            <td><?= (int) $buku['total_stok']; ?></td>
                            <td><?= (int) $buku['stok_tersedia']; ?></td>

                            <td>
                                <div class="aksi-buku">
                                    <a href="editbuku.php?id=<?= $buku['id_buku']; ?>" class="btn-edit">
                                        Edit
                                    </a>

                                    <form action="hapusbuku.php" method="POST" onsubmit="return confirm('Yakin ingin menghapus buku ini?');">
                                        <input type="hidden" name="id_buku" value="<?= $buku['id_buku']; ?>">

                                        <button type="submit" class="btn-hapus">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>

                    <?php
                        endwhile;
                    else:
                    ?>

                        <tr>
                            <td colspan="10" class="data-kosong">
                                <?php if ($keyword !== ''): ?>
                                    Buku dengan kata kunci
                                    "<?= htmlspecialchars($keyword); ?>"
                                    tidak ditemukan.
                                <?php else: ?>
                                    Belum ada data buku.
                                <?php endif; ?>
                            </td>
                        </tr>

                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</body>
</html>