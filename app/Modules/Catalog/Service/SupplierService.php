<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Service;

use App\Annotation\AuditLog;
use App\Catalog\Model\Supplier;

class SupplierService
{
    public function getList(array $params): array
    {
        $query = Supplier::query();

        if (!empty($params['keyword'])) {
            $query->where(function ($q) use ($params) {
                $q->where('name', 'like', '%' . $params['keyword'] . '%')
                    ->orWhere('contact_person', 'like', '%' . $params['keyword'] . '%');
            });
        }

        if (!empty($params['status'])) {
            $query->where('status', $params['status']);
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
        $supplier = Supplier::find($id);
        return $supplier ? $supplier->toArray() : null;
    }

    #[AuditLog(
        module: 'Catalog',
        action: 'CREATE',
        entityType: 'Supplier',
        model: Supplier::class,
        entityId: 'result.id',
        userId: 'arg.operatorId',
        captureBefore: false,
        captureAfter: true
    )]
    public function create(array $data, ?int $operatorId = null): array
    {
        $supplier = Supplier::create($data);
        return $supplier->toArray();
    }

    #[AuditLog(
        module: 'Catalog',
        action: 'UPDATE',
        entityType: 'Supplier',
        model: Supplier::class,
        entityId: 'arg.id',
        userId: 'arg.operatorId',
        captureBefore: true,
        captureAfter: true
    )]
    public function update(int $id, array $data, ?int $operatorId = null): bool
    {
        $supplier = Supplier::find($id);
        if (!$supplier) {
            return false;
        }
        return $supplier->update($data);
    }

    #[AuditLog(
        module: 'Catalog',
        action: 'DELETE',
        entityType: 'Supplier',
        model: Supplier::class,
        entityId: 'arg.id',
        userId: 'arg.operatorId',
        captureBefore: true,
        captureAfter: false
    )]
    public function delete(int $id, ?int $operatorId = null): bool
    {
        $supplier = Supplier::find($id);
        if (!$supplier) {
            return false;
        }
        return $supplier->delete();
    }
}
