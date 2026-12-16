<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

$router = require dirname(__DIR__) . '/routes.php';
$request = new App\Http\Request();

try {
    $match = $router->match($request->method(), $request->path());
    if ($match === null) {
        throw new App\Http\HttpException(404, 'NOT_FOUND', 'Halaman tidak ditemukan.');
    }

    $handler = $match['handler'];
    if (is_callable($handler)) {
        $response = $handler($request, $match['params']);
    } elseif (is_array($handler) && count($handler) === 2 && is_string($handler[0]) && method_exists($handler[0], $handler[1])) {
        $controller = new $handler[0]();
        $response = $controller->{$handler[1]}($request, $match['params']);
    } else {
        throw new App\Http\HttpException(500, 'INVALID_ROUTE', 'Route controller tidak valid.');
    }

    if (!$response instanceof App\Http\Response) {
        $response = App\Http\Response::html((string) $response);
    }
    $response->send();
} catch (App\Exceptions\LoginRequiredException $exception) {
    $json = $request->acceptsJson() || str_starts_with($request->path(), '/api/');
    if ($json) {
        App\Http\Response::error($exception, true)->send();
    }
    if (PHP_SAPI !== 'cli') {
        flash('info', 'Anda harus masuk terlebih dahulu.');
    }
    App\Http\Response::redirect('/login?redirect=' . rawurlencode(current_url()))->send();
} catch (App\Exceptions\ValidationException $exception) {
    $json = $request->acceptsJson() || str_starts_with($request->path(), '/api/');
    if ($json) {
        App\Http\Response::error(new App\Http\HttpException(422, 'VALIDATION_ERROR', 'Data tidak valid.', $exception->errors), true)->send();
    }
    App\Http\Response::error(new App\Http\HttpException(422, 'VALIDATION_ERROR', 'Data tidak valid. Cek kembali formulir.', $exception->errors), false)->send();
} catch (App\Http\HttpException $exception) {
    $json = $request->acceptsJson() || str_starts_with($request->path(), '/api/');
    App\Http\Response::error($exception, $json)->send();
} catch (Throwable $exception) {
    App\Lib\Logger::error('Exception tidak tertangani.', [
        'message' => $exception->getMessage(),
        'file' => $exception->getFile(),
        'line' => $exception->getLine(),
        'trace' => $exception->getTraceAsString(),
    ]);
    $json = $request->acceptsJson() || str_starts_with($request->path(), '/api/');
    App\Http\Response::error(
        new App\Http\HttpException(500, 'INTERNAL_ERROR', 'Terjadi kesalahan pada server.'),
        $json
    )->send();
}
