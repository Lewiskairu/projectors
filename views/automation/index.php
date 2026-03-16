<?php
ob_start();
?>

<div class="mb-8">
    <h1 class="text-2xl font-bold text-slate-900 dark:text-white mb-1">Automation</h1>
    <p class="text-sm text-slate-500">Manage scheduled automation rules and device control policies.</p>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
    <!-- Night Shutdown Card -->
    <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-6 shadow-sm">
        <div class="flex items-start gap-4">
            <div class="p-3 bg-indigo-50 dark:bg-indigo-900/20 rounded-xl text-indigo-600 dark:text-indigo-400 flex-shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"></path></svg>
            </div>
            <div class="flex-1">
                <div class="flex justify-between items-start">
                    <div>
                        <h3 class="font-semibold text-slate-900 dark:text-white">Night Shutdown</h3>
                        <p class="text-sm text-slate-500 mt-1">Automatically powers off all projectors at end of day.</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-xs font-bold <?= ($settings['night_shutdown_enabled'] ?? '0') === '1' ? 'bg-green-100 text-green-700 dark:bg-green-900/20 dark:text-green-400' : 'bg-slate-100 text-slate-500 dark:bg-slate-700 dark:text-slate-400' ?>">
                        <?= ($settings['night_shutdown_enabled'] ?? '0') === '1' ? '✓ Enabled' : '✗ Disabled' ?>
                    </span>
                </div>
                <div class="mt-4 text-sm text-slate-600 dark:text-slate-300 flex items-center gap-2">
                    <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    Scheduled: <strong><?= htmlspecialchars($settings['shutdown_time'] ?? '22:00') ?></strong> daily
                </div>
                <a href="<?= defined('BASE_URL') ? BASE_URL : '' ?>/settings/automation" class="mt-4 inline-block text-sm text-blue-600 dark:text-blue-400 hover:underline">Configure →</a>
            </div>
        </div>
    </div>

    <!-- Monitoring Interval Card -->
    <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-6 shadow-sm">
        <div class="flex items-start gap-4">
            <div class="p-3 bg-blue-50 dark:bg-blue-900/20 rounded-xl text-blue-600 dark:text-blue-400 flex-shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            </div>
            <div class="flex-1">
                <h3 class="font-semibold text-slate-900 dark:text-white">Monitoring Interval</h3>
                <p class="text-sm text-slate-500 mt-1">How frequently the system polls all projectors.</p>
                <div class="mt-4 text-sm text-slate-600 dark:text-slate-300 flex items-center gap-2">
                    <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                    Every <strong><?= htmlspecialchars($settings['monitoring_interval'] ?? '5') ?> minutes</strong>
                </div>
                <a href="<?= defined('BASE_URL') ? BASE_URL : '' ?>/settings" class="mt-4 inline-block text-sm text-blue-600 dark:text-blue-400 hover:underline">Configure →</a>
            </div>
        </div>
    </div>
</div>

<!-- Cron Status Info -->
<div class="bg-slate-800 dark:bg-slate-900 rounded-xl p-6 border border-slate-700">
    <h3 class="text-sm font-semibold text-slate-300 mb-3 flex items-center gap-2">
        <span class="w-2 h-2 bg-green-400 rounded-full animate-pulse"></span>
        Cron Job Command
    </h3>
    <code class="text-xs text-green-400 font-mono block leading-relaxed">
        # Add this to your server's crontab (crontab -e):<br>
        */<?= htmlspecialchars($settings['monitoring_interval'] ?? '5') ?> * * * * cd /var/www/projectors/scripts && php cron_sync.php >> /var/log/optitrack.log 2>&1
    </code>
</div>

<?php $content = ob_get_clean(); require __DIR__ . '/../partials/layout.php'; ?>
