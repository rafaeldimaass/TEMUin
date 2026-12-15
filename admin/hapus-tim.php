
<?php
session_start();

if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'admin'
) {
    header('Location: ../auth/login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../tim/data-tim.php');
    exit;
}

require_once '../includes/koneksi.php';

$idTim = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$idTim || $idTim < 1) {
    header('Location: ../tim/data-tim.php?hapus=invalid');
    exit;
}

try {
    $stmt = $pdo->prepare(
        'DELETE FROM tim_lomba WHERE id = :id'
    );

    $stmt->execute([':id' => $idTim]);

    if ($stmt->rowCount() > 0) {
        header('Location: ../tim/data-tim.php?hapus=berhasil');
    } else {
        header('Location: ../tim/data-tim.php?hapus=tidak_ditemukan');
    }

    exit;

} catch (PDOException $e) {
    error_log($e->getMessage());

    header('Location: ../tim/data-tim.php?hapus=gagal');
    exit;
}
