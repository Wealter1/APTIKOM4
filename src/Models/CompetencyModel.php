<?php
/**
 * Competency Model (Expertise Areas vs Research Interests vs PkM Interests)
 */

declare(strict_types=1);

final class CompetencyModel
{
    public static function listMemberExpertise(PDO $pdo, int $memberId): array
    {
        $stmt = $pdo->prepare(
            "SELECT me.*, ea.code, ea.name, ea.parent_id, p.name AS parent_name
             FROM member_expertise me
             JOIN expertise_areas ea ON ea.id = me.expertise_id
             LEFT JOIN expertise_areas p ON p.id = ea.parent_id
             WHERE me.member_id = ?
             ORDER BY ea.name ASC"
        );
        $stmt->execute([$memberId]);
        return $stmt->fetchAll();
    }

    public static function listMemberInterests(PDO $pdo, int $memberId, ?string $interestType = null): array
    {
        $sql = "SELECT mri.*, ri.interest_type, ri.code, ri.name, ri.parent_id, p.name AS parent_name
                FROM member_research_interests mri
                JOIN research_interests ri ON ri.id = mri.research_interest_id
                LEFT JOIN research_interests p ON p.id = ri.parent_id
                WHERE mri.member_id = ?";
        $params = [$memberId];
        if ($interestType !== null && in_array($interestType, ['RESEARCH', 'PKM'], true)) {
            $sql .= " AND ri.interest_type = ?";
            $params[] = $interestType;
        }
        $sql .= " ORDER BY ri.interest_type ASC, ri.name ASC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function addExpertise(
        PDO $pdo,
        int $memberId,
        int $expertiseId,
        int $actorUserId,
        string $status = 'SELF_DECLARED'
    ): int {
        $checkMaster = $pdo->prepare("SELECT id, name FROM expertise_areas WHERE id = ? AND is_active = 1 LIMIT 1");
        $checkMaster->execute([$expertiseId]);
        $master = $checkMaster->fetch();
        if (!$master) {
            throw new InvalidArgumentException('Bidang keahlian tidak ditemukan atau tidak aktif.');
        }

        $stmt = $pdo->prepare(
            "INSERT INTO member_expertise (member_id, expertise_id, declaration_status)
             VALUES (?, ?, ?)"
        );
        $stmt->execute([$memberId, $expertiseId, $status]);
        $id = (int)$pdo->lastInsertId();

        AuditLogModel::record($pdo, [
            'member_id'     => $memberId,
            'actor_user_id' => $actorUserId,
            'action'        => 'MEMBER_EXPERTISE_ADDED',
            'entity_type'   => 'member_expertise',
            'entity_id'     => $id,
            'after_data'    => ['expertise_id' => $expertiseId, 'name' => $master['name'], 'status' => $status],
        ]);

        return $id;
    }

    public static function removeExpertise(PDO $pdo, int $memberId, int $memberExpertiseId, int $actorUserId): void
    {
        $stmt = $pdo->prepare("SELECT * FROM member_expertise WHERE id = ? AND member_id = ? LIMIT 1");
        $stmt->execute([$memberExpertiseId, $memberId]);
        $row = $stmt->fetch();
        if (!$row) {
            throw new RuntimeException('Data keahlian anggota tidak ditemukan.');
        }

        $pdo->prepare("DELETE FROM member_expertise WHERE id = ? AND member_id = ?")
            ->execute([$memberExpertiseId, $memberId]);

        AuditLogModel::record($pdo, [
            'member_id'     => $memberId,
            'actor_user_id' => $actorUserId,
            'action'        => 'MEMBER_EXPERTISE_REMOVED',
            'entity_type'   => 'member_expertise',
            'entity_id'     => $memberExpertiseId,
            'before_data'   => ['expertise_id' => (int)$row['expertise_id']],
        ]);
    }

    public static function addInterest(
        PDO $pdo,
        int $memberId,
        int $interestId,
        int $actorUserId,
        string $status = 'SELF_DECLARED'
    ): int {
        $checkMaster = $pdo->prepare("SELECT id, interest_type, name FROM research_interests WHERE id = ? AND is_active = 1 LIMIT 1");
        $checkMaster->execute([$interestId]);
        $master = $checkMaster->fetch();
        if (!$master) {
            throw new InvalidArgumentException('Topik minat penelitian/PkM tidak ditemukan atau tidak aktif.');
        }

        $stmt = $pdo->prepare(
            "INSERT INTO member_research_interests (member_id, research_interest_id, declaration_status)
             VALUES (?, ?, ?)"
        );
        $stmt->execute([$memberId, $interestId, $status]);
        $id = (int)$pdo->lastInsertId();

        AuditLogModel::record($pdo, [
            'member_id'     => $memberId,
            'actor_user_id' => $actorUserId,
            'action'        => 'MEMBER_INTEREST_ADDED',
            'entity_type'   => 'member_research_interests',
            'entity_id'     => $id,
            'after_data'    => ['research_interest_id' => $interestId, 'type' => $master['interest_type'], 'name' => $master['name'], 'status' => $status],
        ]);

        return $id;
    }

    public static function removeInterest(PDO $pdo, int $memberId, int $memberInterestId, int $actorUserId): void
    {
        $stmt = $pdo->prepare("SELECT * FROM member_research_interests WHERE id = ? AND member_id = ? LIMIT 1");
        $stmt->execute([$memberInterestId, $memberId]);
        $row = $stmt->fetch();
        if (!$row) {
            throw new RuntimeException('Data minat anggota tidak ditemukan.');
        }

        $pdo->prepare("DELETE FROM member_research_interests WHERE id = ? AND member_id = ?")
            ->execute([$memberInterestId, $memberId]);

        AuditLogModel::record($pdo, [
            'member_id'     => $memberId,
            'actor_user_id' => $actorUserId,
            'action'        => 'MEMBER_INTEREST_REMOVED',
            'entity_type'   => 'member_research_interests',
            'entity_id'     => $memberInterestId,
            'before_data'   => ['research_interest_id' => (int)$row['research_interest_id']],
        ]);
    }

    /**
     * Resolve parent + recursive child IDs using MySQL 8 recursive CTE (for hierarchical Smart Search).
     */
    public static function getTaxonomyDescendantIds(PDO $pdo, string $table, int $rootId): array
    {
        if (!in_array($table, ['expertise_areas', 'research_interests'], true)) {
            return [$rootId];
        }
        $sql = "WITH RECURSIVE tree AS (
                    SELECT id FROM {$table} WHERE id = ? AND is_active = 1
                    UNION ALL
                    SELECT t.id FROM {$table} t
                    JOIN tree tr ON t.parent_id = tr.id
                    WHERE t.is_active = 1
                )
                SELECT id FROM tree";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$rootId]);
        $ids = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
        return $ids ?: [$rootId];
    }
}
