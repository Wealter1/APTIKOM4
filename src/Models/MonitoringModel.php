<?php
/**
 * Data Quality & Governance Monitoring Model (PRD Section 4.6)
 */

declare(strict_types=1);

final class MonitoringModel
{
    public static function getAnomaliesSummary(PDO $pdo, int $expiryDays = 30, int $agingDays = 3): array
    {
        // 1. Active members without a valid, verified primary affiliation
        $noPrimary = $pdo->query(
            "SELECT m.id, m.member_number, m.full_name, m.email, m.membership_status
             FROM members m
             WHERE m.membership_status = 'ACTIVE'
               AND NOT EXISTS (
                 SELECT 1 FROM member_affiliations ma
                 WHERE ma.member_id = m.id
                   AND ma.is_primary = 1
                   AND ma.verification_status = 'VERIFIED'
                   AND ma.valid_from <= CURDATE()
                   AND (ma.valid_until IS NULL OR ma.valid_until >= CURDATE())
               )
             ORDER BY m.full_name ASC"
        )->fetchAll();

        // 2. Affiliations expiring within $expiryDays or already past valid_until while still VERIFIED
        $expStmt = $pdo->prepare(
            "SELECT ma.id, ma.member_id, m.member_number, m.full_name, c.name AS campus_name,
                    sp.degree_level, sp.name AS study_program_name, ma.valid_until,
                    DATEDIFF(ma.valid_until, CURDATE()) AS days_remaining
             FROM member_affiliations ma
             JOIN members m ON m.id = ma.member_id
             JOIN campuses c ON c.id = ma.campus_id
             JOIN study_programs sp ON sp.id = ma.study_program_id
             WHERE ma.verification_status = 'VERIFIED'
               AND ma.valid_until IS NOT NULL
               AND ma.valid_until <= DATE_ADD(CURDATE(), INTERVAL ? DAY)
             ORDER BY ma.valid_until ASC"
        );
        $expStmt->execute([$expiryDays]);
        $expiringAffiliations = $expStmt->fetchAll();

        // 3. Aging PENDING change requests exceeding $agingDays
        $agingStmt = $pdo->prepare(
            "SELECT pcr.id, pcr.member_id, m.member_number, m.full_name, pcr.request_type,
                    c.name AS campus_name, pcr.created_at,
                    TIMESTAMPDIFF(HOUR, pcr.created_at, NOW()) AS age_hours
             FROM profile_change_requests pcr
             JOIN members m ON m.id = pcr.member_id
             LEFT JOIN campuses c ON c.id = pcr.campus_id
             WHERE pcr.status = 'PENDING'
               AND pcr.created_at <= DATE_SUB(NOW(), INTERVAL ? DAY)
             ORDER BY pcr.created_at ASC"
        );
        $agingStmt->execute([$agingDays]);
        $agingQueue = $agingStmt->fetchAll();

        // 4. Unverified competencies (SELF_DECLARED / PENDING_VERIFICATION)
        $unverifiedExpertise = $pdo->query(
            "SELECT me.id, me.member_id, m.member_number, m.full_name, ea.name AS label, me.declaration_status, 'EXPERTISE' AS category
             FROM member_expertise me
             JOIN members m ON m.id = me.member_id
             JOIN expertise_areas ea ON ea.id = me.expertise_id
             WHERE me.declaration_status IN ('SELF_DECLARED', 'PENDING_VERIFICATION')
             ORDER BY me.created_at DESC"
        )->fetchAll();

        $unverifiedInterests = $pdo->query(
            "SELECT mri.id, mri.member_id, m.member_number, m.full_name, ri.name AS label, mri.declaration_status, ri.interest_type AS category
             FROM member_research_interests mri
             JOIN members m ON m.id = mri.member_id
             JOIN research_interests ri ON ri.id = mri.research_interest_id
             WHERE mri.declaration_status IN ('SELF_DECLARED', 'PENDING_VERIFICATION')
             ORDER BY mri.created_at DESC"
        )->fetchAll();

        // 5. Suspected duplicate member names or catalog terms
        $dupMembers = $pdo->query(
            "SELECT LOWER(TRIM(full_name)) AS normalized_name, COUNT(*) AS cnt,
                    GROUP_CONCAT(CONCAT(member_number, ' (', email, ')') SEPARATOR '; ') AS candidates
             FROM members
             GROUP BY LOWER(TRIM(full_name))
             HAVING COUNT(*) > 1"
        )->fetchAll();

        // 6. Failed notifications
        $failedNotifs = NotificationModel::listByStatus($pdo, 'FAILED', 30);

        return [
            'no_valid_primary'       => $noPrimary,
            'expiring_affiliations'  => $expiringAffiliations,
            'aging_pending_requests' => $agingQueue,
            'unverified_competencies'=> array_merge($unverifiedExpertise, $unverifiedInterests),
            'suspected_duplicates'   => $dupMembers,
            'failed_notifications'   => $failedNotifs,
        ];
    }
}
