<?php
ob_start();
$isEdit = isset($projector);
$action = $isEdit ? (defined('BASE_URL') ? BASE_URL : '') . "/projectors/{$projector['id']}/edit" : (defined('BASE_URL') ? BASE_URL : '') . "/projectors/add";
?>

<div class="max-w-3xl mx-auto">
    <div class="mb-8 flex items-center">
        <a href="<?= defined('BASE_URL') ? BASE_URL : '' ?>/projectors" class="mr-4 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 transition-colors">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
        </a>
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white mb-1">
                <?= $isEdit ? 'Edit Projector: ' . htmlspecialchars($projector['name']) : 'Add New Projector' ?>
            </h1>
            <p class="text-sm text-slate-500 dark:text-slate-400">Configure device network settings and monitoring parameters.</p>
        </div>
    </div>

    <?php if (!empty($error)): ?>
        <div class="bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-400 px-4 py-3 rounded-lg mb-6 shadow-sm flex items-center">
            <svg class="w-5 h-5 mr-3 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 overflow-hidden">
        <form action="<?= $action ?>" method="POST" class="p-6 md:p-8">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token ?? '') ?>">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Name -->
                <div class="col-span-1 md:col-span-2">
                    <label for="name" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">Device Name <span class="text-red-500">*</span></label>
                    <input type="text" id="name" name="name" required value="<?= htmlspecialchars($projector['name'] ?? '') ?>"
                        class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-600 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-slate-900 dark:text-white placeholder-slate-400 transition-all font-medium"
                        placeholder="e.g. Auditorium Proj 1">
                </div>

                <!-- Room -->
                <div>
                    <label for="room" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">Location / Room <span class="text-red-500">*</span></label>
                    <input type="text" id="room" name="room" required value="<?= htmlspecialchars($projector['room'] ?? '') ?>"
                        class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-600 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-slate-900 dark:text-white placeholder-slate-400 transition-all"
                        placeholder="e.g. Room 101">
                </div>

                <!-- Model -->
                <div>
                    <label for="model" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">Model Number</label>
                    <input type="text" id="model" name="model" value="<?= htmlspecialchars($projector['model'] ?? '') ?>"
                        class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-600 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-slate-900 dark:text-white placeholder-slate-400 transition-all"
                        placeholder="e.g. Epson EB-2250U">
                </div>

                <div class="col-span-1 md:col-span-2 my-4 border-t border-slate-200 dark:border-slate-700 pt-6">
                    <h3 class="text-sm font-semibold text-slate-900 dark:text-white uppercase tracking-wider mb-4">Network Settings</h3>
                </div>

                <!-- IP Address -->
                <div>
                    <label for="ip_address" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">IP Address <span class="text-red-500">*</span></label>
                    <input type="text" id="ip_address" name="ip_address" required value="<?= htmlspecialchars($projector['ip_address'] ?? '') ?>"
                        class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-600 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 font-mono text-sm text-slate-900 dark:text-blue-300 transition-all"
                        placeholder="192.168.1.100">
                </div>

                <!-- MAC Address -->
                <div>
                    <label for="mac_address" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">MAC Address <span class="text-slate-400 font-normal ml-1">(Optional)</span></label>
                    <input type="text" id="mac_address" name="mac_address" value="<?= htmlspecialchars($projector['mac_address'] ?? '') ?>"
                        class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-600 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 font-mono text-sm text-slate-900 dark:text-white transition-all"
                        placeholder="00:1A:2B:3C:4D:5E">
                </div>

                <!-- PJLink Password -->
                <div>
                    <label for="password" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">PJLink Password <span class="text-slate-400 font-normal ml-1">(Leave blank if none)</span></label>
                    <input type="password" id="password" name="password" value="<?= htmlspecialchars($projector['password'] ?? '') ?>"
                        class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-600 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-slate-900 dark:text-white transition-all">
                </div>
                
                <!-- Lamp Life Max -->
                <div>
                    <label for="lamp_life_max" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">Max Lamp Life (Hours)</label>
                    <input type="number" id="lamp_life_max" name="lamp_life_max" required value="<?= htmlspecialchars($projector['lamp_life_max'] ?? 2000) ?>"
                        class="w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-600 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 font-mono text-sm text-slate-900 dark:text-white transition-all">
                    <p class="text-xs text-slate-500 mt-1">Used to calculate warning thresholds.</p>
                </div>
            </div>

            <div class="mt-8 pt-6 border-t border-slate-200 dark:border-slate-700 flex items-center justify-between">
                <?php if ($isEdit): ?>
                    <button type="button" onclick="if(confirm('Delete this device permanently?')) { document.getElementById('delete-form').submit(); }" 
                        class="text-red-500 hover:text-red-700 font-medium text-sm transition-colors flex items-center">
                        <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                        Delete Device
                    </button>
                <?php else: ?>
                    <div></div> <!-- spacing -->
                <?php endif; ?>

                <div class="flex space-x-3">
                    <a href="<?= defined('BASE_URL') ? BASE_URL : '' ?>/projectors" class="px-5 py-2.5 rounded-lg text-sm font-medium text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700 transition-colors">
                        Cancel
                    </a>
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2.5 rounded-lg text-sm font-medium shadow-lg shadow-blue-500/30 transition-all flex items-center">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                        <?= $isEdit ? 'Save Changes' : 'Add Projector' ?>
                    </button>
                </div>
            </div>
        </form>
        
        <?php if ($isEdit): ?>
            <!-- Hidden delete form -->
            <form id="delete-form" action="<?= defined('BASE_URL') ? BASE_URL : '' ?>/projectors/<?= $projector['id'] ?>/delete" method="POST" class="hidden">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token ?? '') ?>">
            </form>
        <?php endif; ?>
    </div>
</div>

<?php
$content = ob_get_clean();
require __DIR__ . '/../partials/layout.php';
?>
