<?php
/**
 * Secure File Upload Helper (MIME inspection via finfo_file, size caps, random filenames)
 */

declare(strict_types=1);

final class FileUpload
{
    public static function uploadAvatar(array $file, array $appConfig): string
    {
        self::assertValidUploadArray($file);
        $cfg = $appConfig['uploads'];

        if ((int)$file['size'] > $cfg['avatar_max_bytes']) {
            throw new InvalidArgumentException('Ukuran foto profil melebihi batas maksimal 2 MB.');
        }

        $mime = self::detectMime((string)$file['tmp_name']);
        if (!isset($cfg['avatar_mimes'][$mime])) {
            throw new InvalidArgumentException('Format foto profil wajib JPG, PNG, atau WebP yang valid.');
        }

        $imgInfo = @getimagesize((string)$file['tmp_name']);
        if ($imgInfo === false) {
            throw new InvalidArgumentException('Berkas gambar foto profil tidak valid atau rusak.');
        }

        $ext = $cfg['avatar_mimes'][$mime];
        $filename = bin2hex(random_bytes(16)) . '.' . $ext;
        $targetDir = $cfg['avatar_dir'];
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        $dest = rtrim($targetDir, '/\\') . DIRECTORY_SEPARATOR . $filename;
        self::moveUploadedOrCopy((string)$file['tmp_name'], $dest);

        return 'uploads/avatars/' . $filename;
    }

    /**
     * Store verification proof (SK/Surat Tugas) OUTSIDE public webroot.
     */
    public static function uploadPrivateSk(array $file, array $appConfig): array
    {
        self::assertValidUploadArray($file);
        $cfg = $appConfig['uploads'];

        if ((int)$file['size'] > $cfg['sk_max_bytes']) {
            throw new InvalidArgumentException('Ukuran dokumen bukti SK melebihi batas maksimal 5 MB.');
        }

        $tmp = (string)$file['tmp_name'];
        $mime = self::detectMime($tmp);
        if (!isset($cfg['sk_mimes'][$mime])) {
            throw new InvalidArgumentException('Format dokumen bukti SK wajib PDF, JPG, atau PNG.');
        }

        if ($mime === 'application/pdf') {
            $fh = fopen($tmp, 'rb');
            $header = $fh ? fread($fh, 5) : '';
            if ($fh) {
                fclose($fh);
            }
            if ($header !== '%PDF-') {
                throw new InvalidArgumentException('Berkas PDF tidak valid.');
            }
        } elseif (@getimagesize($tmp) === false) {
            throw new InvalidArgumentException('Berkas gambar dokumen SK tidak valid.');
        }

        $ext = $cfg['sk_mimes'][$mime];
        $storedName = date('Ymd') . '_' . bin2hex(random_bytes(16)) . '.' . $ext;
        $targetDir = $cfg['sk_dir'];
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0750, true);
        }

        $dest = rtrim($targetDir, '/\\') . DIRECTORY_SEPARATOR . $storedName;
        self::moveUploadedOrCopy($tmp, $dest);

        $original = basename((string)($file['name'] ?? 'dokumen.' . $ext));
        $original = preg_replace('/[^\w.\- ()]/u', '_', $original) ?: ('dokumen.' . $ext);

        return [
            'original_filename' => substr($original, 0, 255),
            'stored_filename'   => $storedName,
            'storage_path'      => 'storage/private_uploads/sk/' . $storedName,
            'mime_type'         => $mime,
            'file_size'         => (int)filesize($dest),
            'checksum_sha256'   => hash_file('sha256', $dest) ?: '',
        ];
    }

    private static function assertValidUploadArray(array $file): void
    {
        if (!isset($file['error'], $file['tmp_name'], $file['size'])) {
            throw new InvalidArgumentException('Payload berkas tidak lengkap.');
        }
        if ((int)$file['error'] !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException('Upload berkas gagal (kode error: ' . (int)$file['error'] . ').');
        }
        if (!is_file((string)$file['tmp_name']) || (int)$file['size'] <= 0) {
            throw new InvalidArgumentException('Berkas upload kosong atau tidak ditemukan.');
        }
    }

    private static function detectMime(string $filePath): string
    {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo === false) {
            throw new RuntimeException('Ekstensi fileinfo tidak tersedia.');
        }
        $mime = (string)finfo_file($finfo, $filePath);
        finfo_close($finfo);
        return $mime;
    }

    private static function moveUploadedOrCopy(string $tmpPath, string $destPath): void
    {
        if (is_uploaded_file($tmpPath)) {
            if (!move_uploaded_file($tmpPath, $destPath)) {
                throw new RuntimeException('Gagal memindahkan berkas upload.');
            }
            return;
        }
        // Fallback for CLI automated test fixtures
        if (!copy($tmpPath, $destPath)) {
            throw new RuntimeException('Gagal menyalin berkas upload.');
        }
    }
}
