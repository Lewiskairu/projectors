<?php
ob_start();
$base = defined('BASE_URL') ? BASE_URL : '';
?>

<div class="mb-8 flex justify-between items-end">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white mb-1">Projector Explorer</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400">Manage and monitor all projectors across the network.</p>
    </div>
    <div class="flex gap-3">
        <?php if(in_array($user['role'] ?? '', ['Admin', 'Technician'])): ?>
        <a href="<?= $base ?>/projectors/add" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-medium shadow-lg shadow-blue-500/30 transition-all flex items-center">
            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            Add Device
        </a>
        <?php endif; ?>
    </div>
</div>

<div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 overflow-hidden">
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

    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="text-xs text-slate-500 dark:text-slate-400 uppercase bg-slate-50 dark:bg-slate-800 border-b border-slate-200 dark:border-slate-700">
                <tr>
                    <th class="px-6 py-4 font-semibold tracking-wider">Device / Room</th>
                    <th class="px-6 py-4 font-semibold tracking-wider">IP Address</th>
                    <th class="px-6 py-4 font-semibold tracking-wider">Status</th>
                    <th class="px-6 py-4 font-semibold tracking-wider w-48">Lamp Life</th>
                    <th class="px-6 py-4 font-semibold tracking-wider text-right">Actions</th>
                </tr>
            </thead>
            <tbody id="projectors-table-body" class="divide-y divide-slate-200 dark:divide-slate-700">
                <tr><td colspan="5" class="px-6 py-8 text-center text-slate-500">Loading device data...</td></tr>
            </tbody>
        </table>
    </div>
</div>

<script>
const BASE       = '<?= $base ?>';
const role       = '<?= htmlspecialchars($user['role'] ?? 'Viewer', ENT_QUOTES) ?>';
const canControl = role === 'Admin' || role === 'Technician';

// FIX: Expose the CSRF token as a JS variable so every POST fetch can include it.
const CSRF_TOKEN = '<?= htmlspecialchars($csrf_token ?? '', ENT_QUOTES, 'UTF-8') ?>';

// Helper: build FormData with CSRF token pre-filled
function csrfForm(extra = {}) {
    const fd = new FormData();
    fd.append('csrf_token', CSRF_TOKEN);
    for (const [k, v] of Object.entries(extra)) fd.append(k, v);
    return fd;
}

function fetchStatus() {
    fetch(`${BASE}/api/projectors/status`)
        .then(r => r.json())
        .then(parsed => {
            if (parsed.status === 'success') renderTable(parsed.data);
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
        const last = p.last_scanned_at ? new Date(String(p.last_scanned_at).replace(/-/g, '/')) : null;
        const stale = !last || (Date.now() - last.getTime()) > (10 * 60 * 1000); // 10 minutes

        let statusColor = 'bg-slate-100 text-slate-700 dark:bg-slate-700 dark:text-slate-300';
        let statusDot   = 'bg-slate-400';
        if (stale) { statusColor = 'bg-slate-50 text-slate-500 border-slate-200 dark:bg-slate-800 dark:text-slate-400 border'; statusDot = 'bg-slate-400'; }
        else if (p.power_status === 'on')      { statusColor = 'bg-green-50 text-green-700 border-green-200 dark:bg-green-900/30 dark:text-green-400 border'; statusDot = 'bg-green-500'; }
        else if (p.power_status === 'warming' || p.power_status === 'cooling') { statusColor = 'bg-yellow-50 text-yellow-700 border-yellow-200 dark:bg-yellow-900/30 dark:text-yellow-400 border animate-pulse'; statusDot = 'bg-yellow-500'; }
        else if (p.power_status === 'error') { statusColor = 'bg-red-50 text-red-700 border-red-200 dark:bg-red-900/30 dark:text-red-400 border'; statusDot = 'bg-red-500'; }

        const max     = parseInt(p.lamp_life_max) || 2000;
        const current = parseInt(p.lamp_hours) || 0;
        const pct     = Math.min(100, Math.floor((current / max) * 100));
        let barColor  = 'bg-blue-500';
        if (pct > 90) barColor = 'bg-red-500';
        else if (pct > 75) barColor = 'bg-yellow-500';

        let controlsArea = '';
        if (canControl) {
            const ps         = p.power_status;
            const canTurnOff = ps === 'on' || ps === 'warming';
            const showInputs = ps === 'on' || ps === 'warming';

            controlsArea = `
                <div class="flex items-center space-x-2">
                    <button onclick="pollProjector(${p.id}, this)"
                            class="px-3 py-1.5 rounded text-[11px] font-semibold transition-colors uppercase tracking-wider bg-slate-50 text-slate-700 border border-slate-200 hover:bg-slate-100 dark:bg-slate-800 dark:text-slate-200 dark:border-slate-700 dark:hover:bg-slate-700"
                            title="Poll projector now">
                        <svg class="w-3.5 h-3.5 inline-block mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                        </svg>
                        POLL
                    </button>
                    ${canTurnOff ? `
                    <button onclick="sendPJLink(${p.id}, 'power-off')"
                            class="px-3 py-1.5 rounded text-[11px] font-semibold transition-colors uppercase tracking-wider bg-red-50 text-red-600 border border-red-200 hover:bg-red-100 dark:bg-red-900/40 dark:text-red-400 dark:border-red-800">
                        <svg class="w-3.5 h-3.5 inline-block mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5.636 5.636a9 9 0 1012.728 0M12 3v9"/></svg>
                        OFF${ps === 'warming' ? ' (warming)' : ''}
                    </button>` : `
                    <button onclick="sendPJLink(${p.id}, 'power-on')"
                            class="px-3 py-1.5 rounded text-[11px] font-semibold transition-colors uppercase tracking-wider bg-green-50 text-green-700 border border-green-200 hover:bg-green-100 dark:bg-green-900/40 dark:text-green-400 dark:border-green-800">
                        <svg class="w-3.5 h-3.5 inline-block mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5.636 5.636a9 9 0 1012.728 0M12 3v9"/></svg>
                        ON${ps === 'cooling' ? ' (cooling)' : ''}
                    </button>`}

                    ${showInputs ? `
                    <div class="flex bg-slate-100 dark:bg-slate-700 rounded border border-slate-200 dark:border-slate-600 p-0.5 space-x-0.5">
                        <button onclick="sendPJLink(${p.id}, 'switch-input', '31')" class="px-2 py-1 text-[10px] font-bold rounded ${p.current_input === '31' ? 'bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-400' : 'text-slate-600 dark:text-slate-300 hover:bg-white dark:hover:bg-slate-600'}" title="HDMI 1">HD1</button>
                        <button onclick="sendPJLink(${p.id}, 'switch-input', '32')" class="px-2 py-1 text-[10px] font-bold rounded ${p.current_input === '32' ? 'bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-400' : 'text-slate-600 dark:text-slate-300 hover:bg-white dark:hover:bg-slate-600'}" title="HDMI 2">HD2</button>
                        <button onclick="sendPJLink(${p.id}, 'switch-input', '11')" class="px-2 py-1 text-[10px] font-bold rounded ${p.current_input === '11' ? 'bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-400' : 'text-slate-600 dark:text-slate-300 hover:bg-white dark:hover:bg-slate-600'}" title="VGA">VGA</button>
                    </div>
                    <button onclick="sendPJLink(${p.id}, 'raw', '${(p.av_mute_code && p.av_mute_code !== '30') ? '%1AVMT 30' : '%1AVMT 31'}')"
                            class="px-3 py-1.5 rounded text-[11px] font-semibold transition-colors uppercase tracking-wider ${p.av_mute == 1 ? 'bg-blue-600 text-white hover:bg-blue-700' : 'bg-slate-800 text-white hover:bg-slate-900 dark:bg-slate-700 dark:hover:bg-slate-600'}">
                        ${p.av_mute == 1 ? 'UNMUTE' : 'MUTE'}
                    </button>` : ''}

                    <a href="${BASE}/projectors/${p.id}/detail" class="text-slate-400 hover:text-blue-500 p-1.5 ml-2 border border-slate-200 dark:border-slate-700 rounded bg-white dark:bg-slate-800" title="Full Controls">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                    </a>
                    <a href="${BASE}/projectors/${p.id}/edit" class="text-slate-400 hover:text-blue-500 p-1.5 border border-slate-200 dark:border-slate-700 rounded bg-white dark:bg-slate-800" title="Edit">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                    </a>
                </div>`;
        } else {
            controlsArea = `
                <div class="flex items-center gap-2">
                    <button onclick="pollProjector(${p.id}, this)"
                            class="px-3 py-1.5 rounded text-[11px] font-semibold transition-colors uppercase tracking-wider bg-slate-50 text-slate-700 border border-slate-200 hover:bg-slate-100 dark:bg-slate-800 dark:text-slate-200 dark:border-slate-700 dark:hover:bg-slate-700"
                            title="Poll projector now">
                        <svg class="w-3.5 h-3.5 inline-block mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                        </svg>
                        POLL
                    </button>
                    <span class="text-xs text-slate-400 italic">View only</span>
                </div>`;
        }

        const alertBadge = p.active_alerts > 0
            ? `<span class="ml-2 inline-flex items-center justify-center w-5 h-5 text-xs font-bold text-white bg-red-500 rounded-full">${p.active_alerts}</span>`
            : '';

        const tr = document.createElement('tr');
        tr.className = 'hover:bg-slate-50 dark:hover:bg-slate-800/50 transition-colors group';
        tr.innerHTML = `
            <td class="px-6 py-4">
                <div class="font-medium text-slate-900 dark:text-white flex items-center">${p.name}${alertBadge}</div>
                <div class="text-slate-500 dark:text-slate-400 text-xs mt-0.5">${p.room}</div>
            </td>
            <td class="px-6 py-4 font-mono text-xs text-slate-600 dark:text-slate-400">${p.ip_address}</td>
            <td class="px-6 py-4">
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium ${statusColor}">
                    <span class="w-1.5 h-1.5 rounded-full ${statusDot} mr-1.5"></span>
                    ${stale ? 'Stale' : (p.power_status.charAt(0).toUpperCase() + p.power_status.slice(1))}
                </span>
                ${p.error_state && p.error_state !== '000000' && p.error_state !== 'OK' ? `<div class="text-[10px] text-red-500 mt-1 uppercase max-w-[120px] truncate" title="${p.error_state}">ERR: ${p.error_state}</div>` : ''}
            </td>
            <td class="px-6 py-4">
                <div class="flex items-center justify-between text-xs mb-1">
                    <span class="font-medium text-slate-700 dark:text-slate-300">${current} hrs</span>
                    <span class="text-slate-500">${pct}%</span>
                </div>
                <div class="w-full bg-slate-200 dark:bg-slate-700 rounded-full h-1.5 hidden group-hover:block">
                    <div class="${barColor} h-1.5 rounded-full" style="width:${pct}%"></div>
                </div>
            </td>
            <td class="px-6 py-4 flex justify-end">${controlsArea}</td>`;
        tbody.appendChild(tr);
    });
}

async function sendPJLink(id, action, inputValue = null) {
    const isPower = action === 'power-on' || action === 'power-off';

    if (isPower) {
        const verb = action === 'power-off' ? 'OFF' : 'ON';
        if (!(await uiConfirm(`Turn projector ${verb}?`, "Power Control", false, action === 'power-off' ? 'red' : 'blue'))) return;
    }

    const url = `${BASE}/projectors/${id}/${action}`;

    // FIX: Always include csrf_token in the POST body using csrfForm()
    const extra = {};
    if (inputValue) {
        if (action === 'raw') extra._raw = inputValue;
        else extra.input = inputValue;
    }

    try {
        const res  = await fetch(url, { method: 'POST', body: csrfForm(extra) });
        const data = await res.json();
        if (!res.ok) throw new Error(data.error || 'Server error');

        fetchStatus();

        if (isPower) {
            setTimeout(() => {
                fetch(`${BASE}/projectors/${id}/poll`, { method: 'POST', body: csrfForm() })
                    .then(() => fetchStatus())
                    .catch(() => {});
            }, 5000);
        }

        // For input/mute/raw actions, do a short follow-up poll so UI highlights update
        if (action === 'switch-input' || action === 'raw') {
            setTimeout(() => {
                fetch(`${BASE}/projectors/${id}/poll`, { method: 'POST', body: csrfForm() })
                    .then(() => fetchStatus())
                    .catch(() => {});
            }, 1500);
        }
    } catch (err) {
        console.error(err);
        alert('Command failed: ' + err.message);
    }
}

function showToast(message, ok = true) {
    const bg = ok ? 'bg-green-600' : 'bg-red-600';
    const el = document.createElement('div');
    el.className = `fixed bottom-6 right-6 z-[100] px-4 py-3 rounded-xl shadow-xl text-white text-sm font-medium ${bg}`;
    el.textContent = message;
    document.body.appendChild(el);
    setTimeout(() => {
        el.style.opacity = '0';
        setTimeout(() => el.remove(), 250);
    }, 2500);
}

async function pollProjector(id, btn = null) {
    const original = btn ? btn.innerHTML : '';
    if (btn) {
        btn.disabled = true;
        btn.classList.add('opacity-60', 'cursor-not-allowed');
        btn.innerHTML = `
            <svg class="w-3.5 h-3.5 inline-block mr-1 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
            </svg>
            POLLING…
        `;
    }

    try {
        const res = await fetch(`${BASE}/projectors/${id}/poll`, { method: 'POST', body: csrfForm() });
        const data = await res.json().catch(() => ({}));
        if (!res.ok) throw new Error(data.error || 'Poll failed');
        showToast('Status updated', true);
    } catch (e) {
        showToast(e.message || 'Poll failed', false);
    } finally {
        if (btn) {
            btn.disabled = false;
            btn.classList.remove('opacity-60', 'cursor-not-allowed');
            btn.innerHTML = original;
        }
        fetchStatus();
    }
}

fetchStatus();
setInterval(fetchStatus, 30000);
</script>

<?php
$content = ob_get_clean();
require __DIR__ . '/../partials/layout.php';
?>