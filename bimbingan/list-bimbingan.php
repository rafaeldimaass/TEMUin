
<?php
session_start();

if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'dosen'
) {
    header('Location: ../auth/login.php');
    exit;
}

require_once __DIR__ . '/../includes/koneksi.php';

$dosenId = $_SESSION['user_id'];
$page_title = "Tim Bimbingan Saya | TEMUin";

try {
    $stmt = $pdo->prepare("
        SELECT
            tl.id,
            tl.nama_tim,
            tl.nama_lomba,
            tl.kategori,
            tl.status_tim,
            tl.created_at,
            pb.created_at AS tanggal_diterima
        FROM pengajuan_bimbingan pb
        JOIN tim_lomba tl ON tl.id = pb.tim_id
        WHERE pb.dosen_id = :dosen_id
          AND LOWER(TRIM(pb.status)) = 'diterima'
        ORDER BY pb.created_at DESC
    ");

    $stmt->execute([
        ':dosen_id' => $dosenId
    ]);

    $daftarTim = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log($e->getMessage());
    $daftarTim = [];
    $errorMsg = "Gagal memuat daftar tim bimbingan.";
}

require_once __DIR__ . '/../includes/header.php';
?>

<link rel="stylesheet" href="../assets/css/components.css">
<link rel="stylesheet" href="../assets/css/pages/tim.css">

<div class="page-head">
    <div>
        <h1>Tim Bimbingan Saya</h1>
        <p>Daftar tim yang telah memilih Anda sebagai dosen pembimbing dan pengajuannya telah diterima.</p>
    </div>

    <a href="../user-dosen/list-bimbingan.php"
       class="btn btn-navy" style="font-size: 13px;">
        Kembali ke Pengajuan
    </a>
</div>

<?php if (!empty($errorMsg)): ?>

    <div class="alert alert-danger">
        <?= htmlspecialchars($errorMsg) ?>
    </div>

<?php endif; ?>

<div class="table-card">

    <div class="table-card-header">
        <h3 class="table-card-title">
            Daftar Tim Bimbingan
        </h3>

        <span class="table-card-count">
            <?= count($daftarTim) ?> Tim
        </span>
    </div>

    <div class="table-responsive">
        <table class="table-admin">

            <thead>
                <tr>
                    <th>No.</th>
                    <th>Nama Tim</th>
                    <th>Kompetisi</th>
                    <th>Kategori</th>
                    <th>Status Tim</th>
                    <th>Tanggal Pengajuan</th>
                </tr>
            </thead>

            <tbody>

                <?php if (empty($daftarTim)): ?>

                    <tr>
                        <td colspan="6"
                            style="text-align:center; padding:25px;">
                            Belum ada tim yang menjadi bimbingan Anda.
                        </td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($daftarTim as $index => $tim): ?>

                        <tr>
                            <td><?= $index + 1 ?></td>

                            <td>
                                <strong>
                                    <?= htmlspecialchars($tim['nama_tim'] ?? '-') ?>
                                </strong>
                            </td>

                            <td>
                                <?= htmlspecialchars($tim['nama_lomba'] ?? '-') ?>
                            </td>

                            <td>
                                <span class="badge badge-blue">
                                    <?= htmlspecialchars($tim['kategori'] ?? '-') ?>
                                </span>
                            </td>

                            <td>
                                <span class="badge <?= strtolower($tim['status_tim'] ?? '') === 'open' ? 'badge-green' : 'badge-blue' ?>">
                                    <?= htmlspecialchars($tim['status_tim'] ?? '-') ?>
                                </span>
                            </td>

                            <td>
                                <?= !empty($tim['tanggal_diterima'])
                                    ? date('d-m-Y', strtotime($tim['tanggal_diterima']))
                                    : '-' ?>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

            </tbody>
        </table>
    </div>

</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
