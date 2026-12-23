<?php
require_once __DIR__ . '/../config/database.php';

$stmt = $pdo->query("
    SELECT s.id, s.service_name, c.name AS category_name, s.price, s.billing_cycle,
           s.next_due_date, s.status, s.notes, s.created_at
    FROM subscriptions s
    LEFT JOIN categories c ON s.category_id = c.id
    ORDER BY s.next_due_date ASC
");
$rows = $stmt->fetchAll();

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="subvault-subscriptions-' . date('Y-m-d') . '.csv"');

$out = fopen('php://output', 'w');
// UTF-8 BOM agar Excel membaca karakter dengan benar
fwrite($out, "\xEF\xBB\xBF");

fputcsv($out, [
    'ID', 'Service Name', 'Category', 'Price (IDR)',
    'Billing Cycle', 'Next Due Date', 'Status', 'Notes', 'Created At'
]);

$sanitizeCsv = static function ($value): string {
    $str = (string)($value ?? '');
    if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
        $str = "'" . $str;
    }
    return $str;
};

foreach ($rows as $row) {
    fputcsv($out, [
        (int)$row['id'],
        $sanitizeCsv($row['service_name']),
        $sanitizeCsv($row['category_name'] ?? 'Uncategorized'),
        (float)$row['price'],
        $sanitizeCsv($row['billing_cycle']),
        $sanitizeCsv($row['next_due_date']),
        $sanitizeCsv($row['status']),
        $sanitizeCsv($row['notes'] ?? ''),
        $sanitizeCsv($row['created_at'] ?? ''),
    ]);
}

fclose($out);
exit;