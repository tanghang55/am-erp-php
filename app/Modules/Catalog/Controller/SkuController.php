<?php

declare(strict_types=1);

namespace App\Catalog\Controller;

use App\Catalog\Service\SkuService;
use App\Common\Response\ApiResponse;
use App\Common\Service\UploadService;
use Hyperf\HttpServer\Annotation\Controller;
use Hyperf\HttpServer\Annotation\DeleteMapping;
use Hyperf\HttpServer\Annotation\GetMapping;
use Hyperf\HttpServer\Annotation\PostMapping;
use Hyperf\HttpServer\Annotation\PutMapping;
use Hyperf\HttpServer\Contract\RequestInterface;
use Psr\Http\Message\ResponseInterface;

#[Controller(prefix: '/api/catalog/skus')]
class SkuController
{
    public function __construct(
        private SkuService $skuService,
        private UploadService $uploadService
    ) {
    }

    /**
     * 获取SKU列表
     * GET /api/catalog/skus?page=1&page_size=20&marketplace=US&keyword=test
     */
    #[GetMapping('')]
    public function list(RequestInterface $request): ResponseInterface
    {
        $page = (int) ($request->input('page', 1));
        $pageSize = (int) ($request->input('page_size', 20));
        $filters = [
            'marketplace' => $request->input('marketplace'),
            'status' => $request->input('status'),
            'supplier_id' => $request->input('supplier_id'),
            'keyword' => $request->input('keyword'),
        ];

        $result = $this->skuService->list($page, $pageSize, $filters);
        return ApiResponse::success($result);
    }

    /**
     * 获取SKU详情
     * GET /api/catalog/skus/{id}
     */
    #[GetMapping('{id:\d+}')]
    public function detail(int $id): ResponseInterface
    {
        $result = $this->skuService->getDetail($id);
        return ApiResponse::success($result);
    }

    /**
     * 创建SKU
     * POST /api/catalog/skus
     */
    #[PostMapping('')]
    public function create(RequestInterface $request): ResponseInterface
    {
        $data = $request->all();

        if (empty($data['seller_sku']) || empty($data['asin']) || empty($data['marketplace'])) {
            return ApiResponse::error('seller_sku, asin, and marketplace are required', 400);
        }

        $operatorId = $request->input('operator_id');
        $result = $this->skuService->create($data, $operatorId);
        return ApiResponse::success($result, 'SKU created successfully');
    }

    /**
     * 更新SKU
     * PUT /api/catalog/skus/{id}
     */
    #[PutMapping('{id:\d+}')]
    public function update(int $id, RequestInterface $request): ResponseInterface
    {
        $data = $request->all();
        $operatorId = $request->input('operator_id');
        $result = $this->skuService->update($id, $data, $operatorId);
        return ApiResponse::success($result, 'SKU updated successfully');
    }

    /**
     * 删除SKU
     * DELETE /api/catalog/skus/{id}
     */
    #[DeleteMapping('{id:\d+}')]
    public function delete(int $id, RequestInterface $request): ResponseInterface
    {
        $operatorId = $request->input('operator_id');
        $result = $this->skuService->delete($id, $operatorId);
        return ApiResponse::success($result);
    }

    /**
     * 上传SKU图片
     * POST /api/catalog/skus/{id}/images
     */
    #[PostMapping('{id:\d+}/images')]
    public function uploadImage(int $id, RequestInterface $request): ResponseInterface
    {
        $file = $request->file('file');
        if (!$file || !$file->isValid()) {
            return ApiResponse::error('Invalid file upload', 400);
        }

        try {
            // 上传图片到 uploads/products 目录
            $imageUrl = $this->uploadService->uploadImage($file, 'products');

            // 添加图片到SKU
            $operatorId = $request->input('operator_id');
            $result = $this->skuService->addImage($id, $imageUrl, $operatorId ? (int) $operatorId : null);
            return ApiResponse::success($result, 'Image uploaded successfully');
        } catch (\Exception $e) {
            return ApiResponse::error($e->getMessage(), 500);
        }
    }

    /**
     * 删除SKU图片
     * DELETE /api/catalog/skus/{id}/images
     * Body: { "image_url": "http://xxx.com/img.jpg" }
     */
    #[DeleteMapping('{id:\d+}/images')]
    public function deleteImage(int $id, RequestInterface $request): ResponseInterface
    {
        $imageUrl = $request->input('image_url');
        if (empty($imageUrl)) {
            return ApiResponse::error('image_url is required', 400);
        }

        try {
            $operatorId = $request->input('operator_id');
            $result = $this->skuService->removeImage($id, $imageUrl, $operatorId ? (int) $operatorId : null);
            return ApiResponse::success($result, 'Image deleted successfully');
        } catch (\Exception $e) {
            return ApiResponse::error($e->getMessage(), 500);
        }
    }

    /**
     * 设置主图
     * PUT /api/catalog/skus/{id}/images/primary
     * Body: { "image_url": "http://xxx.com/img.jpg" }
     */
    #[PutMapping('{id:\d+}/images/primary')]
    public function setPrimaryImage(int $id, RequestInterface $request): ResponseInterface
    {
        $imageUrl = $request->input('image_url');
        if (empty($imageUrl)) {
            return ApiResponse::error('image_url is required', 400);
        }

        try {
            $operatorId = $request->input('operator_id');
            $result = $this->skuService->setPrimaryImage($id, $imageUrl, $operatorId ? (int) $operatorId : null);
            return ApiResponse::success($result, 'Primary image set successfully');
        } catch (\Exception $e) {
            return ApiResponse::error($e->getMessage(), 500);
        }
    }
}
