<?php
declare(strict_types=1);

namespace App\Http;

final class Router
{
    /** @var array<string,array<string,mixed>> */
    private array $routes = [];

    public function add(string $method, string $pattern, array|callable $handler, string $name = ''): void
    {
        $pattern = '/' . trim($pattern, '/');
        $this->routes[] = [
            'method' => strtoupper($method),
            'pattern' => $pattern,
            'handler' => $handler,
            'name' => $name,
            'regex' => $this->compile($pattern),
        ];
    }

    /**
     * @return array{handler:array|callable,params:array<string,string>,name:string}|null
     */
    public function match(string $method, string $path): ?array
    {
        $path = '/' . trim($path, '/');
        $candidates = [strtoupper($method)];
        if ($method === 'HEAD') {
            $candidates[] = 'GET';
        }
        foreach ($candidates as $candidate) {
            foreach ($this->routes as $route) {
                if ($route['method'] !== $candidate) {
                    continue;
                }
                if (preg_match($route['regex'], $path, $matches) === 1) {
                    $params = [];
                    foreach (array_keys($matches) as $key) {
                        if (is_string($key) && $key !== '') {
                            $params[$key] = $matches[$key];
                        }
                    }
                    return ['handler' => $route['handler'], 'params' => $params, 'name' => $route['name']];
                }
            }
        }
        return null;
    }

    public function url(string $name, array $params = []): string
    {
        foreach ($this->routes as $route) {
            if ($route['name'] === $name) {
                $path = $route['pattern'];
                foreach ($params as $key => $value) {
                    $path = str_replace('{' . $key . '}', (string) $value, $path);
                }
                return $path;
            }
        }
        throw new \RuntimeException('Route tidak ditemukan: ' . $name);
    }

    private function compile(string $pattern): string
    {
        $segments = array_values(array_filter(explode('/', trim($pattern, '/')), static fn (string $segment): bool => $segment !== ''));
        $regexSegments = [];
        foreach ($segments as $segment) {
            if (preg_match('/^\{([A-Za-z_][A-Za-z0-9_]*)\}\??$/', $segment, $matches) === 1) {
                $optional = str_ends_with($segment, '?}');
                $regexSegments[] = '(?P<' . $matches[1] . '>' . ($optional ? '[^/]*' : '[^/]+') . ')';
            } else {
                $regexSegments[] = preg_quote($segment, '~');
            }
        }
        $regex = '~^/' . implode('/', $regexSegments) . '/?$~';
        return $regex === '~^/$~' ? '~^/?$~' : $regex;
    }
}
