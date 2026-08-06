<?php

require_once __DIR__ . '/../src/includes/auth.php';
require_once __DIR__ . '/../src/includes/layout.php';
require_once __DIR__ . '/../src/config/database.php';

if (current_user()) {
    header('Location: dashboard.php');
    exit;
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = get_db_connection()->prepare('SELECT * FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user'] = [
            'id' => $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
        ];
        header('Location: dashboard.php');
        exit;
    }

    $error = 'Invalid email or password.';
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - NutriClass</title>
    <link rel="icon" href="assets/images/logo.png">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <div class="login-page">
        <div class="login-showcase">
            <div class="login-showcase-grid"></div>
            <div class="login-showcase-content">
                <div class="login-showcase-logo">
                    <img src="assets/images/logo.png" alt="NutriClass">
                </div>
                <div class="login-showcase-brand">NutriClass</div>
                <h2>Menu MBG yang lebih sehat, terpantau otomatis</h2>
                <p>NutriClass membantu mengklasifikasikan menu Makan Bergizi Gratis menjadi Sehat, Cukup Sehat, atau Tidak Sehat berdasarkan kandungan gizinya.</p>
                <ul class="login-features">
                    <li>
                        <span class="icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                        </span>
                        <span>Klasifikasi otomatis dengan algoritma K-Nearest Neighbor</span>
                    </li>
                    <li>
                        <span class="icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="M7 15v3M12 10v8M17 6v12"/></svg>
                        </span>
                        <span>Dataset lebih dari 1.300 bahan pangan siap pakai</span>
                    </li>
                    <li>
                        <span class="icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2 3 6v6c0 5 4 8 9 10 5-2 9-5 9-10V6z"/></svg>
                        </span>
                        <span>Riwayat &amp; laporan klasifikasi yang bisa diekspor</span>
                    </li>
                </ul>
            </div>
        </div>
        <div class="login-form-side">
            <div class="login-form-card">
                <div class="login-brand">
                    <img src="assets/images/logo.png" alt="NutriClass">
                    <span>NutriClass</span>
                </div>
                <p class="login-eyebrow">Selamat Datang Kembali</p>
                <h1>Masuk ke Akun</h1>

                <?php if ($error): ?>
                    <?php flash_message('error', $error); ?>
                <?php endif; ?>

                <form method="post" action="login.php">
                    <div class="field">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" required autofocus>
                    </div>
                    <div class="field">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" required>
                    </div>
                    <button type="submit" class="btn">Login ke Sistem</button>
                </form>
                <p class="login-help-text">Hubungi administrator jika mengalami kendala akses.</p>
            </div>
        </div>
    </div>
</body>
</html>
