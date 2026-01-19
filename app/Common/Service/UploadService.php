<?php

declare(strict_types=1);

namespace App\Common\Service;

use App\Common\Exception\BusinessException;
use Hyperf\HttpMessage\Upload\UploadedFile;

class UploadService
{
    /**
     * Allowed image extensions
     */
    private const ALLOWED_IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    /**
     * Max file size: 5MB
     */
    private const MAX_FILE_SIZE = 5 * 1024 * 1024;

    /**
     * Upload base directory
     */
    private const UPLOAD_BASE_DIR = BASE_PATH . '/public/uploads';

    /**
     * Upload an image file
     *
     * @param UploadedFile $file
     * @param string $subDir Subdirectory under uploads/ (e.g., 'products', 'users')
     * @return string The relative URL path to access the uploaded file
     * @throws BusinessException
     */
    public function uploadImage(UploadedFile $file, string $subDir = 'images'): string
    {
        // Validate file
        $this->validateImageFile($file);

        // Generate unique filename
        $extension = strtolower($file->getExtension());
        $filename = date('Ymd') . '/' . uniqid() . '.' . $extension;

        // Full directory path
        $targetDir = self::UPLOAD_BASE_DIR . '/' . $subDir . '/' . date('Ymd');

        // Create directory if not exists
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        // Target file path
        $targetPath = $targetDir . '/' . basename($filename);

        // Move uploaded file
        $file->moveTo($targetPath);

        // Return relative URL path
        return '/uploads/' . $subDir . '/' . $filename;
    }

    /**
     * Validate uploaded image file
     *
     * @param UploadedFile $file
     * @throws BusinessException
     */
    private function validateImageFile(UploadedFile $file): void
    {
        // Check if file is valid
        if (!$file->isValid()) {
            throw new BusinessException('Invalid file upload');
        }

        // Check file size
        if ($file->getSize() > self::MAX_FILE_SIZE) {
            throw new BusinessException('File size exceeds 5MB limit');
        }

        // Check extension
        $extension = strtolower($file->getExtension());
        if (!in_array($extension, self::ALLOWED_IMAGE_EXTENSIONS)) {
            throw new BusinessException('Only image files (jpg, jpeg, png, gif, webp) are allowed');
        }

        // Check MIME type
        $mimeType = $file->getMimeType();
        if (!str_starts_with($mimeType, 'image/')) {
            throw new BusinessException('File must be an image');
        }
    }

    /**
     * Delete an uploaded file
     *
     * @param string $filePath Relative URL path (e.g., '/uploads/products/20260112/abc123.jpg')
     * @return bool
     */
    public function deleteFile(string $filePath): bool
    {
        // Convert relative URL to absolute file path
        $absolutePath = BASE_PATH . '/public' . $filePath;

        if (file_exists($absolutePath)) {
            return unlink($absolutePath);
        }

        return false;
    }
}
