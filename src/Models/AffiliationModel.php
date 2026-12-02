<?php
/**
 * Member Affiliation Model & Transactional Primary Affiliation Switch
 */

declare(strict_types=1);

final class AffiliationModel
{
    public static function listByMember(PDO $pdo, int $memberId, bool $verifiedValidOnly = false): array
    {
        $extraWhere = $verifiedValidOnly
            ? " AND ma.verification_status = 'VERIFIED' AND ma.valid_from <= CURDATE() AND (ma.valid_until IS NULL OR ma.valid_until >= CURDATE())"
            : '';

        $stmt = $pdo->prepare(
            "SELECT ma.*,
                    c.institution_code, c.name AS campus_name, c.acronym AS campus_acronym,
                    ct.city_type, ct.name AS city_name, ct.province_name,
                    sp.program_code, sp.degree_level, sp.name AS study_program_name,
                    ap.code AS academic_position_code, ap.name AS academic_position_name,
                    stp.code AS structural_position_code, stp.name AS structural_position_name
             FROM member_affiliations ma
             JOIN campuses c ON c.id = ma.campus_id
             JOIN cities ct ON ct.id = c.city_id
             JOIN study_programs sp ON sp.id = ma.study_program_id
             JOIN academic_positions ap ON ap.id = ma.academic_position_id
             LEFT JOIN structural_positions stp ON stp.id = ma.structural_position_id
             WHERE ma.member_id = ? {$extraWhere}
             ORDER BY ma.is_primary DESC, ma.verification_status = 'VERIFIED' DESC, ma.valid_from DESC, ma.id DESC"
        );
        $stmt->execute([$memberId]);
        return $stmt->fetchAll();
    }

    public static function verifyProgramBelongsToCampus(PDO $pdo, int $studyProgramId, int $campusId): bool
    {
        $stmt = $pdo->prepare(
            "SELECT 1 FROM study_programs WHERE id = ? AND campus_id = ? AND is_active = 1 LIMIT 1"
        );
        $stmt->execute([$studyProgramId, $campusId]);
        return (bool)$stmt->fetchColumn();
    }

    /**
     * Atomically switch primary affiliation for a member inside a single PDO transaction.
     * Strict Guardrail #3: Allowed ONLY for VERIFIED and currently valid affiliations owned by $memberId.
     */
    public static function setPrimaryAffiliationTransactional(
        PDO $pdo,
        int $memberId,
        int $affiliationId,
        int $actorUserId
    ): void {
        $pdo->beginTransaction();
        try {
            // Lock all affiliations for this member to prevent concurrent primary swaps
            $lockStmt = $pdo->prepare(
                "SELECT id, is_primary, verification_status, valid_from, valid_until
                 FROM member_affiliations
                 WHERE member_id = ?
                 FOR UPDATE"
            );
            $lockStmt->execute([$memberId]);
            $rows = $lockStmt->fetchAll();

            $target = null;
            $oldPrimaryId = null;
            $today = date('Y-m-d');

            foreach ($rows as $row) {
                if ((int)$row['is_primary'] === 1) {
                    $oldPrimaryId = (int)$row['id'];
                }
                if ((int)$row['id'] === $affiliationId) {
                    $target = $row;
                }
            }

            if ($target === null) {
                throw new RuntimeException('Afiliasi tidak ditemukan atau bukan milik akun Anda.');
            }
            if ($target['verification_status'] !== 'VERIFIED') {
                throw new InvalidArgumentException('Hanya afiliasi berstatus VERIFIED yang dapat dijadikan afiliasi utama.');
            }
            if ((string)$target['valid_from'] > $today || ($target['valid_until'] !== null && (string)$target['valid_until'] < $today)) {
                throw new InvalidArgumentException('Afiliasi di luar masa berlaku tidak dapat dijadikan afiliasi utama.');
            }
            if ($oldPrimaryId === $affiliationId) {
                $pdo->commit();
                return;
            }

            // Clear old primary first so unique generated column constraint is respected
            $pdo->prepare("UPDATE member_affiliations SET is_primary = 0 WHERE member_id = ? AND is_primary = 1")
                ->execute([$memberId]);

            $pdo->prepare("UPDATE member_affiliations SET is_primary = 1 WHERE id = ? AND member_id = ?")
                ->execute([$affiliationId, $memberId]);

            AuditLogModel::record($pdo, [
                'member_id'     => $memberId,
                'actor_user_id' => $actorUserId,
                'action'        => 'PRIMARY_AFFILIATION_CHANGED',
                'entity_type'   => 'member_affiliations',
                'entity_id'     => $affiliationId,
                'before_data'   => ['primary_affiliation_id' => $oldPrimaryId],
                'after_data'    => ['primary_affiliation_id' => $affiliationId],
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
