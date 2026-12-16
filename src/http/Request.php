<?php
declare(strict_types=1);

namespace App\Http;

use App\Lib\Config;

final class Request
{
    /** @var array<string,mixed> */
    private array $get;
    /** @var array<string,mixed> */
    private array $post;
    /** @var array<string,mixed> */
    private array $files;
    /** @var array<string,string> */
    private array $server;
    private string $method;
    private string $path;
    private string $requestId;

    private const MAX_JSON_BYTES = 1048576; // 1 MB

    public function __construct()
    {
        $this->get = $_GET;
        $this->post = $_POST;
        $this->files = $_FILES;
        $this->server = $_SERVER;
        $this->method = strtoupper((string) ($this->server['REQUEST_METHOD'] ?? 'GET'));
        $uri = (string) ($this->server['REQUEST_URI'] ?? '/');
        $path = parse_url($uri, PHP_URL_PATH);
        $this->path = is_string($path) && $path !== '' ? $path : '/';
        $this->path = preg_replace('#/+#', '/', $this->path) ?? '/';
        $this->requestId = (string) ($this->server['HTTP_X_REQUEST_ID'] ?? '') ?: bin2hex(random_bytes(8));
        if ($this->method === 'POST' && isset($this->post['_method'])) {
            $this->method = strtoupper((string) $this->post['_method']);
        }
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function requestId(): string
    {
        return $this->requestId;
    }

    public function query(): array
    {
        return $this->get;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, $this->post)) {
            return $this->post[$key];
        }
        if (array_key_exists($key, $this->get)) {
            return $this->get[$key];
        }
        return $default;
    }

    public function all(): array
    {
        return array_merge($this->get, $this->post);
    }

    public function file(string $key): ?\App\Lib\UploadedFile
    {
        return \App\Lib\UploadedFile::fromArray($this->files[$key] ?? null);
    }

    public function hasFile(string $key): bool
    {
        return \App\Lib\UploadedFile::fromArray($this->files[$key] ?? null) !== null;
    }

    public function ip(): string
    {
        return (string) ($this->server['REMOTE_ADDR'] ?? '');
    }

    public function userAgent(): string
    {
        return (string) ($this->server['HTTP_USER_AGENT'] ?? '');
    }

    public function acceptsJson(): bool
    {
        $accept = (string) ($this->server['HTTP_ACCEPT'] ?? '');
        return str_contains($accept, 'application/json') || $this->input('format') === 'json';
    }

    /**
     * @return array<string,mixed>
     */
    public function jsonBody(): array
    {
        $raw = file_get_contents('php://input');
        if ($raw === false || trim($raw) === '') {
            return [];
        }
        if (strlen($raw) > self::MAX_JSON_BYTES) {
            throw new HttpException(413, 'PAYLOAD_TOO_LARGE', 'Body JSON terlalu besar (maksimal 1 MB).');
        }
        $data = json_decode($raw, true);
        if (!is_array($data)) {
            throw new HttpException(400, 'INVALID_JSON', 'Body JSON tidak valid.');
        }
        return $data;
    }

    public function config(string $key, mixed $default = null): mixed
    {
        return Config::get($key, $default);
    }
}
