<?php

declare(strict_types=1);

namespace App\Modules\Packaging\Service;

use App\Identity\Service\AuditLogService;
use App\Modules\Packaging\Model\PackagingItem;
use Hyperf\Context\ApplicationContext;

/**
 * 包装材料服务
 */
class PackagingItemService
{
    /**
     * 获取包装材料列表（分页）
     */
    public function getList(array $params): array
    {
        $query = PackagingItem::query();

        // 筛选：类别
        if (!empty($params['category'])) {
            $query->where('category', $params['category']);
        }

        // 筛选：状态
        if (!empty($params['status'])) {
            $query->where('status', $params['status']);
        }

        // 筛选：关键词（物料编码或名称）
        if (!empty($params['keyword'])) {
            $query->where(function ($q) use ($params) {
                $q->where('item_code', 'like', '%' . $params['keyword'] . '%')
                    ->orWhere('item_name', 'like', '%' . $params['keyword'] . '%');
            });
        }

        // 筛选：低库存预警
        if (isset($params['low_stock']) && $params['low_stock']) {
            $query->whereRaw('quantity_on_hand <= reorder_point');
        }

        // 分页
        $page = (int)($params['page'] ?? 1);
        $pageSize = (int)($params['page_size'] ?? 20);

        $total = $query->count();
        $items = $query->orderBy('item_code')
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
     * 获取包装材料详情
     */
    public function getById(int $id): ?array
    {
        $item = PackagingItem::find($id);
        return $item ? $item->toArray() : null;
    }

    /**
     * 根据物料编码获取
     */
    public function getByItemCode(string $itemCode): ?array
    {
        $item = PackagingItem::where('item_code', $itemCode)->first();
        return $item ? $item->toArray() : null;
    }

    /**
     * 创建包装材料
     */
    public function create(array $data): array
    {
        $traceId = $this->generateTraceId();
        $userId = $this->getCurrentUserId();

        // 检查物料编码唯一性
        $exists = PackagingItem::where('item_code', $data['item_code'])->exists();
        if ($exists) {
            throw new \RuntimeException('物料编码已存在');
        }

        $item = PackagingItem::create([
            'trace_id' => $traceId,
            'item_code' => $data['item_code'],
            'item_name' => $data['item_name'],
            'category' => $data['category'],
            'specification' => $data['specification'] ?? null,
            'unit_cost' => $data['unit_cost'] ?? 0,
            'currency' => $data['currency'] ?? 'CNY',
            'unit' => $data['unit'] ?? 'PCS',
            'quantity_on_hand' => $data['quantity_on_hand'] ?? 0,
            'reorder_point' => $data['reorder_point'] ?? null,
            'reorder_quantity' => $data['reorder_quantity'] ?? null,
            'supplier_name' => $data['supplier_name'] ?? null,
            'supplier_contact' => $data['supplier_contact'] ?? null,
            'status' => $data['status'] ?? PackagingItem::STATUS_ACTIVE,
            'notes' => $data['notes'] ?? null,
            'created_by' => $userId,
        ]);

        $this->writeAuditLog('Packaging', 'CREATE', 'packaging_item', (string) $item->id, [
            'after' => $item->toArray(),
        ], $userId, $traceId);

        return $item->toArray();
    }

    /**
     * 更新包装材料
     */
    public function update(int $id, array $data): bool
    {
        $item = PackagingItem::find($id);
        if (!$item) {
            return false;
        }

        $beforeData = $item->toArray();

        // 如果更新物料编码，检查唯一性
        if (isset($data['item_code']) && $data['item_code'] !== $item->item_code) {
            $exists = PackagingItem::where('item_code', $data['item_code'])
                ->where('id', '!=', $id)
                ->exists();
            if ($exists) {
                throw new \RuntimeException('物料编码已存在');
            }
        }

        $updateData = [];
        $allowedFields = [
            'item_code', 'item_name', 'category', 'specification',
            'unit_cost', 'currency', 'unit',
            'reorder_point', 'reorder_quantity',
            'supplier_name', 'supplier_contact',
            'status', 'notes'
        ];

        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $updateData[$field] = $data[$field];
            }
        }

        if (empty($updateData)) {
            return true;
        }

        $result = $item->update($updateData);

        if ($result) {
            $item->refresh();
            $this->writeAuditLog('Packaging', 'UPDATE', 'packaging_item', (string) $id, [
                'before' => $beforeData,
                'after' => $item->toArray(),
            ], $this->getCurrentUserId());
        }

        return $result;
    }

    /**
     * 删除包装材料
     */
    public function delete(int $id): bool
    {
        $item = PackagingItem::find($id);
        if (!$item) {
            return false;
        }

        $beforeData = $item->toArray();

        // 检查是否有关联流水
        $hasLedger = \App\Modules\Packaging\Model\PackagingLedger::where('packaging_item_id', $id)
            ->exists();
        if ($hasLedger) {
            throw new \RuntimeException('该包装材料有关联流水，无法删除');
        }

        $result = $item->delete();

        if ($result) {
            $this->writeAuditLog('Packaging', 'DELETE', 'packaging_item', (string) $id, [
                'before' => $beforeData,
            ], $this->getCurrentUserId());
        }

        return $result;
    }

    /**
     * 获取低库存物料
     */
    public function getLowStockItems(): array
    {
        $items = PackagingItem::whereRaw('quantity_on_hand <= reorder_point')
            ->where('status', PackagingItem::STATUS_ACTIVE)
            ->orderBy('quantity_on_hand')
            ->get()
            ->toArray();

        return $items;
    }

    /**
     * 更新库存数量（内部方法，由 PackagingLedgerService 调用）
     */
    public function updateQuantity(int $id, float $delta): bool
    {
        $item = PackagingItem::find($id);
        if (!$item) {
            throw new \RuntimeException('包装材料不存在');
        }

        $newQuantity = $item->quantity_on_hand + $delta;
        if ($newQuantity < 0) {
            throw new \RuntimeException('库存不足');
        }

        return $item->update(['quantity_on_hand' => $newQuantity]);
    }

    /**
     * 生成追踪ID
     */
    private function generateTraceId(): string
    {
        return 'PKG-ITEM-' . date('YmdHis') . '-' . substr(md5(uniqid()), 0, 8);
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
