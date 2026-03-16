<?php
// app/Controllers/AutomationController.php

class AutomationController extends BaseController {

    public function index(): void {
        Auth::checkRole(['Admin', 'Technician']);
        $db   = Database::getConnection();
        $rows = $db->query("SELECT setting_key, setting_value FROM system_settings")->fetchAll();
        $settings = [];
        foreach ($rows as $row) $settings[$row['setting_key']] = $row['setting_value'];

        $this->view('automation/index', [
            'title'      => 'Automation',
            'settings'   => $settings,
            'user'       => Auth::user(),
            'csrf_token' => $this->getCsrfToken(),
        ]);
    }

    // FIX: Added missing save() method.
    // The automation page had no POST handler — toggling night shutdown or
    // changing the shutdown time from the UI did nothing.
    public function save(): void {
        Auth::checkRole(['Admin']);
        $this->verifyCsrf();

        $db = Database::getConnection();
        $save = function(string $key, mixed $value) use ($db): void {
            $db->prepare(
                "INSERT INTO system_settings (setting_key, setting_value)
                 VALUES (?, ?)
                 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)"
            )->execute([$key, $value]);
        };

        $save('night_shutdown_enabled', isset($_POST['night_shutdown_enabled']) ? '1' : '0');
        $save('shutdown_time',          trim($_POST['shutdown_time'] ?? '22:00'));
        $save('monitoring_interval',    (int) ($_POST['monitoring_interval'] ?? 5));

        $this->redirect('/automation');
    }
}