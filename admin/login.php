<?php
session_start();
if (isset($_SESSION['id_admin'])) {
    header("Location: dashboard.php");
    exit;
}

include "../config/koneksi.php";

if (isset($_POST['login'])) {

    $username = $_POST['username'];
    $password = $_POST['password'];

    $query = "SELECT * FROM admin WHERE username = ?";
    $stmt = mysqli_prepare($conn, $query);

    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $admin = mysqli_fetch_assoc($result);

    if ($admin && password_verify($password, $admin['password'])) {

        $_SESSION['id_admin'] = $admin['id_admin'];
        $_SESSION['username'] = $admin['username'];

        header("Location: dashboard.php");
        exit;

    } else {
        $error = "Username atau password salah!";
    }

    mysqli_stmt_close($stmt);
}
?>


<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin | Personal Library</title>
    <link rel="stylesheet" href="../assets/admin.css">
</head>
<body class="admin-login">

    <main class="login-container">

        <div class="login-icon">📚</div>

        <p class="login-label">PERSONAL LIBRARY</p>

        <h2>Welcome Back!</h2>

        <p class="login-description">
            Silakan masuk untuk mengelola koleksi perpustakaan.
        </p>

        <?php if (isset($error)): ?>
            <p class="pesan-error">
                <?= htmlspecialchars($error); ?>
            </p>
        <?php endif; ?>

        <form action="" method="POST">

            <div class="login-group">
                <label for="username">Username</label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    placeholder="Masukkan username"
                    autocomplete="username"
                    required
                >
            </div>

            <div class="login-group">
                <label for="password">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Masukkan password"
                    autocomplete="current-password"
                    required
                >
            </div>

            <button type="submit" name="login">
                LOGIN
            </button>

        </form>

        <a href="../index.php" class="login-back">
            ← Kembali ke halaman utama
        </a>

    </main>

</body>
</html>
