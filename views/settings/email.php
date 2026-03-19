<?php
ob_start();
?>
<div class="max-w-2xl mx-auto">
    <div class="mb-6"><h1 class="text-2xl font-bold text-slate-900 dark:text-white">Email Settings</h1><p class="text-sm text-slate-500">Configure SMTP for email alert notifications.</p></div>
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-6">
        <a href="<?= defined('BASE_URL') ? BASE_URL : '' ?>/settings" class="text-center py-2.5 rounded-lg border text-sm font-medium bg-white dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300">General</a>
        <a href="<?= defined('BASE_URL') ? BASE_URL : '' ?>/settings/network" class="text-center py-2.5 rounded-lg border text-sm font-medium bg-white dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300">Network</a>
        <a href="<?= defined('BASE_URL') ? BASE_URL : '' ?>/settings/automation" class="text-center py-2.5 rounded-lg border text-sm font-medium bg-white dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300">Automation</a>
        <div class="text-center py-2.5 rounded-lg border-2 border-blue-500 bg-blue-50 dark:bg-blue-900/15 text-sm font-semibold text-blue-700 dark:text-blue-400">Email</div>
    </div>
    <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700">
        <form method="POST" action="<?= defined('BASE_URL') ? BASE_URL : '' ?>/settings/email" class="p-6 space-y-5">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token ?? '') ?>">
            <div class="grid grid-cols-2 gap-5">
                <div class="col-span-2 sm:col-span-1">
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">SMTP Host</label>
                    <input type="text" name="smtp_host" value="<?= htmlspecialchars($settings['smtp_host'] ?? '') ?>" placeholder="smtp.gmail.com" class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-600 rounded-lg focus:ring-2 focus:ring-blue-500 text-slate-900 dark:text-white text-sm">
                </div>
                <div class="col-span-2 sm:col-span-1">
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">Port</label>
                    <input type="number" name="smtp_port" value="<?= htmlspecialchars($settings['smtp_port'] ?? '587') ?>" class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-600 rounded-lg focus:ring-2 focus:ring-blue-500 text-slate-900 dark:text-white text-sm">
                </div>
                <div class="col-span-2 sm:col-span-1">
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">SMTP Username</label>
                    <input type="email" name="smtp_user" value="<?= htmlspecialchars($settings['smtp_user'] ?? '') ?>" placeholder="alerts@university.edu" class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-600 rounded-lg focus:ring-2 focus:ring-blue-500 text-slate-900 dark:text-white text-sm">
                </div>
                <div class="col-span-2 sm:col-span-1">
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1.5">App Password</label>
                    <input type="password" name="smtp_pass" placeholder="Leave blank to keep" class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-600 rounded-lg focus:ring-2 focus:ring-blue-500 text-slate-900 dark:text-white text-sm">
                </div>
            </div>
            <div class="pt-4 border-t border-slate-200 dark:border-slate-700 flex justify-end">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2.5 rounded-lg text-sm font-medium shadow-lg shadow-blue-500/20">Save Email Settings</button>
            </div>
        </form>
    </div>
</div>
<?php $content = ob_get_clean(); require __DIR__ . '/../partials/layout.php'; ?>
