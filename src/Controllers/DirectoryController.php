<?php
/**
 * Public Directory & Member Profile Controller
 */

declare(strict_types=1);

final class DirectoryController
{
    public static function index(PDO $pdo): void
    {
        $viewer = AuthMiddleware::currentUser($pdo);
        $catalogs = MasterDataModel::getCatalogs($pdo, true);

        $filters = [
            'q'                      => trim((string)($_GET['q'] ?? '')),
            'city_id'                => (int)($_GET['city_id'] ?? 0) ?: null,
            'campus_id'              => (int)($_GET['campus_id'] ?? 0) ?: null,
            'study_program_id'       => (int)($_GET['study_program_id'] ?? 0) ?: null,
            'academic_position_id'   => (int)($_GET['academic_position_id'] ?? 0) ?: null,
            'structural_position_id' => (int)($_GET['structural_position_id'] ?? 0) ?: null,
            'expertise_id'           => (int)($_GET['expertise_id'] ?? 0) ?: null,
            'research_interest_id'   => (int)($_GET['research_interest_id'] ?? 0) ?: null,
            'pkm_interest_id'        => (int)($_GET['pkm_interest_id'] ?? 0) ?: null,
            'include_children'       => !empty($_GET['include_children']),
        ];

        $page = max(1, (int)($_GET['page'] ?? 1));
        $result = DirectorySearchModel::search($pdo, $filters, $viewer, $page, 12);

        $filteredPrograms = !empty($filters['campus_id'])
            ? MasterDataModel::getStudyProgramsByCampus($pdo, (int)$filters['campus_id'], true)
            : $catalogs['study_programs'];

        Response::render('public/directory', [
            'viewer'           => $viewer,
            'catalogs'         => $catalogs,
            'filteredPrograms' => $filteredPrograms,
            'filters'          => $filters,
            'result'           => $result,
        ]);
    }

    public static function show(PDO $pdo, int $memberId): void
    {
        $viewer = AuthMiddleware::currentUser($pdo);
        $member = MemberModel::findVisibleProfile($pdo, $memberId, $viewer);
        if ($member === null) {
            Response::abort(404, 'Profil anggota tidak ditemukan atau dibatasi oleh pengaturan privasi.');
        }

        $isOwner = ($viewer !== null && $viewer['member_id'] !== null && (int)$viewer['member_id'] === $memberId);
        $isPrivileged = ($viewer !== null && ScopeMiddleware::canAccessMember($pdo, $viewer, $memberId));

        $affiliations = AffiliationModel::listByMember($pdo, $memberId, !($isOwner || $isPrivileged));
        $expertise = CompetencyModel::listMemberExpertise($pdo, $memberId);
        $researchInterests = CompetencyModel::listMemberInterests($pdo, $memberId, 'RESEARCH');
        $pkmInterests = CompetencyModel::listMemberInterests($pdo, $memberId, 'PKM');

        Response::render('public/member_detail', [
            'viewer'            => $viewer,
            'member'            => $member,
            'affiliations'      => $affiliations,
            'expertise'         => $expertise,
            'researchInterests' => $researchInterests,
            'pkmInterests'      => $pkmInterests,
            'isOwner'           => $isOwner,
        ]);
    }
}
