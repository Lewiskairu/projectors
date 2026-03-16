<?php
// app/Controllers/BaseController.php

class BaseController {
    // Basic View Renderer
    protected function view($view, $data = []) {
        extract($data);
        
        $viewFile = __DIR__ . '/../../views/' . $view . '.php';
        if (file_exists($viewFile)) {
            require $viewFile;
        } else {
            die("View $view not found.");
        }
    }

    // JSON response helper for API
    protected function json($data, $status = 200) {
        header('Content-Type: application/json');
        http_response_code($status);
        echo json_encode($data);
        exit;
    }

    // Basic redirect helper
    protected function redirect($url) {
        $baseUrl = defined('BASE_URL') ? BASE_URL : '';
        header("Location: $baseUrl$url");
        exit;
    }
}
