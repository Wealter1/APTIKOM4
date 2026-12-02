<?php
/**
 * Verifier Queue, Side-by-Side Review & Transactional Approval Controller
 */

declare(strict_types=1);

final class VerifierController
{
    public static function queue(PDO $pdo): void
    {
        $user = RoleMiddleware::requireRoles($pdo, ['VERIFIER', 'APTIKOM_ADMIN', 'SUPER_ADMIN']);
        $status = strtoupper(trim((string)($_GET['status'] ?? 'PENDING')));
        if (!in_array($status, ['PENDING', 'APPROVED', 'REJECTED', 'ALL'], true)) {
            $status = 'PENDING';
        }
        $page = max(1, (int)($_GET['page'] ?? 1));
        $queue = ChangeRequestModel::listQueue($pdo, $user, $status, $page, 20);
        $scopes = ScopeMiddleware::getActiveScopes($pdo, (int)$user['id']);

        Response::render('verifier/queue', [
            'viewer' => $user,
            'queue'  => $queue,
            'status' => $status,
            'scopes' => $scopes,
        ]);
    }

    public static function reviewDetail(PDO $pdo, int $requestId): void
    {
        $user = RoleMiddleware::requireRoles($pdo, ['VERIFIER', 'APTIKOM_ADMIN', 'SUPER_ADMIN']);
        $req = ChangeRequestModel::findById($pdo, $requestId);
        if (!$req) {
            Response::abort(404, 'Pengajuan perubahan tidak ditemukan.');
        }

        $campusId = $req['campus_id'] !== null ? (int)$req['campus_id'] : null;
        if ($user['role_code'] === 'VERIFIER' && !ScopeMiddleware::canAccessCampus($pdo, $user, $campusId)) {
            Response::abort(403, 'Pengajuan berada di luar cakupan wilayah/kampus tugas Anda.');
        }

        $catalogs = MasterDataModel::getCatalogs($pdo, false);
        $oldData = $req['old_payload'] ? (json_decode((string)$req['old_payload'], true) ?: []) : [];
        $newData = json_decode((string)$req['change_payload'], true) ?: [];

        Response::render('verifier/review_detail', [
            'viewer'   => $user,
            'req'      => $req,
            'oldData'  => self::enrichLabels($oldData, $catalogs),
            'newData'  => self::enrichLabels($newData, $catalogs),
        ]);
    }

    public static function approve(PDO $pdo, int $requestId): void
    {
        $user = RoleMiddleware::requireRoles($pdo, ['VERIFIER', 'APTIKOM_ADMIN', 'SUPER_ADMIN']);
        $note = trim((string)($_POST['review_note'] ?? ''));

        try {
            VerificationService::approveRequest($pdo, $requestId, $user, $note);
            Flash::set('success', "Pengajuan #{$requestId} disetujui, data resmi diperbarui, dan audit log tercatat.");
            Response::redirect('/verifier/queue');
        } catch (Throwable $e) {
            Flash::set('error', $e->getMessage());
            Response::redirect('/verifier/review/' . $requestId);
        }
    }

    public static function reject(PDO $pdo, int $requestId): void
    {
        $user = RoleMiddleware::requireRoles($pdo, ['VERIFIER', 'APTIKOM_ADMIN', 'SUPER_ADMIN']);
        $note = trim((string)($_POST['review_note'] ?? ''));

        try {
            VerificationService::rejectRequest($pdo, $requestId, $user, $note);
            Flash::set('success', "Pengajuan #{$requestId} ditolak dengan catatan untuk anggota.");
            Response::redirect('/verifier/queue');
        } catch (Throwable $e) {
            Flash::set('error', $e->getMessage());
            Response::redirect('/verifier/review/' . $requestId);
        }
    }

    private static function enrichLabels(array $data, array $catalogs): array
    {
        if (!$data) {
            return [];
        }
        $map = static function (array $rows, string $labelCol = 'name'): array {
            $out = [];
            foreach ($rows as $r) {
                $out[(int)$r['id']] = $r[$labelCol];
            }
            return $out;
        };

        $campuses   = $map($catalogs['campuses']);
        $programs   = $map($catalogs['study_programs']);
        $acadPos    = $map($catalogs['academic_positions']);
        $structPos  = $map($catalogs['structural_positions']);

        if (isset($data['campus_id']) && isset($campuses[(int)$data['campus_id']])) {
            $data['campus_label'] = $campuses[(int)$data['campus_id']];
        }
        if (isset($data['study_program_id']) && isset($programs[(int)$data['study_program_id']])) {
            $data['study_program_label'] = $programs[(int)$data['study_program_id']];
        }
        if (isset($data['academic_position_id']) && isset($acadPos[(int)$data['academic_position_id']])) {
            $data['academic_position_label'] = $acadPos[(int)$data['academic_position_id']];
        }
        if (isset($data['structural_position_id']) && isset($structPos[(int)$data['structural_position_id']])) {
            $data['structural_position_label'] = $structPos[(int)$data['structural_position_id']];
        }

        return $data;
    }
}
