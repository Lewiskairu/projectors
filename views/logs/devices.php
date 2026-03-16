<?php
ob_start();
?>

<div class="mb-8 flex items-end justify-between">
    <div>
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white mb-1">Device Logs</h1>
        <p class="text-sm text-slate-500">Historical telemetry records from all projector scans.</p>
    </div>
    <div class="flex gap-2">
        <a href="<?= defined('BASE_URL') ? BASE_URL : '' ?>/logs/activity" class="px-4 py-2 rounded-lg text-sm font-medium border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300">Activity</a>
        <a href="<?= defined('BASE_URL') ? BASE_URL : '' ?>/logs/devices" class="px-4 py-2 rounded-lg text-sm font-medium bg-blue-600 text-white shadow-sm">Devices</a>
        <a href="<?= defined('BASE_URL') ? BASE_URL : '' ?>/logs/login" class="px-4 py-2 rounded-lg text-sm font-medium border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300">Login</a>
    </div>
</div>
<div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-slate-50 dark:bg-slate-800/50 border-b border-slate-200 dark:border-slate-700 text-xs text-slate-500 uppercase tracking-wider">
            <tr>
                <th class="px-6 py-4 text-left">Projector</th>
                <th class="px-6 py-4 text-left">Room</th>
                <th class="px-6 py-4 text-left">Status</th>
                <th class="px-6 py-4 text-left">Lamp Hours</th>
                <th class="px-6 py-4 text-left">Recorded</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
            <?php foreach ($logs as $log): ?>
            <tr class="hover:bg-slate-50 dark:hover:bg-slate-700/30">
                <td class="px-6 py-3 font-medium text-slate-900 dark:text-white"><?= htmlspecialchars($log['projector_name']) ?></td>
                <td class="px-6 py-3 text-slate-500"><?= htmlspecialchars($log['room']) ?></td>
                <td class="px-6 py-3 font-mono text-xs text-slate-600 dark:text-slate-400"><?= $log['power_status'] ?></td>
                <td class="px-6 py-3 font-mono text-xs text-slate-600 dark:text-slate-400"><?= number_format($log['lamp_hours']) ?></td>
                <td class="px-6 py-3 text-xs text-slate-400"><?= date('M j g:i A', strtotime($log['recorded_at'])) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($logs)): ?><tr><td colspan="5" class="px-6 py-12 text-center text-slate-400 italic">No device telemetry yet. Run the cron sync to generate data.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<?php $content = ob_get_clean(); require __DIR__ . '/../partials/layout.php'; ?>
