<?php

// app/Controllers/ApiController.php

class ApiController extends BaseController {

    public function projectorStatus() {
        Auth::check();
        
        try {
            $db = Database::getConnection();
            $stmt = $db->query("
                SELECT p.id, p.name, p.room, p.ip_address, p.power_status, 
                       p.lamp_hours, p.lamp_life_max, p.error_state, p.current_input, p.av_mute,
                       (SELECT COUNT(*) FROM alerts WHERE projector_id = p.id AND resolved = 0) as active_alerts
                FROM projectors p
                ORDER BY p.name ASC
            ");
            
            $projectors = $stmt->fetchAll();
            $this->json(['status' => 'success', 'data' => $projectors]);

        } catch (Exception $e) {
             $this->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function projectorPower($params) {
        // Requires Admin or Technician
        Auth::checkRole(['Admin', 'Technician']);

        $id = $params['id'] ?? null;
        if (!$id) {
             $this->json(['status' => 'error', 'message' => 'Missing Projector ID'], 400);
        }

        $input = json_decode(file_get_contents('php://input'), true);
        $action = $input['action'] ?? null; // 'on' or 'off'

        if (!in_array($action, ['on', 'off'])) {
            $this->json(['status' => 'error', 'message' => 'Invalid action. Use "on" or "off"'], 400);
        }

        try {
            $projector = Projector::find($id);
            if (!$projector) {
                $this->json(['status' => 'error', 'message' => 'Projector not found'], 404);
            }

            $handler = new ProjectorHandler($projector['ip_address'], $projector['password'], $_ENV['PJLINK_PORT'] ?? 4352, $_ENV['PJLINK_TIMEOUT'] ?? 2);
            $result = $handler->setPower($action === 'on');

            if ($result['status'] === 'success') {
                // Log action
                $db = Database::getConnection();
                $logStmt = $db->prepare("INSERT INTO activity_logs (user_id, action, description, ip_address) VALUES (?, ?, ?, ?)");
                $logStmt->execute([
                    $_SESSION['user_id'], 
                    'power_control', 
                    "Turned projector {$projector['name']} $action", 
                    $_SERVER['REMOTE_ADDR']
                ]);

                // Update DB state immediately so UI refreshes correctly
                $newStatus = $action === 'on' ? 'warming' : 'cooling'; 
                Projector::updateTelemetry($projector['id'], $newStatus, $projector['lamp_hours'], $projector['error_state']);

                $this->json(['status' => 'success', 'message' => "Power command applied successfully."]);
            } else {
                $this->json(['status' => 'error', 'message' => "Command failed: " . $result['message']], 500);
            }

        } catch (Exception $e) {
            $this->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function unreadAlerts() {
        Auth::check();
        $db = Database::getConnection();
        $userId = (int)$_SESSION['user_id'];
        $stmt = $db->query("SELECT (SELECT COUNT(*) FROM alerts WHERE resolved = 0) + (SELECT COUNT(*) FROM notifications WHERE (user_id = {$userId} OR user_id IS NULL) AND is_read = 0) as count");
        $count = $stmt->fetchColumn();
        $this->json(['count' => (int)$count]);
    }
}
