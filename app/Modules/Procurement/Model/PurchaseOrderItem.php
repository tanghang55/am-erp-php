<?php

declare(strict_types=1);

namespace App\Procurement\Model;

use App\Catalog\Model\Sku;
use Hyperf\DbConnection\Model\Model;

/**
 * @property int $id 采购单明细ID
 * @property int $purchase_order_id 采购单ID
 * @property int $sku_id SKU ID
 * @property int $qty_ordered 采购数量
 * @property int $qty_received 到货数量
 * @property string $unit_cost 单价
 * @property string $currency 币种
 * @property string $subtotal 小计金额
 * @property \Carbon\Carbon $created_at 创建时间
 * @property \Carbon\Carbon $updated_at 更新时间
 */
class PurchaseOrderItem extends Model
{
    /**
     * The table associated with the model.
     */
    protected ?string $table = 'purchase_order_items';

    /**
     * The attributes that are mass assignable.
     */
    protected array $fillable = [
        'purchase_order_id',
        'sku_id',
        'qty_ordered',
        'qty_received',
        'unit_cost',
        'currency',
        'subtotal',
    ];

    /**
     * The attributes that should be cast to native types.
     */
    protected array $casts = [
        'id' => 'integer',
        'purchase_order_id' => 'integer',
        'sku_id' => 'integer',
        'qty_ordered' => 'integer',
        'qty_received' => 'integer',
        'unit_cost' => 'decimal:4',
        'subtotal' => 'decimal:4',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * 关联采购单
     */
    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_order_id', 'id');
    }

    /**
     * 关联SKU
     */
    public function sku()
    {
        return $this->belongsTo(Sku::class, 'sku_id', 'id');
    }
}
