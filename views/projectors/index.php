<?php
ob_start();
?>

<div class="mb-8 flex justify-between items-end">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white mb-1">Projector Explorer</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400">Manage and monitor all projectors across the network.</p>
    </div>
    
    <div class="flex gap-3">
        <?php if(in_array($user['role'] ?? '', ['Admin', 'Technician'])): ?>
        <a href="<?= defined('BASE_URL') ? BASE_URL : '' ?>/projectors/add" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-medium shadow-lg shadow-blue-500/30 transition-all flex items-center">
            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            Add Device
        </a>
        <?php endif; ?>
    </div>
</div>

<div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 overflow-hidden">
    <!-- Toolbar -->
    <div class="p-4 border-b border-slate-200 dark:border-slate-700 flex flex-wrap gap-4 items-center justify-between bg-slate-50 dark:bg-slate-800/50">
        <div class="flex items-center space-x-2">
            <div class="text-sm font-medium text-slate-700 dark:text-slate-300">Live Status:</div>
            <div class="flex items-center text-xs space-x-4">
                <span class="flex items-center"><span class="w-2 h-2 rounded-full bg-green-500 mr-2 animate-pulse"></span> Online</span>
                <span class="flex items-center"><span class="w-2 h-2 rounded-full bg-slate-400 mr-2"></span> Offline</span>
                <span class="flex items-center"><span class="w-2 h-2 rounded-full bg-yellow-500 mr-2"></span> Warming/Cooling</span>
                <span class="flex items-center"><span class="w-2 h-2 rounded-full bg-red-500 mr-2"></span> Error</span>
            </div>
        </div>
        
        <div class="text-sm text-slate-500 dark:text-slate-400 flex items-center">
            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
            Auto-refreshing every 30s
        </div>
    </div>

    <!-- Live Data Table -->
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="text-xs text-slate-500 dark:text-slate-400 uppercase bg-slate-50 dark:bg-slate-800 border-b border-slate-200 dark:border-slate-700">
                <tr>
                    <th scope="col" class="px-6 py-4 font-semibold tracking-wider">Device / Room</th>
                    <th scope="col" class="px-6 py-4 font-semibold tracking-wider">IP Address</th>
                    <th scope="col" class="px-6 py-4 font-semibold tracking-wider">Status</th>
                    <th scope="col" class="px-6 py-4 font-semibold tracking-wider w-48">Lamp Life</th>
                    <th scope="col" class="px-6 py-4 font-semibold tracking-wider text-right">Actions</th>
                </tr>
            </thead>
            <tbody id="projectors-table-body" class="divide-y divide-slate-200 dark:divide-slate-700">
                <!-- Data populated by JS -->
                <tr><td colspan="5" class="px-6 py-8 text-center text-slate-500">Loading device data...</td></tr>
            </tbody>
        </table>
    </div>
</div>

<script>
    // Live update logic using the ApiController endpoints we built
    const API_STATUS_URL = '<?= defined('BASE_URL') ? BASE_URL : '' ?>/api/projectors/status';
    const API_POWER_URL = '<?= defined('BASE_URL') ? BASE_URL : '' ?>/api/projectors/';

    const role = '<?= $user['role'] ?? 'Viewer' ?>';
    const canControl = role === 'Admin' || role === 'Technician';

    function fetchStatus() {
        fetch(API_STATUS_URL)
            .then(res => res.json())
            .then(parsed => {
                if (parsed.status === 'success') {
                    renderTable(parsed.data);
                } else {
                    console.error('Failed to fetch status:', parsed.message);
                }
            })
            .catch(err => console.error('Fetch error:', err));
    }

    function renderTable(projectors) {
        const tbody = document.getElementById('projectors-table-body');
        tbody.innerHTML = '';

        if (!projectors || projectors.length === 0) {
            tbody.innerHTML = `<tr><td colspan="5" class="px-6 py-8 text-center text-slate-500">No projectors configured.</td></tr>`;
            return;
        }

        projectors.forEach(p => {
            // Determine Status UI
            let statusColor = 'bg-slate-100 text-slate-700 dark:bg-slate-700 dark:text-slate-300';
            let statusDot = 'bg-slate-400';
            
            if (p.power_status === 'on') {
                statusColor = 'bg-green-50 text-green-700 border-green-200 dark:bg-green-900/30 dark:text-green-400 border';
                statusDot = 'bg-green-500';
            } else if (p.power_status === 'warming' || p.power_status === 'cooling') {
                statusColor = 'bg-yellow-50 text-yellow-700 border-yellow-200 dark:bg-yellow-900/30 dark:text-yellow-400 border animate-pulse';
                statusDot = 'bg-yellow-500';
            } else if (p.power_status === 'error') {
                statusColor = 'bg-red-50 text-red-700 border-red-200 dark:bg-red-900/30 dark:text-red-400 border';
                statusDot = 'bg-red-500';
            }

            // Lamp UI calculation
            const max = parseInt(p.lamp_life_max) || 2000;
            const current = parseInt(p.lamp_hours) || 0;
            const pct = Math.min(100, Math.floor((current / max) * 100));
            
            let barColor = 'bg-blue-500';
            if (pct > 90) barColor = 'bg-red-500';
            else if (pct > 75) barColor = 'bg-yellow-500';

            // Build Controls based on role
            let controlsArea = '';
            if (canControl) {
                // canTurnOff  = projector is on OR warming up (user may want to cancel)
                // canTurnOn   = projector is off OR cooling (user may want to restart)
                const ps         = p.power_status;
                const canTurnOff = ps === 'on' || ps === 'warming';
                const canTurnOn  = ps === 'offline' || ps === 'cooling' || ps === 'error';
                const showInputs = ps === 'on' || ps === 'warming'; // show input switcher when projector has power

                controlsArea = `
                    <div class="flex items-center space-x-2">
                        <!-- Power Controls -->
                        ${canTurnOff ? `
                        <button onclick="sendPJLink(${p.id}, 'power-off')"
                                class="px-3 py-1.5 rounded text-[11px] font-semibold transition-colors uppercase tracking-wider bg-red-50 text-red-600 border border-red-200 hover:bg-red-100 dark:bg-red-900/40 dark:text-red-400 dark:border-red-800"
                                title="Turn Off">
                            <svg class="w-3.5 h-3.5 inline-block mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5.636 5.636a9 9 0 1012.728 0M12 3v9"/></svg>
                            OFF ${ps === 'warming' ? '(warming)' : ''}
                        </button>` : `
                        <button onclick="sendPJLink(${p.id}, 'power-on')"
                                class="px-3 py-1.5 rounded text-[11px] font-semibold transition-colors uppercase tracking-wider bg-green-50 text-green-700 border border-green-200 hover:bg-green-100 dark:bg-green-900/40 dark:text-green-400 dark:border-green-800"
                                title="Turn On">
                            <svg class="w-3.5 h-3.5 inline-block mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5.636 5.636a9 9 0 1012.728 0M12 3v9"/></svg>
                            ON ${ps === 'cooling' ? '(cooling)' : ''}
                        </button>`}
                        
                        <!-- Input Selectors (shown when projector has power) -->
                        ${showInputs ? `
                        <div class="flex bg-slate-100 dark:bg-slate-700 rounded border border-slate-200 dark:border-slate-600 p-0.5 space-x-0.5">
                            <button onclick="sendPJLink(${p.id}, 'switch-input', '31')" class="px-2 py-1 text-[10px] font-bold rounded ${p.current_input === '31' ? 'bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-400' : 'text-slate-600 dark:text-slate-300 hover:bg-white dark:hover:bg-slate-600'}" title="Switch to HDMI 1">HD1</button>
                            <button onclick="sendPJLink(${p.id}, 'switch-input', '32')" class="px-2 py-1 text-[10px] font-bold rounded ${p.current_input === '32' ? 'bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-400' : 'text-slate-600 dark:text-slate-300 hover:bg-white dark:hover:bg-slate-600'}" title="Switch to HDMI 2">HD2</button>
                            <button onclick="sendPJLink(${p.id}, 'switch-input', '11')" class="px-2 py-1 text-[10px] font-bold rounded ${p.current_input === '11' ? 'bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-400' : 'text-slate-600 dark:text-slate-300 hover:bg-white dark:hover:bg-slate-600'}" title="Switch to VGA">VGA</button>
                        </div>
                        <button onclick="sendPJLink(${p.id}, 'raw', '${p.av_mute == 1 ? '%1AVMT 30' : '%1AVMT 31'}')"
                                class="px-3 py-1.5 rounded text-[11px] font-semibold transition-colors uppercase tracking-wider ml-2 ${p.av_mute == 1 ? 'bg-blue-600 text-white hover:bg-blue-700' : 'bg-slate-800 text-white hover:bg-slate-900 dark:bg-slate-700 dark:hover:bg-slate-600'}"
                                title="${p.av_mute == 1 ? 'Unmute A/V' : 'Mute A/V'}">
                            ${p.av_mute == 1 ? 'UNMUTE' : 'MUTE'}
                        </button>
                        ` : ''}

                        <a href="<?= defined('BASE_URL') ? BASE_URL : '' ?>/projectors/${p.id}/detail" class="text-slate-400 hover:text-blue-500 p-1.5 ml-2 border border-slate-200 dark:border-slate-700 rounded bg-white dark:bg-slate-800" title="Full Controls">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                        </a>
                        
                        <a href="<?= defined('BASE_URL') ? BASE_URL : '' ?>/projectors/${p.id}/edit" class="text-slate-400 hover:text-blue-500 p-1.5 ml-1 border border-slate-200 dark:border-slate-700 rounded bg-white dark:bg-slate-800" title="Edit Settings">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                        </a>
                    </div>
                `;
            } else {
                 controlsArea = `<span class="text-xs text-slate-400 italic">View only</span>`;
            }

            // Alert indicator badge
            const alertBadge = p.active_alerts > 0 ? `<span class="ml-2 inline-flex items-center justify-center w-5 h-5 text-xs font-bold text-white bg-red-500 rounded-full">${p.active_alerts}</span>` : '';

            // Construct Row
            const tr = document.createElement('tr');
            tr.className = 'hover:bg-slate-50 dark:hover:bg-slate-800/50 transition-colors group';
            tr.innerHTML = `
                <td class="px-6 py-4">
                    <div class="font-medium text-slate-900 dark:text-white flex items-center">
                        ${p.name} ${alertBadge}
                    </div>
                    <div class="text-slate-500 dark:text-slate-400 text-xs mt-0.5">${p.room}</div>
                </td>
                <td class="px-6 py-4 font-mono text-xs text-slate-600 dark:text-slate-400">
                    ${p.ip_address}
                </td>
                <td class="px-6 py-4">
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium ${statusColor}">
                        <span class="w-1.5 h-1.5 rounded-full ${statusDot} mr-1.5"></span>
                        ${p.power_status.charAt(0).toUpperCase() + p.power_status.slice(1)}
                    </span>
                    ${p.error_state && p.error_state !== '000000' && p.error_state !== 'OK' ? `<div class="text-[10px] text-red-500 mt-1 uppercase max-w-[120px] truncate" title="${p.error_state}">ERR: ${p.error_state}</div>` : ''}
                </td>
                <td class="px-6 py-4">
                    <div class="flex items-center justify-between text-xs mb-1">
                        <span class="font-medium text-slate-700 dark:text-slate-300">${current} hrs</span>
                        <span class="text-slate-500">${pct}%</span>
                    </div>
                    <div class="w-full bg-slate-200 dark:bg-slate-700 rounded-full h-1.5 hidden group-hover:block transition-all">
                        <div class="${barColor} h-1.5 rounded-full" style="width: ${pct}%"></div>
                    </div>
                </td>
                <td class="px-6 py-4 flex justify-end">
                    ${controlsArea}
                </td>
            `;
            tbody.appendChild(tr);
        });
    }

    async function sendPJLink(id, action, inputValue = null) {
        const isPower = action === 'power-on' || action === 'power-off';
        const isInput = action === 'switch-input';

        // Confirm for power actions only
        if (isPower) {
            const verb = action === 'power-off' ? 'OFF' : 'ON';
            if (!(await uiConfirm(`Turn projector ${verb}?`, "Power Control", false, action === 'power-off' ? 'red' : 'blue'))) return;
        }

        const url = `<?= defined('BASE_URL') ? BASE_URL : '' ?>/projectors/${id}/${action}`;
        const formData = new FormData();
        if (inputValue) {
            if (action === 'raw') formData.append('_raw', inputValue);
            else formData.append('input', inputValue);
        }

        try {
            const res = await fetch(url, { method: 'POST', body: formData });
            const data = await res.json();
            if (!res.ok) throw new Error(data.error || 'Server error');
            
            fetchStatus(); // immediate optimistic refresh
            
            if (isPower) {
                // Auto-poll the real projector state after 5s to clear warming/cooling
                // and update the DB with actual status from the hardware
                const pollUrl = `<?= defined('BASE_URL') ? BASE_URL : '' ?>/projectors/${id}/poll`;
                setTimeout(() => {
                    fetch(pollUrl, { method: 'POST' })
                    .then(() => fetchStatus())  // refresh table once we have real data
                    .catch(() => {});            // silently ignore poll failures
                }, 5000);
            }
        } catch (err) {
            console.error(err);
            uiConfirm('Command failed:\n' + err.message, "Error", true, "red", "OK");
        }
    }

    // Initial load and polling
    fetchStatus();
    setInterval(fetchStatus, 30000); // 30 seconds

</script>

<?php
$content = ob_get_clean();
require __DIR__ . '/../partials/layout.php';
?>
