<?php

namespace App\Core;

use RuntimeException;

/**
 * Router — Enrutador simple sin dependencias externas.
 *
 * Uso:
 *   $router->get('/ruta', 'Controller@method');
 *   $router->post('/ruta/{id}', 'Controller@method', ['auth', 'role:admin']);
 *   $router->dispatch();
 */
class Router
{
    private array $routes = [];
    private array $middlewareMap = [];

    // -------------------------------------------------------
    // Registro de rutas
    // -------------------------------------------------------
    public function get(string $path, string $handler, array $middlewares = []): void
    {
        $this->addRoute('GET', $path, $handler, $middlewares);
    }

    public function post(string $path, string $handler, array $middlewares = []): void
    {
        $this->addRoute('POST', $path, $handler, $middlewares);
    }

    public function registerMiddleware(string $name, callable $fn): void
    {
        $this->middlewareMap[$name] = $fn;
    }

    private function addRoute(string $method, string $path, string $handler, array $middlewares): void
    {
        $this->routes[] = [
            'method'      => $method,
            'path'        => $path,
            'handler'     => $handler,
            'middlewares' => $middlewares,
            'regex'       => $this->pathToRegex($path),
            'params'      => $this->extractParamNames($path),
        ];
    }

    // -------------------------------------------------------
    // Dispatch
    // -------------------------------------------------------
    public function dispatch(): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        // Soporte para _method override (formularios HTML)
        if ($method === 'POST' && isset($_POST['_method'])) {
            $method = strtoupper($_POST['_method']);
        }

        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $uri = '/' . trim($uri, '/');
        // Quitar subfolder si BASE_PATH está definido
        if (defined('BASE_PATH') && BASE_PATH !== '') {
            $basePath = '/' . trim(BASE_PATH, '/');
            if (str_starts_with($uri, $basePath)) {
                $uri = substr($uri, strlen($basePath)) ?: '/';
            }
        }

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) continue;
            if (!preg_match($route['regex'], $uri, $matches)) continue;

            // Extraer parámetros de la URL
            $params = [];
            foreach ($route['params'] as $i => $name) {
                $params[$name] = $matches[$i + 1] ?? '';
            }

            // Ejecutar middlewares
            foreach ($route['middlewares'] as $mw) {
                if (isset($this->middlewareMap[$mw])) {
                    ($this->middlewareMap[$mw])($params);
                } elseif (str_contains($mw, ':')) {
                    [$mwName, $mwArg] = explode(':', $mw, 2);
                    if (isset($this->middlewareMap[$mwName])) {
                        ($this->middlewareMap[$mwName])($params, $mwArg);
                    }
                }
            }

            // Invocar controlador
            [$controllerClass, $action] = explode('@', $route['handler']);
            $fqn = 'App\\Controllers\\' . $controllerClass;
            if (!class_exists($fqn)) {
                throw new RuntimeException("Controlador no encontrado: {$fqn}");
            }
            $controller = new $fqn();
            if (!method_exists($controller, $action)) {
                throw new RuntimeException("Método no encontrado: {$fqn}::{$action}");
            }
            $controller->$action($params);
            return;
        }

        // 404
        http_response_code(404);
        View::render('errors/404', ['uri' => $uri]);
    }

    // -------------------------------------------------------
    // Helpers
    // -------------------------------------------------------
    private function pathToRegex(string $path): string
    {
        $regex = preg_replace('/\{([a-zA-Z_]+)\}/', '([^/]+)', $path);
        return '#^' . $regex . '$#';
    }

    private function extractParamNames(string $path): array
    {
        preg_match_all('/\{([a-zA-Z_]+)\}/', $path, $matches);
        return $matches[1];
    }
}
