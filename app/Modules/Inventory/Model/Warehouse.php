<?php

declare(strict_types=1);

namespace App\Inventory\Model;

use Hyperf\DbConnection\Model\Model;

/**
 * @property int $id 仓库ID
 * @property string $code 仓库代码（唯一标识）
 * @property string $name 仓库名称
 * @property string $type 仓库类型 FBA|THIRD_PARTY|OWN
 * @property string $country 国家代码
 * @property string $address 仓库地址
 * @property string $contact_person 联系人
 * @property string $contact_phone 联系电话
 * @property string $contact_email 联系邮箱
 * @property string $status 仓库状态 ACTIVE|INACTIVE|CLOSED
 * @property string $remark 备注
 * @property int $created_by 创建人
 * @property int $updated_by 更新人
 * @property \Carbon\Carbon $created_at 创建时间
 * @property \Carbon\Carbon $updated_at 更新时间
 */
class Warehouse extends Model
{
    /**
     * The table associated with the model.
     */
    protected ?string $table = 'warehouses';

    /**
     * The attributes that are mass assignable.
     */
    protected array $fillable = [
        'code',
        'name',
        'type',
        'country',
        'address',
        'contact_person',
        'contact_phone',
        'contact_email',
        'status',
        'remark',
        'created_by',
        'updated_by',
    ];

    /**
     * The attributes that should be cast to native types.
     */
    protected array $casts = [
        'id' => 'integer',
        'created_by' => 'integer',
        'updated_by' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get inventory balances for this warehouse
     */
    public function inventoryBalances()
    {
        return $this->hasMany(InventoryBalance::class, 'warehouse_id', 'id');
    }

    /**
     * Get inventory movements for this warehouse
     */
    public function inventoryMovements()
    {
        return $this->hasMany(InventoryMovement::class, 'warehouse_id', 'id');
    }
}
