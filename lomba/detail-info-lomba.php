<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

require_once '../includes/koneksi.php';
require_once '../includes/header.php';
$page_title = "Detail Lomba | TEMUin";

if (!isset($_GET['id'])) {
    header('Location: info-lomba.php');
    exit;
}

$lomba_id = $_GET['id'];
$stmt = $pdo->prepare("SELECT * FROM info_lomba WHERE id = ?");
$stmt->execute([$lomba_id]);
$lomba = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$lomba) {
    header('Location: info-lomba.php');
    exit;
}


$tim_stmt = $pdo->prepare("SELECT tim_lomba.*, u.nama AS nama_ketua 
                          FROM tim_lomba JOIN users u ON tim_lomba.ketua_id = u.id 
                          WHERE tim_lomba.lomba_id = ?");
$tim_stmt->execute([$lomba_id]);
$tim_list = $tim_stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<link rel="stylesheet" href="../assets/css/pages/tim.css">
<link rel="stylesheet" href="../assets/css/components.css">

<div class="page-head">
    <div>
        <h1>Detail Lomba</h1>
        <p>Informasi lengkap mengenai lomba yang tersedia.</p>
    </div>
    <div class="btn-management-tim">
    <a class="btn btn-navy" href="../lomba/info-lomba.php">Kembali</a>
</div>
</div>

<div class="team-header-card">
    <div class="team-img">
        <?php if (!empty($lomba['poster'])): ?>
        <img src="../assets/uploads/poster/<?= htmlspecialchars($lomba['poster']) ?>" alt="Poster Lomba" style="width:100%;height:auto;border-radius:8px;">
        <?php else: ?>
            <p>Poster tidak tersedia.</p>
        <?php endif; ?>
    </div>   
<div class="lomba-detail-wrapper">
    <div class="lomba-detail-card">
        <div class="lomba-detail-header">
            <h2><?= htmlspecialchars($lomba['judul']) ?></h2>
            <div class="tags">
                <span class="tag cat">Kategori: <?= htmlspecialchars($lomba['kategori']) ?></span>
            </div>
        </div>
        <div class="lomba-detail-body">
            <p><?= nl2br(htmlspecialchars($lomba['deskripsi'])) ?></p>
            <p>Link Pendaftaran: <a href="<?= htmlspecialchars($lomba['link_detail'] ?? '-', ENT_QUOTES, 'UTF-8') ?>" target="_blank" style="font-weight: bold; text-decoration: underline;"><?= htmlspecialchars($lomba['link_detail']) ?></a></p>
            <p>Penutupan Pendaftaran: <?= htmlspecialchars($lomba['penutupan_pendaftaran'] ?? '-', ENT_QUOTES, 'UTF-8') ?></p>
        </div>
        <div class="lomba-detail-actions" style="margin-top: 2rem; display: flex; gap: 10px;">
            <a class="btn btn-navy" href="<?= !empty($lomba['link_detail']) ? htmlspecialchars($lomba['link_detail']) : '#' ?>">Detail Lomba</a>
            <a class="btn btn-ghost" href="../tim/buat-tim.php?lomba_id=<?= urlencode((string) $lomba['id']) ?>">Buat Tim</a>
        </div>
    </div>
  </div>
</div>

<div class="table-card">
    <!-- Header Card -->
    <div class="table-card-header">
      <h3 class="table-card-title">Tim Yang Membuka Rekrutmen Untuk Mengikuti Lomba Ini</h3>
      <span class="table-card-count">Total Tim: <?= count($tim_list) ?> Tim</span>
    </div>

    <div class="table-responsive">
      <table class="table-admin">
        <thead>
          <tr>
            <th>Profil Tim</th>
            <th>Ketua Tim</th>
            <th>Anggota Tim</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (count($tim_list) > 0): ?>
            <?php foreach ($tim_list as $tim): ?>
              <tr>
                <td>
                  <div class="profile-cell">
                    <div class="avatar avatar-blue"><?= strtoupper(substr($tim['nama_tim'] ?? '', 0, 2)) ?></div>
                    <div>
                      <strong><?= htmlspecialchars($tim['nama_tim'] ?? '-', ENT_QUOTES, 'UTF-8') ?></strong><br>
                      <small style="color: #64748b;">Lomba: <?= htmlspecialchars($lomba['judul'] ?? '-', ENT_QUOTES, 'UTF-8') ?></small>
                    </div>
                  </div>
                </td>
                <td class="role-cell"><?= htmlspecialchars($tim['nama_ketua'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                <td class="role-cell"><?= htmlspecialchars($tim['jumlah_anggota'] ?? '-', ENT_QUOTES, 'UTF-8') ?> dibutuhkan</td>
                <td>
                  <div class="action-buttons">
                    <a href="../tim/apply-tim.php?id=<?= urlencode($tim['id']) ?>" class="btn-action btn-navy">
                        Lamar
                    </a>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr>
              <td colspan="4" style="text-align:center;">Belum ada tim yang terdaftar.</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

<?php require_once '../includes/footer.php'; ?>