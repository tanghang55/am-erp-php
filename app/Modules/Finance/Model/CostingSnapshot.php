<?php

declare(strict_types=1);

namespace App\Modules\Finance\Model;

use Hyperf\DbConnection\Model\Model;

/**
 * 成本快照模型
 */
class CostingSnapshot extends Model
{
    /**
     * 表名
     */
    protected ?string $table = 'costing_snapshots';

    /**
     * 可批量赋值的属性
     */
    protected array $fillable = [
        'trace_id',
        'sku_id',
        'cost_type',
        'unit_cost',
        'currency',
        'effective_from',
        'effective_to',
        'notes',
        'created_by',
    ];

    /**
     * 属性类型转换
     */
    protected array $casts = [
        'id' => 'integer',
        'sku_id' => 'integer',
        'unit_cost' => 'decimal:4',
        'created_by' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'effective_from' => 'datetime',
        'effective_to' => 'datetime',
    ];

    // ============================================================================
    // 常量定义
    // ============================================================================

    /**
     * 成本类型
     */
    public const COST_TYPE_PURCHASE = 'PURCHASE'; // 采购成本
    public const COST_TYPE_LANDED = 'LANDED';     // 到岸成本（含运费等）
    public const COST_TYPE_AVERAGE = 'AVERAGE';   // 平均成本
}
