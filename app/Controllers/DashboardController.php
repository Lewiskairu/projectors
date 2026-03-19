<?php

// app/Controllers/DashboardController.php

class DashboardController extends BaseController {

    public function index() {
        Auth::check();

        try {
            $db = Database::getConnection();
            
            // Get stats for Dashboard widgets
            $stats = [
                'total_projectors' => 0,
                'online' => 0,
                'offline' => 0,
                'critical_alerts' => 0
            ];

            // Total Projectors
            $stmt = $db->query("SELECT COUNT(*) FROM projectors");
            $stats['total_projectors'] = $stmt->fetchColumn();

            // Online / Offline Status
            $stmt = $db->query("SELECT power_status, COUNT(*) as count FROM projectors GROUP BY power_status");
            while ($row = $stmt->fetch()) {
                if ($row['power_status'] === 'offline') {
                    $stats['offline'] += $row['count'];
                } elseif (in_array($row['power_status'], ['on', 'warming', 'cooling'])) {
                    $stats['online'] += $row['count'];
                }
            }

            // Critical Alerts
            $stmt = $db->query("SELECT COUNT(*) FROM alerts WHERE severity = 'Critical' AND resolved = 0");
            $stats['critical_alerts'] = $stmt->fetchColumn();

            // Recent Alerts
            $stmt = $db->query("
                SELECT a.*, p.name as projector_name, p.room
                FROM alerts a 
                LEFT JOIN projectors p ON a.projector_id = p.id 
                WHERE a.resolved = 0 
                ORDER BY a.created_at DESC 
                LIMIT 5
            ");
            $recentAlerts = $stmt->fetchAll();

            // Lamp Usage Trends (Last 7 Days)
            $chartData = [];
            for ($i = 6; $i >= 0; $i--) {
                $date = date('Y-m-d', strtotime("-$i days"));
                $stmt = $db->prepare("
                    SELECT SUM(max_hours) 
                    FROM (
                        SELECT MAX(lamp_hours) as max_hours 
                        FROM telemetry_history 
                        WHERE DATE(recorded_at) = ? 
                        GROUP BY projector_id
                    ) as daily_max
                ");
                $stmt->execute([$date]);
                $val = $stmt->fetchColumn();
                $chartData[] = $val ? (int)$val : 0;
            }

            $this->view('dashboard/index', [
                'title' => 'Dashboard - OptiTrack Pro',
                'stats' => $stats,
                'recentAlerts' => $recentAlerts,
                'chartData' => $chartData,
                'user' => Auth::user(),
                'csrf_token' => $this->getCsrfToken(),
            ]);

        } catch (Exception $e) {
            $this->view('dashboard/index', [
                'title' => 'Dashboard Error',
                'error' => 'Could not load dashboard data: ' . $e->getMessage(),
                'user' => Auth::user(),
                'csrf_token' => $this->getCsrfToken(),
            ]);
        }
    }
}
