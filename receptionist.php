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

$stmtQuests = $pdo->prepare("
    SELECT q.id, q.user_id, q.judul_misi, q.deskripsi, q.tingkat_bahaya, q.status_misi, q.created_at, u.nama AS nama_pembuat
    FROM quests q
    JOIN users u ON q.user_id = u.id
    WHERE q.deleted_at IS NULL
    ORDER BY q.created_at DESC
");
$stmtQuests->execute();
$quests = $stmtQuests->fetchAll();

$flash = null;
if (function_exists('flash_get')) {
    $flash = flash_get();
} elseif (!empty($_SESSION['flash'])) {
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
}

$badgeBahaya = [
    'Rendah' => 'bg-success',
    'Sedang' => 'bg-primary',
    'Tinggi' => 'bg-warning text-dark',
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resepsionis — Kalgaro Guild Hall</title>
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
        .form-control, .form-select {
            background-color: #0f172a;
            border-color: #334155;
            color: #f8fafc;
        }
        .form-control:focus, .form-select:focus {
            background-color: #0f172a;
            border-color: #d97706;
            color: #f8fafc;
            box-shadow: 0 0 0 0.2rem rgba(217, 119, 6, 0.25);
        }
        .quest-item {
            background-color: #0f172a;
            border: 1px solid #1e293b;
            border-radius: 10px;
        }
        .quest-selesai {
            opacity: 0.7;
            border-color: #14532d;
        }
    </style>
</head>
<body>

    <nav class="navbar guild-nav px-3 px-md-4 py-3 mb-4">
        <div class="container">
            <a href="hall.php" class="navbar-brand fw-bold text-gold mb-0 fs-5 text-decoration-none">🛡️ Kalgaro Guild Hall</a>
            <div class="d-flex align-items-center gap-2 gap-md-3 flex-wrap">
                <a href="hall.php" class="btn btn-outline-light btn-sm">Aula</a>
                <a href="receptionist.php" class="btn btn-warning btn-sm fw-semibold">Resepsionis</a>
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

        <div class="row g-4">
            <!-- FORM TAMBAH MISI -->
            <div class="col-lg-4">
                <div class="guild-card p-4 h-100">
                    <h5 class="fw-bold text-gold mb-3">📋 Tempel Misi Baru</h5>
                    <form id="formQuest" action="process/quest_process.php" method="POST" novalidate>
                        <input type="hidden" name="action" value="create">

                        <div class="mb-3">
                            <label for="judul_misi" class="form-label">Judul Misi</label>
                            <input type="text" name="judul_misi" id="judul_misi" class="form-control" maxlength="100" placeholder="Contoh: Buru Goblin Hutan Utara" required>
                            <div class="invalid-feedback">Judul misi wajib diisi (maks. 100 karakter).</div>
                        </div>

                        <div class="mb-3">
                            <label for="tingkat_bahaya" class="form-label">Tingkat Bahaya</label>
                            <select name="tingkat_bahaya" id="tingkat_bahaya" class="form-select" required>
                                <option value="Rendah">Rendah</option>
                                <option value="Sedang">Sedang</option>
                                <option value="Tinggi">Tinggi</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="deskripsi" class="form-label">Deskripsi Misi</label>
                            <textarea name="deskripsi" id="deskripsi" class="form-control" rows="4" placeholder="Jelaskan lokasi, target, atau syarat misi..." required></textarea>
                            <div class="invalid-feedback">Deskripsi misi nggak boleh kosong!</div>
                        </div>

                        <button type="submit" class="btn btn-gold w-100 py-2">Pasang di Papan Misi</button>
                    </form>
                </div>
            </div>

            <!-- PAPAN DAFTAR MISI -->
            <div class="col-lg-8">
                <div class="guild-card p-4 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                        <h5 class="fw-bold text-gold mb-0">⚔️ Papan Misi Resepsionis</h5>
                        <span class="badge bg-dark border border-warning text-gold px-3 py-2">
                            Total Misi: <?= count($quests) ?>
                        </span>
                    </div>

                    <?php if (empty($quests)): ?>
                        <div class="text-center text-secondary py-5">
                            Papan misi masih kosong. Pasang misi pertamamu di sebelah kiri!
                        </div>
                    <?php else: ?>
                        <div class="d-flex flex-column gap-3">
                            <?php foreach ($quests as $q): ?>
                                <?php
                                    $isSelesai = ($q['status_misi'] === 'Selesai');
                                    $nextStatus = $isSelesai ? 'Terbuka' : 'Selesai';
                                    $kelasBahaya = $badgeBahaya[$q['tingkat_bahaya']] ?? 'bg-secondary';
                                ?>
                                <div class="quest-item p-3 <?= $isSelesai ? 'quest-selesai' : '' ?>">
                                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                                        <div>
                                            <h6 class="fw-bold mb-1 <?= $isSelesai ? 'text-decoration-line-through text-secondary' : 'text-gold' ?>">
                                                <?= htmlspecialchars($q['judul_misi']) ?>
                                            </h6>
                                            <small class="text-secondary">
                                                Dipasang oleh <?= htmlspecialchars($q['nama_pembuat']) ?> · <?= date('d M Y H:i', strtotime($q['created_at'])) ?>
                                            </small>
                                        </div>
                                        <div class="d-flex gap-2">
                                            <span class="badge <?= $kelasBahaya ?>"><?= htmlspecialchars($q['tingkat_bahaya']) ?></span>
                                            <span class="badge <?= $isSelesai ? 'bg-success' : 'bg-info text-dark' ?>">
                                                <?= htmlspecialchars($q['status_misi']) ?>
                                            </span>
                                        </div>
                                    </div>

                                    <p class="small mb-3"><?= nl2br(htmlspecialchars($q['deskripsi'])) ?></p>

                                    <?php if ((int)$q['user_id'] === (int)$user_id): ?>
                                        <div class="d-flex gap-2 flex-wrap">
                                            <form action="process/quest_process.php" method="POST" class="d-inline">
                                                <input type="hidden" name="action" value="toggle_status">
                                                <input type="hidden" name="quest_id" value="<?= (int)$q['id'] ?>">
                                                <input type="hidden" name="status_misi" value="<?= $nextStatus ?>">
                                                <button type="submit" class="btn btn-sm <?= $isSelesai ? 'btn-outline-info' : 'btn-outline-success' ?>">
                                                    <?= $isSelesai ? 'Buka Kembali' : 'Tandai Selesai' ?>
                                                </button>
                                            </form>

                                            <form action="process/quest_process.php" method="POST" class="d-inline" onsubmit="return confirm('Tarik misi ini dari papan (Soft Delete)?');">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="quest_id" value="<?= (int)$q['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                            </form>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const formQuest = document.getElementById('formQuest');
        formQuest.addEventListener('submit', function (e) {
            let valid = true;

            const judul = document.getElementById('judul_misi');
            const desk  = document.getElementById('deskripsi');

            if (!judul.value.trim()) {
                judul.classList.add('is-invalid');
                valid = false;
            } else {
                judul.classList.remove('is-invalid');
            }

            if (!desk.value.trim()) {
                desk.classList.add('is-invalid');
                valid = false;
            } else {
                desk.classList.remove('is-invalid');
            }

            if (!valid) {
                e.preventDefault();
            }
        });
    </script>
</body>
</html>