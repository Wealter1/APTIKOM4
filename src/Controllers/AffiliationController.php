<?php
/**
 * Member Affiliations Controller (Create Request, Position Update Request, Primary Switch)
 */

declare(strict_types=1);

final class AffiliationController
{
    public static function index(PDO $pdo): void
    {
        $user = AuthMiddleware::requireAuth($pdo);
        if ($user['member_id'] === null) {
            Response::redirect('/');
        }
        $memberId = (int)$user['member_id'];
        $affiliations = AffiliationModel::listByMember($pdo, $memberId);
        $catalogs = MasterDataModel::getCatalogs($pdo, true);

        Response::render('member/affiliations', [
            'viewer'       => $user,
            'affiliations' => $affiliations,
            'catalogs'     => $catalogs,
        ]);
    }

    public static function submitCreate(PDO $pdo, array $appConfig): void
    {
        $user = AuthMiddleware::requireAuth($pdo);
        if ($user['member_id'] === null) {
            Response::abort(403, 'Akun tidak memiliki profil anggota.');
        }

        try {
            if (empty($_FILES['evidence']) || (int)($_FILES['evidence']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                throw new InvalidArgumentException('Dokumen bukti pendukung (SK/Surat Tugas) wajib diunggah.');
            }
            $attachment = FileUpload::uploadPrivateSk($_FILES['evidence'], $appConfig);

            $payload = [
                'campus_id'              => (int)($_POST['campus_id'] ?? 0),
                'study_program_id'       => (int)($_POST['study_program_id'] ?? 0),
                'academic_position_id'   => (int)($_POST['academic_position_id'] ?? 0),
                'structural_position_id' => !empty($_POST['structural_position_id']) ? (int)$_POST['structural_position_id'] : null,
                'valid_from'             => (string)($_POST['valid_from'] ?? ''),
                'valid_until'            => trim((string)($_POST['valid_until'] ?? '')) ?: null,
                'make_primary'           => !empty($_POST['make_primary']) ? 1 : 0,
                'notes'                  => trim((string)($_POST['notes'] ?? '')),
            ];

            $reqId = VerificationService::submitChangeRequest(
                $pdo,
                (int)$user['member_id'],
                (int)$user['id'],
                'AFFILIATION_CREATE',
                $payload,
                $attachment
            );

            Flash::set('success', "Pengajuan afiliasi baru (#{$reqId}) dikirim untuk verifikasi.");
            Response::redirect('/member/requests');
        } catch (Throwable $e) {
            Flash::set('error', $e->getMessage());
            Response::redirect('/member/affiliations');
        }
    }

    public static function submitPositionUpdate(PDO $pdo, array $appConfig): void
    {
        $user = AuthMiddleware::requireAuth($pdo);
        if ($user['member_id'] === null) {
            Response::abort(403, 'Akun tidak memiliki profil anggota.');
        }

        try {
            $attachment = null;
            if (!empty($_FILES['evidence']) && (int)($_FILES['evidence']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $attachment = FileUpload::uploadPrivateSk($_FILES['evidence'], $appConfig);
            }

            $payload = [
                'affiliation_id'         => (int)($_POST['affiliation_id'] ?? 0),
                'academic_position_id'   => (int)($_POST['academic_position_id'] ?? 0),
                'structural_position_id' => !empty($_POST['structural_position_id']) ? (int)$_POST['structural_position_id'] : null,
                'valid_from'             => (string)($_POST['valid_from'] ?? ''),
                'valid_until'            => trim((string)($_POST['valid_until'] ?? '')) ?: null,
                'notes'                  => trim((string)($_POST['notes'] ?? '')),
            ];

            $reqId = VerificationService::submitChangeRequest(
                $pdo,
                (int)$user['member_id'],
                (int)$user['id'],
                'ACADEMIC_POSITION_UPDATE',
                $payload,
                $attachment
            );

            Flash::set('success', "Pengajuan pembaruan jabatan (#{$reqId}) berhasil dikirim untuk verifikasi.");
            Response::redirect('/member/requests');
        } catch (Throwable $e) {
            Flash::set('error', $e->getMessage());
            Response::redirect('/member/affiliations');
        }
    }

    public static function setPrimary(PDO $pdo): void
    {
        $user = AuthMiddleware::requireAuth($pdo);
        if ($user['member_id'] === null) {
            Response::abort(403, 'Akun tidak memiliki profil anggota.');
        }

        try {
            $affiliationId = (int)($_POST['affiliation_id'] ?? 0);
            AffiliationModel::setPrimaryAffiliationTransactional(
                $pdo,
                (int)$user['member_id'],
                $affiliationId,
                (int)$user['id']
            );
            Flash::set('success', 'Afiliasi utama berhasil diperbarui.');
        } catch (Throwable $e) {
            Flash::set('error', $e->getMessage());
        }

        Response::redirect('/member/affiliations');
    }
}
