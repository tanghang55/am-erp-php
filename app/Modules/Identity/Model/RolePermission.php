<?php

declare(strict_types=1);

namespace App\Identity\Model;

use Hyperf\DbConnection\Model\Model;

/**
 * @property int $id ID
 * @property int $role_id 角色ID
 * @property int $permission_id 权限ID
 * @property \\Carbon\\Carbon $created_at 创建时间
 * @property \\Carbon\\Carbon $updated_at 更新时间
 */
class RolePermission extends Model
{
    /**
     * The table associated with the model.
     */
    protected ?string $table = 'role_permissions';

    /**
     * The attributes that are mass assignable.
     */
    protected array $fillable = ['id', 'role_id', 'permission_id', 'created_at', 'updated_at'];

    /**
     * The attributes that should be cast to native types.
     */
    protected array $casts = ['id' => 'integer', 'role_id' => 'integer', 'permission_id' => 'integer', 'created_at' => 'datetime', 'updated_at' => 'datetime'];
}



