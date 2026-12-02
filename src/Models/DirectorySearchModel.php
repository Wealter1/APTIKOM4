<?php
/**
 * Smart Directory Search Model
 * Strict Guardrails:
 *   - Prepared statements only
 *   - Campus / Study Program / Position / City match on the SAME verified, valid affiliation row
 *   - Expertise & Research/PkM filters use EXISTS subqueries (no duplicate member cards)
 *   - Only ACTIVE members matching profile_visibility are returned
 *   - Email/phone filtered in backend via MemberModel::sanitizeForViewer()
 */

declare(strict_types=1);

final class DirectorySearchModel
{
    public static function search(PDO $pdo, array $filters, ?array $viewer, int $page = 1, int $perPage = 12): array
    {
        $where = ["m.membership_status = 'ACTIVE'"];
        $params = [];

        if ($viewer === null) {
            $where[] = "m.profile_visibility = 'PUBLIC'";
        } else {
            $where[] = "m.profile_visibility IN ('PUBLIC', 'MEMBERS_ONLY')";
        }

        // Keyword search on member name, titles, or member_number
        $q = trim((string)($filters['q'] ?? ''));
        if ($q !== '') {
            $where[] = "(m.full_name LIKE ? OR m.member_number LIKE ? OR CONCAT_WS(' ', m.front_title, m.full_name, m.back_title) LIKE ?)";
            $like = '%' . $q . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        // Affiliation-level filters MUST match on the SAME active verified affiliation row
        $affConditions = [
            "ma.member_id = m.id",
            "ma.verification_status = 'VERIFIED'",
            "ma.valid_from <= CURDATE()",
            "(ma.valid_until IS NULL OR ma.valid_until >= CURDATE())",
        ];
        $hasAffFilter = false;

        if (!empty($filters['city_id'])) {
            $hasAffFilter = true;
            $affConditions[] = "c.city_id = ?";
            $params[] = (int)$filters['city_id'];
        }
        if (!empty($filters['campus_id'])) {
            $hasAffFilter = true;
            $affConditions[] = "ma.campus_id = ?";
            $params[] = (int)$filters['campus_id'];
        }
        if (!empty($filters['study_program_id'])) {
            $hasAffFilter = true;
            $affConditions[] = "ma.study_program_id = ?";
            $params[] = (int)$filters['study_program_id'];
        }
        if (!empty($filters['academic_position_id'])) {
            $hasAffFilter = true;
            $affConditions[] = "ma.academic_position_id = ?";
            $params[] = (int)$filters['academic_position_id'];
        }
        if (!empty($filters['structural_position_id'])) {
            $hasAffFilter = true;
            $affConditions[] = "ma.structural_position_id = ?";
            $params[] = (int)$filters['structural_position_id'];
        }

        if ($hasAffFilter) {
            $affSql = implode(' AND ', $affConditions);
            $where[] = "EXISTS (
                SELECT 1
                FROM member_affiliations ma
                JOIN campuses c ON c.id = ma.campus_id
                WHERE {$affSql}
            )";
        }

        // Competency filters use EXISTS (never direct JOIN) so member cards never duplicate
        $includeChildren = !empty($filters['include_children']);

        if (!empty($filters['expertise_id'])) {
            $expId = (int)$filters['expertise_id'];
            $ids = $includeChildren ? CompetencyModel::getTaxonomyDescendantIds($pdo, 'expertise_areas', $expId) : [$expId];
            $ph = implode(',', array_fill(0, count($ids), '?'));
            $where[] = "EXISTS (
                SELECT 1 FROM member_expertise me
                WHERE me.member_id = m.id
                  AND me.declaration_status <> 'REJECTED'
                  AND me.expertise_id IN ({$ph})
            )";
            foreach ($ids as $idVal) {
                $params[] = $idVal;
            }
        }

        if (!empty($filters['research_interest_id'])) {
            $resId = (int)$filters['research_interest_id'];
            $ids = $includeChildren ? CompetencyModel::getTaxonomyDescendantIds($pdo, 'research_interests', $resId) : [$resId];
            $ph = implode(',', array_fill(0, count($ids), '?'));
            $where[] = "EXISTS (
                SELECT 1 FROM member_research_interests mri
                JOIN research_interests ri ON ri.id = mri.research_interest_id
                WHERE mri.member_id = m.id
                  AND ri.interest_type = 'RESEARCH'
                  AND mri.declaration_status <> 'REJECTED'
                  AND mri.research_interest_id IN ({$ph})
            )";
            foreach ($ids as $idVal) {
                $params[] = $idVal;
            }
        }

        if (!empty($filters['pkm_interest_id'])) {
            $pkmId = (int)$filters['pkm_interest_id'];
            $ids = $includeChildren ? CompetencyModel::getTaxonomyDescendantIds($pdo, 'research_interests', $pkmId) : [$pkmId];
            $ph = implode(',', array_fill(0, count($ids), '?'));
            $where[] = "EXISTS (
                SELECT 1 FROM member_research_interests mri
                JOIN research_interests ri ON ri.id = mri.research_interest_id
                WHERE mri.member_id = m.id
                  AND ri.interest_type = 'PKM'
                  AND mri.declaration_status <> 'REJECTED'
                  AND mri.research_interest_id IN ({$ph})
            )";
            foreach ($ids as $idVal) {
                $params[] = $idVal;
            }
        }

        $whereSql = implode(' AND ', $where);

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM members m WHERE {$whereSql}");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $pagination = Paginator::build($total, $page, $perPage);

        $sql = "SELECT m.*
                FROM members m
                WHERE {$whereSql}
                ORDER BY m.full_name ASC, m.id ASC
                LIMIT ? OFFSET ?";

        $stmt = $pdo->prepare($sql);
        $idx = 1;
        foreach ($params as $p) {
            $stmt->bindValue($idx++, $p);
        }
        $stmt->bindValue($idx++, $pagination['per_page'], PDO::PARAM_INT);
        $stmt->bindValue($idx, $pagination['offset'], PDO::PARAM_INT);
        $stmt->execute();
        $members = $stmt->fetchAll();

        if (!$members) {
            return [
                'items'      => [],
                'pagination' => $pagination,
            ];
        }

        $memberIds = array_map(static fn($r) => (int)$r['id'], $members);
        $idPh = implode(',', array_fill(0, count($memberIds), '?'));

        // Batch load verified valid affiliations (prioritizing primary or matching filter)
        $affStmt = $pdo->prepare(
            "SELECT ma.*, c.name AS campus_name, c.acronym AS campus_acronym,
                    ct.city_type, ct.name AS city_name,
                    sp.degree_level, sp.name AS study_program_name,
                    ap.name AS academic_position_name,
                    stp.name AS structural_position_name
             FROM member_affiliations ma
             JOIN campuses c ON c.id = ma.campus_id
             JOIN cities ct ON ct.id = c.city_id
             JOIN study_programs sp ON sp.id = ma.study_program_id
             JOIN academic_positions ap ON ap.id = ma.academic_position_id
             LEFT JOIN structural_positions stp ON stp.id = ma.structural_position_id
             WHERE ma.member_id IN ({$idPh})
               AND ma.verification_status = 'VERIFIED'
               AND ma.valid_from <= CURDATE()
               AND (ma.valid_until IS NULL OR ma.valid_until >= CURDATE())
             ORDER BY ma.is_primary DESC, ma.id ASC"
        );
        $affStmt->execute($memberIds);
        $affByMember = [];
        foreach ($affStmt->fetchAll() as $a) {
            $mid = (int)$a['member_id'];
            $affByMember[$mid][] = $a;
        }

        // Batch load expertise tags
        $expStmt = $pdo->prepare(
            "SELECT me.member_id, ea.name, me.declaration_status
             FROM member_expertise me
             JOIN expertise_areas ea ON ea.id = me.expertise_id
             WHERE me.member_id IN ({$idPh}) AND me.declaration_status <> 'REJECTED'
             ORDER BY ea.name ASC"
        );
        $expStmt->execute($memberIds);
        $expByMember = [];
        foreach ($expStmt->fetchAll() as $e) {
            $expByMember[(int)$e['member_id']][] = $e;
        }

        // Batch load research/PkM tags
        $intStmt = $pdo->prepare(
            "SELECT mri.member_id, ri.interest_type, ri.name, mri.declaration_status
             FROM member_research_interests mri
             JOIN research_interests ri ON ri.id = mri.research_interest_id
             WHERE mri.member_id IN ({$idPh}) AND mri.declaration_status <> 'REJECTED'
             ORDER BY ri.interest_type ASC, ri.name ASC"
        );
        $intStmt->execute($memberIds);
        $intByMember = [];
        foreach ($intStmt->fetchAll() as $it) {
            $intByMember[(int)$it['member_id']][] = $it;
        }

        $items = [];
        foreach ($members as $m) {
            $mid = (int)$m['id'];
            $safeMember = MemberModel::sanitizeForViewer($m, $viewer);
            $affs = $affByMember[$mid] ?? [];

            // Select matching affiliation summary if affiliation filters are active, otherwise primary
            $summaryAff = $affs[0] ?? null;
            if ($hasAffFilter && $affs) {
                foreach ($affs as $candidate) {
                    if (!empty($filters['city_id']) && (int)$candidate['city_id'] !== (int)$filters['city_id']) continue;
                    if (!empty($filters['campus_id']) && (int)$candidate['campus_id'] !== (int)$filters['campus_id']) continue;
                    if (!empty($filters['study_program_id']) && (int)$candidate['study_program_id'] !== (int)$filters['study_program_id']) continue;
                    if (!empty($filters['academic_position_id']) && (int)$candidate['academic_position_id'] !== (int)$filters['academic_position_id']) continue;
                    if (!empty($filters['structural_position_id']) && (int)($candidate['structural_position_id'] ?? 0) !== (int)$filters['structural_position_id']) continue;
                    $summaryAff = $candidate;
                    break;
                }
            }

            $safeMember['primary_affiliation'] = $summaryAff;
            $safeMember['affiliation_count']   = count($affs);
            $safeMember['expertise']           = $expByMember[$mid] ?? [];
            $safeMember['interests']           = $intByMember[$mid] ?? [];
            $items[] = $safeMember;
        }

        return [
            'items'      => $items,
            'pagination' => $pagination,
        ];
    }
}
