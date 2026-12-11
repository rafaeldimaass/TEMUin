<?php
session_start();
require_once __DIR__ . '/../includes/koneksi.php';

$role = $_SESSION['role'] ?? '';
if (!isset($_SESSION['user_id']) || !in_array($role, ['mahasiswa', 'admin'], true)) {
    header('Location: ../auth/login.php');
    exit;
}

$isAdmin        = ($role === 'admin');
$userId         = (int) $_SESSION['user_id'];
$halamanKembali = $isAdmin ? 'data-tim.php' : 'kelola-tim.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: $halamanKembali");
    exit;
}

$aksi = trim($_POST['aksi'] ?? '');

/**
 * Helper upload gambar tim ke assets/uploads/tim/
 * Mengembalikan path relatif ('assets/uploads/tim/...') atau null jika gagal.
 */
function uploadGambarTim(array $file): ?string
{
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        return null;
    }

    $ext = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'webp'];
    if (!in_array($ext, $allowed, true)) {
        throw new RuntimeException('Format gambar harus JPG, JPEG, PNG, atau WEBP.');
    }

    $folder   = __DIR__ . '/../assets/uploads/tim/';
    $namaFile = md5(time() . ($file['name'] ?? '')) . '.' . $ext;

    if (!is_dir($folder) && !mkdir($folder, 0755, true)) {
        throw new RuntimeException('Gagal membuat folder upload gambar.');
    }

    if (!move_uploaded_file($file['tmp_name'], $folder . $namaFile)) {
        throw new RuntimeException('Gagal mengunggah file gambar.');
    }

    return 'assets/uploads/tim/' . $namaFile;
}

/**
 * Helper hapus file gambar lama berdasarkan path relatif di database
 */
function hapusGambarLama(?string $pathRelatif): void
{
    if (empty($pathRelatif)) {
        return;
    }
    $pathFile = __DIR__ . '/../assets/uploads/tim/' . basename($pathRelatif);
    if (is_file($pathFile)) {
        @unlink($pathFile);
    }
}

try {
    switch ($aksi) {
        // ============================================================
        // 1. BUAT TIM BARU
        // ============================================================
        case 'buat':
            if ($role !== 'mahasiswa') {
                $_SESSION['error'] = 'Hanya mahasiswa yang dapat membuat tim lomba.';
                header('Location: buat-tim.php');
                exit;
            }

            $nama_lomba        = trim($_POST['nama-lomba'] ?? '');
            $lomba_id          = (int) ($_POST['lomba_id'] ?? 0);
            $kategori          = trim($_POST['kategori'] ?? '');
            $deskripsi         = trim($_POST['deskripsi-tim'] ?? '');
            $skills_dibutuhkan = trim($_POST['skills_dibutuhkan'] ?? '');
            $nama_tim          = trim($_POST['nama-tim'] ?? '');
            $jumlah_anggota    = (int) ($_POST['jumlah-anggota'] ?? 0);
            $tanggal_penutupan = trim($_POST['tanggal-penutupan'] ?? '');
            $status_tim        = 'open';

            if ($nama_lomba === '' || $nama_tim === '' || $jumlah_anggota < 1 || $tanggal_penutupan === '') {
                $_SESSION['error'] = 'Semua field wajib harus diisi!';
                header('Location: buat-tim.php');
                exit;
            }

            if ($lomba_id > 0) {
                $stmtLomba = $pdo->prepare(
                    'SELECT id, judul, kategori, tanggal_penutupan
                     FROM info_lomba
                     WHERE id = ?
                     LIMIT 1'
                );
                $stmtLomba->execute([$lomba_id]);
                $lombaDipilih = $stmtLomba->fetch(PDO::FETCH_ASSOC);

                if (!$lombaDipilih) {
                    $_SESSION['error'] = 'Lomba yang dipilih tidak ditemukan.';
                    header('Location: buat-tim.php');
                    exit;
                }

                $nama_lomba = $lombaDipilih['judul'];
                if (empty($kategori)) {
                    $kategori = $lombaDipilih['kategori'];
                }
            }

            $gambar = isset($_FILES['tim-img']) ? uploadGambarTim($_FILES['tim-img']) : null;

            $sql = "INSERT INTO tim_lomba (
                        ketua_id,
                        lomba_id,
                        nama_lomba,
                        nama_tim,
                        kategori,
                        deskripsi,
                        status_tim,
                        gambar,
                        skills_dibutuhkan,
                        jumlah_anggota,
                        tanggal_penutupan,
                        created_at
                    ) VALUES (
                        :ketua_id,
                        :lomba_id,
                        :nama_lomba,
                        :nama_tim,
                        :kategori,
                        :deskripsi,
                        :status_tim,
                        :gambar,
                        :skills_dibutuhkan,
                        :jumlah_anggota,
                        :tanggal_penutupan,
                        NOW()
                    )";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':ketua_id'          => $userId,
                ':lomba_id'          => $lomba_id > 0 ? $lomba_id : null,
                ':nama_lomba'        => $nama_lomba,
                ':nama_tim'          => $nama_tim,
                ':kategori'          => $kategori,
                ':deskripsi'         => $deskripsi,
                ':status_tim'        => $status_tim,
                ':gambar'            => $gambar,
                ':skills_dibutuhkan' => $skills_dibutuhkan,
                ':jumlah_anggota'    => $jumlah_anggota,
                ':tanggal_penutupan' => $tanggal_penutupan,
            ]);

            $_SESSION['success'] = 'Tim berhasil dibuat!';
            header('Location: ../tim/kelola-tim.php');
            exit;

        // ============================================================
        // 2. EDIT INFO TIM
        // ============================================================
        case 'edit':
            $id          = (int) ($_POST['id'] ?? 0);
            $lomba_id    = (int) ($_POST['lomba_id'] ?? 0);
            $halamanEdit = "edit-tim.php?id=$id";

            // BUG DIPERBAIKI: ambil juga status_tim lama agar status lama bisa dipakai untuk logika kuota.
            $stmt = $pdo->prepare('SELECT id, ketua_id, gambar, status_tim FROM tim_lomba WHERE id = ?');
            $stmt->execute([$id]);
            $timLama = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$timLama || (!$isAdmin && (int) $timLama['ketua_id'] !== $userId)) {
                $_SESSION['error'] = 'Tim tidak ditemukan atau kamu tidak berhak mengeditnya.';
                header("Location: $halamanKembali");
                exit;
            }

            $nama_lomba        = trim($_POST['nama-lomba'] ?? '');
            $nama_tim          = trim($_POST['nama-tim'] ?? '');
            $kategori          = trim($_POST['kategori'] ?? '');
            $deskripsi         = trim($_POST['deskripsi-tim'] ?? '');
            $skills_dibutuhkan = trim($_POST['skills_dibutuhkan'] ?? '');
            $jumlah_anggota    = (int) ($_POST['jumlah-anggota'] ?? 0);
            $tanggal_penutupan = trim($_POST['tanggal-penutupan'] ?? '');
            $status_tim        = trim($_POST['status_tim'] ?? 'open');
            $statusValid       = $isAdmin ? ['open', 'closed', 'banned'] : ['open', 'closed'];

            // Hitung anggota yang sudah berstatus diterima saat ini.
            // BUG: $jumlah_anggota sebelumnya dipakai sebelum dideklarasikan, sehingga variabel tidak terdefinisi.
            $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM lamaran_anggota WHERE tim_id = ? AND LOWER(status) = 'diterima'");
            $stmtCount->execute([$id]);
            $sudahDiterima = (int) $stmtCount->fetchColumn();

            if ($jumlah_anggota < $sudahDiterima) {
                $_SESSION['error'] = "Jumlah anggota dibutuhkan minimal $sudahDiterima (sesuai anggota yang sudah diterima).";
                header("Location: $halamanEdit");
                exit;
            }

            // Kuota penuh tetap ditutup, slot kosong otomatis dibuka, kecuali status admin adalah banned.
            if ($status_tim !== 'banned') {
                if ($sudahDiterima >= $jumlah_anggota) {
                    $status_tim = 'closed';
                } elseif ($sudahDiterima < $jumlah_anggota && ($timLama['status_tim'] ?? '') === 'closed') {
                    $status_tim = 'open';
                }
            }

            if ($nama_lomba === '' || $nama_tim === '' || $jumlah_anggota < 1 || $tanggal_penutupan === '') {
                $_SESSION['error'] = 'Semua field wajib harus diisi!';
                header("Location: $halamanEdit");
                exit;
            }

            if (!in_array($kategori, ['Lomba IT', 'Lomba Non IT'], true) || !in_array($status_tim, $statusValid, true)) {
                $_SESSION['error'] = 'Kategori atau status tidak valid.';
                header("Location: $halamanEdit");
                exit;
            }

            $gambar     = $timLama['gambar'];
            $gambarBaru = isset($_FILES['tim-img']) ? uploadGambarTim($_FILES['tim-img']) : null;
            if ($gambarBaru !== null) {
                $gambar = $gambarBaru;
            }

            $stmt = $pdo->prepare(
                'UPDATE tim_lomba
                 SET lomba_id = ?, nama_lomba = ?, nama_tim = ?, kategori = ?, deskripsi = ?, skills_dibutuhkan = ?,
                     jumlah_anggota = ?, tanggal_penutupan = ?, status_tim = ?, gambar = ?
                 WHERE id = ?'
            );
            $stmt->execute([
                $lomba_id > 0 ? $lomba_id : null,
                $nama_lomba,
                $nama_tim,
                $kategori,
                $deskripsi,
                $skills_dibutuhkan,
                $jumlah_anggota,
                $tanggal_penutupan,
                $status_tim,
                $gambar,
                $id,
            ]);

            if ($gambarBaru !== null) {
                hapusGambarLama($timLama['gambar']);
            }

            $_SESSION['success'] = 'Info tim berhasil diperbarui.';
            header("Location: $halamanKembali");
            exit;

        // ============================================================
        // 3. TUTUP / BUKA LOWONGAN TIM
        // ============================================================
        case 'tutup':
        case 'buka':
            $id = (int) ($_POST['id'] ?? $_POST['tim_id'] ?? 0);

            $stmt = $pdo->prepare('SELECT id, ketua_id, status_tim, tanggal_penutupan FROM tim_lomba WHERE id = ?');
            $stmt->execute([$id]);
            $tim = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$tim || (!$isAdmin && (int) $tim['ketua_id'] !== $userId)) {
                $_SESSION['error'] = 'Tim tidak ditemukan atau kamu tidak berhak mengubah status lowongan.';
                header("Location: $halamanKembali");
                exit;
            }

            $today = date('Y-m-d');

            if ($aksi === 'buka') {
                $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM lamaran_anggota WHERE tim_id = ? AND LOWER(status) = 'diterima'");
    $stmtCount->execute([$id]);
    $sudahDiterima = (int) $stmtCount->fetchColumn();

    $stmtKuota = $pdo->prepare("SELECT jumlah_anggota FROM tim_lomba WHERE id = ?");
    $stmtKuota->execute([$id]);
    $kuotaSaatIni = (int) $stmtKuota->fetchColumn();

    if ($sudahDiterima >= $kuotaSaatIni) {
        $_SESSION['error'] = "Kuota tim sudah penuh ($sudahDiterima/$kuotaSaatIni). Tambah jumlah anggota di menu Edit Info Tim untuk membuka kembali lowongan.";
        header("Location: $halamanKembali");
        exit;
    }
                $statusBaru  = 'open';
                $tanggalBaru = (!empty($tim['tanggal_penutupan']) && $tim['tanggal_penutupan'] >= $today)
                    ? $tim['tanggal_penutupan']
                    : date('Y-m-d', strtotime('+7 days'));
                $pesanSukses = 'Lowongan tim berhasil dibuka kembali.';
            } else {
                $statusBaru  = 'closed';
                $tanggalBaru = (empty($tim['tanggal_penutupan']) || $tim['tanggal_penutupan'] > $today)
                    ? $today
                    : $tim['tanggal_penutupan'];
                $pesanSukses = 'Lowongan tim berhasil ditutup.';
            }

            $update = $pdo->prepare(
                'UPDATE tim_lomba SET status_tim = ?, tanggal_penutupan = ? WHERE id = ?'
            );
            $update->execute([$statusBaru, $tanggalBaru, $id]);

            $_SESSION['success'] = $pesanSukses;
            header("Location: $halamanKembali");
            exit;

        default:
            $_SESSION['error'] = 'Aksi tidak dikenali.';
            header("Location: $halamanKembali");
            exit;
    }
} catch (RuntimeException $e) {
    $_SESSION['error'] = $e->getMessage();
    $fallback = ($aksi === 'buat') ? 'buat-tim.php' : (($aksi === 'edit' && !empty($_POST['id'])) ? 'edit-tim.php?id=' . (int) $_POST['id'] : $halamanKembali);
    header("Location: $fallback");
    exit;
} catch (PDOException $e) {
    if (!empty($gambarBaru)) {
        hapusGambarLama($gambarBaru);
    }
    $_SESSION['error'] = 'Terjadi kesalahan database: ' . $e->getMessage();
    $fallback = ($aksi === 'buat') ? 'buat-tim.php' : (($aksi === 'edit' && !empty($_POST['id'])) ? 'edit-tim.php?id=' . (int) $_POST['id'] : $halamanKembali);
    header("Location: $fallback");
    exit;
}