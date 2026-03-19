<?php
ob_start();
?>

<div class="mb-8 flex justify-between items-end">
    <div>
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white mb-1">Maintenance Records</h1>
        <p class="text-sm text-slate-500">Track lamp replacements, repairs, and scheduled servicing.</p>
    </div>
    <?php if(in_array($user['role'] ?? '', ['Admin','Technician'])): ?>
    <a href="<?= defined('BASE_URL') ? BASE_URL : '' ?>/maintenance/add" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-medium shadow-lg shadow-blue-500/30 flex items-center gap-2 transition-all">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
        Log Maintenance
    </a>
    <?php endif; ?>
</div>

<div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 overflow-hidden">
    <?php if (empty($records)): ?>
    <div class="flex flex-col items-center justify-center py-20 text-slate-400">
        <svg class="w-16 h-16 mb-4 opacity-30" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
        <p class="text-lg font-medium">No records yet</p>
        <p class="text-sm mt-1">Log your first maintenance event to get started.</p>
    </div>
    <?php else: ?>
    <table class="w-full text-sm">
        <thead class="bg-slate-50 dark:bg-slate-800/50 border-b border-slate-200 dark:border-slate-700 text-xs text-slate-500 uppercase tracking-wider">
            <tr>
                <th class="px-6 py-4 text-left">Device / Room</th>
                <th class="px-6 py-4 text-left">Type</th>
                <th class="px-6 py-4 text-left">Description</th>
                <th class="px-6 py-4 text-left">Performed</th>
                <th class="px-6 py-4 text-left">Technician</th>
                <th class="px-6 py-4 text-right">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
            <?php foreach ($records as $r):
                $typeLabels = ['lamp_replacement'=>['Lamp Replace','bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-900/20 dark:text-amber-400 dark:border-amber-700'], 'servicing'=>['Servicing','bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-900/20 dark:text-blue-400 dark:border-blue-700'], 'repair'=>['Repair','bg-red-50 text-red-700 border-red-200 dark:bg-red-900/20 dark:text-red-400 dark:border-red-700'], 'inspection'=>['Inspection','bg-green-50 text-green-700 border-green-200 dark:bg-green-900/20 dark:text-green-400 dark:border-green-700']];
                [$typeLabel, $typeStyle] = $typeLabels[$r['type']] ?? ['Other', 'bg-slate-100 text-slate-600 border-slate-200'];
            ?>
            <tr class="hover:bg-slate-50 dark:hover:bg-slate-700/30 transition-colors">
                <td class="px-6 py-4"><div class="font-medium text-slate-900 dark:text-white"><?= htmlspecialchars($r['projector_name']) ?></div><div class="text-xs text-slate-400"><?= htmlspecialchars($r['room']) ?></div></td>
                <td class="px-6 py-4"><span class="px-2.5 py-1 rounded-full border text-xs font-medium <?= $typeStyle ?>"><?= $typeLabel ?></span></td>
                <td class="px-6 py-4 text-slate-600 dark:text-slate-300 max-w-xs truncate"><?= htmlspecialchars($r['description']) ?></td>
                <td class="px-6 py-4 text-slate-500 text-xs"><?= date('M j, Y', strtotime($r['performed_at'])) ?></td>
                <td class="px-6 py-4 text-slate-500 text-xs"><?= htmlspecialchars($r['performed_by'] ?? '—') ?></td>
                <td class="px-6 py-4 text-right">
                    <a href="<?= defined('BASE_URL') ? BASE_URL : '' ?>/maintenance/<?= $r['id'] ?>/edit" class="text-blue-600 dark:text-blue-400 hover:underline text-xs font-medium mr-3">Edit</a>
                    <form class="inline" action="<?= defined('BASE_URL') ? BASE_URL : '' ?>/maintenance/<?= $r['id'] ?>/delete" method="POST" onsubmit="return confirm('Delete this record?');">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token ?? '') ?>">
                        <button type="submit" class="text-red-500 hover:underline text-xs font-medium">Delete</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<?php $content = ob_get_clean(); require __DIR__ . '/../partials/layout.php'; ?>
