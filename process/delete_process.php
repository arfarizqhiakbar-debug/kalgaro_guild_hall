<?php
session_start();
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../hall.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$password = $_POST['confirmDeletePassword'] ?? '';

$stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user || !password_verify($password, $user['password'])) {
    header('Location: ../hall.php?error=invalid_password');
    exit;
}   

try{
    $deleteStmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $deleteStmt->execute([$user_id]);

    $SESSION = [];
    session_destroy();

    header('Location: ../index.php?message=account_deleted');
    exit;
} catch (PDOException $e) {
    header('Location: ../hall.php?error=delete_failed');
    exit;
}