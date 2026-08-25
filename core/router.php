<?php

class Router {

    private static array $routes = [];

    public static function add(string $method, string $pattern, callable $callback): void {
        self::$routes[] = [
            'method'   => strtoupper($method),
            'pattern'  => $pattern,
            'callback' => $callback,
        ];
    }

    public static function get(string $pattern, callable $callback): void {
        self::add('GET', $pattern, $callback);
    }

    public static function post(string $pattern, callable $callback): void {
        self::add('POST', $pattern, $callback);
    }

    public static function dispatch(): void {
        $method = $_SERVER['REQUEST_METHOD'];
        $route  = $_GET['route'] ?? '/';
        $route  = '/' . trim($route, '/');

        foreach (self::$routes as $r) {
            if ($r['method'] !== $method && $r['method'] !== 'ANY') continue;

            $pattern = self::compilePattern($r['pattern']);

            if (preg_match($pattern, $route, $matches)) {
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
                call_user_func($r['callback'], $params);
                return;
            }
        }

        // 404
        self::notFound();
    }

    private static function compilePattern(string $pattern): string {
        // :slug  ->  (?P<slug>[a-z0-9-]+)
        // :id    ->  (?P<id>[0-9]+)
        // :any   ->  (?P<any>.+)
        $pattern = preg_replace('/:id\b/',   '(?P<id>[0-9]+)',        $pattern);
        $pattern = preg_replace('/:slug\b/', '(?P<slug>[a-z0-9-]+)',  $pattern);
        $pattern = preg_replace('/:any\b/',  '(?P<any>.+)',            $pattern);
        $pattern = preg_replace('/:(\w+)/',  '(?P<$1>[^/]+)',          $pattern);
        return '#^' . $pattern . '$#';
    }

    public static function notFound(): void {
        http_response_code(404);
        include __DIR__ . '/../public/404.php';
        exit;
    }
}