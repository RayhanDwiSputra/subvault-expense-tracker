<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

$pageTitle = 'Dashboard';

$subs = $pdo->query("
    SELECT s.*, c.name AS category_name, c.color_hex
    FROM subscriptions s
    LEFT JOIN categories c ON s.category_id = c.id
    ORDER BY s.next_due_date ASC
")->fetchAll();

$activeCount      = 0;
$monthlyTotal     = 0.0;
$yearlyTotal      = 0.0;
$dueSoonCount     = 0;
$overdueCount     = 0;
$categoryTotals   = [];
$cycleTotals      = ['weekly' => 0.0, 'monthly' => 0.0, 'yearly' => 0.0];
$upcomingSubs     = [];

foreach ($subs as $sub) {
    $price = (float)$sub['price'];
    $cycle = $sub['billing_cycle'];
    $days  = daysUntil($sub['next_due_date']);

    if ($days < 0 && $sub['status'] === 'active') {
        $overdueCount++;
    } elseif ($days >= 0 && $days <= 7 && $sub['status'] === 'active') {
        $dueSoonCount++;
    }

    if ($sub['status'] === 'active') {
        $activeCount++;

        $monthlyEquiv = match ($cycle) {
            'weekly' => $price * (52 / 12),
            'yearly' => $price / 12,
            default  => $price,
        };

        $monthlyTotal += $monthlyEquiv;
        $yearlyTotal  += $monthlyEquiv * 12;

        $catName = $sub['category_name'] ?? 'Uncategorized';
        if (!isset($categoryTotals[$catName])) {
            $categoryTotals[$catName] = [
                'total' => 0.0,
                'color' => $sub['color_hex'] ?? '#64748b',
            ];
        }
        $categoryTotals[$catName]['total'] += $monthlyEquiv;

        if (isset($cycleTotals[$cycle])) {
            $cycleTotals[$cycle] += $monthlyEquiv;
        }
    }

    if ($sub['status'] === 'active' && $days <= 14) {
        $upcomingSubs[] = $sub;
    }
}

uasort($categoryTotals, static fn($a, $b) => $b['total'] <=> $a['total']);

$chartLabels = array_keys($categoryTotals);
$chartValues = array_map(static fn($item) => round($item['total'], 2), array_values($categoryTotals));
$chartColors = array_map(static fn($item) => $item['color'], array_values($categoryTotals));

require_once 'includes/header.php';
?>

<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-white tracking-tight">Dashboard</h1>
        <p class="text-sm text-slate-400 mt-1">Estimated recurring burn rate and upcoming renewals.</p>
    </div>
    <a href="subscriptions.php"
       class="inline-flex items-center justify-center rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-semibold text-sm px-4 py-2.5 transition w-fit">
        + Manage Subscriptions
    </a>
</div>

<!-- KPI Cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5">
        <p class="text-xs uppercase tracking-wider text-slate-400">Est. Monthly Spend</p>
        <p class="text-2xl font-bold text-white mt-2"><?= formatRupiah($monthlyTotal) ?></p>
        <p class="text-xs text-slate-500 mt-1">Active services normalized</p>
    </div>

    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5">
        <p class="text-xs uppercase tracking-wider text-slate-400">Est. Yearly Spend</p>
        <p class="text-2xl font-bold text-white mt-2"><?= formatRupiah($yearlyTotal) ?></p>
        <p class="text-xs text-slate-500 mt-1">12-month projection</p>
    </div>

    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5">
        <p class="text-xs uppercase tracking-wider text-slate-400">Active Subscriptions</p>
        <p class="text-2xl font-bold text-emerald-400 mt-2"><?= $activeCount ?></p>
        <p class="text-xs text-slate-500 mt-1">Out of <?= count($subs) ?> total records</p>
    </div>

    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5">
        <p class="text-xs uppercase tracking-wider text-slate-400">Due Soon / Overdue</p>
        <p class="text-2xl font-bold text-amber-400 mt-2">
            <?= $dueSoonCount ?> <span class="text-sm font-normal text-slate-400">/</span>
            <span class="text-rose-400"><?= $overdueCount ?></span>
        </p>
        <p class="text-xs text-slate-500 mt-1">Within 7d / past due date</p>
    </div>
</div>

<!-- Charts -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
    <section class="lg:col-span-1 bg-slate-900 border border-slate-800 rounded-2xl p-5">
        <h2 class="text-base font-semibold text-white mb-1">Spend by Category</h2>
        <p class="text-xs text-slate-400 mb-4">Monthly equivalent (active only)</p>
        <?php if (empty($chartValues)): ?>
            <p class="text-sm text-slate-500 py-12 text-center">No active subscriptions to chart.</p>
        <?php else: ?>
            <div class="h-64 flex items-center justify-center">
                <canvas id="categoryChart"></canvas>
            </div>
        <?php endif; ?>
    </section>

    <section class="lg:col-span-2 bg-slate-900 border border-slate-800 rounded-2xl p-5">
        <h2 class="text-base font-semibold text-white mb-1">Monthly Equivalent by Billing Cycle</h2>
        <p class="text-xs text-slate-400 mb-4">Comparison across weekly, monthly, and yearly plans</p>
        <div class="h-64">
            <canvas id="cycleChart"></canvas>
        </div>
    </section>
</div>

<!-- Upcoming & Overdue -->
<section class="bg-slate-900 border border-slate-800 rounded-2xl overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-800 flex items-center justify-between">
        <div>
            <h2 class="text-base font-semibold text-white">Upcoming & Overdue Renewals</h2>
            <p class="text-xs text-slate-400">Active subscriptions due within 14 days or already overdue</p>
        </div>
        <a href="subscriptions.php" class="text-xs text-emerald-400 hover:underline">View all</a>
    </div>

    <?php if (empty($upcomingSubs)): ?>
        <div class="p-8 text-center text-sm text-slate-400">
            No urgent renewals in the next 14 days.
        </div>
    <?php else: ?>
        <div class="divide-y divide-slate-800">
            <?php foreach ($upcomingSubs as $item): ?>
                <?php
                $days = daysUntil($item['next_due_date']);
                $label = $days < 0 ? abs($days) . 'd overdue' : ($days === 0 ? 'Due today' : 'in ' . $days . 'd');
                $badge = $days < 0
                    ? 'bg-rose-500/15 text-rose-300 border-rose-500/30'
                    : ($days <= 3 ? 'bg-amber-500/15 text-amber-300 border-amber-500/30' : 'bg-slate-800 text-slate-300 border-slate-700');
                ?>
                <div class="px-5 py-3.5 flex items-center justify-between gap-4">
                    <div>
                        <div class="font-medium text-white"><?= e($item['service_name']) ?></div>
                        <div class="text-xs text-slate-400">
                            <?= e($item['category_name'] ?? 'Uncategorized') ?> · <?= date('d M Y', strtotime($item['next_due_date'])) ?>
                        </div>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-sm font-medium text-white"><?= formatRupiah($item['price']) ?></span>
                        <span class="px-2.5 py-1 rounded-full text-xs border <?= $badge ?>"><?= e($label) ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<script>
(() => {
    const catLabels = <?= json_encode($chartLabels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    const catValues = <?= json_encode($chartValues) ?>;
    const catColors = <?= json_encode($chartColors) ?>;

    const catCanvas = document.getElementById('categoryChart');
    if (catCanvas && catValues.length > 0) {
        new Chart(catCanvas, {
            type: 'doughnut',
            data: {
                labels: catLabels,
                datasets: [{
                    data: catValues,
                    backgroundColor: catColors,
                    borderColor: '#0f172a',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { color: '#cbd5e1', boxWidth: 12, padding: 14 }
                    }
                }
            }
        });
    }

    const cycleCanvas = document.getElementById('cycleChart');
    if (cycleCanvas) {
        new Chart(cycleCanvas, {
            type: 'bar',
            data: {
                labels: ['Weekly', 'Monthly', 'Yearly'],
                datasets: [{
                    label: 'Monthly Equivalent (IDR)',
                    data: [
                        <?= round($cycleTotals['weekly'], 2) ?>,
                        <?= round($cycleTotals['monthly'], 2) ?>,
                        <?= round($cycleTotals['yearly'], 2) ?>
                    ],
                    backgroundColor: ['#38bdf8', '#10b981', '#a855f7'],
                    borderRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    x: { ticks: { color: '#94a3b8' }, grid: { display: false } },
                    y: {
                        ticks: {
                            color: '#94a3b8',
                            callback: (val) => 'Rp ' + Number(val).toLocaleString('id-ID')
                        },
                        grid: { color: '#1e293b' }
                    }
                }
            }
        });
    }
})();
</script>

<?php require_once 'includes/footer.php'; ?>