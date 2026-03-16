<?php
// app/Controllers/LogController.php

class LogController extends BaseController {

    public function activity() {
        Auth::checkRole(['Admin', 'Technician']);
        $db = Database::getConnection();
        $stmt = $db->query("
            SELECT al.*, u.username
            FROM activity_logs al
            LEFT JOIN users u ON al.user_id = u.id
            ORDER BY al.created_at DESC
            LIMIT 200
        ");
        $logs = $stmt->fetchAll();
        $this->view('logs/activity', ['title' => 'Activity Logs', 'logs' => $logs, 'user' => Auth::user()]);
    }

    public function devices() {
        Auth::checkRole(['Admin', 'Technician']);
        $db = Database::getConnection();
        $stmt = $db->query("
            SELECT th.*, p.name as projector_name, p.room
            FROM telemetry_history th
            LEFT JOIN projectors p ON th.projector_id = p.id
            ORDER BY th.recorded_at DESC
            LIMIT 500
        ");
        $logs = $stmt->fetchAll();
        $this->view('logs/devices', ['title' => 'Device Logs', 'logs' => $logs, 'user' => Auth::user()]);
    }

    public function login() {
        Auth::checkRole(['Admin']);
        $db = Database::getConnection();
        $stmt = $db->query("
            SELECT ll.*, u.username as resolved_username
            FROM login_logs ll
            LEFT JOIN users u ON ll.user_id = u.id
            ORDER BY ll.created_at DESC
            LIMIT 200
        ");
        $logs = $stmt->fetchAll();
        $this->view('logs/login', ['title' => 'Login Logs', 'logs' => $logs, 'user' => Auth::user()]);
    }
}
