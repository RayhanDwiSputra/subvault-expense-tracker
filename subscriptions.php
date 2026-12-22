<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

$pageTitle = 'Subscriptions';

// Filter & search parameters
$search     = trim($_GET['q'] ?? '');
$categoryId = (int)($_GET['category_id'] ?? 0);
$status     = $_GET['status'] ?? '';

// Ambil semua kategori untuk dropdown form & filter
$categories = $pdo->query("SELECT id, name, color_hex FROM categories ORDER BY name ASC")->fetchAll();

// Query langganan dengan filter opsional
$sql = "
    SELECT s.*, c.name AS category_name, c.color_hex
    FROM subscriptions s
    LEFT JOIN categories c ON s.category_id = c.id
    WHERE 1=1
";
$params = [];

if ($search !== '') {
    $sql .= ' AND (s.service_name LIKE :q OR s.notes LIKE :q)';
    $params[':q'] = '%' . $search . '%';
}
if ($categoryId > 0) {
    $sql .= ' AND s.category_id = :category_id';
    $params[':category_id'] = $categoryId;
}
if (in_array($status, ['active', 'paused', 'cancelled'], true)) {
    $sql .= ' AND s.status = :status';
    $params[':status'] = $status;
}

$sql .= ' ORDER BY s.next_due_date ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$subscriptions = $stmt->fetchAll();

require_once 'includes/header.php';
?>

<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-white tracking-tight">Subscriptions</h1>
        <p class="text-sm text-slate-400 mt-1">Manage your recurring services, billing cycles, and due dates.</p>
    </div>
    <span class="text-xs px-3 py-1.5 rounded-full bg-slate-900 border border-slate-800 text-slate-300 w-fit">
        Total: <strong class="text-white"><?= count($subscriptions) ?></strong> services
    </span>
</div>

<?php if (isset($_GET['success'])): ?>
    <?php
    $successMsg = match ($_GET['success']) {
        'added'   => 'Subscription successfully added to your vault.',
        'updated' => 'Subscription updated.',
        'deleted' => 'Subscription deleted.',
        default   => 'Action completed.',
    };
    ?>
    <div class="mb-6 rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300">
        <?= e($successMsg) ?>
    </div>
<?php elseif (isset($_GET['error'])): ?>
    <?php
    $errorMsg = match ($_GET['error']) {
        'invalid_input' => 'Please fill in all required fields with valid values.',
        'invalid_id'    => 'Invalid subscription ID.',
        'not_found'     => 'Subscription not found.',
        default         => 'Database error occurred. Please try again.',
    };
    ?>
    <div class="mb-6 rounded-xl border border-rose-500/30 bg-rose-500/10 px-4 py-3 text-sm text-rose-300">
        <?= e($errorMsg) ?>
    </div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Form Tambah Langganan -->
    <section class="lg:col-span-1 bg-slate-900 border border-slate-800 rounded-2xl p-5 h-fit">
        <h2 class="text-base font-semibold text-white mb-4">Add New Subscription</h2>
        <form action="actions/add_sub.php" method="POST" class="space-y-4">
            <div>
                <label class="block text-xs font-medium text-slate-400 mb-1.5">Service Name</label>
                <input type="text" name="service_name" required placeholder="e.g. IndiHome 30 Mbps"
                       class="w-full rounded-xl bg-slate-950 border border-slate-800 px-3.5 py-2.5 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-emerald-500">
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-400 mb-1.5">Category</label>
                <select name="category_id" required
                        class="w-full rounded-xl bg-slate-950 border border-slate-800 px-3.5 py-2.5 text-sm text-white focus:outline-none focus:border-emerald-500">
                    <option value="">-- Select category --</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int)$cat['id'] ?>"><?= e($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-slate-400 mb-1.5">Price (IDR)</label>
                    <input type="number" name="price" min="1" step="0.01" required placeholder="150000"
                           class="w-full rounded-xl bg-slate-950 border border-slate-800 px-3.5 py-2.5 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-emerald-500">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-400 mb-1.5">Billing Cycle</label>
                    <select name="billing_cycle"
                            class="w-full rounded-xl bg-slate-950 border border-slate-800 px-3.5 py-2.5 text-sm text-white focus:outline-none focus:border-emerald-500">
                        <option value="monthly">Monthly</option>
                        <option value="weekly">Weekly</option>
                        <option value="yearly">Yearly</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-slate-400 mb-1.5">Next Due Date</label>
                    <input type="date" name="next_due_date" required
                           class="w-full rounded-xl bg-slate-950 border border-slate-800 px-3.5 py-2.5 text-sm text-white focus:outline-none focus:border-emerald-500">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-400 mb-1.5">Status</label>
                    <select name="status"
                            class="w-full rounded-xl bg-slate-950 border border-slate-800 px-3.5 py-2.5 text-sm text-white focus:outline-none focus:border-emerald-500">
                        <option value="active">Active</option>
                        <option value="paused">Paused</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-400 mb-1.5">Notes (Optional)</label>
                <textarea name="notes" rows="2" placeholder="Account email, auto-pay info..."
                          class="w-full rounded-xl bg-slate-950 border border-slate-800 px-3.5 py-2 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-emerald-500"></textarea>
            </div>

            <button type="submit"
                    class="w-full rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-semibold text-sm py-2.5 transition">
                + Add Subscription
            </button>
        </form>
    </section>

    <!-- Daftar Langganan -->
    <section class="lg:col-span-2 bg-slate-900 border border-slate-800 rounded-2xl overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-800 flex items-center justify-between">
            <h2 class="text-base font-semibold text-white">Your Subscriptions</h2>
            <?php if ($search !== '' || $categoryId > 0 || $status !== ''): ?>
                <a href="subscriptions.php" class="text-xs text-emerald-400 hover:underline">Reset filters</a>
            <?php endif; ?>
        </div>

        <!-- Filter & Search -->
        <form method="GET" class="p-4 border-b border-slate-800 grid grid-cols-1 sm:grid-cols-4 gap-2.5 bg-slate-950/30">
            <input type="text" name="q" value="<?= e($search) ?>" placeholder="Search service or notes..."
                   class="sm:col-span-2 rounded-xl bg-slate-950 border border-slate-800 px-3 py-2 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-emerald-500">
            <select name="category_id" class="rounded-xl bg-slate-950 border border-slate-800 px-3 py-2 text-sm text-white">
                <option value="0">All categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int)$cat['id'] ?>" <?= $categoryId === (int)$cat['id'] ? 'selected' : '' ?>>
                        <?= e($cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <div class="flex gap-2">
                <select name="status" class="w-full rounded-xl bg-slate-950 border border-slate-800 px-3 py-2 text-sm text-white">
                    <option value="">All status</option>
                    <?php foreach (['active', 'paused', 'cancelled'] as $st): ?>
                        <option value="<?= $st ?>" <?= $status === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-sm font-medium shrink-0">
                    Filter
                </button>
            </div>
        </form>

        <?php if (empty($subscriptions)): ?>
            <div class="p-10 text-center">
                <p class="text-slate-400 text-sm">No subscriptions match your current filter.</p>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-950/60 text-xs uppercase text-slate-400 border-b border-slate-800">
                        <tr>
                            <th class="px-5 py-3 font-medium">Service</th>
                            <th class="px-5 py-3 font-medium">Category</th>
                            <th class="px-5 py-3 font-medium">Price</th>
                            <th class="px-5 py-3 font-medium">Next Due</th>
                            <th class="px-5 py-3 font-medium">Status</th>
                            <th class="px-5 py-3 font-medium text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800">
                        <?php foreach ($subscriptions as $sub): ?>
                            <?php
                            $daysLeft = daysUntil($sub['next_due_date']);
                            $dueClass = $daysLeft < 0 ? 'text-rose-400' : ($daysLeft <= 3 ? 'text-amber-400' : 'text-slate-300');
                            $dueLabel = $daysLeft < 0 ? abs($daysLeft) . 'd overdue' : ($daysLeft === 0 ? 'Due today' : 'in ' . $daysLeft . 'd');
                            ?>
                            <tr class="hover:bg-slate-800/40 transition">
                                <td class="px-5 py-3.5">
                                    <div class="font-medium text-white"><?= e($sub['service_name']) ?></div>
                                    <div class="text-xs text-slate-400 capitalize"><?= e($sub['billing_cycle']) ?></div>
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs border border-slate-700 bg-slate-950 text-slate-200">
                                        <span class="w-2 h-2 rounded-full" style="background-color: <?= e($sub['color_hex'] ?? '#64748b') ?>"></span>
                                        <?= e($sub['category_name'] ?? 'Uncategorized') ?>
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 font-medium text-white">
                                    <?= formatRupiah($sub['price']) ?>
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="text-slate-200"><?= date('d M Y', strtotime($sub['next_due_date'])) ?></div>
                                    <div class="text-xs <?= $dueClass ?>"><?= $dueLabel ?></div>
                                </td>
                                <td class="px-5 py-3.5">
                                    <?php
                                    $badgeStyle = match ($sub['status']) {
                                        'active'    => 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30',
                                        'paused'    => 'bg-amber-500/15 text-amber-300 border-amber-500/30',
                                        default     => 'bg-rose-500/15 text-rose-300 border-rose-500/30',
                                    };
                                    ?>
                                    <span class="px-2.5 py-1 rounded-full text-xs capitalize border <?= $badgeStyle ?>">
                                        <?= e($sub['status']) ?>
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <a href="edit_sub.php?id=<?= (int)$sub['id'] ?>"
                                       class="inline-block px-2.5 py-1 rounded-lg border border-slate-700 text-slate-200 hover:bg-slate-800 text-xs mr-1.5">
                                        Edit
                                    </a>
                                    <form action="actions/delete_sub.php" method="POST" class="inline"
                                          onsubmit="return confirm('Delete <?= e(addslashes($sub['service_name'])) ?>?');">
                                        <input type="hidden" name="id" value="<?= (int)$sub['id'] ?>">
                                        <button type="submit"
                                                class="px-2.5 py-1 rounded-lg border border-rose-500/30 bg-rose-500/10 text-rose-300 hover:bg-rose-500/20 text-xs">
                                            Delete
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php require_once 'includes/footer.php'; ?>