<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Uploader — unggah file gambar secara aman.
 * Memvalidasi ukuran, MIME asli lewat finfo, dan mengganti nama file secara acak.
 */
class Uploader
{
    private const MIME_TO_EXT = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];

    /**
     * Unggah gambar dari $_FILES[$field].
     *
     * @return array{ok: bool, path: ?string, error: ?string}
     */
    public static function uploadImage(array $file, string $subdir = 'reports'): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return ['ok' => true, 'path' => null, 'error' => null];
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'path' => null, 'error' => 'Gagal mengunggah file. Silakan coba lagi.'];
        }

        $cfg     = APP_CONFIG['upload'];
        $maxSize = (int)($cfg['max_size'] ?? 2097152);
        if ($file['size'] > $maxSize) {
            $mb = round($maxSize / 1048576, 1);
            return ['ok' => false, 'path' => null, 'error' => "Ukuran foto maksimal {$mb} MB."];
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime  = $finfo->file($file['tmp_name']);
        $allowed = $cfg['allowed_mime'] ?? array_keys(self::MIME_TO_EXT);

        if (!in_array($mime, $allowed, true) || !isset(self::MIME_TO_EXT[$mime])) {
            return ['ok' => false, 'path' => null, 'error' => 'Format foto harus JPG, PNG, WebP, atau GIF.'];
        }

        $ext      = self::MIME_TO_EXT[$mime];
        $filename = bin2hex(random_bytes(16)) . '.' . $ext;
        $baseDir  = rtrim($cfg['path'], '/\\') . DIRECTORY_SEPARATOR . $subdir;

        if (!is_dir($baseDir)) {
            mkdir($baseDir, 0755, true);
        }

        $dest = $baseDir . DIRECTORY_SEPARATOR . $filename;
        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            Logger::error("Gagal memindahkan file upload ke {$dest}");
            return ['ok' => false, 'path' => null, 'error' => 'Gagal menyimpan foto di server.'];
        }

        return ['ok' => true, 'path' => $subdir . '/' . $filename, 'error' => null];
    }
}
