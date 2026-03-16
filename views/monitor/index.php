<?php
ob_start();
Auth::check();
?>
<div class="mb-6 flex items-center justify-between">
    <div>
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white mb-1">Live Monitor</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400">Real-time status across all rooms. Refreshes every 30s.</p>
    </div>
    <button onclick="location.reload()" class="flex items-center px-3 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium transition-colors">
        <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
        Refresh
    </button>
</div>

<?php if (empty($projectors ?? [])): ?>
<div class="flex flex-col items-center justify-center py-24 text-slate-400 dark:text-slate-500">
    <svg class="w-14 h-14 mb-4 opacity-40" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
    <p class="font-medium text-base">No projectors configured</p>
    <p class="text-sm mt-1 opacity-70">Add a projector to start monitoring.</p>
    <a href="<?= BASE_URL ?>/projectors/add" class="mt-4 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium transition-colors">Add Projector</a>
</div>
<?php else: ?>

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
    <?php foreach ($projectors as $p):
        $ps = strtolower($p['power_status'] ?? 'error');
        if ($ps === 'on')          { $dot = 'bg-green-500'; $badge = 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400'; $label = 'Online'; }
        elseif ($ps === 'warming') { $dot = 'bg-yellow-400 animate-pulse'; $badge = 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-400'; $label = 'Warming Up'; }
        elseif ($ps === 'cooling') { $dot = 'bg-orange-400 animate-pulse'; $badge = 'bg-orange-100 text-orange-700 dark:bg-orange-900/30 dark:text-orange-400'; $label = 'Cooling'; }
        elseif ($ps === 'offline') { $dot = 'bg-slate-400'; $badge = 'bg-slate-100 text-slate-600 dark:bg-slate-700 dark:text-slate-400'; $label = 'Offline'; }
        else                       { $dot = 'bg-red-500';  $badge = 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400'; $label = 'Error'; }

        $lampMax  = (int)($p['lamp_life_max'] ?? 2000);
        $lampUsed = (int)($p['lamp_hours']    ?? 0);
        $lampPct  = $lampMax > 0 ? min(100, round(($lampUsed / $lampMax) * 100)) : 0;
        $errCode  = $p['error_state'] ?? '000000';
        $hasErr   = ($errCode && $errCode !== '000000' && $errCode !== 'OK');
    ?>
    <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-5 shadow-sm hover:shadow-md transition-shadow flex flex-col gap-3">
        <!-- Header -->
        <div class="flex items-start justify-between gap-2">
            <div class="min-w-0">
                <p class="font-semibold text-sm text-slate-900 dark:text-white truncate"><?= htmlspecialchars($p['name']) ?></p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5"><?= htmlspecialchars($p['room'] ?? '—') ?></p>
            </div>
            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium whitespace-nowrap <?= $badge ?>">
                <span class="w-1.5 h-1.5 rounded-full <?= $dot ?> mr-1.5"></span>
                <?= $label ?>
            </span>
        </div>

        <!-- IP -->
        <div class="text-xs font-mono text-slate-400 dark:text-slate-500"><?= htmlspecialchars($p['ip_address'] ?? '—') ?></div>

        <!-- Lamp Life Bar -->
        <div>
            <div class="flex justify-between text-xs mb-1">
                <span class="text-slate-500 dark:text-slate-400">Lamp Life</span>
                <span class="font-medium <?= $lampPct >= 90 ? 'text-red-500' : ($lampPct >= 75 ? 'text-yellow-500' : 'text-slate-600 dark:text-slate-300') ?>"><?= $lampUsed ?>h / <?= $lampMax ?>h</span>
            </div>
            <div class="w-full bg-slate-200 dark:bg-slate-700 rounded-full h-1.5">
                <div class="h-1.5 rounded-full <?= $lampPct >= 90 ? 'bg-red-500' : ($lampPct >= 75 ? 'bg-yellow-500' : 'bg-blue-500') ?>" style="width: <?= $lampPct ?>%"></div>
            </div>
        </div>

        <?php if ($hasErr): ?>
        <div class="flex items-center text-xs text-red-600 dark:text-red-400 font-medium">
            <svg class="w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
            Error: <?= htmlspecialchars($errCode) ?>
        </div>
        <?php endif; ?>

        <!-- Controls -->
        <div class="flex gap-2 pt-1 border-t border-slate-100 dark:border-slate-700 mt-auto">
            <a href="<?= BASE_URL ?>/projectors/<?= $p['id'] ?>/detail" class="flex-1 text-center px-2 py-1.5 bg-slate-100 dark:bg-slate-700 hover:bg-blue-100 dark:hover:bg-blue-900/30 text-slate-700 dark:text-slate-200 hover:text-blue-700 dark:hover:text-blue-400 rounded-lg text-xs font-medium transition-colors">
                Full Controls
            </a>
            <a href="<?= BASE_URL ?>/projectors/<?= $p['id'] ?>/edit" class="px-2 py-1.5 bg-slate-100 dark:bg-slate-700 hover:bg-slate-200 dark:hover:bg-slate-600 text-slate-500 dark:text-slate-400 rounded-lg transition-colors" title="Edit">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
            </a>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<script>setTimeout(() => location.reload(), 30000);</script>

<?php $content = ob_get_clean(); require __DIR__ . '/../partials/layout.php'; ?>
