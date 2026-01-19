<?php

declare(strict_types=1);

namespace App\Modules\Finance\Controller;

use App\Controller\AbstractController;
use App\Modules\Finance\Service\CostingService;
use Hyperf\HttpServer\Annotation\Controller;
use Hyperf\HttpServer\Annotation\GetMapping;
use Hyperf\HttpServer\Annotation\PostMapping;
use Hyperf\HttpServer\Annotation\PutMapping;
use Hyperf\HttpServer\Annotation\DeleteMapping;
use Psr\Http\Message\ResponseInterface;

#[Controller(prefix: '/api/finance/costing')]
class CostingController extends AbstractController
{
    public function __construct(
        private CostingService $costingService
    ) {}

    /**
     * 获取成本快照列表
     */
    #[GetMapping('snapshots')]
    public function index(): ResponseInterface
    {
        $params = $this->request->all();
        $result = $this->costingService->getSnapshotList($params);

        return $this->response->json([
            'code' => 200,
            'message' => 'Success',
            'data' => $result,
        ]);
    }

    /**
     * 获取快照详情
     */
    #[GetMapping('snapshots/{id:\d+}')]
    public function show(int $id): ResponseInterface
    {
        $snapshot = $this->costingService->getSnapshotById($id);

        if (!$snapshot) {
            return $this->response->json([
                'code' => 404,
                'message' => 'Costing snapshot not found',
                'data' => null,
            ]);
        }

        return $this->response->json([
            'code' => 200,
            'message' => 'Success',
            'data' => $snapshot,
        ]);
    }

    /**
     * 创建成本快照
     */
    #[PostMapping('snapshots')]
    public function store(): ResponseInterface
    {
        $data = $this->request->all();

        // 验证必填字段
        $required = ['sku_id', 'cost_type', 'unit_cost'];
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
            $snapshot = $this->costingService->createSnapshot($data);

            return $this->response->json([
                'code' => 200,
                'message' => 'Costing snapshot created successfully',
                'data' => $snapshot,
            ]);
        } catch (\Exception $e) {
            return $this->response->json([
                'code' => 500,
                'message' => 'Failed to create costing snapshot: ' . $e->getMessage(),
                'data' => null,
            ]);
        }
    }

    /**
     * 更新成本快照
     */
    #[PutMapping('snapshots/{id:\d+}')]
    public function update(int $id): ResponseInterface
    {
        $data = $this->request->all();

        try {
            $result = $this->costingService->updateSnapshot($id, $data);

            if (!$result) {
                return $this->response->json([
                    'code' => 404,
                    'message' => 'Costing snapshot not found',
                    'data' => null,
                ]);
            }

            return $this->response->json([
                'code' => 200,
                'message' => 'Costing snapshot updated successfully',
                'data' => null,
            ]);
        } catch (\Exception $e) {
            return $this->response->json([
                'code' => 500,
                'message' => 'Failed to update costing snapshot: ' . $e->getMessage(),
                'data' => null,
            ]);
        }
    }

    /**
     * 删除成本快照
     */
    #[DeleteMapping('snapshots/{id:\d+}')]
    public function delete(int $id): ResponseInterface
    {
        try {
            $result = $this->costingService->deleteSnapshot($id);

            if (!$result) {
                return $this->response->json([
                    'code' => 404,
                    'message' => 'Costing snapshot not found',
                    'data' => null,
                ]);
            }

            return $this->response->json([
                'code' => 200,
                'message' => 'Costing snapshot deleted successfully',
                'data' => null,
            ]);
        } catch (\Exception $e) {
            return $this->response->json([
                'code' => 500,
                'message' => 'Failed to delete costing snapshot: ' . $e->getMessage(),
                'data' => null,
            ]);
        }
    }

    /**
     * 获取 SKU 的当前成本
     */
    #[GetMapping('current/{skuId:\d+}')]
    public function getCurrentCost(int $skuId): ResponseInterface
    {
        $params = $this->request->all();
        $costType = $params['cost_type'] ?? 'PURCHASE';

        $cost = $this->costingService->getCurrentCost($skuId, $costType);

        return $this->response->json([
            'code' => 200,
            'message' => 'Success',
            'data' => $cost,
        ]);
    }

    /**
     * 获取 SKU 的所有当前成本
     */
    #[GetMapping('current/{skuId:\d+}/all')]
    public function getAllCurrentCosts(int $skuId): ResponseInterface
    {
        $costs = $this->costingService->getAllCurrentCosts($skuId);

        return $this->response->json([
            'code' => 200,
            'message' => 'Success',
            'data' => $costs,
        ]);
    }
}
