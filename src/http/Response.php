<?php
declare(strict_types=1);

namespace App\Http;

use App\Lib\Config;
use RuntimeException;
use JsonException;

final class Response
{
    private int $status;
    /** @var array<string,string> */
    private array $headers = [];
    private string $body = '';
    private ?string $streamPath = null;
    private bool $streamDownload = false;

    private function __construct(int $status = 200)
    {
        $this->status = $status;
    }

    public static function html(string $body, int $status = 200): self
    {
        $response = new self($status);
        $response->body = $body;
        $response->headers['Content-Type'] = 'text/html; charset=utf-8';
        $response->headers['X-Content-Type-Options'] = 'nosniff';
        return $response;
    }

    public static function view(string $template, array $data = [], int $status = 200, bool $layout = true): self
    {
        $path = self::templatePath($template);
        $content = self::render($path, $data);
        if (!$layout) {
            return self::html($content, $status);
        }
        $layoutPath = dirname(__DIR__, 2) . '/templates/layout.php';
        $layoutData = $data + [
            'content' => $content,
            'title' => $data['title'] ?? Config::get('app.name', 'AMR Lisna'),
            'user' => $data['user'] ?? null,
            'currentPage' => $data['currentPage'] ?? '',
            'flashes' => $data['flashes'] ?? \App\Lib\get_flashes(),
        ];
        return self::html(self::render($layoutPath, $layoutData), $status);
    }

    public static function json(mixed $payload, int $status = 200, array $headers = []): self
    {
        try {
            $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            $body = json_encode(['success' => false, 'error' => ['code' => 'JSON_ENCODE_ERROR', 'message' => 'Tidak dapat mengenkode respons.']]);
        }
        $response = new self($status);
        $response->body = $body;
        $response->headers['Content-Type'] = 'application/json; charset=utf-8';
        $response->headers['X-Content-Type-Options'] = 'nosniff';
        foreach ($headers as $name => $value) {
            $response->headers[$name] = $value;
        }
        return $response;
    }

    public static function noContent(int $status = 204): self
    {
        return new self($status);
    }

    public static function redirect(string $url, int $status = 302): self
    {
        $response = new self($status);
        $response->headers['Location'] = $url;
        $response->headers['Cache-Control'] = 'no-store';
        $response->headers['X-Content-Type-Options'] = 'nosniff';
        return $response;
    }

    public static function file(string $path, bool $download = false, ?string $name = null): self
    {
        if (!is_file($path) || !is_readable($path)) {
            throw new RuntimeException('File tidak ditemukan.');
        }
        $response = new self(200);
        $mime = mime_content_type($path) ?: 'application/octet-stream';
        $response->headers['Content-Type'] = $mime;
        $response->headers['Content-Length'] = (string) filesize($path);
        $response->headers['X-Content-Type-Options'] = 'nosniff';
        $response->headers['Cache-Control'] = 'private, max-age=3600';
        $filename = $name ?: basename($path);
        $disposition = $download ? 'attachment' : 'inline';
        $response->headers['Content-Disposition'] = $disposition . '; filename="' . str_replace(['"', "\r", "\n"], '', $filename) . '"';
        $response->streamPath = $path;
        $response->streamDownload = $download;
        return $response;
    }

    public static function error(HttpException $exception, bool $json = false): self
    {
        if ($json || str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')) {
            $headers = $exception->status === 401 ? ['WWW-Authenticate' => 'Bearer'] : [];
            return self::json([
                'success' => false,
                'error' => array_merge([
                    'code' => $exception->errorCode,
                    'message' => $exception->getMessage(),
                ], $exception->status === 422 ? ['details' => $exception->details] : []),
            ], $exception->status, $headers);
        }
        $debug = (bool) Config::get('app.debug', false) || $exception->status === 422;
        return self::view('error', [
            'title' => 'Terjadi kesalahan',
            'error' => [
                'status' => $exception->status,
                'code' => $exception->errorCode,
                'message' => $exception->getMessage(),
                'details' => $debug ? $exception->details : [],
            ],
        ], $exception->status);
    }

    public function status(): int
    {
        return $this->status;
    }

    /**
     * @return array<string,string>
     */
    public function headers(): array
    {
        return $this->headers;
    }

    public function body(): string
    {
        return $this->body;
    }

    public function send(): void
    {
        http_response_code($this->status);
        foreach ($this->headers as $name => $value) {
            header($name . ': ' . str_replace(["\r", "\n"], '', $value), true);
        }
        if ($this->streamPath !== null) {
            if (ob_get_level() > 0) {
                while (ob_get_level() > 0) {
                    ob_end_clean();
                }
            }
            readfile($this->streamPath);
            exit;
        }
        if (ob_get_level() > 0) {
            ob_end_clean();
        }
        echo $this->body;
        exit;
    }

    private static function templatePath(string $template): string
    {
        if ($template === '' || str_contains($template, "\0") || str_starts_with($template, '/') || str_contains($template, '\\')) {
            throw new HttpException(404, 'TEMPLATE_NOT_FOUND', 'Template tidak ditemukan.');
        }
        if (!str_ends_with($template, '.php')) {
            $template .= '.php';
        }
        if (preg_match('#^[a-z0-9_\-\/]+\.php$#', $template) !== 1
            || preg_match('#(^|/)\.\.(/|$)#', $template) === 1
        ) {
            throw new HttpException(404, 'TEMPLATE_NOT_FOUND', 'Template tidak ditemukan.');
        }
        $path = dirname(__DIR__, 2) . '/templates/' . $template;
        if (!is_file($path)) {
            throw new HttpException(404, 'TEMPLATE_NOT_FOUND', 'Template tidak ditemukan.');
        }
        return $path;
    }

    private static function render(string $path, array $data): string
    {
        extract($data, EXTR_SKIP);
        $previous = set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
            if (!(error_reporting() & $severity)) {
                return false;
            }
            throw new \ErrorException($message, 0, $severity, $file, $line);
        });
        try {
            ob_start();
            require $path;
            return (string) ob_get_clean();
        } catch (\Throwable $e) {
            while (ob_get_level() > 0) {
                ob_end_clean();
            }
            throw $e;
        } finally {
            if (is_callable($previous)) {
                restore_error_handler();
            }
        }
    }
}
