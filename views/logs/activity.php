<?php
ob_start();
?>

<div class="mb-8 flex items-end justify-between">
    <div>
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white mb-1">Activity Logs</h1>
        <p class="text-sm text-slate-500">Audit trail of all user actions on the platform.</p>
    </div>
    <div class="flex gap-2">
        <a href="<?= defined('BASE_URL') ? BASE_URL : '' ?>/logs/activity" class="px-4 py-2 rounded-lg text-sm font-medium bg-blue-600 text-white shadow-sm">Activity</a>
        <a href="<?= defined('BASE_URL') ? BASE_URL : '' ?>/logs/devices" class="px-4 py-2 rounded-lg text-sm font-medium border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300">Devices</a>
        <a href="<?= defined('BASE_URL') ? BASE_URL : '' ?>/logs/login" class="px-4 py-2 rounded-lg text-sm font-medium border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300">Login</a>
    </div>
</div>

<div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-slate-50 dark:bg-slate-800/50 border-b border-slate-200 dark:border-slate-700 text-xs text-slate-500 uppercase tracking-wider">
            <tr>
                <th class="px-6 py-4 text-left">User</th>
                <th class="px-6 py-4 text-left">Action</th>
                <th class="px-6 py-4 text-left">Description</th>
                <th class="px-6 py-4 text-left">IP</th>
                <th class="px-6 py-4 text-left">Time</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
            <?php foreach ($logs as $log):
                $actionColors = ['login'=>'text-green-600 dark:text-green-400','logout'=>'text-slate-500','power_control'=>'text-blue-600 dark:text-blue-400'];
                $actionColor = $actionColors[$log['action']] ?? 'text-slate-600 dark:text-slate-300';
            ?>
            <tr class="hover:bg-slate-50 dark:hover:bg-slate-700/30">
                <td class="px-6 py-4 font-medium text-slate-900 dark:text-white"><?= htmlspecialchars($log['username'] ?? 'System') ?></td>
                <td class="px-6 py-4 font-mono text-xs <?= $actionColor ?> font-semibold"><?= htmlspecialchars($log['action']) ?></td>
                <td class="px-6 py-4 text-slate-600 dark:text-slate-300"><?= htmlspecialchars($log['description']) ?></td>
                <td class="px-6 py-4 font-mono text-xs text-slate-400"><?= htmlspecialchars($log['ip_address'] ?? '—') ?></td>
                <td class="px-6 py-4 text-xs text-slate-400 whitespace-nowrap"><?= date('M j g:i A', strtotime($log['created_at'])) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($logs)): ?>
            <tr><td colspan="5" class="px-6 py-12 text-center text-slate-400">No activity logged yet.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php $content = ob_get_clean(); require __DIR__ . '/../partials/layout.php'; ?>
