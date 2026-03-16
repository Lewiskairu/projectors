<?php
ob_start();
?>

<div class="mb-8 flex items-end justify-between">
    <div>
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white mb-1">Login Logs</h1>
        <p class="text-sm text-slate-500">Authentication events and failed login attempts.</p>
    </div>
    <div class="flex gap-2">
        <a href="<?= defined('BASE_URL') ? BASE_URL : '' ?>/logs/activity" class="px-4 py-2 rounded-lg text-sm font-medium border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300">Activity</a>
        <a href="<?= defined('BASE_URL') ? BASE_URL : '' ?>/logs/devices" class="px-4 py-2 rounded-lg text-sm font-medium border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300">Devices</a>
        <a href="<?= defined('BASE_URL') ? BASE_URL : '' ?>/logs/login" class="px-4 py-2 rounded-lg text-sm font-medium bg-blue-600 text-white shadow-sm">Login</a>
    </div>
</div>
<div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-slate-50 dark:bg-slate-800/50 border-b border-slate-200 dark:border-slate-700 text-xs text-slate-500 uppercase tracking-wider">
            <tr>
                <th class="px-6 py-4 text-left">Username</th>
                <th class="px-6 py-4 text-left">Result</th>
                <th class="px-6 py-4 text-left">IP Address</th>
                <th class="px-6 py-4 text-left">Time</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
            <?php foreach ($logs as $log): ?>
            <tr class="hover:bg-slate-50 dark:hover:bg-slate-700/30">
                <td class="px-6 py-3 font-medium text-slate-900 dark:text-white"><?= htmlspecialchars($log['username'] ?? '—') ?></td>
                <td class="px-6 py-3">
                    <?php if ($log['success']): ?>
                        <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-green-700 dark:text-green-400"><span class="w-1.5 h-1.5 bg-green-500 rounded-full"></span>Success</span>
                    <?php else: ?>
                        <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-red-600 dark:text-red-400"><span class="w-1.5 h-1.5 bg-red-500 rounded-full"></span>Failed</span>
                    <?php endif; ?>
                </td>
                <td class="px-6 py-3 font-mono text-xs text-slate-400"><?= htmlspecialchars($log['ip_address'] ?? '—') ?></td>
                <td class="px-6 py-3 text-xs text-slate-400"><?= date('M j g:i A', strtotime($log['created_at'])) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($logs)): ?><tr><td colspan="4" class="px-6 py-12 text-center text-slate-400 italic">No login events recorded yet.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<?php $content = ob_get_clean(); require __DIR__ . '/../partials/layout.php'; ?>
