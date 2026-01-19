<?php

declare(strict_types=1);

namespace App\Catalog\Service;

use App\Annotation\AuditLog;
use App\Common\Exception\BusinessException;
use App\Catalog\Model\Sku;

class SkuService
{
    /**
     * 获取SKU列表（带分页和筛选）
     */
    public function list(int $page, int $pageSize, array $filters = []): array
    {
        $query = Sku::query();

        // 筛选条件
        if (isset($filters['marketplace'])) {
            $query->where('marketplace', $filters['marketplace']);
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['supplier_id'])) {
            $query->where('supplier_id', $filters['supplier_id']);
        }

        if (isset($filters['keyword'])) {
            $keyword = $filters['keyword'];
            $query->where(function ($q) use ($keyword) {
                $q->where('seller_sku', 'like', "%{$keyword}%")
                    ->orWhere('asin', 'like', "%{$keyword}%")
                    ->orWhere('title', 'like', "%{$keyword}%");
            });
        }

        $total = $query->count();
        $skus = $query->with('supplier')
            ->orderBy('id', 'desc')
            ->offset(($page - 1) * $pageSize)
            ->limit($pageSize)
            ->get();

        return [
            'total' => $total,
            'page' => $page,
            'page_size' => $pageSize,
            'data' => $skus,
        ];
    }

    /**
     * 获取SKU详情
     */
    public function getDetail(int $id): array
    {
        $sku = Sku::with('supplier')->find($id);
        if (!$sku) {
            throw new BusinessException('SKU not found', 404, 404);
        }
        return $sku->toArray();
    }

    /**
     * 创建SKU
     */
    #[AuditLog(
        module: 'Catalog',
        action: 'CREATE',
        entityType: 'SKU',
        model: Sku::class,
        entityId: 'result.id',
        userId: 'arg.operatorId',
        captureBefore: false,
        captureAfter: true
    )]
    public function create(array $data, ?int $operatorId = null): array
    {
        // 业务校验：检查seller_sku是否重复
        $exists = Sku::where('seller_sku', $data['seller_sku'])
            ->where('marketplace', $data['marketplace'])
            ->exists();

        if ($exists) {
            throw new BusinessException('Seller SKU already exists in this marketplace', 400, 400);
        }

        // 创建SKU
        $sku = Sku::create($data);

        return $sku->load('supplier')->toArray();
    }

    /**
     * 更新SKU
     */
    #[AuditLog(
        module: 'Catalog',
        action: 'UPDATE',
        entityType: 'SKU',
        model: Sku::class,
        entityId: 'arg.id',
        userId: 'arg.operatorId',
        captureBefore: true,
        captureAfter: true
    )]
    public function update(int $id, array $data, ?int $operatorId = null): array
    {
        $sku = Sku::find($id);
        if (!$sku) {
            throw new BusinessException('SKU not found', 404, 404);
        }

        $sku->update($data);
        $sku->refresh();

        return $sku->load('supplier')->toArray();
    }

    /**
     * 删除SKU（软删除：改状态为DISCONTINUED）
     */
    #[AuditLog(
        module: 'Catalog',
        action: 'DELETE',
        entityType: 'SKU',
        model: Sku::class,
        entityId: 'arg.id',
        userId: 'arg.operatorId',
        captureBefore: true,
        captureAfter: false
    )]
    public function delete(int $id, ?int $operatorId = null): array
    {
        $sku = Sku::find($id);
        if (!$sku) {
            throw new BusinessException('SKU not found', 404, 404);
        }

        $sku->update(['status' => 'DISCONTINUED']);

        return ['message' => 'SKU deleted successfully'];
    }

    /**
     * 根据Listing ID获取关联的SKU列表
     */
    public function getSkusByListingId(int $listingId): array
    {
        return Sku::query()
            ->join('listing_sku_bindings', 'skus.id', '=', 'listing_sku_bindings.sku_id')
            ->where('listing_sku_bindings.listing_id', $listingId)
            ->select('skus.*', 'listing_sku_bindings.is_main_sku')
            ->get()
            ->toArray();
    }

    /**
     * 添加SKU图片
     */
    #[AuditLog(
        module: 'Catalog',
        action: 'UPDATE',
        entityType: 'SKU_IMAGE',
        model: Sku::class,
        entityId: 'arg.id',
        userId: 'arg.operatorId',
        captureBefore: true,
        captureAfter: true
    )]
    public function addImage(int $id, string $imageUrl, ?int $operatorId = null): array
    {
        $sku = Sku::find($id);
        if (!$sku) {
            throw new BusinessException('SKU not found', 404, 404);
        }

        // 获取当前图片数组
        $images = $sku->images ?: [];

        // 检查是否已达到上限（最多10张）
        if (count($images) >= 10) {
            throw new BusinessException('Maximum 10 images allowed per SKU', 400, 400);
        }

        // 检查图片是否已存在
        if (in_array($imageUrl, $images)) {
            throw new BusinessException('Image already exists', 400, 400);
        }

        // 添加图片
        $images[] = $imageUrl;

        // 如果是第一张图片，同时设置为主图
        if (count($images) === 1) {
            $sku->update([
                'images' => $images,
                'image_url' => $imageUrl
            ]);
        } else {
            $sku->update(['images' => $images]);
        }

        $sku->refresh();

        return $sku->toArray();
    }

    /**
     * 删除SKU图片
     */
    #[AuditLog(
        module: 'Catalog',
        action: 'UPDATE',
        entityType: 'SKU_IMAGE',
        model: Sku::class,
        entityId: 'arg.id',
        userId: 'arg.operatorId',
        captureBefore: true,
        captureAfter: true
    )]
    public function removeImage(int $id, string $imageUrl, ?int $operatorId = null): array
    {
        $sku = Sku::find($id);
        if (!$sku) {
            throw new BusinessException('SKU not found', 404, 404);
        }

        // 获取当前图片数组
        $images = $sku->images ?: [];

        // 查找图片索引
        $index = array_search($imageUrl, $images);
        if ($index === false) {
            throw new BusinessException('Image not found', 404, 404);
        }

        // 删除图片
        array_splice($images, $index, 1);
        $images = array_values($images); // 重新索引

        // 更新数据库
        $updateData = ['images' => $images];

        // 如果删除的是主图，更新主图为第一张图片（如果有）
        if ($sku->image_url === $imageUrl) {
            $updateData['image_url'] = !empty($images) ? $images[0] : null;
        }

        $sku->update($updateData);

        $sku->refresh();

        return $sku->toArray();
    }

    /**
     * 设置主图
     */
    #[AuditLog(
        module: 'Catalog',
        action: 'UPDATE',
        entityType: 'SKU_IMAGE',
        model: Sku::class,
        entityId: 'arg.id',
        userId: 'arg.operatorId',
        captureBefore: true,
        captureAfter: true
    )]
    public function setPrimaryImage(int $id, string $imageUrl, ?int $operatorId = null): array
    {
        $sku = Sku::find($id);
        if (!$sku) {
            throw new BusinessException('SKU not found', 404, 404);
        }

        // 获取当前图片数组
        $images = $sku->images ?: [];

        // 检查图片是否存在
        if (!in_array($imageUrl, $images)) {
            throw new BusinessException('Image not found in SKU images', 404, 404);
        }

        // 将指定图片移到数组第一位
        $index = array_search($imageUrl, $images);
        if ($index !== 0) {
            array_splice($images, $index, 1);
            array_unshift($images, $imageUrl);
        }

        // 更新数据库
        $sku->update([
            'images' => $images,
            'image_url' => $imageUrl
        ]);

        $sku->refresh();

        return $sku->toArray();
    }
}
