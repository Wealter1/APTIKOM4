<?php
/**
 * Member Self-Service Controller (Strictly bound to $_SESSION['member_id'])
 */

declare(strict_types=1);

final class MemberController
{
    private static function requireMemberSession(PDO $pdo): array
    {
        $user = AuthMiddleware::requireAuth($pdo);
        if ($user['member_id'] === null) {
            Flash::set('info', 'Akun administrator ini tidak terikat ke profil anggota.');
            Response::redirect('/');
        }
        return $user;
    }

    public static function dashboard(PDO $pdo): void
    {
        $user = self::requireMemberSession($pdo);
        $memberId = (int)$user['member_id'];

        $member = MemberModel::findById($pdo, $memberId);
        $affiliations = AffiliationModel::listByMember($pdo, $memberId);
        $expertise = CompetencyModel::listMemberExpertise($pdo, $memberId);
        $research = CompetencyModel::listMemberInterests($pdo, $memberId, 'RESEARCH');
        $pkm = CompetencyModel::listMemberInterests($pdo, $memberId, 'PKM');
        $requests = ChangeRequestModel::listByMember($pdo, $memberId);

        Response::render('member/dashboard', [
            'viewer'       => $user,
            'member'       => $member,
            'affiliations' => $affiliations,
            'expertise'    => $expertise,
            'research'     => $research,
            'pkm'          => $pkm,
            'requests'     => $requests,
        ]);
    }

    public static function editProfile(PDO $pdo): void
    {
        $user = self::requireMemberSession($pdo);
        $memberId = (int)$user['member_id'];
        $member = MemberModel::findById($pdo, $memberId);
        $catalogs = MasterDataModel::getCatalogs($pdo, true);
        $expertise = CompetencyModel::listMemberExpertise($pdo, $memberId);
        $research = CompetencyModel::listMemberInterests($pdo, $memberId, 'RESEARCH');
        $pkm = CompetencyModel::listMemberInterests($pdo, $memberId, 'PKM');

        Response::render('member/profile_edit', [
            'viewer'    => $user,
            'member'    => $member,
            'catalogs'  => $catalogs,
            'expertise' => $expertise,
            'research'  => $research,
            'pkm'       => $pkm,
        ]);
    }

    public static function updateProfile(PDO $pdo, array $appConfig): void
    {
        $user = self::requireMemberSession($pdo);
        $memberId = (int)$user['member_id'];

        try {
            $newPhotoPath = null;
            if (!empty($_FILES['photo']) && (int)($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $newPhotoPath = FileUpload::uploadAvatar($_FILES['photo'], $appConfig);
            }

            MemberModel::updateNonSensitiveProfile($pdo, $memberId, (int)$user['id'], $_POST, $newPhotoPath);
            Flash::set('success', 'Profil dan pengaturan privasi berhasil diperbarui.');
        } catch (Throwable $e) {
            Flash::set('error', $e->getMessage());
        }

        Response::redirect('/member/profile');
    }

    public static function submitSensitiveProfileRequest(PDO $pdo, array $appConfig): void
    {
        $user = self::requireMemberSession($pdo);
        $memberId = (int)$user['member_id'];

        try {
            $payload = [];
            foreach (['full_name', 'front_title', 'back_title', 'nidn_nuptk'] as $field) {
                if (isset($_POST[$field]) && trim((string)$_POST[$field]) !== '') {
                    $payload[$field] = trim((string)$_POST[$field]);
                }
            }
            if (!$payload) {
                throw new InvalidArgumentException('Minimal satu perubahan identitas sensitif harus diisi.');
            }

            $attachment = null;
            if (!empty($_FILES['evidence']) && (int)($_FILES['evidence']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $attachment = FileUpload::uploadPrivateSk($_FILES['evidence'], $appConfig);
            }

            $reqId = VerificationService::submitChangeRequest(
                $pdo,
                $memberId,
                (int)$user['id'],
                'PROFILE_SENSITIVE_UPDATE',
                $payload,
                $attachment
            );
            Flash::set('success', "Pengajuan perubahan identitas (#{$reqId}) dikirim ke antrean Verifikator.");
        } catch (Throwable $e) {
            Flash::set('error', $e->getMessage());
        }

        Response::redirect('/member/requests');
    }

    public static function updateLoginEmail(PDO $pdo): void
    {
        $user = AuthMiddleware::requireAuth($pdo);
        try {
            UserAccountModel::updateLoginEmailWithReauth(
                $pdo,
                (int)$user['id'],
                $user['member_id'] !== null ? (int)$user['member_id'] : null,
                (string)($_POST['current_password'] ?? ''),
                (string)($_POST['new_email'] ?? '')
            );
            Flash::set('success', 'Email login berhasil diperbarui.');
        } catch (Throwable $e) {
            Flash::set('error', $e->getMessage());
        }
        Response::redirect('/member/profile');
    }

    public static function addExpertise(PDO $pdo): void
    {
        $user = self::requireMemberSession($pdo);
        try {
            $expId = (int)($_POST['expertise_id'] ?? 0);
            CompetencyModel::addExpertise($pdo, (int)$user['member_id'], $expId, (int)$user['id'], 'SELF_DECLARED');
            Flash::set('success', 'Bidang keahlian ditambahkan sebagai deklarasi mandiri.');
        } catch (PDOException $e) {
            Flash::set('error', 'Bidang keahlian tersebut sudah terdaftar pada profil Anda.');
        } catch (Throwable $e) {
            Flash::set('error', $e->getMessage());
        }
        Response::redirect('/member/profile');
    }

    public static function removeExpertise(PDO $pdo): void
    {
        $user = self::requireMemberSession($pdo);
        try {
            $id = (int)($_POST['member_expertise_id'] ?? 0);
            CompetencyModel::removeExpertise($pdo, (int)$user['member_id'], $id, (int)$user['id']);
            Flash::set('success', 'Bidang keahlian dihapus dari profil.');
        } catch (Throwable $e) {
            Flash::set('error', $e->getMessage());
        }
        Response::redirect('/member/profile');
    }

    public static function addInterest(PDO $pdo): void
    {
        $user = self::requireMemberSession($pdo);
        try {
            $intId = (int)($_POST['research_interest_id'] ?? 0);
            CompetencyModel::addInterest($pdo, (int)$user['member_id'], $intId, (int)$user['id'], 'SELF_DECLARED');
            Flash::set('success', 'Topik minat ditambahkan sebagai deklarasi mandiri.');
        } catch (PDOException $e) {
            Flash::set('error', 'Topik minat tersebut sudah terdaftar pada profil Anda.');
        } catch (Throwable $e) {
            Flash::set('error', $e->getMessage());
        }
        Response::redirect('/member/profile');
    }

    public static function removeInterest(PDO $pdo): void
    {
        $user = self::requireMemberSession($pdo);
        try {
            $id = (int)($_POST['member_interest_id'] ?? 0);
            CompetencyModel::removeInterest($pdo, (int)$user['member_id'], $id, (int)$user['id']);
            Flash::set('success', 'Topik minat dihapus dari profil.');
        } catch (Throwable $e) {
            Flash::set('error', $e->getMessage());
        }
        Response::redirect('/member/profile');
    }

    public static function requests(PDO $pdo): void
    {
        $user = self::requireMemberSession($pdo);
        $requests = ChangeRequestModel::listByMember($pdo, (int)$user['member_id']);
        $catalogs = MasterDataModel::getCatalogs($pdo, false);

        Response::render('member/requests', [
            'viewer'   => $user,
            'requests' => $requests,
            'catalogs' => $catalogs,
        ]);
    }
}
