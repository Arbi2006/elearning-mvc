<?php
class UploadException extends RuntimeException {}

class Upload
{
    /** Ekstensi yang diizinkan per jenis unggahan. */
    private const KINDS = [
        'materials'   => ['pdf', 'docx', 'pptx', 'xlsx', 'zip', 'png', 'jpg', 'jpeg'],
        'submissions' => ['pdf', 'docx', 'zip', 'png', 'jpg', 'jpeg'],
    ];

    /** Pasangan ekstensi => MIME yang diterima (MIME dibaca dari ISI berkas). */
    private const RULES = [
        'pdf'  => ['application/pdf'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
        'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip'],
        'zip'  => ['application/zip', 'application/x-zip-compressed'],
        'png'  => ['image/png'],
        'jpg'  => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
    ];

    /** @return array{stored_name: string, original_name: string, mime: string, size: int} */
    public static function save(string $field, string $kind, int $maxBytes): array
    {
        if (!isset(self::KINDS[$kind])) throw new UploadException('Jenis unggahan tidak dikenal.');

        $f = $_FILES[$field] ?? null;
        if (!is_array($f) || !is_string($f['tmp_name'] ?? null)) {
            throw new UploadException('Berkas tidak ditemukan pada permintaan.');
        }

        switch ($f['error']) {
            case UPLOAD_ERR_OK: break;
            case UPLOAD_ERR_NO_FILE: throw new UploadException('Pilih berkas terlebih dahulu.');
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE: throw new UploadException('Ukuran berkas melebihi batas.');
            default: throw new UploadException('Unggahan gagal (kode ' . (int) $f['error'] . ').');
        }

        if (!is_uploaded_file($f['tmp_name'])) throw new UploadException('Berkas tidak valid.');

        $size = (int) filesize($f['tmp_name']);
        if ($size <= 0) throw new UploadException('Berkas kosong.');
        if ($size > $maxBytes) {
            throw new UploadException('Ukuran berkas melebihi batas ' . round($maxBytes / 1048576) . ' MB.');
        }

        $original = self::cleanName((string) $f['name']);
        $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
        if (!in_array($ext, self::KINDS[$kind], true)) {
            throw new UploadException('Jenis berkas tidak diizinkan. Diizinkan: ' . implode(', ', self::KINDS[$kind]) . '.');
        }

        // MIME dibaca dari ISI berkas, bukan dari $_FILES['type'] yang bisa dipalsukan browser.
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        if (!in_array($mime, self::RULES[$ext], true)) {
            throw new UploadException('Isi berkas tidak sesuai dengan ekstensinya.'
                . (APP_DEBUG ? " (terdeteksi: $mime)" : ''));
        }

        // Berkas Office pada dasarnya zip; pastikan benar-benar dokumen Office.
        if (in_array($ext, ['docx', 'pptx', 'xlsx'], true) && class_exists('ZipArchive')) {
            $zip = new ZipArchive();
            $ok = $zip->open($f['tmp_name']) === true && $zip->locateName('[Content_Types].xml') !== false;
            if ($zip->status === ZipArchive::ER_OK || $ok) $zip->close();
            if (!$ok) throw new UploadException('Berkas dokumen rusak atau bukan dokumen Office yang valid.');
        }

        if (in_array($ext, ['png', 'jpg', 'jpeg'], true) && @getimagesize($f['tmp_name']) === false) {
            throw new UploadException('Berkas gambar tidak valid.');
        }

        $stored = bin2hex(random_bytes(16)) . '.' . $ext;
        $dir = STORAGE_PATH . '/uploads/' . $kind;
        if (!is_dir($dir) && !mkdir($dir, 0775, true)) throw new UploadException('Folder penyimpanan tidak dapat dibuat.');
        if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $stored)) {
            throw new UploadException('Gagal menyimpan berkas di server.');
        }

        return ['stored_name' => $stored, 'original_name' => $original, 'mime' => $mime, 'size' => $size];
    }

    /** Path fisik berkas bila namanya valid dan berkasnya ada; selain itu null. */
    public static function path(string $kind, string $stored): ?string
    {
        if (!isset(self::KINDS[$kind]) || !preg_match('/^[a-f0-9]{32}\.[a-z]{3,4}$/', $stored)) return null;
        $p = STORAGE_PATH . '/uploads/' . $kind . '/' . $stored;
        return is_file($p) ? $p : null;
    }

    public static function delete(string $kind, string $stored): void
    {
        $p = self::path($kind, $stored);
        if ($p) @unlink($p);
    }

    /** Nama asli hanya untuk tampilan/unduhan: buang path dan karakter kontrol. */
    private static function cleanName(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $name = trim((string) preg_replace('/[\x00-\x1F\x7F]/u', '', $name));
        if ($name === '' || mb_strlen($name) > 200) throw new UploadException('Nama berkas tidak valid atau terlalu panjang.');
        return $name;
    }
}