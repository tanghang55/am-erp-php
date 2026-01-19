<?php

declare(strict_types=1);

namespace App\Common\Controller;

use App\Common\Response\ApiResponse;
use App\Common\Service\UploadService;
use Hyperf\HttpServer\Annotation\Controller;
use Hyperf\HttpServer\Annotation\PostMapping;
use Hyperf\HttpServer\Contract\RequestInterface;
use Psr\Http\Message\ResponseInterface;

#[Controller(prefix: '/api/upload')]
class UploadController
{
    public function __construct(
        private UploadService $uploadService
    ) {
    }

    /**
     * Upload an image file
     *
     * @param RequestInterface $request
     * @return ResponseInterface
     */
    #[PostMapping('image')]
    public function uploadImage(RequestInterface $request): ResponseInterface
    {
        // Get uploaded file
        $file = $request->file('file');

        if (!$file) {
            return ApiResponse::error('No file uploaded', 400);
        }

        // Get optional subdirectory parameter (default: 'products')
        $subDir = $request->input('subDir', 'products');

        try {
            // Upload file
            $url = $this->uploadService->uploadImage($file, $subDir);

            return ApiResponse::success([
                'url' => $url,
                'filename' => basename($url),
            ], 'Image uploaded successfully');
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 500);
        }
    }
}
