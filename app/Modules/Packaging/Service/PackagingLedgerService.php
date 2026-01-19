<?php

declare(strict_types=1);

namespace App\Modules\Packaging\Service;

use App\Identity\Service\AuditLogService;
use App\Modules\Packaging\Model\PackagingItem;
use App\Modules\Packaging\Model\PackagingLedger;
use Hyperf\DbConnection\Db;
use Hyperf\Context\ApplicationContext;

/**
 * 包装材料流水服务
 */
class PackagingLedgerService
{
    public function __construct(
        private PackagingItemService $packagingItemService
    ) {}

    /**
     * 获取流水列表（分页）
     */
    public function getList(array $params): array
    {
        $query = PackagingLedger::query()
            ->with('packagingItem:id,item_code,item_name,category,unit');

        // 筛选：包装物料
        if (!empty($params['packaging_item_id'])) {
            $query->where('packaging_item_id', $params['packaging_item_id']);
        }

        // 筛选：流水类型
        if (!empty($params['transaction_type'])) {
            $query->where('transaction_type', $params['transaction_type']);
        }

        // 筛选：日期范围
        if (!empty($params['date_from'])) {
            $query->where('occurred_at', '>=', $params['date_from']);
        }
        if (!empty($params['date_to'])) {
            $query->where('occurred_at', '<=', $params['date_to']);
        }

        // 筛选：关联单据
        if (!empty($params['reference_type'])) {
            $query->where('reference_type', $params['reference_type']);
        }
        if (!empty($params['reference_id'])) {
            $query->where('reference_id', $params['reference_id']);
        }

        // 分页
        $page = (int)($params['page'] ?? 1);
        $pageSize = (int)($params['page_size'] ?? 20);

        $total = $query->count();
        $items = $query->orderBy('occurred_at', 'desc')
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
     * 获取流水详情
     */
    public function getById(int $id): ?array
    {
        $ledger = PackagingLedger::with('packagingItem')->find($id);
        return $ledger ? $ledger->toArray() : null;
    }

    /**
     * 创建流水（入库）
     */
    public function createInbound(array $data): array
    {
        return $this->createTransaction($data, PackagingLedger::TYPE_IN);
    }

    /**
     * 创建流水（出库）
     */
    public function createOutbound(array $data): array
    {
        return $this->createTransaction($data, PackagingLedger::TYPE_OUT);
    }

    /**
     * 创建流水（调整）
     */
    public function createAdjustment(array $data): array
    {
        return $this->createTransaction($data, PackagingLedger::TYPE_ADJUSTMENT);
    }

    /**
     * 创建流水（通用方法）
     */
    private function createTransaction(array $data, string $type): array
    {
        $traceId = $this->generateTraceId();
        $userId = $this->getCurrentUserId();

        Db::beginTransaction();
        try {
            // 获取包装物料并锁定
            $item = PackagingItem::where('id', $data['packaging_item_id'])
                ->lockForUpdate()
                ->first();

            if (!$item) {
                throw new \RuntimeException('包装材料不存在');
            }

            // 计算数量（出库为负数）
            $quantity = abs($data['quantity']);
            if ($type === PackagingLedger::TYPE_OUT) {
                $quantity = -$quantity;
            } elseif ($type === PackagingLedger::TYPE_ADJUSTMENT) {
                // 调整可以为正或负
                $quantity = $data['quantity'];
            }

            // 计算操作后库存
            $quantityBefore = $item->quantity_on_hand;
            $quantityAfter = $quantityBefore + $quantity;

            if ($quantityAfter < 0) {
                throw new \RuntimeException('库存不足，无法出库');
            }

            // 创建流水记录
            $ledger = PackagingLedger::create([
                'trace_id' => $traceId,
                'packaging_item_id' => $data['packaging_item_id'],
                'transaction_type' => $type,
                'quantity' => $quantity,
                'unit_cost' => $data['unit_cost'] ?? $item->unit_cost,
                'quantity_before' => $quantityBefore,
                'quantity_after' => $quantityAfter,
                'reference_type' => $data['reference_type'] ?? null,
                'reference_id' => $data['reference_id'] ?? null,
                'occurred_at' => $data['occurred_at'] ?? date('Y-m-d H:i:s'),
                'notes' => $data['notes'] ?? null,
                'created_by' => $userId,
            ]);

            // 更新库存
            $item->update(['quantity_on_hand' => $quantityAfter]);

            Db::commit();

            $this->writeAuditLog('Packaging', 'CREATE', 'packaging_ledger', (string) $ledger->id, [
                'after' => $ledger->toArray(),
            ], $userId, $traceId);

            return $ledger->fresh(['packagingItem'])->toArray();
        } catch (\Exception $e) {
            Db::rollBack();
            throw $e;
        }
    }

    /**
     * 按包装物料统计使用情况
     */
    public function getUsageSummary(array $params): array
    {
        $query = PackagingLedger::query()
            ->join('packaging_items', 'packaging_ledger.packaging_item_id', '=', 'packaging_items.id');

        // 应用日期筛选
        if (!empty($params['date_from'])) {
            $query->where('packaging_ledger.occurred_at', '>=', $params['date_from']);
        }
        if (!empty($params['date_to'])) {
            $query->where('packaging_ledger.occurred_at', '<=', $params['date_to']);
        }

        $summary = $query->selectRaw('
            packaging_items.id,
            packaging_items.item_code,
            packaging_items.item_name,
            packaging_items.category,
            SUM(CASE WHEN packaging_ledger.transaction_type = "IN" THEN packaging_ledger.quantity ELSE 0 END) as total_in,
            SUM(CASE WHEN packaging_ledger.transaction_type = "OUT" THEN ABS(packaging_ledger.quantity) ELSE 0 END) as total_out,
            SUM(CASE WHEN packaging_ledger.transaction_type = "OUT" THEN packaging_ledger.total_cost ELSE 0 END) as total_cost
        ')
            ->groupBy('packaging_items.id', 'packaging_items.item_code', 'packaging_items.item_name', 'packaging_items.category')
            ->orderBy('total_out', 'desc')
            ->get()
            ->toArray();

        return $summary;
    }

    /**
     * 生成追踪ID
     */
    private function generateTraceId(): string
    {
        return 'PKG-LED-' . date('YmdHis') . '-' . substr(md5(uniqid()), 0, 8);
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
