<?php
// app/Controllers/AdminController.php

class AdminController extends BaseController {

    public function system(): void {
        Auth::checkRole(['Admin']);
        $db   = Database::getConnection();
        $data = [
            'total_projectors' => $db->query("SELECT COUNT(*) FROM projectors")->fetchColumn(),
            'total_alerts'     => $db->query("SELECT COUNT(*) FROM alerts WHERE resolved = 0")->fetchColumn(),
            'total_users'      => $db->query("SELECT COUNT(*) FROM users WHERE active = 1")->fetchColumn(),
            'total_logs'       => $db->query("SELECT COUNT(*) FROM activity_logs")->fetchColumn(),
        ];
        $this->view('admin/system', [
            'title' => 'System Status',
            'data'  => $data,
            'user'  => Auth::user(),
        ]);
    }

    public function server(): void {
        Auth::checkRole(['Admin']);
        $info = [
            'php_version'  => phpversion(),
            'server_os'    => PHP_OS,
            'memory_limit' => ini_get('memory_limit'),
            'memory_used'  => round(memory_get_usage(true) / 1024 / 1024, 2) . ' MB',
            'server_time'  => date('Y-m-d H:i:s'),
            'extensions'   => implode(', ', ['pdo', 'pdo_mysql', 'json', 'sockets']),
        ];
        $this->view('admin/server', [
            'title' => 'Server Health',
            'info'  => $info,
            'user'  => Auth::user(),
        ]);
    }

    public function apiKeys(): void {
        Auth::checkRole(['Admin']);
        $db   = Database::getConnection();

        // Ensure api_keys table exists before querying
        $keys = [];
        try {
            $keys = $db->query(
                "SELECT id, name, key_prefix, created_at, last_used_at, active
                 FROM api_keys ORDER BY created_at DESC"
            )->fetchAll();
        } catch (Exception $e) {
            // Table may not exist yet — show empty state
        }

        $this->view('admin/api_keys', [
            'title'      => 'API Keys',
            'keys'       => $keys,
            'user'       => Auth::user(),
            'csrf_token' => $this->getCsrfToken(),
        ]);
    }

    // FIX: Added missing POST handler for API key management.
    // Previously GET /admin/api-keys showed keys but there was no way to create or revoke them.
    public function saveApiKey(): void {
        Auth::checkRole(['Admin']);
        $this->verifyCsrf();

        $action = $_POST['action'] ?? '';
        $db     = Database::getConnection();

        if ($action === 'create') {
            $name      = trim($_POST['name'] ?? 'Unnamed Key');
            $rawKey    = bin2hex(random_bytes(32));          // 64-char hex key
            $keyHash   = password_hash($rawKey, PASSWORD_BCRYPT);
            $keyPrefix = substr($rawKey, 0, 8);              // First 8 chars shown in UI

            $db->prepare(
                "INSERT INTO api_keys (name, key_hash, key_prefix) VALUES (?, ?, ?)"
            )->execute([$name, $keyHash, $keyPrefix]);

            // Show the full key once — it will never be shown again
            $this->view('admin/api_keys', [
                'title'      => 'API Keys',
                'keys'       => $db->query("SELECT id, name, key_prefix, created_at, last_used_at, active FROM api_keys ORDER BY created_at DESC")->fetchAll(),
                'user'       => Auth::user(),
                'new_key'    => $rawKey,  // Displayed once in the view
                'success'    => 'API key created. Copy it now — it will not be shown again.',
                'csrf_token' => $this->getCsrfToken(),
            ]);
            return;
        }

        if ($action === 'revoke' && !empty($_POST['key_id'])) {
            $db->prepare("UPDATE api_keys SET active = 0 WHERE id = ?")->execute([(int) $_POST['key_id']]);
        }

        if ($action === 'delete' && !empty($_POST['key_id'])) {
            $db->prepare("DELETE FROM api_keys WHERE id = ?")->execute([(int) $_POST['key_id']]);
        }

        $this->redirect('/admin/api-keys');
    }
}