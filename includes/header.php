<?php
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'SubVault') ?> — Personal Subscription & Expense Vault</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen antialiased">
    <nav class="border-b border-slate-800 bg-slate-900/80 backdrop-blur sticky top-0 z-30">
        <div class="max-w-6xl mx-auto px-4 h-16 flex items-center justify-between">
            <a href="index.php" class="flex items-center gap-2.5 font-semibold tracking-tight text-white">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-400"></span>
                <span>SubVault</span>
            </a>
            <div class="flex items-center gap-2 text-sm">
                <a href="index.php" class="px-3 py-1.5 rounded-lg transition <?= $currentPage === 'index.php' ? 'bg-slate-800 text-white' : 'text-slate-400 hover:text-white' ?>">
                    Dashboard
                </a>
                <a href="subscriptions.php" class="px-3 py-1.5 rounded-lg transition <?= $currentPage === 'subscriptions.php' ? 'bg-slate-800 text-white' : 'text-slate-400 hover:text-white' ?>">
                    Subscriptions
                </a>
                <a href="actions/export_csv.php" class="px-3 py-1.5 rounded-lg border border-slate-700 text-slate-300 hover:bg-slate-800 transition">
                    Export CSV
                </a>
            </div>
        </div>
    </nav>
    <main class="max-w-6xl mx-auto px-4 py-8">