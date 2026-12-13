<?php
namespace App\Core;

class Router
{
    /** @var array<string, array<string, array{0:string,1:string}>> */
    private array $routes = ['GET' => [], 'POST' => []];

    public function get(string $path, string $action): void   { $this->add('GET',  $path, $action); }
    public function post(string $path, string $action): void  { $this->add('POST', $path, $action); }
    public function any(string $path, string $action): void   { $this->add('GET',  $path, $action); $this->add('POST', $path, $action); }

    private function add(string $method, string $path, string $action): void
    {
        [$controller, $method2] = explode('@', $action);
        $this->routes[$method][$this->normalize($path)] = [$controller, $method2];
    }

    private function normalize(string $p): string
    {
        $p = '/' . trim($p, '/');
        return $p === '/' ? '/' : rtrim($p, '/');
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = $this->normalize(parse_url($uri, PHP_URL_PATH) ?? '/');
        $table = $this->routes[$method] ?? [];

        // 1. Exact match
        if (isset($table[$path])) {
            $this->invoke($table[$path], []);
            return;
        }

        // 2. Pattern match: /foo/{id}
        foreach ($table as $pattern => $action) {
            $regex = '#^' . preg_replace('#\{([a-zA-Z_][a-zA-Z0-9_]*)\}#', '(?P<$1>[^/]+)', $pattern) . '$#';
            if (preg_match($regex, $path, $m)) {
                $params = array_filter($m, fn($k) => !is_int($k), ARRAY_FILTER_USE_KEY);
                $this->invoke($action, $params);
                return;
            }
        }

        http_response_code(404);
        (new \App\Controllers\ErrorController())->notFound();
    }

    private function invoke(array $action, array $params): void
    {
        [$controller, $method] = $action;
        $fqn = "App\\Controllers\\$controller";
        $instance = new $fqn();
        $instance->$method($params);
    }
}
