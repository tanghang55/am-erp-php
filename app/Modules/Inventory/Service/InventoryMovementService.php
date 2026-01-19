<?php

declare(strict_types=1);

namespace App\Inventory\Service;

use App\Common\Exception\BusinessException;
use App\Inventory\Model\InventoryBalance;
use App\Inventory\Model\InventoryMovement;
use App\Inventory\Model\Warehouse;
use App\Identity\Service\AuditLogService;
use App\Catalog\Model\Sku;
use Hyperf\DbConnection\Db;
use Hyperf\Stringable\Str;
use Hyperf\Context\ApplicationContext;

class InventoryMovementService
{
    /**
     * 获取流水列表（带分页和筛选）
     */
    public function list(int $page, int $pageSize, array $filters = []): array
    {
        $query = InventoryMovement::query();

        // 筛选条件
        if (isset($filters['sku_id'])) {
            $query->where('sku_id', $filters['sku_id']);
        }

        if (isset($filters['warehouse_id'])) {
            $query->where('warehouse_id', $filters['warehouse_id']);
        }

        if (isset($filters['movement_type'])) {
            $query->where('movement_type', $filters['movement_type']);
        }

        if (isset($filters['date_from'])) {
            $query->where('operated_at', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $query->where('operated_at', '<=', $filters['date_to']);
        }

        $total = $query->count();
        $movements = $query->with(['sku', 'warehouse', 'operator'])
            ->orderBy('operated_at', 'desc')
            ->offset(($page - 1) * $pageSize)
            ->limit($pageSize)
            ->get();

        return [
            'total' => $total,
            'page' => $page,
            'page_size' => $pageSize,
            'data' => $movements,
        ];
    }

    /**
     * 获取流水详情
     */
    public function getDetail(int $id): array
    {
        $movement = InventoryMovement::with(['sku', 'warehouse', 'operator'])->find($id);
        if (!$movement) {
            throw new BusinessException('Movement not found', 404, 404);
        }
        return $movement->toArray();
    }

    /**
     * 记录采购入库
     */
    public function recordPurchaseReceipt(array $data, ?int $operatorId = null): array
    {
        $data['movement_type'] = InventoryMovement::MOVEMENT_TYPE_PURCHASE_RECEIPT;
        $data['operator_id'] = $operatorId;

        // 确保数量为正数
        if ($data['quantity'] <= 0) {
            throw new BusinessException('Purchase receipt quantity must be positive', 400, 400);
        }

        return $this->recordMovement($data, Str::uuid()->toString());
    }

    /**
     * 记录销售出库
     */
    public function recordSalesShipment(array $data, ?int $operatorId = null): array
    {
        $data['movement_type'] = InventoryMovement::MOVEMENT_TYPE_SALES_SHIPMENT;
        $data['operator_id'] = $operatorId;

        // 将数量转为负数（出库）
        $data['quantity'] = -abs($data['quantity']);

        return $this->recordMovement($data, Str::uuid()->toString());
    }

    /**
     * 记录盘点调整
     */
    public function recordStockTakeAdjustment(array $data, ?int $operatorId = null): array
    {
        $data['movement_type'] = InventoryMovement::MOVEMENT_TYPE_STOCK_TAKE_ADJUSTMENT;
        $data['operator_id'] = $operatorId;

        if (!isset($data['remark']) || empty($data['remark'])) {
            throw new BusinessException('Stock take adjustment requires remark', 400, 400);
        }

        return $this->recordMovement($data, Str::uuid()->toString());
    }

    /**
     * 记录手工调整
     */
    public function recordManualAdjustment(array $data, ?int $operatorId = null): array
    {
        $data['movement_type'] = InventoryMovement::MOVEMENT_TYPE_MANUAL_ADJUSTMENT;
        $data['operator_id'] = $operatorId;

        if (!isset($data['remark']) || empty($data['remark'])) {
            throw new BusinessException('Manual adjustment requires remark', 400, 400);
        }

        return $this->recordMovement($data, Str::uuid()->toString());
    }

    /**
     * 记录损坏报损
     */
    public function recordDamageWriteOff(array $data, ?int $operatorId = null): array
    {
        $data['movement_type'] = InventoryMovement::MOVEMENT_TYPE_DAMAGE_WRITE_OFF;
        $data['operator_id'] = $operatorId;

        // 确保数量为正数（将从可用转到损坏）
        $data['quantity'] = abs($data['quantity']);

        return $this->recordMovement($data, Str::uuid()->toString());
    }

    /**
     * 记录退货入库
     */
    public function recordReturnReceipt(array $data, ?int $operatorId = null): array
    {
        $data['movement_type'] = InventoryMovement::MOVEMENT_TYPE_RETURN_RECEIPT;
        $data['operator_id'] = $operatorId;

        // 确保数量为正数
        if ($data['quantity'] <= 0) {
            throw new BusinessException('Return receipt quantity must be positive', 400, 400);
        }

        return $this->recordMovement($data, Str::uuid()->toString());
    }

    /**
     * 记录仓库调拨
     * 创建两条流水记录：调出和调入
     */
    public function recordTransfer(array $data, ?int $operatorId = null): array
    {
        // 验证参数
        if (!isset($data['from_warehouse_id']) || !isset($data['to_warehouse_id'])) {
            throw new BusinessException('Transfer requires from_warehouse_id and to_warehouse_id', 400, 400);
        }

        if ($data['from_warehouse_id'] === $data['to_warehouse_id']) {
            throw new BusinessException('Cannot transfer to the same warehouse', 400, 400);
        }

        if (!isset($data['quantity']) || $data['quantity'] <= 0) {
            throw new BusinessException('Transfer quantity must be positive', 400, 400);
        }

        // 验证两个仓库都是 ACTIVE
        $fromWarehouse = Warehouse::find($data['from_warehouse_id']);
        $toWarehouse = Warehouse::find($data['to_warehouse_id']);

        if (!$fromWarehouse || $fromWarehouse->status !== 'ACTIVE') {
            throw new BusinessException('From warehouse must be active', 400, 400);
        }

        if (!$toWarehouse || $toWarehouse->status !== 'ACTIVE') {
            throw new BusinessException('To warehouse must be active', 400, 400);
        }

        // 共享同一个 trace_id
        $traceId = Str::uuid()->toString();

        // 在事务中创建两条流水
        return Db::transaction(function () use ($data, $operatorId, $traceId) {
            // 调出流水
            $outData = [
                'sku_id' => $data['sku_id'],
                'warehouse_id' => $data['from_warehouse_id'],
                'movement_type' => InventoryMovement::MOVEMENT_TYPE_TRANSFER_OUT,
                'quantity' => -$data['quantity'], // 负数
                'reference_type' => $data['reference_type'] ?? 'Transfer',
                'reference_number' => $data['reference_number'] ?? null,
                'unit_cost' => $data['unit_cost'] ?? null,
                'remark' => $data['remark'] ?? "Transfer to warehouse {$data['to_warehouse_id']}",
                'operator_id' => $operatorId,
            ];
            $outMovement = $this->recordMovement($outData, $traceId);

            // 调入流水
            $inData = [
                'sku_id' => $data['sku_id'],
                'warehouse_id' => $data['to_warehouse_id'],
                'movement_type' => InventoryMovement::MOVEMENT_TYPE_TRANSFER_IN,
                'quantity' => $data['quantity'], // 正数
                'reference_type' => $data['reference_type'] ?? 'Transfer',
                'reference_number' => $data['reference_number'] ?? null,
                'unit_cost' => $data['unit_cost'] ?? null,
                'remark' => $data['remark'] ?? "Transfer from warehouse {$data['from_warehouse_id']}",
                'operator_id' => $operatorId,
            ];
            $inMovement = $this->recordMovement($inData, $traceId);

            return [
                'transfer_out' => $outMovement,
                'transfer_in' => $inMovement,
            ];
        });
    }

    /**
     * 核心方法：记录流水并更新余额
     * 在事务中执行，使用行锁防止并发问题
     */
    private function recordMovement(array $data, string $traceId): array
    {
        return Db::transaction(function () use ($data, $traceId) {
            // 1. 验证仓库状态
            $warehouse = Warehouse::find($data['warehouse_id']);
            if (!$warehouse) {
                throw new BusinessException('Warehouse not found', 404, 404);
            }
            if ($warehouse->status !== 'ACTIVE') {
                throw new BusinessException('Warehouse is not active', 400, 400);
            }

            // 2. 锁定并获取当前余额（防止并发）
            $balance = InventoryBalance::where('sku_id', $data['sku_id'])
                ->where('warehouse_id', $data['warehouse_id'])
                ->lockForUpdate()
                ->first();

            if (!$balance) {
                // 首次变动，创建余额记录
                $balance = InventoryBalance::create([
                    'sku_id' => $data['sku_id'],
                    'warehouse_id' => $data['warehouse_id'],
                    'available_quantity' => 0,
                    'reserved_quantity' => 0,
                    'damaged_quantity' => 0,
                ]);
            }

            // 3. 业务验证
            $this->validateMovement($data['movement_type'], $balance, $data['quantity']);

            // 4. 计算新余额
            $newBalance = $this->calculateNewBalance($balance, $data);

            // 5. 计算成本
            $unitCost = $data['unit_cost'] ?? null;
            $totalCost = null;
            if ($unitCost !== null) {
                $totalCost = bcmul((string) $unitCost, (string) abs($data['quantity']), 4);
            }

            // 6. 创建流水记录（含 before/after 快照）
            $movement = InventoryMovement::create([
                'trace_id' => $traceId,
                'sku_id' => $data['sku_id'],
                'warehouse_id' => $data['warehouse_id'],
                'movement_type' => $data['movement_type'],
                'reference_type' => $data['reference_type'] ?? null,
                'reference_id' => $data['reference_id'] ?? null,
                'reference_number' => $data['reference_number'] ?? null,
                'quantity' => $data['quantity'],
                'before_available' => $balance->available_quantity,
                'after_available' => $newBalance['available_quantity'],
                'before_reserved' => $balance->reserved_quantity,
                'after_reserved' => $newBalance['reserved_quantity'],
                'before_damaged' => $balance->damaged_quantity,
                'after_damaged' => $newBalance['damaged_quantity'],
                'unit_cost' => $unitCost,
                'total_cost' => $totalCost,
                'remark' => $data['remark'] ?? null,
                'operator_id' => $data['operator_id'] ?? null,
                'operated_at' => $data['operated_at'] ?? now(),
            ]);

            // 7. 更新余额
            $balance->update([
                'available_quantity' => $newBalance['available_quantity'],
                'reserved_quantity' => $newBalance['reserved_quantity'],
                'damaged_quantity' => $newBalance['damaged_quantity'],
                'last_movement_at' => $movement->operated_at,
            ]);

            // 8. 写入审计日志
            $sku = Sku::find($data['sku_id']);
            $this->writeAuditLog('Inventory', 'MOVEMENT', 'InventoryMovement', (string) $movement->id, [
                'movement_type' => $data['movement_type'],
                'sku_id' => $data['sku_id'],
                'sku' => $sku?->seller_sku,
                'warehouse_id' => $data['warehouse_id'],
                'quantity' => $data['quantity'],
                'before' => [
                    'available' => $balance->available_quantity,
                    'reserved' => $balance->reserved_quantity,
                    'damaged' => $balance->damaged_quantity,
                ],
                'after' => $newBalance,
            ], $data['operator_id'] ?? null, $traceId);

            return $movement->load(['sku', 'warehouse', 'operator'])->toArray();
        });
    }

    /**
     * 验证流水操作是否允许
     */
    private function validateMovement(string $movementType, InventoryBalance $balance, int $quantity): void
    {
        // 出库类型需要检查是否有足够的可用库存
        $outboundTypes = [
            InventoryMovement::MOVEMENT_TYPE_SALES_SHIPMENT,
            InventoryMovement::MOVEMENT_TYPE_TRANSFER_OUT,
        ];

        if (in_array($movementType, $outboundTypes) && $quantity < 0) {
            $requiredQty = abs($quantity);
            if ($balance->available_quantity < $requiredQty) {
                throw new BusinessException(
                    "Insufficient available quantity. Required: {$requiredQty}, Available: {$balance->available_quantity}",
                    400,
                    400
                );
            }
        }

        // 损坏报损需要检查可用库存
        if ($movementType === InventoryMovement::MOVEMENT_TYPE_DAMAGE_WRITE_OFF) {
            if ($balance->available_quantity < $quantity) {
                throw new BusinessException(
                    "Insufficient available quantity for damage write-off. Required: {$quantity}, Available: {$balance->available_quantity}",
                    400,
                    400
                );
            }
        }
    }

    /**
     * 计算新余额
     */
    private function calculateNewBalance(InventoryBalance $balance, array $data): array
    {
        $newBalance = [
            'available_quantity' => $balance->available_quantity,
            'reserved_quantity' => $balance->reserved_quantity,
            'damaged_quantity' => $balance->damaged_quantity,
        ];

        switch ($data['movement_type']) {
            case InventoryMovement::MOVEMENT_TYPE_PURCHASE_RECEIPT:
            case InventoryMovement::MOVEMENT_TYPE_RETURN_RECEIPT:
            case InventoryMovement::MOVEMENT_TYPE_TRANSFER_IN:
                // 入库：增加可用数量
                $newBalance['available_quantity'] += $data['quantity'];
                break;

            case InventoryMovement::MOVEMENT_TYPE_SALES_SHIPMENT:
            case InventoryMovement::MOVEMENT_TYPE_TRANSFER_OUT:
                // 出库：减少可用数量（quantity 已是负数）
                $newBalance['available_quantity'] += $data['quantity'];
                break;

            case InventoryMovement::MOVEMENT_TYPE_DAMAGE_WRITE_OFF:
                // 损坏报损：从可用转到损坏
                $qty = abs($data['quantity']);
                $newBalance['available_quantity'] -= $qty;
                $newBalance['damaged_quantity'] += $qty;
                break;

            case InventoryMovement::MOVEMENT_TYPE_STOCK_TAKE_ADJUSTMENT:
            case InventoryMovement::MOVEMENT_TYPE_MANUAL_ADJUSTMENT:
                // 调整：直接调整可用数量
                $newBalance['available_quantity'] += $data['quantity'];
                break;
        }

        // 确保不会出现负库存
        if ($newBalance['available_quantity'] < 0) {
            throw new BusinessException(
                'Available quantity cannot be negative after this operation',
                400,
                400
            );
        }

        if ($newBalance['reserved_quantity'] < 0) {
            throw new BusinessException(
                'Reserved quantity cannot be negative after this operation',
                400,
                400
            );
        }

        if ($newBalance['damaged_quantity'] < 0) {
            throw new BusinessException(
                'Damaged quantity cannot be negative after this operation',
                400,
                400
            );
        }

        return $newBalance;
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
