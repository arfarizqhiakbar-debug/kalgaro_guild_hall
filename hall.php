<?php
require_once __DIR__ . '/config/database.php';
require_login();

$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT id, username, nama, role_guild, rank_guild, saldo, avatar FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    header('Location: logout.php');
    exit;
}

$stmtDonasi = $pdo->prepare("
    SELECT d.id, d.user_id, d.target_fasilitas, d.jumlah_koin, d.pesan_dukungan, d.created_at, u.nama AS nama_donatur
    FROM donations d
    JOIN users u ON d.user_id = u.id
    WHERE d.deleted_at IS NULL
    ORDER BY d.created_at DESC
");
$stmtDonasi->execute();
$donations = $stmtDonasi->fetchAll();

$totalDonasi = array_sum(array_column($donations, 'jumlah_koin'));
$stmtChat = $pdo->prepare("
    SELECT c.id, c.pesan, c.created_at, u.nama AS nama_pengirim
    FROM chat_logs c
    JOIN users u ON c.user_id = u.id
    ORDER BY c.created_at DESC
    LIMIT 20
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

$fasilitas_list = ['Air Mancur Mana', 'Perpustakaan Kuno', 'Taman Lentera', 'Kedai Istirahat'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aula Utama — Kalgaro Guild Hall</title>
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
        .guild-card-gold {
            background-color: #131d33;
            border: 1.5px solid #d97706;
            border-radius: 12px;
        }
        .saldo-box {
            background-color: #0b1120;
            border: 1px dashed #475569;
            border-radius: 10px;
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
        .table-dark-custom {
            --bs-table-bg: transparent;
            --bs-table-border-color: #1e293b;
            --bs-table-color: #e2e8f0;
        }
    </style>
</head>
<body>

    <nav class="navbar guild-nav px-3 px-md-4 py-3 mb-4">
        <div class="container">
            <span class="navbar-brand fw-bold text-gold mb-0 fs-5">🛡️ Kalgaro Guild Hall</span>
            <div class="d-flex align-items-center gap-3">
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

        <div class="guild-card-gold p-4 text-center mb-4">
            <div class="fs-1 mb-2">⚔️</div>
            <h2 class="fw-bold mb-0"><?= htmlspecialchars($user['nama']) ?></h2>
            <p class="text-secondary mb-2">@<?= htmlspecialchars($user['username']) ?></p>
            <div class="d-flex justify-content-center gap-2 mb-3">
                <span class="badge bg-primary"><?= htmlspecialchars($user['role_guild']) ?></span>
                <span class="badge bg-warning text-dark"><?= htmlspecialchars($user['rank_guild']) ?></span>
            </div>
            <div class="saldo-box p-3 mx-auto" style="max-width: 520px;">
                <small class="text-secondary d-block">Saldo Kas Petualang</small>
                <span class="fs-3 fw-bold text-gold"><?= number_format((int)$user['saldo'], 0, ',', '.') ?> Koin</span>
            </div>
        </div>

        <div class="row g-4">
            <!-- FORM CREATE DONASI -->
            <div class="col-lg-4">
                <div class="guild-card p-4 h-100">
                    <h5 class="fw-bold text-gold mb-3">🏗️ Salurkan Donasi</h5>
                    <form id="formDonasi" action="process/donation_process.php" method="POST" novalidate>
                        <input type="hidden" name="action" value="create">

                        <div class="mb-3">
                            <label for="target_fasilitas" class="form-label">Pilih Fasilitas Guild</label>
                            <select name="target_fasilitas" id="target_fasilitas" class="form-select" required>
                                <option value="">-- Pilih Fasilitas --</option>
                                <?php foreach ($fasilitas_list as $f): ?>
                                    <option value="<?= htmlspecialchars($f) ?>"><?= htmlspecialchars($f) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback">Pilih salah satu fasilitas dulu ya!</div>
                        </div>

                        <div class="mb-3">
                            <label for="jumlah_koin" class="form-label">Jumlah Koin (Min. 100)</label>
                            <input type="number" name="jumlah_koin" id="jumlah_koin" class="form-control" min="100" step="50" placeholder="Contoh: 500" required>
                            <div id="koinError" class="invalid-feedback">Minimal donasi 100 Koin dan tidak boleh melebihi saldo!</div>
                        </div>

                        <div class="mb-3">
                            <label for="pesan_dukungan" class="form-label">Pesan Dukungan</label>
                            <textarea name="pesan_dukungan" id="pesan_dukungan" class="form-control" rows="3" maxlength="150" placeholder="Semangat membangun markas!"></textarea>
                        </div>

                        <button type="submit" class="btn btn-gold w-100 py-2">Kirim Donasi</button>
                    </form>
                </div>
            </div>

            <!-- TABEL READ / UPDATE / SOFT DELETE DONASI -->
            <div class="col-lg-8">
                <div class="guild-card p-4 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                        <h5 class="fw-bold text-gold mb-0">📜 Papan Riwayat Donasi</h5>
                        <span class="badge bg-dark border border-warning text-gold px-3 py-2">
                            Total Terkumpul: <?= number_format($totalDonasi, 0, ',', '.') ?> Koin
                        </span>
                    </div>

                    <?php if (empty($donations)): ?>
                        <div class="text-center text-secondary py-5">
                            Belum ada donasi yang tercatat. Jadilah petualang pertama yang menyumbang!
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-dark-custom align-middle mb-0">
                                <thead>
                                    <tr class="text-secondary small">
                                        <th>Petualang</th>
                                        <th>Fasilitas</th>
                                        <th>Jumlah</th>
                                        <th>Pesan</th>
                                        <th class="text-end">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($donations as $d): ?>
                                        <tr>
                                            <td class="fw-semibold"><?= htmlspecialchars($d['nama_donatur']) ?></td>
                                            <td><span class="badge bg-secondary"><?= htmlspecialchars($d['target_fasilitas']) ?></span></td>
                                            <td class="text-gold fw-bold"><?= number_format((int)$d['jumlah_koin'], 0, ',', '.') ?></td>
                                            <td class="small text-secondary"><?= $d['pesan_dukungan'] ? htmlspecialchars($d['pesan_dukungan']) : '<em>-</em>' ?></td>
                                            <td class="text-end text-nowrap">
                                                <?php if ((int)$d['user_id'] === (int)$user_id): ?>
                                                    <button type="button"
                                                        class="btn btn-outline-warning btn-sm me-1 btn-edit"
                                                        data-id="<?= (int)$d['id'] ?>"
                                                        data-fasilitas="<?= htmlspecialchars($d['target_fasilitas']) ?>"
                                                        data-pesan="<?= htmlspecialchars($d['pesan_dukungan'] ?? '') ?>">
                                                        Edit
                                                    </button>

                                                    <form action="process/donation_process.php" method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin membatalkan donasi ini? Koin akan dikembalikan ke saldo.');">
                                                        <input type="hidden" name="action" value="delete">
                                                        <input type="hidden" name="donation_id" value="<?= (int)$d['id'] ?>">
                                                        <button type="submit" class="btn btn-outline-danger btn-sm">Batal</button>
                                                    </form>
                                                <?php else: ?>
                                                    <small class="text-secondary">-</small>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <!-- RUANG OBROLAN (CHAT LOGS) -->
        <div class="guild-card p-4 mt-4">
            <h5 class="fw-bold text-gold mb-3">💬 Obrolan Aula Guild</h5>

            <form action="process/chat_process.php" method="POST" class="d-flex gap-2 mb-3">
                <input type="text" name="pesan" class="form-control" maxlength="150" placeholder="Tulis pesan untuk petualang lain..." required>
                <button type="submit" class="btn btn-gold px-4">Kirim</button>
            </form>

            <?php if (empty($chats)): ?>
                <div class="text-secondary small text-center py-3">
                    Belum ada obrolan. Sapa teman-teman guild dulu yuk!
                </div>
            <?php else: ?>
                <div class="d-flex flex-column gap-2" style="max-height: 260px; overflow-y: auto;">
                    <?php foreach ($chats as $c): ?>
                        <div class="p-2 px-3 rounded" style="background-color: #0f172a; border: 1px solid #1e293b;">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="fw-semibold text-gold small"><?= htmlspecialchars($c['nama_pengirim']) ?></span>
                                <small class="text-secondary"><?= date('d M H:i', strtotime($c['created_at'])) ?></small>
                            </div>
                            <div class="small"><?= htmlspecialchars($c['pesan']) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- MODAL EDIT DONASI -->
    <div class="modal fade" id="editModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content guild-card-gold">
                <form action="process/donation_process.php" method="POST">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="donation_id" id="edit_id">

                    <div class="modal-header border-secondary">
                        <h5 class="modal-title text-gold fw-bold">✏️ Edit Catatan Donasi</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="edit_fasilitas" class="form-label">Fasilitas Guild</label>
                            <select name="target_fasilitas" id="edit_fasilitas" class="form-select" required>
                                <?php foreach ($fasilitas_list as $f): ?>
                                    <option value="<?= htmlspecialchars($f) ?>"><?= htmlspecialchars($f) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-2">
                            <label for="edit_pesan" class="form-label">Pesan Dukungan</label>
                            <textarea name="pesan_dukungan" id="edit_pesan" class="form-control" rows="3" maxlength="150"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer border-secondary">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                        <button type="submit" class="btn btn-gold">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const userSaldo = <?= (int)$user['saldo'] ?>;

        const formDonasi = document.getElementById('formDonasi');
        formDonasi.addEventListener('submit', function (e) {
            let valid = true;

            const fasilitas = document.getElementById('target_fasilitas');
            const koin      = document.getElementById('jumlah_koin');
            const koinVal   = parseInt(koin.value, 10);
            const koinError = document.getElementById('koinError');

            if (!fasilitas.value) {
                fasilitas.classList.add('is-invalid');
                valid = false;
            } else {
                fasilitas.classList.remove('is-invalid');
            }

            if (isNaN(koinVal) || koinVal < 100) {
                koinError.textContent = 'Minimal donasi adalah 100 Koin!';
                koin.classList.add('is-invalid');
                valid = false;
            } else if (koinVal > userSaldo) {
                koinError.textContent = 'Saldo kamu tidak cukup! Maksimal: ' + userSaldo.toLocaleString('id-ID') + ' Koin.';
                koin.classList.add('is-invalid');
                valid = false;
            } else {
                koin.classList.remove('is-invalid');
            }

            if (!valid) {
                e.preventDefault();
            }
        });

        const editModal = new bootstrap.Modal(document.getElementById('editModal'));
        document.querySelectorAll('.btn-edit').forEach(btn => {
            btn.addEventListener('click', function () {
                document.getElementById('edit_id').value = this.dataset.id;
                document.getElementById('edit_fasilitas').value = this.dataset.fasilitas;
                document.getElementById('edit_pesan').value = this.dataset.pesan;
                editModal.show();
            });
        });
    </script>
</body>
</html>