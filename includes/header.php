<?php
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

require_once __DIR__ . '/koneksi.php';

$sudahLogin = isset($_SESSION['user_id']);

$current_url = $_SERVER['REQUEST_URI'];
$__jobsheetRoot = dirname(__DIR__);
$__scriptDir = dirname($_SERVER['SCRIPT_FILENAME']);
$__rel = ltrim(str_replace('\\', '/', substr($__scriptDir, strlen($__jobsheetRoot))), '/');
$base = $__rel === '' ? '' : str_repeat('../', substr_count($__rel, '/') + 1);

$role = $_SESSION['role'] ?? '';
$defaultNama = ($role === 'dosen') ? 'Dosen' : (($role === 'admin') ? 'Admin' : 'Mahasiswa');
$namaUser = $_SESSION['nama'] ?? $defaultNama;
$emailOrRole = $_SESSION['email'] ?? ucfirst($role ?: 'Mahasiswa');

$initials = '';
if (!empty($namaUser)) {
  $words = explode(' ', trim($namaUser));
  $initials = mb_strtoupper(mb_substr($words[0], 0, 1) . (isset($words[1]) ? mb_substr($words[1], 0, 1) : ''));
} else {
  $initials = mb_strtoupper(mb_substr($defaultNama, 0, 1));
}

$fotoProfil = '';
$idUser = $_SESSION['user_id'] ?? null;

if ($sudahLogin && $idUser !== null) {
  try {
    if ($role === 'dosen') {
      $stmt = $pdo->prepare("SELECT foto_profil FROM profil_dosen WHERE user_id = ? LIMIT 1");
    } elseif ($role === 'mahasiswa') {
      $stmt = $pdo->prepare("SELECT foto_profil FROM profil_mahasiswa WHERE user_id = ? LIMIT 1");
    }
    if (isset($stmt)) {
      if ($pdo instanceof PDO) {
        $stmt->execute([$idUser]);
        $fotoProfil = (string) ($stmt->fetchColumn() ?: '');
      }
    }
  } catch (Throwable $e) {
    $fotoProfil = '';
  }
}

if ($fotoProfil !== '') {
  $namaFileFoto = basename(str_replace('\\', '/', $fotoProfil));
  $fotoProfil = $base . 'assets/uploads/profile/' . rawurlencode($namaFileFoto);
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo isset($page_title) ? $page_title . ' | ' : ''; ?>TEMUin</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="<?php echo $base; ?>assets/css/global.css">
  <link rel="stylesheet" href="<?php echo $base; ?>assets/css/components.css">
  <link rel="stylesheet" href="<?php echo $base; ?>assets/css/pages/dashboard.css">
  <link rel="stylesheet" href="<?php echo $base; ?>assets/css/responsive.css">

  <style>
    /* --- PROFILE DROPDOWN (TEMUin Navy Theme) --- */
    .profile-dropdown-wrapper {
      position: relative;
      display: inline-flex;
      align-items: center;
    }

    .profile-trigger-btn {
      display: inline-flex;
      align-items: center;
      gap: 10px;
      background: transparent;
      border: 1px solid transparent;
      padding: 5px 12px 5px 5px;
      border-radius: 999px;
      cursor: pointer;
      font-family: 'Poppins', sans-serif;
      transition: background-color 0.2s ease, border-color 0.2s ease;
    }

    .profile-trigger-btn:hover,
    .profile-trigger-btn[aria-expanded="true"] {
      background-color: rgba(31, 45, 107, 0.06);
      border-color: rgba(31, 45, 107, 0.16);
    }

    .profile-avatar-box {
      width: 42px;
      height: 42px;
      min-width: 42px;
      border-radius: 50%;
      background-color: var(--navy-900, #1f2d6b);
      color: #ffffff;
      font-weight: 600;
      font-size: 14px;
      display: flex;
      align-items: center;
      justify-content: center;
      overflow: hidden;
    }

    .profile-avatar-box img {
      width: 42px;
      height: 42px;
      border-radius: 50%;
      object-fit: cover;
      object-position: center 90%;
      display: block;
    }

    .profile-trigger-name {
      font-size: 14px;
      font-weight: 600;
      color: var(--navy-900, #1f2d6b);
      max-width: 150px;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .profile-trigger-chevron {
      font-size: 12px;
      color: var(--navy-900, #1f2d6b);
      transition: transform 0.2s ease;
    }

    .profile-trigger-btn[aria-expanded="true"] .profile-trigger-chevron {
      transform: rotate(180deg);
    }

    /* --- DROPDOWN CARD --- */
    .profile-dropdown-card {
      position: absolute;
      top: calc(100% + 10px);
      right: 0;
      width: 265px;
      background-color: #ffffff;
      border: 1px solid rgba(31, 45, 107, 0.12);
      border-radius: 16px;
      box-shadow: 0 14px 35px rgba(31, 45, 107, 0.14);
      padding: 12px;
      z-index: 999;
      opacity: 0;
      visibility: hidden;
      transform: translateY(-6px);
      transition: opacity 0.2s ease, transform 0.2s ease, visibility 0.2s ease;
    }

    .profile-dropdown-card.is-open {
      opacity: 1;
      visibility: visible;
      transform: translateY(0);
    }

    .dropdown-user-header {
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 6px 6px 12px 6px;
    }

    .dropdown-user-info {
      min-width: 0;
      text-align: left;
    }

    .dropdown-user-name {
      font-size: 14px;
      font-weight: 700;
      color: var(--navy-900, #1f2d6b);
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .dropdown-user-sub {
      font-size: 12px;
      color: #64748b;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .dropdown-divider {
      height: 1px;
      background-color: rgba(31, 45, 107, 0.1);
      margin: 6px 0;
    }

    .dropdown-menu-list {
      display: flex;
      flex-direction: column;
      gap: 4px;
    }

    .dropdown-menu-item {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 10px 12px;
      border-radius: 10px;
      font-size: 14px;
      font-weight: 500;
      color: #334155;
      text-decoration: none;
      transition: background-color 0.18s ease, color 0.18s ease;
    }

    .dropdown-menu-item i {
      font-size: 16px;
      color: var(--navy-900, #1f2d6b);
      opacity: 0.8;
      transition: opacity 0.18s ease, color 0.18s ease;
    }

    .dropdown-menu-item:hover {
      background-color: rgba(31, 45, 107, 0.08);
      color: var(--navy-900, #1f2d6b);
      font-weight: 600;
    }

    .dropdown-menu-item:hover i {
      color: var(--navy-900, #1f2d6b);
      opacity: 1;
    }

    .dropdown-menu-item.is-logout:hover {
      background-color: #fef2f2;
      color: #dc2626;
    }

    .dropdown-menu-item.is-logout:hover i {
      color: #dc2626;
    }

    @media (max-width: 640px) {
      .profile-trigger-name {
        display: none;
      }
    }
  </style>
</head>

<body class="user-layout">

  <!-- ======================= NAVBAR ======================= -->
  <header class="topbar">
    <div class="wrap bar">
      <a class="logo" href="<?php echo $base; ?>user-mhs/dashboard.php" aria-label="TEMUin, ke beranda">
        <img src="<?php echo $base; ?>assets/img/LOGO.png" alt="Logo" style="height: 40px; width: auto; object-fit: contain;">
      </a>

      <nav class="links" id="mainNav" aria-label="Menu utama">
        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
          <!-- MENU KHUSUS ADMIN -->
          <a href="<?php echo $base; ?>admin/dashboard.php" <?php echo strpos($current_url, 'dashboard.php') !== false ? 'aria-current="page"' : ''; ?>>Beranda</a>
          <a href="<?php echo $base; ?>lomba/info-lomba.php" <?php echo strpos($current_url, 'lomba.php') !== false ? 'aria-current="page"' : ''; ?>>Kelola Lomba</a>
          <a href="<?php echo $base; ?>admin/moderasi-admin.php" <?php echo strpos($current_url, 'moderasi') !== false ? 'aria-current="page"' : ''; ?>>Moderasi</a>
          <a href="<?php echo $base; ?>admin/kelola-user.php" <?php echo strpos($current_url, 'kelola-user') !== false ? 'aria-current="page"' : ''; ?>>Pengguna</a>

        <?php elseif (isset($_SESSION['role']) && $_SESSION['role'] === 'dosen'): ?>
          <!-- MENU KHUSUS DOSEN -->
          <a href="<?php echo $base; ?>dashboard.php" <?php echo strpos($current_url, 'dashboard.php') !== false ? 'aria-current="page"' : ''; ?>>Beranda</a>
          <a href="<?php echo $base; ?>tim/list-tim.php" <?php echo strpos($current_url, 'list-tim.php') !== false ? 'aria-current="page"' : ''; ?>>Tim</a>
          <a href="<?php echo $base; ?>lomba/info-lomba.php" <?php echo strpos($current_url, 'lomba.php') !== false ? 'aria-current="page"' : ''; ?>>Lomba</a>
          <a href="<?php echo $base; ?>user-dosen/list-bimbingan.php" <?php echo strpos($current_url, 'list-bimbingan.php') !== false ? 'aria-current="page"' : ''; ?>>Pengajuan Bimbingan</a>

        <?php else: ?>
          <a href="<?php echo $base; ?>dashboard.php" <?php echo strpos($current_url, 'dashboard.php') !== false ? 'aria-current="page"' : ''; ?>>Beranda</a>
          <a href="<?php echo $base; ?>tim/list-tim.php" <?php echo strpos($current_url, 'list-tim.php') !== false ? 'aria-current="page"' : ''; ?>>Tim</a>
          <a href="<?php echo $base; ?>lomba/info-lomba.php" <?php echo strpos($current_url, 'lomba.php') !== false ? 'aria-current="page"' : ''; ?>>Lomba</a>
          <a href="<?php echo $base; ?>user-mhs/list-dosen.php" <?php echo strpos($current_url, 'dosen.php') !== false ? 'aria-current="page"' : ''; ?>>Dosen Pembimbing</a>
          <a href="<?php echo $base; ?>informasi/riwayat-lamaran.php" <?php echo strpos($current_url, 'riwayat-lamaran.php') !== false ? 'aria-current="page"' : ''; ?>>Riwayat</a>
        <?php endif; ?>
      </nav>

      <?php if ($sudahLogin): ?>
        <div class="actions profile-dropdown-wrapper" id="profileDropdownWrapper">
          <button
            class="profile-trigger-btn"
            id="profileTriggerBtn"
            type="button"
            aria-label="Menu akun saya"
            aria-expanded="false"
            aria-controls="profileDropdownCard"
            title="<?= htmlspecialchars($namaUser, ENT_QUOTES, 'UTF-8') ?>"
          >
            <div class="profile-avatar-box">
              <?php if (!empty($fotoProfil)): ?>
                <img src="<?= htmlspecialchars($fotoProfil, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($namaUser, ENT_QUOTES, 'UTF-8') ?>">
              <?php else: ?>
                <?= htmlspecialchars($initials, ENT_QUOTES, 'UTF-8') ?>
              <?php endif; ?>
            </div>
            <span class="profile-trigger-name"><?= htmlspecialchars($namaUser, ENT_QUOTES, 'UTF-8') ?></span>
            <i class="bi bi-chevron-down profile-trigger-chevron" aria-hidden="true"></i>
          </button>

          <!-- DROPDOWN CARD -->
          <div class="profile-dropdown-card" id="profileDropdownCard" role="menu">
            <div class="dropdown-user-header">
              <div class="profile-avatar-box">
                <?php if (!empty($fotoProfil)): ?>
                  <img src="<?= htmlspecialchars($fotoProfil, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($namaUser, ENT_QUOTES, 'UTF-8') ?>">
                <?php else: ?>
                  <?= htmlspecialchars($initials, ENT_QUOTES, 'UTF-8') ?>
                <?php endif; ?>
              </div>
              <div class="dropdown-user-info">
                <div class="dropdown-user-name"><?= htmlspecialchars($namaUser, ENT_QUOTES, 'UTF-8') ?></div>
                <div class="dropdown-user-sub"><?= htmlspecialchars($emailOrRole, ENT_QUOTES, 'UTF-8') ?></div>
              </div>
            </div>

            <div class="dropdown-divider"></div>

            <div class="dropdown-menu-list">
              <a href="<?php echo $base; ?>profile/profile.php" class="dropdown-menu-item" role="menuitem">
                <i class="bi bi-person"></i>
                <span>Profil Saya</span>
              </a>
              <a href="<?php echo $base; ?>faq.php" class="dropdown-menu-item" role="menuitem">
                <i class="bi bi-question-circle"></i>
                <span>FAQ</span>
              </a>
            </div>

            <div class="dropdown-divider"></div>

            <div class="dropdown-menu-list">
              <a href="<?php echo $base; ?>auth/logout.php" class="dropdown-menu-item is-logout" role="menuitem">
                <i class="bi bi-box-arrow-right"></i>
                <span>Logout</span>
              </a>
            </div>
          </div>
        </div>
      <?php else: ?>
        <div class="auth-status">
          <a href="<?php echo $base; ?>faq.php" style="margin-right: 12px;">FAQ</a>
          <a href="<?php echo $base; ?>auth/login.php">Login</a>
        </div>
      <?php endif; ?>
       <button class="nav-toggle" id="navToggle" type="button"
              aria-label="Buka menu" aria-controls="mainNav" aria-expanded="false">
        <i class="bi bi-list" aria-hidden="true"></i>
      </button>
    </div>
  </header>

  <script>
    document.addEventListener('DOMContentLoaded', function () {
      const triggerBtn = document.getElementById('profileTriggerBtn');
      const dropdownCard = document.getElementById('profileDropdownCard');

      if (!triggerBtn || !dropdownCard) return;

      triggerBtn.addEventListener('click', function (e) {
        e.stopPropagation();
        const isOpen = dropdownCard.classList.toggle('is-open');
        triggerBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
      });

      document.addEventListener('click', function (e) {
        if (!dropdownCard.contains(e.target) && !triggerBtn.contains(e.target)) {
          dropdownCard.classList.remove('is-open');
          triggerBtn.setAttribute('aria-expanded', 'false');
        }
      });

      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && dropdownCard.classList.contains('is-open')) {
          dropdownCard.classList.remove('is-open');
          triggerBtn.setAttribute('aria-expanded', 'false');
          triggerBtn.focus();
        }
      });
    });
  </script>
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      const navToggle = document.getElementById('navToggle');
      const topbar = document.querySelector('.topbar');
      if (!navToggle || !topbar) return;

      const profileBtn = document.getElementById('profileTriggerBtn');
      const profileCard = document.getElementById('profileDropdownCard');

      function setNav(open) {
        topbar.classList.toggle('nav-open', open);
        navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        navToggle.setAttribute('aria-label', open ? 'Tutup menu' : 'Buka menu');
        navToggle.querySelector('i').className = open ? 'bi bi-x-lg' : 'bi bi-list';
      }

      navToggle.addEventListener('click', function (e) {
        e.stopPropagation();
        // Tutup dropdown profil kalau sedang terbuka
        if (profileCard) profileCard.classList.remove('is-open');
        if (profileBtn) profileBtn.setAttribute('aria-expanded', 'false');
        setNav(!topbar.classList.contains('nav-open'));
      });

      // Buka dropdown profil → tutup menu
      if (profileBtn) {
        profileBtn.addEventListener('click', function () {
          setNav(false);
        });
      }

      // Klik di luar navbar → tutup menu
      document.addEventListener('click', function (e) {
        if (!topbar.contains(e.target)) setNav(false);
      });

      // Tekan Esc → tutup menu
      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') setNav(false);
      });

      // Kembali ke ukuran desktop → reset menu
      window.matchMedia('(min-width: 769px)').addEventListener('change', function (e) {
        if (e.matches) setNav(false);
      });
    });
  </script>

  <main class="wrap">