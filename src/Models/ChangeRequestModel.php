<?php
/**
 * Profile Change Requests & Attachments Model
 */

declare(strict_types=1);

final class ChangeRequestModel
{
    public static function findById(PDO $pdo, int $requestId): ?array
    {
        $stmt = $pdo->prepare(
            "SELECT pcr.*,
                    m.member_number, m.full_name, m.front_title, m.back_title, m.email AS member_email,
                    c.name AS campus_name, c.institution_code,
                    ct.city_type, ct.name AS city_name, ct.province_name,
                    sub.email AS submitted_by_email,
                    rev.email AS reviewed_by_email
             FROM profile_change_requests pcr
             JOIN members m ON m.id = pcr.member_id
             LEFT JOIN campuses c ON c.id = pcr.campus_id
             LEFT JOIN cities ct ON ct.id = c.city_id
             JOIN user_accounts sub ON sub.id = pcr.submitted_by
             LEFT JOIN user_accounts rev ON rev.id = pcr.reviewed_by
             WHERE pcr.id = ?
             LIMIT 1"
        );
        $stmt->execute([$requestId]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        $row['attachments'] = self::listAttachments($pdo, $requestId);
        return $row;
    }

    public static function listAttachments(PDO $pdo, int $requestId): array
    {
        $stmt = $pdo->prepare(
            "SELECT * FROM change_request_attachments WHERE change_request_id = ? ORDER BY id ASC"
        );
        $stmt->execute([$requestId]);
        return $stmt->fetchAll();
    }

    public static function findAttachmentById(PDO $pdo, int $attachmentId): ?array
    {
        $stmt = $pdo->prepare(
            "SELECT cra.*, pcr.member_id, pcr.campus_id
             FROM change_request_attachments cra
             JOIN profile_change_requests pcr ON pcr.id = cra.change_request_id
             WHERE cra.id = ? LIMIT 1"
        );
        $stmt->execute([$attachmentId]);
        return $stmt->fetch() ?: null;
    }

    public static function listByMember(PDO $pdo, int $memberId): array
    {
        $stmt = $pdo->prepare(
            "SELECT pcr.*, c.name AS campus_name, rev.email AS reviewed_by_email,
                    TIMESTAMPDIFF(HOUR, pcr.created_at, NOW()) AS age_hours
             FROM profile_change_requests pcr
             LEFT JOIN campuses c ON c.id = pcr.campus_id
             LEFT JOIN user_accounts rev ON rev.id = pcr.reviewed_by
             WHERE pcr.member_id = ?
             ORDER BY pcr.created_at DESC, pcr.id DESC"
        );
        $stmt->execute([$memberId]);
        return $stmt->fetchAll();
    }

    /**
     * List verification queue filtered by Verifier/Operator scope and optional status.
     */
    public static function listQueue(PDO $pdo, array $viewer, string $status = 'PENDING', int $page = 1, int $perPage = 20): array
    {
        $where = ['1=1'];
        $params = [];

        if ($status !== '' && $status !== 'ALL') {
            $where[] = 'pcr.status = ?';
            $params[] = $status;
        }

        if (!ScopeMiddleware::isGlobalAdmin($viewer['role_code'])) {
            $where[] = "EXISTS (
                SELECT 1 FROM verifier_scopes vs
                LEFT JOIN campuses sc ON sc.id = pcr.campus_id
                LEFT JOIN cities sct ON sct.id = sc.city_id
                WHERE vs.user_account_id = ? AND vs.is_active = 1
                  AND (
                    (vs.scope_type = 'CAMPUS'   AND vs.campus_id = pcr.campus_id) OR
                    (vs.scope_type = 'CITY'     AND vs.city_id = sc.city_id) OR
                    (vs.scope_type = 'PROVINCE' AND vs.province_name = sct.province_name)
                  )
            )";
            $params[] = (int)$viewer['id'];
        }

        $whereSql = implode(' AND ', $where);
        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM profile_change_requests pcr WHERE {$whereSql}");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $pagination = Paginator::build($total, $page, $perPage);

        $sql = "SELECT pcr.*, m.member_number, m.full_name, m.front_title, m.back_title,
                       c.name AS campus_name, ct.name AS city_name, ct.city_type,
                       TIMESTAMPDIFF(HOUR, pcr.created_at, NOW()) AS age_hours,
                       (SELECT COUNT(*) FROM change_request_attachments cra WHERE cra.change_request_id = pcr.id) AS attachment_count
                FROM profile_change_requests pcr
                JOIN members m ON m.id = pcr.member_id
                LEFT JOIN campuses c ON c.id = pcr.campus_id
                LEFT JOIN cities ct ON ct.id = c.city_id
                WHERE {$whereSql}
                ORDER BY pcr.status = 'PENDING' DESC, pcr.created_at ASC, pcr.id ASC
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
