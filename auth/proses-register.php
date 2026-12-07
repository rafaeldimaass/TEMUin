<?php
session_start();

require_once '../includes/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: register.php');
    exit;
}

$nama = trim($_POST['nama'] ?? '');
$email = strtolower(trim($_POST['email'] ?? ''));
$password = $_POST['password'] ?? '';
$confirmPassword = $_POST['confirm_password'] ?? $password;

// Registrasi mandiri hanya diperbolehkan untuk mahasiswa
$role = 'mahasiswa';


$_SESSION['register_old'] = [
    'nama' => $nama,
    'email' => $email,
];

if ($nama === '' || $email === '' || $password === '') {
    $_SESSION['register_error'] = 'Semua field wajib diisi.';
    header('Location: register.php');
    exit;
}

if (mb_strlen($nama) < 2) {
    $_SESSION['register_error'] = 'Nama minimal 2 karakter.';
    header('Location: register.php');
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['register_error'] = 'Format email tidak valid.';
    header('Location: register.php');
    exit;
}

if (strlen($password) < 8) {
    $_SESSION['register_error'] = 'Password minimal 8 karakter.';
    header('Location: register.php');
    exit;
}

if ($password !== $confirmPassword) {
    $_SESSION['register_error'] = 'Konfirmasi password tidak sesuai.';
    header('Location: register.php');
    exit;
}

// koneksi manual kuhapus, soalnya udah require diatas

try {

    $cek = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $cek->execute([':email' => $email]);

    if ($cek->fetch()) {
        $_SESSION['register_error'] = 'Email sudah terdaftar.';
        header('Location: register.php');
        exit;
    }

    // efisiensi kode aja, maksa role jadi mahasiswa
    
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    $pdo->beginTransaction();

    $stmt = $pdo->prepare("INSERT INTO users (nama, email, password, role) VALUES (:nama, :email, :password, 'mahasiswa')");

    $stmt->execute([':nama' => $nama, ':email' => $email, ':password' => $hashedPassword,]);

    $pdo->commit();

    $_SESSION['register_success'] = 'Registrasi berhasil. Silakan login.';
    unset($_SESSION['register_old']);

    header('Location: login.php');
    exit;

} catch (PDOException $e) {
    // Batalkan transaksi jika terjadi error, tambahin rollback
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());
    $_SESSION['register_error'] = 'Registrasi gagal. Silakan coba lagi.';
    header('Location: register.php');
    exit;
}
