<?php
require_once __DIR__ . '/config/database.php';

if (isset($_SESSION['user_id'])) {
    header('Location: hall.php');
    exit;
}

$stmtGM = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role_guild = 'Guild Master'");
$stmtGM->execute();
$adaGuildMaster = ((int) $stmtGM->fetchColumn()) > 0;

$daftarRole = ['Warrior', 'Mage', 'Ranger', 'Cleric', 'Guardian', 'Assassin'];
if (!$adaGuildMaster) {
    array_unshift($daftarRole, 'Guild Master');
}

$nama = $username = $email = $role_guild = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama       = trim($_POST['nama'] ?? '');
    $username   = trim($_POST['username'] ?? '');
    $email      = trim($_POST['email'] ?? '');
    $role_guild = trim($_POST['role_guild'] ?? '');
    $password   = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi'] ?? '';

    if ($nama === '' || $username === '' || $email === '' || $role_guild === '' || $password === '' || $konfirmasi === '') {
        $error = 'Semua kolom wajib diisi oleh calon petualang.';
    } elseif (!in_array($role_guild, $daftarRole, true)) {
        $error = 'Role guild tidak valid atau slot Guild Master sudah terisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (strlen($password) < 6) {
        $error = 'Kata sandi minimal 6 karakter.';
    } elseif ($password !== $konfirmasi) {
        $error = 'Konfirmasi kata sandi tidak cocok.';
    } else {
        try {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);

            if ($stmt->fetch()) {
                $error = 'Username atau Email sudah digunakan anggota lain.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (username, email, password, nama, role_guild) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$username, $email, $hash, $nama, $role_guild]);

                flash_set('success', 'Registrasi berhasil sebagai ' . $role_guild . '! Silakan masuk.');
                header('Location: index.php');
                exit;
            }
        } catch (PDOException $e) {
            $error = 'Terjadi kesalahan sistem: ' . htmlspecialchars($e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Daftar Anggota — <?= htmlspecialchars($_ENV['APP_NAME'] ?? 'Kalgaro Guild Hall') ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    body {
      background: radial-gradient(circle at top, #1e293b 0%, #0f172a 100%);
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      color: #f8fafc;
    }
    .guild-card {
      max-width: 450px;
      width: 100%;
      background: rgba(30, 41, 59, 0.9);
      border: 1px solid #d97706;
      border-radius: 16px;
      box-shadow: 0 15px 35px rgba(0, 0, 0, 0.5);
    }
    .guild-header {
      background: linear-gradient(135deg, #b45309 0%, #78350f 100%);
      border-radius: 15px 15px 0 0;
      padding: 1.5rem;
      text-align: center;
      border-bottom: 1px solid #f59e0b;
    }
    .form-control, .form-select {
      background-color: #0f172a;
      border: 1px solid #334155;
      color: #f8fafc;
    }
    .form-control:focus, .form-select:focus {
      background-color: #0f172a;
      border-color: #f59e0b;
      color: #fff;
      box-shadow: 0 0 0 0.2rem rgba(245, 158, 11, 0.25);
    }
    .form-label {
      color: #e2e8f0;
    }
  </style>
</head>
<body>
<div class="container py-4">
  <div class="card guild-card mx-auto">
    <div class="guild-header">
      <i class="bi bi-shield-plus fs-1 text-warning"></i>
      <h4 class="fw-bold mb-0 mt-1">Pendaftaran Guild</h4>
      <small class="text-light opacity-75">Buat Kartu Identitas Petualang Baru</small>
    </div>
    <div class="card-body p-4">
      <?php if ($error): ?>
        <div class="alert alert-danger py-2 small">
          <i class="bi bi-exclamation-triangle me-1"></i><?= htmlspecialchars($error) ?>
        </div>
      <?php endif; ?>

      <div id="clientError" class="alert alert-warning py-2 small d-none"></div>

      <form method="post" id="formRegister" novalidate>
        <div class="mb-3">
          <label class="form-label small fw-semibold">Nama Karakter / Lengkap</label>
          <input type="text" name="nama" id="nama" class="form-control" required value="<?= htmlspecialchars($nama) ?>" placeholder="Contoh: Xin Zhao">
        </div>
        <div class="mb-3">
          <label class="form-label small fw-semibold">Username (Unik)</label>
          <input type="text" name="username" id="username" class="form-control" required value="<?= htmlspecialchars($username) ?>" placeholder="Contoh: The Spear of Demacia">
        </div>
        <div class="mb-3">
          <label class="form-label small fw-semibold">Email</label>
          <input type="email" name="email" id="email" class="form-control" required value="<?= htmlspecialchars($email) ?>" placeholder="petualang@kalgaro.id">
        </div>
        <div class="mb-3">
          <label for="role_guild" class="form-label small fw-semibold">Pilih Role Guild</label>
          <select name="role_guild" id="role_guild" class="form-select" required>
            <option value="">-- Pilih Role Petualang --</option>
            <?php foreach ($daftarRole as $role): ?>
              <option value="<?= htmlspecialchars($role) ?>" <?= ($role_guild === $role) ? 'selected' : '' ?>>
                <?= htmlspecialchars($role) ?>
                <?= ($role === 'Guild Master') ? ' (Tersedia 1 Slot!)' : '' ?>
              </option>
            <?php endforeach; ?>
          </select>
          <?php if ($adaGuildMaster): ?>
            <small class="text-secondary d-block mt-1">
              Slot Guild Master sudah terisi. Silakan pilih kelas petualang yang tersedia.
            </small>
          <?php endif; ?>
        </div>
        <div class="row g-2 mb-4">
          <div class="col-6">
            <label class="form-label small fw-semibold">Kata Sandi</label>
            <input type="password" name="password" id="password" class="form-control" required placeholder="Min. 6 karakter">
          </div>
          <div class="col-6">
            <label class="form-label small fw-semibold">Ulangi Sandi</label>
            <input type="password" name="konfirmasi" id="konfirmasi" class="form-control" required placeholder="Ketik ulang">
          </div>
        </div>
        <button type="submit" class="btn btn-warning fw-bold w-100 py-2">
          <i class="bi bi-person-check me-1"></i> Terbitkan Kartu Guild
        </button>
      </form>

      <div class="text-center mt-3 small text-secondary">
        Sudah punya kartu anggota? <a href="index.php" class="text-warning text-decoration-none fw-semibold">Masuk Gerbang</a>
      </div>
    </div>
  </div>
</div>

<script>
  document.getElementById('formRegister').addEventListener('submit', function(e) {
    const role = document.getElementById('role_guild').value;
    const pass = document.getElementById('password').value;
    const konf = document.getElementById('konfirmasi').value;
    const errBox = document.getElementById('clientError');

    if (role === '') {
      e.preventDefault();
      errBox.textContent = 'Validasi Client: Pilih role guild kamu dulu!';
      errBox.classList.remove('d-none');
    } else if (pass.length < 6) {
      e.preventDefault();
      errBox.textContent = 'Validasi Client: Kata sandi minimal 6 karakter!';
      errBox.classList.remove('d-none');
    } else if (pass !== konf) {
      e.preventDefault();
      errBox.textContent = 'Validasi Client: Konfirmasi kata sandi tidak sama!';
      errBox.classList.remove('d-none');
    }
  });
</script>
</body>
</html>