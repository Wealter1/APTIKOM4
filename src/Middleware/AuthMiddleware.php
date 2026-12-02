<?php
/**
 * Authentication Middleware (Reloads current account & member state from DB via $_SESSION)
 */

declare(strict_types=1);

final class AuthMiddleware
{
    public static function currentUser(PDO $pdo): ?array
    {
        if (empty($_SESSION['user_id'])) {
            return null;
        }

        $stmt = $pdo->prepare(
            "SELECT ua.id, ua.member_id, ua.email, ua.role_code, ua.account_status,
                    r.name AS role_name, r.is_active AS role_active,
                    m.member_number, m.full_name, m.front_title, m.back_title,
                    m.membership_status, m.photo_path
             FROM user_accounts ua
             JOIN roles r ON r.code = ua.role_code
             LEFT JOIN members m ON m.id = ua.member_id
             WHERE ua.id = ?
             LIMIT 1"
        );
        $stmt->execute([(int)$_SESSION['user_id']]);
        $user = $stmt->fetch();

        if (!$user || $user['account_status'] !== 'ACTIVE' || (int)$user['role_active'] !== 1) {
            self::clearSession();
            return null;
        }

        // Sync canonical session attributes from DB
        $_SESSION['user_id']   = (int)$user['id'];
        $_SESSION['member_id'] = $user['member_id'] !== null ? (int)$user['member_id'] : null;
        $_SESSION['role_code'] = $user['role_code'];

        return $user;
    }

    public static function requireAuth(PDO $pdo): array
    {
        $user = self::currentUser($pdo);
        if ($user === null) {
            if (Response::wantsJson()) {
                Response::json(['error' => true, 'message' => 'Silakan login terlebih dahulu.'], 401);
            }
            Flash::set('error', 'Silakan login dengan akun aktif terlebih dahulu.');
            Response::redirect('/login');
        }
        return $user;
    }

    public static function clearSession(): void
    {
        unset($_SESSION['user_id'], $_SESSION['member_id'], $_SESSION['role_code']);
    }
}
