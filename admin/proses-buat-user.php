<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

require_once '../includes/koneksi.php';

$role_options = ['mahasiswa', 'dosen', 'admin'];

$error_message = $_SESSION['error'] ?? '';
unset($_SESSION['error']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$nama = trim($_POST['nama'] ?? '');
	$email = trim($_POST['email'] ?? '');
	$password = $_POST['password'] ?? '';
	$role = trim($_POST['role'] ?? '');
	$no_wa = trim($_POST['no_wa'] ?? '');

	if ($nama === '' || $email === '' || $password === '' || $role === '' || $no_wa === '') {
		$error_message = 'Semua field wajib diisi.';
	} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
		$error_message = 'Format email tidak valid.';
	} elseif (strlen($password) < 8) {
		$error_message = 'Password harus terdiri dari minimal 8 karakter.';
	} elseif (!in_array($role, $role_options, true)) {
		$error_message = 'Role yang dipilih tidak valid.';
	} else {
		try {
			$stmt = $pdo->prepare('INSERT INTO users (nama, email, password, role, no_wa) VALUES (?, ?, ?, ?, ?)');
			$stmt->execute([$nama, $email, password_hash($password, PASSWORD_DEFAULT), $role, $no_wa]);

			$_SESSION['success'] = 'Pengguna berhasil ditambahkan.';
			header('Location: kelola-user.php');
			exit;
		} catch (PDOException $e) {
			$error_message = 'Data pengguna gagal disimpan. Pastikan email belum digunakan.';
		}
	}
}

// Sampai di sini berarti ada error (atau bukan POST) -> kembali ke form
$_SESSION['error'] = $error_message !== '' ? $error_message : 'Permintaan tidak valid.';
header('Location: buat-user.php');
exit;