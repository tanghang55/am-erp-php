<?php

declare(strict_types=1);

namespace App\Inventory\Controller;

use App\Common\Response\ApiResponse;
use App\Inventory\Service\WarehouseService;
use Hyperf\HttpServer\Annotation\Controller;
use Hyperf\HttpServer\Annotation\DeleteMapping;
use Hyperf\HttpServer\Annotation\GetMapping;
use Hyperf\HttpServer\Annotation\PostMapping;
use Hyperf\HttpServer\Annotation\PutMapping;
use Hyperf\HttpServer\Contract\RequestInterface;
use Psr\Http\Message\ResponseInterface;

#[Controller(prefix: '/api/inventory/warehouses')]
class WarehouseController
{
    public function __construct(private WarehouseService $warehouseService)
    {
    }

    /**
     * 获取仓库列表
     * GET /api/inventory/warehouses?page=1&page_size=20&type=OWN&status=ACTIVE
     */
    #[GetMapping('')]
    public function list(RequestInterface $request): ResponseInterface
    {
        $page = (int) ($request->input('page', 1));
        $pageSize = (int) ($request->input('page_size', 20));
        $filters = [
            'type' => $request->input('type'),
            'status' => $request->input('status'),
            'keyword' => $request->input('keyword'),
        ];

        $result = $this->warehouseService->list($page, $pageSize, $filters);
        return ApiResponse::success($result);
    }

    /**
     * 获取仓库详情
     * GET /api/inventory/warehouses/{id}
     */
    #[GetMapping('{id:\d+}')]
    public function detail(int $id): ResponseInterface
    {
        $result = $this->warehouseService->getDetail($id);
        return ApiResponse::success($result);
    }

    /**
     * 创建仓库
     * POST /api/inventory/warehouses
     */
    #[PostMapping('')]
    public function create(RequestInterface $request): ResponseInterface
    {
        $data = $request->all();

        if (empty($data['code']) || empty($data['name'])) {
            return ApiResponse::error('code and name are required', 400);
        }

        $operatorId = $request->input('operator_id');
        $result = $this->warehouseService->create($data, $operatorId);
        return ApiResponse::success($result, 'Warehouse created successfully');
    }

    /**
     * 更新仓库
     * PUT /api/inventory/warehouses/{id}
     */
    #[PutMapping('{id:\d+}')]
    public function update(int $id, RequestInterface $request): ResponseInterface
    {
        $data = $request->all();
        $operatorId = $request->input('operator_id');
        $result = $this->warehouseService->update($id, $data, $operatorId);
        return ApiResponse::success($result, 'Warehouse updated successfully');
    }

    /**
     * 删除仓库
     * DELETE /api/inventory/warehouses/{id}
     */
    #[DeleteMapping('{id:\d+}')]
    public function delete(int $id, RequestInterface $request): ResponseInterface
    {
        $operatorId = $request->input('operator_id');
        $result = $this->warehouseService->delete($id, $operatorId);
        return ApiResponse::success($result, 'Warehouse deleted successfully');
    }

    /**
     * 获取所有启用的仓库（用于下拉选择）
     * GET /api/inventory/warehouses/active
     */
    #[GetMapping('active')]
    public function active(): ResponseInterface
    {
        $result = $this->warehouseService->getActiveWarehouses();
        return ApiResponse::success($result);
    }
}
