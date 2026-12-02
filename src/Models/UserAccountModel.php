<?php
/**
 * User Account Model (Authentication, Lockout, Email Re-auth, Role Management)
 */

declare(strict_types=1);

final class UserAccountModel
{
    public static function findById(PDO $pdo, int $id): ?array
    {
        $stmt = $pdo->prepare(
            "SELECT ua.*, r.name AS role_name
             FROM user_accounts ua
             JOIN roles r ON r.code = ua.role_code
             WHERE ua.id = ? LIMIT 1"
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function findByEmail(PDO $pdo, string $email): ?array
    {
        $stmt = $pdo->prepare(
            "SELECT ua.*, r.name AS role_name, m.membership_status, m.full_name
             FROM user_accounts ua
             JOIN roles r ON r.code = ua.role_code
             LEFT JOIN members m ON m.id = ua.member_id
             WHERE ua.email = ? LIMIT 1"
        );
        $stmt->execute([strtolower(trim($email))]);
        return $stmt->fetch() ?: null;
    }

    public static function isLockedOut(array $account): bool
    {
        if ($account['account_status'] === 'LOCKED' && !empty($account['locked_until'])) {
            return strtotime((string)$account['locked_until']) > time();
        }
        return false;
    }

    public static function recordFailedLogin(PDO $pdo, int $accountId, int $maxAttempts, int $lockMinutes): void
    {
        $stmt = $pdo->prepare("SELECT failed_login_attempts, account_status FROM user_accounts WHERE id = ? LIMIT 1");
        $stmt->execute([$accountId]);
        $row = $stmt->fetch();
        if (!$row) {
            return;
        }

        $attempts = (int)$row['failed_login_attempts'] + 1;
        if ($attempts >= $maxAttempts && $row['account_status'] === 'ACTIVE') {
            $upd = $pdo->prepare(
                "UPDATE user_accounts
                 SET failed_login_attempts = ?, account_status = 'LOCKED', locked_until = DATE_ADD(NOW(), INTERVAL ? MINUTE)
                 WHERE id = ?"
            );
            $upd->execute([$attempts, $lockMinutes, $accountId]);
        } else {
            $upd = $pdo->prepare("UPDATE user_accounts SET failed_login_attempts = ? WHERE id = ?");
            $upd->execute([$attempts, $accountId]);
        }
    }

    public static function recordSuccessfulLogin(PDO $pdo, int $accountId): void
    {
        $stmt = $pdo->prepare(
            "UPDATE user_accounts
             SET failed_login_attempts = 0, locked_until = NULL,
                 account_status = IF(account_status = 'LOCKED', 'ACTIVE', account_status),
                 last_login_at = NOW()
             WHERE id = ?"
        );
        $stmt->execute([$accountId]);
    }

    /**
     * PRD 4.2: Changing login email requires re-authentication with current password.
     */
    public static function updateLoginEmailWithReauth(
        PDO $pdo,
        int $userAccountId,
        ?int $memberId,
        string $currentPassword,
        string $newEmail
    ): void {
        $newEmail = strtolower(trim($newEmail));
        if (!Validator::isEmail($newEmail)) {
            throw new InvalidArgumentException('Format email baru tidak valid.');
        }

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT * FROM user_accounts WHERE id = ? FOR UPDATE");
            $stmt->execute([$userAccountId]);
            $acc = $stmt->fetch();
            if (!$acc || !Security::verifyPassword($currentPassword, (string)$acc['password_hash'])) {
                throw new InvalidArgumentException('Kata sandi saat ini salah (autentikasi ulang gagal).');
            }

            if ($acc['email'] === $newEmail) {
                throw new InvalidArgumentException('Email baru sama dengan email saat ini.');
            }

            $dup = $pdo->prepare("SELECT id FROM user_accounts WHERE email = ? AND id <> ? LIMIT 1");
            $dup->execute([$newEmail, $userAccountId]);
            if ($dup->fetch()) {
                throw new InvalidArgumentException('Email baru sudah digunakan akun lain.');
            }

            $oldEmail = $acc['email'];
            $pdo->prepare("UPDATE user_accounts SET email = ? WHERE id = ?")->execute([$newEmail, $userAccountId]);
            if ($memberId !== null) {
                $pdo->prepare("UPDATE members SET email = ? WHERE id = ?")->execute([$newEmail, $memberId]);
            }

            AuditLogModel::record($pdo, [
                'member_id'     => $memberId,
                'actor_user_id' => $userAccountId,
                'action'        => 'LOGIN_EMAIL_UPDATED',
                'entity_type'   => 'user_accounts',
                'entity_id'     => $userAccountId,
                'before_data'   => ['email' => $oldEmail],
                'after_data'    => ['email' => $newEmail],
            ]);

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function listAllAccounts(PDO $pdo): array
    {
        return $pdo->query(
            "SELECT ua.id, ua.member_id, ua.email, ua.role_code, ua.account_status, ua.last_login_at, ua.created_at,
                    r.name AS role_name, m.member_number, m.full_name, m.membership_status
             FROM user_accounts ua
             JOIN roles r ON r.code = ua.role_code
             LEFT JOIN members m ON m.id = ua.member_id
             ORDER BY ua.id ASC"
        )->fetchAll();
    }

    public static function updateRoleAndStatus(
        PDO $pdo,
        int $targetUserId,
        string $roleCode,
        string $accountStatus,
        int $actorUserId
    ): void {
        if (!in_array($accountStatus, ['PENDING', 'ACTIVE', 'SUSPENDED', 'LOCKED'], true)) {
            throw new InvalidArgumentException('Status akun tidak valid.');
        }

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT * FROM user_accounts WHERE id = ? FOR UPDATE");
            $stmt->execute([$targetUserId]);
            $before = $stmt->fetch();
            if (!$before) {
                throw new RuntimeException('Akun pengguna tidak ditemukan.');
            }

            $roleCheck = $pdo->prepare("SELECT code FROM roles WHERE code = ? AND is_active = 1 LIMIT 1");
            $roleCheck->execute([$roleCode]);
            if (!$roleCheck->fetch()) {
                throw new InvalidArgumentException('Role tidak valid atau tidak aktif.');
            }

            $pdo->prepare(
                "UPDATE user_accounts
                 SET role_code = ?, account_status = ?,
                     failed_login_attempts = IF(? = 'ACTIVE', 0, failed_login_attempts),
                     locked_until = IF(? = 'ACTIVE', NULL, locked_until)
                 WHERE id = ?"
            )->execute([$roleCode, $accountStatus, $accountStatus, $accountStatus, $targetUserId]);

            AuditLogModel::record($pdo, [
                'member_id'     => $before['member_id'] !== null ? (int)$before['member_id'] : null,
                'actor_user_id' => $actorUserId,
                'action'        => 'USER_ROLE_STATUS_UPDATED',
                'entity_type'   => 'user_accounts',
                'entity_id'     => $targetUserId,
                'before_data'   => ['role_code' => $before['role_code'], 'account_status' => $before['account_status']],
                'after_data'    => ['role_code' => $roleCode, 'account_status' => $accountStatus],
            ]);

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
