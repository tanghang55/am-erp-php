<?php

declare(strict_types=1);

namespace App\Procurement\Model;

use App\Catalog\Model\Supplier;
use Hyperf\DbConnection\Model\Model;

/**
 * @property int $id 采购单ID
 * @property string $po_number 采购单号
 * @property int $supplier_id 供应商ID
 * @property string $marketplace 站点
 * @property string $status 状态
 * @property string $currency 币种
 * @property string $total_amount 总金额
 * @property string $ordered_at 下单时间
 * @property string $shipped_at 发货时间
 * @property string $received_at 到货时间
 * @property string $remark 备注
 * @property int $created_by 创建人
 * @property int $updated_by 更新人
 * @property \Carbon\Carbon $created_at 创建时间
 * @property \Carbon\Carbon $updated_at 更新时间
 */
class PurchaseOrder extends Model
{
    /**
     * 采购单状态常量
     */
    public const STATUS_DRAFT = 'DRAFT';           // 草稿
    public const STATUS_ORDERED = 'ORDERED';       // 已下单
    public const STATUS_SHIPPED = 'SHIPPED';       // 已发货
    public const STATUS_RECEIVED = 'RECEIVED';     // 已收货
    public const STATUS_CLOSED = 'CLOSED';         // 已关闭

    /**
     * The table associated with the model.
     */
    protected ?string $table = 'purchase_orders';

    /**
     * The attributes that are mass assignable.
     */
    protected array $fillable = [
        'po_number',
        'supplier_id',
        'marketplace',
        'status',
        'currency',
        'total_amount',
        'ordered_at',
        'shipped_at',
        'received_at',
        'remark',
        'created_by',
        'updated_by',
    ];

    /**
     * The attributes that should be cast to native types.
     */
    protected array $casts = [
        'id' => 'integer',
        'supplier_id' => 'integer',
        'total_amount' => 'decimal:4',
        'created_by' => 'integer',
        'updated_by' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * 关联供应商
     */
    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id', 'id');
    }

    /**
     * 关联采购单明细
     */
    public function items()
    {
        return $this->hasMany(PurchaseOrderItem::class, 'purchase_order_id', 'id');
    }

    /**
     * 生成采购单号
     */
    public static function generatePoNumber(): string
    {
        return 'PO-' . date('Ymd') . '-' . str_pad((string) (self::whereDate('created_at', date('Y-m-d'))->count() + 1), 4, '0', STR_PAD_LEFT);
    }
}
