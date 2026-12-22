<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: subscriptions.php?error=invalid_id');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM subscriptions WHERE id = :id');
$stmt->execute([':id' => $id]);
$sub = $stmt->fetch();

if (!$sub) {
    header('Location: subscriptions.php?error=not_found');
    exit;
}

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name ASC')->fetchAll();
$pageTitle = 'Edit Subscription';

require_once 'includes/header.php';
?>

<div class="max-w-2xl mx-auto">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-white tracking-tight">Edit Subscription</h1>
            <p class="text-sm text-slate-400 mt-1">Update billing details, due date, or status.</p>
        </div>
        <a href="subscriptions.php" class="text-sm px-3.5 py-2 rounded-xl border border-slate-700 text-slate-300 hover:bg-slate-800 transition">
            ← Back
        </a>
    </div>

    <?php if (isset($_GET['error'])): ?>
        <div class="mb-6 rounded-xl border border-rose-500/30 bg-rose-500/10 px-4 py-3 text-sm text-rose-300">
            <?= $_GET['error'] === 'invalid_input' ? 'Please fill in all required fields with valid values.' : 'Failed to update subscription.' ?>
        </div>
    <?php endif; ?>

    <form action="actions/update_sub.php" method="POST" class="bg-slate-900 border border-slate-800 rounded-2xl p-6 space-y-4">
        <input type="hidden" name="id" value="<?= (int)$sub['id'] ?>">

        <div>
            <label class="block text-xs font-medium text-slate-400 mb-1.5">Service Name</label>
            <input type="text" name="service_name" required value="<?= e($sub['service_name']) ?>"
                   class="w-full rounded-xl bg-slate-950 border border-slate-800 px-3.5 py-2.5 text-sm text-white focus:outline-none focus:border-emerald-500">
        </div>

        <div>
            <label class="block text-xs font-medium text-slate-400 mb-1.5">Category</label>
            <select name="category_id" required
                    class="w-full rounded-xl bg-slate-950 border border-slate-800 px-3.5 py-2.5 text-sm text-white focus:outline-none focus:border-emerald-500">
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int)$cat['id'] ?>" <?= (int)$cat['id'] === (int)$sub['category_id'] ? 'selected' : '' ?>>
                        <?= e($cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-medium text-slate-400 mb-1.5">Price (IDR)</label>
                <input type="number" name="price" min="1" step="0.01" required value="<?= e((string)$sub['price']) ?>"
                       class="w-full rounded-xl bg-slate-950 border border-slate-800 px-3.5 py-2.5 text-sm text-white focus:outline-none focus:border-emerald-500">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-400 mb-1.5">Billing Cycle</label>
                <select name="billing_cycle"
                        class="w-full rounded-xl bg-slate-950 border border-slate-800 px-3.5 py-2.5 text-sm text-white focus:outline-none focus:border-emerald-500">
                    <?php foreach (['monthly', 'weekly', 'yearly'] as $cycle): ?>
                        <option value="<?= $cycle ?>" <?= $sub['billing_cycle'] === $cycle ? 'selected' : '' ?>>
                            <?= ucfirst($cycle) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-medium text-slate-400 mb-1.5">Next Due Date</label>
                <input type="date" name="next_due_date" required value="<?= e($sub['next_due_date']) ?>"
                       class="w-full rounded-xl bg-slate-950 border border-slate-800 px-3.5 py-2.5 text-sm text-white focus:outline-none focus:border-emerald-500">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-400 mb-1.5">Status</label>
                <select name="status"
                        class="w-full rounded-xl bg-slate-950 border border-slate-800 px-3.5 py-2.5 text-sm text-white focus:outline-none focus:border-emerald-500">
                    <?php foreach (['active', 'paused', 'cancelled'] as $st): ?>
                        <option value="<?= $st ?>" <?= $sub['status'] === $st ? 'selected' : '' ?>>
                            <?= ucfirst($st) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div>
            <label class="block text-xs font-medium text-slate-400 mb-1.5">Notes (Optional)</label>
            <textarea name="notes" rows="3"
                      class="w-full rounded-xl bg-slate-950 border border-slate-800 px-3.5 py-2 text-sm text-white focus:outline-none focus:border-emerald-500"><?= e($sub['notes'] ?? '') ?></textarea>
        </div>

        <div class="flex items-center gap-3 pt-2">
            <button type="submit" class="rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-semibold text-sm px-5 py-2.5 transition">
                Save Changes
            </button>
            <a href="subscriptions.php" class="rounded-xl border border-slate-700 text-slate-300 hover:bg-slate-800 text-sm px-4 py-2.5 transition">
                Cancel
            </a>
        </div>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?>