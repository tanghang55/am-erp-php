<?php

declare(strict_types=1);

namespace App\Modules\Packaging\Controller;

use App\Controller\AbstractController;
use App\Modules\Packaging\Service\PackagingItemService;
use Hyperf\HttpServer\Annotation\Controller;
use Hyperf\HttpServer\Annotation\GetMapping;
use Hyperf\HttpServer\Annotation\PostMapping;
use Hyperf\HttpServer\Annotation\PutMapping;
use Hyperf\HttpServer\Annotation\DeleteMapping;
use Psr\Http\Message\ResponseInterface;

#[Controller(prefix: '/api/packaging/items')]
class PackagingItemController extends AbstractController
{
    public function __construct(
        private PackagingItemService $packagingItemService
    ) {}

    /**
     * 获取包装材料列表
     */
    #[GetMapping('')]
    public function index(): ResponseInterface
    {
        $params = $this->request->all();
        $result = $this->packagingItemService->getList($params);

        return $this->response->json([
            'code' => 200,
            'message' => 'Success',
            'data' => $result,
        ]);
    }

    /**
     * 获取包装材料详情
     */
    #[GetMapping('{id:\d+}')]
    public function show(int $id): ResponseInterface
    {
        $item = $this->packagingItemService->getById($id);

        if (!$item) {
            return $this->response->json([
                'code' => 404,
                'message' => 'Packaging item not found',
                'data' => null,
            ]);
        }

        return $this->response->json([
            'code' => 200,
            'message' => 'Success',
            'data' => $item,
        ]);
    }

    /**
     * 创建包装材料
     */
    #[PostMapping('')]
    public function store(): ResponseInterface
    {
        $data = $this->request->all();

        // 验证必填字段
        $required = ['item_code', 'item_name', 'category'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                return $this->response->json([
                    'code' => 400,
                    'message' => "Missing required field: {$field}",
                    'data' => null,
                ]);
            }
        }

        try {
            $item = $this->packagingItemService->create($data);

            return $this->response->json([
                'code' => 200,
                'message' => 'Packaging item created successfully',
                'data' => $item,
            ]);
        } catch (\Exception $e) {
            return $this->response->json([
                'code' => 500,
                'message' => 'Failed to create packaging item: ' . $e->getMessage(),
                'data' => null,
            ]);
        }
    }

    /**
     * 更新包装材料
     */
    #[PutMapping('{id:\d+}')]
    public function update(int $id): ResponseInterface
    {
        $data = $this->request->all();

        try {
            $result = $this->packagingItemService->update($id, $data);

            if (!$result) {
                return $this->response->json([
                    'code' => 404,
                    'message' => 'Packaging item not found',
                    'data' => null,
                ]);
            }

            return $this->response->json([
                'code' => 200,
                'message' => 'Packaging item updated successfully',
                'data' => null,
            ]);
        } catch (\Exception $e) {
            return $this->response->json([
                'code' => 500,
                'message' => 'Failed to update packaging item: ' . $e->getMessage(),
                'data' => null,
            ]);
        }
    }

    /**
     * 删除包装材料
     */
    #[DeleteMapping('{id:\d+}')]
    public function delete(int $id): ResponseInterface
    {
        try {
            $result = $this->packagingItemService->delete($id);

            if (!$result) {
                return $this->response->json([
                    'code' => 404,
                    'message' => 'Packaging item not found',
                    'data' => null,
                ]);
            }

            return $this->response->json([
                'code' => 200,
                'message' => 'Packaging item deleted successfully',
                'data' => null,
            ]);
        } catch (\Exception $e) {
            return $this->response->json([
                'code' => 500,
                'message' => 'Failed to delete packaging item: ' . $e->getMessage(),
                'data' => null,
            ]);
        }
    }

    /**
     * 获取低库存包装材料
     */
    #[GetMapping('low-stock')]
    public function lowStock(): ResponseInterface
    {
        $items = $this->packagingItemService->getLowStockItems();

        return $this->response->json([
            'code' => 200,
            'message' => 'Success',
            'data' => $items,
        ]);
    }
}
