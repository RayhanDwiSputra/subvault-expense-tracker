<?php
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../subscriptions.php');
    exit;
}

$serviceName  = trim($_POST['service_name'] ?? '');
$categoryId   = (int)($_POST['category_id'] ?? 0);
$price        = (float)($_POST['price'] ?? 0);
$billingCycle = $_POST['billing_cycle'] ?? 'monthly';
$nextDueDate  = $_POST['next_due_date'] ?? '';
$status       = $_POST['status'] ?? 'active';
$notes        = trim($_POST['notes'] ?? '');

$allowedCycles = ['weekly', 'monthly', 'yearly'];
$allowedStatus = ['active', 'paused', 'cancelled'];

if (
    $serviceName === '' ||
    $categoryId <= 0 ||
    $price <= 0 ||
    !in_array($billingCycle, $allowedCycles, true) ||
    !in_array($status, $allowedStatus, true) ||
    $nextDueDate === ''
) {
    header('Location: ../subscriptions.php?error=invalid_input');
    exit;
}

try {
    $stmt = $pdo->prepare("
        INSERT INTO subscriptions
            (category_id, service_name, price, billing_cycle, next_due_date, status, notes)
        VALUES
            (:category_id, :service_name, :price, :billing_cycle, :next_due_date, :status, :notes)
    ");

    $stmt->execute([
        ':category_id'   => $categoryId,
        ':service_name'  => $serviceName,
        ':price'         => $price,
        ':billing_cycle' => $billingCycle,
        ':next_due_date' => $nextDueDate,
        ':status'        => $status,
        ':notes'         => $notes !== '' ? $notes : null,
    ]);

    header('Location: ../subscriptions.php?success=added');
    exit;
} catch (PDOException $e) {
    header('Location: ../subscriptions.php?error=db_error');
    exit;
}