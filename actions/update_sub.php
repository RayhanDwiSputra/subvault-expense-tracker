<?php
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../subscriptions.php');
    exit;
}

$id           = (int)($_POST['id'] ?? 0);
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
    $id <= 0 ||
    $serviceName === '' ||
    $categoryId <= 0 ||
    $price <= 0 ||
    !in_array($billingCycle, $allowedCycles, true) ||
    !in_array($status, $allowedStatus, true) ||
    $nextDueDate === ''
) {
    header('Location: ../edit_sub.php?id=' . $id . '&error=invalid_input');
    exit;
}

try {
    $stmt = $pdo->prepare("
        UPDATE subscriptions
        SET category_id = :category_id,
            service_name = :service_name,
            price = :price,
            billing_cycle = :billing_cycle,
            next_due_date = :next_due_date,
            status = :status,
            notes = :notes
        WHERE id = :id
    ");

    $stmt->execute([
        ':id'            => $id,
        ':category_id'   => $categoryId,
        ':service_name'  => $serviceName,
        ':price'         => $price,
        ':billing_cycle' => $billingCycle,
        ':next_due_date' => $nextDueDate,
        ':status'        => $status,
        ':notes'         => $notes !== '' ? $notes : null,
    ]);

    header('Location: ../subscriptions.php?success=updated');
    exit;
} catch (PDOException $e) {
    header('Location: ../edit_sub.php?id=' . $id . '&error=db_error');
    exit;
}