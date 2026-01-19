<?php

declare(strict_types=1);

namespace App\Inventory\Model;

use App\Catalog\Model\Sku;
use Hyperf\DbConnection\Model\Model;

/**
 * @property int $id 库存余额ID
 * @property int $sku_id SKU ID
 * @property int $warehouse_id 仓库ID
 * @property int $available_quantity 可用数量
 * @property int $reserved_quantity 预留数量
 * @property int $damaged_quantity 损坏数量
 * @property int $total_quantity 总数量（生成列）
 * @property \Carbon\Carbon $last_movement_at 最后流水时间
 * @property \Carbon\Carbon $created_at 创建时间
 * @property \Carbon\Carbon $updated_at 更新时间
 * @property-read Sku $sku SKU关联
 * @property-read Warehouse $warehouse 仓库关联
 */
class InventoryBalance extends Model
{
    /**
     * The table associated with the model.
     */
    protected ?string $table = 'inventory_balances';

    /**
     * The attributes that are mass assignable.
     */
    protected array $fillable = [
        'sku_id',
        'warehouse_id',
        'available_quantity',
        'reserved_quantity',
        'damaged_quantity',
        'last_movement_at',
    ];

    /**
     * The attributes that should be cast to native types.
     */
    protected array $casts = [
        'id' => 'integer',
        'sku_id' => 'integer',
        'warehouse_id' => 'integer',
        'available_quantity' => 'integer',
        'reserved_quantity' => 'integer',
        'damaged_quantity' => 'integer',
        'total_quantity' => 'integer',
        'last_movement_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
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
}
