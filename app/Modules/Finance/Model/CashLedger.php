<?php

declare(strict_types=1);

namespace App\Modules\Finance\Model;

use Hyperf\DbConnection\Model\Model;

/**
 * 现金流水模型
 */
class CashLedger extends Model
{
    /**
     * 表名
     */
    protected ?string $table = 'cash_ledger';

    /**
     * 可批量赋值的属性
     */
    protected array $fillable = [
        'trace_id',
        'ledger_type',
        'category',
        'amount',
        'currency',
        'reference_type',
        'reference_id',
        'description',
        'occurred_at',
        'created_by',
    ];

    /**
     * 属性类型转换
     */
    protected array $casts = [
        'id' => 'integer',
        'amount' => 'decimal:2',
        'reference_id' => 'integer',
        'created_by' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'occurred_at' => 'datetime',
    ];

    // ============================================================================
    // 常量定义
    // ============================================================================

    /**
     * 流水类型
     */
    public const LEDGER_TYPE_INCOME = 'INCOME';   // 收入
    public const LEDGER_TYPE_EXPENSE = 'EXPENSE'; // 支出

    /**
     * 流水类别
     */
    public const CATEGORY_SALES_REVENUE = 'SALES_REVENUE';     // 销售收入
    public const CATEGORY_PURCHASE_COST = 'PURCHASE_COST';     // 采购成本
    public const CATEGORY_SHIPPING_FEE = 'SHIPPING_FEE';       // 运费
    public const CATEGORY_PACKAGING_COST = 'PACKAGING_COST';   // 包装成本
    public const CATEGORY_OTHER_INCOME = 'OTHER_INCOME';       // 其他收入
    public const CATEGORY_OTHER_EXPENSE = 'OTHER_EXPENSE';     // 其他支出

    /**
     * 关联单据类型
     */
    public const REFERENCE_TYPE_PURCHASE_ORDER = 'PURCHASE_ORDER'; // 采购订单
    public const REFERENCE_TYPE_SHIPMENT = 'SHIPMENT';             // 发货单
    public const REFERENCE_TYPE_MANUAL = 'MANUAL';                 // 手工录入
}
