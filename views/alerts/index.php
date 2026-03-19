<?php
ob_start();

// Determine color class by severity
function severityClass($severity) {
    return match($severity) {
        'Critical' => 'bg-red-50 dark:bg-red-900/10 border-red-200 dark:border-red-700 text-red-700 dark:text-red-400',
        'Warning'  => 'bg-yellow-50 dark:bg-yellow-900/10 border-yellow-200 dark:border-yellow-700 text-yellow-700 dark:text-yellow-400',
        default    => 'bg-blue-50 dark:bg-blue-900/10 border-blue-200 dark:border-blue-700 text-blue-700 dark:text-blue-400'
    };
}
function severityDot($severity) {
    return match($severity) { 'Critical' => 'bg-red-500', 'Warning' => 'bg-yellow-500', default => 'bg-blue-500' };
}
?>

<div class="mb-8 flex justify-between items-end">
    <div>
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white mb-1">Alerts Center</h1>
        <p class="text-sm text-slate-500">Monitor and resolve active system alerts.</p>
    </div>
    <div class="flex items-center gap-3">
        <a href="?filter=unresolved" class="px-4 py-2 rounded-lg text-sm font-medium <?= ($filter === 'unresolved' || !$filter) ? 'bg-blue-600 text-white' : 'bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700' ?> transition-colors shadow-sm">Active</a>
        <a href="?filter=all" class="px-4 py-2 rounded-lg text-sm font-medium <?= $filter === 'all' ? 'bg-blue-600 text-white' : 'bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700' ?> transition-colors shadow-sm">All Alerts</a>
        <?php if(($user['role'] ?? '') === 'Admin'): ?>
        <a href="<?= defined('BASE_URL') ? BASE_URL : '' ?>/alerts/settings" class="px-4 py-2 rounded-lg text-sm font-medium bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700 transition-colors shadow-sm flex items-center gap-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"></path></svg>
            Settings
        </a>
        <?php endif; ?>
    </div>
</div>

<div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 overflow-hidden">
    <?php if (empty($alerts)): ?>
        <div class="flex flex-col items-center justify-center py-20 text-slate-400">
            <svg class="w-16 h-16 mb-4 opacity-30" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <p class="text-lg font-medium">All clear!</p>
            <p class="text-sm mt-1">No <?= $filter === 'all' ? '' : 'active ' ?>alerts at this time.</p>
        </div>
    <?php else: ?>
    <table class="w-full text-sm">
        <thead class="bg-slate-50 dark:bg-slate-800/50 border-b border-slate-200 dark:border-slate-700 text-xs text-slate-500 uppercase tracking-wider">
            <tr>
                <th class="px-6 py-4 text-left font-semibold">Severity</th>
                <th class="px-6 py-4 text-left font-semibold">Device / Room</th>
                <th class="px-6 py-4 text-left font-semibold">Message</th>
                <th class="px-6 py-4 text-left font-semibold">Time</th>
                <th class="px-6 py-4 text-right font-semibold">Action</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
            <?php foreach ($alerts as $a): ?>
            <tr class="hover:bg-slate-50 dark:hover:bg-slate-700/30 transition-colors" id="alert-row-<?= $a['id'] ?>">
                <td class="px-6 py-4">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold border <?= severityClass($a['severity']) ?>">
                        <span class="w-1.5 h-1.5 rounded-full <?= severityDot($a['severity']) ?>"></span>
                        <?= $a['severity'] ?>
                    </span>
                </td>
                <td class="px-6 py-4">
                    <div class="font-medium text-slate-900 dark:text-white"><?= htmlspecialchars($a['projector_name'] ?? 'System') ?></div>
                    <div class="text-xs text-slate-500"><?= htmlspecialchars($a['room'] ?? '-') ?></div>
                </td>
                <td class="px-6 py-4 text-slate-600 dark:text-slate-300 max-w-xs truncate"><?= htmlspecialchars($a['message']) ?></td>
                <td class="px-6 py-4 text-slate-500 text-xs whitespace-nowrap"><?= date('M j, g:i A', strtotime($a['created_at'])) ?></td>
                <td class="px-6 py-4 text-right">
                    <?php if (!$a['resolved']): ?>
                    <button onclick="resolveAlert(<?= $a['id'] ?>)" class="text-xs font-medium text-blue-600 dark:text-blue-400 hover:underline">Resolve</button>
                    <?php else: ?>
                    <span class="text-xs text-green-600 dark:text-green-400 font-medium">Resolved</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<script>
const BASE = '<?= defined('BASE_URL') ? BASE_URL : '' ?>';
const CSRF_TOKEN = '<?= htmlspecialchars($csrf_token ?? '', ENT_QUOTES, 'UTF-8') ?>';

function csrfForm(extra = {}) {
    const fd = new FormData();
    fd.append('csrf_token', CSRF_TOKEN);
    for (const [k, v] of Object.entries(extra)) fd.append(k, v);
    return fd;
}

function resolveAlert(id) {
    fetch(`${BASE}/alerts/${id}/resolve`, { method: 'POST', body: csrfForm() })
        .then(r => r.json())
        .then(d => {
            if (d.status === 'success') {
                document.getElementById('alert-row-' + id).style.opacity = '0.4';
                document.getElementById('alert-row-' + id).querySelectorAll('button').forEach(b => {
                    b.outerHTML = '<span class="text-xs text-green-600 dark:text-green-400 font-medium">Resolved</span>';
                });
            }
        });
}
</script>

<?php
$content = ob_get_clean();
require __DIR__ . '/../partials/layout.php';
?>
