<?php
/**
 * HTTP Response, Redirect, JSON & View Renderer Helper
 */

declare(strict_types=1);

final class Response
{
    public static function baseUrl(): string
    {
        $cfg = require dirname(__DIR__, 2) . '/config/app.php';
        if (!empty($cfg['base_url'])) {
            return $cfg['base_url'];
        }
        $scriptName = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
        $dir = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
        return ($dir === '.' || $dir === '') ? '' : $dir;
    }

    public static function url(string $path = '/'): string
    {
        $base = self::baseUrl();
        $clean = '/' . ltrim($path, '/');
        return $base . $clean;
    }

    public static function redirect(string $path): never
    {
        header('Location: ' . self::url($path), true, 302);
        exit;
    }

    public static function json(array $payload, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function wantsJson(): bool
    {
        $accept = (string)($_SERVER['HTTP_ACCEPT'] ?? '');
        $xhr = (string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '');
        return str_contains($accept, 'application/json') || strtolower($xhr) === 'xmlhttprequest';
    }

    public static function abort(int $code, string $message): never
    {
        http_response_code($code);
        if (self::wantsJson()) {
            self::json(['error' => true, 'code' => $code, 'message' => $message], $code);
        }
        echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><title>' . $code . '</title></head><body>';
        echo '<h1>HTTP ' . $code . '</h1><p>' . Security::e($message) . '</p>';
        echo '</body></html>';
        exit;
    }

    public static function render(string $viewName, array $data = []): void
    {
        $viewPath = dirname(__DIR__, 2) . '/views/' . ltrim($viewName, '/') . '.php';
        if (!is_file($viewPath)) {
            self::json(['view' => $viewName, 'data' => $data], 200);
        }
        extract($data, EXTR_SKIP);
        require $viewPath;
    }
}
