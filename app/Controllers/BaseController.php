<?php
class BaseController {

    protected function view($view, $data = []) {
        extract($data);
        $viewFile = ROOT_PATH . '/views/' . $view . '.php';
        if (file_exists($viewFile)) {
            require $viewFile;
        } else {
            die("View '$view' not found.");
        }
    }

    protected function json($data, $status = 200) {
        header('Content-Type: application/json');
        http_response_code($status);
        echo json_encode($data);
        exit;
    }

    protected function redirect($url) {
        $baseUrl = defined('BASE_URL') ? BASE_URL : '';
        header("Location: $baseUrl$url");
        exit;
    }

    protected function getCsrfToken() {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    protected function verifyCsrf() {
        $submitted = $_POST['csrf_token'] ?? '';
        $valid     = hash_equals($_SESSION['csrf_token'] ?? '', $submitted);

        if (!$valid) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            if ($this->wantsJson()) {
                $this->json([
                    'error' => 'Invalid or missing CSRF token. Please refresh the page and try again.',
                ], 403);
            }

            http_response_code(403);
            die('Invalid or missing CSRF token. Please go back and try again.');
        }
    }

    protected function wantsJson(): bool {
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        if (stripos($accept, 'application/json') !== false) {
            return true;
        }

        $requestedWith = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
        if (strcasecmp($requestedWith, 'XMLHttpRequest') === 0) {
            return true;
        }

        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        if (stripos($contentType, 'application/json') === 0) {
            return true;
        }

        return false;
    }
}