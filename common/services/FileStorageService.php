<?php

declare(strict_types=1);

namespace common\services;

use common\exceptions\ServiceException;
use Yii;
use yii\web\UploadedFile;

/**
 * Stores delivery proof files outside the web root and resolves them for
 * authorized download only.
 */
class FileStorageService
{
    public function storeProof(UploadedFile $file, int $deliveryId, string $proofType): string
    {
        if ($file->getHasError()) {
            throw new ServiceException('The upload failed. Please try again.');
        }

        $params = Yii::$app->params;
        $maxSize = (int) ($params['proofMaxSize'] ?? 5 * 1024 * 1024);
        if ((int) $file->size > $maxSize) {
            throw new ServiceException(sprintf('The file is too large. Maximum size is %s MB.', number_format($maxSize / 1024 / 1024, 1)));
        }

        $extension = strtolower($file->getExtension());
        $allowedExtensions = array_map('strtolower', $params['proofAllowedExtensions'] ?? []);
        if (!in_array($extension, $allowedExtensions, true)) {
            throw new ServiceException('This file extension is not allowed.');
        }

        $mime = $this->detectMime($file->tempName);
        $allowedMime = $params['proofAllowedMimeTypes'] ?? [];
        if (!in_array($mime, $allowedMime, true)) {
            throw new ServiceException('This file type is not allowed (detected: ' . $mime . ').');
        }

        $base = $this->basePath();
        $relativeDir = gmdate('Y/m');
        $absoluteDir = $base . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativeDir);
        if (!is_dir($absoluteDir) && !mkdir($absoluteDir, 0775, true) && !is_dir($absoluteDir)) {
            throw new ServiceException('Unable to create the proof storage directory.');
        }

        $safeType = preg_replace('/[^a-z0-9_]+/i', '-', $proofType) ?: 'proof';
        $filename = sprintf('%s-%d-%s.%s', $safeType, $deliveryId, bin2hex(random_bytes(16)), $extension);
        $relativePath = $relativeDir . '/' . $filename;
        $absolutePath = $absoluteDir . DIRECTORY_SEPARATOR . $filename;

        if (!$file->saveAs($absolutePath, false)) {
            throw new ServiceException('Unable to save the uploaded file.');
        }
        @chmod($absolutePath, 0640);

        (new AuditLogService())->log('delivery.proof.store', 'delivery', $deliveryId, null, [
            'file' => $relativePath,
            'mime' => $mime,
        ]);

        return $relativePath;
    }

    public function delete(string $relativePath): void
    {
        $absolute = $this->absolutePath($relativePath);
        if (is_file($absolute)) {
            @unlink($absolute);
        }
    }

    public function absolutePath(string $relativePath): string
    {
        $base = realpath($this->basePath());
        if ($base === false) {
            throw new ServiceException('Proof storage is not configured.');
        }

        $candidate = realpath($base . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relativePath));
        if ($candidate === false || !str_starts_with($candidate, $base . DIRECTORY_SEPARATOR)) {
            throw new ServiceException('Invalid proof file path.');
        }
        return $candidate;
    }

    public function basePath(): string
    {
        return Yii::getAlias('@storageProofs');
    }

    private function detectMime(string $path): string
    {
        if (!function_exists('finfo_open')) {
            throw new ServiceException('File type detection is not available on this server.');
        }
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo === false) {
            throw new ServiceException('File type detection is not available on this server.');
        }
        try {
            return (string) finfo_file($finfo, $path);
        } finally {
            finfo_close($finfo);
        }
    }
}
