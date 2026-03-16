<?php
// app/Controllers/BaseController.php

class BaseController {

    // ── View renderer ─────────────────────────────────────────
    protected function view($view, $data = []) {
        extract($data);
        $viewFile = ROOT_PATH . '/views/' . $view . '.php';
        if (file_exists($viewFile)) {
            require $viewFile;
        } else {
            die("View '$view' not found.");
        }
    }

    // ── JSON response ─────────────────────────────────────────
    protected function json($data, $status = 200) {
        header('Content-Type: application/json');
        http_response_code($status);
        echo json_encode($data);
        exit;
    }

    // ── Redirect ──────────────────────────────────────────────
    protected function redirect($url) {
        $baseUrl = defined('BASE_URL') ? BASE_URL : '';
        header("Location: $baseUrl$url");
        exit;
    }

    // ── CSRF helpers ──────────────────────────────────────────
    // Defined here ONCE. All child controllers inherit these as protected.
    // Do NOT redefine getCsrfToken() or verifyCsrf() in any child class.

    protected function getCsrfToken() {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    protected function verifyCsrf() {
        $submitted = $_POST['csrf_token'] ?? '';
        if (!hash_equals($_SESSION['csrf_token'] ?? '', $submitted)) {
            http_response_code(403);
            die('Invalid or missing CSRF token. Please go back and try again.');
        }
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}