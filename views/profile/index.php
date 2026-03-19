<?php
ob_start();
?>

<div class="max-w-3xl mx-auto">
    <div class="mb-8">
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white mb-1">My Profile</h1>
        <p class="text-sm text-slate-500">Update your account information.</p>
    </div>

    <?php if (!empty($error)): ?><div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4 text-sm"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if (!empty($success)): ?><div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg mb-4 text-sm"><?= htmlspecialchars($success) ?></div><?php endif; ?>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <!-- Avatar Card -->
        <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 p-6 flex flex-col items-center text-center">
            <div class="w-24 h-24 rounded-full bg-gradient-to-br from-blue-500 to-indigo-600 flex items-center justify-center text-white text-4xl font-bold shadow-xl shadow-blue-500/30 mb-4">
                <?= strtoupper(substr($profile['username'] ?? 'U', 0, 1)) ?>
            </div>
            <h3 class="font-bold text-slate-900 dark:text-white text-lg"><?= htmlspecialchars($profile['username'] ?? '') ?></h3>
            <p class="text-sm text-slate-500 mt-1"><?= htmlspecialchars($profile['role'] ?? '') ?></p>
            <div class="mt-4 w-full pt-4 border-t border-slate-100 dark:border-slate-700">
                <p class="text-xs text-slate-400">Member since</p>
                <p class="text-sm font-medium text-slate-700 dark:text-slate-300 mt-1"><?= date('F Y', strtotime($profile['created_at'] ?? 'now')) ?></p>
            </div>
            <a href="<?= defined('BASE_URL') ? BASE_URL : '' ?>/profile/password" class="mt-4 w-full text-center text-sm font-medium text-blue-600 dark:text-blue-400 hover:underline">Change Password →</a>
        </div>

        <!-- Edit Form -->
        <div class="md:col-span-2 bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700">
            <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-700">
                <h3 class="font-semibold text-slate-900 dark:text-white">Account Details</h3>
            </div>
            <form action="<?= defined('BASE_URL') ? BASE_URL : '' ?>/profile" method="POST" class="p-6 space-y-5">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token ?? '') ?>">
                <div>
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">Username</label>
                    <div class="w-full px-4 py-2.5 bg-slate-100 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg text-slate-500 text-sm"><?= htmlspecialchars($profile['username'] ?? '') ?></div>
                    <p class="text-xs text-slate-400 mt-1">Username cannot be changed.</p>
                </div>
                <div>
                    <label for="email" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">Email Address</label>
                    <input type="email" id="email" name="email" value="<?= htmlspecialchars($profile['email'] ?? '') ?>" class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-600 rounded-lg focus:ring-2 focus:ring-blue-500 text-slate-900 dark:text-white">
                </div>
                <div class="pt-4 border-t border-slate-200 dark:border-slate-700 flex justify-end">
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2.5 rounded-lg text-sm font-medium shadow-lg shadow-blue-500/20 transition-all">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php $content = ob_get_clean(); require __DIR__ . '/../partials/layout.php'; ?>
