<?php
ob_start();
?>

<div class="mb-8">
    <h1 class="text-2xl font-bold text-slate-900 dark:text-white mb-1">Server Health</h1>
    <p class="text-sm text-slate-500">PHP runtime environment and server details.</p>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
    <?php foreach ($info as $label => $value): ?>
    <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-5 shadow-sm">
        <p class="text-xs font-semibold uppercase tracking-widest text-slate-400 mb-2"><?= str_replace('_', ' ', $label) ?></p>
        <p class="font-mono text-sm font-medium text-slate-900 dark:text-white break-all"><?= htmlspecialchars($value) ?></p>
    </div>
    <?php endforeach; ?>
</div>
<?php $content = ob_get_clean(); require __DIR__ . '/../partials/layout.php'; ?>
