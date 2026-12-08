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

$id = (int) ($_POST['id'] ?? 0); // users.id, dikirim dari edit-user.php

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	// Ambil data lama dari database (jangan percaya data dari form)
	$stmt = $pdo->prepare('SELECT id, role FROM users WHERE id = ?');
	$stmt->execute([$id]);
	$lama = $stmt->fetch(PDO::FETCH_ASSOC);

	$nama = trim($_POST['nama'] ?? '');
	$email = trim($_POST['email'] ?? '');
	$password = $_POST['password'] ?? ''; // opsional, kosong = tidak diganti
	$role = trim($_POST['role'] ?? '');
	$no_wa = trim($_POST['no_wa'] ?? '');

	// Email boleh sama dengan miliknya sendiri, tapi tidak boleh dipakai user lain
	$cek = $pdo->prepare('SELECT 1 FROM users WHERE email = ? AND id <> ?');
	$cek->execute([$email, $id]);
	$email_dipakai = (bool) $cek->fetchColumn();

	if (!$lama) {
		$error_message = 'Data pengguna tidak ditemukan.';
	} elseif ($nama === '' || $email === '' || $role === '' || $no_wa === '') {
		$error_message = 'Semua field wajib diisi (kecuali password).';
	} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
		$error_message = 'Format email tidak valid.';
	} elseif ($email_dipakai) {
		$error_message = 'Email sudah dipakai akun lain.';
	} elseif ($password !== '' && strlen($password) < 8) {
		$error_message = 'Password baru minimal 8 karakter.';
	} elseif (!in_array($role, $role_options, true)) {
		$error_message = 'Role yang dipilih tidak valid.';
	} elseif ($id === (int) $_SESSION['user_id'] && $role !== 'admin') {
		// Supaya admin tidak mengunci dirinya sendiri dari halaman admin
		$error_message = 'Anda tidak dapat mengubah role akun Anda sendiri.';
	} else {
		try {
			if ($password !== '') {
				$stmt = $pdo->prepare('UPDATE users SET nama = ?, email = ?, role = ?, no_wa = ?, password = ? WHERE id = ?');
				$stmt->execute([$nama, $email, $role, $no_wa, password_hash($password, PASSWORD_DEFAULT), $id]);
			} else {
				$stmt = $pdo->prepare('UPDATE users SET nama = ?, email = ?, role = ?, no_wa = ? WHERE id = ?');
				$stmt->execute([$nama, $email, $role, $no_wa, $id]);
			}

			// Kalau admin mengedit akunnya sendiri, perbarui juga data di session
			if ($id === (int) $_SESSION['user_id']) {
				$_SESSION['nama'] = $nama;
			}

			$_SESSION['success'] = 'Data pengguna berhasil diperbarui.';
			header('Location: kelola-user.php');
			exit;
		} catch (PDOException $e) {
			$error_message = 'Data pengguna gagal diperbarui.';
		}
	}
}

// Sampai di sini berarti ada error (atau bukan POST) -> kembali ke form edit
$_SESSION['error'] = $error_message !== '' ? $error_message : 'Permintaan tidak valid.';
header('Location: ' . ($id > 0 ? "edit-user.php?id=$id" : 'kelola-user.php'));
exit;