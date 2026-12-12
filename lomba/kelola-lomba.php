<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

require_once '../includes/koneksi.php';
$page_title = "Data Kompetisi";
require_once '../includes/sidebar.php';

$q = trim($_GET['q'] ?? '');


$info_lomba = [];
$error_message = '';

try {
    $query = 'SELECT id, judul, kategori, deskripsi, poster, link_detail, tanggal_penutupan FROM info_lomba';
    $params = [];
    if ($q !== '') {
        $query .= ' WHERE judul LIKE :q';
        $params[':q'] = '%' . $q . '%';
    }

    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $info_lomba = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $info_lomba = [];
    $error_message = "Gagal memuat data: " . $e->getMessage();
}
?>

<link rel="stylesheet" href="../assets/css/components.css">
<link rel="stylesheet" href="../assets/css/pages/admin.css">

<?php if (isset($_SESSION['berhasil'])): ?>
  <div class="alert alert-success" style="padding: 14px 20px; background: #d1fae5; color: #065f46; border: 1px solid #10b981; border-radius: 8px; margin-bottom: 20px; font-weight: 500; display: flex; justify-content: space-between; align-items: center;">
    <span><?= htmlspecialchars($_SESSION['berhasil']) ?></span>
    <button type="button" onclick="this.parentElement.style.display='none';" style="background: none; border: none; font-size: 18px; cursor: pointer; color: #065f46;">&times;</button>
  </div>
  <?php unset($_SESSION['berhasil']); ?>
<?php endif; ?>

<?php if (isset($_SESSION['error'])): ?>
  <div class="alert alert-danger" style="padding: 14px 20px; background: #fee2e2; color: #991b1b; border: 1px solid #ef4444; border-radius: 8px; margin-bottom: 20px; font-weight: 500; display: flex; justify-content: space-between; align-items: center;">
    <span><?= htmlspecialchars($_SESSION['error']) ?></span>
    <button type="button" onclick="this.parentElement.style.display='none';" style="background: none; border: none; font-size: 18px; cursor: pointer; color: #991b1b;">&times;</button>
  </div>
  <?php unset($_SESSION['error']); ?>
<?php endif; ?>

<div class="page-head">
    <div>
        <h1>Data Kompetisi</h1>
        <p>Kelola data kompetisi yang tersedia di sistem.</p>
    </div>
    <div style="display:flex; gap:8px; align-items:center;">
        <a class="btn btn-navy" href="../lomba/buat-lomba.php" style="padding:8px 12px; font-size:13px;">
            <i class="fas fa-plus"></i>info lomba</a>
        </a>    
         <a class="btn btn-navy" href="../admin/cetak-rekap.php?<?= htmlspecialchars(http_build_query(array_merge(['jenis' => 'lomba'], array_intersect_key($_GET, array_flip(['q'])))), ENT_QUOTES, 'UTF-8') ?>" onclick="downloadRekap(this.href); return false;" style="padding:8px 12px; font-size:13px;">
          <i class="fas fa-file-pdf"></i> Cetak Rekapitulasi
        </a>
    </div>
</div>


<section class="admin-content">
    <div class="toolbar">
        <form action="" method="GET">
            <!-- Input Pencarian -->
            <label class="field-search">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="11" cy="11" r="8" />
                    <path d="m21 21-4.3-4.3" />
                </svg>
                <input name="q" type="search" placeholder="Cari nama lomba" value="<?= htmlspecialchars($q) ?>">
            </label>

            <!-- Tombol Cari -->
            <button class="btn btn-navy toolbar-btn" type="submit">Cari</button>
        </form>
    </div>
    <div class="table-card">
        <div class="table-responsive">
            <table class="table-admin">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nama Kompetisi</th>
                        <th>Kategori</th>
                        <th>Deskripsi</th>
                        <th>Poster</th>
                        <th>Link Pendaftaran</th>
                        <th>Penutupan Pendaftaran</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody style="font-size: 12px; font-weight: 500; color: #1f2937;">
                    <?php if (empty($info_lomba)): ?>
                        <?php if ($error_message !== ''): ?>
                            <p class="error-message"><?= htmlspecialchars($error_message) ?></p>
                        <?php endif; ?>
                        <tr>
                            <td colspan="7" class="text-center" style="padding: 20px;">Belum ada data info lomba yang tersedia.</td>
                        </tr>
                    <?php else: ?>
                        <?php $nomor = 1; ?>
                        <?php foreach ($info_lomba as $data_lomba): ?>
                            <tr>
                                <td><?= $nomor++ ?></td>
                                <td><?= htmlspecialchars($data_lomba['judul']) ?></td>
                                <td><?= htmlspecialchars($data_lomba['kategori']) ?></td>
                                <td>
                                    <div class="desc-truncate" style="display: -webkit-box; -webkit-line-clamp: 3; line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; text-overflow: ellipsis; max-width: 280px; line-height: 1.5;">
                                        <small><?= htmlspecialchars($data_lomba['deskripsi']) ?></small>
                                    </div>
                                    <button type="button"
                                        onclick="alert(this.dataset.full)"
                                        data-full="<?= htmlspecialchars($data_lomba['deskripsi']) ?>"
                                        style="background: none; border: none; color: #2563eb; font-size: 12px; cursor: pointer; padding: 0; margin-top: 4px;">
                                        Baca selengkapnya
                                    </button>
                                </td>
                                <td>
                                    <?php if (!empty($data_lomba['poster'])): ?>
                                        <img
                                            src="../assets/uploads/poster/<?= rawurlencode(basename($data_lomba['poster'])) ?>"
                                            alt="Poster <?= htmlspecialchars($data_lomba['judul'], ENT_QUOTES, 'UTF-8') ?>"
                                            style="width: 100px; height: auto; object-fit: cover;">
                                    <?php else: ?>
                                        Tidak ada poster
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="<?= htmlspecialchars($data_lomba['link_detail'], ENT_QUOTES, 'UTF-8') ?>"
                                        target="_blank"
                                        rel="noopener noreferrer">
                                        <?= htmlspecialchars($data_lomba['link_detail'], ENT_QUOTES, 'UTF-8') ?>
                                    </a>
                                </td>
                                <td><?= htmlspecialchars($data_lomba['tanggal_penutupan']) ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="edit-lomba.php?id=<?= urlencode($data_lomba['id']) ?>" class="btn-action btn-edit">
                                            <i class="fas fa-edit"></i> Edit
                                        </a>
                                        <a href="hapus-lomba.php?id=<?= urlencode($data_lomba['id']) ?>" class="btn-action btn-delete" onclick="return confirm('Apakah Anda yakin ingin menghapus data lomba ini?');">
                                            <i class="fas fa-trash"></i> Hapus
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    </div>

</section>
<?php require_once '../includes/footer.php'; ?>