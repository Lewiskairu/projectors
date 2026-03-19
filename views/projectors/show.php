<?php
ob_start();
Auth::checkRole(['Admin', 'Technician', 'Viewer']);
$base = defined('BASE_URL') ? BASE_URL : '';
$ps = strtolower($projector['power_status'] ?? 'error');
$last = !empty($projector['last_scanned_at']) ? strtotime($projector['last_scanned_at']) : 0;
$isStale = !$last || (time() - $last) > (10 * 60);
$isOn = in_array($ps, ['on', 'warming', 'cooling']);
if ($isStale)              { $statusBadge = 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400'; $statusLabel = 'Stale'; $statusDot = 'bg-slate-400'; }
elseif ($ps === 'on')       { $statusBadge = 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400'; $statusLabel = 'Online'; $statusDot = 'bg-green-500'; }
elseif ($ps === 'warming')  { $statusBadge = 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-400'; $statusLabel = 'Warming Up'; $statusDot = 'bg-yellow-400 animate-pulse'; }
elseif ($ps === 'cooling')  { $statusBadge = 'bg-orange-100 text-orange-700 dark:bg-orange-900/30 dark:text-orange-400'; $statusLabel = 'Cooling Down'; $statusDot = 'bg-orange-400 animate-pulse'; }
elseif ($ps === 'offline')  { $statusBadge = 'bg-slate-100 text-slate-500 dark:bg-slate-700 dark:text-slate-400'; $statusLabel = 'Offline / Standby'; $statusDot = 'bg-slate-400'; }
else                        { $statusBadge = 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400'; $statusLabel = 'Error / Unknown'; $statusDot = 'bg-red-500'; }

$lampUsed = (int)($projector['lamp_hours'] ?? 0);
$lampMax  = (int)($projector['lamp_life_max'] ?? 2000);
$lampPct  = $lampMax > 0 ? min(100, round(($lampUsed / $lampMax) * 100)) : 0;
$errCode  = $projector['error_state'] ?? '000000';
$id       = $projector['id'];
?>

<div class="mb-6 flex items-center gap-3">
    <a href="<?= $base ?>/projectors/list" class="text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 transition-colors">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
    </a>
    <div>
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white"><?= htmlspecialchars($projector['name']) ?></h1>
        <p class="text-sm text-slate-500 dark:text-slate-400"><?= htmlspecialchars($projector['room'] ?? '—') ?> &bull; <?= htmlspecialchars($projector['ip_address'] ?? '—') ?></p>
    </div>
    <div class="ml-auto flex items-center gap-3">
        <span id="status-badge" class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium <?= $statusBadge ?>">
            <span class="w-2 h-2 rounded-full <?= $statusDot ?> mr-2"></span><?= $statusLabel ?>
        </span>
        <a href="<?= $base ?>/projectors/<?= $id ?>/edit" class="px-3 py-2 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 rounded-lg text-sm hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors">Edit</a>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

    <!-- LEFT: Controls -->
    <div class="lg:col-span-2 space-y-5">

        <!-- Power Control -->
        <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-5">
            <h2 class="text-sm font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-4">Power Control</h2>
            <div id="power-info-box" class="mb-4">
                <?php if ($ps === 'on'): ?>
                    <span class="text-green-600 dark:text-green-400 font-bold uppercase tracking-wider text-xl">Power is ON</span>
                    <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Ready for input</p>
                <?php elseif ($ps === 'offline'): ?>
                    <span class="text-slate-500 dark:text-slate-400 font-bold uppercase tracking-wider text-xl">OFFLINE</span>
                    <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Cannot reach device</p>
                <?php elseif ($ps === 'warming'): ?>
                    <span class="text-yellow-600 dark:text-yellow-400 font-bold uppercase tracking-wider text-xl animate-pulse">WARMING UP</span>
                    <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Igniting lamp...</p>
                <?php elseif ($ps === 'cooling'): ?>
                    <span class="text-yellow-600 dark:text-yellow-400 font-bold uppercase tracking-wider text-xl animate-pulse">COOLING DOWN</span>
                    <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Fans are running...</p>
                <?php else: ?>
                    <span class="text-slate-600 dark:text-slate-300 font-bold uppercase tracking-wider text-xl">STANDBY</span>
                    <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Ready to power on</p>
                <?php endif; ?>
            </div>
            <?php
            $canTurnOff = $ps === 'on' || $ps === 'warming';
            $canTurnOn  = $ps === 'offline' || $ps === 'cooling' || $ps === 'error';
            ?>
            <div class="flex flex-wrap gap-3">
                <button id="btn-pwr-on" onclick="pjlink('power-on', this)"
                    class="flex items-center gap-2 px-5 py-3 rounded-lg font-semibold text-sm transition-all <?= $canTurnOn ? 'bg-green-600 hover:bg-green-700 text-white shadow-lg shadow-green-500/30' : 'bg-slate-100 text-slate-400 dark:bg-slate-700 dark:text-slate-500 cursor-not-allowed' ?>"
                    <?= !$canTurnOn ? 'disabled title="Already on"' : '' ?>>
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5.636 5.636a9 9 0 1012.728 0M12 3v9"/></svg>
                    Power On <?= $ps === 'cooling' ? '(Cooling)' : '' ?>
                </button>
                <button id="btn-pwr-off" onclick="pjlink('power-off', this)"
                    class="flex items-center gap-2 px-5 py-3 rounded-lg font-semibold text-sm transition-all <?= $canTurnOff ? 'bg-red-50 border border-red-300 text-red-700 hover:bg-red-100 dark:bg-red-900/20 dark:border-red-700 dark:text-red-400' : 'bg-slate-100 text-slate-400 dark:bg-slate-700 dark:text-slate-500 cursor-not-allowed' ?>"
                    <?= !$canTurnOff ? 'disabled title="Already off"' : '' ?>>
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5.636 5.636a9 9 0 1012.728 0M12 3v9"/></svg>
                    Power Off <?= $ps === 'warming' ? '(Warming)' : '' ?>
                </button>
            </div>
        </div>

        <!-- Input Source -->
        <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-5">
            <h2 class="text-sm font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-4">Input Source</h2>
            <div id="input-grid" class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <?php $inputs = ['31' => 'HDMI 1', '32' => 'HDMI 2', '33' => 'HDMI 3', '11' => 'VGA / RGB', '21' => 'Composite', '41' => 'Network']; ?>
                <?php foreach ($inputs as $code => $label): ?>
                <?php $isActive = ($projector['current_input'] ?? '') === (string)$code; ?>
                <button
                    data-input-code="<?= htmlspecialchars($code, ENT_QUOTES, 'UTF-8') ?>"
                    onclick="pjlinkInput('<?= $code ?>', this)"
                    class="input-btn flex flex-col items-center py-3 px-2 <?= $isActive ? 'bg-blue-50 border-blue-400 dark:bg-blue-900/40 dark:border-blue-500' : 'bg-slate-50 dark:bg-slate-700 border-slate-200 dark:border-slate-600 hover:border-blue-400 hover:bg-blue-50 dark:hover:bg-blue-900/20 dark:hover:border-blue-500' ?> border rounded-lg transition-colors group <?= !$isOn ? 'opacity-50 cursor-not-allowed' : '' ?>"
                    <?= !$isOn ? 'disabled' : '' ?>>
                    <svg class="input-icon w-5 h-5 <?= $isActive ? 'text-blue-600 dark:text-blue-400' : 'text-slate-400 group-hover:text-blue-500' ?> mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3H5a2 2 0 00-2 2v4m6-6h10a2 2 0 012 2v4M9 3v18m0 0h10a2 2 0 002-2V9M9 21H5a2 2 0 01-2-2V9m0 0h18"/></svg>
                    <span class="input-label text-xs font-medium <?= $isActive ? 'text-blue-700 dark:text-blue-300' : 'text-slate-600 dark:text-slate-300 group-hover:text-blue-600 dark:group-hover:text-blue-400' ?>"><?= $label ?></span>
                    <span class="input-code text-[10px] <?= $isActive ? 'text-blue-500 dark:text-blue-400 font-bold' : 'text-slate-400 mt-0.5' ?>"><?= $code ?></span>
                </button>
                <?php endforeach; ?>
            </div>
            <?php if (!$isOn): ?><p class="text-xs text-slate-400 mt-3 text-center">Power on the projector to switch inputs.</p><?php endif; ?>
        </div>

        <!-- A/V Controls -->
        <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-5">
            <h2 class="text-sm font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-4">A/V Controls</h2>
            <div class="flex flex-wrap gap-3">
                <button id="avToggleBtn" onclick="toggleAVMute(this)"
                    class="flex items-center gap-2 px-4 py-2.5 <?= !empty($projector['av_mute']) ? 'bg-blue-600 hover:bg-blue-700 text-white' : 'bg-slate-800 hover:bg-slate-900 dark:bg-slate-700 dark:hover:bg-slate-600 text-white' ?> rounded-lg text-sm font-medium transition-colors <?= !$isOn ? 'opacity-50 cursor-not-allowed' : '' ?>"
                    <?= !$isOn ? 'disabled' : '' ?>>
                    <svg id="avToggleIcon" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <?php if (!empty($projector['av_mute'])): ?>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                        <?php else: ?>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                        <?php endif; ?>
                    </svg>
                    <span id="avToggleText"><?= !empty($projector['av_mute']) ? 'Unmute A/V' : 'Mute A/V' ?></span>
                </button>
                <button id="videoMuteBtn" onclick="toggleVideoMute(this)"
                    class="px-4 py-2.5 border border-slate-200 dark:border-slate-600 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 rounded-lg text-sm font-medium transition-colors <?= !$isOn ? 'opacity-50 cursor-not-allowed' : '' ?>"
                    <?= !$isOn ? 'disabled' : '' ?>><span id="videoMuteText">Video Mute Only</span></button>
                <button id="audioMuteBtn" onclick="toggleAudioMute(this)"
                    class="px-4 py-2.5 border border-slate-200 dark:border-slate-600 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 rounded-lg text-sm font-medium transition-colors <?= !$isOn ? 'opacity-50 cursor-not-allowed' : '' ?>"
                    <?= !$isOn ? 'disabled' : '' ?>><span id="audioMuteText">Audio Mute Only</span></button>
            </div>
        </div>

        <!-- Telemetry History Graph -->
        <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-5">
            <h2 class="text-sm font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-4">Telemetry History</h2>
            <div class="text-xs text-slate-500 dark:text-slate-400 mb-4 leading-relaxed">
                <span class="font-semibold text-slate-700 dark:text-slate-300">What this shows:</span>
                a recent timeline of this projector’s recorded status checks.
                Each point is one poll event saved by the system (manual poll, list-page poll, or scheduled sync).
                <div class="mt-2 grid grid-cols-1 sm:grid-cols-2 gap-2 text-[11px]">
                    <div class="bg-slate-50 dark:bg-slate-900/40 border border-slate-200 dark:border-slate-700 rounded-lg px-3 py-2">
                        <div class="font-semibold text-slate-700 dark:text-slate-300 mb-1">Lamp hours line</div>
                        <div>Lamp hours usually increase slowly over time. Big jumps can happen if the device was used while polling was offline.</div>
                    </div>
                    <div class="bg-slate-50 dark:bg-slate-900/40 border border-slate-200 dark:border-slate-700 rounded-lg px-3 py-2">
                        <div class="font-semibold text-slate-700 dark:text-slate-300 mb-1">Power status in tooltip</div>
                        <div>Hover a point to see whether the projector was On/Off/Warming/Cooling at that moment.</div>
                    </div>
                </div>
            </div>
            <?php if (empty($history)): ?>
                <div class="py-8 text-center text-slate-400 dark:text-slate-500 text-sm">No telemetry history recorded yet.</div>
            <?php else: ?>
                <div class="relative h-64 w-full"><canvas id="telemetryChart"></canvas></div>
            <?php endif; ?>
        </div>
    </div>

    <!-- RIGHT: Diagnostics -->
    <div class="space-y-5">

        <!-- Lamp Life -->
        <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-5">
            <h2 class="text-sm font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-4">Lamp Status</h2>
            <div class="text-4xl font-bold text-slate-900 dark:text-white mb-1"><?= $lampUsed ?>h</div>
            <p class="text-xs text-slate-500 mb-3">of <?= $lampMax ?>h max (<?= $lampPct ?>% used)</p>
            <div class="w-full bg-slate-200 dark:bg-slate-700 rounded-full h-2.5">
                <div class="h-2.5 rounded-full transition-all <?= $lampPct >= 90 ? 'bg-red-500' : ($lampPct >= 75 ? 'bg-yellow-500' : 'bg-blue-500') ?>" style="width: <?= $lampPct ?>%"></div>
            </div>
            <?php if ($lampPct >= 90): ?>
                <p class="text-xs text-red-600 dark:text-red-400 mt-2 font-medium">⚠ Lamp replacement due soon!</p>
            <?php endif; ?>
        </div>

        <!-- Hardware Errors -->
        <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-5">
            <h2 class="text-sm font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-4">Hardware Errors</h2>
            <?php
            $errLabels = ['Fan', 'Lamp', 'Temp', 'Cover', 'Filter', 'Other'];
            $errDigits = str_pad($errCode === 'OK' ? '000000' : ($errCode ?? '000000'), 6, '0');
            $anyErr = false;
            foreach (str_split($errDigits) as $i => $d):
                if ($d === '0') continue;
                $anyErr = true;
            ?>
            <div class="flex items-center justify-between py-1.5 border-b border-slate-100 dark:border-slate-700">
                <span class="text-sm text-slate-600 dark:text-slate-300"><?= $errLabels[$i] ?? "Error $i" ?></span>
                <span class="text-xs font-semibold px-2 py-0.5 rounded <?= $d === '2' ? 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400' : 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-400' ?>">
                    <?= $d === '2' ? 'ERROR' : 'WARN' ?>
                </span>
            </div>
            <?php endforeach; ?>
            <?php if (!$anyErr): ?>
            <div class="flex items-center text-sm text-green-600 dark:text-green-400 font-medium">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                No hardware errors
            </div>
            <?php endif; ?>
        </div>

        <!-- Device Info -->
        <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-5">
            <h2 class="text-sm font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-4">Device Info</h2>
            <?php $fields = ['System Model' => 'model', 'MAC Address' => 'mac_address', 'IP Address' => 'ip_address', 'Room' => 'room']; ?>
            <?php foreach ($fields as $label => $field): ?>
            <div class="flex justify-between py-1.5 text-sm border-b border-slate-100 dark:border-slate-700">
                <span class="text-slate-500 dark:text-slate-400"><?= $label ?></span>
                <span class="font-medium text-slate-800 dark:text-slate-200 font-mono text-xs"><?= htmlspecialchars($projector[$field] ?? '—') ?></span>
            </div>
            <?php endforeach; ?>
            <div class="mt-4 pt-2">
                <button onclick="fetchHardwareInfo(this)" class="w-full py-2 bg-slate-100 dark:bg-slate-700 hover:bg-slate-200 dark:hover:bg-slate-600 text-slate-700 dark:text-slate-300 rounded-lg text-xs font-semibold uppercase tracking-wide transition-colors flex items-center justify-center">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    Query Hardware Info
                </button>
                <div id="hw-info-result" class="mt-3 text-[11px] text-slate-500 font-mono hidden space-y-1 bg-slate-50 dark:bg-slate-900/50 p-2 rounded border border-slate-100 dark:border-slate-700"></div>
            </div>
        </div>

        <!-- Live Poll -->
        <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-5">
            <h2 class="text-sm font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-3">Live Poll</h2>
            <p class="text-xs text-slate-500 mb-3">Instantly query this projector via PJLink to get the freshest status.</p>
            <button onclick="pollNow(this)" class="w-full py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium transition-colors">
                Poll Projector Now
            </button>
            <div id="poll-result" class="mt-3 text-xs text-slate-600 dark:text-slate-300 hidden"></div>
        </div>
    </div>
</div>

<!-- Toast -->
<div id="toast" class="fixed bottom-6 right-6 z-50 hidden max-w-xs w-full">
    <div id="toast-inner" class="rounded-xl shadow-xl px-4 py-3 text-sm font-medium text-white flex items-center gap-3">
        <svg id="toast-icon" class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"/>
        <span id="toast-msg"></span>
    </div>
</div>

<script>
// ── CSRF token ────────────────────────────────────────────────────────────────
// Every POST to the controller requires this token. Without it the server
// responds with plain text "Invalid or missing CSRF token" which breaks JSON.parse().
const BASE       = '<?= $base ?>';
const PROJ_ID    = <?= (int)$id ?>;
const CSRF_TOKEN = '<?= htmlspecialchars($csrf_token ?? '', ENT_QUOTES, 'UTF-8') ?>';

// Build a FormData that always includes the CSRF token.
// Pass any additional fields as an object: csrfForm({ input: '31' })
function csrfForm(extra = {}) {
    const fd = new FormData();
    fd.append('csrf_token', CSRF_TOKEN);
    for (const [k, v] of Object.entries(extra)) fd.append(k, v);
    return fd;
}

function showToast(msg, ok) {
    const t     = document.getElementById('toast');
    const inner = document.getElementById('toast-inner');
    const icon  = document.getElementById('toast-icon');
    document.getElementById('toast-msg').textContent = msg;
    inner.className = `rounded-xl shadow-xl px-4 py-3 text-sm font-medium text-white flex items-center gap-3 ${ok ? 'bg-green-600' : 'bg-red-600'}`;
    icon.innerHTML  = ok
        ? '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>'
        : '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>';
    t.classList.remove('hidden');
    setTimeout(() => {
        t.style.opacity = '0';
        setTimeout(() => { t.classList.add('hidden'); t.style.opacity = '1'; }, 300);
    }, 3500);
}

function setBtnLoading(btn, label = 'Working…') {
    if (!btn) return () => {};
    const prev = btn.innerHTML;
    const prevDisabled = btn.disabled;
    btn.disabled = true;
    btn.classList.add('opacity-70', 'cursor-not-allowed');
    btn.innerHTML = `
        <svg class="w-4 h-4 mr-2 animate-spin inline-block" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
        </svg>
        ${label}
    `;
    return () => {
        btn.innerHTML = prev;
        btn.disabled = prevDisabled;
        btn.classList.remove('opacity-70', 'cursor-not-allowed');
    };
}

// Background auto-poll on load
window.addEventListener('DOMContentLoaded', () => {
    fetch(`${BASE}/projectors/${PROJ_ID}/poll`, { method: 'POST', body: csrfForm() }).catch(() => {});
});

async function refreshDashboardData() {
    try {
        const res    = await fetch(`${BASE}/api/projectors/status`);
        const result = await res.json();
        if (result.status !== 'success') return;
        const p = result.data.find(x => x.id === PROJ_ID);
        if (!p) return;
        const ps = p.power_status;

        const sEl = document.getElementById('status-badge');
        if (sEl) {
            let sClass = 'bg-slate-500';
            if (ps === 'on')                          sClass = 'bg-green-500';
            if (ps === 'warming' || ps === 'cooling') sClass = 'bg-yellow-500 animate-pulse';
            if (ps === 'error')                       sClass = 'bg-red-500 animate-pulse';
            sEl.className = `px-3 py-1 rounded-full text-white text-xs font-bold tracking-wider ${sClass}`;
            sEl.innerHTML = `<span class="flex items-center gap-1.5"><span class="w-1.5 h-1.5 rounded-full bg-white opacity-80"></span>${ps.toUpperCase()}</span>`;
        }

        const pBox = document.getElementById('power-info-box');
        if (pBox) {
            const map = {
                on:      '<span class="text-green-600 dark:text-green-400 font-bold uppercase tracking-wider text-xl">Power is ON</span><p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Ready for input</p>',
                offline: '<span class="text-slate-500 dark:text-slate-400 font-bold uppercase tracking-wider text-xl">OFFLINE</span><p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Cannot reach device</p>',
                warming: '<span class="text-yellow-600 dark:text-yellow-400 font-bold uppercase tracking-wider text-xl animate-pulse">WARMING UP</span><p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Igniting lamp...</p>',
                cooling: '<span class="text-yellow-600 dark:text-yellow-400 font-bold uppercase tracking-wider text-xl animate-pulse">COOLING DOWN</span><p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Fans are running...</p>',
                error:   '<span class="text-red-600 dark:text-red-400 font-bold uppercase tracking-wider text-xl">ERROR</span><p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Check diagnostics</p>',
            };
            pBox.innerHTML = map[ps] ?? '<span class="text-slate-600 dark:text-slate-300 font-bold uppercase tracking-wider text-xl">STANDBY</span><p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Ready to power on</p>';
        }

        const onBtn  = document.getElementById('btn-pwr-on');
        const offBtn = document.getElementById('btn-pwr-off');
        if (onBtn && offBtn) {
            const lock = ps === 'warming' || ps === 'cooling' || ps === 'offline';
            onBtn.disabled  = lock;
            offBtn.disabled = lock;
            onBtn.classList.toggle('opacity-50', lock);
            offBtn.classList.toggle('opacity-50', lock);
        }

        isAvMuted = (p.av_mute == 1);
        avMuteCode = (p.av_mute_code || '30');
        const avBtn  = document.getElementById('avToggleBtn');
        const avIcon = document.getElementById('avToggleIcon');
        const avText = document.getElementById('avToggleText');
        if (avBtn && avIcon && avText) {
            if (isAvMuted) {
                avBtn.className    = `flex items-center gap-2 px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium transition-colors ${ps === 'offline' ? 'opacity-50 cursor-not-allowed' : ''}`;
                avText.textContent = 'Unmute A/V';
                avIcon.innerHTML   = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/>';
            } else {
                avBtn.className    = `flex items-center gap-2 px-4 py-2.5 bg-slate-800 hover:bg-slate-900 dark:bg-slate-700 dark:hover:bg-slate-600 text-white rounded-lg text-sm font-medium transition-colors ${ps === 'offline' ? 'opacity-50 cursor-not-allowed' : ''}`;
                avText.textContent = 'Mute A/V';
                avIcon.innerHTML   = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>';
            }
            avBtn.disabled = (ps === 'offline');
        }

        updateInputButtons(p.current_input, ps);
        updateAvButtons(avMuteCode, ps);
    } catch (e) {}
}

function updateInputButtons(activeCode, powerStatus) {
    const grid = document.getElementById('input-grid');
    if (!grid) return;

    const isOnNow = (powerStatus === 'on' || powerStatus === 'warming' || powerStatus === 'cooling');
    grid.querySelectorAll('button.input-btn[data-input-code]').forEach(btn => {
        const code = btn.getAttribute('data-input-code');
        const isActive = String(activeCode ?? '') === String(code);

        // Base styling
        btn.classList.remove(
            'bg-blue-50','border-blue-400','dark:bg-blue-900/40','dark:border-blue-500',
            'opacity-50','cursor-not-allowed'
        );
        btn.classList.add('border','rounded-lg','transition-colors','group','flex','flex-col','items-center','py-3','px-2');

        if (isActive) {
            btn.classList.add('bg-blue-50','border-blue-400','dark:bg-blue-900/40','dark:border-blue-500');
        } else {
            btn.classList.add('bg-slate-50','dark:bg-slate-700','border-slate-200','dark:border-slate-600','hover:border-blue-400','hover:bg-blue-50','dark:hover:bg-blue-900/20','dark:hover:border-blue-500');
        }

        // Enabled/disabled
        btn.disabled = !isOnNow;
        if (!isOnNow) btn.classList.add('opacity-50','cursor-not-allowed');

        // Icon/text colors
        const icon  = btn.querySelector('.input-icon');
        const label = btn.querySelector('.input-label');
        const codeEl = btn.querySelector('.input-code');
        if (icon) {
            icon.className = `input-icon w-5 h-5 mb-1 ${isActive ? 'text-blue-600 dark:text-blue-400' : 'text-slate-400 group-hover:text-blue-500'}`;
        }
        if (label) {
            label.className = `input-label text-xs font-medium ${isActive ? 'text-blue-700 dark:text-blue-300' : 'text-slate-600 dark:text-slate-300 group-hover:text-blue-600 dark:group-hover:text-blue-400'}`;
        }
        if (codeEl) {
            codeEl.className = `input-code text-[10px] ${isActive ? 'text-blue-500 dark:text-blue-400 font-bold' : 'text-slate-400 mt-0.5'}`;
        }
    });
}

function updateAvButtons(code, powerStatus) {
    const isOnNow = (powerStatus === 'on' || powerStatus === 'warming' || powerStatus === 'cooling');
    const vBtn = document.getElementById('videoMuteBtn');
    const aBtn = document.getElementById('audioMuteBtn');
    const vTxt = document.getElementById('videoMuteText');
    const aTxt = document.getElementById('audioMuteText');

    const videoMuted = (code === '11' || code === '31');
    const audioMuted = (code === '21' || code === '31');

    if (vTxt) vTxt.textContent = videoMuted ? 'Unmute Video' : 'Mute Video Only';
    if (aTxt) aTxt.textContent = audioMuted ? 'Unmute Audio' : 'Mute Audio Only';

    if (vBtn) {
        vBtn.disabled = !isOnNow;
        vBtn.classList.toggle('opacity-50', !isOnNow);
        vBtn.classList.toggle('cursor-not-allowed', !isOnNow);
    }
    if (aBtn) {
        aBtn.disabled = !isOnNow;
        aBtn.classList.toggle('opacity-50', !isOnNow);
        aBtn.classList.toggle('cursor-not-allowed', !isOnNow);
    }
}

async function pollAndRefresh() {
    try {
        await fetch(`${BASE}/projectors/${PROJ_ID}/poll`, { method: 'POST', body: csrfForm() });
    } catch (e) {}
    await refreshDashboardData();
}

// Power on / off
async function pjlink(action, btn = null) {
    const verb = action === 'power-off' ? 'OFF' : 'ON';
    if (!(await uiConfirm(`Turn projector ${verb}?`, 'Power Control', false, action === 'power-off' ? 'red' : 'green'))) return;
    const restore = setBtnLoading(btn, 'Sending…');
    try {
        const res  = await fetch(`${BASE}/projectors/${PROJ_ID}/${action}`, { method: 'POST', body: csrfForm() });
        const data = await res.json();
        if (!res.ok) throw new Error(data.error || 'Server error');
        showToast(data.status || 'Command sent!', true);
        setTimeout(() => {
            pollAndRefresh().catch(() => {});
        }, 5000);
        refreshDashboardData();
    } catch (e) { showToast(e.message, false); }
    finally { restore(); }
}

// Raw PJLink command (A/V mute buttons)
async function pjlinkRaw(command, label, btn = null) {
    if (!(await uiConfirm(`Send "${label}"?`, 'Send Command'))) return;
    const restore = setBtnLoading(btn, 'Sending…');
    try {
        const res  = await fetch(`${BASE}/projectors/${PROJ_ID}/raw`, { method: 'POST', body: csrfForm({ _raw: command }) });
        const data = await res.json();
        if (!res.ok) throw new Error(data.error || 'Server error');
        showToast(data.status || 'Command sent!', true);
        setTimeout(() => { pollAndRefresh().catch(() => {}); }, 1500);
    } catch (e) { showToast(e.message, false); }
    finally { restore(); }
}

// Switch input source
async function pjlinkInput(code, btn = null) {
    if (!(await uiConfirm(`Switch input to ${code}?`, 'Change Input'))) return;
    const restore = setBtnLoading(btn, 'Switching…');
    try {
        const res  = await fetch(`${BASE}/projectors/${PROJ_ID}/switch-input`, { method: 'POST', body: csrfForm({ input: code }) });
        const data = await res.json();
        if (!res.ok) throw new Error(data.error || 'Server error');
        showToast(data.status || 'Input switched!', true);
        setTimeout(() => { pollAndRefresh().catch(() => {}); }, 1500);
    } catch (e) { showToast(e.message, false); }
    finally { restore(); }
}

// Manual poll button
async function pollNow(btn = null) {
    const box = document.getElementById('poll-result');
    box.textContent = 'Polling projector…';
    box.classList.remove('hidden');
    const restore = setBtnLoading(btn, 'Polling…');
    try {
        const res  = await fetch(`${BASE}/projectors/${PROJ_ID}/poll`, { method: 'POST', body: csrfForm() });
        const data = await res.json();
        if (!res.ok) throw new Error(data.error || 'Server error');
        box.textContent = data.summary || data.status;
        showToast('Status updated!', true);
        refreshDashboardData();
    } catch (e) {
        box.textContent = 'Failed: ' + e.message;
        showToast(e.message, false);
    }
    finally { restore(); }
}

// Hardware info query
async function fetchHardwareInfo(btn = null) {
    const box = document.getElementById('hw-info-result');
    box.innerHTML = 'Querying PJLink...';
    box.classList.remove('hidden');
    const restore = setBtnLoading(btn, 'Querying…');
    try {
        const res  = await fetch(`${BASE}/projectors/${PROJ_ID}/info`);
        const data = await res.json();
        if (!res.ok) throw new Error(data.error || 'Server error');
        box.innerHTML = `
            <div><span class="font-bold text-slate-700 dark:text-slate-300">Class:</span> ${data.info.class}</div>
            <div><span class="font-bold text-slate-700 dark:text-slate-300">Mfr:</span> ${data.info.manufacturer}</div>
            <div><span class="font-bold text-slate-700 dark:text-slate-300">Model:</span> ${data.info.product}</div>
            <div><span class="font-bold text-slate-700 dark:text-slate-300">Other:</span> ${data.info.other}</div>`;
    } catch (e) { box.innerHTML = `<span class="text-red-500">Error: ${e.message}</span>`; }
    finally { restore(); }
}

// A/V mute toggle
let isAvMuted = <?= !empty($projector['av_mute']) ? 'true' : 'false' ?>;
let avMuteCode = '<?= htmlspecialchars($projector['av_mute_code'] ?? '30', ENT_QUOTES, 'UTF-8') ?>';
async function toggleAVMute(btn = null) {
    const cmd = isAvMuted ? '%1AVMT 30' : '%1AVMT 31';
    const lbl = isAvMuted ? 'Unmute Video & Audio' : 'Mute Video & Audio';
    if (!(await uiConfirm(`Send "${lbl}"?`, 'Toggle AV Mute'))) return;
    const restore = setBtnLoading(btn, 'Sending…');
    try {
        const res  = await fetch(`${BASE}/projectors/${PROJ_ID}/raw`, { method: 'POST', body: csrfForm({ _raw: cmd }) });
        const data = await res.json();
        if (!res.ok) throw new Error(data.error || 'Server error');
        showToast(data.status || 'Command sent!', true);
        setTimeout(() => { pollAndRefresh().catch(() => {}); }, 1500);
    } catch (e) { showToast(e.message, false); }
    finally { restore(); }
}

async function toggleVideoMute(btn = null) {
    const videoMuted = (avMuteCode === '11' || avMuteCode === '31');
    const cmd = videoMuted ? '%1AVMT 10' : '%1AVMT 11';
    const lbl = videoMuted ? 'Unmute Video' : 'Mute Video Only';
    if (!(await uiConfirm(`Send "${lbl}"?`, 'Video Mute'))) return;
    const restore = setBtnLoading(btn, 'Sending…');
    try {
        const res  = await fetch(`${BASE}/projectors/${PROJ_ID}/raw`, { method: 'POST', body: csrfForm({ _raw: cmd }) });
        const data = await res.json();
        if (!res.ok) throw new Error(data.error || 'Server error');
        showToast(data.status || 'Command sent!', true);
        setTimeout(() => { pollAndRefresh().catch(() => {}); }, 1500);
    } catch (e) { showToast(e.message, false); }
    finally { restore(); }
}

async function toggleAudioMute(btn = null) {
    const audioMuted = (avMuteCode === '21' || avMuteCode === '31');
    const cmd = audioMuted ? '%1AVMT 20' : '%1AVMT 21';
    const lbl = audioMuted ? 'Unmute Audio' : 'Mute Audio Only';
    if (!(await uiConfirm(`Send "${lbl}"?`, 'Audio Mute'))) return;
    const restore = setBtnLoading(btn, 'Sending…');
    try {
        const res  = await fetch(`${BASE}/projectors/${PROJ_ID}/raw`, { method: 'POST', body: csrfForm({ _raw: cmd }) });
        const data = await res.json();
        if (!res.ok) throw new Error(data.error || 'Server error');
        showToast(data.status || 'Command sent!', true);
        setTimeout(() => { pollAndRefresh().catch(() => {}); }, 1500);
    } catch (e) { showToast(e.message, false); }
    finally { restore(); }
}

<?php if (!empty($history)): ?>
const historyData = <?= json_encode($history) ?>;
if (typeof Chart !== 'undefined' && historyData.length > 0) {
    const ctx = document.getElementById('telemetryChart').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: historyData.map(r => {
                const d = new Date(r.recorded_at.replace(/-/g, '/'));
                return d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
            }),
            datasets: [{
                label: 'Lamp Hours',
                data: historyData.map(r => r.lamp_hours),
                borderColor: '#3b82f6',
                backgroundColor: 'rgba(59, 130, 246, 0.1)',
                borderWidth: 2,
                pointBackgroundColor: '#3b82f6',
                pointRadius: 2,
                fill: true,
                tension: 0.3
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: ctx => `${ctx.raw} hours (${historyData[ctx.dataIndex].power_status})`
                    }
                }
            },
            scales: {
                y: { beginAtZero: false, grid: { color: 'rgba(160,174,192,0.1)' }, ticks: { color: '#94a3b8' } },
                x: { grid: { display: false }, ticks: { color: '#94a3b8', maxTicksLimit: 10 } }
            }
        }
    });
}
<?php endif; ?>
</script>

<?php $content = ob_get_clean(); require __DIR__ . '/../partials/layout.php'; ?>