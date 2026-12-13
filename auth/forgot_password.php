
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}

require_once '../includes/koneksi.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Format email tidak valid.";
    } else {

        $stmt = $pdo->prepare(
            "SELECT id FROM users WHERE email = ? LIMIT 1"
        );
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {

            $deleteOld = $pdo->prepare(
                "DELETE FROM password_resets WHERE email = ?"
            );
            $deleteOld->execute([$email]);

            $token = bin2hex(random_bytes(32));

            $expires = date(
                'Y-m-d H:i:s',
                strtotime('+30 minutes')
            );

            $insert = $pdo->prepare(
                "INSERT INTO password_resets
                (email, token, expires_at)
                VALUES (?, ?, ?)"
            );

            $insert->execute([
                $email,
                $token,
                $expires
            ]);

            $resetLink = "reset_password.php?token=" .
                urlencode($token);

            $message =
                "Link reset password berhasil dibuat (Simulasi): 
                <br>
                <a href='" . htmlspecialchars($resetLink, ENT_QUOTES, 'UTF-8') . "'
                style='color: orange; text-decoration: underline;'>
                Klik Di Sini untuk Reset
                </a>";

        } else {
            $message = "Email tidak ditemukan dalam sistem.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Password - TEMUin</title>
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
            <h2 style="margin: 0 0 4px 0;">Reset Password</h2>
            <p style="margin: 0;">Masukkan email yang terdaftar untuk membuat tautan reset password.</p>
                </div>
            <div class="login-card">
                <?php if ($message): ?>
                    <div class="alert-success" style="color: white; margin-bottom: 15px; font-size: 0.9rem;"><?= $message ?></div>
                <?php endif; ?>

                <form action="" method="POST">
                    <div class="form-group">
                        <label for="email" style="color: var(--yellow); font-weight: bold;">Masukkan Email Anda</label>
                        <div class="input-wrapper">
                            <i class="fa-solid fa-at"></i>
                            <input type="email" id="email" name="email" placeholder="Masukkan email" required>
                        </div>
                        <button type="submit" class="btn-login" style="margin-top: 18px;">Kirim Link Reset</button>
                    </div>
                    <div class="regist-link" style="text-align: center; margin-top: 12px;">
                        <small style="color: white;"><a href="login.php" style="color: orange;"><u>Kembali ke Login</u></a></small>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>

</html>