<?php

declare(strict_types=1);

namespace App\Identity\Model;

use Hyperf\DbConnection\Model\Model;

/**
 * @property int $id 角色ID
 * @property string $name 角色名称（ADMIN/OPERATOR/VIEWER）
 * @property string $display_name 显示名称
 * @property string $description 角色说明
 * @property \\Carbon\\Carbon $created_at 创建时间
 * @property \\Carbon\\Carbon $updated_at 更新时间
 */
class Role extends Model
{
    /**
     * The table associated with the model.
     */
    protected ?string $table = 'roles';

    /**
     * The attributes that are mass assignable.
     */
    protected array $fillable = ['id', 'name', 'display_name', 'description', 'created_at', 'updated_at'];

    /**
     * The attributes that should be cast to native types.
     */
    protected array $casts = ['id' => 'integer', 'created_at' => 'datetime', 'updated_at' => 'datetime'];
}



