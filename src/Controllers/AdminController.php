<?php
/**
 * Admin, Campus Operator & Super Admin Controller
 */

declare(strict_types=1);

final class AdminController
{
    public static function members(PDO $pdo): void
    {
        $user = RoleMiddleware::requireRoles($pdo, ['SUPER_ADMIN', 'APTIKOM_ADMIN', 'CAMPUS_OPERATOR']);
        $filters = [
            'q'                 => trim((string)($_GET['q'] ?? '')),
            'membership_status' => trim((string)($_GET['membership_status'] ?? '')),
        ];
        $page = max(1, (int)($_GET['page'] ?? 1));
        $members = MemberModel::listForAdmin($pdo, $filters, $page, 20, $user);
        $catalogs = MasterDataModel::getCatalogs($pdo, true);
        $scopes = ScopeMiddleware::getActiveScopes($pdo, (int)$user['id']);

        Response::render('admin/members', [
            'viewer'   => $user,
            'members'  => $members,
            'filters'  => $filters,
            'catalogs' => $catalogs,
            'scopes'   => $scopes,
        ]);
    }

    public static function inviteMember(PDO $pdo, array $appConfig): void
    {
        $user = RoleMiddleware::requireRoles($pdo, ['SUPER_ADMIN', 'APTIKOM_ADMIN', 'CAMPUS_OPERATOR']);

        try {
            $roleCode = strtoupper(trim((string)($_POST['role_code'] ?? 'MEMBER')));
            // Only SUPER_ADMIN may invite non-MEMBER privileged accounts
            if ($user['role_code'] !== 'SUPER_ADMIN') {
                $roleCode = 'MEMBER';
            }

            $res = ActivationService::inviteMember($pdo, [
                'member_number'     => $_POST['member_number'] ?? '',
                'full_name'         => $_POST['full_name'] ?? '',
                'front_title'       => $_POST['front_title'] ?? '',
                'back_title'        => $_POST['back_title'] ?? '',
                'nidn_nuptk'        => $_POST['nidn_nuptk'] ?? '',
                'email'             => $_POST['email'] ?? '',
                'phone'             => $_POST['phone'] ?? '',
                'role_code'         => $roleCode,
                'membership_status' => $_POST['membership_status'] ?? 'PENDING',
            ], (int)$user['id'], $appConfig);

            Flash::set(
                'success',
                'Undangan berhasil dibuat. Token aktivasi demo: ' . $res['raw_token']
            );
        } catch (Throwable $e) {
            Flash::set('error', $e->getMessage());
        }

        Response::redirect('/admin/members');
    }

    public static function reissueToken(PDO $pdo, array $appConfig): void
    {
        $user = RoleMiddleware::requireRoles($pdo, ['SUPER_ADMIN', 'APTIKOM_ADMIN', 'CAMPUS_OPERATOR']);
        try {
            $uaId = (int)($_POST['user_account_id'] ?? 0);
            if ($user['role_code'] === 'CAMPUS_OPERATOR') {
                $targetAcc = UserAccountModel::findById($pdo, $uaId);
                $targetMemberId = $targetAcc && $targetAcc['member_id'] !== null ? (int)$targetAcc['member_id'] : 0;
                $invitedBySelfStmt = $pdo->prepare("SELECT 1 FROM activation_tokens WHERE user_account_id = ? AND created_by = ? LIMIT 1");
                $invitedBySelfStmt->execute([$uaId, (int)$user['id']]);
                $invitedBySelf = (bool)$invitedBySelfStmt->fetchColumn();
                if (!$invitedBySelf && ($targetMemberId <= 0 || !ScopeMiddleware::canAccessMember($pdo, $user, $targetMemberId))) {
                    throw new RuntimeException('Akses ditolak: anggota berada di luar cakupan kampus Anda.');
                }
            }
            $rawToken = ActivationService::reissueToken($pdo, $uaId, (int)$user['id'], $appConfig);
            Flash::set('success', 'Token aktivasi baru diterbitkan: ' . $rawToken);
        } catch (Throwable $e) {
            Flash::set('error', $e->getMessage());
        }
        Response::redirect('/admin/members');
    }

    public static function updateMembershipStatus(PDO $pdo): void
    {
        $user = RoleMiddleware::requireRoles($pdo, ['SUPER_ADMIN', 'APTIKOM_ADMIN']);
        try {
            $memberId = (int)($_POST['member_id'] ?? 0);
            $status = strtoupper(trim((string)($_POST['membership_status'] ?? '')));
            MemberModel::updateMembershipStatus($pdo, $memberId, $status, (int)$user['id']);
            Flash::set('success', 'Status keanggotaan berhasil diperbarui.');
        } catch (Throwable $e) {
            Flash::set('error', $e->getMessage());
        }
        Response::redirect('/admin/members');
    }

    public static function anomalies(PDO $pdo, array $appConfig): void
    {
        $user = RoleMiddleware::requireRoles($pdo, ['SUPER_ADMIN', 'APTIKOM_ADMIN']);
        $summary = MonitoringModel::getAnomaliesSummary(
            $pdo,
            (int)$appConfig['security']['expiry_warning_days'],
            (int)$appConfig['security']['aging_queue_days']
        );

        Response::render('admin/anomalies', [
            'viewer'  => $user,
            'summary' => $summary,
        ]);
    }

    public static function retryNotification(PDO $pdo): void
    {
        RoleMiddleware::requireRoles($pdo, ['SUPER_ADMIN', 'APTIKOM_ADMIN']);
        $notifId = (int)($_POST['notification_id'] ?? 0);
        $ok = NotificationModel::retry($pdo, $notifId);
        Flash::set($ok ? 'success' : 'error', $ok ? 'Notifikasi berhasil dikirim ulang.' : 'Pengiriman ulang notifikasi masih gagal.');
        Response::redirect('/admin/anomalies');
    }

    public static function auditLogs(PDO $pdo): void
    {
        $user = RoleMiddleware::requireRoles($pdo, ['SUPER_ADMIN', 'APTIKOM_ADMIN']);
        $filters = [
            'action'      => trim((string)($_GET['action'] ?? '')),
            'entity_type' => trim((string)($_GET['entity_type'] ?? '')),
            'member_id'   => (int)($_GET['member_id'] ?? 0) ?: null,
        ];
        $page = max(1, (int)($_GET['page'] ?? 1));
        $logs = AuditLogModel::listLogs($pdo, $filters, $page, 30);

        Response::render('admin/audit_logs', [
            'viewer'  => $user,
            'logs'    => $logs,
            'filters' => $filters,
        ]);
    }

    public static function rolesAndScopes(PDO $pdo): void
    {
        $user = RoleMiddleware::requireRoles($pdo, ['SUPER_ADMIN']);
        $accounts = UserAccountModel::listAllAccounts($pdo);
        $catalogs = MasterDataModel::getCatalogs($pdo, false);
        $scopes = $pdo->query(
            "SELECT vs.*, ua.email, ua.role_code, c.name AS city_name, c.city_type, cam.name AS campus_name
             FROM verifier_scopes vs
             JOIN user_accounts ua ON ua.id = vs.user_account_id
             LEFT JOIN cities c ON c.id = vs.city_id
             LEFT JOIN campuses cam ON cam.id = vs.campus_id
             ORDER BY vs.id DESC"
        )->fetchAll();

        Response::render('admin/roles_scopes', [
            'viewer'   => $user,
            'accounts' => $accounts,
            'catalogs' => $catalogs,
            'scopes'   => $scopes,
        ]);
    }

    public static function updateAccountRole(PDO $pdo): void
    {
        $user = RoleMiddleware::requireRoles($pdo, ['SUPER_ADMIN']);
        try {
            $targetId = (int)($_POST['user_account_id'] ?? 0);
            $roleCode = strtoupper(trim((string)($_POST['role_code'] ?? '')));
            $status   = strtoupper(trim((string)($_POST['account_status'] ?? '')));
            UserAccountModel::updateRoleAndStatus($pdo, $targetId, $roleCode, $status, (int)$user['id']);
            Flash::set('success', 'Role & status akun berhasil diperbarui.');
        } catch (Throwable $e) {
            Flash::set('error', $e->getMessage());
        }
        Response::redirect('/admin/roles');
    }

    public static function addScope(PDO $pdo): void
    {
        $user = RoleMiddleware::requireRoles($pdo, ['SUPER_ADMIN']);
        try {
            $targetUserId = (int)($_POST['user_account_id'] ?? 0);
            $scopeType = strtoupper(trim((string)($_POST['scope_type'] ?? '')));
            $province = trim((string)($_POST['province_name'] ?? '')) ?: null;
            $cityId = !empty($_POST['city_id']) ? (int)$_POST['city_id'] : null;
            $campusId = !empty($_POST['campus_id']) ? (int)$_POST['campus_id'] : null;

            $stmt = $pdo->prepare(
                "INSERT INTO verifier_scopes (user_account_id, scope_type, province_name, city_id, campus_id, is_active)
                 VALUES (?, ?, ?, ?, ?, 1)"
            );
            $stmt->execute([$targetUserId, $scopeType, $province, $cityId, $campusId]);
            $scopeId = (int)$pdo->lastInsertId();

            AuditLogModel::record($pdo, [
                'actor_user_id' => (int)$user['id'],
                'action'        => 'VERIFIER_SCOPE_ADDED',
                'entity_type'   => 'verifier_scopes',
                'entity_id'     => $scopeId,
                'after_data'    => compact('targetUserId', 'scopeType', 'province', 'cityId', 'campusId'),
            ]);
            Flash::set('success', 'Cakupan wilayah/kampus berhasil ditambahkan.');
        } catch (Throwable $e) {
            Flash::set('error', $e->getMessage());
        }
        Response::redirect('/admin/roles');
    }

    public static function toggleScope(PDO $pdo): void
    {
        $user = RoleMiddleware::requireRoles($pdo, ['SUPER_ADMIN']);
        $scopeId = (int)($_POST['scope_id'] ?? 0);
        $isActive = !empty($_POST['is_active']) ? 1 : 0;

        $pdo->prepare("UPDATE verifier_scopes SET is_active = ? WHERE id = ?")->execute([$isActive, $scopeId]);
        AuditLogModel::record($pdo, [
            'actor_user_id' => (int)$user['id'],
            'action'        => 'VERIFIER_SCOPE_TOGGLED',
            'entity_type'   => 'verifier_scopes',
            'entity_id'     => $scopeId,
            'after_data'    => ['is_active' => $isActive],
        ]);

        Flash::set('success', 'Status cakupan verifikator diperbarui.');
        Response::redirect('/admin/roles');
    }
}
