<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($base)) {
    $__jobsheetRoot = dirname(__DIR__);
    $__scriptDir = dirname($_SERVER['SCRIPT_FILENAME']);
    $__rel = ltrim(str_replace('\\', '/', substr($__scriptDir, strlen($__jobsheetRoot))), '/');
    $base = $__rel === '' ? '' : str_repeat('../', substr_count($__rel, '/') + 1);
}

require_once '../includes/koneksi.php';

$token = $_GET['token'] ?? '';
$error = '';
$success = '';

$stmt = $pdo->prepare("SELECT * FROM password_resets WHERE token = ? AND expires_at > NOW()");
$stmt->execute([$token]);
$resetData = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$resetData) {
    die("Token tidak valid atau sudah kadaluarsa!");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newPassword     = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($newPassword === $confirmPassword) {
        $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);

        $update = $pdo->prepare("UPDATE users SET password = ? WHERE email = ?");
        $update->execute([$hashedPassword, $resetData['email']]);

        $delete = $pdo->prepare("DELETE FROM password_resets WHERE email = ?");
        $delete->execute([$resetData['email']]);

        $success = "Password berhasil diperbarui! <a href='login.php' style='color: orange;'><u>Login sekarang</u></a>";
    } else {
        $error = "Konfirmasi password tidak cocok!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password Baru - TEMUin</title>
    <link rel="stylesheet" href="../assets/css/global.css">
    <link rel="stylesheet" href="../assets/css/components.css">
    <link rel="stylesheet" href="../assets/css/pages/login.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>

<body>
    <div class="container-login">
        <div class="left-section">
            <div class="logo-container">
                <img src="../assets/img/LOGO.png" alt="Logo TEMUin" class="logo">
            </div>

            <h1>TEMUkan tim mu, menangIN lombanya</h1>
            <p class="subtitle">
                Selamat datang para juara di sistem matchmaking tim lomba JTI Polinema! Temukan tim, diskusikan inovasi, dan beri aksi yang nyata untuk Polinema!
            </p>

            <div class="illustration-container">
                <div class="network-node member-1">
                    <div class="avatar"><i class="fa-solid fa-user"></i></div>
                    <span>Anggota 1</span>
                </div>
                <div class="network-node member-2">
                    <div class="avatar"><i class="fa-solid fa-user"></i></div>
                    <span>Anggota 2</span>
                </div>
                <div class="network-node member-3">
                    <div class="avatar"><i class="fa-solid fa-user"></i></div>
                    <span>Anggota 3</span>
                </div>
                <div class="network-node advisor">
                    <div class="avatar"><i class="fa-solid fa-user"></i></div>
                    <span>Dosen Pembimbing</span>
                </div>
                <div class="center-icon">
                    <i class="fa-solid fa-info"></i>
                </div>
            </div>

            <div class="features-list">
                <div class="feature-item">
                    <div class="feature-icon"><i class="fa-solid fa-user-group"></i></div>
                    <span>Cari rekan tim sesuai keahlian</span>
                </div>
                <div class="feature-item">
                    <div class="feature-icon"><i class="fa-solid fa-trophy"></i></div>
                    <span>Temukan info lomba terbaru</span>
                </div>
                <div class="feature-item">
                    <div class="feature-icon"><i class="fa-solid fa-comments"></i></div>
                    <span>Diskusikan ide inovasi bersama</span>
                </div>
            </div>
        </div>

            <div class="right-section" style="display: flex; flex-direction: column; align-items: center;">
                <div class="login-heading" style="position: static; flex-shrink: 0; width: min(440px, calc(100% - 48px)); max-width: 100%; text-align: left; margin: 0 0 20px 0; color: white;">
                <h2 style="margin: 0 0 4px 0;">Perbarui Password</h2>
                <p style="margin: 0;">Atur ulang password akun TEMUin kamu agar dapat kembali berkolaborasi bersama tim lomba.</p>
            </div>
            <div class="login-card">
                <?php if ($error): ?>
                    <p class="alert-error" style="color: #ff6b6b; margin-bottom: 12px;"><?= htmlspecialchars($error) ?></p>
                <?php endif; ?>

                <?php if ($success): ?>
                    <p class="alert-success" style="color: white; margin-bottom: 12px;"><?= $success ?></p>
                <?php endif; ?>

                <?php if (!$success): ?>
                    <form action="" method="POST">
                        <div class="form-group">
                            <label for="password">Password Baru</label>
                            <div class="input-wrapper">
                                <i class="fa-solid fa-lock"></i>
                                <input type="password" id="password" name="password" placeholder="Masukkan password baru" required>
                            </div>
                        </div>
                        <div class="form-group" style="margin-top: 12px;">
                            <label for="confirm_password">Konfirmasi Password</label>
                            <div class="input-wrapper">
                                <i class="fa-solid fa-lock"></i>
                                <input type="password" id="confirm_password" name="confirm_password" placeholder="Ulangi password baru" required>
                            </div>
                        </div>
                        <button type="submit" class="btn-login" style="margin-top: 18px;">Simpan Password</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>

</html>