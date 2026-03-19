<?php
ob_start();
$isEdit = isset($editUser);
$action = $isEdit ? (defined('BASE_URL') ? BASE_URL : '') . "/users/{$editUser['id']}/edit" : (defined('BASE_URL') ? BASE_URL : '') . "/users/add";
?>

<div class="max-w-2xl mx-auto">
    <div class="mb-8 flex items-center gap-4">
        <a href="<?= defined('BASE_URL') ? BASE_URL : '' ?>/users" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 transition-colors">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white"><?= $isEdit ? 'Edit User' : 'Add New User' ?></h1>
            <p class="text-sm text-slate-500 mt-0.5">Manage account access and role permissions.</p>
        </div>
    </div>

    <?php if (!empty($error)): ?><div class="bg-red-50 dark:bg-red-900/20 border border-red-200 text-red-700 dark:text-red-400 px-4 py-3 rounded-lg mb-6 text-sm"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700">
        <form action="<?= $action ?>" method="POST" class="p-6 md:p-8 space-y-6">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token ?? '') ?>">
            <?php if (!$isEdit): ?>
            <div>
                <label for="username" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">Username <span class="text-red-500">*</span></label>
                <input type="text" id="username" name="username" required class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-600 rounded-lg focus:ring-2 focus:ring-blue-500 text-slate-900 dark:text-white font-medium" placeholder="e.g. jsmith">
            </div>
            <div>
                <label for="password" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">Password <span class="text-red-500">*</span></label>
                <input type="password" id="password" name="password" required class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-600 rounded-lg focus:ring-2 focus:ring-blue-500 text-slate-900 dark:text-white">
            </div>
            <?php endif; ?>
            
            <?php if ($isEdit): ?>
            <div>
                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">Username</label>
                <div class="w-full px-4 py-2.5 bg-slate-100 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg text-slate-500 text-sm"><?= htmlspecialchars($editUser['username']) ?></div>
            </div>
            <div>
                <label for="password" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">New Password <span class="text-slate-400 font-normal">(leave blank to keep)</span></label>
                <input type="password" id="password" name="password" class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-600 rounded-lg focus:ring-2 focus:ring-blue-500 text-slate-900 dark:text-white" placeholder="Enter to change...">
            </div>
            <?php endif; ?>

            <div>
                <label for="email" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">Email Address <span class="text-red-500">*</span></label>
                <input type="email" id="email" name="email" required value="<?= htmlspecialchars($editUser['email'] ?? '') ?>" class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-600 rounded-lg focus:ring-2 focus:ring-blue-500 text-slate-900 dark:text-white" placeholder="user@university.edu">
            </div>

            <div>
                <label for="role" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">Role</label>
                <select id="role" name="role" class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-600 rounded-lg focus:ring-2 focus:ring-blue-500 text-slate-900 dark:text-white">
                    <option value="Viewer" <?= ($editUser['role'] ?? '') === 'Viewer' ? 'selected' : '' ?>>Viewer — Read-only access</option>
                    <option value="Technician" <?= ($editUser['role'] ?? '') === 'Technician' ? 'selected' : '' ?>>Technician — Can control projectors</option>
                    <option value="Admin" <?= ($editUser['role'] ?? '') === 'Admin' ? 'selected' : '' ?>>Admin — Full access</option>
                </select>
                <p class="text-xs text-slate-500 mt-1.5">Determines what actions this user can perform.</p>
            </div>

            <?php if ($isEdit): ?>
            <div class="flex items-center">
                <input type="checkbox" id="active" name="active" value="1" <?= ($editUser['active'] ?? 1) ? 'checked' : '' ?> class="w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                <label for="active" class="ml-3 text-sm text-slate-700 dark:text-slate-300">Account is active</label>
            </div>
            <?php endif; ?>

            <div class="pt-4 border-t border-slate-200 dark:border-slate-700 flex justify-end gap-3">
                <a href="<?= defined('BASE_URL') ? BASE_URL : '' ?>/users" class="px-5 py-2.5 text-sm font-medium text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700 rounded-lg transition-colors">Cancel</a>
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2.5 rounded-lg text-sm font-medium shadow-lg shadow-blue-500/20 transition-all">
                    <?= $isEdit ? 'Save Changes' : 'Create User' ?>
                </button>
            </div>
        </form>
    </div>
</div>

<?php $content = ob_get_clean(); require __DIR__ . '/../partials/layout.php'; ?>
