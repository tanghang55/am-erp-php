<?php

declare(strict_types=1);

namespace App\Shipping\Model;

use App\Inventory\Model\Warehouse;
use Hyperf\DbConnection\Model\Model;

/**
 * @property int $id 发货单ID
 * @property string $shipment_number 发货单号
 * @property string $order_number 订单号
 * @property string $marketplace 站点
 * @property int $warehouse_id 出库仓库ID
 * @property string $status 状态
 * @property string $carrier 物流承运商
 * @property string $tracking_number 物流追踪号
 * @property string $shipping_method 发货方式
 * @property string $shipping_cost 运费
 * @property string $currency 币种
 * @property string $recipient_name 收件人姓名
 * @property string $recipient_address 收件人地址
 * @property string $recipient_phone 收件人电话
 * @property string $shipped_at 发货时间
 * @property string $delivered_at 签收时间
 * @property string $remark 备注
 * @property int $created_by 创建人
 * @property int $updated_by 更新人
 * @property \Carbon\Carbon $created_at 创建时间
 * @property \Carbon\Carbon $updated_at 更新时间
 */
class Shipment extends Model
{
    /**
     * 发货单状态常量
     */
    public const STATUS_PENDING = 'PENDING';           // 待处理
    public const STATUS_PROCESSING = 'PROCESSING';     // 处理中
    public const STATUS_SHIPPED = 'SHIPPED';           // 已发货
    public const STATUS_DELIVERED = 'DELIVERED';       // 已签收
    public const STATUS_CANCELLED = 'CANCELLED';       // 已取消

    /**
     * The table associated with the model.
     */
    protected ?string $table = 'shipments';

    /**
     * The attributes that are mass assignable.
     */
    protected array $fillable = [
        'shipment_number',
        'order_number',
        'marketplace',
        'warehouse_id',
        'status',
        'carrier',
        'tracking_number',
        'shipping_method',
        'shipping_cost',
        'currency',
        'recipient_name',
        'recipient_address',
        'recipient_phone',
        'shipped_at',
        'delivered_at',
        'remark',
        'created_by',
        'updated_by',
    ];

    /**
     * The attributes that should be cast to native types.
     */
    protected array $casts = [
        'id' => 'integer',
        'warehouse_id' => 'integer',
        'shipping_cost' => 'decimal:4',
        'created_by' => 'integer',
        'updated_by' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * 关联仓库
     */
    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id', 'id');
    }

    /**
     * 关联发货单明细
     */
    public function items()
    {
        return $this->hasMany(ShipmentItem::class, 'shipment_id', 'id');
    }

    /**
     * 生成发货单号
     */
    public static function generateShipmentNumber(): string
    {
        return 'SH-' . date('Ymd') . '-' . str_pad((string) (self::whereDate('created_at', date('Y-m-d'))->count() + 1), 4, '0', STR_PAD_LEFT);
    }
}
