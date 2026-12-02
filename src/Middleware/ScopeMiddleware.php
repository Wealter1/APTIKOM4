<?php
/**
 * Regional / Institutional Verifier & Campus Operator Scope Middleware
 */

declare(strict_types=1);

final class ScopeMiddleware
{
    public static function getActiveScopes(PDO $pdo, int $userAccountId): array
    {
        $stmt = $pdo->prepare(
            "SELECT vs.id, vs.scope_type, vs.province_name, vs.city_id, vs.campus_id,
                    c.name AS city_name, c.city_type,
                    cam.name AS campus_name, cam.institution_code
             FROM verifier_scopes vs
             LEFT JOIN cities c ON c.id = vs.city_id
             LEFT JOIN campuses cam ON cam.id = vs.campus_id
             WHERE vs.user_account_id = ? AND vs.is_active = 1"
        );
        $stmt->execute([$userAccountId]);
        return $stmt->fetchAll();
    }

    public static function isGlobalAdmin(string $roleCode): bool
    {
        return in_array($roleCode, ['SUPER_ADMIN', 'APTIKOM_ADMIN'], true);
    }

    /**
     * Check whether authenticated user is allowed to act on a specific campus_id.
     */
    public static function canAccessCampus(PDO $pdo, array $user, ?int $campusId): bool
    {
        if (self::isGlobalAdmin($user['role_code'])) {
            return true;
        }
        if (!in_array($user['role_code'], ['VERIFIER', 'CAMPUS_OPERATOR'], true)) {
            return false;
        }
        if ($campusId === null || $campusId <= 0) {
            return false;
        }

        $stmt = $pdo->prepare(
            "SELECT 1
             FROM campuses cam
             JOIN cities ct ON ct.id = cam.city_id
             JOIN verifier_scopes vs ON vs.user_account_id = ? AND vs.is_active = 1
             WHERE cam.id = ?
               AND (
                    (vs.scope_type = 'CAMPUS'   AND vs.campus_id = cam.id) OR
                    (vs.scope_type = 'CITY'     AND vs.city_id = cam.city_id) OR
                    (vs.scope_type = 'PROVINCE' AND vs.province_name = ct.province_name)
               )
             LIMIT 1"
        );
        $stmt->execute([(int)$user['id'], $campusId]);
        return (bool)$stmt->fetchColumn();
    }

    /**
     * Check whether authenticated user is allowed to inspect/manage a specific member's affiliations/SK.
     */
    public static function canAccessMember(PDO $pdo, array $user, int $memberId): bool
    {
        if ($user['member_id'] !== null && (int)$user['member_id'] === $memberId) {
            return true;
        }
        if (self::isGlobalAdmin($user['role_code'])) {
            return true;
        }
        if (!in_array($user['role_code'], ['VERIFIER', 'CAMPUS_OPERATOR'], true)) {
            return false;
        }

        // Allowed if member has an affiliation or pending request under verifier/operator scope
        $stmt = $pdo->prepare(
            "SELECT 1
             FROM verifier_scopes vs
             WHERE vs.user_account_id = ? AND vs.is_active = 1
               AND (
                 EXISTS (
                   SELECT 1 FROM member_affiliations ma
                   JOIN campuses cam ON cam.id = ma.campus_id
                   JOIN cities ct ON ct.id = cam.city_id
                   WHERE ma.member_id = ?
                     AND (
                       (vs.scope_type = 'CAMPUS' AND vs.campus_id = cam.id) OR
                       (vs.scope_type = 'CITY' AND vs.city_id = cam.city_id) OR
                       (vs.scope_type = 'PROVINCE' AND vs.province_name = ct.province_name)
                     )
                 )
                 OR EXISTS (
                   SELECT 1 FROM profile_change_requests pcr
                   JOIN campuses cam ON cam.id = pcr.campus_id
                   JOIN cities ct ON ct.id = cam.city_id
                   WHERE pcr.member_id = ?
                     AND (
                       (vs.scope_type = 'CAMPUS' AND vs.campus_id = cam.id) OR
                       (vs.scope_type = 'CITY' AND vs.city_id = cam.city_id) OR
                       (vs.scope_type = 'PROVINCE' AND vs.province_name = ct.province_name)
                     )
                 )
               )
             LIMIT 1"
        );
        $stmt->execute([(int)$user['id'], $memberId, $memberId]);
        return (bool)$stmt->fetchColumn();
    }
}
