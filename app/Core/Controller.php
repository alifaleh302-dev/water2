<?php
class Controller {
    protected function view(string $view, array $data = []): void {
        extract($data);
        $file = APP_PATH . '/Views/' . str_replace('.', '/', $view) . '.php';
        if (!file_exists($file)) {
            http_response_code(404);
            exit("View not found: {$view}");
        }
        require $file;
    }

    protected function layout(string $view, array $data = []): void {
        $data['content_view'] = APP_PATH . '/Views/' . str_replace('.', '/', $view) . '.php';
        extract($data);
        require APP_PATH . '/Views/layout/master.php';
    }

    protected function json(mixed $data, int $code = 200): void {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    protected function redirect(string $url): void {
        header("Location: {$url}");
        exit;
    }

    protected function input(string $key, $default = null): mixed {
        return $_POST[$key] ?? $_GET[$key] ?? $default;
    }

    protected function post(string $key, $default = null): mixed {
        return $_POST[$key] ?? $default;
    }

    protected function get(string $key, $default = null): mixed {
        return $_GET[$key] ?? $default;
    }

    protected function isPost(): bool {
        return $_SERVER['REQUEST_METHOD'] === 'POST';
    }

    protected function isAjax(): bool {
        return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
               strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }
}
