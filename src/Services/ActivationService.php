<?php
/**
 * Account Invitation & Single-Use Token Activation Service (PRD 4.1)
 */

declare(strict_types=1);

final class ActivationService
{
    /**
     * Create a new PENDING member + account and issue a single-use activation token.
     */
    public static function inviteMember(PDO $pdo, array $data, int $adminUserId, array $appConfig): array
    {
        $memberNumber = strtoupper(trim((string)($data['member_number'] ?? '')));
        $fullName     = trim((string)($data['full_name'] ?? ''));
        $email        = strtolower(trim((string)($data['email'] ?? '')));
        $nidn         = trim((string)($data['nidn_nuptk'] ?? ''));
        $roleCode     = strtoupper(trim((string)($data['role_code'] ?? 'MEMBER')));
        $membershipStatus = strtoupper(trim((string)($data['membership_status'] ?? 'PENDING')));

        if ($memberNumber === '' || $fullName === '' || !Validator::isEmail($email)) {
            throw new InvalidArgumentException('Nomor anggota, nama lengkap, dan email yang valid wajib diisi.');
        }
        if (!in_array($membershipStatus, ['PENDING', 'ACTIVE'], true)) {
            $membershipStatus = 'PENDING';
        }

        $rawToken = bin2hex(random_bytes(24));
        $tokenHash = hash('sha256', $rawToken);
        $ttlHours = (int)($appConfig['security']['activation_ttl_hours'] ?? 48);

        $pdo->beginTransaction();
        try {
            // Check duplicate member_number / email / nidn
            $dup = $pdo->prepare(
                "SELECT 'member_number' AS conflict FROM members WHERE member_number = ?
                 UNION ALL
                 SELECT 'email' FROM members WHERE email = ?
                 UNION ALL
                 SELECT 'email' FROM user_accounts WHERE email = ?" .
                ($nidn !== '' ? " UNION ALL SELECT 'nidn_nuptk' FROM members WHERE nidn_nuptk = ?" : '') .
                " LIMIT 1"
            );
            $params = [$memberNumber, $email, $email];
            if ($nidn !== '') {
                $params[] = $nidn;
            }
            $dup->execute($params);
            if ($conflict = $dup->fetchColumn()) {
                throw new InvalidArgumentException("Duplikasi terdeteksi pada kolom: {$conflict}.");
            }

            $roleStmt = $pdo->prepare("SELECT code FROM roles WHERE code = ? AND is_active = 1 LIMIT 1");
            $roleStmt->execute([$roleCode]);
            if (!$roleStmt->fetchColumn()) {
                throw new InvalidArgumentException('Role pengguna tidak valid atau tidak aktif.');
            }

            $insMember = $pdo->prepare(
                "INSERT INTO members (member_number, full_name, front_title, back_title, nidn_nuptk, email, phone, membership_status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $insMember->execute([
                $memberNumber,
                $fullName,
                trim((string)($data['front_title'] ?? '')) ?: null,
                trim((string)($data['back_title'] ?? '')) ?: null,
                $nidn !== '' ? $nidn : null,
                $email,
                trim((string)($data['phone'] ?? '')) ?: null,
                $membershipStatus,
            ]);
            $memberId = (int)$pdo->lastInsertId();

            $insAcc = $pdo->prepare(
                "INSERT INTO user_accounts (member_id, email, password_hash, role_code, account_status)
                 VALUES (?, ?, NULL, ?, 'PENDING')"
            );
            $insAcc->execute([$memberId, $email, $roleCode]);
            $userAccountId = (int)$pdo->lastInsertId();

            $insTok = $pdo->prepare(
                "INSERT INTO activation_tokens (user_account_id, token_hash, expires_at, created_by)
                 VALUES (?, ?, DATE_ADD(NOW(), INTERVAL ? HOUR), ?)"
            );
            $insTok->execute([$userAccountId, $tokenHash, $ttlHours, $adminUserId]);

            AuditLogModel::record($pdo, [
                'member_id'     => $memberId,
                'actor_user_id' => $adminUserId,
                'action'        => 'MEMBER_INVITED',
                'entity_type'   => 'members',
                'entity_id'     => $memberId,
                'after_data'    => [
                    'member_number'     => $memberNumber,
                    'email'             => $email,
                    'role_code'         => $roleCode,
                    'membership_status' => $membershipStatus,
                    'account_status'    => 'PENDING',
                ],
            ]);

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        // Async post-commit notification
        try {
            NotificationModel::enqueueAndSend(
                $pdo,
                $userAccountId,
                $email,
                'Undangan Aktivasi Akun Smart Member Directory APTIKOM',
                "Halo {$fullName}, gunakan token aktivasi berikut (berlaku {$ttlHours} jam): {$rawToken}"
            );
        } catch (Throwable $ignored) {
            // Never fail invitation after commit
        }

        return [
            'member_id'       => $memberId,
            'user_account_id' => $userAccountId,
            'raw_token'       => $rawToken,
        ];
    }

    public static function reissueToken(PDO $pdo, int $userAccountId, int $adminUserId, array $appConfig): string
    {
        $rawToken = bin2hex(random_bytes(24));
        $tokenHash = hash('sha256', $rawToken);
        $ttlHours = (int)($appConfig['security']['activation_ttl_hours'] ?? 48);

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT id, member_id, email, account_status FROM user_accounts WHERE id = ? FOR UPDATE");
            $stmt->execute([$userAccountId]);
            $acc = $stmt->fetch();
            if (!$acc) {
                throw new RuntimeException('Akun pengguna tidak ditemukan.');
            }
            if ($acc['account_status'] !== 'PENDING') {
                throw new InvalidArgumentException('Token aktivasi hanya dapat diterbitkan ulang untuk akun berstatus PENDING.');
            }

            // Expire previous unused tokens
            $pdo->prepare("UPDATE activation_tokens SET used_at = NOW() WHERE user_account_id = ? AND used_at IS NULL")
                ->execute([$userAccountId]);

            $pdo->prepare(
                "INSERT INTO activation_tokens (user_account_id, token_hash, expires_at, created_by)
                 VALUES (?, ?, DATE_ADD(NOW(), INTERVAL ? HOUR), ?)"
            )->execute([$userAccountId, $tokenHash, $ttlHours, $adminUserId]);

            AuditLogModel::record($pdo, [
                'member_id'     => $acc['member_id'] !== null ? (int)$acc['member_id'] : null,
                'actor_user_id' => $adminUserId,
                'action'        => 'ACTIVATION_TOKEN_REISSUED',
                'entity_type'   => 'user_accounts',
                'entity_id'     => $userAccountId,
            ]);

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        try {
            NotificationModel::enqueueAndSend(
                $pdo,
                $userAccountId,
                (string)$acc['email'],
                'Token Aktivasi Baru - Smart Member Directory APTIKOM',
                "Token aktivasi baru Anda (berlaku {$ttlHours} jam): {$rawToken}"
            );
        } catch (Throwable $ignored) {
        }

        return $rawToken;
    }

    public static function validateToken(PDO $pdo, string $rawToken): ?array
    {
        $rawToken = trim($rawToken);
        if ($rawToken === '') {
            return null;
        }
        $hash = hash('sha256', $rawToken);
        $stmt = $pdo->prepare(
            "SELECT at.*, ua.email, ua.account_status, ua.member_id, m.full_name, m.member_number
             FROM activation_tokens at
             JOIN user_accounts ua ON ua.id = at.user_account_id
             LEFT JOIN members m ON m.id = ua.member_id
             WHERE at.token_hash = ?
               AND at.used_at IS NULL
               AND at.expires_at > NOW()
               AND ua.account_status = 'PENDING'
             LIMIT 1"
        );
        $stmt->execute([$hash]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Activate account with single-use token. Does NOT auto-approve affiliations or membership_status.
     */
    public static function activateAccount(
        PDO $pdo,
        string $rawToken,
        string $emailConfirm,
        string $newPassword,
        array $appConfig
    ): void {
        $rawToken = trim($rawToken);
        $emailConfirm = strtolower(trim($emailConfirm));
        if ($rawToken === '' || !Validator::isEmail($emailConfirm)) {
            throw new InvalidArgumentException('Token aktivasi dan email konfirmasi wajib valid.');
        }
        if (!Validator::isStrongPassword($newPassword)) {
            throw new InvalidArgumentException('Kata sandi minimal 8 karakter serta mengandung huruf dan angka.');
        }

        $tokenHash = hash('sha256', $rawToken);
        $passwordHash = Security::hashPassword($newPassword, $appConfig);

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                "SELECT at.id AS token_id, at.user_account_id, at.expires_at, at.used_at,
                        ua.email, ua.account_status, ua.member_id
                 FROM activation_tokens at
                 JOIN user_accounts ua ON ua.id = at.user_account_id
                 WHERE at.token_hash = ?
                 FOR UPDATE"
            );
            $stmt->execute([$tokenHash]);
            $row = $stmt->fetch();

            if (!$row || $row['used_at'] !== null || strtotime((string)$row['expires_at']) <= time()) {
                throw new InvalidArgumentException('Token aktivasi tidak valid, sudah digunakan, atau telah kedaluwarsa.');
            }
            if ($row['account_status'] !== 'PENDING') {
                throw new InvalidArgumentException('Akun ini sudah aktif atau tidak dapat diaktivasi ulang.');
            }
            if ($row['email'] !== $emailConfirm) {
                throw new InvalidArgumentException('Email konfirmasi tidak cocok dengan undangan aktivasi.');
            }

            $pdo->prepare(
                "UPDATE user_accounts
                 SET password_hash = ?, account_status = 'ACTIVE', failed_login_attempts = 0, locked_until = NULL
                 WHERE id = ?"
            )->execute([$passwordHash, (int)$row['user_account_id']]);

            $pdo->prepare("UPDATE activation_tokens SET used_at = NOW() WHERE id = ?")
                ->execute([(int)$row['token_id']]);

            AuditLogModel::record($pdo, [
                'member_id'     => $row['member_id'] !== null ? (int)$row['member_id'] : null,
                'actor_user_id' => (int)$row['user_account_id'],
                'action'        => 'ACCOUNT_ACTIVATED',
                'entity_type'   => 'user_accounts',
                'entity_id'     => (int)$row['user_account_id'],
                'before_data'   => ['account_status' => 'PENDING'],
                'after_data'    => ['account_status' => 'ACTIVE'],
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
