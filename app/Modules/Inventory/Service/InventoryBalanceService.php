<?php

declare(strict_types=1);

namespace App\Inventory\Service;

use App\Common\Exception\BusinessException;
use App\Inventory\Model\InventoryBalance;

class InventoryBalanceService
{
    /**
     * 获取库存余额列表（带分页和筛选）
     */
    public function list(int $page, int $pageSize, array $filters = []): array
    {
        $query = InventoryBalance::query();

        // 筛选条件
        if (isset($filters['warehouse_id'])) {
            $query->where('warehouse_id', $filters['warehouse_id']);
        }

        if (isset($filters['sku_id'])) {
            $query->where('sku_id', $filters['sku_id']);
        }

        // 低库存筛选
        if (isset($filters['low_stock']) && $filters['low_stock']) {
            $threshold = $filters['low_stock_threshold'] ?? 10;
            $query->where('available_quantity', '>', 0)
                ->where('available_quantity', '<', $threshold);
        }

        // 零库存筛选
        if (isset($filters['zero_stock']) && $filters['zero_stock']) {
            $query->where('available_quantity', '=', 0);
        }

        // 关键词搜索（通过 SKU）
        if (isset($filters['keyword'])) {
            $keyword = $filters['keyword'];
            $query->whereHas('sku', function ($q) use ($keyword) {
                $q->where('seller_sku', 'like', "%{$keyword}%")
                    ->orWhere('asin', 'like', "%{$keyword}%")
                    ->orWhere('title', 'like', "%{$keyword}%");
            });
        }

        $total = $query->count();
        $balances = $query->with(['sku', 'warehouse'])
            ->orderBy('updated_at', 'desc')
            ->offset(($page - 1) * $pageSize)
            ->limit($pageSize)
            ->get();

        return [
            'total' => $total,
            'page' => $page,
            'page_size' => $pageSize,
            'data' => $balances,
        ];
    }

    /**
     * 获取余额详情
     */
    public function getDetail(int $id): array
    {
        $balance = InventoryBalance::with(['sku', 'warehouse'])->find($id);
        if (!$balance) {
            throw new BusinessException('Inventory balance not found', 404, 404);
        }
        return $balance->toArray();
    }

    /**
     * 获取指定SKU在指定仓库的余额
     */
    public function getBalanceBySku(int $skuId, int $warehouseId): ?array
    {
        $balance = InventoryBalance::with(['sku', 'warehouse'])
            ->where('sku_id', $skuId)
            ->where('warehouse_id', $warehouseId)
            ->first();

        return $balance ? $balance->toArray() : null;
    }

    /**
     * 获取SKU在所有仓库的余额
     */
    public function getSkuBalancesAllWarehouses(int $skuId): array
    {
        $balances = InventoryBalance::with('warehouse')
            ->where('sku_id', $skuId)
            ->get();

        return $balances->map(function ($balance) {
            return [
                'warehouse_id' => $balance->warehouse_id,
                'warehouse_code' => $balance->warehouse->code,
                'warehouse_name' => $balance->warehouse->name,
                'available_quantity' => $balance->available_quantity,
                'reserved_quantity' => $balance->reserved_quantity,
                'damaged_quantity' => $balance->damaged_quantity,
                'total_quantity' => $balance->total_quantity,
                'last_movement_at' => $balance->last_movement_at,
            ];
        })->toArray();
    }

    /**
     * 获取仓库汇总统计
     */
    public function getWarehouseSummary(int $warehouseId): array
    {
        $balances = InventoryBalance::where('warehouse_id', $warehouseId)->get();

        $summary = [
            'warehouse_id' => $warehouseId,
            'total_skus' => $balances->count(),
            'total_available' => $balances->sum('available_quantity'),
            'total_reserved' => $balances->sum('reserved_quantity'),
            'total_damaged' => $balances->sum('damaged_quantity'),
            'total_quantity' => $balances->sum('total_quantity'),
            'zero_stock_skus' => $balances->where('available_quantity', 0)->count(),
            'low_stock_skus' => $balances->where('available_quantity', '>', 0)
                ->where('available_quantity', '<', 10)->count(),
        ];

        return $summary;
    }
}
