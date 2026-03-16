<?php
// app/Controllers/AlertController.php

class AlertController extends BaseController {

    public function index() {
        Auth::check();
        $db = Database::getConnection();
        $filter = $_GET['filter'] ?? 'unresolved';
        $whereClause = $filter === 'all' ? '' : 'WHERE a.resolved = 0';
        $stmt = $db->query("
            SELECT a.*, p.name as projector_name, p.room
            FROM alerts a
            LEFT JOIN projectors p ON a.projector_id = p.id
            $whereClause
            ORDER BY a.created_at DESC
        ");
        $alerts = $stmt->fetchAll();
        $this->view('alerts/index', [
            'title'   => 'Alerts Center',
            'alerts'  => $alerts,
            'filter'  => $filter,
            'user'    => Auth::user()
        ]);
    }

    public function settings() {
        Auth::checkRole(['Admin']);
        $db = Database::getConnection();
        $stmt = $db->query("SELECT setting_key, setting_value FROM system_settings");
        $settings = [];
        while ($row = $stmt->fetch()) $settings[$row['setting_key']] = $row['setting_value'];
        $this->view('alerts/settings', ['title' => 'Alert Settings', 'settings' => $settings, 'user' => Auth::user()]);
    }

    public function resolve($params) {
        Auth::checkRole(['Admin', 'Technician']);
        $id = $params['id'];
        $db = Database::getConnection();
        $db->prepare("UPDATE alerts SET resolved = 1, resolved_at = NOW() WHERE id = ?")->execute([$id]);
        $this->json(['status' => 'success']);
    }
}
