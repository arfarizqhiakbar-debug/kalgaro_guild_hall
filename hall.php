<?php
require_once __DIR__ . '/config/database.php';
require_login();

$user_id = $_SESSION['user_id'];

$stmtUser = $pdo->prepare("SELECT id, nama, role_guild, rank_guild, saldo FROM users WHERE id = ?");
$stmtUser->execute([$user_id]);
$user = $stmtUser->fetch();

if (!$user) {
    header('Location: logout.php');
    exit;
}

$flash = null;
if (function_exists('flash_get')) {
    $flash = flash_get();
} elseif (!empty($_SESSION['flash'])) {
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aula Utama — Kalgaro Guild Hall</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <nav class="navbar guild-nav px-3 px-md-4 py-3 mb-4">
        <div class="container">
            <a href="hall.php" class="navbar-brand fw-bold text-gold mb-0 fs-5 text-decoration-none">🛡️ Kalgaro Guild Hall</a>
            <div class="d-flex align-items-center gap-2 gap-md-3 flex-wrap">
                <a href="hall.php" class="btn btn-warning btn-sm fw-semibold">Aula</a>
                <a href="receptionist.php" class="btn btn-outline-light btn-sm">Resepsionis</a>
                <a href="donation.php" class="btn btn-outline-light btn-sm">Donasi</a>
                <a href="chat.php" class="btn btn-outline-light btn-sm">Chill Room</a>
                <span class="badge bg-warning text-dark fs-6 px-3 py-2">
                    💰 <?= number_format((int)$user['saldo'], 0, ',', '.') ?> Koin
                </span>
                <a href="logout.php" class="btn btn-outline-danger btn-sm px-3">Keluar</a>
            </div>
        </div>
    </nav>

    <div class="container pb-5">

        <?php if ($flash): ?>
            <div class="alert alert-<?= htmlspecialchars($flash['type']) ?> alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($flash['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="guild-card p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div>
                    <h4 class="fw-bold text-gold mb-1">Selamat Datang di Aula, <?= htmlspecialchars($user['nama']) ?>!</h4>
                    <p class="text-secondary mb-0">
                        Role: <span class="text-light fw-semibold"><?= htmlspecialchars($user['role_guild']) ?></span>
                        · Rank: <span class="text-warning fw-semibold"><?= htmlspecialchars($user['rank_guild']) ?></span>
                    </p>
                </div>
                <span class="badge bg-dark border border-warning text-gold px-3 py-2 fs-6">
                    Pilih ruangan di bawah untuk mulai
                </span>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-md-4">
                <a href="receptionist.php" class="text-decoration-none text-reset d-block h-100">
                    <div class="guild-card room-card p-4 h-100 text-center">
                        <i class="bi bi-journal-bookmark-fill fs-1 text-gold mb-3 d-block"></i>
                        <h5 class="fw-bold text-gold mb-2">Meja Resepsionis</h5>
                        <p class="text-secondary small mb-0">
                            Lihat papan misi guild, pasang misi baru, ubah status, dan kelola daftar tugas petualang.
                        </p>
                    </div>
                </a>
            </div>

            <div class="col-md-4">
                <a href="donation.php" class="text-decoration-none text-reset d-block h-100">
                    <div class="guild-card room-card p-4 h-100 text-center">
                        <i class="bi bi-coin fs-1 text-gold mb-3 d-block"></i>
                        <h5 class="fw-bold text-gold mb-2">Pos Donasi</h5>
                        <p class="text-secondary small mb-0">
                            Sumbangkan koin untuk pengembangan fasilitas markas guild dan pantau riwayat kontribusimu.
                        </p>
                    </div>
                </a>
            </div>

            <div class="col-md-4">
                <a href="chat.php" class="text-decoration-none text-reset d-block h-100">
                    <div class="guild-card room-card p-4 h-100 text-center">
                        <i class="bi bi-chat-dots-fill fs-1 text-gold mb-3 d-block"></i>
                        <h5 class="fw-bold text-gold mb-2">Chill Room</h5>
                        <p class="text-secondary small mb-0">
                            Istirahat sejenak dan ngobrol santai bareng anggota guild lain di ruang obrolan bersama.
                        </p>
                    </div>
                </a>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>