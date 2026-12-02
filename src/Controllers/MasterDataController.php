<?php
/**
 * Master Data Administration Controller (Soft-Toggle Only, No Hard Delete)
 */

declare(strict_types=1);

final class MasterDataController
{
    public static function index(PDO $pdo): void
    {
        $user = RoleMiddleware::requireRoles($pdo, ['SUPER_ADMIN', 'APTIKOM_ADMIN']);
        $catalogs = MasterDataModel::getCatalogs($pdo, false);

        Response::render('admin/master_data', [
            'viewer'   => $user,
            'catalogs' => $catalogs,
        ]);
    }

    public static function create(PDO $pdo): void
    {
        $user = RoleMiddleware::requireRoles($pdo, ['SUPER_ADMIN', 'APTIKOM_ADMIN']);
        $entity = trim((string)($_POST['entity'] ?? ''));

        try {
            switch ($entity) {
                case 'cities':
                    MasterDataModel::createCity($pdo, $_POST, (int)$user['id']);
                    break;
                case 'campuses':
                    MasterDataModel::createCampus($pdo, $_POST, (int)$user['id']);
                    break;
                case 'study_programs':
                    MasterDataModel::createStudyProgram($pdo, $_POST, (int)$user['id']);
                    break;
                case 'academic_positions':
                case 'structural_positions':
                    MasterDataModel::createPosition($pdo, $entity, $_POST, (int)$user['id']);
                    break;
                case 'expertise_areas':
                    MasterDataModel::createTaxonomy($pdo, 'EXPERTISE', $_POST, (int)$user['id']);
                    break;
                case 'research_topics':
                    MasterDataModel::createTaxonomy($pdo, 'RESEARCH', $_POST, (int)$user['id']);
                    break;
                case 'pkm_topics':
                    MasterDataModel::createTaxonomy($pdo, 'PKM', $_POST, (int)$user['id']);
                    break;
                default:
                    throw new InvalidArgumentException('Jenis data master tidak dikenal.');
            }
            Flash::set('success', 'Data master baru berhasil ditambahkan.');
        } catch (Throwable $e) {
            Flash::set('error', $e->getMessage());
        }

        Response::redirect('/admin/master-data');
    }

    public static function toggleActive(PDO $pdo): void
    {
        $user = RoleMiddleware::requireRoles($pdo, ['SUPER_ADMIN', 'APTIKOM_ADMIN']);
        try {
            $table = trim((string)($_POST['table'] ?? ''));
            $id = (int)($_POST['id'] ?? 0);
            $isActive = !empty($_POST['is_active']);
            MasterDataModel::toggleActive($pdo, $table, $id, $isActive, (int)$user['id']);
            Flash::set('success', 'Status aktif data master diperbarui.');
        } catch (Throwable $e) {
            Flash::set('error', $e->getMessage());
        }
        Response::redirect('/admin/master-data');
    }
}
