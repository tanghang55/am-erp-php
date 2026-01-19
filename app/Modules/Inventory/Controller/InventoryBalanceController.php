<?php

declare(strict_types=1);

namespace App\Inventory\Controller;

use App\Common\Response\ApiResponse;
use App\Inventory\Service\InventoryBalanceService;
use Hyperf\HttpServer\Annotation\Controller;
use Hyperf\HttpServer\Annotation\GetMapping;
use Hyperf\HttpServer\Contract\RequestInterface;
use Psr\Http\Message\ResponseInterface;

#[Controller(prefix: '/api/inventory/balances')]
class InventoryBalanceController
{
    public function __construct(private InventoryBalanceService $balanceService)
    {
    }

    /**
     * 获取库存余额列表
     * GET /api/inventory/balances?page=1&page_size=20&warehouse_id=1&sku_id=5&low_stock=1&keyword=test
     */
    #[GetMapping('')]
    public function list(RequestInterface $request): ResponseInterface
    {
        $page = (int) ($request->input('page', 1));
        $pageSize = (int) ($request->input('page_size', 20));
        $filters = [
            'warehouse_id' => $request->input('warehouse_id') ? (int) $request->input('warehouse_id') : null,
            'sku_id' => $request->input('sku_id') ? (int) $request->input('sku_id') : null,
            'low_stock' => $request->input('low_stock') ? (bool) $request->input('low_stock') : false,
            'low_stock_threshold' => $request->input('low_stock_threshold') ? (int) $request->input('low_stock_threshold') : 10,
            'zero_stock' => $request->input('zero_stock') ? (bool) $request->input('zero_stock') : false,
            'keyword' => $request->input('keyword'),
        ];

        $result = $this->balanceService->list($page, $pageSize, $filters);
        return ApiResponse::success($result);
    }

    /**
     * 获取库存余额详情
     * GET /api/inventory/balances/{id}
     */
    #[GetMapping('{id:\d+}')]
    public function detail(int $id): ResponseInterface
    {
        $result = $this->balanceService->getDetail($id);
        return ApiResponse::success($result);
    }

    /**
     * 获取指定SKU在所有仓库的余额
     * GET /api/inventory/balances/sku/{skuId}
     */
    #[GetMapping('sku/{skuId:\d+}')]
    public function skuBalances(int $skuId): ResponseInterface
    {
        $result = $this->balanceService->getSkuBalancesAllWarehouses($skuId);
        return ApiResponse::success($result);
    }

    /**
     * 获取仓库汇总统计
     * GET /api/inventory/balances/warehouse/{warehouseId}/summary
     */
    #[GetMapping('warehouse/{warehouseId:\d+}/summary')]
    public function warehouseSummary(int $warehouseId): ResponseInterface
    {
        $result = $this->balanceService->getWarehouseSummary($warehouseId);
        return ApiResponse::success($result);
    }
}
