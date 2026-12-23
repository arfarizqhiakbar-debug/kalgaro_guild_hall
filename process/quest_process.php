<?php
require_once __DIR__ . '/../config/database.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../receptionist.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$action  = $_POST['action'] ?? '';

$allowed_bahaya = ['Rendah', 'Sedang', 'Tinggi', 'S-Rank'];
$allowed_status = ['Terbuka', 'Selesai'];

// 1. CREATE — Tambah Misi Baru
if ($action === 'create') {
    $judul_misi     = trim($_POST['judul_misi'] ?? '');
    $deskripsi      = trim($_POST['deskripsi'] ?? '');
    $tingkat_bahaya = trim($_POST['tingkat_bahaya'] ?? 'Rendah');

    if ($judul_misi === '' || strlen($judul_misi) > 100) {
        flash_set('danger', 'Judul misi wajib diisi (maks. 100 karakter).');
        header('Location: ../receptionist.php');
        exit;
    }
    if ($deskripsi === '') {
        flash_set('danger', 'Deskripsi misi wajib diisi.');
        header('Location: ../receptionist.php');
        exit;
    }
    if (!in_array($tingkat_bahaya, $allowed_bahaya, true)) {
        flash_set('danger', 'Tingkat bahaya tidak valid.');
        header('Location: ../receptionist.php');
        exit;
    }

    $stmt = $pdo->prepare("INSERT INTO quests (user_id, judul_misi, deskripsi, tingkat_bahaya) VALUES (?, ?, ?, ?)");
    $stmt->execute([$user_id, $judul_misi, $deskripsi, $tingkat_bahaya]);

    flash_set('success', 'Misi baru berhasil ditempel di papan Resepsionis!');
    header('Location: ../receptionist.php');
    exit;
}

// 2. TOGGLE STATUS — Ubah Status (Terbuka <-> Selesai)
if ($action === 'toggle_status') {
    $quest_id    = (int) ($_POST['quest_id'] ?? 0);
    $status_baru = trim($_POST['status_misi'] ?? '');

    if ($quest_id <= 0 || !in_array($status_baru, $allowed_status, true)) {
        flash_set('danger', 'Data status misi tidak valid.');
        header('Location: ../receptionist.php');
        exit;
    }

    $stmt = $pdo->prepare("UPDATE quests SET status_misi = ? WHERE id = ? AND user_id = ? AND deleted_at IS NULL");
    $stmt->execute([$status_baru, $quest_id, $user_id]);

    flash_set('success', 'Status misi diubah menjadi ' . $status_baru . '!');
    header('Location: ../receptionist.php');
    exit;
}

// 3. DELETE — Soft Delete Misi
if ($action === 'delete') {
    $quest_id = (int) ($_POST['quest_id'] ?? 0);

    if ($quest_id <= 0) {
        flash_set('danger', 'Misi tidak valid.');
        header('Location: ../receptionist.php');
        exit;
    }

    $stmt = $pdo->prepare("UPDATE quests SET deleted_at = NOW() WHERE id = ? AND user_id = ? AND deleted_at IS NULL");
    $stmt->execute([$quest_id, $user_id]);

    flash_set('info', 'Misi berhasil ditarik dari papan (Soft Delete).');
    header('Location: ../receptionist.php');
    exit;
}

header('Location: ../receptionist.php');
exit;