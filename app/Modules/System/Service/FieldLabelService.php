<?php

declare(strict_types=1);

namespace App\Modules\System\Service;

use App\Modules\System\Model\FieldLabel;
use App\Identity\Service\AuditLogService;
use Hyperf\Context\ApplicationContext;

class FieldLabelService
{
    /**
     * 获取字段标签映射（key => label）
     */
    public function getLabels(string $locale): array
    {
        $records = FieldLabel::query()
            ->select(['label_key', 'labels'])
            ->get();

        $labels = [];
        foreach ($records as $record) {
            $label = $record->getLabel($locale);
            if ($label !== null && $label !== '') {
                $labels[strtoupper((string) $record->label_key)] = $label;
            }
        }

        return $labels;
    }

    /**
     * 管理端列表
     */
    public function listLabels(array $params): array
    {
        $keyword = trim((string) ($params['keyword'] ?? ''));
        $page = max(1, (int) ($params['page'] ?? 1));
        $pageSize = max(1, (int) ($params['page_size'] ?? 20));

        $query = FieldLabel::query()->orderBy('label_key', 'asc');
        if ($keyword !== '') {
            $query->where('label_key', 'like', '%' . strtoupper($keyword) . '%');
        }

        $total = $query->count();
        $items = $query
            ->forPage($page, $pageSize)
            ->get()
            ->toArray();

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'page_size' => $pageSize,
        ];
    }

    public function createLabel(array $data, ?int $operatorId = null): array
    {
        $labelKey = strtoupper(trim((string) ($data['label_key'] ?? '')));
        $labels = $data['labels'] ?? [];

        if ($labelKey === '') {
            throw new \RuntimeException('label_key is required');
        }

        if (!is_array($labels) || empty(array_filter($labels, fn ($value) => $value !== null && $value !== ''))) {
            throw new \RuntimeException('labels is required');
        }

        $record = FieldLabel::query()->where('label_key', $labelKey)->first();
        if ($record) {
            throw new \RuntimeException('label_key already exists');
        }

        $record = FieldLabel::create([
            'label_key' => $labelKey,
            'labels' => $labels,
        ]);

        $this->writeAuditLog('CREATE', (string) $record->id, [
            'after' => $record->toArray(),
        ], $operatorId);

        return $record->toArray();
    }

    public function updateLabel(int $id, array $data, ?int $operatorId = null): ?array
    {
        $record = FieldLabel::find($id);
        if (!$record) {
            return null;
        }

        $before = $record->toArray();
        $labels = $data['labels'] ?? null;

        if (!is_array($labels) || empty(array_filter($labels, fn ($value) => $value !== null && $value !== ''))) {
            throw new \RuntimeException('labels is required');
        }

        $record->labels = $labels;
        $record->save();

        $after = $record->toArray();
        $this->writeAuditLog('UPDATE', (string) $record->id, [
            'before' => $before,
            'after' => $after,
        ], $operatorId);

        return $after;
    }

    public function deleteLabel(int $id, ?int $operatorId = null): bool
    {
        $record = FieldLabel::find($id);
        if (!$record) {
            return false;
        }

        $before = $record->toArray();
        $record->delete();

        $this->writeAuditLog('DELETE', (string) $id, [
            'before' => $before,
        ], $operatorId);

        return true;
    }

    private function writeAuditLog(string $action, string $entityId, array $changes, ?int $userId = null): void
    {
        try {
            $service = ApplicationContext::getContainer()->get(AuditLogService::class);
            $service->record('System', $action, 'field_label', $entityId, $changes, $userId);
        } catch (\Throwable $e) {
            // 避免审计日志失败影响主流程
        }
    }
}
