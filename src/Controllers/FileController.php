<?php
/**
 * Authorized Private File Download Controller (SK & Verification Proof)
 */

declare(strict_types=1);

final class FileController
{
    public static function downloadSk(PDO $pdo, int $attachmentId, array $appConfig): void
    {
        $user = AuthMiddleware::requireAuth($pdo);
        $att = ChangeRequestModel::findAttachmentById($pdo, $attachmentId);
        if (!$att) {
            Response::abort(404, 'Dokumen bukti tidak ditemukan.');
        }

        $isOwner = ($user['member_id'] !== null && (int)$user['member_id'] === (int)$att['member_id']);
        $isGlobal = ScopeMiddleware::isGlobalAdmin($user['role_code']);
        $isScopedVerifier = in_array($user['role_code'], ['VERIFIER', 'CAMPUS_OPERATOR'], true)
            && ScopeMiddleware::canAccessCampus($pdo, $user, $att['campus_id'] !== null ? (int)$att['campus_id'] : null);

        if (!$isOwner && !$isGlobal && !$isScopedVerifier) {
            Response::abort(403, 'Anda tidak berwenang mengakses dokumen bukti ini.');
        }

        $skRoot = realpath($appConfig['uploads']['sk_dir']);
        $filePath = realpath($appConfig['paths']['root'] . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $att['storage_path']));

        if ($skRoot === false || $filePath === false || !str_starts_with($filePath, $skRoot) || !is_file($filePath)) {
            Response::abort(404, 'Berkas fisik tidak ditemukan di penyimpanan privat.');
        }

        header('Content-Type: ' . $att['mime_type']);
        header('Content-Length: ' . (string)filesize($filePath));
        header('X-Content-Type-Options: nosniff');
        header('Content-Disposition: inline; filename="' . str_replace('"', '', (string)$att['original_filename']) . '"');
        readfile($filePath);
        exit;
    }
}
