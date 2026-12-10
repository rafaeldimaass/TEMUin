<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

require_once '../includes/koneksi.php';

if (isset($_GET['id'])) {
  $idTim = (int) $_GET['id'];

  // Tandai tim sudah ditinjau agar hilang dari daftar Aktivitas Terbaru
  $stmtTinjau = $pdo->prepare('UPDATE tim_lomba SET sudah_ditinjau = TRUE WHERE id = :id');
  $stmtTinjau->execute(['id' => $idTim]);
}

$idTim = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$idTim) {
    header('Location: dashboard.php');
    exit;
}

$stmt = $pdo->prepare(
    'SELECT
        t.id,
        t.nama_tim,
        t.nama_lomba,
        t.gambar,
        t.deskripsi,
        t.skills_dibutuhkan,
        t.jumlah_anggota,
        t.tanggal_penutupan,
        t.status_tim,
        t.kategori,
        t.created_at,
        u.nama AS nama_ketua,
        il.id AS info_lomba_id,
        il.judul AS judul_info_lomba,
        il.kategori AS kategori_lomba,
        il.deskripsi AS deskripsi_lomba,
        il.poster,
        il.link_detail,
        il.tanggal_penutupan AS penutupan_lomba
     FROM tim_lomba t
     JOIN users u ON u.id = t.ketua_id
     LEFT JOIN info_lomba il ON il.id = t.lomba_id
     WHERE t.id = :id'
);

$stmt->execute(['id' => $idTim]);
$tim = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$tim) {
    header('Location: dashboard.php');
    exit;
}

$stmtAnggota = $pdo->prepare(
    'SELECT
        u.nama,
        a.peran_di_tim
     FROM anggota_tim a
     JOIN users u ON u.id = a.user_id
     WHERE a.tim_id = :tim_id
     ORDER BY u.nama'
);

$stmtAnggota->execute(['tim_id' => $idTim]);

$daftarAnggota = $stmtAnggota->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Detail Tim";
require_once '../includes/sidebar.php';

?>


<style>
    .detail-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 15px;
        margin-bottom: 25px;
        flex-wrap: wrap;
    }

    .detail-header h1 {
        color: #1e2d68;
        font-size: 26px;
        margin-bottom: 5px;
    }

    .detail-header p {
        color: #8b8f9a;
        font-size: 14px;
    }

    .btn-kembali {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 16px;
        background: #1e2d68;
        color: white;
        border-radius: 8px;
        text-decoration: none;
        font-size: 13px;
    }

    .detail-card {
        background: white;
        padding: 25px;
        border-radius: 12px;
        margin-bottom: 22px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, .04);
    }

    .detail-card h2 {
        color: #1e2d68;
        font-size: 18px;
        margin-bottom: 20px;
    }

    .detail-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 20px;
    }

    .detail-item small {
        display: block;
        color: #89909c;
        margin-bottom: 6px;
        font-size: 12px;
    }

    .detail-item strong {
        color: #273449;
        font-size: 14px;
        overflow-wrap: anywhere;
    }

    .detail-description {
        color: #475569;
        line-height: 1.7;
        font-size: 14px;
        white-space: pre-line;
    }

    .detail-badge {
        display: inline-block;
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 12px;
        background: #e0f2fe;
        color: #0369a1;
    }

    .status-open {
        background: #dcfce7;
        color: #15803d;
    }

    .status-closed {
        background: #fee2e2;
        color: #b91c1c;
    }

    .anggota-table {
        width: 100%;
        border-collapse: collapse;
    }

    .anggota-table th,
    .anggota-table td {
        padding: 13px;
        text-align: left;
        border-bottom: 1px solid #e5e7eb;
        font-size: 13px;
    }

    .anggota-table th {
        background: #f8fafc;
        color: #64748b;
    }

    .empty-info {
        padding: 18px;
        background: #fff7ed;
        border: 1px solid #fed7aa;
        color: #9a3412;
        border-radius: 8px;
        font-size: 14px;
        line-height: 1.6;
    }

    .poster-lomba {
        width: 160px;
        max-width: 100%;
        border-radius: 10px;
        margin-bottom: 15px;
    }

    @media (max-width: 650px) {
        .detail-grid {
            grid-template-columns: 1fr;
        }

        .detail-card {
            padding: 18px;
        }
    }
</style>

<div class="detail-header">
    <div>
        <h1>Detail Tim</h1>
        <p>Informasi lengkap tim dan kompetisi yang diikuti.</p>
    </div>

    <a href="dashboard.php" class="btn-kembali">
        <i class="fas fa-arrow-left"></i>
        Kembali
    </a>
</div>

<div class="detail-card">
    <h2><i class="fas fa-users"></i> Informasi Tim</h2>

    <div class="detail-grid">

        <div class="detail-item">
            <small>Nama Tim</small>
            <strong>
                <?= htmlspecialchars($tim['nama_tim'] ?? '-') ?>
            </strong>
        </div>

        <div class="detail-item">
            <small>Nama Ketua</small>
            <strong>
                <?= htmlspecialchars($tim['nama_ketua'] ?? '-') ?>
            </strong>
        </div>

        <div class="detail-item">
            <small>Nama Lomba</small>
            <strong>
                <?= htmlspecialchars($tim['nama_lomba'] ?? '-') ?>
            </strong>
        </div>

        <div class="detail-item">
            <small>Kategori Kompetisi</small>
            <strong>
                <?= htmlspecialchars($tim['kategori'] ?? '-') ?>
            </strong>
        </div>

        <div class="detail-item">
            <small>Status Rekrutmen</small>
            <?php
            $statusClass = strtolower($tim['status_tim']) === 'open'
                ? 'status-open'
                : 'status-closed';
            ?>
            <span class="detail-badge <?= $statusClass ?>">
                <?= htmlspecialchars($tim['status_tim'] ?? '-') ?>
            </span>
        </div>

        <div class="detail-item">
            <small>Kuota Anggota</small>
            <strong>
                <?= htmlspecialchars((string)($tim['jumlah_anggota'] ?? '-')) ?>
            </strong>
        </div>

        <div class="detail-item">
            <small>Tanggal Penutupan Rekrutmen</small>
            <strong>
                <?= !empty($tim['tanggal_penutupan'])
                    ? date('d-m-Y', strtotime($tim['tanggal_penutupan']))
                    : '-' ?>
            </strong>
        </div>

        <div class="detail-item">
            <small>Tanggal Dibuat</small>
            <strong>
                <?= !empty($tim['created_at'])
                    ? date('d-m-Y H:i', strtotime($tim['created_at']))
                    : '-' ?>
            </strong>
        </div>

    </div>

    <hr style="margin: 22px 0; border: 0; border-top: 1px solid #eee;">

    <h3 style="font-size: 14px; margin-bottom: 8px;">Deskripsi Tim</h3>
    <p class="detail-description">
        <?= htmlspecialchars($tim['deskripsi'] ?: 'Belum ada deskripsi.') ?>
    </p>

    <h3 style="font-size: 14px; margin: 20px 0 8px;">Keahlian yang Dibutuhkan</h3>
    <p class="detail-description">
        <?= htmlspecialchars($tim['skills_dibutuhkan'] ?: 'Tidak ada informasi.') ?>
    </p>
</div>

<div class="detail-card">
    <h2><i class="fas fa-user-friends"></i> Daftar Anggota Tim</h2>

    <table class="anggota-table">
        <thead>
            <tr>
                <th>No.</th>
                <th>Nama Anggota</th>
                <th>Peran dalam Tim</th>
            </tr>
        </thead>

        <tbody>
            <?php if (!empty($daftarAnggota)): ?>

                <?php foreach ($daftarAnggota as $index => $anggota): ?>
                    <tr>
                        <td><?= $index + 1 ?></td>
                        <td>
                            <?= htmlspecialchars($anggota['nama'] ?? '-') ?>
                        </td>
                        <td>
                            <?= htmlspecialchars($anggota['peran_di_tim'] ?? '-') ?>
                        </td>
                    </tr>
                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="3" style="text-align:center; color:#888;">
                        Belum ada anggota yang bergabung.
                    </td>
                </tr>

            <?php endif; ?>
        </tbody>
    </table>
</div>

<div class="detail-card">
    <h2><i class="fas fa-trophy"></i> Informasi Kompetisi</h2>

    <?php if ($tim['info_lomba_id'] !== null): ?>

        <?php if (!empty($tim['poster'])): ?>
            <img
                src="../assets/uploads/poster/<?= htmlspecialchars($tim['poster']) ?>"
                alt="Poster Kompetisi"
                class="poster-lomba">
        <?php endif; ?>

        <div class="detail-grid">

            <div class="detail-item">
                <small>Nama Kompetisi</small>
                <strong>
                    <?= htmlspecialchars($tim['judul_info_lomba'] ?? '-') ?>
                </strong>
            </div>

            <div class="detail-item">
                <small>Kategori</small>
                <strong>
                    <?= htmlspecialchars($tim['kategori_lomba'] ?? '-') ?>
                </strong>
            </div>

            <div class="detail-item">
                <small>Tanggal Penutupan</small>
                <strong>
                    <?= !empty($tim['penutupan_lomba'])
                        ? date('d-m-Y', strtotime($tim['penutupan_lomba']))
                        : '-' ?>
                </strong>
            </div>

            <div class="detail-item">
                <small>Link Pendaftaran</small>
                <strong>
                    <?php if (!empty($tim['link_detail'])): ?>
                        <a
                            href="<?= htmlspecialchars($tim['link_detail']) ?>"
                            target="_blank"
                            rel="noopener noreferrer">
                            Buka Informasi Lomba
                        </a>
                    <?php else: ?>
                        -
                    <?php endif; ?>
                </strong>
            </div>

        </div>

        <hr style="margin: 22px 0; border: 0; border-top: 1px solid #eee;">

        <h3 style="font-size: 14px; margin-bottom: 8px;">
            Deskripsi Kompetisi
        </h3>

        <p class="detail-description">
            <?= htmlspecialchars($tim['deskripsi_lomba'] ?: 'Belum ada deskripsi.') ?>
        </p>

    <?php else: ?>

        <div class="empty-info">
            <i class="fas fa-info-circle"></i>
            Info lomba belum ada di sistem temuin, segera publikasi lomba agar pengguna sistem temuin bisa melihat dan mengikuti lombanya juga!
            abaikan jika info lomba sudah dibuat
        </div>

        <a href="../lomba/kelola-lomba.php" class="btn btn-navy" style="display: flex; width: fit-content; padding: 8px 12px; margin: 12px auto; justify-content: center;">
            <i class="fas fa-plus"></i>
            Buat Info Lomba
        </a>

    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>