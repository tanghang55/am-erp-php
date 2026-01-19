<?php

declare(strict_types=1);

namespace App\Shipping\Model;

use App\Catalog\Model\Sku;
use Hyperf\DbConnection\Model\Model;

/**
 * @property int $id 发货单明细ID
 * @property int $shipment_id 发货单ID
 * @property int $sku_id SKU ID
 * @property int $qty_ordered 订单数量
 * @property int $qty_shipped 发货数量
 * @property string $unit_price 单价
 * @property string $currency 币种
 * @property string $subtotal 小计金额
 * @property \Carbon\Carbon $created_at 创建时间
 * @property \Carbon\Carbon $updated_at 更新时间
 */
class ShipmentItem extends Model
{
    /**
     * The table associated with the model.
     */
    protected ?string $table = 'shipment_items';

    /**
     * The attributes that are mass assignable.
     */
    protected array $fillable = [
        'shipment_id',
        'sku_id',
        'qty_ordered',
        'qty_shipped',
        'unit_price',
        'currency',
        'subtotal',
    ];

    /**
     * The attributes that should be cast to native types.
     */
    protected array $casts = [
        'id' => 'integer',
        'shipment_id' => 'integer',
        'sku_id' => 'integer',
        'qty_ordered' => 'integer',
        'qty_shipped' => 'integer',
        'unit_price' => 'decimal:4',
        'subtotal' => 'decimal:4',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * 关联发货单
     */
    public function shipment()
    {
        return $this->belongsTo(Shipment::class, 'shipment_id', 'id');
    }

    /**
     * 关联SKU
     */
    public function sku()
    {
        return $this->belongsTo(Sku::class, 'sku_id', 'id');
    }
}
