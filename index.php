<?php
require_once 'config/database.php';

$stmt = $pdo->query("SELECT COUNT(*) AS total FROM categories");
$row  = $stmt->fetch();

echo "Koneksi sukses! Total kategori di database: " . $row['total'];    