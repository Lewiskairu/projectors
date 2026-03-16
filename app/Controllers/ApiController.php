<?php
// app/Controllers/ApiController.php

class ApiController extends BaseController {

    public function projectorStatus(): void {
        Auth::check();
        try {
            $db   = Database::getConnection();
            $stmt = $db->query(
                "SELECT p.id, p.name, p.room, p.ip_address, p.power_status,
                        p.lamp_hours, p.lamp_life_max, p.error_state, p.last_scanned_at,
                        (SELECT COUNT(*) FROM alerts WHERE projector_id = p.id AND resolved = 0) as active_alerts
                 FROM projectors p
                 ORDER BY p.name ASC"
            );
            $this->json(['status' => 'success', 'data' => $stmt->fetchAll()]);
        } catch (Exception $e) {
            $this->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function projectorPower(array $params): void {
        Auth::checkRole(['Admin', 'Technician']);
        $this->verifyCsrf();

        $id = $params['id'] ?? null;
        if (!$id) {
            $this->json(['status' => 'error', 'message' => 'Missing projector ID'], 400);
        }

        $input  = json_decode(file_get_contents('php://input'), true);
        $action = $input['action'] ?? null;

        if (!in_array($action, ['on', 'off'], true)) {
            $this->json(['status' => 'error', 'message' => 'Invalid action. Use "on" or "off"'], 400);
        }

        try {
            $projector = Projector::find($id);
            if (!$projector) {
                $this->json(['status' => 'error', 'message' => 'Projector not found'], 404);
            }

            $handler = new ProjectorHandler(
                $projector['ip_address'],
                $projector['password'],
                (int) ($_ENV['PJLINK_PORT']    ?? 4352),
                (int) ($_ENV['PJLINK_TIMEOUT'] ?? 2)
            );
            $result = $handler->setPower($action === 'on');

            if ($result['status'] === 'success') {
                $db = Database::getConnection();
                $db->prepare(
                    "INSERT INTO activity_logs (user_id, action, description, ip_address)
                     VALUES (?, 'power_control', ?, ?)"
                )->execute([
                    $_SESSION['user_id'],
                    "Turned projector {$projector['name']} $action via API",
                    $_SERVER['REMOTE_ADDR'] ?? '',
                ]);

                $newStatus = $action === 'on' ? 'warming' : 'cooling';
                Projector::updateTelemetry($projector['id'], $newStatus, $projector['lamp_hours'], $projector['error_state']);

                $this->json(['status' => 'success', 'message' => 'Power command applied successfully.']);
            } else {
                $this->json(['status' => 'error', 'message' => 'Command failed: ' . ($result['message'] ?? '')], 500);
            }
        } catch (Exception $e) {
            $this->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    // FIX: Added missing analyticsData() method.
    // Route GET /api/analytics/data was registered but the method didn't exist —
    // any frontend chart polling this endpoint received a fatal error.
    public function analyticsData(): void {
        Auth::check();
        try {
            $db = Database::getConnection();

            // Daily online count over the last 30 days
            $trend = $db->query(
                "SELECT DATE(recorded_at) as day,
                        SUM(CASE WHEN power_status = 'on' THEN 1 ELSE 0 END) as online,
                        COUNT(DISTINCT projector_id) as total
                 FROM telemetry_history
                 WHERE recorded_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                 GROUP BY DATE(recorded_at)
                 ORDER BY day ASC"
            )->fetchAll();

            // Per-projector lamp usage
            $lamp = $db->query(
                "SELECT name, room, lamp_hours, lamp_life_max,
                        ROUND((lamp_hours / NULLIF(lamp_life_max, 0)) * 100, 1) as pct
                 FROM projectors
                 ORDER BY lamp_hours DESC
                 LIMIT 10"
            )->fetchAll();

            // Current status breakdown
            $statusBreakdown = $db->query(
                "SELECT power_status, COUNT(*) as count FROM projectors GROUP BY power_status"
            )->fetchAll();

            $this->json([
                'status'           => 'success',
                'trend'            => $trend,
                'lamp'             => $lamp,
                'status_breakdown' => $statusBreakdown,
            ]);
        } catch (Exception $e) {
            $this->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    // FIX: Replaced raw SQL string interpolation with a prepared statement.
    // The original query embedded $userId directly into the SQL string, which
    // is a SQL injection risk and a bad pattern to have in the codebase.
    public function unreadAlerts(): void {
        Auth::check();
        try {
            $db   = Database::getConnection();
            $stmt = $db->prepare(
                "SELECT
                    (SELECT COUNT(*) FROM alerts WHERE resolved = 0) +
                    (SELECT COUNT(*) FROM notifications
                     WHERE (user_id = ? OR user_id IS NULL) AND is_read = 0)
                 AS count"
            );
            $stmt->execute([$_SESSION['user_id']]);
            $this->json(['count' => (int) $stmt->fetchColumn()]);
        } catch (Exception $e) {
            $this->json(['count' => 0]);
        }
    }
}