<?php
require_once __DIR__ . '/config/database.php';

if (isset($_SESSION['user_id'])) {
    header('Location: hall.php');
    exit;
}

$error = '';
$loginInput = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $loginInput = trim($_POST['login_input'] ?? '');
    $password   = $_POST['password'] ?? '';

    if ($loginInput === '' || $password === '') {
        $error = 'Masukkan username/email dan kata sandi.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$loginInput, $loginInput]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']    = $user['id'];
            $_SESSION['username']   = $user['username'];
            $_SESSION['nama']       = $user['nama'];
            $_SESSION['role_guild'] = $user['role_guild'];
            $_SESSION['rank_guild'] = $user['rank_guild'];
            $_SESSION['saldo']      = $user['saldo'];
            $_SESSION['avatar']     = $user['avatar'];
            header('Location: hall.php');
            exit;
        } else {
            $error = 'Identitas tidak dikenali atau kata sandi salah.';
        }
    }
}
$flash = flash_get();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Gerbang Masuk — <?= htmlspecialchars($_ENV['APP_NAME'] ?? 'Kalgaro Guild Hall') ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
  <style>
    body {
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      color: #f8fafc;
    }
    .gate-card { max-width: 420px; width: 100%; background: rgba(30, 41, 59, 0.92); border: 1px solid #d97706; border-radius: 16px; box-shadow: 0 15px 35px rgba(0,0,0,.55); }
    .gate-header { background: linear-gradient(135deg, #b45309 0%, #78350f 100%); border-radius: 15px 15px 0 0; padding: 1.75rem; text-align: center; border-bottom: 1px solid #f59e0b; }
    .form-label { color: #e2e8f0; }
    .form-control { background-color: #0f172a; border: 1px solid #334155; color: #f8fafc; }
    .form-control:focus { background-color: #0f172a; border-color: #f59e0b; color: #fff; box-shadow: 0 0 0 0.2rem rgba(245,158,11,.25); }
  </style>
</head>
<body class="login-bg">
<div class="container py-4">
  <div class="card gate-card mx-auto">
    <div class="gate-header">
      <i class="bi bi-door-open fs-1 text-warning"></i>
      <h3 class="fw-bold mb-0 mt-1"><?= htmlspecialchars($_ENV['APP_NAME'] ?? 'Kalgaro Guild Hall') ?></h3>
      <small class="text-light opacity-75">Gerbang Masuk Markas Petualang</small>
    </div>
    <div class="card-body p-4">
      <?php if ($flash): ?>
        <div class="alert alert-<?= htmlspecialchars($flash['type']) ?> py-2 small"><?= htmlspecialchars($flash['msg']) ?></div>
      <?php endif; ?>
      <?php if ($error): ?>
        <div class="alert alert-danger py-2 small"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>
      <form method="post">
        <div class="mb-3">
          <label class="form-label small fw-semibold">Username atau Email</label>
          <input type="text" name="login_input" class="form-control" required value="<?= htmlspecialchars($loginInput) ?>" placeholder="Masukkan username atau email">
        </div>
        <div class="mb-4">
          <label class="form-label small fw-semibold">Kata Sandi</label>
          <input type="password" name="password" class="form-control" required placeholder="Masukkan kata sandi">
        </div>
        <button type="submit" class="btn btn-warning fw-bold w-100 py-2">Buka Gerbang Masuk</button>
      </form>
      <div class="text-center mt-3 small text-secondary">
        Petualang baru? <a href="register.php" class="text-warning text-decoration-none fw-semibold">Daftar di Resepsionis</a>
      </div>
    </div>
  </div>
</div>
</body>
</html>