<?php
require_once __DIR__ . '/config/database.php';

require_login(); // Pastikan user sudah login, kalau belum lempar ke index.php

$stmt = $pdo->prepare("SELECT id, username, nama, role_guild, rank_guild, saldo, avatar FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

if (!$user) {
    header('Location: logout.php');
    exit;
}

$flash = flash_get();
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Aula Utama — <?= htmlspecialchars($_ENV['APP_NAME'] ?? 'Kalgaro Guild Hall') ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    body { background-color: #0f172a; color: #f8fafc; min-height: 100vh; }
    .guild-nav { background: rgba(30, 41, 59, 0.95); border-bottom: 1px solid #d97706; }
    .panel-card { background: #1e293b; border: 1px solid #334155; border-radius: 14px; }
    .gold-border { border-color: #d97706 !important; }
  </style>
</head>
<body>

<!-- Navbar Atas -->
<nav class="navbar guild-nav sticky-top px-3 py-2">
  <div class="container">
    <span class="navbar-brand fw-bold text-warning mb-0">
      <i class="bi bi-shield-shaded me-1"></i> <?= htmlspecialchars($_ENV['APP_NAME'] ?? 'Kalgaro Guild Hall') ?>
    </span>
    <div class="d-flex align-items-center gap-3">
      <span class="badge bg-warning text-dark fs-6">
        <i class="bi bi-coin me-1"></i><?= number_format($user['saldo'], 0, ',', '.') ?> Koin
      </span>
      <a href="logout.php" class="btn btn-outline-danger btn-sm">
        <i class="bi bi-box-arrow-right me-1"></i>Keluar
      </a>
    </div>
  </div>
</nav>

<!-- Konten Utama -->
<div class="container py-4">
  <?php if ($flash): ?>
    <div class="alert alert-<?= htmlspecialchars($flash['type']) ?> alert-dismissible fade show">
      <?= htmlspecialchars($flash['msg']) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>

  <div class="row g-4">
    <!-- Kolom Kiri: Kartu Identitas Petualang -->
    <div class="col-lg-4">
      <div class="card panel-card gold-border p-4 text-center">
        <div class="display-3 mb-2"><?= htmlspecialchars($user['avatar']) ?></div>
        <h4 class="fw-bold text-white mb-0"><?= htmlspecialchars($user['nama']) ?></h4>
        <p class="text-secondary small mb-3">@<?= htmlspecialchars($user['username']) ?></p>
        
        <div class="d-flex justify-content-center gap-2 mb-3">
          <span class="badge bg-primary"><?= htmlspecialchars($user['role_guild']) ?></span>
          <span class="badge bg-warning text-dark fw-bold"><?= htmlspecialchars($user['rank_guild']) ?></span>
        </div>

        <div class="p-3 rounded" style="background: #0f172a; border: 1px dashed #475569;">
          <small class="text-secondary d-block">Saldo Kas Petualang</small>
          <span class="fs-4 fw-bold text-warning"><?= number_format($user['saldo'], 0, ',', '.') ?> Koin</span>
        </div>
      </div>
    </div>

    <!-- Kolom Kanan: Area Papan Donasi & API (Kita isi di langkah berikutnya!) -->
    <div class="col-lg-8">
      <div class="card panel-card p-4">
        <h5 class="fw-bold text-warning mb-2"><i class="bi bi-hammer me-2"></i>Papan Proyek & Donasi Guild</h5>
        <p class="text-secondary mb-0">Area ini siap kita isi dengan fitur CRUD Donasi, Soft Delete, dan External API di langkah selanjutnya!</p>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>