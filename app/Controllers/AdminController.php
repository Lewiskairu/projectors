<?php
// app/Controllers/AdminController.php

class AdminController extends BaseController {

    public function system() {
        Auth::checkRole(['Admin']);
        $db = Database::getConnection();
        // Basic health data
        $data = [
            'total_projectors' => $db->query("SELECT COUNT(*) FROM projectors")->fetchColumn(),
            'total_alerts'     => $db->query("SELECT COUNT(*) FROM alerts WHERE resolved=0")->fetchColumn(),
            'total_users'      => $db->query("SELECT COUNT(*) FROM users WHERE active=1")->fetchColumn(),
            'total_logs'       => $db->query("SELECT COUNT(*) FROM activity_logs")->fetchColumn(),
        ];
        $this->view('admin/system', ['title' => 'System Status', 'data' => $data, 'user' => Auth::user()]);
    }

    public function server() {
        Auth::checkRole(['Admin']);
        $info = [
            'php_version'  => phpversion(),
            'server_os'    => PHP_OS,
            'memory_limit' => ini_get('memory_limit'),
            'memory_used'  => round(memory_get_usage(true) / 1024 / 1024, 2) . ' MB',
            'server_time'  => date('Y-m-d H:i:s'),
            'extensions'   => implode(', ', ['pdo', 'pdo_mysql', 'json', 'sockets']),
        ];
        $this->view('admin/server', ['title' => 'Server Health', 'info' => $info, 'user' => Auth::user()]);
    }

    public function apiKeys() {
        Auth::checkRole(['Admin']);
        $this->view('admin/api_keys', ['title' => 'API Keys', 'user' => Auth::user()]);
    }
}
