<?php
// app/Controllers/SettingsController.php

class SettingsController extends BaseController {

    private function getSettings(): array {
        $db   = Database::getConnection();
        $rows = $db->query("SELECT setting_key, setting_value FROM system_settings")->fetchAll();
        $s    = [];
        foreach ($rows as $row) $s[$row['setting_key']] = $row['setting_value'];
        return $s;
    }

    private function saveSetting(string $key, mixed $value): void {
        $db = Database::getConnection();
        $db->prepare(
            "INSERT INTO system_settings (setting_key, setting_value)
             VALUES (?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)"
        )->execute([$key, $value]);
    }

    public function index(): void {
        Auth::checkRole(['Admin']);
        $this->view('settings/index', [
            'title'      => 'General Settings',
            'settings'   => $this->getSettings(),
            'user'       => Auth::user(),
            'csrf_token' => $this->getCsrfToken(),
        ]);
    }

    public function save(): void {
        Auth::checkRole(['Admin']);
        $this->verifyCsrf();

        $this->saveSetting('system_name',          trim($_POST['system_name'] ?? 'OptiTrack Pro'));
        $this->saveSetting('monitoring_interval',  (int) ($_POST['monitoring_interval'] ?? 5));
        $this->redirect('/settings');
    }

    public function network(): void {
        Auth::checkRole(['Admin']);
        $this->view('settings/network', [
            'title'      => 'Network Settings',
            'settings'   => $this->getSettings(),
            'user'       => Auth::user(),
            'csrf_token' => $this->getCsrfToken(),
        ]);
    }

    public function saveNetwork(): void {
        Auth::checkRole(['Admin']);
        $this->verifyCsrf();

        // Save PJLink network settings
        $this->saveSetting('pjlink_port',    (int) ($_POST['pjlink_port']    ?? 4352));
        $this->saveSetting('pjlink_timeout', (int) ($_POST['pjlink_timeout'] ?? 2));
        $this->redirect('/settings/network');
    }

    public function automation(): void {
        Auth::checkRole(['Admin']);
        $this->view('settings/automation', [
            'title'      => 'Automation Settings',
            'settings'   => $this->getSettings(),
            'user'       => Auth::user(),
            'csrf_token' => $this->getCsrfToken(),
        ]);
    }

    public function saveAutomation(): void {
        Auth::checkRole(['Admin']);
        $this->verifyCsrf();

        $this->saveSetting('night_shutdown_enabled', isset($_POST['night_shutdown_enabled']) ? '1' : '0');
        $this->saveSetting('shutdown_time',          trim($_POST['shutdown_time'] ?? '22:00'));
        $this->redirect('/settings/automation');
    }

    public function email(): void {
        Auth::checkRole(['Admin']);
        $this->view('settings/email', [
            'title'      => 'Email Settings',
            'settings'   => $this->getSettings(),
            'user'       => Auth::user(),
            'csrf_token' => $this->getCsrfToken(),
        ]);
    }

    public function saveEmail(): void {
        Auth::checkRole(['Admin']);
        $this->verifyCsrf();

        foreach (['smtp_host', 'smtp_port', 'smtp_user'] as $key) {
            $this->saveSetting($key, trim($_POST[$key] ?? ''));
        }
        // Only update smtp_pass if a new value was provided — blank means keep existing
        if (!empty($_POST['smtp_pass'])) {
            $this->saveSetting('smtp_pass', $_POST['smtp_pass']);
        }
        $this->redirect('/settings/email');
    }
}