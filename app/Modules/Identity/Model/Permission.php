<?php

declare(strict_types=1);

namespace App\Identity\Model;

use Hyperf\DbConnection\Model\Model;

/**
 * @property int $id 权限ID
 * @property string $name 权限名称（英文标识，如 user.create）
 * @property string $display_name 权限显示名称
 * @property string $module 所属模块（users/catalog/inventory/procurement等）
 * @property string $description 权限描述
 * @property \\Carbon\\Carbon $created_at 创建时间
 * @property \\Carbon\\Carbon $updated_at 更新时间
 */
class Permission extends Model
{
    /**
     * The table associated with the model.
     */
    protected ?string $table = 'permissions';

    /**
     * The attributes that are mass assignable.
     */
    protected array $fillable = ['id', 'name', 'display_name', 'module', 'description', 'created_at', 'updated_at'];

    /**
     * The attributes that should be cast to native types.
     */
    protected array $casts = ['id' => 'integer', 'created_at' => 'datetime', 'updated_at' => 'datetime'];
}



