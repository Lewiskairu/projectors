<?php
ob_start();
?>
<div class="max-w-2xl mx-auto">
    <div class="mb-6"><h1 class="text-2xl font-bold text-slate-900 dark:text-white">Network Settings</h1><p class="text-sm text-slate-500">Configure PJLink communication and monitoring parameters.</p></div>
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-6">
        <a href="<?= defined('BASE_URL') ? BASE_URL : '' ?>/settings" class="text-center py-2.5 rounded-lg border text-sm font-medium bg-white dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300">General</a>
        <div class="text-center py-2.5 rounded-lg border-2 border-blue-500 bg-blue-50 dark:bg-blue-900/15 text-sm font-semibold text-blue-700 dark:text-blue-400">Network</div>
        <a href="<?= defined('BASE_URL') ? BASE_URL : '' ?>/settings/automation" class="text-center py-2.5 rounded-lg border text-sm font-medium bg-white dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300">Automation</a>
        <a href="<?= defined('BASE_URL') ? BASE_URL : '' ?>/settings/email" class="text-center py-2.5 rounded-lg border text-sm font-medium bg-white dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300">Email</a>
    </div>
    <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 p-6 space-y-5">
        <h3 class="font-semibold text-slate-900 dark:text-white">PJLink Protocol Settings</h3>
        <div class="grid grid-cols-2 gap-5">
            <div>
                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">PJLink Port</label>
                <input type="number" disabled value="4352" class="w-full px-4 py-2.5 bg-slate-100 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg font-mono text-slate-500 dark:text-slate-400 text-sm cursor-not-allowed">
                <p class="text-xs text-slate-400 mt-1">Standard PJLink port (4352) cannot be changed.</p>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">Connection Timeout (seconds)</label>
                <input type="number" min="1" max="10" value="2" class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-600 rounded-lg focus:ring-2 focus:ring-blue-500 text-slate-900 dark:text-white font-mono text-sm">
            </div>
        </div>
        <div class="bg-slate-50 dark:bg-slate-700/30 rounded-lg p-4 border border-slate-200 dark:border-slate-700">
            <p class="text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">Note</p>
            <p class="text-xs text-slate-400">Network parameters are configured via the <code class="bg-white dark:bg-slate-800 border dark:border-slate-600 rounded px-1 py-0.5">.env</code> file for production deployments. Edit <code class="bg-white dark:bg-slate-800 border dark:border-slate-600 rounded px-1 py-0.5">PJLINK_TIMEOUT</code> and <code class="bg-white dark:bg-slate-800 border dark:border-slate-600 rounded px-1 py-0.5">PJLINK_PORT</code> there to override defaults.</p>
        </div>
    </div>
</div>
<?php $content = ob_get_clean(); require __DIR__ . '/../partials/layout.php'; ?>
