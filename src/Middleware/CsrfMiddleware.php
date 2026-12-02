<?php
/**
 * CSRF Middleware for state-changing HTTP requests
 */

declare(strict_types=1);

final class CsrfMiddleware
{
    public static function verify(): void
    {
        $method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        if (!in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return;
        }

        $token = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
        if (!Security::verifyCsrf(is_string($token) ? $token : null)) {
            Response::abort(403, 'Token keamanan CSRF tidak valid atau kedaluwarsa. Silakan muat ulang halaman.');
        }
    }
}
