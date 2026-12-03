<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Router — front controller sederhana.
 * Mendukung GET dan POST. Parameter dikirim lewat query string (?id=1).
 */
class Router
{
    /** @var array<string, array<string, string>> */
    private array $routes = [];

    public function get(string $path, string $handler): void
    {
        $this->routes['GET'][$path] = $handler;
    }

    public function post(string $path, string $handler): void
    {
        $this->routes['POST'][$path] = $handler;
    }

    public function dispatch(): void
    {
        $method = $_SERVER['REQUEST_METHOD'];
        $uri    = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

        // Hapus base path agar berjalan baik di subfolder (misal /simlab/public)
        $scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
        if ($scriptDir !== '' && str_starts_with($uri, $scriptDir)) {
            $uri = substr($uri, strlen($scriptDir));
        }
        $uri = '/' . ltrim($uri, '/');
        $uri = rtrim($uri, '/') ?: '/';

        // POST override via _method (untuk kompatibilitas form HTML)
        if ($method === 'POST' && isset($_POST['_method'])) {
            $method = strtoupper($_POST['_method']);
        }

        $handler = $this->routes[$method][$uri] ?? null;

        if ($handler === null) {
            $this->notFound();
            return;
        }

        [$controllerName, $action] = explode('@', $handler, 2);
        $fqcn = "App\\Controllers\\{$controllerName}";

        if (!class_exists($fqcn)) {
            $this->notFound();
            return;
        }

        $controller = new $fqcn();

        if (!method_exists($controller, $action)) {
            $this->notFound();
            return;
        }

        $controller->$action();
    }

    private function notFound(): void
    {
        http_response_code(404);
        require APP_PATH . '/Views/errors/404.php';
    }
}
