<?php
// app/Controllers/AutomationController.php

class AutomationController extends BaseController {

    public function index() {
        Auth::checkRole(['Admin', 'Technician']);
        $db = Database::getConnection();
        $rows = $db->query("SELECT setting_key, setting_value FROM system_settings")->fetchAll();
        $settings = [];
        foreach ($rows as $row) $settings[$row['setting_key']] = $row['setting_value'];
        $this->view('automation/index', ['title' => 'Automation', 'settings' => $settings, 'user' => Auth::user()]);
    }
}
