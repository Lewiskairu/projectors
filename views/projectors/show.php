<?php
ob_start();
Auth::checkRole(['Admin', 'Technician', 'Viewer']);
$base = defined('BASE_URL') ? BASE_URL : '';
$ps = strtolower($projector['power_status'] ?? 'error');
$isOn = in_array($ps, ['on', 'warming', 'cooling']);
if ($ps === 'on')          { $statusBadge = 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400'; $statusLabel = 'Online'; $statusDot = 'bg-green-500'; }
elseif ($ps === 'warming') { $statusBadge = 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-400'; $statusLabel = 'Warming Up'; $statusDot = 'bg-yellow-400 animate-pulse'; }
elseif ($ps === 'cooling') { $statusBadge = 'bg-orange-100 text-orange-700 dark:bg-orange-900/30 dark:text-orange-400'; $statusLabel = 'Cooling Down'; $statusDot = 'bg-orange-400 animate-pulse'; }
elseif ($ps === 'offline') { $statusBadge = 'bg-slate-100 text-slate-500 dark:bg-slate-700 dark:text-slate-400'; $statusLabel = 'Offline / Standby'; $statusDot = 'bg-slate-400'; }
else                       { $statusBadge = 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400'; $statusLabel = 'Error / Unknown'; $statusDot = 'bg-red-500'; }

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

    <!-- ── LEFT: Controls ── -->
    <div class="lg:col-span-2 space-y-5">

        <!-- Power Control -->
        <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-5">
            <h2 class="text-sm font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-4">Power Control</h2>
            <div id="power-info-box" class="mb-4">
                <?php if ($ps === 'on'): ?>
                    <span class="text-green-600 dark:text-green-400 font-bold uppercase tracking-wider text-xl">Power is ON</span><p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Ready for input</p>
                <?php elseif ($ps === 'offline'): ?>
                    <span class="text-slate-500 dark:text-slate-400 font-bold uppercase tracking-wider text-xl">OFFLINE</span><p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Cannot reach device</p>
                <?php elseif ($ps === 'warming'): ?>
                    <span class="text-yellow-600 dark:text-yellow-400 font-bold uppercase tracking-wider text-xl animate-pulse">WARMING UP</span><p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Igniting lamp...</p>
                <?php elseif ($ps === 'cooling'): ?>
                    <span class="text-yellow-600 dark:text-yellow-400 font-bold uppercase tracking-wider text-xl animate-pulse">COOLING DOWN</span><p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Fans are running...</p>
                <?php else: ?>
                    <span class="text-slate-600 dark:text-slate-300 font-bold uppercase tracking-wider text-xl">STANDBY</span><p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Ready to power on</p>
                <?php endif; ?>
            </div>
            <?php
            $canTurnOff = $ps === 'on' || $ps === 'warming';
            $canTurnOn  = $ps === 'offline' || $ps === 'cooling' || $ps === 'error';
            ?>
            <div class="flex flex-wrap gap-3">
                <button id="btn-pwr-on" onclick="pjlink('power-on')"
                    class="flex items-center gap-2 px-5 py-3 rounded-lg font-semibold text-sm transition-all <?= $canTurnOn ? 'bg-green-600 hover:bg-green-700 text-white shadow-lg shadow-green-500/30' : 'bg-slate-100 text-slate-400 dark:bg-slate-700 dark:text-slate-500 cursor-not-allowed' ?>"
                    <?= !$canTurnOn ? 'disabled title="Already on"' : '' ?>>
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5.636 5.636a9 9 0 1012.728 0M12 3v9"/></svg>
                    Power On <?= $ps === 'cooling' ? '(Cooling)' : '' ?>
                </button>
                <button id="btn-pwr-off" onclick="pjlink('power-off')"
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
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <?php $inputs = ['31' => 'HDMI 1', '32' => 'HDMI 2', '33' => 'HDMI 3', '11' => 'VGA / RGB', '21' => 'Composite', '41' => 'Network']; ?>
                <?php foreach ($inputs as $code => $label): ?>
                <?php $isActive = ($projector['current_input'] ?? '') === (string)$code; ?>
                <button onclick="pjlinkInput('<?= $code ?>')"
                    class="flex flex-col items-center py-3 px-2 <?= $isActive ? 'bg-blue-50 border-blue-400 dark:bg-blue-900/40 dark:border-blue-500' : 'bg-slate-50 dark:bg-slate-700 border-slate-200 dark:border-slate-600 hover:border-blue-400 hover:bg-blue-50 dark:hover:bg-blue-900/20 dark:hover:border-blue-500' ?> border rounded-lg transition-colors group <?= !$isOn ? 'opacity-50 cursor-not-allowed' : '' ?>"
                    <?= !$isOn ? 'disabled' : '' ?>>
                    <svg class="w-5 h-5 <?= $isActive ? 'text-blue-600 dark:text-blue-400' : 'text-slate-400 group-hover:text-blue-500' ?> mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3H5a2 2 0 00-2 2v4m6-6h10a2 2 0 012 2v4M9 3v18m0 0h10a2 2 0 002-2V9M9 21H5a2 2 0 01-2-2V9m0 0h18"/></svg>
                    <span class="text-xs font-medium <?= $isActive ? 'text-blue-700 dark:text-blue-300' : 'text-slate-600 dark:text-slate-300 group-hover:text-blue-600 dark:group-hover:text-blue-400' ?>"><?= $label ?></span>
                    <span class="text-[10px] <?= $isActive ? 'text-blue-500 dark:text-blue-400 font-bold' : 'text-slate-400 mt-0.5' ?>"><?= $code ?></span>
                </button>
                <?php endforeach; ?>
            </div>
            <?php if (!$isOn): ?><p class="text-xs text-slate-400 mt-3 text-center">Power on the projector to switch inputs.</p><?php endif; ?>
        </div>

        <!-- A/V Controls -->
        <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-5">
            <h2 class="text-sm font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-4">A/V Controls</h2>
            <div class="flex flex-wrap gap-3">
                <button id="avToggleBtn" onclick="toggleAVMute()" class="flex items-center gap-2 px-4 py-2.5 <?= !empty($projector['av_mute']) ? 'bg-blue-600 hover:bg-blue-700 text-white' : 'bg-slate-800 hover:bg-slate-900 dark:bg-slate-700 dark:hover:bg-slate-600 text-white' ?> rounded-lg text-sm font-medium transition-colors <?= !$isOn ? 'opacity-50 cursor-not-allowed' : '' ?>" <?= !$isOn ? 'disabled' : '' ?>>
                    <svg id="avToggleIcon" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <?php if(!empty($projector['av_mute'])): ?>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                        <?php else: ?>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                        <?php endif; ?>
                    </svg>
                    <span id="avToggleText"><?= !empty($projector['av_mute']) ? 'Unmute A/V' : 'Mute A/V' ?></span>
                </button>
                <button onclick="pjlinkRaw('%1AVMT 11', 'Mute Video Only')" class="px-4 py-2.5 border border-slate-200 dark:border-slate-600 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 rounded-lg text-sm font-medium transition-colors <?= !$isOn ? 'opacity-50 cursor-not-allowed' : '' ?>" <?= !$isOn ? 'disabled' : '' ?>>
                    Video Mute Only
                </button>
                <button onclick="pjlinkRaw('%1AVMT 21', 'Mute Audio Only')" class="px-4 py-2.5 border border-slate-200 dark:border-slate-600 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 rounded-lg text-sm font-medium transition-colors <?= !$isOn ? 'opacity-50 cursor-not-allowed' : '' ?>" <?= !$isOn ? 'disabled' : '' ?>>
                    Audio Mute Only
                </button>
            </div>
        </div>

        <!-- Telemetry History Graph -->
        <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-5">
            <h2 class="text-sm font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-4">Telemetry History</h2>
            <?php if (empty($history)): ?>
                <div class="py-8 text-center text-slate-400 dark:text-slate-500 text-sm">No telemetry history recorded yet.</div>
            <?php else: ?>
                <div class="relative h-64 w-full">
                    <canvas id="telemetryChart"></canvas>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ── RIGHT: Diagnostics ── -->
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
                <span class="text-xs font-semibold px-2 py-0.5 rounded <?= $d === '2' ? 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400' : 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-400' ?>"><?= $d === '2' ? 'ERROR' : 'WARN' ?></span>
            </div>
            <?php endforeach; ?>
            <?php if (!$anyErr): ?>
            <div class="flex items-center text-sm text-green-600 dark:text-green-400 font-medium">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                No hardware errors
            </div>
            <?php endif; ?>
        </div>

        <!-- Info -->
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
                <button onclick="fetchHardwareInfo()" class="w-full py-2 bg-slate-100 dark:bg-slate-700 hover:bg-slate-200 dark:hover:bg-slate-600 text-slate-700 dark:text-slate-300 rounded-lg text-xs font-semibold uppercase tracking-wide transition-colors flex items-center justify-center">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    Query Hardware Info
                </button>
                <div id="hw-info-result" class="mt-3 text-[11px] text-slate-500 font-mono hidden space-y-1 bg-slate-50 dark:bg-slate-900/50 p-2 rounded border border-slate-100 dark:border-slate-700"></div>
            </div>
        </div>

        <!-- Live Poll Now -->
        <div class="bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-5">
            <h2 class="text-sm font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-3">Live Poll</h2>
            <p class="text-xs text-slate-500 mb-3">Instantly query this projector via PJLink to get the freshest status.</p>
            <button onclick="pollNow()" class="w-full py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium transition-colors">
                Poll Projector Now
            </button>
            <div id="poll-result" class="mt-3 text-xs text-slate-600 dark:text-slate-300 hidden"></div>
        </div>
    </div>
</div>

<!-- Toast Notification -->
<div id="toast" class="fixed bottom-6 right-6 z-50 hidden max-w-xs w-full">
    <div id="toast-inner" class="rounded-xl shadow-xl px-4 py-3 text-sm font-medium text-white flex items-center gap-3">
        <svg id="toast-icon" class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"/>
        <span id="toast-msg"></span>
    </div>
</div>

<script>
const BASE    = '<?= $base ?>';
const PROJ_ID = <?= (int)$id ?>;

function showToast(msg, ok) {
    const t = document.getElementById('toast');
    const inner = document.getElementById('toast-inner');
    const icon  = document.getElementById('toast-icon');
    document.getElementById('toast-msg').textContent = msg;
    inner.className = `rounded-xl shadow-xl px-4 py-3 text-sm font-medium text-white flex items-center gap-3 ${ok ? 'bg-green-600' : 'bg-red-600'}`;
    icon.innerHTML = ok
        ? '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>'
        : '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>';
    
    t.classList.remove('hidden');
    // Hide smoothly
    setTimeout(() => {
        t.style.opacity = '0';
        setTimeout(() => { t.classList.add('hidden'); t.style.opacity = '1'; }, 300);
    }, 3500);
}

// Background auto-poll on load for accurate lamp hours and state!
window.addEventListener('DOMContentLoaded', () => {
    fetch(`${BASE}/projectors/${PROJ_ID}/poll`, { method: 'POST' }).catch(()=>{});
});

async function refreshDashboardData() {
    try {
        const res = await fetch(`${BASE}/api/projectors/status`);
        const result = await res.json();
        if (result.status === 'success') {
            const p = result.data.find(x => x.id === PROJ_ID);
            if (p) {
                const ps = p.power_status;
                const hrs = p.lamp_hours;
                const max = p.lamp_life_max;
                const pct = Math.min(100, Math.floor((hrs / max) * 100));
                
                // Update Power Overview (Top Banner)
                const sEl = document.getElementById('status-badge');
                if (sEl) {
                    let sClass = 'bg-slate-500';
                    let sText = ps.toUpperCase();
                    if (ps === 'on') sClass = 'bg-green-500';
                    if (ps === 'offline') sClass = 'bg-slate-500';
                    if (ps === 'warming' || ps === 'cooling') sClass = 'bg-yellow-500 animate-pulse';
                    if (ps === 'error') sClass = 'bg-red-500 animate-pulse';
                    sEl.className = `px-3 py-1 rounded-full text-white text-xs font-bold tracking-wider ${sClass}`;
                    sEl.innerHTML = `<span class="flex items-center gap-1.5"><span class="w-1.5 h-1.5 rounded-full bg-white opacity-80"></span>${sText}</span>`;
                }

                // Update Left Side Power Info
                const pBox = document.getElementById('power-info-box');
                if (pBox) {
                    if (ps === 'on') pBox.innerHTML = '<span class="text-green-600 dark:text-green-400 font-bold uppercase tracking-wider text-xl">Power is ON</span><p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Ready for input</p>';
                    else if (ps === 'offline') pBox.innerHTML = '<span class="text-slate-500 dark:text-slate-400 font-bold uppercase tracking-wider text-xl">OFFLINE</span><p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Cannot reach device</p>';
                    else if (ps === 'warming') pBox.innerHTML = '<span class="text-yellow-600 dark:text-yellow-400 font-bold uppercase tracking-wider text-xl animate-pulse">WARMING UP</span><p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Igniting lamp...</p>';
                    else if (ps === 'cooling') pBox.innerHTML = '<span class="text-yellow-600 dark:text-yellow-400 font-bold uppercase tracking-wider text-xl animate-pulse">COOLING DOWN</span><p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Fans are running...</p>';
                    else if (ps === 'error') pBox.innerHTML = '<span class="text-red-600 dark:text-red-400 font-bold uppercase tracking-wider text-xl">ERROR</span><p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Check diagnostics</p>';
                    else pBox.innerHTML = '<span class="text-slate-600 dark:text-slate-300 font-bold uppercase tracking-wider text-xl">STANDBY</span><p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Ready to power on</p>';
                }

                // Update Control Buttons Activity state
                const onBtn = document.getElementById('btn-pwr-on');
                const offBtn = document.getElementById('btn-pwr-off');
                if (onBtn && offBtn) {
                    const lock = (ps === 'warming' || ps === 'cooling' || ps === 'offline');
                    onBtn.disabled = lock;
                    offBtn.disabled = lock;
                    if (lock) { onBtn.classList.add('opacity-50', 'cursor-not-allowed'); offBtn.classList.add('opacity-50', 'cursor-not-allowed'); }
                    else { onBtn.classList.remove('opacity-50', 'cursor-not-allowed'); offBtn.classList.remove('opacity-50', 'cursor-not-allowed'); }
                }

                // Update AV Mute Button UI
                isAvMuted = (p.av_mute == 1);
                const avBtn = document.getElementById('avToggleBtn');
                const avIcon = document.getElementById('avToggleIcon');
                const avText = document.getElementById('avToggleText');
                if (avBtn && avIcon && avText) {
                    if (isAvMuted) {
                        avBtn.className = `flex items-center gap-2 px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium transition-colors ${ps==='offline'?'opacity-50 cursor-not-allowed':''}`;
                        avText.textContent = 'Unmute A/V';
                        avIcon.innerHTML = `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/>`;
                    } else {
                        avBtn.className = `flex items-center gap-2 px-4 py-2.5 bg-slate-800 hover:bg-slate-900 dark:bg-slate-700 dark:hover:bg-slate-600 text-white rounded-lg text-sm font-medium transition-colors ${ps==='offline'?'opacity-50 cursor-not-allowed':''}`;
                        avText.textContent = 'Mute A/V';
                        avIcon.innerHTML = `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>`;
                    }
                    avBtn.disabled = (ps === 'offline');
                }

                // Note: The hardware info and diagnostics (like lamp progress bar element) can easily be targeted via their own IDs if needed here.
            }
        }
    } catch(e) {}
}

async function pjlinkRaw(command, label) {
    if (!(await uiConfirm(`Send "${label}"?`, "Send Command"))) return;
    const fd = new FormData();
    fd.append('_raw', command);
    try {
        const res  = await fetch(`${BASE}/projectors/${PROJ_ID}/raw`, { method: 'POST', body: fd });
        const data = await res.json();
        if (!res.ok) throw new Error(data.error || 'Server error');
        showToast(data.status || 'Command sent!', true);
    } catch (e) {
        showToast(e.message, false);
    }
}

async function pjlink(action) {
    const verb = action === 'power-off' ? 'OFF' : 'ON';
    if (!(await uiConfirm(`Turn projector ${verb}?`, "Power Control", false, action === 'power-off' ? 'red' : 'green'))) return;
    try {
        const res  = await fetch(`${BASE}/projectors/${PROJ_ID}/${action}`, { method: 'POST' });
        const data = await res.json();
        if (!res.ok) throw new Error(data.error || 'Server error');
        showToast(data.status || 'Command sent!', true);
        
        // Auto-poll after 5s to clear warming/cooling and rewrite DB
        setTimeout(() => {
            fetch(`${BASE}/projectors/${PROJ_ID}/poll`, { method: 'POST' })
            .then(() => location.reload()) // Do a full reload to redraw chart and full page stats
            .catch(() => {});
        }, 5000);
        
        // Optimistic UI refresh right away
        refreshDashboardData();
    } catch (e) {
        showToast(e.message, false);
    }
}

async function pjlinkInput(code) {
    if (!(await uiConfirm(`Switch input to code ${code}?`, "Change Input"))) return;
    const fd = new FormData();
    fd.append('input', code);
    try {
        const res  = await fetch(`${BASE}/projectors/${PROJ_ID}/switch-input`, { method: 'POST', body: fd });
        const data = await res.json();
        if (!res.ok) throw new Error(data.error || 'Server error');
        showToast(data.status || 'Input switched!', true);
        
        setTimeout(() => {
            fetch(`${BASE}/projectors/${PROJ_ID}/poll`, { method: 'POST' }).then(() => location.reload());
        }, 2000);
    } catch (e) {
        showToast(e.message, false);
    }
}

async function pollNow() {
    const box = document.getElementById('poll-result');
    box.textContent = 'Polling projector…';
    box.classList.remove('hidden');
    try {
        const res  = await fetch(`${BASE}/projectors/${PROJ_ID}/poll`, { method: 'POST' });
        const data = await res.json();
        if (!res.ok) throw new Error(data.error || 'Server error');
        box.textContent = data.status;
        showToast('Status updated!', true);
        location.reload(); // Hard reload on explicit poll so ALL graphs update
    } catch (e) {
        box.textContent = 'Failed: ' + e.message;
        showToast(e.message, false);
    }
}

async function fetchHardwareInfo() {
    const box = document.getElementById('hw-info-result');
    box.innerHTML = 'Querying PJLink...';
    box.classList.remove('hidden');
    try {
        const res = await fetch(`${BASE}/projectors/${PROJ_ID}/info`);
        const data = await res.json();
        if (!res.ok) throw new Error(data.error || 'Server error');
        
        box.innerHTML = `
            <div><span class="font-bold text-slate-700 dark:text-slate-300">Class:</span> ${data.info.class}</div>
            <div><span class="font-bold text-slate-700 dark:text-slate-300">Mfr:</span> ${data.info.manufacturer}</div>
            <div><span class="font-bold text-slate-700 dark:text-slate-300">Model:</span> ${data.info.product}</div>
            <div><span class="font-bold text-slate-700 dark:text-slate-300">Other:</span> ${data.info.other}</div>
        `;
    } catch (e) {
        box.innerHTML = `<span class="text-red-500">Error: ${e.message}</span>`;
    }
}

let isAvMuted = <?= !empty($projector['av_mute']) ? 'true' : 'false' ?>;
async function toggleAVMute() {
    const cmd = isAvMuted ? '%1AVMT 30' : '%1AVMT 31';
    const lbl = isAvMuted ? 'Unmute Video & Audio' : 'Mute Video & Audio';
    
    // UI toggle without page refresh
    if (!(await uiConfirm(`Send "${lbl}"?`, "Toggle AV Mute"))) return;
    const fd = new FormData();
    fd.append('_raw', cmd);
    try {
        const res  = await fetch(`${BASE}/projectors/${PROJ_ID}/raw`, { method: 'POST', body: fd });
        const data = await res.json();
        if (!res.ok) throw new Error(data.error || 'Server error');
        showToast(data.status || 'Command sent!', true);
        
        // Let the DB catch up, then fetch real state
        setTimeout(() => {
            fetch(`${BASE}/projectors/${PROJ_ID}/poll`, { method: 'POST' })
            .then(() => refreshDashboardData());
        }, 1500);
        
    } catch (e) {
        showToast(e.message, false);
    }
}

<?php if (!empty($history)): ?>
const historyData = <?= json_encode($history) ?>;
if (typeof Chart !== 'undefined' && historyData.length > 0) {
    const ctx = document.getElementById('telemetryChart').getContext('2d');
    
    const labels = historyData.map(row => {
        const d = new Date(row.recorded_at.replace(/-/g, '/'));
        return d.toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
    });
    
    const dataPoints = historyData.map(row => row.lamp_hours);

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Lamp Hours',
                data: dataPoints,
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
                        label: function(context) {
                            return context.raw + ' hours (' + historyData[context.dataIndex].power_status + ')';
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: false,
                    grid: { color: 'rgba(160, 174, 192, 0.1)' },
                    ticks: { color: '#94a3b8' }
                },
                x: {
                    grid: { display: false },
                    ticks: { color: '#94a3b8', maxTicksLimit: 10 }
                }
            }
        }
    });
}
<?php endif; ?>
</script>

<?php $content = ob_get_clean(); require __DIR__ . '/../partials/layout.php'; ?>
