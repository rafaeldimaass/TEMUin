<?php
session_start();
require_once '../includes/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'mahasiswa') {
    header('Location: ../auth/login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: kelola-tim.php');
    exit;
}

$lamaran_id  = (int) ($_POST['lamaran_id'] ?? 0);
$tim_id      = (int) ($_POST['tim_id'] ?? 0);
$kandidat_id = (int) ($_POST['user_id'] ?? 0);
$posisi      = trim($_POST['posisi'] ?? '');
$status_baru = strtolower(trim($_POST['status_baru'] ?? 'pending'));

if ($lamaran_id <= 0 || $tim_id <= 0) {
    $_SESSION['error'] = 'Data lamaran tidak lengkap.';
    header('Location: kelola-tim.php');
    exit;
}

if (!in_array($status_baru, ['pending', 'diterima', 'ditolak'], true)) {
    $_SESSION['error'] = 'Status tidak valid.';
    header('Location: kelola-tim.php');
    exit;
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("SELECT id, ketua_id, jumlah_anggota FROM tim_lomba WHERE id = ? FOR UPDATE");
    $stmt->execute([$tim_id]);
    $tim = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$tim || (int) $tim['ketua_id'] !== (int) $_SESSION['user_id']) {
        throw new Exception('Tim tidak ditemukan atau kamu bukan ketua tim.');
    }

    // FIX: Gunakan kandidat_id dan ambil posisi_dilamar asli dari database
    $stmtLama = $pdo->prepare("SELECT status, kandidat_id, posisi_dilamar FROM lamaran_anggota WHERE id = ? AND tim_id = ? FOR UPDATE");
    $stmtLama->execute([$lamaran_id, $tim_id]);
    $lamaran = $stmtLama->fetch(PDO::FETCH_ASSOC);

    if (!$lamaran) {
        throw new Exception('Lamaran tidak ditemukan.');
    }

    $kandidat_database = (int) $lamaran['kandidat_id'];
    $posisi_asli       = trim((string) $lamaran['posisi_dilamar']);
    $lamaranLama       = strtolower(trim((string) $lamaran['status']));

    if ($kandidat_id > 0 && $kandidat_id !== $kandidat_database) {
        throw new Exception('Kandidat tidak sesuai dengan lamaran.');
    }

    if ($lamaranLama !== 'diterima' && $status_baru === 'diterima') {
        // 1. Cek kuota total tim
        $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM lamaran_anggota WHERE tim_id = ? AND LOWER(status) = 'diterima'");
        $stmtCount->execute([$tim_id]);
        $jumlahDiterima = (int) $stmtCount->fetchColumn();

        if ($jumlahDiterima >= (int) $tim['jumlah_anggota']) {
            throw new Exception('Kuota tim sudah penuh. Tidak bisa menerima anggota baru.');
        }

        // 2. Cek apakah posisi yang dilamar ini sudah terisi oleh pelamar lain yang diterima
        $stmtPosisi = $pdo->prepare("
            SELECT COUNT(*) FROM lamaran_anggota 
            WHERE tim_id = ? AND id <> ? AND LOWER(status) = 'diterima' AND TRIM(LOWER(posisi_dilamar)) = TRIM(LOWER(?))
        ");
        $stmtPosisi->execute([$tim_id, $lamaran_id, $posisi_asli]);
        if ((int) $stmtPosisi->fetchColumn() > 0) {
            throw new Exception("Posisi '$posisi_asli' sudah terisi oleh anggota lain yang diterima.");
        }
    }

    // Update status lamaran
    $stmtUpdate = $pdo->prepare("UPDATE lamaran_anggota SET status = ? WHERE id = ? AND tim_id = ? AND kandidat_id = ?");
    $stmtUpdate->execute([$status_baru, $lamaran_id, $tim_id, $kandidat_database]);

    // Sinkronkan ke anggota_tim
    if ($status_baru === 'diterima') {
        $stmtCek = $pdo->prepare("SELECT id FROM anggota_tim WHERE tim_id = ? AND user_id = ?");
        $stmtCek->execute([$tim_id, $kandidat_database]);
        if ($stmtCek->fetchColumn() === false) {
            $stmtInsert = $pdo->prepare("INSERT INTO anggota_tim (tim_id, user_id, peran_di_tim, bergabung_pada) VALUES (?, ?, ?, NOW())");
            $stmtInsert->execute([$tim_id, $kandidat_database, $posisi_asli]);
        } else {
            $stmtPerbarui = $pdo->prepare("UPDATE anggota_tim SET peran_di_tim = ? WHERE tim_id = ? AND user_id = ?");
            $stmtPerbarui->execute([$posisi_asli, $tim_id, $kandidat_database]);
        }
    } else {
        $stmtDelete = $pdo->prepare("DELETE FROM anggota_tim WHERE tim_id = ? AND user_id = ?");
        $stmtDelete->execute([$tim_id, $kandidat_database]);
    }

    // Sinkronkan status_tim (open/closed)
    $hasil = sinkronkanStatusTim($pdo, $tim_id);

    $pdo->commit();

    if ($hasil['status'] === 'closed') {
        $_SESSION['success'] = "Status pelamar diperbarui. Kuota tim terpenuhi ({$hasil['diterima']}/{$hasil['kuota']}), lowongan otomatis DITUTUP.";
    } else {
        $_SESSION['success'] = "Status pelamar berhasil diperbarui ({$hasil['diterima']}/{$hasil['kuota']} anggota diterima).";
    }
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $_SESSION['error'] = $e->getMessage();
}

header('Location: kelola-tim.php');
exit;