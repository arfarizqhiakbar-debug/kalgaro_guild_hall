<?php
require_once __DIR__ . '/../config/database.php';

require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../donation.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$action  = $_POST['action'] ?? '';

$allowed_fasilitas = ['Air Mancur Mana', 'Perpustakaan Kuno', 'Taman Lentera', 'Kedai Istirahat'];

// 1. CREATE — Tambah Donasi Baru
if ($action === 'create') {
    $target_fasilitas = trim($_POST['target_fasilitas'] ?? '');
    $jumlah_koin      = (int) ($_POST['jumlah_koin'] ?? 0);
    $pesan_dukungan   = trim($_POST['pesan_dukungan'] ?? '');

    if (!in_array($target_fasilitas, $allowed_fasilitas, true)) {
        flash_set('danger', 'Fasilitas tidak valid!');
        header('Location: ../donation.php');
        exit;
    }
    if ($jumlah_koin < 100) {
        flash_set('danger', 'Minimal donasi adalah 100 Koin!');
        header('Location: ../donation.php');
        exit;
    }

    try {
        $pdo->beginTransaction();

        $stmtSaldo = $pdo->prepare("SELECT saldo FROM users WHERE id = ? FOR UPDATE");
        $stmtSaldo->execute([$user_id]);
        $saldo = (int) $stmtSaldo->fetchColumn();

        if ($jumlah_koin > $saldo) {
            $pdo->rollBack();
            flash_set('danger', 'Saldo koin tidak mencukupi! Saldo kamu: ' . number_format($saldo, 0, ',', '.'));
            header('Location: ../donation.php');
            exit;
        }

        $stmtIns = $pdo->prepare("INSERT INTO donations (user_id, target_fasilitas, jumlah_koin, pesan_dukungan) VALUES (?, ?, ?, ?)");
        $stmtIns->execute([$user_id, $target_fasilitas, $jumlah_koin, $pesan_dukungan]);

        $stmtUpd = $pdo->prepare("UPDATE users SET saldo = saldo - ? WHERE id = ?");
        $stmtUpd->execute([$jumlah_koin, $user_id]);

        $pdo->commit();
        flash_set('success', 'Donasi ' . number_format($jumlah_koin, 0, ',', '.') . ' Koin untuk ' . $target_fasilitas . ' berhasil!');
    } catch (Exception $e) {
        $pdo->rollBack();
        flash_set('danger', 'Terjadi kesalahan saat menyimpan donasi.');
    }

    header('Location: ../donation.php');
    exit;
}

// 2. UPDATE — Edit Fasilitas & Pesan Donasi
if ($action === 'update') {
    $donation_id      = (int) ($_POST['donation_id'] ?? 0);
    $target_fasilitas = trim($_POST['target_fasilitas'] ?? '');
    $pesan_dukungan   = trim($_POST['pesan_dukungan'] ?? '');

    if ($donation_id <= 0 || !in_array($target_fasilitas, $allowed_fasilitas, true)) {
        flash_set('danger', 'Data edit tidak valid!');
        header('Location: ../donation.php');
        exit;
    }

    $stmt = $pdo->prepare("UPDATE donations SET target_fasilitas = ?, pesan_dukungan = ? WHERE id = ? AND user_id = ? AND deleted_at IS NULL");
    $stmt->execute([$target_fasilitas, $pesan_dukungan, $donation_id, $user_id]);

    flash_set('success', 'Catatan donasi berhasil diperbarui!');
    header('Location: ../donation.php');
    exit;
}

// 3. SOFT DELETE — Batalkan Donasi (Saldo Kembali)
if ($action === 'delete') {
    $donation_id = (int) ($_POST['donation_id'] ?? 0);

    try {
        $pdo->beginTransaction();

        $stmtFind = $pdo->prepare("SELECT jumlah_koin FROM donations WHERE id = ? AND user_id = ? AND deleted_at IS NULL FOR UPDATE");
        $stmtFind->execute([$donation_id, $user_id]);
        $donasi = $stmtFind->fetch();

        if (!$donasi) {
            $pdo->rollBack();
            flash_set('danger', 'Donasi tidak ditemukan atau sudah dibatalkan.');
            header('Location: ../donation.php');
            exit;
        }

        $stmtDel = $pdo->prepare("UPDATE donations SET deleted_at = NOW() WHERE id = ? AND user_id = ?");
        $stmtDel->execute([$donation_id, $user_id]);

        $stmtRef = $pdo->prepare("UPDATE users SET saldo = saldo + ? WHERE id = ?");
        $stmtRef->execute([(int) $donasi['jumlah_koin'], $user_id]);

        $pdo->commit();
        flash_set('info', 'Donasi dibatalkan (Soft Delete) & ' . number_format($donasi['jumlah_koin'], 0, ',', '.') . ' Koin dikembalikan.');
    } catch (Exception $e) {
        $pdo->rollBack();
        flash_set('danger', 'Gagal membatalkan donasi.');
    }

    header('Location: ../donation.php');
    exit;
}

header('Location: ../donation.php');
exit;