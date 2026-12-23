<?php
require_once __DIR__ . '/config/database.php';
require_login();

$user_id = $_SESSION['user_id'];

$stmtUser = $pdo->prepare("SELECT id, nama, saldo FROM users WHERE id = ?");
$stmtUser->execute([$user_id]);
$user = $stmtUser->fetch();

if (!$user) {
    header('Location: logout.php');
    exit;
}

$stmtChat = $pdo->prepare("
    SELECT c.id, c.user_id, c.pesan, c.created_at, u.nama AS nama_pengirim
    FROM chat_logs c
    JOIN users u ON c.user_id = u.id
    ORDER BY c.created_at DESC
    LIMIT 50
");
$stmtChat->execute();
$chats = $stmtChat->fetchAll();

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
    <title>Chill Room — Kalgaro Guild Hall</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #0b1120;
            color: #e2e8f0;
            font-family: 'Segoe UI', system-ui, sans-serif;
            min-height: 100vh;
        }
        .guild-nav {
            background-color: #0f172a;
            border-bottom: 2px solid #d97706;
        }
        .guild-card {
            background-color: #131d33;
            border: 1px solid #334155;
            border-radius: 12px;
        }
        .text-gold {
            color: #facc15;
        }
        .btn-gold {
            background-color: #d97706;
            color: #0b1120;
            font-weight: 600;
            border: none;
        }
        .btn-gold:hover {
            background-color: #f59e0b;
            color: #0b1120;
        }
        .form-control {
            background-color: #0f172a;
            border-color: #334155;
            color: #f8fafc;
        }
        .form-control:focus {
            background-color: #0f172a;
            border-color: #d97706;
            color: #f8fafc;
            box-shadow: 0 0 0 0.2rem rgba(217, 119, 6, 0.25);
        }
        .chat-box {
            max-height: 420px;
            overflow-y: auto;
        }
        .chat-bubble {
            background-color: #0f172a;
            border: 1px solid #1e293b;
            border-radius: 10px;
        }
        .chat-bubble-me {
            background-color: #1e293b;
            border: 1px solid #d97706;
            border-radius: 10px;
        }
    </style>
</head>
<body>

    <nav class="navbar guild-nav px-3 px-md-4 py-3 mb-4">
        <div class="container">
            <a href="hall.php" class="navbar-brand fw-bold text-gold mb-0 fs-5 text-decoration-none">🛡️ Kalgaro Guild Hall</a>
            <div class="d-flex align-items-center gap-2 gap-md-3 flex-wrap">
                <a href="hall.php" class="btn btn-outline-light btn-sm">Aula</a>
                <a href="receptionist.php" class="btn btn-outline-light btn-sm">Resepsionis</a>
                <a href="chat.php" class="btn btn-warning btn-sm fw-semibold">Chill Room</a>
                <span class="badge bg-warning text-dark fs-6 px-3 py-2">
                    💰 <?= number_format((int)$user['saldo'], 0, ',', '.') ?> Koin
                </span>
                <a href="logout.php" class="btn btn-outline-danger btn-sm px-3">Keluar</a>
            </div>
        </div>
    </nav>

    <div class="container pb-5" style="max-width: 820px;">

        <?php if ($flash): ?>
            <div class="alert alert-<?= htmlspecialchars($flash['type']) ?> alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($flash['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="guild-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <div>
                    <h5 class="fw-bold text-gold mb-0">💬 Chill Room — Ruang Obrolan Guild</h5>
                    <small class="text-secondary">Santai dulu sambil ngobrol bareng petualang lain.</small>
                </div>
                <span class="badge bg-dark border border-warning text-gold px-3 py-2">
                    <?= count($chats) ?> Pesan
                </span>
            </div>

            <form id="formChat" action="process/chat_process.php" method="POST" class="mb-4" novalidate>
                <div class="input-group">
                    <input type="text" name="pesan" id="pesan" class="form-control" maxlength="150" placeholder="Tulis pesan (maks. 150 karakter)..." required>
                    <button type="submit" class="btn btn-gold px-4">Kirim</button>
                    <div class="invalid-feedback">Pesan nggak boleh kosong atau cuma spasi ya!</div>
                </div>
                <small id="charCount" class="text-secondary d-block mt-1">0 / 150 karakter</small>
            </form>

            <?php if (empty($chats)): ?>
                <div class="text-center text-secondary py-5">
                    Belum ada obrolan di Chill Room. Sapa teman-teman guild dulu yuk!
                </div>
            <?php else: ?>
                <div class="chat-box d-flex flex-column gap-2 pe-1">
                    <?php foreach ($chats as $c): ?>
                        <?php $isMe = ((int)$c['user_id'] === (int)$user_id); ?>
                        <div class="p-3 <?= $isMe ? 'chat-bubble-me' : 'chat-bubble' ?>">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="fw-semibold small <?= $isMe ? 'text-gold' : 'text-info' ?>">
                                    <?= htmlspecialchars($c['nama_pengirim']) ?>
                                    <?= $isMe ? '(Kamu)' : '' ?>
                                </span>
                                <small class="text-secondary"><?= date('d M Y H:i', strtotime($c['created_at'])) ?></small>
                            </div>
                            <div class="small"><?= nl2br(htmlspecialchars($c['pesan'])) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const inputPesan = document.getElementById('pesan');
        const charCount  = document.getElementById('charCount');
        const formChat   = document.getElementById('formChat');

        inputPesan.addEventListener('input', function () {
            charCount.textContent = this.value.length + ' / 150 karakter';
            if (this.value.trim() !== '') {
                this.classList.remove('is-invalid');
            }
        });

        formChat.addEventListener('submit', function (e) {
            if (!inputPesan.value.trim()) {
                inputPesan.classList.add('is-invalid');
                e.preventDefault();
            }
        });
    </script>
</body>
</html>