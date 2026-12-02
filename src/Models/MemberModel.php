<?php
/**
 * Member Identity & Backend Privacy Filtering Model
 */

declare(strict_types=1);

final class MemberModel
{
    public static function findById(PDO $pdo, int $memberId): ?array
    {
        $stmt = $pdo->prepare(
            "SELECT m.*, ua.id AS user_account_id, ua.account_status, ua.role_code
             FROM members m
             LEFT JOIN user_accounts ua ON ua.member_id = m.id
             WHERE m.id = ? LIMIT 1"
        );
        $stmt->execute([$memberId]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Enforce profile_visibility & field-level email/phone visibility strictly in backend.
     */
    public static function findVisibleProfile(PDO $pdo, int $memberId, ?array $viewer): ?array
    {
        $member = self::findById($pdo, $memberId);
        if (!$member) {
            return null;
        }

        $isOwner = ($viewer !== null && $viewer['member_id'] !== null && (int)$viewer['member_id'] === $memberId);
        $isPrivileged = ($viewer !== null && ScopeMiddleware::canAccessMember($pdo, $viewer, $memberId));

        if ($member['membership_status'] !== 'ACTIVE' && !$isOwner && !$isPrivileged) {
            return null;
        }

        if ($member['profile_visibility'] === 'PRIVATE' && !$isOwner && !$isPrivileged) {
            return null;
        }
        if ($member['profile_visibility'] === 'MEMBERS_ONLY' && $viewer === null) {
            return null;
        }

        return self::sanitizeForViewer($member, $viewer, $isOwner, $isPrivileged);
    }

    public static function sanitizeForViewer(
        array $member,
        ?array $viewer,
        bool $isOwner = false,
        bool $isPrivileged = false
    ): array {
        if (!$isOwner && $viewer !== null && $viewer['member_id'] !== null) {
            $isOwner = ((int)$viewer['member_id'] === (int)$member['id']);
        }
        if (!$isPrivileged && $viewer !== null) {
            $isPrivileged = in_array($viewer['role_code'], ['SUPER_ADMIN', 'APTIKOM_ADMIN'], true);
        }

        $canEmail = $isOwner || $isPrivileged
            || $member['email_visibility'] === 'PUBLIC'
            || ($member['email_visibility'] === 'MEMBERS_ONLY' && $viewer !== null);

        $canPhone = $isOwner || $isPrivileged
            || $member['phone_visibility'] === 'PUBLIC'
            || ($member['phone_visibility'] === 'MEMBERS_ONLY' && $viewer !== null);

        $member['can_view_email'] = $canEmail;
        $member['can_view_phone'] = $canPhone;
        if (!$canEmail) {
            $member['email'] = null;
        }
        if (!$canPhone) {
            $member['phone'] = null;
        }

        return $member;
    }

    /**
     * Update non-sensitive profile attributes directly for the authenticated owner.
     */
    public static function updateNonSensitiveProfile(
        PDO $pdo,
        int $memberId,
        int $actorUserId,
        array $input,
        ?string $newPhotoPath = null
    ): void {
        $visValues = ['PUBLIC', 'MEMBERS_ONLY', 'PRIVATE'];
        $profileVis = $input['profile_visibility'] ?? 'PUBLIC';
        $emailVis   = $input['email_visibility'] ?? 'PRIVATE';
        $phoneVis   = $input['phone_visibility'] ?? 'PRIVATE';

        if (!in_array($profileVis, $visValues, true) || !in_array($emailVis, $visValues, true) || !in_array($phoneVis, $visValues, true)) {
            throw new InvalidArgumentException('Pengaturan visibilitas tidak valid.');
        }

        $orcid   = trim((string)($input['orcid_url'] ?? ''));
        $linkedin = trim((string)($input['linkedin_url'] ?? ''));
        $scholar = trim((string)($input['google_scholar_url'] ?? ''));
        $website = trim((string)($input['website_url'] ?? ''));

        if (!Validator::isOrcidUrl($orcid)) {
            throw new InvalidArgumentException('Format tautan ORCID harus berupa https://orcid.org/0000-0000-0000-0000.');
        }
        if (!Validator::isHttpUrl($linkedin) || !Validator::isHttpUrl($scholar) || !Validator::isHttpUrl($website)) {
            throw new InvalidArgumentException('Tautan eksternal harus diawali http:// atau https://.');
        }

        $phone = trim((string)($input['phone'] ?? ''));
        $bio   = trim((string)($input['bio'] ?? ''));

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT * FROM members WHERE id = ? FOR UPDATE");
            $stmt->execute([$memberId]);
            $before = $stmt->fetch();
            if (!$before) {
                throw new RuntimeException('Data anggota tidak ditemukan.');
            }

            $photoPath = $newPhotoPath ?? $before['photo_path'];

            $upd = $pdo->prepare(
                "UPDATE members
                 SET phone = ?, bio = ?, orcid_url = ?, linkedin_url = ?, google_scholar_url = ?,
                     website_url = ?, photo_path = ?, profile_visibility = ?, email_visibility = ?, phone_visibility = ?
                 WHERE id = ?"
            );
            $upd->execute([
                $phone !== '' ? $phone : null,
                $bio !== '' ? $bio : null,
                $orcid !== '' ? $orcid : null,
                $linkedin !== '' ? $linkedin : null,
                $scholar !== '' ? $scholar : null,
                $website !== '' ? $website : null,
                $photoPath,
                $profileVis,
                $emailVis,
                $phoneVis,
                $memberId,
            ]);

            AuditLogModel::record($pdo, [
                'member_id'     => $memberId,
                'actor_user_id' => $actorUserId,
                'action'        => 'MEMBER_PROFILE_UPDATED',
                'entity_type'   => 'members',
                'entity_id'     => $memberId,
                'before_data'   => [
                    'phone'              => $before['phone'],
                    'bio'                => $before['bio'],
                    'orcid_url'          => $before['orcid_url'],
                    'linkedin_url'       => $before['linkedin_url'],
                    'profile_visibility' => $before['profile_visibility'],
                    'email_visibility'   => $before['email_visibility'],
                    'phone_visibility'   => $before['phone_visibility'],
                    'photo_path'         => $before['photo_path'],
                ],
                'after_data'    => [
                    'phone'              => $phone !== '' ? $phone : null,
                    'bio'                => $bio !== '' ? $bio : null,
                    'orcid_url'          => $orcid !== '' ? $orcid : null,
                    'linkedin_url'       => $linkedin !== '' ? $linkedin : null,
                    'profile_visibility' => $profileVis,
                    'email_visibility'   => $emailVis,
                    'phone_visibility'   => $phoneVis,
                    'photo_path'         => $photoPath,
                ],
            ]);

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function updateMembershipStatus(
        PDO $pdo,
        int $memberId,
        string $status,
        int $actorUserId
    ): void {
        if (!in_array($status, ['PENDING', 'ACTIVE', 'SUSPENDED', 'INACTIVE'], true)) {
            throw new InvalidArgumentException('Status keanggotaan tidak valid.');
        }

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT * FROM members WHERE id = ? FOR UPDATE");
            $stmt->execute([$memberId]);
            $before = $stmt->fetch();
            if (!$before) {
                throw new RuntimeException('Anggota tidak ditemukan.');
            }

            $pdo->prepare("UPDATE members SET membership_status = ? WHERE id = ?")->execute([$status, $memberId]);

            AuditLogModel::record($pdo, [
                'member_id'     => $memberId,
                'actor_user_id' => $actorUserId,
                'action'        => 'MEMBERSHIP_STATUS_UPDATED',
                'entity_type'   => 'members',
                'entity_id'     => $memberId,
                'before_data'   => ['membership_status' => $before['membership_status']],
                'after_data'    => ['membership_status' => $status],
            ]);

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function listForAdmin(PDO $pdo, array $filters, int $page, int $perPage = 20, ?array $scopedOperator = null): array
    {
        $where = ['1=1'];
        $params = [];

        if ($scopedOperator !== null && $scopedOperator['role_code'] === 'CAMPUS_OPERATOR') {
            $where[] = "(EXISTS (
                SELECT 1 FROM member_affiliations ma
                JOIN campuses cam ON cam.id = ma.campus_id
                JOIN cities ct ON ct.id = cam.city_id
                JOIN verifier_scopes vs ON vs.user_account_id = ? AND vs.is_active = 1
                WHERE ma.member_id = m.id
                  AND (
                    (vs.scope_type = 'CAMPUS' AND vs.campus_id = cam.id) OR
                    (vs.scope_type = 'CITY' AND vs.city_id = cam.city_id) OR
                    (vs.scope_type = 'PROVINCE' AND vs.province_name = ct.province_name)
                  )
            ) OR EXISTS (
                SELECT 1 FROM activation_tokens at
                WHERE at.user_account_id = ua.id AND at.created_by = ?
            ))";
            $params[] = (int)$scopedOperator['id'];
            $params[] = (int)$scopedOperator['id'];
        }

        if (!empty($filters['q'])) {
            $where[] = '(m.full_name LIKE ? OR m.member_number LIKE ? OR m.email LIKE ?)';
            $like = '%' . $filters['q'] . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        if (!empty($filters['membership_status'])) {
            $where[] = 'm.membership_status = ?';
            $params[] = $filters['membership_status'];
        }

        $whereSql = implode(' AND ', $where);
        $countStmt = $pdo->prepare(
            "SELECT COUNT(*) FROM members m LEFT JOIN user_accounts ua ON ua.member_id = m.id WHERE {$whereSql}"
        );
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $pagination = Paginator::build($total, $page, $perPage);
        $sql = "SELECT m.*, ua.id AS user_account_id, ua.account_status, ua.role_code
                FROM members m
                LEFT JOIN user_accounts ua ON ua.member_id = m.id
                WHERE {$whereSql}
                ORDER BY m.created_at DESC, m.id DESC
                LIMIT ? OFFSET ?";

        $stmt = $pdo->prepare($sql);
        $idx = 1;
        foreach ($params as $p) {
            $stmt->bindValue($idx++, $p);
        }
        $stmt->bindValue($idx++, $pagination['per_page'], PDO::PARAM_INT);
        $stmt->bindValue($idx, $pagination['offset'], PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items'      => $stmt->fetchAll(),
            'pagination' => $pagination,
        ];
    }
}
