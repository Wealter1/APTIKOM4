<?php
/**
 * Authentication & Account Activation Controller
 */

declare(strict_types=1);

final class AuthController
{
    public static function showLogin(PDO $pdo): void
    {
        if (AuthMiddleware::currentUser($pdo) !== null) {
            Response::redirect('/member/dashboard');
        }
        Response::render('auth/login', ['viewer' => null]);
    }

    public static function login(PDO $pdo, array $appConfig): void
    {
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $password = (string)($_POST['password'] ?? '');

        if (!Validator::isEmail($email) || $password === '') {
            Flash::set('error', 'Email dan kata sandi wajib diisi.');
            Response::redirect('/login');
        }

        $account = UserAccountModel::findByEmail($pdo, $email);
        if (!$account) {
            Flash::set('error', 'Email atau kata sandi tidak sesuai.');
            Response::redirect('/login');
        }

        if (UserAccountModel::isLockedOut($account)) {
            Flash::set('error', 'Akun terkunci sementara karena terlalu banyak percobaan login gagal. Coba lagi nanti.');
            Response::redirect('/login');
        }

        if ($account['account_status'] === 'PENDING') {
            Flash::set('error', 'Akun Anda belum diaktivasi. Silakan gunakan tautan token aktivasi terlebih dahulu.');
            Response::redirect('/activate');
        }
        if ($account['account_status'] === 'SUSPENDED') {
            Flash::set('error', 'Akun sedang dinonaktifkan oleh administrator.');
            Response::redirect('/login');
        }

        if (!Security::verifyPassword($password, (string)$account['password_hash'])) {
            UserAccountModel::recordFailedLogin(
                $pdo,
                (int)$account['id'],
                (int)$appConfig['security']['login_max_attempts'],
                (int)$appConfig['security']['login_lock_minutes']
            );
            Flash::set('error', 'Email atau kata sandi tidak sesuai.');
            Response::redirect('/login');
        }

        UserAccountModel::recordSuccessfulLogin($pdo, (int)$account['id']);
        Security::regenerateSession();

        $_SESSION['user_id']   = (int)$account['id'];
        $_SESSION['member_id'] = $account['member_id'] !== null ? (int)$account['member_id'] : null;
        $_SESSION['role_code'] = $account['role_code'];

        AuditLogModel::record($pdo, [
            'member_id'     => $_SESSION['member_id'],
            'actor_user_id' => (int)$account['id'],
            'action'        => 'USER_LOGGED_IN',
            'entity_type'   => 'user_accounts',
            'entity_id'     => (int)$account['id'],
        ]);

        if (in_array($account['role_code'], ['SUPER_ADMIN', 'APTIKOM_ADMIN'], true)) {
            Response::redirect('/admin/anomalies');
        }
        if ($account['role_code'] === 'VERIFIER') {
            Response::redirect('/verifier/queue');
        }
        if ($account['role_code'] === 'CAMPUS_OPERATOR') {
            Response::redirect('/admin/members');
        }
        Response::redirect('/member/dashboard');
    }

    public static function logout(PDO $pdo): void
    {
        $user = AuthMiddleware::currentUser($pdo);
        if ($user !== null) {
            AuditLogModel::record($pdo, [
                'member_id'     => $user['member_id'] !== null ? (int)$user['member_id'] : null,
                'actor_user_id' => (int)$user['id'],
                'action'        => 'USER_LOGGED_OUT',
                'entity_type'   => 'user_accounts',
                'entity_id'     => (int)$user['id'],
            ]);
        }

        AuthMiddleware::clearSession();
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
        Response::redirect('/login');
    }

    public static function showActivate(PDO $pdo): void
    {
        $token = trim((string)($_GET['token'] ?? ''));
        $tokenInfo = $token !== '' ? ActivationService::validateToken($pdo, $token) : null;

        Response::render('auth/activate', [
            'viewer'    => null,
            'token'     => $token,
            'tokenInfo' => $tokenInfo,
        ]);
    }

    public static function activate(PDO $pdo, array $appConfig): void
    {
        $token           = trim((string)($_POST['token'] ?? ''));
        $email           = trim((string)($_POST['email'] ?? ''));
        $password        = (string)($_POST['password'] ?? '');
        $passwordConfirm = (string)($_POST['password_confirm'] ?? '');

        if ($password !== $passwordConfirm) {
            Flash::set('error', 'Konfirmasi kata sandi tidak cocok.');
            Response::redirect('/activate?token=' . urlencode($token));
        }

        try {
            ActivationService::activateAccount($pdo, $token, $email, $password, $appConfig);
            Flash::set('success', 'Akun berhasil diaktivasi. Silakan login menggunakan email dan kata sandi baru Anda.');
            Response::redirect('/login');
        } catch (Throwable $e) {
            Flash::set('error', $e->getMessage());
            Response::redirect('/activate?token=' . urlencode($token));
        }
    }
}
