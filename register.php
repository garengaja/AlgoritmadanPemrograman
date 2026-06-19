<?php
session_start();
require_once 'koneksi.php';

if (isset($_SESSION['user_logged_in'])) {
    header("Location: index.php");
    exit;
}

$pesan = '';
$tipePesan = '';

if (isset($_POST['register'])) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if (empty($username) || empty($password)) {
        $pesan = "Username dan Password wajib diisi!";
        $tipePesan = "error";
    } else {
        $stmtCek = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmtCek->execute([$username]);
        
        if ($stmtCek->rowCount() > 0) {
            $pesan = "Username sudah terdaftar!";
            $tipePesan = "error";
        } else {
            $passwordEncrypted = md5($password);
            $stmt = $pdo->prepare("INSERT INTO users (username, password) VALUES (?, ?)");
            if ($stmt->execute([$username, $passwordEncrypted])) {
                $pesan = "Akun sukses dibuat! Silakan login.";
                $tipePesan = "success";
            } else {
                $pesan = "Terjadi kesalahan sistem.";
                $tipePesan = "error";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Portal Akademik</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="auth-page"> <div class="auth-card">
        <h2><i class="fa-solid fa-user-plus"></i> Daftar Akun</h2>
        
        <?php if ($pesan): ?>
            <div class="alert <?= $tipePesan ?>">
                <?php if($tipePesan == 'success') echo '<i class="fa-solid fa-circle-check"></i>'; ?>
                <?php if($tipePesan == 'error') echo '<i class="fa-solid fa-circle-exclamation"></i>'; ?>
                <?= htmlspecialchars($pesan) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label><i class="fa-solid fa-user-tie"></i> Username Baru</label>
                <input type="text" name="username" placeholder="Buat username baru" required>
            </div>
            <div class="form-group">
                <label><i class="fa-solid fa-key"></i> Password Baru</label>
                <input type="password" name="password" placeholder="Buat password minimal 6 karakter" required>
            </div>
            <button type="submit" name="register" class="btn-block">
                <i class="fa-solid fa-user-check"></i> Registrasi Sekarang
            </button>
        </form>

        <a href="login.php" class="auth-link">Sudah punya akun? Kembali ke Login</a>
    </div>

</body>
</html>