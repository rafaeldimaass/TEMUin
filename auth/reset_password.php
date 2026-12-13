
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../includes/koneksi.php';

$token = $_GET['token'] ?? '';
$error = '';
$success = '';
$resetData = null;
$tokenValid = false;

if (preg_match('/^[a-f0-9]{64}$/', $token)) {

    $stmt = $pdo->prepare("
        SELECT email
        FROM password_resets
        WHERE token = ? AND expires_at > NOW()
        LIMIT 1
    ");

    $stmt->execute([$token]);
    $resetData = $stmt->fetch(PDO::FETCH_ASSOC);

    $tokenValid = (bool) $resetData;
}

if (!$tokenValid) {
    $error = "Token tidak valid atau sudah kedaluwarsa!";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $tokenValid) {

    $newPassword = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (strlen($newPassword) < 8) {
        $error = "Password minimal harus 8 karakter.";

    } elseif ($newPassword !== $confirmPassword) {
        $error = "Konfirmasi password tidak cocok!";

    } else {

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                SELECT email
                FROM password_resets
                WHERE token = ? AND expires_at > NOW()
                FOR UPDATE
            ");

            $stmt->execute([$token]);
            $validReset = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$validReset) {
                throw new Exception(
                    "Token sudah tidak valid atau kedaluwarsa."
                );
            }

            $hashedPassword = password_hash(
                $newPassword,
                PASSWORD_DEFAULT
            );

            $update = $pdo->prepare("
                UPDATE users
                SET password = ?
                WHERE email = ?
            ");

            $update->execute([
                $hashedPassword,
                $validReset['email']
            ]);

            if ($update->rowCount() !== 1) {
                throw new Exception(
                    "Gagal memperbarui password pengguna."
                );
            }

            $delete = $pdo->prepare("
                DELETE FROM password_resets
                WHERE token = ?
            ");

            $delete->execute([$token]);

            $pdo->commit();

            $tokenValid = false;
            $resetData = null;

            $success = "Password berhasil diperbarui!";

        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log(
                "Reset password gagal: " . $e->getMessage()
            );

            $error = "Gagal memperbarui password. Silakan coba lagi.";
        }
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

<body class="reset-password-page">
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

                <?php if (!$success && $tokenValid): ?>
                    <form action="" method="POST">
                        <div class="form-group">
                            <label for="password">Password Baru</label>
                            <div class="input-wrapper">
                                <i class="fa-solid fa-lock"></i>
                                <input type="password" id="password" name="password" placeholder="Masukkan password baru" required minlength="8">
                                <button type="button" id="togglePassword" class="toggle-password" aria-label="Tampilkan password">
                                    <i class="fa-solid fa-eye" id="eyeIcon"></i>
                                </button>
                            </div>
                        </div>
                        <div class="form-group" style="margin-top: 12px;">
                            <label for="confirm_password">Konfirmasi Password</label>
                            <div class="input-wrapper">
                                <i class="fa-solid fa-lock"></i>
                                <input type="password" id="confirm_password" name="confirm_password" placeholder="Ulangi password baru" required minlength="8">
                                <button type="button" id="toggleConfirmPassword" class="toggle-password" aria-label="Tampilkan konfirmasi password">
                                    <i class="fa-solid fa-eye" id="confirmEyeIcon"></i>
                                </button>
                            </div>
                        </div>
                        <button type="submit" class="btn-login" style="margin-top: 18px;">Simpan Password</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>


    <script>
        function setupPasswordToggle(inputId, buttonId, iconId) {
            const input = document.getElementById(inputId);
            const button = document.getElementById(buttonId);
            const icon = document.getElementById(iconId);

            button.addEventListener('click', function () {
                const isPassword = input.type === 'password';

                input.type = isPassword ? 'text' : 'password';

                icon.classList.toggle('fa-eye', !isPassword);
                icon.classList.toggle('fa-eye-slash', isPassword);
            });
        }

        setupPasswordToggle('password', 'togglePassword', 'eyeIcon');

        setupPasswordToggle(
            'confirm_password',
            'toggleConfirmPassword',
            'confirmEyeIcon'
        );
    </script>

</body>

</html>