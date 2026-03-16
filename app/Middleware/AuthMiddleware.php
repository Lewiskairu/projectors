<?php

// app/Middleware/AuthMiddleware.php

class Auth {
    public static function check() {
        if (!isset($_SESSION['user_id'])) {
            $baseUrl = defined('BASE_URL') ? BASE_URL : '';
            header("Location: $baseUrl/login");
            exit;
        }
    }

    public static function checkRole($roles) {
        self::check();
        $userRole = $_SESSION['user_role'] ?? 'Viewer';
        if (!in_array($userRole, (array)$roles)) {
            http_response_code(403);
            die("403 Forbidden - Insufficient Permissions");
        }
    }

    public static function user() {
        return isset($_SESSION['user_id']) ? [
            'id' => $_SESSION['user_id'],
            'username' => $_SESSION['username'],
            'role' => $_SESSION['user_role']
        ] : null;
    }
}
