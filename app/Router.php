<?php

// Custom Simple Router for OptiTrack Pro

class Router {
    private array $routes = [];

    public function get($path, $callback) {
        $this->routes['GET'][$path] = $callback;
    }

    public function post($path, $callback) {
        $this->routes['POST'][$path] = $callback;
    }

    public function delete($path, $callback) {
        $this->routes['DELETE'][$path] = $callback;
    }

    public function put($path, $callback) {
        $this->routes['PUT'][$path] = $callback;
    }

    public function resolve() {
        $method = $_SERVER['REQUEST_METHOD'];

        // Handle method override for forms
        if ($method === 'POST' && isset($_POST['_method'])) {
            $method = strtoupper($_POST['_method']);
        }

        // Get the raw URI path
        $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

        // Strip BASE_URL prefix (e.g. /projectors) from the URI
        $base = defined('BASE_URL') ? BASE_URL : '';
        if ($base !== '' && strpos($uri, $base) === 0) {
            $uri = substr($uri, strlen($base));
        }

        // Normalize
        if ($uri !== '/') {
            $uri = rtrim($uri, '/');
        }
        if ($uri === '' || $uri === false) {
            $uri = '/';
        }

        $callback = null;
        $params   = [];

        if (isset($this->routes[$method])) {
            foreach ($this->routes[$method] as $route => $handler) {
                // Convert {param} placeholders to named regex groups
                $pattern = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '(?P<\1>[a-zA-Z0-9_-]+)', $route);
                $pattern = "#^" . $pattern . "$#";

                if (preg_match($pattern, $uri, $matches)) {
                    $callback = $handler;
                    foreach ($matches as $key => $value) {
                        if (is_string($key)) {
                            $params[$key] = $value;
                        }
                    }
                    break;
                }
            }
        }

        if ($callback) {
            if (is_array($callback)) {
                $controller = new $callback[0]();
                $methodName = $callback[1];
                call_user_func_array([$controller, $methodName], [$params]);
            } else {
                call_user_func($callback, $params);
            }
        } else {
            http_response_code(404);
            require ROOT_PATH . '/views/partials/404.php';
        }
    }
}
