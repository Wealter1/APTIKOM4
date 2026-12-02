<?php
/**
 * Role-Based Access Control (RBAC) Middleware
 */

declare(strict_types=1);

final class RoleMiddleware
{
    public static function requireRoles(PDO $pdo, array $allowedRoles): array
    {
        $user = AuthMiddleware::requireAuth($pdo);
        if (!in_array($user['role_code'], $allowedRoles, true)) {
            Response::abort(403, 'Akses ditolak: peran Anda tidak memiliki kewenangan untuk halaman ini.');
        }
        return $user;
    }

    public static function hasRole(?array $user, array $allowedRoles): bool
    {
        return $user !== null && in_array($user['role_code'], $allowedRoles, true);
    }
}
