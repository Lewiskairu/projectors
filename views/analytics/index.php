<?php
ob_start();
?>

<div class="mb-8">
    <h1 class="text-2xl font-bold text-slate-900 dark:text-white mb-1">Analytics Dashboard</h1>
    <p class="text-sm text-slate-500">Insights into projector performance, lamp life, and system uptime.</p>
</div>

<!-- Summary Row -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
    <div class="bg-white dark:bg-slate-800 rounded-xl p-6 border border-slate-200 dark:border-slate-700 shadow-sm flex items-center gap-4">
        <div class="p-4 bg-blue-50 dark:bg-blue-900/20 rounded-xl text-blue-600 dark:text-blue-400">
            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
        </div>
        <div>
            <p class="text-sm text-slate-500 mb-0.5">Uptime Rate</p>
            <p class="text-3xl font-bold text-slate-900 dark:text-white">
                <?= ($uptime['total'] > 0) ? round(($uptime['online_count'] / $uptime['total']) * 100) . '%' : 'N/A' ?>
            </p>
        </div>
    </div>
    <div class="bg-white dark:bg-slate-800 rounded-xl p-6 border border-slate-200 dark:border-slate-700 shadow-sm flex items-center gap-4">
        <div class="p-4 bg-violet-50 dark:bg-violet-900/20 rounded-xl text-violet-600 dark:text-violet-400">
            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m1.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"></path></svg>
        </div>
        <div>
            <p class="text-sm text-slate-500 mb-0.5">Highest Lamp Use</p>
            <p class="text-3xl font-bold text-slate-900 dark:text-white"><?= !empty($topLampUsage) ? $topLampUsage[0]['lamp_hours'].' hrs' : '—' ?></p>
        </div>
    </div>
    <div class="bg-white dark:bg-slate-800 rounded-xl p-6 border border-slate-200 dark:border-slate-700 shadow-sm flex items-center gap-4">
        <div class="p-4 bg-red-50 dark:bg-red-900/20 rounded-xl text-red-500 dark:text-red-400">
            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
        </div>
        <div>
            <p class="text-sm text-slate-500 mb-0.5">Alerts (30 days)</p>
            <p class="text-3xl font-bold text-slate-900 dark:text-white"><?= array_sum(array_column($alertTrend, 'count')) ?></p>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
    <!-- Power Status Donut -->
    <div class="bg-white dark:bg-slate-800 rounded-xl p-6 border border-slate-200 dark:border-slate-700 shadow-sm">
        <h3 class="font-semibold text-slate-900 dark:text-white mb-4">Status Distribution</h3>
        <div class="h-64 flex items-center justify-center">
            <canvas id="statusChart"></canvas>
        </div>
    </div>
    <!-- Alert Trend -->
    <div class="bg-white dark:bg-slate-800 rounded-xl p-6 border border-slate-200 dark:border-slate-700 shadow-sm">
        <h3 class="font-semibold text-slate-900 dark:text-white mb-4">Alert Trend (30 Days)</h3>
        <div class="h-64"><canvas id="alertChart"></canvas></div>
    </div>
</div>

<!-- Top Lamp Usage Table -->
<div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 shadow-sm overflow-hidden">
    <div class="p-6 border-b border-slate-100 dark:border-slate-700">
        <h3 class="font-semibold text-slate-900 dark:text-white">Top Lamp Usage by Device</h3>
    </div>
    <table class="w-full text-sm">
        <thead class="bg-slate-50 dark:bg-slate-800/50 text-xs text-slate-500 uppercase">
            <tr>
                <th class="px-6 py-3 text-left">Device / Room</th>
                <th class="px-6 py-3 text-left">Current Hours</th>
                <th class="px-6 py-3 text-left w-64">Life Usage</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
            <?php foreach ($topLampUsage as $p):
                $pct = $p['lamp_life_max'] > 0 ? min(100, round(($p['lamp_hours']/$p['lamp_life_max'])*100)) : 0;
                $bar = $pct >= 90 ? 'bg-red-500' : ($pct >= 70 ? 'bg-yellow-500' : 'bg-blue-500');
            ?>
            <tr class="hover:bg-slate-50 dark:hover:bg-slate-700/30">
                <td class="px-6 py-4"><div class="font-medium text-slate-900 dark:text-white"><?= htmlspecialchars($p['name']) ?></div><div class="text-xs text-slate-500"><?= htmlspecialchars($p['room']) ?></div></td>
                <td class="px-6 py-4 font-mono text-slate-700 dark:text-slate-300"><?= number_format($p['lamp_hours']) ?> hrs</td>
                <td class="px-6 py-4">
                    <div class="flex items-center gap-3">
                        <div class="flex-1 bg-slate-200 dark:bg-slate-700 rounded-full h-2">
                            <div class="<?= $bar ?> rounded-full h-2" style="width:<?= $pct ?>%"></div>
                        </div>
                        <span class="text-xs font-medium text-slate-600 dark:text-slate-400 w-8"><?= $pct ?>%</span>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const isDark = document.documentElement.classList.contains('dark');
    const gridColor = isDark ? 'rgba(255,255,255,0.05)' : 'rgba(0,0,0,0.06)';
    const textColor = isDark ? '#94a3b8' : '#64748b';

    // Status Donut
    const statusData = <?= json_encode($statusCounts) ?>;
    const labels = Object.keys(statusData).map(k => k.charAt(0).toUpperCase()+k.slice(1));
    const values = Object.values(statusData);
    const colors = { 'On': '#22c55e', 'Off': '#94a3b8', 'Offline': '#ef4444', 'Unknown': '#e2e8f0', 'Warming': '#eab308', 'Cooling': '#3b82f6', 'Error': '#f97316' };
    const bgColors = labels.map(l => colors[l] || '#94a3b8');

    new Chart(document.getElementById('statusChart'), {
        type: 'doughnut',
        data: { labels, datasets: [{ data: values, backgroundColor: bgColors, borderWidth: 3, borderColor: isDark ? '#1e293b' : '#fff', hoverOffset: 6 }] },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'right', labels: { color: textColor, boxWidth: 14, padding: 14, font: { size: 12 } } } }, cutout: '65%' }
    });

    // Alert Trend Line
    const alertData = <?= json_encode($alertTrend) ?>;
    const days = alertData.map(r => r.day);
    const counts = alertData.map(r => parseInt(r.count));
    const ctx = document.getElementById('alertChart').getContext('2d');
    const grad = ctx.createLinearGradient(0, 0, 0, 256);
    grad.addColorStop(0, 'rgba(239,68,68,.35)');
    grad.addColorStop(1, 'rgba(239,68,68,0)');
    new Chart(ctx, {
        type: 'line',
        data: { labels: days, datasets: [{ label: 'Alerts', data: counts, borderColor: '#ef4444', backgroundColor: grad, fill: true, tension: 0.4, pointRadius: 3, borderWidth: 2, pointBorderColor: '#fff', pointBorderWidth: 2 }] },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, grid: { color: gridColor }, ticks: { color: textColor } }, x: { grid: { display: false }, ticks: { color: textColor, maxTicksLimit: 7 } } } }
    });
});
</script>

<?php $content = ob_get_clean(); require __DIR__ . '/../partials/layout.php'; ?>
