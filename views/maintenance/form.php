<?php
ob_start();
$isEdit = isset($record);
$action = $isEdit ? (defined('BASE_URL') ? BASE_URL : '') . "/maintenance/{$record['id']}/edit" : (defined('BASE_URL') ? BASE_URL : '') . "/maintenance/add";
?>
<div class="max-w-3xl mx-auto">
    <div class="mb-8 flex items-center gap-4">
        <a href="<?= defined('BASE_URL') ? BASE_URL : '' ?>/maintenance" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
        </a>
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white"><?= $isEdit ? 'Edit Maintenance Record' : 'Log Maintenance Event' ?></h1>
    </div>
    <?php if (!empty($error)): ?><div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-6 text-sm"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700">
        <form action="<?= $action ?>" method="POST" class="p-6 md:p-8 space-y-6">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token ?? '') ?>">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">Projector <span class="text-red-500">*</span></label>
                    <select name="projector_id" required class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-600 rounded-lg focus:ring-2 focus:ring-blue-500 text-slate-900 dark:text-white">
                        <option value="">Select projector...</option>
                        <?php foreach ($projectors as $p): ?>
                        <option value="<?= $p['id'] ?>" <?= ($record['projector_id'] ?? '') == $p['id'] ? 'selected' : '' ?>><?= htmlspecialchars($p['name']) ?> (<?= htmlspecialchars($p['room']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">Maintenance Type</label>
                    <select name="type" class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-600 rounded-lg focus:ring-2 focus:ring-blue-500 text-slate-900 dark:text-white">
                        <option value="lamp_replacement" <?= ($record['type'] ?? '') === 'lamp_replacement' ? 'selected' : '' ?>>Lamp Replacement</option>
                        <option value="servicing" <?= ($record['type'] ?? '') === 'servicing' ? 'selected' : '' ?>>Servicing</option>
                        <option value="repair" <?= ($record['type'] ?? '') === 'repair' ? 'selected' : '' ?>>Repair</option>
                        <option value="inspection" <?= ($record['type'] ?? '') === 'inspection' ? 'selected' : '' ?>>Inspection</option>
                        <option value="other" <?= ($record['type'] ?? '') === 'other' ? 'selected' : '' ?>>Other</option>
                    </select>
                </div>
                <div class="col-span-2">
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">Description <span class="text-red-500">*</span></label>
                    <textarea name="description" required rows="3" class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-600 rounded-lg focus:ring-2 focus:ring-blue-500 text-slate-900 dark:text-white" placeholder="Describe the maintenance performed..."><?= htmlspecialchars($record['description'] ?? '') ?></textarea>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">Date Performed <span class="text-red-500">*</span></label>
                    <input type="datetime-local" name="performed_at" required value="<?= !empty($record['performed_at']) ? date('Y-m-d\TH:i', strtotime($record['performed_at'])) : date('Y-m-d\TH:i') ?>" class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-600 rounded-lg focus:ring-2 focus:ring-blue-500 text-slate-900 dark:text-white text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">Cost ($) <span class="text-slate-400 font-normal">Optional</span></label>
                    <input type="number" step="0.01" name="cost" value="<?= htmlspecialchars($record['cost'] ?? '') ?>" class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-600 rounded-lg focus:ring-2 focus:ring-blue-500 text-slate-900 dark:text-white" placeholder="0.00">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">Next Due Date <span class="text-slate-400 font-normal">Optional</span></label>
                    <input type="datetime-local" name="next_due_at" value="<?= !empty($record['next_due_at']) ? date('Y-m-d\TH:i', strtotime($record['next_due_at'])) : '' ?>" class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-600 rounded-lg focus:ring-2 focus:ring-blue-500 text-slate-900 dark:text-white text-sm">
                </div>
            </div>
            <div class="pt-4 border-t border-slate-200 dark:border-slate-700 flex justify-end gap-3">
                <a href="<?= defined('BASE_URL') ? BASE_URL : '' ?>/maintenance" class="px-5 py-2.5 text-sm font-medium text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700 rounded-lg">Cancel</a>
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2.5 rounded-lg text-sm font-medium shadow-lg shadow-blue-500/20"><?= $isEdit ? 'Save Changes' : 'Log Record' ?></button>
            </div>
        </form>
    </div>
</div>
<?php $content = ob_get_clean(); require __DIR__ . '/../partials/layout.php'; ?>
