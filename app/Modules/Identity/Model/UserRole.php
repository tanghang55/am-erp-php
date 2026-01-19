<?php

declare(strict_types=1);

namespace App\Identity\Model;

use Hyperf\DbConnection\Model\Model;

/**
 * @property int $id 关联ID
 * @property int $user_id 用户ID
 * @property int $role_id 角色ID
 * @property \\Carbon\\Carbon $created_at 创建时间
 * @property \\Carbon\\Carbon $updated_at 更新时间
 */
class UserRole extends Model
{
    /**
     * The table associated with the model.
     */
    protected ?string $table = 'user_roles';

    /**
     * The attributes that are mass assignable.
     */
    protected array $fillable = ['id', 'user_id', 'role_id', 'created_at', 'updated_at'];

    /**
     * The attributes that should be cast to native types.
     */
    protected array $casts = ['id' => 'integer', 'user_id' => 'integer', 'role_id' => 'integer', 'created_at' => 'datetime', 'updated_at' => 'datetime'];
}



