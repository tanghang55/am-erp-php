<?php

declare(strict_types=1);

namespace App\Inventory\Service;

use App\Common\Exception\BusinessException;
use App\Inventory\Model\InventoryBalance;
use App\Inventory\Model\Warehouse;
use App\Identity\Service\AuditLogService;
use Hyperf\Context\ApplicationContext;

class WarehouseService
{
    /**
     * 获取仓库列表（带分页和筛选）
     */
    public function list(int $page, int $pageSize, array $filters = []): array
    {
        $query = Warehouse::query();

        // 筛选条件
        if (isset($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['keyword'])) {
            $keyword = $filters['keyword'];
            $query->where(function ($q) use ($keyword) {
                $q->where('code', 'like', "%{$keyword}%")
                    ->orWhere('name', 'like', "%{$keyword}%");
            });
        }

        $total = $query->count();
        $warehouses = $query->orderBy('id', 'desc')
            ->offset(($page - 1) * $pageSize)
            ->limit($pageSize)
            ->get();

        return [
            'total' => $total,
            'page' => $page,
            'page_size' => $pageSize,
            'data' => $warehouses,
        ];
    }

    /**
     * 获取仓库详情
     */
    public function getDetail(int $id): array
    {
        $warehouse = Warehouse::find($id);
        if (!$warehouse) {
            throw new BusinessException('Warehouse not found', 404, 404);
        }
        return $warehouse->toArray();
    }

    /**
     * 创建仓库
     */
    public function create(array $data, ?int $operatorId = null): array
    {
        // 业务校验：检查code是否重复
        $exists = Warehouse::where('code', $data['code'])->exists();
        if ($exists) {
            throw new BusinessException('Warehouse code already exists', 400, 400);
        }

        // 创建仓库
        $data['created_by'] = $operatorId;
        $warehouse = Warehouse::create($data);

        // 写审计日志
        $this->writeAuditLog('Inventory', 'CREATE', 'Warehouse', (string) ($warehouse->code ?? $warehouse->id), [
            'after' => $warehouse->toArray(),
        ], $operatorId);

        return $warehouse->toArray();
    }

    /**
     * 更新仓库
     */
    public function update(int $id, array $data, ?int $operatorId = null): array
    {
        $warehouse = Warehouse::find($id);
        if (!$warehouse) {
            throw new BusinessException('Warehouse not found', 404, 404);
        }

        // 如果更新code，检查是否重复
        if (isset($data['code']) && $data['code'] !== $warehouse->code) {
            $exists = Warehouse::where('code', $data['code'])->where('id', '!=', $id)->exists();
            if ($exists) {
                throw new BusinessException('Warehouse code already exists', 400, 400);
            }
        }

        $before = $warehouse->toArray();
        $data['updated_by'] = $operatorId;
        $warehouse->update($data);
        $after = $warehouse->fresh()->toArray();

        // 写审计日志
        $this->writeAuditLog('Inventory', 'UPDATE', 'Warehouse', (string) ($after['code'] ?? $warehouse->id), [
            'before' => $before,
            'after' => $after,
        ], $operatorId);

        return $after;
    }

    /**
     * 删除仓库（软删除：状态改为 CLOSED）
     */
    public function delete(int $id, ?int $operatorId = null): array
    {
        $warehouse = Warehouse::find($id);
        if (!$warehouse) {
            throw new BusinessException('Warehouse not found', 404, 404);
        }

        // 检查是否有库存余额
        $hasBalance = InventoryBalance::where('warehouse_id', $id)
            ->where(function ($query) {
                $query->where('available_quantity', '>', 0)
                    ->orWhere('reserved_quantity', '>', 0)
                    ->orWhere('damaged_quantity', '>', 0);
            })
            ->exists();

        if ($hasBalance) {
            throw new BusinessException('Cannot delete warehouse with inventory balances', 400, 400);
        }

        $before = $warehouse->toArray();
        $warehouse->update([
            'status' => 'CLOSED',
            'updated_by' => $operatorId,
        ]);
        $after = $warehouse->fresh()->toArray();

        // 写审计日志
        $this->writeAuditLog('Inventory', 'DELETE', 'Warehouse', (string) ($after['code'] ?? $warehouse->id), [
            'before' => $before,
            'after' => $after,
        ], $operatorId);

        return ['message' => 'Warehouse deleted successfully'];
    }

    /**
     * 获取所有启用的仓库（用于下拉选择）
     */
    public function getActiveWarehouses(): array
    {
        return Warehouse::where('status', 'ACTIVE')
            ->orderBy('name', 'asc')
            ->get()
            ->toArray();
    }

    private function writeAuditLog(
        string $module,
        string $action,
        string $entityType,
        string $entityId,
        array $changes,
        ?int $userId = null
    ): void {
        try {
            $service = ApplicationContext::getContainer()->get(AuditLogService::class);
            $service->record($module, $action, $entityType, $entityId, $changes, $userId);
        } catch (\Throwable $e) {
            // 避免审计日志失败影响主流程
        }
    }
}
