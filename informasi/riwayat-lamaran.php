<?php
session_start();
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['mahasiswa'])) {
    header('Location: ../auth/login.php');
    exit;
}

require_once '../includes/koneksi.php';

// Tentukan tab aktif (default ke 'lamaran' jika tidak ada di URL)
$tab = isset($_GET['tab']) ? $_GET['tab'] : 'lamaran';

$page_title = ($tab === 'tim' ? "Riwayat Pembuatan Tim" : "Riwayat Lamaran") . " | TEMUIN";
require_once '../includes/header.php';

$userId = (int) $_SESSION['user_id'];
$user_id = $_SESSION['user_id'];
$riwayat_lamaran = [];
$riwayat_tim = [];
$error_msg = null;
$errorMsg = '';
$successMsg = '';

try {
    if ($tab === 'tim') {
        // Logika untuk mengambil data riwayat pembuatan tim (dimana user sebagai ketua)
        $stmt = $pdo->prepare("
            SELECT t.*, 
                   (SELECT COUNT(*) FROM lamaran_anggota WHERE tim_id = t.id) AS total_pelamar,
                   (SELECT COUNT(*) FROM lamaran_anggota WHERE tim_id = t.id AND status = 'diterima') AS total_diterima
            FROM tim_lomba t
            WHERE t.ketua_id = ?
            ORDER BY t.created_at DESC
        ");
        $stmt->execute([$user_id]);
        $riwayat_tim = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        //  Ambil daftar riwayat lamaran beserta data tim dan nomor WhatsApp ketua
        $stmt = $pdo->prepare("
            SELECT l.*, t.kategori, t.nama_lomba, t.nama_tim, t.status_tim, u.nama AS nama_ketua, u.no_wa AS whatsapp_ketua 
            FROM lamaran_anggota l
            JOIN tim_lomba t ON l.tim_id = t.id
            JOIN users u ON t.ketua_id = u.id
            WHERE l.kandidat_id = ?
            ORDER BY l.created_at DESC
        ");
        $stmt->execute([$user_id]);
        $riwayat_lamaran = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

} catch (PDOException $e) {
    $error_msg = "Gagal memuat data: " . $e->getMessage();
}

// 5. Ambil riwayat pengajuan bimbingan milik tim mahasiswa ini
$riwayatPengajuan = [];
try {
    $stmtRiwayat = $pdo->prepare("
        SELECT
            pb.id,
            pb.proposal,
            pb.status,
            pb.created_at,
            tl.nama_tim,
            tl.nama_lomba,
            ud.nama AS nama_dosen,
            ud.no_wa AS whatsapp_dosen
        FROM pengajuan_bimbingan pb
        JOIN tim_lomba tl ON pb.tim_id = tl.id
        LEFT JOIN users ud ON pb.dosen_id = ud.id
        WHERE tl.ketua_id = :ketua_id
        ORDER BY pb.created_at DESC
    ");
    $stmtRiwayat->execute([':ketua_id' => $userId]);
    $riwayatPengajuan = $stmtRiwayat->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $errorMsg = $errorMsg ?: "Gagal memuat riwayat pengajuan: " . $e->getMessage();
}
?>

<link rel="stylesheet" href="../assets/css/components.css">
<link rel="stylesheet" href="../assets/css/pages/tim.css">
<link rel="stylesheet" href="../assets/css/pages/riwayat.css">
<link rel="stylesheet" href="../assets/css/global.css">

<?php if ($errorMsg !== ''): ?>
    <div class="alert alert-danger" role="alert">
        <?= htmlspecialchars($errorMsg) ?>
    </div>
<?php elseif ($successMsg !== ''): ?>
    <div class="alert alert-success" role="alert">
        <?= htmlspecialchars($successMsg) ?>
    </div>
<?php endif; ?>

<div class="page-head">
        <div class="page-title-riwayat">
        <h1><?= $tab === 'tim' ? 'Riwayat Pembuatan Tim' : 'Riwayat Lamaran Tim' ?></h1>
        <p><?= $tab === 'tim' ? 'Kelola dan pantau tim lomba yang telah kamu bentuk.' : 'Kelola dan pantau status lamaran yang telah kamu kirimkan ke berbagai tim lomba.' ?></p>
        </div>
        
    <!-- Toggle Switch / Tab Navigation -->
    <div class="toggle-switch-container">
        <a href="?tab=lamaran" class="toggle-btn <?= $tab === 'lamaran' ? 'active' : '' ?>">Riwayat Lamaran</a>
        <a href="?tab=tim" class="toggle-btn <?= $tab === 'tim' ? 'active' : '' ?>">Riwayat Pembuatan Tim</a>
    </div>
    </div>

<div class="riwayat-container">
    <?php if (isset($error_msg)): ?>
        <div style="padding: 12px; background: #fee2e2; color: #dc2626; border-radius: 8px; margin-bottom: 16px;">
            <?= htmlspecialchars($error_msg) ?>
        </div>
    <?php endif; ?>

    <?php if ($tab === 'tim'): ?>
        <?php if (!empty($riwayat_tim)): ?>
        <div class="btn-management" style="margin-bottom: 16px; justify-content: flex-end; display: flex;">
        <a href="../tim/buat-tim.php" class="btn btn-navy" style="padding: 8px 12px; font-size: 13px;">Buat Tim Baru</a>
     </div>
            <div class="table-responsive">
                <table class="riwayat-table">
                    <thead>
                        <tr>
                            <th>Nama Tim & Lomba</th>
                            <th>Kategori</th>
                            <th>Status Tim</th>
                            <th>Total Pelamar</th>
                            <th>Tanggal Dibuat</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($riwayat_tim as $tim): ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($tim['nama_tim']) ?></strong><br>
                                    <small style="color: #64748b;"><?= htmlspecialchars($tim['nama_lomba']) ?></small>
                                </td>
                                <td><span class="badge badge-blue"><?= htmlspecialchars($tim['kategori']) ?></span></td>
                                <td>
                                    <span class="badge-status <?= strtolower(trim($tim['status_tim'])) === 'open' ? 'status-diterima' : 'status-ditolak' ?>">
                                        <?= htmlspecialchars($tim['status_tim']) ?>
                                    </span>
                                </td>
                                <td><?= $tim['total_pelamar'] ?> Pelamar (<?= $tim['total_diterima'] ?> Diterima)</td>
                                <td><?= date('d M Y', strtotime($tim['created_at'])) ?></td>
                                <td>
                                    <a href="../tim/kelola-tim.php?id=<?= $tim['id'] ?>" class="btn-action btn-navy">Kelola Tim</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="table-card" style="margin-top: 24px;">
    <div class="table-card-header">
        <h3 class="table-card-title">Riwayat Pengajuan Bimbingan</h3>
        <span class="table-card-count"><?= count($riwayatPengajuan) ?> Pengajuan</span>
    </div>

    <div class="table-responsive">
        <table class="table-admin">
            <thead>
                <tr>
                    <th>Nama Tim & Nama Lomba</th>
                    <th>Dosen Pembimbing</th>
                    <th>Proposal</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($riwayatPengajuan) > 0): ?>

                    <?php foreach ($riwayatPengajuan as $row):
                        $st = strtolower(trim((string) ($row['status'] ?? 'menunggu')));
                        $prop = trim((string) ($row['proposal'] ?? ''));
                        $wa_dosen = trim((string) ($row['whatsapp_dosen'] ?? ''));

                        // Format nomor WhatsApp Dosen
                        $wa_raw = preg_replace('/[^0-9]/', '', $wa_dosen);
                        if (substr($wa_raw, 0, 1) === '0') {
                            $wa_dosen = '62' . substr($wa_raw, 1);
                        } else {
                            $wa_dosen = $wa_raw;
                        }

                        $pesan = "Halo Pak/Bu " . ($row['nama_dosen'] ?? '') . ",\n"
                            . " saya melihat pengajuan bimbingan saya diterima, saya mengucapkan Terima kasih" . "\n"
                            . " Izin melanjutkan diskusi teknisnya ya Pak/Bu.";

                        $link_wa = !empty($wa_dosen) 
                        ? "https://wa.me/{$wa_dosen}?text=" . urldecode($pesan) : '#';
                        
                    ?>
                        <tr>
                            <td>
                                <b><?= htmlspecialchars($row['nama_tim']) ?></b><br>
                                <small style="color: #666;"><?= htmlspecialchars($row['nama_lomba']) ?></small>
                            </td>
                            <td><?= htmlspecialchars($row['nama_dosen'] ?? '-') ?></td>
                            <td>
                                <?php if (filter_var($prop, FILTER_VALIDATE_URL)): ?>
                                    <a href="<?= htmlspecialchars($prop) ?>" target="_blank" rel="noopener noreferrer" class="btn-link">
                                        Lihat Proposal
                                    </a>
                                <?php else: ?>
                                    <?= htmlspecialchars($prop) ?>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($st === 'diterima'): ?>
                                    <span class="badge badge-green">Diterima</span>
                                <?php elseif ($st === 'ditolak'): ?>
                                    <span class="badge">Ditolak</span>
                                <?php else: ?>
                                    <span class="badge badge-blue">Menunggu</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                    <?php if ($st === 'diterima' && !empty($wa_dosen)): ?>
                                        <a href="<?= htmlspecialchars($link_wa, ENT_QUOTES, 'UTF-8') ?>" 
                                        target="_blank" rel="noopener noreferrer" 
                                        class="bgn-action btn-wa" 
                                        style="padding: 6px 12px; border-radius: 6px; font-size: 12px; text-decoration: none; font-weight: 500; display: inline-block; background: #25d366; color: #fff;">
                                        Chat WhatsApp</a>
                                    <?php endif; ?>                            
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" style="text-align: center; padding: 20px; color: #666;">
                            Belum ada pengajuan bimbingan yang dikirim.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
        <?php else: ?>
            <div class="empty-state">
                <p>Anda belum pernah membuat atau membentuk tim lomba.</p>
                <a href="../tim/buat-tim.php" class="btn btn-navy" style="padding: 10px 16px; display: inline-block;">Buat Tim Baru Sekarang</a>
            </div>
        <?php endif; ?>

    <?php else: ?>
        <?php if (!empty($riwayat_lamaran)): ?>
            <div class="table-responsive">
                <table class="riwayat-table">
                    <thead>
                        <tr>
                            <th>Informasi</th>
                            <th>Posisi</th>
                            <th>Ketua Tim</th>
                            <th>Tanggal Kirim</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($riwayat_lamaran as $lamaran): ?>
                            <?php 
                                $status = strtolower($lamaran['status']);

                                // Format nomor WhatsApp Ketua Tim
                                $wa_raw = preg_replace('/[^0-9]/', '', $lamaran['whatsapp_ketua'] ?? '');
                                if (substr($wa_raw, 0, 1) === '0') {
                                    $wa_ketua = '62' . substr($wa_raw, 1);
                                } else {
                                    $wa_ketua = $wa_raw;
                                }

                                $pesan = "Halo kak " . $lamaran['nama_ketua'] . ",\n"
                                . " saya melihat lamaran saya diterima di tim " . $lamaran['nama_tim'] . "\n"
                                . " Boleh lanjut diskusi teknisnya?";

                                $link_wa = !empty($wa_ketua) 
                                ? "https://wa.me/{$wa_ketua}?text=" . urldecode($pesan) : '#';
                            ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($lamaran['nama_tim']) ?></strong><br>
                                    <small style="color: #64748b;"><?= htmlspecialchars($lamaran['nama_lomba']) ?></small>
                                </td>
                                <td><span class="badge badge-blue"><?= htmlspecialchars($lamaran['posisi_dilamar']) ?></span></td>
                                <td><?= htmlspecialchars($lamaran['nama_ketua']) ?></td>
                                <td><?= date('d M Y', strtotime($lamaran['created_at'])) ?></td>
                                <td>
                                    <?php if ($status === 'diterima'): ?>
                                        <span class="badge-status status-diterima">Diterima🎉</span>
                                    <?php elseif ($status === 'ditolak'): ?>
                                        <span class="badge-status status-ditolak">Ditolak</span>
                                    <?php else: ?>
                                        <span class="badge-status status-pending">Menunggu</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($status === 'diterima' && !empty($wa_ketua)): ?>
                                        <a href="<?= htmlspecialchars($link_wa, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="bgn-action btn-wa" style="padding: 6px 12px; border-radius: 6px; font-size: 12px; text-decoration: none; font-weight: 500; display: inline-block; background: #25d366; color: #fff;">Chat WhatsApp</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <p>Anda belum pernah mengirim lamaran ke tim manapun.</p>
                <a href="../tim/list-tim.php" class="btn btn-navy" style="padding: 10px 16px; display: inline-block;">Cari Tim yang Membuka Lowongan</a>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>