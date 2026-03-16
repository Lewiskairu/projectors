<?php
// app/Controllers/SettingsController.php

class SettingsController extends BaseController {

    private function getSettings() {
        $db = Database::getConnection();
        $rows = $db->query("SELECT setting_key, setting_value FROM system_settings")->fetchAll();
        $s = [];
        foreach ($rows as $row) $s[$row['setting_key']] = $row['setting_value'];
        return $s;
    }

    private function saveSetting($key, $value) {
        $db = Database::getConnection();
        $db->prepare("INSERT INTO system_settings (setting_key, setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=?")->execute([$key, $value, $value]);
    }

    public function index() {
        Auth::checkRole(['Admin']);
        $settings = $this->getSettings();
        $this->view('settings/index', ['title' => 'General Settings', 'settings' => $settings, 'user' => Auth::user()]);
    }

    public function save() {
        Auth::checkRole(['Admin']);
        $this->saveSetting('system_name', $_POST['system_name'] ?? 'OptiTrack Pro');
        $this->saveSetting('monitoring_interval', $_POST['monitoring_interval'] ?? '5');
        $this->redirect('/settings');
    }

    public function network() {
        Auth::checkRole(['Admin']);
        $settings = $this->getSettings();
        $this->view('settings/network', ['title' => 'Network Settings', 'settings' => $settings, 'user' => Auth::user()]);
    }

    public function saveNetwork() {
        Auth::checkRole(['Admin']);
        // Save PJLink-related network settings if added to settings table
        $this->redirect('/settings/network');
    }

    public function automation() {
        Auth::checkRole(['Admin']);
        $settings = $this->getSettings();
        $this->view('settings/automation', ['title' => 'Automation Settings', 'settings' => $settings, 'user' => Auth::user()]);
    }

    public function saveAutomation() {
        Auth::checkRole(['Admin']);
        $this->saveSetting('night_shutdown_enabled', isset($_POST['night_shutdown_enabled']) ? '1' : '0');
        $this->saveSetting('shutdown_time', $_POST['shutdown_time'] ?? '22:00');
        $this->redirect('/settings/automation');
    }

    public function email() {
        Auth::checkRole(['Admin']);
        $settings = $this->getSettings();
        $this->view('settings/email', ['title' => 'Email Settings', 'settings' => $settings, 'user' => Auth::user()]);
    }

    public function saveEmail() {
        Auth::checkRole(['Admin']);
        foreach (['smtp_host', 'smtp_port', 'smtp_user', 'smtp_pass'] as $key) {
            $this->saveSetting($key, $_POST[$key] ?? '');
        }
        $this->redirect('/settings/email');
    }
}
