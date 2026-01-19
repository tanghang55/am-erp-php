<?php

declare(strict_types=1);

namespace App\Inventory\Model;

use App\Catalog\Model\Sku;
use App\Identity\Model\User;
use Hyperf\DbConnection\Model\Model;

/**
 * @property int $id 流水ID
 * @property string $trace_id 追踪ID
 * @property int $sku_id SKU ID
 * @property int $warehouse_id 仓库ID
 * @property string $movement_type 流水类型
 * @property string $reference_type 参考单据类型
 * @property int $reference_id 参考单据ID
 * @property string $reference_number 参考单据号
 * @property int $quantity 变动数量（正数=入库，负数=出库）
 * @property int $before_available 变动前可用数量
 * @property int $after_available 变动后可用数量
 * @property int $before_reserved 变动前预留数量
 * @property int $after_reserved 变动后预留数量
 * @property int $before_damaged 变动前损坏数量
 * @property int $after_damaged 变动后损坏数量
 * @property string $unit_cost 单位成本
 * @property string $total_cost 总成本
 * @property string $remark 备注
 * @property int $operator_id 操作人ID
 * @property \Carbon\Carbon $operated_at 操作时间
 * @property \Carbon\Carbon $created_at 创建时间
 * @property-read Sku $sku SKU关联
 * @property-read Warehouse $warehouse 仓库关联
 * @property-read User $operator 操作人关联
 */
class InventoryMovement extends Model
{
    // Movement types
    public const MOVEMENT_TYPE_PURCHASE_RECEIPT = 'PURCHASE_RECEIPT';       // 采购入库
    public const MOVEMENT_TYPE_SALES_SHIPMENT = 'SALES_SHIPMENT';          // 销售出库
    public const MOVEMENT_TYPE_STOCK_TAKE_ADJUSTMENT = 'STOCK_TAKE_ADJUSTMENT'; // 盘点调整
    public const MOVEMENT_TYPE_MANUAL_ADJUSTMENT = 'MANUAL_ADJUSTMENT';     // 手工调整
    public const MOVEMENT_TYPE_DAMAGE_WRITE_OFF = 'DAMAGE_WRITE_OFF';      // 损坏报损
    public const MOVEMENT_TYPE_RETURN_RECEIPT = 'RETURN_RECEIPT';          // 退货入库
    public const MOVEMENT_TYPE_TRANSFER_OUT = 'TRANSFER_OUT';              // 调拨出库
    public const MOVEMENT_TYPE_TRANSFER_IN = 'TRANSFER_IN';                // 调拨入库

    /**
     * The table associated with the model.
     */
    protected ?string $table = 'inventory_movements';

    /**
     * Indicates if the model should be timestamped.
     * This model only has created_at, no updated_at.
     */
    public const UPDATED_AT = null;

    /**
     * The attributes that are mass assignable.
     */
    protected array $fillable = [
        'trace_id',
        'sku_id',
        'warehouse_id',
        'movement_type',
        'reference_type',
        'reference_id',
        'reference_number',
        'quantity',
        'before_available',
        'after_available',
        'before_reserved',
        'after_reserved',
        'before_damaged',
        'after_damaged',
        'unit_cost',
        'total_cost',
        'remark',
        'operator_id',
        'operated_at',
    ];

    /**
     * The attributes that should be cast to native types.
     */
    protected array $casts = [
        'id' => 'integer',
        'sku_id' => 'integer',
        'warehouse_id' => 'integer',
        'reference_id' => 'integer',
        'quantity' => 'integer',
        'before_available' => 'integer',
        'after_available' => 'integer',
        'before_reserved' => 'integer',
        'after_reserved' => 'integer',
        'before_damaged' => 'integer',
        'after_damaged' => 'integer',
        'operator_id' => 'integer',
        'operated_at' => 'datetime',
        'created_at' => 'datetime',
    ];

    /**
     * Relation to SKU
     */
    public function sku()
    {
        return $this->belongsTo(Sku::class, 'sku_id', 'id');
    }

    /**
     * Relation to Warehouse
     */
    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id', 'id');
    }

    /**
     * Relation to Operator
     */
    public function operator()
    {
        return $this->belongsTo(User::class, 'operator_id', 'id');
    }
}
