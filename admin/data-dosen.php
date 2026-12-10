<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

require_once '../includes/koneksi.php';
$page_title = "Data Dosen | TEMUin";
require_once '../includes/sidebar.php';

// Search dan filtering
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$jurusan_filter = isset($_GET['jurusan']) ? trim($_GET['jurusan']) : '';

$query = "SELECT pd.*, u.nama, u.email, u.no_wa
          FROM profil_dosen pd
          JOIN users u ON pd.user_id = u.id 
          WHERE 1=1";
$params = [];

// Searching berdasarkan nama atau nip
if (!empty($search)) {
    $query .= " AND (u.nama ILIKE ? OR pd.nip ILIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

// Filter jurusan
if (!empty($jurusan_filter)) {
    $query .= " AND pd.jurusan = ?";
    $params[] = $jurusan_filter;
}

$query .= " ORDER BY pd.id DESC";

$error_message = '';
try {
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $list_dosen = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $list_dosen = [];
    $error_message = "Gagal memuat data: " . $e->getMessage();
}
?>

<link rel="stylesheet" href="../assets/css/components.css">
<link rel="stylesheet" href="../assets/css/pages/admin.css">

<?php require_once '../includes/flash.php'; ?>

<?php if ($error_message !== ''): ?>
    <div class="alert alert-danger" role="alert" style="padding: 12px 16px; background: #fee2e2; color: #991b1b; border: 1px solid #ef4444; border-radius: 8px; margin-bottom: 16px;">
        <?= htmlspecialchars((string)$error_message, ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php endif; ?>

<div class="page-head">
    <div>
        <h1>Data Dosen</h1>
        <p>Kelola data dosen pembimbing dan penasihat akademik di sistem.</p>
    </div>

    <div style="display:flex; gap:8px; align-items:center;">
        <a class="btn btn-navy" href="buat-dosen.php" style="padding:8px 12px; font-size:13px;">
            <i class="fas fa-plus"></i> Tambah Dosen Baru
        </a>
        <a class="btn btn-navy" href="cetak-rekap.php?<?= htmlspecialchars(http_build_query(array_merge(['jenis' => 'dosen'], array_intersect_key($_GET, array_flip(['search', 'jurusan'])))), ENT_QUOTES, 'UTF-8') ?>" onclick="downloadRekap(this.href); return false;" style="padding:8px 12px; font-size:13px;">
            <i class="fas fa-file-pdf"></i> Cetak Rekapitulasi
        </a>
    </div>

</div>

<section class="admin-content-section">
    <!-- Toolbar Pencarian & Filter -->
    <div class="toolbar">
        <form action="" method="GET">
            <!-- Input Pencarian -->
            <label class="field-search">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="11" cy="11" r="8" />
                    <path d="m21 21-4.3-4.3" />
                </svg>
                <input name="search" type="search" placeholder="Cari nama atau NIP dosen..." value="<?= htmlspecialchars($search) ?>">
            </label>

            <!-- Dropdown Filter Program Studi -->
            <label class="sort">
                <select name="jurusan">
                    <option value="">Semua Jurusan</option>
                    <option value="Teknologi Informasi">Teknologi Informasi</option>
                    <option value="Teknik Elektro">Teknik Elektro</option>
                    <option value="Teknik Mesin">Teknik Mesin</option>
                    <option value="Teknik Sipil">Teknik Sipil</option>
                    <option value="Teknik Kimia">Teknik Kimia</option>
                    <option value="Akuntansi">Akuntansi</option>
                    <option value="Administrasi Niaga">Administrasi Niaga</option>
                </select>
            </label>

            <!-- Tombol Cari -->
            <button class="btn btn-navy toolbar-btn" type="submit">Terapkan</button>
        </form>
    </div>

    <div class="table-card">
        <div class="table-responsive">
            <table class="table-admin">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nama Dosen</th>
                        <th>NIP</th>
                        <th>Keahlian</th>
                        <th>Pengalaman</th>
                        <th>Jurusan</th>
                        <th>No. WhatsApp</th>
                        <th>Email</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody style="font-size: 12px; font-weight: 500; color: #1f2937;">
                    <?php if (empty($list_dosen)): ?>
                        <tr>
                            <td colspan="8" class="text-center" style="padding: 20px;">Belum ada data dosen yang tersedia.</td>
                        </tr>
                    <?php else: ?>
                        <?php $nomor=1; ?>
                            <?php foreach ($list_dosen as $data_dosen): ?>
                                <tr>
                                    <td><?= $nomor++; ?></td>
                                    <td>
                                        <?php if (!empty($data_dosen['foto_profil'])): ?>
                                            <?php $foto = "../assets/uploads/profile/" . $data_dosen['foto_profil']; ?>
                                            <img src="<?= htmlspecialchars($foto) ?>" alt="Foto" style="width: 40px; height: 40px; border-radius: 50%; object-fit: cover;">
                                        <?php else: ?>
                                            <div class="avatar avatar-blue"><?= htmlspecialchars(strtoupper(substr($data_dosen['nama'], 0, 2))) ?></div>
                                        <?php endif; ?>
                                        <span><?= htmlspecialchars($data_dosen['nama']) ?></span>
                                    </td>
                                    <td><?= htmlspecialchars($data_dosen['nip']) ?></td>
                                    <td><?= htmlspecialchars($data_dosen['bidang_kepakaran']) ?></td>
                                    <td><?= htmlspecialchars($data_dosen['pengalaman']) ?></td>
                                    <td>
                                        <span class="badge badge-nasional"><?= htmlspecialchars($data_dosen['jurusan']) ?></span>
                                    </td>
                                    <td><?= htmlspecialchars($data_dosen['no_wa']) ?></td>
                                    <td><?= htmlspecialchars($data_dosen['email']) ?></td>

                                    <td>
                                        <div class="action-buttons">
                                            <a href="edit-dosen.php?id=<?= urlencode((string)($data_dosen['user_id'] ?? $data_dosen['id'])) ?>" class="btn-action btn-edit">
                                                <i class="fas fa-edit"></i> Edit
                                            </a>
                                            <a href="hapus-user.php?role=dosen&id=<?= urlencode($data_dosen['user_id']) ?>" class="btn-action btn-delete" onclick="return confirm('Hapus dosen ini? Data bimbingannya juga akan ikut terhapus.');">
                                                <i class="fas fa-trash"></i> Hapus
                                            </a>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>
</section>
<!-- Paginasi -->
<div class="pagination-container">
    <span>Menampilkan <?= count($list_dosen) ?> data dosen</span>
    <div class="pagination-nav">
        <button class="page-btn">Sebelumnya</button>
        <button class="page-btn active">1</button>
        <button class="page-btn">2</button>
        <button class="page-btn">Selanjutnya</button>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>