<?php

declare(strict_types=1);

namespace App\Modules\Hotel\Application;

use App\Core\Validation\ValidationException;

/**
 * Stores uploaded images under public/uploads with a random name after checking the real MIME type.
 * Replace with an S3 adapter when running several servers.
 */
final class ImageStorage
{
    private const MAX_BYTES = 3 * 1024 * 1024;
    private const TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    public function __construct(private readonly string $publicDirectory)
    {
    }

    /**
     * @param array<string, mixed>|null $file entry from $_FILES
     * @return string|null path relative to public/, or null when no file was uploaded
     */
    public function store(?array $file, string $folder, string $field = 'image'): ?string
    {
        if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if (($file['error'] ?? null) !== UPLOAD_ERR_OK || !is_uploaded_file((string) $file['tmp_name'])) {
            throw ValidationException::withMessage($field, 'The image could not be uploaded.');
        }
        if ((int) $file['size'] > self::MAX_BYTES) {
            throw ValidationException::withMessage($field, 'The image may not be larger than 3 MB.');
        }

        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file((string) $file['tmp_name']);
        $extension = self::TYPES[$mime] ?? null;
        if ($extension === null || @getimagesize((string) $file['tmp_name']) === false) {
            throw ValidationException::withMessage($field, 'Only JPG, PNG or WEBP images are allowed.');
        }

        $relative = 'uploads/' . trim($folder, '/') . '/' . bin2hex(random_bytes(16)) . '.' . $extension;
        $target = $this->publicDirectory . '/' . $relative;
        if (!is_dir(dirname($target))) {
            mkdir(dirname($target), 0775, true);
        }
        if (!move_uploaded_file((string) $file['tmp_name'], $target)) {
            throw ValidationException::withMessage($field, 'The image could not be saved.');
        }

        return $relative;
    }
}
