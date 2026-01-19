<?php

declare(strict_types=1);

namespace App\Shipping\Service;

use App\Common\Exception\BusinessException;
use App\Shipping\Model\Shipment;
use App\Shipping\Model\ShipmentItem;
use App\Identity\Service\AuditLogService;
use App\Inventory\Service\InventoryMovementService;
use Hyperf\DbConnection\Db;
use Hyperf\Context\ApplicationContext;

class ShipmentService
{
    public function __construct(
        private InventoryMovementService $inventoryMovementService
    ) {
    }

    /**
     * 获取发货单列表
     */
    public function list(int $page, int $pageSize, array $filters = []): array
    {
        $query = Shipment::query();

        // 筛选条件
        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['warehouse_id'])) {
            $query->where('warehouse_id', $filters['warehouse_id']);
        }

        if (isset($filters['marketplace'])) {
            $query->where('marketplace', $filters['marketplace']);
        }

        if (isset($filters['keyword'])) {
            $keyword = $filters['keyword'];
            $query->where(function ($q) use ($keyword) {
                $q->where('shipment_number', 'like', "%{$keyword}%")
                    ->orWhere('order_number', 'like', "%{$keyword}%")
                    ->orWhere('tracking_number', 'like', "%{$keyword}%");
            });
        }

        $total = $query->count();
        $shipments = $query->with(['warehouse', 'items.sku'])
            ->orderBy('id', 'desc')
            ->offset(($page - 1) * $pageSize)
            ->limit($pageSize)
            ->get();

        return [
            'total' => $total,
            'page' => $page,
            'page_size' => $pageSize,
            'data' => $shipments,
        ];
    }

    /**
     * 获取发货单详情
     */
    public function getDetail(int $id): array
    {
        $shipment = Shipment::with(['warehouse', 'items.sku'])->find($id);
        if (!$shipment) {
            throw new BusinessException('Shipment not found', 404, 404);
        }
        return $shipment->toArray();
    }

    /**
     * 创建发货单
     * 自动创建销售出库流水
     */
    public function create(array $data, ?int $operatorId = null): array
    {
        if (empty($data['items'])) {
            throw new BusinessException('Shipment must have at least one item', 400, 400);
        }

        if (empty($data['warehouse_id'])) {
            throw new BusinessException('warehouse_id is required', 400, 400);
        }

        return Db::transaction(function () use ($data, $operatorId) {
            // 生成发货单号
            $shipmentNumber = Shipment::generateShipmentNumber();

            // 创建发货单
            $shipment = Shipment::create([
                'shipment_number' => $shipmentNumber,
                'order_number' => $data['order_number'] ?? null,
                'marketplace' => $data['marketplace'] ?? null,
                'warehouse_id' => $data['warehouse_id'],
                'status' => Shipment::STATUS_PENDING,
                'carrier' => $data['carrier'] ?? null,
                'tracking_number' => $data['tracking_number'] ?? null,
                'shipping_method' => $data['shipping_method'] ?? null,
                'shipping_cost' => $data['shipping_cost'] ?? 0,
                'currency' => $data['currency'] ?? 'USD',
                'recipient_name' => $data['recipient_name'] ?? null,
                'recipient_address' => $data['recipient_address'] ?? null,
                'recipient_phone' => $data['recipient_phone'] ?? null,
                'remark' => $data['remark'] ?? null,
                'created_by' => $operatorId,
            ]);

            // 创建发货单明细并创建销售出库流水
            foreach ($data['items'] as $itemData) {
                $qtyShipped = $itemData['qty_shipped'];

                // 创建明细
                ShipmentItem::create([
                    'shipment_id' => $shipment->id,
                    'sku_id' => $itemData['sku_id'],
                    'qty_ordered' => $itemData['qty_ordered'] ?? $qtyShipped,
                    'qty_shipped' => $qtyShipped,
                    'unit_price' => $itemData['unit_price'] ?? 0,
                    'currency' => $data['currency'] ?? 'USD',
                    'subtotal' => $qtyShipped * ($itemData['unit_price'] ?? 0),
                ]);

                // 自动创建销售出库流水（数量为负数）
                if ($qtyShipped > 0) {
                    $this->inventoryMovementService->recordSalesShipment(
                        skuId: $itemData['sku_id'],
                        warehouseId: $data['warehouse_id'],
                        quantity: -$qtyShipped, // 负数表示出库
                        referenceType: 'Shipment',
                        referenceId: $shipment->id,
                        referenceNumber: $shipmentNumber,
                        remark: "发货单 {$shipmentNumber} 销售出库",
                        operatorId: $operatorId
                    );
                }
            }

            // 写审计日志
            $this->writeAuditLog('Shipping', 'CREATE', 'Shipment', $shipmentNumber, [
                'after' => $shipment->toArray(),
            ], $operatorId);

            return $shipment->load(['warehouse', 'items.sku'])->toArray();
        });
    }

    /**
     * 更新发货单
     */
    public function update(int $id, array $data, ?int $operatorId = null): array
    {
        $shipment = Shipment::find($id);
        if (!$shipment) {
            throw new BusinessException('Shipment not found', 404, 404);
        }

        // 只有待处理状态可以编辑
        if ($shipment->status !== Shipment::STATUS_PENDING) {
            throw new BusinessException('Only pending shipments can be updated', 400, 400);
        }

        $beforeData = $shipment->toArray();

        // 更新发货单基本信息
        $updateData = [];
        foreach (['order_number', 'marketplace', 'carrier', 'tracking_number', 'shipping_method', 'shipping_cost', 'recipient_name', 'recipient_address', 'recipient_phone', 'remark'] as $field) {
            if (isset($data[$field])) {
                $updateData[$field] = $data[$field];
            }
        }
        $updateData['updated_by'] = $operatorId;

        $shipment->update($updateData);
        $shipment->refresh();

        // 写审计日志
        $this->writeAuditLog('Shipping', 'UPDATE', 'Shipment', $shipment->shipment_number ?? (string) $id, [
            'before' => $beforeData,
            'after' => $shipment->toArray(),
        ], $operatorId);

        return $shipment->load(['warehouse', 'items.sku'])->toArray();
    }

    /**
     * 标记发货（PENDING/PROCESSING → SHIPPED）
     */
    public function markShipped(int $id, ?int $operatorId = null): array
    {
        $shipment = Shipment::find($id);
        if (!$shipment) {
            throw new BusinessException('Shipment not found', 404, 404);
        }

        if (!in_array($shipment->status, [Shipment::STATUS_PENDING, Shipment::STATUS_PROCESSING])) {
            throw new BusinessException('Only pending or processing shipments can be marked as shipped', 400, 400);
        }

        $beforeStatus = $shipment->status;
        $shipment->update([
            'status' => Shipment::STATUS_SHIPPED,
            'shipped_at' => date('Y-m-d H:i:s'),
            'updated_by' => $operatorId,
        ]);

        // 写审计日志
        $this->writeAuditLog('Shipping', 'MARK_SHIPPED', 'Shipment', $shipment->shipment_number ?? (string) $id, [
            'before' => ['status' => $beforeStatus],
            'after' => ['status' => Shipment::STATUS_SHIPPED],
        ], $operatorId);

        return $shipment->load(['warehouse', 'items.sku'])->toArray();
    }

    /**
     * 标记签收（SHIPPED → DELIVERED）
     */
    public function markDelivered(int $id, ?int $operatorId = null): array
    {
        $shipment = Shipment::find($id);
        if (!$shipment) {
            throw new BusinessException('Shipment not found', 404, 404);
        }

        if ($shipment->status !== Shipment::STATUS_SHIPPED) {
            throw new BusinessException('Only shipped shipments can be marked as delivered', 400, 400);
        }

        $beforeStatus = $shipment->status;
        $shipment->update([
            'status' => Shipment::STATUS_DELIVERED,
            'delivered_at' => date('Y-m-d H:i:s'),
            'updated_by' => $operatorId,
        ]);

        // 写审计日志
        $this->writeAuditLog('Shipping', 'MARK_DELIVERED', 'Shipment', $shipment->shipment_number ?? (string) $id, [
            'before' => ['status' => $beforeStatus],
            'after' => ['status' => Shipment::STATUS_DELIVERED],
        ], $operatorId);

        return $shipment->load(['warehouse', 'items.sku'])->toArray();
    }

    /**
     * 取消发货单（→ CANCELLED）
     * 注意：取消后需要手动恢复库存
     */
    public function cancel(int $id, ?int $operatorId = null): array
    {
        $shipment = Shipment::find($id);
        if (!$shipment) {
            throw new BusinessException('Shipment not found', 404, 404);
        }

        if (in_array($shipment->status, [Shipment::STATUS_DELIVERED, Shipment::STATUS_CANCELLED])) {
            throw new BusinessException('Delivered or cancelled shipments cannot be cancelled', 400, 400);
        }

        $beforeStatus = $shipment->status;
        $shipment->update([
            'status' => Shipment::STATUS_CANCELLED,
            'updated_by' => $operatorId,
        ]);

        // 写审计日志
        $this->writeAuditLog('Shipping', 'CANCEL', 'Shipment', $shipment->shipment_number ?? (string) $id, [
            'before' => ['status' => $beforeStatus],
            'after' => ['status' => Shipment::STATUS_CANCELLED],
        ], $operatorId);

        return $shipment->load(['warehouse', 'items.sku'])->toArray();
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
