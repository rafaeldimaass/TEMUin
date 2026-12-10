<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'mahasiswa') {
    header('Location: ../auth/login.php');
    exit;
}

require_once __DIR__ . '/../includes/koneksi.php';
$page_title = "Detail Tim & Rekrutmen | TEMUin";
require_once __DIR__ . '/../includes/header.php';
require_once '../includes/flash.php';

$tim_id = $_GET['id'] ?? 0;
$user_id = (int) $_SESSION['user_id'];

try {
    // Ambil data tim beserta nama ketua dari tabel users
    $stmt = $pdo->prepare("SELECT t.*, u.nama AS nama_ketua, u.email AS email_ketua 
                           FROM tim_lomba t 
                           JOIN users u ON t.ketua_id = u.id 
                           WHERE t.id = ?");
    $stmt->execute([$tim_id]);
    $tim = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$tim) {
        echo "<p>Tim tidak ditemukan atau sudah dihapus.</p>";
        require_once '../includes/footer.php';
        exit;
    }
} catch (PDOException $e) {
    echo "Error database: " . $e->getMessage();
    exit;
}

$rekrutmenTerbuka = strtolower((string) $tim['status_tim']) === 'open';

$stmtProfil = $pdo->prepare("SELECT * FROM profil_mahasiswa WHERE user_id = ? LIMIT 1");
$stmtProfil->execute([$user_id]);
$profil = $stmtProfil->fetch(PDO::FETCH_ASSOC) ?: [];

$portofolioProfil = trim((string) ($profil['link_portofolio'] ?? $profil['portofolio'] ?? ''));

// Ambil daftar posisi yang sudah diterima di tim ini (case-insensitive)
$stmtTerisi = $pdo->prepare("
    SELECT DISTINCT TRIM(LOWER(posisi_dilamar)) 
    FROM lamaran_anggota 
    WHERE tim_id = ? AND LOWER(status) = 'diterima'
");
$stmtTerisi->execute([$tim_id]);
$posisiTerisi = $stmtTerisi->fetchAll(PDO::FETCH_COLUMN);

// Pecah skills_dibutuhkan dari tim_lomba dan buang yang sudah terisi
$skills_raw = !empty($tim['skills_dibutuhkan']) ? explode(',', $tim['skills_dibutuhkan']) : [];
$skills_array = array_filter($skills_raw, function ($skill) use ($posisiTerisi) {
    $clean = trim($skill);
    return $clean !== '' && !in_array(strtolower($clean), $posisiTerisi, true);
});
?>

<link rel="stylesheet" href="../assets/css/pages/tim.css">
<link rel="stylesheet" href="../assets/css/components.css">

<div class="page-head">
    <div>
        <h1>Detail Tim Lomba</h1>
        <p>Pelajari kebutuhan tim ini dan kirimkan lamaran terbaikmu.</p>
    </div>
    <div class="btn-management-tim">
        <a class="btn btn-navy" href="list-tim.php">Kembali ke List Tim</a>
    </div>
</div>

<!-- Informasi Utama Tim -->
<div class="team-header-card">
    <div class="team-img">
        <?php if (!empty($tim['gambar'])): ?>
            <img src="../<?= htmlspecialchars($tim['gambar']) ?>" alt="Cover Tim" style="width: 100%; height: 100%; object-fit: cover;">
        <?php else: ?>
            <span style="font-weight: bold; color: #1f2d6b; font-size: 1.5rem;"><?= strtoupper(substr($tim['nama_lomba'], 0, 2)) ?></span>
        <?php endif; ?>
    </div>

    <div class="team-detail-info">
        <div class="badge">
            <span class="badge badge-green">Status: <?= htmlspecialchars(strtoupper($tim['status_tim'])) ?></span>
            <span class="badge badge-blue">Mencari: <?= htmlspecialchars($tim['jumlah_anggota']) ?> Anggota</span>
        </div>

        <h2 class="team-title-heading"><?= htmlspecialchars($tim['nama_tim']) ?></h2>
        <p class="team-desc-text"><?= htmlspecialchars($tim['nama_lomba']) ?></p>
        <p style="margin: 4px 0; font-size: 0.9rem; color: #475569;">
            Ketua Tim: <strong><?= htmlspecialchars($tim['nama_ketua']) ?></strong>
        </p>
        <p style="margin: 4px 0; font-size: 0.9rem; color: #475569;">
            Batas Pendaftaran: <strong><?= !empty($tim['tanggal_penutupan']) ? date('d F Y', strtotime($tim['tanggal_penutupan'])) : '-' ?></strong>
        </p>
        <div class="team-desc-box">
            <h4 style="margin: 0 0 5px 0; font-size: 0.95rem; color: #1e293b;">Deskripsi Tim:</h4>
            <p style="margin: 0; font-size: 0.9rem; color: #475569; line-height: 1.5;"><?= nl2br(htmlspecialchars($tim['deskripsi'])) ?></p>
        </div>
    </div>
</div>

<!-- Form Pengajuan Lamaran -->
 <div class="page-head" style="margin-bottom: 10px;">
        <div>
            <h2>Formulir Lamaran Anggota Tim</h2>
            <p>Isi formulir di bawah ini untuk mengajukan lamaran bergabung dengan tim ini.</p>
        </div>
    </div>
<div class="form-card-container" style="margin-bottom: 20px;">
    <form action="proses-apply.php" method="POST" class="tim-form">
        <?php if (!$rekrutmenTerbuka): ?>
            <p class="tim-hint-danger" role="alert">Rekrutmen tim ini sudah ditutup / kuota terpenuhi.</p>
        <?php endif; ?>
        <fieldset <?= $rekrutmenTerbuka ? '' : 'disabled' ?> style="border: 0; padding: 0; margin: 0; min-width: 0;">
            <!-- Hidden input untuk ID Tim -->
            <input type="hidden" name="tim_id" value="<?= $tim['id'] ?>">

            <div class="tim-form-grid" style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 20px; width: 100%;">
    <div class="tim-input-group" style="min-width: 0;">
        <label for="posisi_dilamar">Pilih Posisi yang Sesuai dengan Skillmu <span style="color: red;">*</span></label>
        <select id="posisi_dilamar" name="posisi_dilamar" required class="tim-form-control" style="width: 100%; height: 48px; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px;">
            <?php if (count($skills_array) > 0): ?>
                <option value="" disabled selected>-- Pilih posisi yang masih tersedia --</option>
                <?php foreach ($skills_array as $skill): ?>
                    <?php $skill_option = trim($skill); ?>
                    <option value="<?= htmlspecialchars($skill_option) ?>">
                        <?= htmlspecialchars($skill_option) ?>
                    </option>
                <?php endforeach; ?>
            <?php else: ?>
                <option value="" disabled selected>Semua posisi kebutuhan tim sudah terisi</option>
            <?php endif; ?>
        </select>
        <small class="tim-hint" style="color: #64748b; font-size: 0.85rem; margin-top: 6px; display: block;">
            Pilih salah satu posisi yang dibuka oleh ketua tim di atas.
        </small>
    </div>

    <div class="tim-input-group" style="min-width: 0;">
        <label for="portofolio_input" style="display: block; font-weight: 600; margin-bottom: 8px; color: #334155;">Portofolio Anda</label>
        <?php if ($portofolioProfil !== ''): ?>
            <input type="text" id="portofolio_input" value="<?= htmlspecialchars($portofolioProfil) ?>" readonly style="box-sizing: border-box; width: 100%; height: 48px; padding: 12px; border: 1px solid #cbd5e1; border-radius: 8px; background-color: #f1f5f9; color: #475569;">
            <div class="apply-hint-success" style="margin-top: 6px;">
                <small class="tim-hint" style="color: var(--navy--900); font-size: 0.85rem; display: block;">
                    Portofolio otomatis dilampirkan dari data profil akunmu.
                </small>
                <a href="../profile/profile.php"><u style="font-size: 0.85rem;">Ubah di Profil</u></a>
            </div>
        <?php else: ?>
            <input type="url" name="portofolio_manual" placeholder="https://link-portofolio-anda.com" required class="tim-form-control" style="box-sizing: border-box; width: 100%; height: 48px;">
            <small class="tim-hint-danger">
                Profilmu belum memiliki portofolio. Silakan masukkan tautan portofolio eksternal di sini.
            </small>
        <?php endif; ?>
    </div>

    <div class="tim-input-group" style="grid-column: 1 / -1; min-width: 0;">
        <label for="pesan_lamaran" style="display: block; font-weight: 600; margin-bottom: 8px; color: #334155;">
            Pesan / Alasan Bergabung (Opsional)
        </label>
        <textarea id="pesan_lamaran" name="pesan_lamaran" rows="5" placeholder="Halo ketua tim, saya tertarik bergabung karena memiliki pengalaman di bidang ini..." class="tim-form-control tim-textarea" style="box-sizing: border-box; width: 100%; min-height: 140px; resize: vertical;"></textarea>
    </div>
</div>
            <div class="tim-form-actions" style="margin-top: 25px;">
                <?php if ($rekrutmenTerbuka): ?>
                    <button type="submit" class="btn btn-navy" style="width: 100%; padding: 12px; font-weight: 600; cursor: pointer;">Kirim Lamaran Sekarang</button>
                <?php endif; ?>
            </div>
        </fieldset>
    </form>
</div>

<?php require_once '../includes/footer.php'; ?>