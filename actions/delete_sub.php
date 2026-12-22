<?php
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../subscriptions.php');
    exit;
}

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) {
    header('Location: ../subscriptions.php?error=invalid_id');
    exit;
}

try {
    $stmt = $pdo->prepare('DELETE FROM subscriptions WHERE id = :id');
    $stmt->execute([':id' => $id]);

    header('Location: ../subscriptions.php?success=deleted');
    exit;
} catch (PDOException $e) {
    header('Location: ../subscriptions.php?error=db_error');
    exit;
}