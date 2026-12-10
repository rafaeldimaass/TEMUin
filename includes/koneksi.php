
 <?php
$host = "localhost";
$port = "5432";
$db   = "ISI DB SENDIRI";
$user = "postgres";
$pass = "ISI PASSWORD SENDIRI"; 
date_default_timezone_set('Asia/Jakarta');


try {
    $pdo = new PDO("pgsql:host=$host;port=$port;dbname=$db", $user, $pass);
    // Set error mode PDO ke exception
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("SET TIME ZONE 'Asia/Jakarta'");
} catch (PDOException $e) {
    die("Koneksi database PostgreSQL gagal: " . $e->getMessage());
}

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
?>