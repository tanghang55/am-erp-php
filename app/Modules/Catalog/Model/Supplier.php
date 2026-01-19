<?php

declare(strict_types=1);

namespace App\Catalog\Model;

use Hyperf\DbConnection\Model\Model;

/**
 * @property int $id 供应商ID
 * @property string $name 供应商名称
 * @property string $contact_person 联系人姓名
 * @property string $phone 联系电话
 * @property string $email 邮箱
 * @property string $address 地址
 * @property string $status 状态：ACTIVE=启用 DISABLED=禁用
 * @property string $remark 备注
 * @property \Carbon\Carbon $created_at 创建时间
 * @property \Carbon\Carbon $updated_at 更新时间
 */
class Supplier extends Model
{
    /**
     * The table associated with the model.
     */
    protected ?string $table = 'suppliers';

    /**
     * The attributes that are mass assignable.
     */
    protected array $fillable = ['id', 'name', 'contact_person', 'phone', 'email', 'address', 'status', 'remark', 'created_at', 'updated_at'];

    /**
     * The attributes that should be cast to native types.
     */
    protected array $casts = ['id' => 'integer', 'created_at' => 'datetime', 'updated_at' => 'datetime'];
}


