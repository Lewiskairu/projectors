<?php
ob_start();
?>

<div class="max-w-2xl mx-auto">
    <div class="mb-6 flex items-center gap-3">
        <a href="<?= defined('BASE_URL') ? BASE_URL : '' ?>/settings" class="text-slate-500 hover:text-slate-700 dark:hover:text-slate-300">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white">Automation Settings</h1>
            <p class="text-sm text-slate-500">Configure night shutdown and scheduled tasks.</p>
        </div>
    </div>

    <div class="space-y-4 mb-6">
        <a href="<?= defined('BASE_URL') ? BASE_URL : '' ?>/settings" class="flex items-center justify-between p-4 bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 hover:border-blue-400 dark:hover:border-blue-500 transition-colors">
            <span class="text-sm font-medium text-slate-700 dark:text-slate-300">General</span><svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
        </a>
        <a href="<?= defined('BASE_URL') ? BASE_URL : '' ?>/settings/network" class="flex items-center justify-between p-4 bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 hover:border-blue-400 dark:hover:border-blue-500 transition-colors">
            <span class="text-sm font-medium text-slate-700 dark:text-slate-300">Network</span><svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
        </a>
        <div class="flex items-center justify-between p-4 bg-blue-50 dark:bg-blue-900/15 rounded-xl border-2 border-blue-500">
            <span class="text-sm font-semibold text-blue-700 dark:text-blue-400">Automation</span><span class="w-2 h-2 bg-blue-500 rounded-full"></span>
        </div>
        <a href="<?= defined('BASE_URL') ? BASE_URL : '' ?>/settings/email" class="flex items-center justify-between p-4 bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 hover:border-blue-400 dark:hover:border-blue-500 transition-colors">
            <span class="text-sm font-medium text-slate-700 dark:text-slate-300">Email</span><svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
        </a>
    </div>

    <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700">
        <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-700">
            <h3 class="font-semibold text-slate-900 dark:text-white">Night Shutdown Automation</h3>
            <p class="text-xs text-slate-400 mt-1">Automatically power off all projectors at a specified time.</p>
        </div>
        <form action="<?= defined('BASE_URL') ? BASE_URL : '' ?>/settings/automation" method="POST" class="p-6 space-y-6">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token ?? '') ?>">
            <div class="flex items-center justify-between">
                <div>
                    <label class="text-sm font-medium text-slate-700 dark:text-slate-300">Enable Night Shutdown</label>
                    <p class="text-xs text-slate-500 mt-0.5">If enabled, all projectors will be powered off at the shutdown time.</p>
                </div>
                <label class="relative inline-flex items-center cursor-pointer">
                    <input type="checkbox" name="night_shutdown_enabled" <?= ($settings['night_shutdown_enabled'] ?? '0') === '1' ? 'checked' : '' ?> class="sr-only peer">
                    <div class="w-11 h-6 bg-slate-200 dark:bg-slate-700 peer-focus:ring-2 peer-focus:ring-blue-400 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                </label>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">Shutdown Time</label>
                <input type="time" name="shutdown_time" value="<?= htmlspecialchars($settings['shutdown_time'] ?? '22:00') ?>" class="px-4 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-600 rounded-lg focus:ring-2 focus:ring-blue-500 text-slate-900 dark:text-white">
                <p class="text-xs text-slate-400 mt-1.5">The cron job checks for this time during each scheduled sync run.</p>
            </div>
            <div class="pt-4 border-t border-slate-200 dark:border-slate-700 flex justify-end">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2.5 rounded-lg text-sm font-medium">Save Settings</button>
            </div>
        </form>
    </div>
</div>
<?php $content = ob_get_clean(); require __DIR__ . '/../partials/layout.php'; ?>
