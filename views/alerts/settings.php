<?php
ob_start();
$base = defined('BASE_URL') ? BASE_URL : '';
?>

<div class="max-w-2xl mx-auto">
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white mb-1">Alert Settings</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400">Control when alerts are generated and where email notifications are sent.</p>
        </div>
        <a href="<?= $base ?>/alerts" class="px-4 py-2 rounded-lg text-sm font-medium bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700 hover:border-blue-400 transition-colors">
            Back to Alerts
        </a>
    </div>

    <?php if (!empty($success)): ?>
        <div class="bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 text-green-700 dark:text-green-400 px-4 py-3 rounded-lg mb-4 text-sm">
            <?= htmlspecialchars($success) ?>
        </div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div class="bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-400 px-4 py-3 rounded-lg mb-4 text-sm">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 overflow-hidden">
        <form action="<?= $base ?>/alerts/settings" method="POST" class="p-6 space-y-6">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token ?? '') ?>">

            <div class="space-y-4">
                <label class="flex items-start gap-3">
                    <input type="checkbox" name="alert_email_enabled" value="1"
                        <?= ($settings['alert_email_enabled'] ?? '0') === '1' ? 'checked' : '' ?>
                        class="mt-1 w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                    <span>
                        <span class="block text-sm font-medium text-slate-800 dark:text-slate-200">Enable email notifications</span>
                        <span class="block text-xs text-slate-500 dark:text-slate-400 mt-0.5">Send critical and warning alerts by email.</span>
                    </span>
                </label>

                <div>
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">Alert recipient email</label>
                    <input type="email" name="alert_email_recipient"
                        value="<?= htmlspecialchars($settings['alert_email_recipient'] ?? '') ?>"
                        placeholder="alerts@yourdomain.com"
                        class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-600 rounded-lg focus:ring-2 focus:ring-blue-500 text-slate-900 dark:text-white text-sm">
                    <p class="text-xs text-slate-400 mt-1.5">Requires SMTP to be configured in Settings → Email.</p>
                </div>
            </div>

            <div class="border-t border-slate-200 dark:border-slate-700 pt-5">
                <h2 class="text-sm font-semibold text-slate-900 dark:text-white mb-3">When to create alerts</h2>
                <div class="space-y-3">
                    <label class="flex items-start gap-3">
                        <input type="checkbox" name="alert_on_offline" value="1"
                            <?= ($settings['alert_on_offline'] ?? '0') === '1' ? 'checked' : '' ?>
                            class="mt-1 w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                        <span>
                            <span class="block text-sm font-medium text-slate-800 dark:text-slate-200">Device goes offline</span>
                            <span class="block text-xs text-slate-500 dark:text-slate-400 mt-0.5">Create an alert when a projector cannot be reached.</span>
                        </span>
                    </label>
                    <label class="flex items-start gap-3">
                        <input type="checkbox" name="alert_on_overheat" value="1"
                            <?= ($settings['alert_on_overheat'] ?? '0') === '1' ? 'checked' : '' ?>
                            class="mt-1 w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                        <span>
                            <span class="block text-sm font-medium text-slate-800 dark:text-slate-200">Overheat / temperature warning</span>
                            <span class="block text-xs text-slate-500 dark:text-slate-400 mt-0.5">Create an alert when PJLink error state indicates temperature issues.</span>
                        </span>
                    </label>
                    <label class="flex items-start gap-3">
                        <input type="checkbox" name="alert_on_lamp" value="1"
                            <?= ($settings['alert_on_lamp'] ?? '0') === '1' ? 'checked' : '' ?>
                            class="mt-1 w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                        <span>
                            <span class="block text-sm font-medium text-slate-800 dark:text-slate-200">Lamp nearing end-of-life</span>
                            <span class="block text-xs text-slate-500 dark:text-slate-400 mt-0.5">Create an alert when lamp usage exceeds your thresholds.</span>
                        </span>
                    </label>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-200 dark:border-slate-700 flex justify-end">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2.5 rounded-lg text-sm font-medium shadow-lg shadow-blue-500/20">
                    Save Alert Settings
                </button>
            </div>
        </form>
    </div>
</div>

<?php
$content = ob_get_clean();
require __DIR__ . '/../partials/layout.php';
?>

