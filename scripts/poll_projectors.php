<?php
// scripts/poll_projectors.php
// This script polls all projectors via PJLink and updates their status in the database.
// Intended to be run via cron (Linux) or Task Scheduler (Windows) every minute.

define('ROOT_PATH', dirname(__DIR__));
require_once ROOT_PATH . '/app/DotEnv.php';
DotEnv::load(ROOT_PATH . '/.env');

require_once ROOT_PATH . '/app/Database.php';
require_once ROOT_PATH . '/app/Services/PJLink.php';
require_once ROOT_PATH . '/app/Models/Projector.php';

$db = Database::getConnection();
$projectors = Projector::all();

echo "Starting OptiTrack Pro Polling Service at " . date('Y-m-d H:i:s') . "\n";
echo "Found " . count($projectors) . " projectors configured.\n\n";

foreach ($projectors as $p) {
    echo "Polling {$p['name']} ({$p['ip_address']})... ";
    
    if (empty($p['ip_address'])) {
        echo "SKIPPED (No IP)\n";
        continue;
    }

    try {
        $pjlink = new PJLink($p['ip_address'], $p['password'] ?? '', 4352, 2); // 2 second timeout
        
        // 1. Get Power Status (%1POWR ?)
        // 0=Off, 1=On, 2=Cooling, 3=Warming
        $powerResp = $pjlink->sendCommand('%1POWR ?');
        $powerStatus = 'error';
        if (strpos($powerResp, '%1POWR=') !== false) {
            $val = trim(explode('=', $powerResp)[1]);
            if ($val === '0')     $powerStatus = 'offline';
            elseif ($val === '1') $powerStatus = 'on';
            elseif ($val === '2') $powerStatus = 'cooling';
            elseif ($val === '3') $powerStatus = 'warming';
        }

        // 2. Get Lamp Status (%1LAMP ?)
        // Format: Hours 1, On/Off 1, Hours 2, On/Off 2 etc. "1500 1"
        $lampResp = $pjlink->sendCommand('%1LAMP ?');
        $lampHours = $p['lamp_hours'];
        if (strpos($lampResp, '%1LAMP=') !== false) {
            $parts = explode(' ', trim(explode('=', $lampResp)[1]));
            if (isset($parts[0]) && is_numeric($parts[0])) {
                $lampHours = (int)$parts[0];
            }
        }

        // 3. Get Error Status (%1ERST ?)
        // Format: Fan, Lamp, Temp, Cover, Filter, Other (0=OK, 1=Warning, 2=Error) "000000"
        $errResp = $pjlink->sendCommand('%1ERST ?');
        $errorState = 'OK';
        if (strpos($errResp, '%1ERST=') !== false) {
            $errorState = trim(explode('=', $errResp)[1]);
        }

        // Update database
        Projector::updateTelemetry($p['id'], $powerStatus, $lampHours, $errorState);
        
        echo "SUCCESS (Power: $powerStatus, Lamp: $lampHours, ERR: $errorState)\n";

    } catch (Exception $e) {
        $msg = $e->getMessage();
        echo "FAILED ($msg)\n";
        
        // If connection failed, mark as offline/error but preserve last known lamp hours
        Projector::updateTelemetry($p['id'], 'error', $p['lamp_hours'], 'TIMEOUT');
    }
}

echo "\nPolling complete at " . date('Y-m-d H:i:s') . "\n";
