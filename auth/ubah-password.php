
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (
    !isset($_SESSION['user_id']) ||
    !in_array($_SESSION['role'] ?? '', ['mahasiswa', 'dosen'], true)
) {
    header('Location: login.php');
    exit;
}

require_once '../includes/koneksi.php';

$page_title = "Ubah Password | TEMUin";

$user_id = $_SESSION['user_id'];

$error = '';
$success = '';

if (empty($_SESSION['csrf_ubah_password'])) {
    $_SESSION['csrf_ubah_password'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $csrfToken = $_POST['csrf_token'] ?? '';

    if (
        !hash_equals(
            $_SESSION['csrf_ubah_password'],
            $csrfToken
        )
    ) {
        $error = "Permintaan tidak valid. Silakan muat ulang halaman.";

    } else {

        $passwordLama = $_POST['password_lama'] ?? '';
        $passwordBaru = $_POST['password_baru'] ?? '';
        $konfirmasiPassword = $_POST['konfirmasi_password'] ?? '';

        if (
            $passwordLama === '' ||
            $passwordBaru === '' ||
            $konfirmasiPassword === ''
        ) {
            $error = "Semua kolom password wajib diisi.";

        } elseif (strlen($passwordBaru) < 8) {
            $error = "Password baru minimal harus 8 karakter.";

        } elseif ($passwordBaru !== $konfirmasiPassword) {
            $error = "Konfirmasi password baru tidak cocok!";

        } elseif ($passwordLama === $passwordBaru) {
            $error = "Password baru tidak boleh sama dengan password lama.";

        } else {

            try {
                $stmt = $pdo->prepare(
                    "SELECT password FROM users WHERE id = ? LIMIT 1"
                );

                $stmt->execute([$user_id]);

                $user = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$user) {
                    $error = "Data pengguna tidak ditemukan.";

                } elseif (
                    !password_verify(
                        $passwordLama,
                        $user['password']
                    )
                ) {
                    $error = "Password lama yang kamu masukkan salah!";

                } else {

                    $hashedPassword = password_hash(
                        $passwordBaru,
                        PASSWORD_DEFAULT
                    );

                    $update = $pdo->prepare(
                        "UPDATE users SET password = ? WHERE id = ?"
                    );

                    $update->execute([
                        $hashedPassword,
                        $user_id
                    ]);

                    if ($update->rowCount() === 1) {

                        $success = "Password berhasil diperbarui!";

                        $_SESSION['csrf_ubah_password'] =
                            bin2hex(random_bytes(32));

                    } else {
                        $error = "Password gagal diperbarui. Silakan coba lagi.";
                    }
                }

            } catch (PDOException $e) {

                error_log(
                    "Ubah password gagal: " . $e->getMessage()
                );

                $error = "Terjadi kesalahan sistem. Silakan coba lagi.";
            }
        }
    }
}

require_once '../includes/header.php';
?>

<link rel="stylesheet" href="../assets/css/global.css">
<link rel="stylesheet" href="../assets/css/components.css">
<link rel="stylesheet" href="../assets/css/pages/profile.css">
<link rel="stylesheet" href="../assets/css/pages/ubah-password.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">


<div class="change-password-page">

    <div class="page-head">
        <div>
            <h1>Ubah Password</h1>
            <p>
                Perbarui password akunmu untuk menjaga keamanan
                akun TEMUin.
            </p>
        </div>
    </div>

    <div class="change-password-card">

        <div class="change-password-header">
            <div class="change-password-icon">
                <i class="bi bi-shield-lock"></i>
            </div>

            <div>
                <h2>Keamanan Akun</h2>
                <p>
                    Pastikan password baru mudah kamu ingat
                    tetapi sulit ditebak orang lain.
                </p>
            </div>
        </div>

        <?php if ($error): ?>
            <div class="password-alert alert-error">
                <i class="bi bi-exclamation-circle"></i>
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="password-alert alert-success">
                <i class="bi bi-check-circle"></i>
                <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>


        <?php if (!$success): ?>

            <form method="POST" action="" class="change-password-form">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars(
                        $_SESSION['csrf_ubah_password'],
                        ENT_QUOTES,
                        'UTF-8'
                    ); ?>"
                >

                <div class="password-form-group">

                    <label for="password_lama">
                        Password Lama
                    </label>

                    <div class="password-input-wrapper">

                        <i class="bi bi-lock password-input-icon"></i>

                        <input
                            type="password"
                            id="password_lama"
                            name="password_lama"
                            placeholder="Masukkan password lama"
                            autocomplete="current-password"
                            required
                        >

                        <button
                            type="button"
                            class="toggle-password"
                            data-target="password_lama"
                            aria-label="Tampilkan password lama"
                        >
                            <i class="bi bi-eye"></i>
                        </button>

                    </div>
                </div>

                <div class="password-form-group">

                    <label for="password_baru">
                        Password Baru
                    </label>

                    <div class="password-input-wrapper">

                        <i class="bi bi-lock-fill password-input-icon"></i>

                        <input
                            type="password"
                            id="password_baru"
                            name="password_baru"
                            placeholder="Masukkan password baru"
                            minlength="8"
                            autocomplete="new-password"
                            required
                        >

                        <button
                            type="button"
                            class="toggle-password"
                            data-target="password_baru"
                            aria-label="Tampilkan password baru"
                        >
                            <i class="bi bi-eye"></i>
                        </button>

                    </div>

                    <small class="password-hint">
                        Minimal 8 karakter.
                    </small>

                </div>

                <div class="password-form-group">

                    <label for="konfirmasi_password">
                        Konfirmasi Password Baru
                    </label>

                    <div class="password-input-wrapper">

                        <i class="bi bi-shield-lock password-input-icon"></i>

                        <input
                            type="password"
                            id="konfirmasi_password"
                            name="konfirmasi_password"
                            placeholder="Ulangi password baru"
                            minlength="8"
                            autocomplete="new-password"
                            required
                        >

                        <button
                            type="button"
                            class="toggle-password"
                            data-target="konfirmasi_password"
                            aria-label="Tampilkan konfirmasi password"
                        >
                            <i class="bi bi-eye"></i>
                        </button>

                    </div>
                </div>

                <div class="password-actions">

                    <a href="../profile/profile.php" class="btn-cancel-password">
                        <i class="bi bi-arrow-left"></i>
                        Kembali
                    </a>

                    <button type="submit" class="btn-save-password">
                        <i class="bi bi-check2-circle"></i>
                        Simpan Password
                    </button>

                </div>

            </form>

        <?php else: ?>

            <div class="password-success-actions">
                <a href="../profile/profile.php" class="btn-save-password">
                    <i class="bi bi-arrow-left"></i>
                    Kembali ke Profil
                </a>
            </div>

        <?php endif; ?>

    </div>

</div>


<script>
document.querySelectorAll('.toggle-password').forEach(button => {

    button.addEventListener('click', function () {

        const inputId = this.dataset.target;
        const input = document.getElementById(inputId);
        const icon = this.querySelector('i');

        const isPassword = input.type === 'password';

        input.type = isPassword ? 'text' : 'password';

        icon.classList.toggle('bi-eye', !isPassword);
        icon.classList.toggle('bi-eye-slash', isPassword);

        this.setAttribute(
            'aria-label',
            isPassword ? 'Sembunyikan password' : 'Tampilkan password'
        );

    });

});
</script>

<?php require_once '../includes/footer.php'; ?>
