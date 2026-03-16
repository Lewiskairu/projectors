<?php
// app/Controllers/MonitorController.php

class MonitorController extends BaseController {

    public function index() {
        Auth::check();
        $db = Database::getConnection();
        $stmt = $db->query("SELECT id, name, room, ip_address, power_status, lamp_hours, lamp_life_max, error_state, last_scanned_at FROM projectors ORDER BY room ASC");
        $projectors = $stmt->fetchAll();
        $this->view('monitor/index', ['title' => 'Live Monitor', 'projectors' => $projectors, 'user' => Auth::user()]);
    }
}
