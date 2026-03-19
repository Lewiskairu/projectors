<?php
ob_start();
$base = defined('BASE_URL') ? BASE_URL : '';
?>

<div class="max-w-3xl mx-auto">
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white mb-1">Generate Report</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400">Save a report definition (you can also export CSV from the Reports page).</p>
        </div>
        <a href="<?= $base ?>/reports" class="px-4 py-2 rounded-lg text-sm font-medium bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700 hover:border-blue-400 transition-colors">
            Back to Reports
        </a>
    </div>

    <?php if (!empty($error)): ?>
        <div class="bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-400 px-4 py-3 rounded-lg mb-4 text-sm">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 overflow-hidden">
        <form action="<?= $base ?>/reports/generate" method="POST" class="p-6 space-y-6">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token ?? '') ?>">

            <div>
                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">Report title</label>
                <input type="text" name="title" value="<?= htmlspecialchars($_POST['title'] ?? '') ?>" placeholder="e.g. Weekly usage snapshot"
                    class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-600 rounded-lg focus:ring-2 focus:ring-blue-500 text-slate-900 dark:text-white text-sm">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">Report type</label>
                <?php $type = $_POST['type'] ?? 'usage'; ?>
                <select name="type" class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-600 rounded-lg focus:ring-2 focus:ring-blue-500 text-slate-900 dark:text-white text-sm">
                    <option value="usage" <?= $type === 'usage' ? 'selected' : '' ?>>Usage (status + lamp hours)</option>
                    <option value="lamp" <?= $type === 'lamp' ? 'selected' : '' ?>>Lamp forecast</option>
                    <option value="downtime" <?= $type === 'downtime' ? 'selected' : '' ?>>Downtime log</option>
                </select>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">Date from (optional)</label>
                    <input type="date" name="date_from" value="<?= htmlspecialchars($_POST['date_from'] ?? '') ?>"
                        class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-600 rounded-lg focus:ring-2 focus:ring-blue-500 text-slate-900 dark:text-white text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">Date to (optional)</label>
                    <input type="date" name="date_to" value="<?= htmlspecialchars($_POST['date_to'] ?? '') ?>"
                        class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-600 rounded-lg focus:ring-2 focus:ring-blue-500 text-slate-900 dark:text-white text-sm">
                </div>
            </div>

            <div class="border-t border-slate-200 dark:border-slate-700 pt-5">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-white">Projectors (optional)</h2>
                    <button type="button" class="text-xs font-medium text-blue-600 dark:text-blue-400 hover:underline" onclick="toggleAll(true)">Select all</button>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <?php foreach (($projectors ?? []) as $p): ?>
                        <label class="flex items-center gap-2 p-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900/40">
                            <input type="checkbox" name="projector_ids[]" value="<?= (int) $p['id'] ?>" class="w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                            <span class="text-sm text-slate-700 dark:text-slate-300">
                                <?= htmlspecialchars($p['name']) ?>
                                <span class="text-xs text-slate-400">— <?= htmlspecialchars($p['room'] ?? '') ?></span>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <p class="text-xs text-slate-400 mt-2">If you leave this empty, the report applies to all projectors.</p>
            </div>

            <div class="pt-4 border-t border-slate-200 dark:border-slate-700 flex justify-end">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2.5 rounded-lg text-sm font-medium shadow-lg shadow-blue-500/20">
                    Save Report
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function toggleAll(on) {
    document.querySelectorAll('input[name="projector_ids[]"]').forEach(el => { el.checked = !!on; });
}
</script>

<?php
$content = ob_get_clean();
require __DIR__ . '/../partials/layout.php';
?>

