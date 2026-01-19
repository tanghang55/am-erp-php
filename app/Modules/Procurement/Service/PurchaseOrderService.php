<?php

declare(strict_types=1);

namespace App\Procurement\Service;

use App\Common\Exception\BusinessException;
use App\Procurement\Model\PurchaseOrder;
use App\Procurement\Model\PurchaseOrderItem;
use App\Identity\Service\AuditLogService;
use App\Inventory\Service\InventoryMovementService;
use Hyperf\DbConnection\Db;
use Hyperf\Context\ApplicationContext;

class PurchaseOrderService
{
    public function __construct(
        private InventoryMovementService $inventoryMovementService
    ) {
    }

    /**
     * 获取采购单列表
     */
    public function list(int $page, int $pageSize, array $filters = []): array
    {
        $query = PurchaseOrder::query();

        // 筛选条件
        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['supplier_id'])) {
            $query->where('supplier_id', $filters['supplier_id']);
        }

        if (isset($filters['marketplace'])) {
            $query->where('marketplace', $filters['marketplace']);
        }

        if (isset($filters['keyword'])) {
            $keyword = $filters['keyword'];
            $query->where(function ($q) use ($keyword) {
                $q->where('po_number', 'like', "%{$keyword}%")
                    ->orWhere('remark', 'like', "%{$keyword}%");
            });
        }

        $total = $query->count();
        $orders = $query->with(['supplier', 'items.sku'])
            ->orderBy('id', 'desc')
            ->offset(($page - 1) * $pageSize)
            ->limit($pageSize)
            ->get();

        return [
            'total' => $total,
            'page' => $page,
            'page_size' => $pageSize,
            'data' => $orders,
        ];
    }

    /**
     * 获取采购单详情
     */
    public function getDetail(int $id): array
    {
        $order = PurchaseOrder::with(['supplier', 'items.sku'])->find($id);
        if (!$order) {
            throw new BusinessException('Purchase order not found', 404, 404);
        }
        return $order->toArray();
    }

    /**
     * 创建采购单
     */
    public function create(array $data, ?int $operatorId = null): array
    {
        if (empty($data['items'])) {
            throw new BusinessException('Purchase order must have at least one item', 400, 400);
        }

        return Db::transaction(function () use ($data, $operatorId) {
            // 生成采购单号
            $poNumber = PurchaseOrder::generatePoNumber();

            // 计算总金额
            $totalAmount = 0;
            foreach ($data['items'] as $item) {
                $totalAmount += ($item['qty_ordered'] * $item['unit_cost']);
            }

            // 创建采购单
            $order = PurchaseOrder::create([
                'po_number' => $poNumber,
                'supplier_id' => $data['supplier_id'] ?? null,
                'marketplace' => $data['marketplace'] ?? null,
                'status' => PurchaseOrder::STATUS_DRAFT,
                'currency' => $data['currency'] ?? 'USD',
                'total_amount' => $totalAmount,
                'remark' => $data['remark'] ?? null,
                'created_by' => $operatorId,
            ]);

            // 创建采购单明细
            foreach ($data['items'] as $itemData) {
                PurchaseOrderItem::create([
                    'purchase_order_id' => $order->id,
                    'sku_id' => $itemData['sku_id'],
                    'qty_ordered' => $itemData['qty_ordered'],
                    'qty_received' => 0,
                    'unit_cost' => $itemData['unit_cost'],
                    'currency' => $data['currency'] ?? 'USD',
                    'subtotal' => $itemData['qty_ordered'] * $itemData['unit_cost'],
                ]);
            }

            // 写审计日志
            $this->writeAuditLog('Procurement', 'CREATE', 'PurchaseOrder', $order->po_number, [
                'after' => $order->toArray(),
            ], $operatorId);

            return $order->load(['supplier', 'items.sku'])->toArray();
        });
    }

    /**
     * 更新采购单
     */
    public function update(int $id, array $data, ?int $operatorId = null): array
    {
        $order = PurchaseOrder::find($id);
        if (!$order) {
            throw new BusinessException('Purchase order not found', 404, 404);
        }

        // 只有草稿状态可以编辑
        if ($order->status !== PurchaseOrder::STATUS_DRAFT) {
            throw new BusinessException('Only draft purchase orders can be updated', 400, 400);
        }

        return Db::transaction(function () use ($order, $data, $operatorId) {
            $beforeData = $order->toArray();

            // 更新采购单基本信息
            $updateData = [];
            if (isset($data['supplier_id'])) {
                $updateData['supplier_id'] = $data['supplier_id'];
            }
            if (isset($data['marketplace'])) {
                $updateData['marketplace'] = $data['marketplace'];
            }
            if (isset($data['remark'])) {
                $updateData['remark'] = $data['remark'];
            }
            $updateData['updated_by'] = $operatorId;

            // 如果有明细更新，重新计算总金额
            if (isset($data['items'])) {
                // 删除旧明细
                PurchaseOrderItem::where('purchase_order_id', $order->id)->delete();

                // 创建新明细并计算总金额
                $totalAmount = 0;
                foreach ($data['items'] as $itemData) {
                    PurchaseOrderItem::create([
                        'purchase_order_id' => $order->id,
                        'sku_id' => $itemData['sku_id'],
                        'qty_ordered' => $itemData['qty_ordered'],
                        'qty_received' => 0,
                        'unit_cost' => $itemData['unit_cost'],
                        'currency' => $order->currency,
                        'subtotal' => $itemData['qty_ordered'] * $itemData['unit_cost'],
                    ]);
                    $totalAmount += $itemData['qty_ordered'] * $itemData['unit_cost'];
                }
                $updateData['total_amount'] = $totalAmount;
            }

            $order->update($updateData);
            $order->refresh();

            // 写审计日志
            $this->writeAuditLog('Procurement', 'UPDATE', 'PurchaseOrder', $order->po_number, [
                'before' => $beforeData,
                'after' => $order->toArray(),
            ], $operatorId);

            return $order->load(['supplier', 'items.sku'])->toArray();
        });
    }

    /**
     * 删除采购单（软删除：只能删除草稿）
     */
    public function delete(int $id, ?int $operatorId = null): array
    {
        $order = PurchaseOrder::find($id);
        if (!$order) {
            throw new BusinessException('Purchase order not found', 404, 404);
        }

        // 只有草稿状态可以删除
        if ($order->status !== PurchaseOrder::STATUS_DRAFT) {
            throw new BusinessException('Only draft purchase orders can be deleted', 400, 400);
        }

        return Db::transaction(function () use ($order, $operatorId) {
            $beforeData = $order->toArray();

            // 删除明细
            PurchaseOrderItem::where('purchase_order_id', $order->id)->delete();

            // 删除采购单
            $order->delete();

            // 写审计日志
            $this->writeAuditLog('Procurement', 'DELETE', 'PurchaseOrder', $order->po_number, [
                'before' => $beforeData,
            ], $operatorId);

            return ['message' => 'Purchase order deleted successfully'];
        });
    }

    /**
     * 提交采购单（DRAFT → ORDERED）
     */
    public function submit(int $id, ?int $operatorId = null): array
    {
        $order = PurchaseOrder::find($id);
        if (!$order) {
            throw new BusinessException('Purchase order not found', 404, 404);
        }

        if ($order->status !== PurchaseOrder::STATUS_DRAFT) {
            throw new BusinessException('Only draft purchase orders can be submitted', 400, 400);
        }

        $beforeStatus = $order->status;
        $order->update([
            'status' => PurchaseOrder::STATUS_ORDERED,
            'ordered_at' => date('Y-m-d H:i:s'),
            'updated_by' => $operatorId,
        ]);

        // 写审计日志
        $this->writeAuditLog('Procurement', 'SUBMIT', 'PurchaseOrder', $order->po_number, [
            'before' => ['status' => $beforeStatus],
            'after' => ['status' => PurchaseOrder::STATUS_ORDERED],
        ], $operatorId);

        return $order->load(['supplier', 'items.sku'])->toArray();
    }

    /**
     * 标记发货（ORDERED → SHIPPED）
     */
    public function markShipped(int $id, ?int $operatorId = null): array
    {
        $order = PurchaseOrder::find($id);
        if (!$order) {
            throw new BusinessException('Purchase order not found', 404, 404);
        }

        if ($order->status !== PurchaseOrder::STATUS_ORDERED) {
            throw new BusinessException('Only ordered purchase orders can be marked as shipped', 400, 400);
        }

        $beforeStatus = $order->status;
        $order->update([
            'status' => PurchaseOrder::STATUS_SHIPPED,
            'shipped_at' => date('Y-m-d H:i:s'),
            'updated_by' => $operatorId,
        ]);

        // 写审计日志
        $this->writeAuditLog('Procurement', 'MARK_SHIPPED', 'PurchaseOrder', $order->po_number, [
            'before' => ['status' => $beforeStatus],
            'after' => ['status' => PurchaseOrder::STATUS_SHIPPED],
        ], $operatorId);

        return $order->load(['supplier', 'items.sku'])->toArray();
    }

    /**
     * 到货验收（SHIPPED → RECEIVED）
     * 自动创建库存入库流水
     */
    public function markReceived(int $id, array $receivedQties, int $warehouseId, ?int $operatorId = null): array
    {
        $order = PurchaseOrder::with('items')->find($id);
        if (!$order) {
            throw new BusinessException('Purchase order not found', 404, 404);
        }

        if ($order->status !== PurchaseOrder::STATUS_SHIPPED) {
            throw new BusinessException('Only shipped purchase orders can be marked as received', 400, 400);
        }

        return Db::transaction(function () use ($order, $receivedQties, $warehouseId, $operatorId) {
            // 更新采购单状态
            $beforeStatus = $order->status;
            $order->update([
                'status' => PurchaseOrder::STATUS_RECEIVED,
                'received_at' => date('Y-m-d H:i:s'),
                'updated_by' => $operatorId,
            ]);

            // 更新明细的到货数量并创建库存入库流水
            foreach ($order->items as $item) {
                $itemId = $item->id;
                $qtyReceived = $receivedQties[$itemId] ?? 0;

                // 更新到货数量
                $item->update(['qty_received' => $qtyReceived]);

                // 创建库存入库流水（采购入库）
                if ($qtyReceived > 0) {
                    $this->inventoryMovementService->recordPurchaseReceipt(
                        skuId: $item->sku_id,
                        warehouseId: $warehouseId,
                        quantity: $qtyReceived,
                        unitCost: (float) $item->unit_cost,
                        referenceType: 'PurchaseOrder',
                        referenceId: $order->id,
                        referenceNumber: $order->po_number,
                        remark: "采购单 {$order->po_number} 到货入库",
                        operatorId: $operatorId
                    );
                }
            }

            // 写审计日志
            $this->writeAuditLog('Procurement', 'MARK_RECEIVED', 'PurchaseOrder', $order->po_number, [
                'before' => ['status' => $beforeStatus],
                'after' => ['status' => PurchaseOrder::STATUS_RECEIVED],
                'received_qties' => $receivedQties,
                'warehouse_id' => $warehouseId
            ], $operatorId);

            return $order->refresh()->load(['supplier', 'items.sku'])->toArray();
        });
    }

    /**
     * 关闭采购单（RECEIVED → CLOSED）
     */
    public function close(int $id, ?int $operatorId = null): array
    {
        $order = PurchaseOrder::find($id);
        if (!$order) {
            throw new BusinessException('Purchase order not found', 404, 404);
        }

        if ($order->status !== PurchaseOrder::STATUS_RECEIVED) {
            throw new BusinessException('Only received purchase orders can be closed', 400, 400);
        }

        $beforeStatus = $order->status;
        $order->update([
            'status' => PurchaseOrder::STATUS_CLOSED,
            'updated_by' => $operatorId,
        ]);

        // 写审计日志
        $this->writeAuditLog('Procurement', 'CLOSE', 'PurchaseOrder', $order->po_number, [
            'before' => ['status' => $beforeStatus],
            'after' => ['status' => PurchaseOrder::STATUS_CLOSED],
        ], $operatorId);

        return $order->load(['supplier', 'items.sku'])->toArray();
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
