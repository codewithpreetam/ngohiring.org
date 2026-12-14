<?php
declare(strict_types=1);

namespace App\Core;

/** Regex router: patterns like /jobs/{slug} or raw regex starting with '#'. */
final class Router
{
    private array $routes = [];

    public function get(string $pattern, string|array|\Closure $handler): void
    {
        $this->add(['GET', 'HEAD'], $pattern, $handler);
    }

    public function post(string $pattern, string|array|\Closure $handler): void
    {
        $this->add(['POST'], $pattern, $handler);
    }

    public function any(string $pattern, string|array|\Closure $handler): void
    {
        $this->add(['GET', 'HEAD', 'POST'], $pattern, $handler);
    }

    public function add(array $methods, string $pattern, string|array|\Closure $handler): void
    {
        if ($pattern[0] !== '#') {
            $regex = preg_replace_callback('/\{([a-z_]+)(?::((?:[^{}]|\{[^{}]*\})+))?\}/', static function ($m) {
                $re = $m[2] ?? '[^/]+';
                return '(?P<' . $m[1] . '>' . $re . ')';
            }, $pattern);
            $pattern = '#^' . $regex . '$#';
        }
        $this->routes[] = [$methods, $pattern, $handler];
    }

    public function dispatch(string $method, string $path): void
    {
        $allowedOther = false;
        foreach ($this->routes as [$methods, $regex, $handler]) {
            if (!preg_match($regex, $path, $m)) {
                continue;
            }
            if (!in_array($method, $methods, true)) {
                $allowedOther = true;
                continue;
            }
            $params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
            $this->call($handler, $params);
            return;
        }
        if ($allowedOther) {
            http_response_code(405);
            echo 'Method not allowed';
            return;
        }
        abort(404);
    }

    private function call(string|array|\Closure $handler, array $params): void
    {
        if ($handler instanceof \Closure) {
            $handler($params);
            return;
        }
        if (is_string($handler)) {
            $handler = explode('@', $handler);
        }
        [$class, $method] = $handler;
        $fqcn = str_starts_with($class, 'App\\') ? $class : 'App\\Controllers\\' . $class;
        $obj = new $fqcn();
        $obj->$method($params);
    }
}
