<?php
// scripts/cron_sync.php

// This script should be run via cron, e.g., every 5 minutes
// */5 * * * * cd /path/to/projectors/scripts && php cron_sync.php

require_once __DIR__ . '/../app/DotEnv.php';
require_once __DIR__ . '/../app/Database.php';
require_once __DIR__ . '/../app/Models/Projector.php';
require_once __DIR__ . '/../app/Services/ProjectorHandler.php';

DotEnv::load(__DIR__ . '/../.env');

echo "Starting OptiTrack Pro Sync...\n";

try {
    $db = Database::getConnection();
    
    // Check if within working hours for theft detection
    // and if night shutdown is enabled
    $settingsStmt = $db->query("SELECT setting_key, setting_value FROM system_settings");
    $settings = [];
    while ($row = $settingsStmt->fetch()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }

    $now = new DateTime();
    $currentTime = $now->format('H:i');
    $nightShutdownEnabled = ($settings['night_shutdown_enabled'] ?? '0') === '1';
    $shutdownTime = $settings['shutdown_time'] ?? '22:00';
    
    $isShutdownTime = $nightShutdownEnabled && ($currentTime === $shutdownTime || $currentTime === date('H:i', strtotime($shutdownTime . ' +1 minute')));

    $projectors = Projector::all();
    
    foreach ($projectors as $p) {
        echo "Scanning projector ID {$p['id']} ({$p['ip_address']})...\n";
        
        $handler = new ProjectorHandler($p['ip_address'], $p['password'], $_ENV['PJLINK_PORT'] ?? 4352, $_ENV['PJLINK_TIMEOUT'] ?? 2);
        
        $powerStatus = $handler->getPowerStatus();
        $lampHours = 0;
        $errors = null;

        if ($powerStatus !== 'offline') {
            $lampHours = $handler->getLampHours();
            $errors = $handler->getErrors();
            
            // Automation: Night Shutdown
            if ($isShutdownTime && in_array($powerStatus, ['on', 'warming'])) {
                echo " Executing night shutdown for ID {$p['id']}\n";
                $handler->setPower(false);
                $powerStatus = 'cooling'; // Assume it started cooling
            }
        }

        // Update Database
        Projector::updateTelemetry($p['id'], $powerStatus, $lampHours, $errors);

        // Alert Generation Logic
        // 1. Offline Alert
        if ($powerStatus === 'offline' && $p['power_status'] !== 'offline') {
            createAlert($db, $p['id'], 'offline', 'Warning', "Projector {$p['name']} went offline.");
        }
        
        // 2. Lamp Warning/Critical
        if ($lampHours > 0 && $p['lamp_life_max'] > 0) {
            $percentage = ($lampHours / $p['lamp_life_max']) * 100;
            if ($percentage >= 90) {
                createAlert($db, $p['id'], 'lamp_critical', 'Critical', "Lamp is at " . round($percentage) . "% of max life.");
            } elseif ($percentage >= 70) {
                createAlert($db, $p['id'], 'lamp_warning', 'Warning', "Lamp is at " . round($percentage) . "% of max life.");
            }
        }

        // 3. Hardware Errors (if error string isn't '000000' or similar ok state)
        if ($errors && $errors !== '000000' && $errors !== 'OK') {
             createAlert($db, $p['id'], 'hardware_error', 'Critical', "Projector reported hardware error state: $errors");
        }
        
        echo " Status: $powerStatus, Lamp: $lampHours hrs\n";
    }

    echo "Sync complete.\n";

} catch (Exception $e) {
    echo "Sync Failed: " . $e->getMessage() . "\n";
}

function createAlert($db, $projector_id, $type, $severity, $message) {
    // Check if an unresolved alert of this type already exists for this projector
    $stmt = $db->prepare("SELECT id FROM alerts WHERE projector_id = ? AND type = ? AND resolved = 0");
    $stmt->execute([$projector_id, $type]);
    if (!$stmt->fetch()) {
        $insert = $db->prepare("INSERT INTO alerts (projector_id, type, severity, message) VALUES (?, ?, ?, ?)");
        $insert->execute([$projector_id, $type, $severity, $message]);
    }
}
