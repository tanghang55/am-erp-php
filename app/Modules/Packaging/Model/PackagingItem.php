<?php

declare(strict_types=1);

namespace App\Modules\Packaging\Model;

use Hyperf\DbConnection\Model\Model;

/**
 * 包装材料主数据模型
 */
class PackagingItem extends Model
{
    /**
     * 表名
     */
    protected ?string $table = 'packaging_items';

    /**
     * 可批量赋值的属性
     */
    protected array $fillable = [
        'trace_id',
        'item_code',
        'item_name',
        'category',
        'specification',
        'unit_cost',
        'currency',
        'unit',
        'quantity_on_hand',
        'reorder_point',
        'reorder_quantity',
        'supplier_name',
        'supplier_contact',
        'status',
        'notes',
        'created_by',
    ];

    /**
     * 属性类型转换
     */
    protected array $casts = [
        'id' => 'integer',
        'unit_cost' => 'decimal:4',
        'quantity_on_hand' => 'decimal:4',
        'reorder_point' => 'decimal:4',
        'reorder_quantity' => 'decimal:4',
        'created_by' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // ============================================================================
    // 常量定义
    // ============================================================================

    /**
     * 包装类别
     */
    public const CATEGORY_BOX = 'BOX';                 // 纸箱
    public const CATEGORY_BAG = 'BAG';                 // 包装袋
    public const CATEGORY_TAPE = 'TAPE';               // 胶带
    public const CATEGORY_LABEL = 'LABEL';             // 标签
    public const CATEGORY_BUBBLE_WRAP = 'BUBBLE_WRAP'; // 气泡膜
    public const CATEGORY_FILLER = 'FILLER';           // 填充物
    public const CATEGORY_OTHER = 'OTHER';             // 其他

    /**
     * 状态
     */
    public const STATUS_ACTIVE = 'ACTIVE';     // 启用
    public const STATUS_INACTIVE = 'INACTIVE'; // 停用

    /**
     * 单位
     */
    public const UNIT_PCS = 'PCS';       // 个
    public const UNIT_ROLL = 'ROLL';     // 卷
    public const UNIT_METER = 'METER';   // 米
    public const UNIT_KG = 'KG';         // 千克
    public const UNIT_BOX = 'BOX';       // 箱
}
