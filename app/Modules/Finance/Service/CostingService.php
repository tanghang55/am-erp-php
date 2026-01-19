<?php

declare(strict_types=1);

namespace App\Modules\Finance\Service;

use App\Identity\Service\AuditLogService;
use App\Modules\Finance\Model\CostingSnapshot;
use Hyperf\DbConnection\Db;
use Hyperf\Context\ApplicationContext;

/**
 * 成本服务
 */
class CostingService
{
    /**
     * 获取成本快照列表（分页）
     */
    public function getSnapshotList(array $params): array
    {
        $query = CostingSnapshot::query();

        // 筛选：SKU ID
        if (!empty($params['sku_id'])) {
            $query->where('sku_id', $params['sku_id']);
        }

        // 筛选：成本类型
        if (!empty($params['cost_type'])) {
            $query->where('cost_type', $params['cost_type']);
        }

        // 筛选：是否当前有效
        if (isset($params['is_current']) && $params['is_current']) {
            $query->whereNull('effective_to');
        }

        // 分页
        $page = (int)($params['page'] ?? 1);
        $pageSize = (int)($params['page_size'] ?? 20);

        $total = $query->count();
        $items = $query->orderBy('effective_from', 'desc')
            ->orderBy('id', 'desc')
            ->offset(($page - 1) * $pageSize)
            ->limit($pageSize)
            ->get()
            ->toArray();

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'page_size' => $pageSize,
        ];
    }

    /**
     * 获取快照详情
     */
    public function getSnapshotById(int $id): ?array
    {
        $snapshot = CostingSnapshot::find($id);
        return $snapshot ? $snapshot->toArray() : null;
    }

    /**
     * 创建成本快照
     */
    public function createSnapshot(array $data): array
    {
        $traceId = $this->generateTraceId();
        $userId = $this->getCurrentUserId();

        Db::beginTransaction();
        try {
            // 如果设置为当前有效成本，则将同 SKU + 同类型的其他成本设置为失效
            if (empty($data['effective_to'])) {
                $this->expireOldSnapshots(
                    $data['sku_id'],
                    $data['cost_type'],
                    $data['effective_from'] ?? date('Y-m-d H:i:s')
                );
            }

            // 创建新快照
            $snapshot = CostingSnapshot::create([
                'trace_id' => $traceId,
                'sku_id' => $data['sku_id'],
                'cost_type' => $data['cost_type'],
                'unit_cost' => $data['unit_cost'],
                'currency' => $data['currency'] ?? 'CNY',
                'effective_from' => $data['effective_from'] ?? date('Y-m-d H:i:s'),
                'effective_to' => $data['effective_to'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => $userId,
            ]);

            Db::commit();

            $this->writeAuditLog('Finance', 'CREATE', 'costing_snapshot', (string) $snapshot->id, [
                'after' => $snapshot->toArray(),
            ], $userId, $traceId);

            return $snapshot->toArray();
        } catch (\Exception $e) {
            Db::rollBack();
            throw $e;
        }
    }

    /**
     * 更新成本快照
     */
    public function updateSnapshot(int $id, array $data): bool
    {
        $snapshot = CostingSnapshot::find($id);
        if (!$snapshot) {
            return false;
        }

        $updateData = [];
        $allowedFields = ['unit_cost', 'currency', 'effective_from', 'effective_to', 'notes'];

        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $updateData[$field] = $data[$field];
            }
        }

        if (empty($updateData)) {
            return true;
        }

        $beforeData = $snapshot->toArray();
        $result = $snapshot->update($updateData);

        if ($result) {
            $snapshot->refresh();
            $this->writeAuditLog('Finance', 'UPDATE', 'costing_snapshot', (string) $id, [
                'before' => $beforeData,
                'after' => $snapshot->toArray(),
            ], $this->getCurrentUserId());
        }

        return $result;
    }

    /**
     * 删除成本快照
     */
    public function deleteSnapshot(int $id): bool
    {
        $snapshot = CostingSnapshot::find($id);
        if (!$snapshot) {
            return false;
        }

        $beforeData = $snapshot->toArray();
        $result = $snapshot->delete();

        if ($result) {
            $this->writeAuditLog('Finance', 'DELETE', 'costing_snapshot', (string) $id, [
                'before' => $beforeData,
            ], $this->getCurrentUserId());
        }

        return $result;
    }

    /**
     * 获取 SKU 的当前成本
     */
    public function getCurrentCost(int $skuId, string $costType): ?array
    {
        $snapshot = CostingSnapshot::where('sku_id', $skuId)
            ->where('cost_type', $costType)
            ->whereNull('effective_to')
            ->orderBy('effective_from', 'desc')
            ->first();

        return $snapshot ? $snapshot->toArray() : null;
    }

    /**
     * 获取 SKU 的所有当前成本（所有类型）
     */
    public function getAllCurrentCosts(int $skuId): array
    {
        $snapshots = CostingSnapshot::where('sku_id', $skuId)
            ->whereNull('effective_to')
            ->orderBy('cost_type')
            ->get()
            ->toArray();

        return $snapshots;
    }

    /**
     * 批量获取多个 SKU 的当前成本
     */
    public function getBatchCurrentCosts(array $skuIds, string $costType): array
    {
        $snapshots = CostingSnapshot::whereIn('sku_id', $skuIds)
            ->where('cost_type', $costType)
            ->whereNull('effective_to')
            ->get()
            ->keyBy('sku_id')
            ->toArray();

        return $snapshots;
    }

    /**
     * 将旧快照设置为失效
     */
    private function expireOldSnapshots(int $skuId, string $costType, string $effectiveFrom): void
    {
        CostingSnapshot::where('sku_id', $skuId)
            ->where('cost_type', $costType)
            ->whereNull('effective_to')
            ->update(['effective_to' => $effectiveFrom]);
    }

    /**
     * 生成追踪ID
     */
    private function generateTraceId(): string
    {
        return 'COST-' . date('YmdHis') . '-' . substr(md5(uniqid()), 0, 8);
    }

    /**
     * 获取当前用户ID
     */
    private function getCurrentUserId(): int
    {
        // TODO: 从上下文获取当前用户ID
        return 1;
    }

    private function writeAuditLog(
        string $module,
        string $action,
        string $entityType,
        string $entityId,
        array $changes,
        ?int $userId = null,
        ?string $traceId = null
    ): void {
        try {
            $service = ApplicationContext::getContainer()->get(AuditLogService::class);
            $service->record($module, $action, $entityType, $entityId, $changes, $userId, $traceId);
        } catch (\Throwable $e) {
            // 避免审计日志失败影响主流程
        }
    }
}
