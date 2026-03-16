<?php
ob_start();
?>

<div class="mb-8">
    <h1 class="text-2xl font-bold text-slate-900 dark:text-white mb-1">System Status</h1>
    <p class="text-sm text-slate-500">Overview of platform health and resource counts.</p>
</div>

<div class="grid grid-cols-2 md:grid-cols-4 gap-6 mb-8">
    <?php
    $cards = [
        ['Projectors', $data['total_projectors'], 'text-blue-600 dark:text-blue-400 bg-blue-50 dark:bg-blue-900/20'],
        ['Active Alerts', $data['total_alerts'], 'text-red-600 dark:text-red-400 bg-red-50 dark:bg-red-900/20'],
        ['Active Users', $data['total_users'], 'text-green-600 dark:text-green-400 bg-green-50 dark:bg-green-900/20'],
        ['Activity Logs', $data['total_logs'], 'text-slate-600 dark:text-slate-400 bg-slate-100 dark:bg-slate-700'],
    ];
    foreach ($cards as [$label, $value, $style]): ?>
    <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-6 shadow-sm">
        <p class="text-sm text-slate-500 dark:text-slate-400 mb-2"><?= $label ?></p>
        <p class="text-3xl font-bold <?= $style ?> -ml-0.5 px-0"><?= $value ?></p>
    </div>
    <?php endforeach; ?>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
    <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-6 shadow-sm">
        <h3 class="font-semibold text-slate-900 dark:text-white mb-4">Quick Links</h3>
        <div class="space-y-2">
            <a href="<?= defined('BASE_URL') ? BASE_URL : '' ?>/admin/server" class="flex items-center justify-between p-3 rounded-lg hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors text-sm text-slate-700 dark:text-slate-300">
                Server Health <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
            </a>
            <a href="<?= defined('BASE_URL') ? BASE_URL : '' ?>/admin/api-keys" class="flex items-center justify-between p-3 rounded-lg hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors text-sm text-slate-700 dark:text-slate-300">
                API Keys <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
            </a>
            <a href="<?= defined('BASE_URL') ? BASE_URL : '' ?>/logs/activity" class="flex items-center justify-between p-3 rounded-lg hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors text-sm text-slate-700 dark:text-slate-300">
                Activity Logs <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
            </a>
        </div>
    </div>
    <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-6 shadow-sm">
        <h3 class="font-semibold text-slate-900 dark:text-white mb-4">Service Status</h3>
        <div class="space-y-3">
            <div class="flex items-center justify-between text-sm">
                <span class="text-slate-600 dark:text-slate-300">Database</span>
                <span class="flex items-center gap-1.5 text-green-600 dark:text-green-400 font-medium text-xs"><span class="w-1.5 h-1.5 bg-green-500 rounded-full"></span>Connected</span>
            </div>
            <div class="flex items-center justify-between text-sm">
                <span class="text-slate-600 dark:text-slate-300">PHP Version</span>
                <span class="font-mono text-xs text-slate-500"><?= phpversion() ?></span>
            </div>
            <div class="flex items-center justify-between text-sm">
                <span class="text-slate-600 dark:text-slate-300">Local Time</span>
                <span class="font-mono text-xs text-slate-500"><?= date('Y-m-d H:i:s') ?></span>
            </div>
        </div>
    </div>
</div>

<?php $content = ob_get_clean(); require __DIR__ . '/../partials/layout.php'; ?>
