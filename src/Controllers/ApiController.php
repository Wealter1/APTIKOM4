<?php
/**
 * Lightweight JSON API Controller (Dependent Dropdowns & Directory API)
 */

declare(strict_types=1);

final class ApiController
{
    public static function studyPrograms(PDO $pdo): void
    {
        $campusId = (int)($_GET['campus_id'] ?? 0);
        if ($campusId <= 0) {
            Response::json(['items' => []]);
        }
        $items = MasterDataModel::getStudyProgramsByCampus($pdo, $campusId, true);
        Response::json(['items' => $items]);
    }

    public static function directory(PDO $pdo): void
    {
        $viewer = AuthMiddleware::currentUser($pdo);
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
        Response::json($result);
    }
}
