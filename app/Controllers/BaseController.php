<?php
// app/Controllers/BaseController.php

class BaseController {

    // ── View renderer ─────────────────────────────────────────
    protected function view(string $view, array $data = []): void {
        extract($data);
        $viewFile = ROOT_PATH . '/views/' . $view . '.php';
        if (file_exists($viewFile)) {
            require $viewFile;
        } else {
            die("View '$view' not found.");
        }
    }

    // ── JSON response ─────────────────────────────────────────
    protected function json(mixed $data, int $status = 200): void {
        header('Content-Type: application/json');
        http_response_code($status);
        echo json_encode($data);
        exit;
    }

    // ── Redirect ──────────────────────────────────────────────
    protected function redirect(string $url): void {
        $baseUrl = defined('BASE_URL') ? BASE_URL : '';
        header("Location: $baseUrl$url");
        exit;
    }

    // ── CSRF helpers ──────────────────────────────────────────
    // Centralised here so every controller inherits them.
    // Previously duplicated in AuthController and ProjectorController —
    // those copies can now be removed.

    protected function getCsrfToken(): string {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    protected function verifyCsrf(): void {
        $submitted = $_POST['csrf_token'] ?? '';
        if (!hash_equals($_SESSION['csrf_token'] ?? '', $submitted)) {
            http_response_code(403);
            die('Invalid or missing CSRF token. Please go back and try again.');
        }
        // Rotate after each successful use
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}