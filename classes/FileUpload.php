<?php

declare(strict_types=1);

/**
 * Moves a validated uploaded file into /data/uploads/<subdir>/ under a
 * random, non-guessable name and returns enough info to store in the
 * database. /data/ is outside any documented app route and is denied
 * by data/.htaccess (Apache) — see also robots.txt, which only stops
 * crawlers, not direct requests, hence the .htaccess.
 *
 * Callers never trust the browser-supplied MIME type alone — extension
 * is checked against an allow-list AND, when the fileinfo extension is
 * available, the real content is sniffed with finfo.
 */
final class FileUpload
{
    private const ALLOWED_EXTENSIONS = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'webp'];

    private const ALLOWED_MIME_TYPES = [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'image/jpeg',
        'image/png',
        'image/webp',
    ];

    private const MAX_BYTES = 10 * 1024 * 1024; // 10MB per file

    /**
     * @param array $file One entry from $_FILES (already isolated — for
     *                     multi-file inputs, call once per file).
     * @return array{stored_path: string, original_name: string, size: int}|null
     *               null when the slot was empty (no file selected) — not an error.
     * @throws RuntimeException on a file that was selected but is invalid/unsafe.
     */
    public static function store(array $file, string $subdir): ?array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE || empty($file['name'])) {
            return null;
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $tooBig = in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true);
            throw new RuntimeException($tooBig
                ? 'That file is too large. Please choose one under 10MB.'
                : 'Upload failed (error code ' . $file['error'] . '). Please try again.');
        }

        if (!is_uploaded_file($file['tmp_name'])) {
            throw new RuntimeException('Invalid upload.');
        }

        if ($file['size'] > self::MAX_BYTES) {
            throw new RuntimeException('File is too large (10MB max).');
        }

        $originalName = mahe_clean((string) $file['name'], 255);
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        if (!in_array($ext, self::ALLOWED_EXTENSIONS, true)) {
            throw new RuntimeException('That file type' . ($ext !== '' ? ' (.' . $ext . ')' : '') . ' is not allowed. Please use JPG, PNG, WEBP, PDF or Word files.');
        }

        // Check the real file contents (its first bytes) match the extension.
        // This does not depend on PHP's fileinfo extension, which is missing
        // or misconfigured on some servers and made valid images fail.
        $head = (string) @file_get_contents($file['tmp_name'], false, null, 0, 1024);
        if (!self::looksLike($ext, $head)) {
            throw new RuntimeException('That file does not look like a valid ' . strtoupper($ext) . ' file. Please choose a different one.');
        }

        $dir = MAHE_DATA_DIR . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $subdir;
        if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
            throw new RuntimeException('Could not create upload directory.');
        }

        $storedName = bin2hex(random_bytes(16)) . '.' . $ext;
        $destination = $dir . DIRECTORY_SEPARATOR . $storedName;

        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            throw new RuntimeException('Could not save the uploaded file.');
        }

        return [
            'stored_path' => 'uploads/' . $subdir . '/' . $storedName, // relative to /data
            'original_name' => $originalName,
            'size' => (int) $file['size'],
        ];
    }

    /** True when the file's first bytes match what its extension claims. */
    public static function looksLike(string $ext, string $head): bool
    {
        switch ($ext) {
            case 'jpg':
            case 'jpeg':
                return strncmp($head, "\xFF\xD8\xFF", 3) === 0;
            case 'png':
                return strncmp($head, "\x89PNG\r\n\x1a\n", 8) === 0;
            case 'webp':
                return strncmp($head, 'RIFF', 4) === 0 && substr($head, 8, 4) === 'WEBP';
            case 'pdf':
                return strpos($head, '%PDF') !== false;
            case 'doc':
                return strncmp($head, "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1", 8) === 0;
            case 'docx':
                return strncmp($head, "PK\x03\x04", 4) === 0;
        }

        return false;
    }

    /**
     * Convenience for a multi-file input (name="attachment[]"). Skips
     * empty slots; stops and throws on the first invalid file so the
     * whole submission fails loudly rather than silently dropping one.
     *
     * @return array<int, array{stored_path: string, original_name: string, size: int}>
     */
    public static function storeMany(array $filesField, string $subdir, int $maxFiles = 5): array
    {
        $results = [];

        if (empty($filesField['name']) || !is_array($filesField['name'])) {
            return $results;
        }

        $count = count($filesField['name']);
        if ($count > $maxFiles) {
            throw new RuntimeException("Please attach at most {$maxFiles} files.");
        }

        for ($i = 0; $i < $count; $i++) {
            if (empty($filesField['name'][$i])) {
                continue;
            }

            $single = [
                'name' => $filesField['name'][$i],
                'type' => $filesField['type'][$i] ?? '',
                'tmp_name' => $filesField['tmp_name'][$i] ?? '',
                'error' => $filesField['error'][$i] ?? UPLOAD_ERR_NO_FILE,
                'size' => $filesField['size'][$i] ?? 0,
            ];

            $stored = self::store($single, $subdir);
            if ($stored !== null) {
                $results[] = $stored;
            }
        }

        return $results;
    }
}
