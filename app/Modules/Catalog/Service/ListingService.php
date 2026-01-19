<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Service;

use App\Catalog\Model\Listing;
use App\Identity\Service\AuditLogService;
use Hyperf\Context\ApplicationContext;

class ListingService
{
    public function getList(array $params): array
    {
        $query = Listing::query();

        if (!empty($params['keyword'])) {
            $query->where(function ($q) use ($params) {
                $q->where('title', 'like', '%' . $params['keyword'] . '%')
                    ->orWhere('parent_asin', 'like', '%' . $params['keyword'] . '%');
            });
        }

        if (!empty($params['marketplace'])) {
            $query->where('marketplace', $params['marketplace']);
        }

        $page = (int)($params['page'] ?? 1);
        $pageSize = (int)($params['page_size'] ?? 20);

        $total = $query->count();
        $items = $query->orderBy('id', 'desc')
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

    public function getById(int $id): ?array
    {
        $listing = Listing::find($id);
        return $listing ? $listing->toArray() : null;
    }

    public function create(array $data, ?int $operatorId = null): array
    {
        $listing = Listing::create($data);
        $this->writeAuditLog('Catalog', 'CREATE', 'Listing', (string) ($listing->parent_asin ?? $listing->id), [
            'after' => $listing->toArray(),
        ], $operatorId);
        return $listing->toArray();
    }

    public function update(int $id, array $data, ?int $operatorId = null): bool
    {
        $listing = Listing::find($id);
        if (!$listing) {
            return false;
        }
        $beforeData = $listing->toArray();
        $result = $listing->update($data);
        if ($result) {
            $listing->refresh();
            $this->writeAuditLog('Catalog', 'UPDATE', 'Listing', (string) ($listing->parent_asin ?? $id), [
                'before' => $beforeData,
                'after' => $listing->toArray(),
            ], $operatorId);
        }
        return $result;
    }

    public function delete(int $id, ?int $operatorId = null): bool
    {
        $listing = Listing::find($id);
        if (!$listing) {
            return false;
        }
        $beforeData = $listing->toArray();
        $result = $listing->delete();
        if ($result) {
            $this->writeAuditLog('Catalog', 'DELETE', 'Listing', (string) ($beforeData['parent_asin'] ?? $id), [
                'before' => $beforeData,
            ], $operatorId);
        }
        return $result;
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
