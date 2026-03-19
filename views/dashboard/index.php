<?php
ob_start();
?>

<!-- Dashboard Header -->
<div class="mb-8 flex justify-between items-end">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white mb-1">Overview Dashboard</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400">Real-time status of your campus projector network.</p>
    </div>
    <div>
        <a href="<?= defined('BASE_URL') ? BASE_URL : '' ?>/projectors/add" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-medium shadow-lg shadow-blue-500/30 transition-all flex items-center inline-flex">
            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            Add Projector
        </a>
    </div>
</div>

<!-- Initial Poll Banner (runs once per browser session) -->
<div id="initial-poll-banner" class="hidden mb-6 bg-blue-50 dark:bg-blue-900/15 border border-blue-200 dark:border-blue-800 rounded-xl px-4 py-3 text-sm text-blue-700 dark:text-blue-300">
    <div class="flex items-center gap-3">
        <svg class="w-4 h-4 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
        </svg>
        <span id="initial-poll-text">Polling projectors to determine online/offline…</span>
    </div>
</div>

<!-- Key Metrics -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <!-- Total Widget -->
    <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 p-6 flex items-center">
        <div class="p-4 bg-blue-50 dark:bg-blue-900/20 text-blue-600 dark:text-blue-400 rounded-lg">
            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
        </div>
        <div class="ml-5">
            <p class="text-sm font-medium text-slate-500 dark:text-slate-400 mb-1">Total Devices</p>
            <h3 class="text-3xl font-bold text-slate-900 dark:text-white"><?= $stats['total_projectors'] ?></h3>
        </div>
    </div>

    <!-- Online Widget -->
    <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 p-6 flex items-center">
        <div class="p-4 bg-green-50 dark:bg-green-900/20 text-green-600 dark:text-green-400 rounded-lg">
            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5.121 17.804A13.937 13.937 0 0112 16c2.5 0 4.847.655 6.879 1.804M15 10a3 3 0 11-6 0 3 3 0 016 0zm6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
        </div>
        <div class="ml-5">
            <p class="text-sm font-medium text-slate-500 dark:text-slate-400 mb-1">Online (Active)</p>
            <h3 class="text-3xl font-bold text-slate-900 dark:text-white"><?= $stats['online'] ?></h3>
        </div>
    </div>

    <!-- Offline Widget -->
    <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 p-6 flex items-center">
        <div class="p-4 bg-slate-100 dark:bg-slate-700 text-slate-500 dark:text-slate-400 rounded-lg">
            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 5.636a9 9 0 010 12.728m0 0l-2.829-2.829m2.829 2.829L21 21M15.536 8.464a5 5 0 010 7.072m0 0l-2.829-2.829m-4.243 2.829a4.978 4.978 0 01-1.414-2.83m-1.414 5.658a9 9 0 01-2.167-9.238L5.3 4.293M2 2l20 20"></path></svg>
        </div>
        <div class="ml-5">
            <p class="text-sm font-medium text-slate-500 dark:text-slate-400 mb-1">Offline</p>
            <h3 class="text-3xl font-bold text-slate-900 dark:text-white"><?= $stats['offline'] ?></h3>
        </div>
    </div>

    <!-- Alerts Widget -->
    <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 p-6 flex items-center relative overflow-hidden">
        <?php if($stats['critical_alerts'] > 0): ?>
            <!-- Pulsing red background indicator for critical -->
            <div class="absolute -top-4 -right-4 w-16 h-16 bg-red-500/20 rounded-full animate-ping"></div>
        <?php endif; ?>
        
        <div class="p-4 bg-red-50 dark:bg-red-900/20 text-red-600 dark:text-red-400 rounded-lg relative z-10">
            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
        </div>
        <div class="ml-5 relative z-10">
            <p class="text-sm font-medium text-slate-500 dark:text-slate-400 mb-1">Critical Alerts</p>
            <h3 class="text-3xl font-bold text-slate-900 dark:text-white"><?= $stats['critical_alerts'] ?></h3>
        </div>
    </div>
</div>

<!-- Charts & Tables Row -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-8">
    
    <!-- Analytics Chart -->
    <div class="lg:col-span-2 bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 p-6">
        <div class="flex items-start justify-between gap-4 mb-4">
            <div>
                <h3 class="text-lg font-semibold text-slate-900 dark:text-white">Lamp Usage Trends</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                    Shows how quickly lamps are accumulating hours across your fleet over the last 7 days.
                </p>
            </div>
            <div class="hidden sm:block max-w-xs text-[11px] text-slate-500 dark:text-slate-400 bg-slate-50 dark:bg-slate-900/40 border border-slate-200 dark:border-slate-700 rounded-lg px-3 py-2">
                <div class="font-semibold text-slate-700 dark:text-slate-300 mb-1">How to read it</div>
                <ul class="space-y-0.5">
                    <li><span class="font-semibold">Higher line</span> = more total usage (more hours added).</li>
                    <li><span class="font-semibold">Sudden spikes</span> often mean extended use or many devices on.</li>
                    <li><span class="font-semibold">Flat line</span> can mean low usage or polling didn’t run.</li>
                </ul>
            </div>
        </div>
        <div class="h-80 w-full relative">
            <?php if ($stats['total_projectors'] == 0): ?>
                <!-- Empty state when no projectors are added -->
                <div class="flex flex-col items-center justify-center h-full text-slate-400 dark:text-slate-500">
                    <svg class="w-14 h-14 mb-3 opacity-40" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                    </svg>
                    <p class="text-sm font-medium">No data yet</p>
                    <p class="text-xs mt-1 opacity-70">Add projectors to start tracking lamp usage.</p>
                    <a href="<?= defined('BASE_URL') ? BASE_URL : '' ?>/projectors/add" class="mt-4 text-xs bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg transition-colors">Add First Projector</a>
                </div>
            <?php else: ?>
                <canvas id="usageChart"></canvas>
            <?php endif; ?>
        </div>
        <?php if ($stats['total_projectors'] > 0): ?>
            <div class="mt-4 text-[11px] text-slate-500 dark:text-slate-400 leading-relaxed">
                <span class="font-semibold text-slate-700 dark:text-slate-300">What’s behind this chart:</span>
                each day shows the <span class="font-semibold">sum of each projector’s maximum lamp-hours recorded that day</span> (based on telemetry history).
                If your polling/cron job didn’t run, the chart may look lower than expected.
            </div>
        <?php endif; ?>
    </div>

    <!-- Recent Alerts -->
    <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 p-6 flex flex-col">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-semibold text-slate-900 dark:text-white">Recent Alerts</h3>
            <a href="#" class="text-sm text-blue-600 hover:text-blue-700 dark:text-blue-400">View All &rarr;</a>
        </div>
        
        <div class="flex-1 overflow-y-auto space-y-4 pr-2">
            <?php if (empty($recentAlerts)): ?>
                <div class="flex flex-col items-center justify-center h-full text-slate-400">
                    <svg class="w-12 h-12 mb-2 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <p class="text-sm">No active alerts. All systems nominal.</p>
                </div>
            <?php else: ?>
                <?php foreach($recentAlerts as $alert): 
                    $colorClass = $alert['severity'] === 'Critical' ? 'bg-red-50 border-red-200 text-red-800 dark:bg-red-900/10 dark:border-red-800 dark:text-red-400' : 'bg-yellow-50 border-yellow-200 text-yellow-800 dark:bg-yellow-900/10 dark:border-yellow-800 dark:text-yellow-400';
                    $icon = $alert['severity'] === 'Critical' ? '<svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>' : '<svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>';
                ?>
                <div class="p-4 rounded-lg border flex gap-3 <?= $colorClass ?>">
                    <?= $icon ?>
                    <div>
                        <h4 class="text-sm font-semibold mb-0.5"><?= htmlspecialchars($alert['projector_name']) ?> (<?= htmlspecialchars($alert['room']) ?>)</h4>
                        <p class="text-xs opacity-90"><?= htmlspecialchars($alert['message']) ?></p>
                        <p class="text-[10px] opacity-70 mt-2"><?= date('M j, Y g:i A', strtotime($alert['created_at'])) ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if ($stats['total_projectors'] > 0): ?>
<script>
    // Initialize Chart.js only when there is real data
    document.addEventListener("DOMContentLoaded", function () {
        const ctx = document.getElementById('usageChart').getContext('2d');
        
        const gradientBlue = ctx.createLinearGradient(0, 0, 0, 400);
        gradientBlue.addColorStop(0, 'rgba(59, 130, 246, 0.5)');
        gradientBlue.addColorStop(1, 'rgba(59, 130, 246, 0)');

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
                datasets: [{
                    label: 'Avg Lamp Hours Added',
                    data: <?= json_encode($chartData ?? [0, 0, 0, 0, 0, 0, 0]) ?>,
                    borderColor: '#3b82f6',
                    backgroundColor: gradientBlue,
                    borderWidth: 2,
                    pointBackgroundColor: '#fff',
                    pointBorderColor: '#3b82f6',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        mode: 'index',
                        intersect: false,
                        backgroundColor: 'rgba(15, 23, 42, 0.9)',
                        titleColor: '#fff',
                        bodyColor: '#cbd5e1',
                        borderColor: 'rgba(255,255,255,0.1)',
                        borderWidth: 1,
                        padding: 10
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { color: 'rgba(148, 163, 184, 0.1)', drawBorder: false }
                    },
                    x: {
                        grid: { display: false, drawBorder: false }
                    }
                },
                interaction: { mode: 'nearest', axis: 'x', intersect: false }
            }
        });
    });
</script>
<?php endif; ?>

<script>
// One-time “on login” polling (server session-gated)
document.addEventListener('DOMContentLoaded', async function () {
    const banner = document.getElementById('initial-poll-banner');
    const textEl = document.getElementById('initial-poll-text');
    if (banner) banner.classList.remove('hidden');

    const BASE = '<?= defined('BASE_URL') ? BASE_URL : '' ?>';
    const CSRF_TOKEN = '<?= htmlspecialchars($csrf_token ?? '', ENT_QUOTES, 'UTF-8') ?>';
    const fd = new FormData();
    fd.append('csrf_token', CSRF_TOKEN);

    try {
        const res = await fetch(`${BASE}/api/projectors/poll-all`, { method: 'POST', body: fd });
        const data = await res.json().catch(() => ({}));
        if (!res.ok) throw new Error(data.message || 'Poll failed');

        if (data.status === 'skipped') {
            if (banner) banner.classList.add('hidden');
            return;
        }

        if (data.status !== 'success') throw new Error(data.message || 'Poll failed');

        if (textEl) textEl.textContent = `Polling complete: ${data.online} online, ${data.offline} offline. Refreshing…`;
        setTimeout(() => location.reload(), 800);
    } catch (e) {
        if (textEl) textEl.textContent = `Auto-poll failed (${e.message}). You can still use Poll buttons on the Projectors page.`;
    }
});
</script>

<?php
$content = ob_get_clean();
require __DIR__ . '/../partials/layout.php';
?>
