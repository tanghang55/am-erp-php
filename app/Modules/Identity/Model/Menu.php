<?php

declare(strict_types=1);

namespace App\Identity\Model;

use Hyperf\DbConnection\Model\Model;

/**
 * @property int $id 菜单ID
 * @property int $parent_id 父菜单ID（NULL为顶级菜单）
 * @property string $name 菜单标识（英文）
 * @property string $title 菜单标题
 * @property string $title_en 菜单英文标题
 * @property string $path 路由路径
 * @property string $icon 图标名称
 * @property int $sort_order 排序（越小越靠前）
 * @property string $permission_name 所需权限（为空表示不需要权限）
 * @property string $status 状态
 * @property \\Carbon\\Carbon $created_at 创建时间
 * @property \\Carbon\\Carbon $updated_at 更新时间
 */
class Menu extends Model
{
    /**
     * The table associated with the model.
     */
    protected ?string $table = 'menus';

    /**
     * The attributes that are mass assignable.
     */
    protected array $fillable = ['id', 'parent_id', 'name', 'title', 'title_en', 'path', 'icon', 'sort_order', 'permission_name', 'status', 'created_at', 'updated_at'];

    /**
     * The attributes that should be cast to native types.
     */
    protected array $casts = ['id' => 'integer', 'parent_id' => 'integer', 'sort_order' => 'integer', 'created_at' => 'datetime', 'updated_at' => 'datetime'];
}


