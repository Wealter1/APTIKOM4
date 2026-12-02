<?php
/**
 * Security Helpers: Session hardening, HTML escaping, CSRF, Argon2id hashing, Rate limit check
 */

declare(strict_types=1);

final class Security
{
    public static function startSession(array $appConfig): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        if (PHP_SAPI === 'cli') {
            return;
        }

        $sess = $appConfig['session'];
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_name($sess['name']);
        session_set_cookie_params([
            'lifetime' => $sess['lifetime'],
            'path'     => '/',
            'domain'   => '',
            'secure'   => $sess['secure'],
            'httponly' => $sess['httponly'],
            'samesite' => $sess['samesite'],
        ]);
        session_start();
    }

    public static function e(?string $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function csrfToken(): string
    {
        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf_token'];
    }

    public static function verifyCsrf(?string $token): bool
    {
        if (empty($_SESSION['_csrf_token']) || !is_string($token) || $token === '') {
            return false;
        }
        return hash_equals($_SESSION['_csrf_token'], $token);
    }

    public static function csrfField(): string
    {
        return '<input type="hidden" name="_csrf" value="' . self::e(self::csrfToken()) . '">';
    }

    public static function hashPassword(string $plainPassword, array $appConfig): string
    {
        $algo = $appConfig['security']['password_algo'] ?? PASSWORD_BCRYPT;
        return password_hash($plainPassword, $algo);
    }

    public static function verifyPassword(string $plainPassword, string $hash): bool
    {
        if ($hash === '') {
            return false;
        }
        return password_verify($plainPassword, $hash);
    }

    public static function regenerateSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
    }

    public static function clientIp(): string
    {
        return substr((string)($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'), 0, 45);
    }

    public static function userAgent(): string
    {
        return substr((string)($_SERVER['HTTP_USER_AGENT'] ?? 'CLI'), 0, 255);
    }
}
