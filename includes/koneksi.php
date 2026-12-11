<?php
/**
 * Koneksi database TEMUin
 * - Di Railway: dibaca dari environment variable DATABASE_URL
 * - Di laptop: dibaca dari includes/config.local.php (tidak ikut di-push)
 */
date_default_timezone_set('Asia/Jakarta');

$databaseUrl = getenv('DATABASE_URL');

if ($databaseUrl) {
    $db   = parse_url($databaseUrl);
    $host = $db['host'];
    $port = $db['port'] ?? 5432;
    $user = urldecode($db['user']);
    $pass = urldecode($db['pass'] ?? '');
    $name = ltrim($db['path'], '/');
} else {
    $configLokal = __DIR__ . '/config.local.php';
    if (!file_exists($configLokal)) {
        die('File includes/config.local.php belum dibuat. Salin dari config.local.example.php lalu isi data database lokal.');
    }
    $cfg  = require $configLokal;
    $host = $cfg['host'];
    $port = $cfg['port'];
    $user = $cfg['user'];
    $pass = $cfg['pass'];
    $name = $cfg['name'];
}

try {
    $pdo = new PDO("pgsql:host=$host;port=$port;dbname=$name", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("SET TIME ZONE 'Asia/Jakarta'");
} catch (PDOException $e) {
    error_log($e->getMessage());
    die('Koneksi database gagal. Silakan coba beberapa saat lagi.');
}

// Pastikan folder upload ada (penting saat folder upload memakai Volume Railway yang awalnya kosong)
foreach (['poster', 'profile', 'tim'] as $folderUpload) {
    $path = __DIR__ . '/../assets/uploads/' . $folderUpload;
    if (!is_dir($path)) {
        @mkdir($path, 0755, true);
    }
}

/**
 * Sinkronkan status tim (open/closed) berdasarkan jumlah anggota yang sudah diterima.
 */
function sinkronkanStatusTim(PDO $pdo, int $timId): array
{
    // Ambil kuota kebutuhan & status saat ini dari tabel tim_lomba
    $stmtTim = $pdo->prepare("SELECT jumlah_anggota, status_tim FROM tim_lomba WHERE id = ? LIMIT 1");
    $stmtTim->execute([$timId]);
    $tim = $stmtTim->fetch(PDO::FETCH_ASSOC);

    if (!$tim) {
        return ['status' => 'closed', 'diterima' => 0, 'kuota' => 0];
    }

    // Jangan ubah otomatis jika tim di-banned oleh admin
    if (strtolower((string)$tim['status_tim']) === 'banned') {
        return ['status' => 'banned', 'diterima' => 0, 'kuota' => (int)$tim['jumlah_anggota']];
    }

    // Hitung jumlah pelamar yang sudah diterima
    $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM lamaran_anggota WHERE tim_id = ? AND LOWER(status) = 'diterima'");
    $stmtCount->execute([$timId]);
    $jumlahDiterima = (int) $stmtCount->fetchColumn();
    $kuota = (int) $tim['jumlah_anggota'];

    // Tentukan status baru: penuh -> 'closed', masih ada slot -> 'open'
    $statusBaru = ($jumlahDiterima >= $kuota) ? 'closed' : 'open';

    if (strtolower((string)$tim['status_tim']) !== $statusBaru) {
        $stmtUpd = $pdo->prepare("UPDATE tim_lomba SET status_tim = ? WHERE id = ?");
        $stmtUpd->execute([$statusBaru, $timId]);
    }

    return [
        'status'   => $statusBaru,
        'diterima' => $jumlahDiterima,
        'kuota'    => $kuota
    ];
}