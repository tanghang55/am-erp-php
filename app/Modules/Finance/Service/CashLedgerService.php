<?php

declare(strict_types=1);

namespace App\Modules\Finance\Service;

use App\Identity\Service\AuditLogService;
use App\Modules\Finance\Model\CashLedger;
use Hyperf\DbConnection\Db;
use Hyperf\Context\Context;
use Hyperf\Context\ApplicationContext;

/**
 * 现金流水服务
 */
class CashLedgerService
{
    /**
     * 获取流水列表（分页）
     */
    public function getList(array $params): array
    {
        $query = CashLedger::query();

        // 筛选：流水类型
        if (!empty($params['ledger_type'])) {
            $query->where('ledger_type', $params['ledger_type']);
        }

        // 筛选：类别
        if (!empty($params['category'])) {
            $query->where('category', $params['category']);
        }

        // 筛选：关键词（描述）
        if (!empty($params['keyword'])) {
            $query->where('description', 'like', '%' . $params['keyword'] . '%');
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
        $ledger = CashLedger::find($id);
        return $ledger ? $ledger->toArray() : null;
    }

    /**
     * 创建流水
     */
    public function create(array $data): array
    {
        $traceId = $this->generateTraceId();
        $userId = $this->getCurrentUserId();

        $ledger = CashLedger::create([
            'trace_id' => $traceId,
            'ledger_type' => $data['ledger_type'],
            'category' => $data['category'],
            'amount' => $data['amount'],
            'currency' => $data['currency'] ?? 'CNY',
            'reference_type' => $data['reference_type'] ?? null,
            'reference_id' => $data['reference_id'] ?? null,
            'description' => $data['description'] ?? null,
            'occurred_at' => $data['occurred_at'] ?? date('Y-m-d H:i:s'),
            'created_by' => $userId,
        ]);

        $this->writeAuditLog('Finance', 'CREATE', 'cash_ledger', (string) $ledger->id, [
            'after' => $ledger->toArray(),
        ], $userId, $traceId);

        return $ledger->toArray();
    }

    /**
     * 更新流水
     */
    public function update(int $id, array $data): bool
    {
        $ledger = CashLedger::find($id);
        if (!$ledger) {
            return false;
        }

        $updateData = [];
        $allowedFields = ['ledger_type', 'category', 'amount', 'currency', 'reference_type', 'reference_id', 'description', 'occurred_at'];

        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $updateData[$field] = $data[$field];
            }
        }

        if (empty($updateData)) {
            return true;
        }

        $beforeData = $ledger->toArray();
        $result = $ledger->update($updateData);

        if ($result) {
            $ledger->refresh();
            $this->writeAuditLog('Finance', 'UPDATE', 'cash_ledger', (string) $id, [
                'before' => $beforeData,
                'after' => $ledger->toArray(),
            ], $this->getCurrentUserId());
        }

        return $result;
    }

    /**
     * 删除流水
     */
    public function delete(int $id): bool
    {
        $ledger = CashLedger::find($id);
        if (!$ledger) {
            return false;
        }

        $beforeData = $ledger->toArray();
        $result = $ledger->delete();

        if ($result) {
            $this->writeAuditLog('Finance', 'DELETE', 'cash_ledger', (string) $id, [
                'before' => $beforeData,
            ], $this->getCurrentUserId());
        }

        return $result;
    }

    /**
     * 获取汇总统计
     */
    public function getSummary(array $params): array
    {
        $query = CashLedger::query();

        // 应用日期筛选
        if (!empty($params['date_from'])) {
            $query->where('occurred_at', '>=', $params['date_from']);
        }
        if (!empty($params['date_to'])) {
            $query->where('occurred_at', '<=', $params['date_to']);
        }

        // 统计收入和支出
        $summary = $query->selectRaw('
            ledger_type,
            SUM(amount) as total_amount,
            COUNT(*) as count
        ')
            ->groupBy('ledger_type')
            ->get()
            ->keyBy('ledger_type')
            ->toArray();

        $income = $summary[CashLedger::LEDGER_TYPE_INCOME] ?? ['total_amount' => 0, 'count' => 0];
        $expense = $summary[CashLedger::LEDGER_TYPE_EXPENSE] ?? ['total_amount' => 0, 'count' => 0];

        return [
            'total_income' => (float)$income['total_amount'],
            'income_count' => (int)$income['count'],
            'total_expense' => (float)$expense['total_amount'],
            'expense_count' => (int)$expense['count'],
            'net_profit' => (float)$income['total_amount'] - (float)$expense['total_amount'],
        ];
    }

    /**
     * 按类别统计
     */
    public function getSummaryByCategory(array $params): array
    {
        $query = CashLedger::query();

        // 应用日期筛选
        if (!empty($params['date_from'])) {
            $query->where('occurred_at', '>=', $params['date_from']);
        }
        if (!empty($params['date_to'])) {
            $query->where('occurred_at', '<=', $params['date_to']);
        }

        $summary = $query->selectRaw('
            ledger_type,
            category,
            SUM(amount) as total_amount,
            COUNT(*) as count
        ')
            ->groupBy('ledger_type', 'category')
            ->orderBy('ledger_type')
            ->orderBy('total_amount', 'desc')
            ->get()
            ->toArray();

        return $summary;
    }

    /**
     * 生成追踪ID
     */
    private function generateTraceId(): string
    {
        return 'CASH-' . date('YmdHis') . '-' . substr(md5(uniqid()), 0, 8);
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
