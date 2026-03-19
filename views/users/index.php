<?php
ob_start();
?>

<div class="mb-8 flex justify-between items-end">
    <div>
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white mb-1">User Management</h1>
        <p class="text-sm text-slate-500">Manage platform accounts, roles, and access control.</p>
    </div>
    <a href="<?= defined('BASE_URL') ? BASE_URL : '' ?>/users/add" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-medium shadow-lg shadow-blue-500/30 transition-all flex items-center gap-2">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
        Add User
    </a>
</div>

<div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-slate-50 dark:bg-slate-800/50 border-b border-slate-200 dark:border-slate-700 text-xs text-slate-500 uppercase tracking-wider">
            <tr>
                <th class="px-6 py-4 text-left">Username</th>
                <th class="px-6 py-4 text-left">Email</th>
                <th class="px-6 py-4 text-left">Role</th>
                <th class="px-6 py-4 text-left">Status</th>
                <th class="px-6 py-4 text-left">Joined</th>
                <th class="px-6 py-4 text-right">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
            <?php foreach ($users as $u): 
                $roleColors = ['Admin'=>'bg-violet-50 text-violet-700 border-violet-200 dark:bg-violet-900/20 dark:text-violet-400 dark:border-violet-700', 'Technician'=>'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-900/20 dark:text-blue-400 dark:border-blue-700', 'Viewer'=>'bg-slate-100 text-slate-600 border-slate-200 dark:bg-slate-700 dark:text-slate-300 dark:border-slate-600'];
                $roleColor = $roleColors[$u['role']] ?? $roleColors['Viewer'];
            ?>
            <tr class="hover:bg-slate-50 dark:hover:bg-slate-700/30 transition-colors">
                <td class="px-6 py-4">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-full bg-gradient-to-br from-blue-500 to-indigo-600 flex items-center justify-center text-white text-xs font-bold shadow-sm">
                            <?= strtoupper(substr($u['username'], 0, 1)) ?>
                        </div>
                        <span class="font-medium text-slate-900 dark:text-white"><?= htmlspecialchars($u['username']) ?></span>
                    </div>
                </td>
                <td class="px-6 py-4 text-slate-500"><?= htmlspecialchars($u['email']) ?></td>
                <td class="px-6 py-4">
                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold border <?= $roleColor ?>"><?= $u['role'] ?></span>
                </td>
                <td class="px-6 py-4">
                    <?php if ($u['active']): ?>
                        <span class="inline-flex items-center gap-1.5 text-xs text-green-700 dark:text-green-400"><span class="w-1.5 h-1.5 bg-green-500 rounded-full"></span>Active</span>
                    <?php else: ?>
                        <span class="inline-flex items-center gap-1.5 text-xs text-slate-500"><span class="w-1.5 h-1.5 bg-slate-400 rounded-full"></span>Inactive</span>
                    <?php endif; ?>
                </td>
                <td class="px-6 py-4 text-slate-500 text-xs"><?= date('M j, Y', strtotime($u['created_at'])) ?></td>
                <td class="px-6 py-4 text-right">
                    <div class="flex items-center justify-end gap-3">
                        <a href="<?= defined('BASE_URL') ? BASE_URL : '' ?>/users/<?= $u['id'] ?>/edit" class="text-blue-600 dark:text-blue-400 hover:underline text-xs font-medium">Edit</a>
                        <?php if ((int)$u['id'] !== (int)$_SESSION['user_id']): ?>
                        <form action="<?= defined('BASE_URL') ? BASE_URL : '' ?>/users/<?= $u['id'] ?>/delete" method="POST" onsubmit="return confirm('Delete this user?');">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token ?? '') ?>">
                            <button type="submit" class="text-red-500 hover:underline text-xs font-medium">Delete</button>
                        </form>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php $content = ob_get_clean(); require __DIR__ . '/../partials/layout.php'; ?>
