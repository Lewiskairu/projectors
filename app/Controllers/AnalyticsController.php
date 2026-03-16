<?php
// app/Controllers/AnalyticsController.php

class AnalyticsController extends BaseController {

    public function index() {
        Auth::check();
        $db = Database::getConnection();

        // Projector counts by status
        $stmt = $db->query("SELECT power_status, COUNT(*) as count FROM projectors GROUP BY power_status");
        $statusCounts = [];
        while ($row = $stmt->fetch()) $statusCounts[$row['power_status']] = $row['count'];

        // Top 5 projectors by lamp hours
        $stmt = $db->query("SELECT name, room, lamp_hours, lamp_life_max FROM projectors ORDER BY lamp_hours DESC LIMIT 5");
        $topLampUsage = $stmt->fetchAll();

        // Total alerts in last 30 days by day
        $stmt = $db->query("
            SELECT DATE(created_at) as day, COUNT(*) as count
            FROM alerts
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            GROUP BY DATE(created_at)
            ORDER BY day ASC
        ");
        $alertTrend = $stmt->fetchAll();

        // Uptime stats (projectors that responded in last scan)
        $stmt = $db->query("
            SELECT 
                SUM(CASE WHEN power_status IN ('on','warming','cooling') THEN 1 ELSE 0 END) as online_count,
                COUNT(*) as total
            FROM projectors WHERE last_scanned_at IS NOT NULL
        ");
        $uptime = $stmt->fetch();

        $this->view('analytics/index', [
            'title'        => 'Analytics',
            'statusCounts' => $statusCounts,
            'topLampUsage' => $topLampUsage,
            'alertTrend'   => $alertTrend,
            'uptime'       => $uptime,
            'user'         => Auth::user()
        ]);
    }
}
