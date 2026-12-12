<?php
session_start();
if (!isset($_SESSION['id_admin'])) {
    header("Location: login.php");
    exit;
}

include "../config/koneksi.php";

$queryBuku = mysqli_query($conn, 
    "SELECT COUNT(*) AS total_buku FROM buku"
);

$queryMenunggu = mysqli_query($conn, 
    "SELECT COUNT(*) AS total_menunggu 
     FROM peminjaman 
     WHERE status = 'menunggu'"
);

$queryDipinjam = mysqli_query($conn, 
    "SELECT SUM(jumlah) AS total_dipinjam 
     FROM detail_peminjaman 
     WHERE status_detail = 'dipinjam'"
);

$querySelesai = mysqli_query($conn, 
    "SELECT COUNT(*) AS total_selesai 
     FROM peminjaman 
     WHERE status = 'selesai'"
);

if (!$queryBuku || !$queryMenunggu || !$queryDipinjam || !$querySelesai) {
    die("Query gagal: " . mysqli_error($conn));
}

$totalBuku = mysqli_fetch_assoc($queryBuku)['total_buku'];
$totalMenunggu = mysqli_fetch_assoc($queryMenunggu)['total_menunggu'];
$dataDipinjam = mysqli_fetch_assoc($queryDipinjam);
$totalDipinjam = $dataDipinjam['total_dipinjam'] ?? 0;
$totalSelesai = mysqli_fetch_assoc($querySelesai)['total_selesai'];

$currentPage = 'dashboard';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin</title>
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
            <li><a href="dashboard.php" class="<?php echo ($currentPage == 'dashboard') ? 'active' : ''; ?>">Dashboard</a></li>
            <li><a href="buku.php">Kelola Buku</a></li>
            <li><a href="peminjaman.php">Peminjaman</a></li>
            <li><a href="../index.php">Beranda</a></li>
            <li><a href="logout.php">Logout</a></li>
        </ul>
    </nav>

    <header class="dashboard-header">
        <div>
            <p class="dashboard-label">ADMINISTRATION PANEL</p>
            <h1>Dashboard Admin</h1>
            <p class="dashboard-welcome">
            Selamat datang, <?= htmlspecialchars($_SESSION['username']); ?>!
            </p>
        </div>
    </header>

    <main class="dashboard">
        <div class="dashboard-heading">
            <div>
                <h2>Ringkasan Perpustakaan</h2>
                <p>Pantau aktivitas dan informasi perpustakaanmu.</p>
            </div>
        </div>

        <div class="dashboard-container">
            <div class="dashboard-card">
                <div class="card-icon">📚</div>
                <h3>Total Buku</h3>
                <p><?= $totalBuku; ?></p>
                <span>Koleksi buku terdaftar</span>
            </div>

            <div class="dashboard-card">
                <div class="card-icon">📋</div>
                <h3>Pengajuan Menunggu</h3>
                <p><?= $totalMenunggu; ?></p>
                <span>Perlu ditinjau admin</span>
            </div>

            <div class="dashboard-card">
                <div class="card-icon">📖</div>
                <h3>Buku Dipinjam</h3>
                <p><?= $totalDipinjam; ?></p>
                <span>Total buku sedang dipinjam</span>
            </div>

            <div class="dashboard-card">
                <div class="card-icon">✓</div>
                <h3>Transaksi Selesai</h3>
                <p><?= $totalSelesai; ?></p>
                <span>Peminjaman telah selesai</span>
            </div>
        </div>
    </main>
</body>
</html>