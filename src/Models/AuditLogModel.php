<?php
/**
 * Append-Only Governance Audit Log Model
 */

declare(strict_types=1);

final class AuditLogModel
{
    public static function record(PDO $pdo, array $entry): int
    {
        $stmt = $pdo->prepare(
            "INSERT INTO profile_audit_logs
             (member_id, actor_user_id, action, entity_type, entity_id, change_request_id,
              before_data, after_data, ip_address, user_agent)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );

        $beforeJson = isset($entry['before_data'])
            ? json_encode($entry['before_data'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            : null;
        $afterJson = isset($entry['after_data'])
            ? json_encode($entry['after_data'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            : null;

        $stmt->execute([
            $entry['member_id'] ?? null,
            $entry['actor_user_id'] ?? null,
            (string)$entry['action'],
            (string)$entry['entity_type'],
            $entry['entity_id'] ?? null,
            $entry['change_request_id'] ?? null,
            $beforeJson,
            $afterJson,
            $entry['ip_address'] ?? Security::clientIp(),
            $entry['user_agent'] ?? Security::userAgent(),
        ]);

        return (int)$pdo->lastInsertId();
    }

    public static function listLogs(PDO $pdo, array $filters, int $page, int $perPage = 25): array
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filters['action'])) {
            $where[] = 'pal.action LIKE ?';
            $params[] = '%' . $filters['action'] . '%';
        }
        if (!empty($filters['entity_type'])) {
            $where[] = 'pal.entity_type = ?';
            $params[] = $filters['entity_type'];
        }
        if (!empty($filters['member_id'])) {
            $where[] = 'pal.member_id = ?';
            $params[] = (int)$filters['member_id'];
        }

        $whereSql = implode(' AND ', $where);

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM profile_audit_logs pal WHERE {$whereSql}");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $pagination = Paginator::build($total, $page, $perPage);

        $sql = "SELECT pal.*, m.member_number, m.full_name AS member_name, ua.email AS actor_email, ua.role_code AS actor_role
                FROM profile_audit_logs pal
                LEFT JOIN members m ON m.id = pal.member_id
                LEFT JOIN user_accounts ua ON ua.id = pal.actor_user_id
                WHERE {$whereSql}
                ORDER BY pal.created_at DESC, pal.id DESC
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
