<?php
// scripts/cron_sync.php
//
// Run via cron every 5 minutes:
// */5 * * * * cd /path/to/projectors/scripts && php cron_sync.php >> /var/log/optitrack_cron.log 2>&1

require_once __DIR__ . '/../app/DotEnv.php';
require_once __DIR__ . '/../app/Database.php';
require_once __DIR__ . '/../app/Models/Projector.php';
require_once __DIR__ . '/../app/Services/ProjectorHandler.php';

DotEnv::load(__DIR__ . '/../.env');

// ── Concurrency Lock ──────────────────────────────────────────
// Prevents a second cron instance from starting if the previous
// sync is still running (e.g. many projectors or slow network).
$lockFile = sys_get_temp_dir() . '/optitrack_sync.lock';
$lockFp   = fopen($lockFile, 'w');
if (!$lockFp || !flock($lockFp, LOCK_EX | LOCK_NB)) {
    echo "[" . date('Y-m-d H:i:s') . "] Sync already running — skipping this cycle.\n";
    exit(0);
}

echo "[" . date('Y-m-d H:i:s') . "] Starting OptiTrack Pro Sync...\n";

try {
    $db = Database::getConnection();

    // ── Load settings ─────────────────────────────────────────
    $settingsStmt = $db->query("SELECT setting_key, setting_value FROM system_settings");
    $settings     = [];
    while ($row = $settingsStmt->fetch()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }

    $nightShutdownEnabled = ($settings['night_shutdown_enabled'] ?? '0') === '1';
    $shutdownTime         = $settings['shutdown_time'] ?? '22:00';

    // ── Shutdown window check ─────────────────────────────────
    // FIX: Use a time window instead of exact string matching.
    // String matching silently misses if the cron fires even 1 second late.
    // We trigger shutdown within a 5-minute window of the configured time.
    // A 'shutdown_executed_date' setting prevents repeated shutdowns within
    // the same window.
    $now          = time();
    $shutdownTs   = strtotime(date('Y-m-d') . ' ' . $shutdownTime);
    $lastExecDate = $settings['shutdown_executed_date'] ?? '';
    $todayDate    = date('Y-m-d');

    $isShutdownTime = $nightShutdownEnabled
        && $now >= $shutdownTs
        && $now <  ($shutdownTs + 300)       // within 5-minute window
        && $lastExecDate !== $todayDate;      // not already run today

    // ── Scan all projectors ───────────────────────────────────
    $projectors = Projector::all();

    foreach ($projectors as $p) {
        echo "Scanning projector ID {$p['id']} ({$p['ip_address']})...\n";

        $handler = new ProjectorHandler(
            $p['ip_address'],
            $p['password'],
            (int) ($_ENV['PJLINK_PORT']    ?? 4352),
            (int) ($_ENV['PJLINK_TIMEOUT'] ?? 2)
        );

        $powerStatus = $handler->getPowerStatus();
        $lampHours   = 0;
        $errors      = null;

        if ($powerStatus !== 'offline') {
            $lampHours = $handler->getLampHours();
            $errors    = $handler->getErrors();

            // ── Automation: Night Shutdown ─────────────────────
            if ($isShutdownTime && in_array($powerStatus, ['on', 'warming'])) {
                echo "  Executing night shutdown for ID {$p['id']}\n";
                $handler->setPower(false);
                $powerStatus = 'cooling';
            }
        }

        // ── Update database ────────────────────────────────────
        Projector::updateTelemetry($p['id'], $powerStatus, $lampHours, $errors);

        // ── Alert generation ───────────────────────────────────

        // 1. Offline alert — only when transitioning into offline state
        if ($powerStatus === 'offline' && $p['power_status'] !== 'offline') {
            createAlert($db, $p['id'], 'offline', 'Warning', "Projector {$p['name']} went offline.");
        }

        // 2. Lamp warning / critical
        if ($lampHours > 0 && $p['lamp_life_max'] > 0) {
            $pct = ($lampHours / $p['lamp_life_max']) * 100;
            if ($pct >= 90) {
                createAlert($db, $p['id'], 'lamp_critical', 'Critical', "Lamp is at " . round($pct) . "% of max life.");
            } elseif ($pct >= 70) {
                createAlert($db, $p['id'], 'lamp_warning', 'Warning', "Lamp is at " . round($pct) . "% of max life.");
            }
        }

        // 3. Hardware errors
        if ($errors && $errors !== '000000' && $errors !== 'OK') {
            createAlert($db, $p['id'], 'hardware_error', 'Critical', "Projector reported hardware error state: $errors");
        }

        echo "  Status: $powerStatus, Lamp: {$lampHours}hrs\n";
    }

    // ── Record that shutdown ran today ────────────────────────
    if ($isShutdownTime) {
        $db->prepare(
            "INSERT INTO system_settings (setting_key, setting_value, description)
             VALUES ('shutdown_executed_date', ?, 'Date of last night shutdown execution')
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)"
        )->execute([$todayDate]);
    }

    // ── Telemetry pruning ─────────────────────────────────────
    // FIX: Without pruning, telemetry_history grows by (projectors × 288) rows/day.
    // Prune records older than 90 days to keep the table manageable.
    $pruned = $db->exec(
        "DELETE FROM telemetry_history WHERE recorded_at < DATE_SUB(NOW(), INTERVAL 90 DAY)"
    );
    if ($pruned > 0) {
        echo "Pruned {$pruned} old telemetry rows.\n";
    }

    echo "[" . date('Y-m-d H:i:s') . "] Sync complete.\n";

} catch (Exception $e) {
    echo "[" . date('Y-m-d H:i:s') . "] Sync failed: " . $e->getMessage() . "\n";
} finally {
    // Always release the lock, even if an exception occurred
    flock($lockFp, LOCK_UN);
    fclose($lockFp);
}

// ─────────────────────────────────────────────────────────────
//  createAlert()
//
//  FIX: Added a 24-hour cooldown so re-resolved alerts don't
//  immediately re-appear on the next sync cycle (which would
//  flood the alert queue every 5 minutes).
// ─────────────────────────────────────────────────────────────
function createAlert(object $db, int $projector_id, string $type, string $severity, string $message): void {
    // Skip if an unresolved alert of this type already exists
    $stmt = $db->prepare(
        "SELECT id FROM alerts
         WHERE projector_id = ? AND type = ? AND resolved = 0"
    );
    $stmt->execute([$projector_id, $type]);
    if ($stmt->fetch()) {
        return;
    }

    // Skip if the same alert type was created or resolved within the last 24 hours
    // This prevents a flood of new alerts every 5 minutes after a technician resolves one
    $cooldownStmt = $db->prepare(
        "SELECT id FROM alerts
         WHERE projector_id = ? AND type = ?
         AND created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)"
    );
    $cooldownStmt->execute([$projector_id, $type]);
    if ($cooldownStmt->fetch()) {
        return;
    }

    $db->prepare(
        "INSERT INTO alerts (projector_id, type, severity, message) VALUES (?, ?, ?, ?)"
    )->execute([$projector_id, $type, $severity, $message]);
}