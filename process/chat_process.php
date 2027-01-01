<?php
require_once __DIR__ . '/../config/database.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../chill.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$pesan   = trim($_POST['pesan'] ?? '');

if ($pesan === '' || strlen($pesan) > 150) {
    flash_set('danger', 'Pesan harus diisi (maksimal 150 karakter).');
    header('Location: ../chill.php');
    exit;
}

$stmt = $pdo->prepare("INSERT INTO chat_logs (user_id, pesan) VALUES (?, ?)");
$stmt->execute([$user_id, $pesan]);

header('Location: ../chill.php');
exit;