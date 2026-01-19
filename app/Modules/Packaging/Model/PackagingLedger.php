<?php

declare(strict_types=1);

namespace App\Modules\Packaging\Model;

use Hyperf\DbConnection\Model\Model;

/**
 * 包装材料流水模型
 */
class PackagingLedger extends Model
{
    /**
     * 表名
     */
    protected ?string $table = 'packaging_ledger';

    /**
     * 可批量赋值的属性
     */
    protected array $fillable = [
        'trace_id',
        'packaging_item_id',
        'transaction_type',
        'quantity',
        'unit_cost',
        'quantity_before',
        'quantity_after',
        'reference_type',
        'reference_id',
        'occurred_at',
        'notes',
        'created_by',
    ];

    /**
     * 属性类型转换
     */
    protected array $casts = [
        'id' => 'integer',
        'packaging_item_id' => 'integer',
        'quantity' => 'decimal:4',
        'unit_cost' => 'decimal:4',
        'total_cost' => 'decimal:2',
        'quantity_before' => 'decimal:4',
        'quantity_after' => 'decimal:4',
        'reference_id' => 'integer',
        'created_by' => 'integer',
        'created_at' => 'datetime',
        'occurred_at' => 'datetime',
    ];

    /**
     * 禁用 updated_at 自动维护（该表只有 created_at）
     */
    public const UPDATED_AT = null;

    // ============================================================================
    // 常量定义
    // ============================================================================

    /**
     * 流水类型
     */
    public const TYPE_IN = 'IN';               // 入库
    public const TYPE_OUT = 'OUT';             // 出库
    public const TYPE_ADJUSTMENT = 'ADJUSTMENT'; // 调整

    /**
     * 关联单据类型
     */
    public const REFERENCE_TYPE_SHIPMENT = 'SHIPMENT';           // 发货单
    public const REFERENCE_TYPE_PURCHASE_ORDER = 'PURCHASE_ORDER'; // 采购单
    public const REFERENCE_TYPE_MANUAL = 'MANUAL';               // 手工调整

    // ============================================================================
    // 关联关系
    // ============================================================================

    /**
     * 关联包装物料
     */
    public function packagingItem()
    {
        return $this->belongsTo(PackagingItem::class, 'packaging_item_id');
    }
}
