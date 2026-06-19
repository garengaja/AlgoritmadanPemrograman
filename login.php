<?php
session_start();
require_once 'koneksi.php';

if (isset($_SESSION['user_logged_in'])) {
    header("Location: index.php");
    exit;
}

$errorLogin = '';
if (isset($_POST['login'])) {
    $username = trim($_POST['username']);
    $password = md5($_POST['password']); 

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND password = ?");
    $stmt->execute([$username, $password]);
    
    if ($stmt->rowCount() > 0) {
        $_SESSION['user_logged_in'] = $username;
        header("Location: index.php");
        exit;
    } else {
        $errorLogin = "Username atau password salah!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Manajemen Mahasiswa</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="auth-page"> <div class="auth-card">
        <h2><i class="fa-solid fa-shield-halved"></i> Login Sistem</h2>
        
        <?php if ($errorLogin): ?>
            <div class="alert error">
                <i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($errorLogin) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label><i class="fa-solid fa-user"></i> Username</label>
                <input type="text" name="username" placeholder="Masukkan username" required>
            </div>
            <div class="form-group">
                <label><i class="fa-solid fa-lock"></i> Password</label>
                <input type="password" name="password" placeholder="Masukkan password" required>
            </div>
            <button type="submit" name="login" class="btn-block">
                <i class="fa-solid fa-right-to-bracket"></i> Masuk Aplikasi
            </button>
        </form>

        <a href="register.php" class="auth-link">Belum punya akun? Daftar di sini</a>
    </div>

</body>
</html>