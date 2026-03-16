<?php
ob_start();
Auth::check();
?>
<div class="mb-8">
    <h1 class="text-2xl font-bold text-slate-900 dark:text-white mb-1">Notifications</h1>
    <p class="text-sm text-slate-500 dark:text-slate-400">System notifications and alerts.</p>
</div>

<div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 shadow-sm">
    <?php if (empty($notifications ?? [])): ?>
    <div class="flex flex-col items-center justify-center py-16 text-slate-400 dark:text-slate-500">
        <svg class="w-12 h-12 mb-3 opacity-40" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
        <p class="font-medium">No notifications</p>
        <p class="text-sm mt-1 opacity-70">You're all caught up!</p>
    </div>
    <?php else: foreach ($notifications as $n): ?>
    <div class="flex items-start gap-4 p-4 border-b border-slate-100 dark:border-slate-700 last:border-0 <?= !$n['is_read'] ? 'bg-blue-50/40 dark:bg-blue-900/10' : '' ?>">
        <div class="flex-1 min-w-0">
            <p class="text-sm font-medium text-slate-900 dark:text-white"><?= htmlspecialchars($n['title'] ?? '') ?></p>
            <p class="text-xs text-slate-500 mt-0.5"><?= htmlspecialchars($n['message'] ?? '') ?></p>
        </div>
        <span class="text-xs text-slate-400 whitespace-nowrap"><?= htmlspecialchars($n['created_at'] ?? '') ?></span>
    </div>
    <?php endforeach; endif; ?>
</div>

<?php $content = ob_get_clean(); require __DIR__ . '/../partials/layout.php'; ?>
