<?php
// app/Controllers/AlertController.php

class AlertController extends BaseController {

    public function index(): void {
        Auth::check();
        $db = Database::getConnection();

        // FIX: Never interpolate user input into a query string.
        // Use a boolean flag to decide which SQL to run instead.
        $showAll = ($_GET['filter'] ?? '') === 'all';
        $sql = "SELECT a.*, p.name as projector_name, p.room
                FROM alerts a
                LEFT JOIN projectors p ON a.projector_id = p.id"
             . ($showAll ? '' : ' WHERE a.resolved = 0')
             . " ORDER BY a.created_at DESC";

        $alerts = $db->query($sql)->fetchAll();

        $this->view('alerts/index', [
            'title'      => 'Alerts Center',
            'alerts'     => $alerts,
            'filter'     => $showAll ? 'all' : 'unresolved',
            'user'       => Auth::user(),
            'csrf_token' => $this->getCsrfToken(),
        ]);
    }

    public function settings(): void {
        Auth::checkRole(['Admin']);
        $db   = Database::getConnection();
        $rows = $db->query("SELECT setting_key, setting_value FROM system_settings")->fetchAll();
        $settings = [];
        foreach ($rows as $row) $settings[$row['setting_key']] = $row['setting_value'];

        $this->view('alerts/settings', [
            'title'      => 'Alert Settings',
            'settings'   => $settings,
            'user'       => Auth::user(),
            'csrf_token' => $this->getCsrfToken(),
        ]);
    }

    // FIX: Added the missing POST handler for the alert settings form.
    // Previously GET /alerts/settings existed but POST had no route or method —
    // any changes made in the settings form were silently discarded.
    public function saveSettings(): void {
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

        // Save whichever alert-related settings your form provides
        $save('alert_email_enabled',   isset($_POST['alert_email_enabled']) ? '1' : '0');
        $save('alert_email_recipient', trim($_POST['alert_email_recipient'] ?? ''));
        $save('alert_on_offline',      isset($_POST['alert_on_offline'])    ? '1' : '0');
        $save('alert_on_overheat',     isset($_POST['alert_on_overheat'])   ? '1' : '0');
        $save('alert_on_lamp',         isset($_POST['alert_on_lamp'])       ? '1' : '0');

        $this->redirect('/alerts/settings');
    }

    public function resolve(array $params): void {
        Auth::checkRole(['Admin', 'Technician']);
        $this->verifyCsrf();

        $id = $params['id'];
        $db = Database::getConnection();
        $db->prepare("UPDATE alerts SET resolved = 1, resolved_at = NOW() WHERE id = ?")->execute([$id]);
        $this->json(['status' => 'success']);
    }
}