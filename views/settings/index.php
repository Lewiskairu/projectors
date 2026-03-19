<?php
ob_start();
?>

<div class="max-w-2xl mx-auto">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white mb-1">General Settings</h1>
        <p class="text-sm text-slate-500">Configure global platform preferences.</p>
    </div>

    <!-- Settings Tab Nav -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-6">
        <?php
        $tabs = [
            ['General', '/settings', true],
            ['Network', '/settings/network', false],
            ['Automation', '/settings/automation', false],
            ['Email', '/settings/email', false],
        ];
        $base = defined('BASE_URL') ? BASE_URL : '';
        foreach ($tabs as [$label, $href, $active]): ?>
        <a href="<?= $base.$href ?>" class="text-center py-2.5 rounded-lg border text-sm font-medium transition-colors <?= $active ? 'bg-blue-600 text-white border-transparent shadow-md' : 'bg-white dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-blue-400' ?>">
            <?= $label ?>
        </a>
        <?php endforeach; ?>
    </div>
    
    <?php if (!empty($success)): ?><div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg mb-4 text-sm"><?= htmlspecialchars($success) ?></div><?php endif; ?>

    <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700">
        <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-700">
            <h3 class="font-semibold text-slate-900 dark:text-white">General Configuration</h3>
        </div>
        <form action="<?= defined('BASE_URL') ? BASE_URL : '' ?>/settings" method="POST" class="p-6 space-y-6">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token ?? '') ?>">
            <div>
                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">Platform Name</label>
                <input type="text" name="system_name" value="<?= htmlspecialchars($settings['system_name'] ?? 'OptiTrack Pro') ?>" class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-600 rounded-lg focus:ring-2 focus:ring-blue-500 text-slate-900 dark:text-white">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">Monitoring Interval (minutes)</label>
                <input type="number" min="1" max="60" name="monitoring_interval" value="<?= htmlspecialchars($settings['monitoring_interval'] ?? '5') ?>" class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-600 rounded-lg focus:ring-2 focus:ring-blue-500 text-slate-900 dark:text-white">
                <p class="text-xs text-slate-400 mt-1.5">How often the cron job syncs all projectors. Match this with your cron schedule.</p>
            </div>
            <div class="pt-4 border-t border-slate-200 dark:border-slate-700 flex justify-end">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2.5 rounded-lg text-sm font-medium shadow-lg shadow-blue-500/20">Save Settings</button>
            </div>
        </form>
    </div>
</div>
<?php $content = ob_get_clean(); require __DIR__ . '/../partials/layout.php'; ?>
