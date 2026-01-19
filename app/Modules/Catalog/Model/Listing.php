<?php

declare(strict_types=1);

namespace App\Catalog\Model;

use Hyperf\DbConnection\Model\Model;

/**
 * @property int $id 父体ID
 * @property string $parent_asin Parent ASIN
 * @property string $title 产品标题
 * @property string $marketplace 站点
 * @property string $brand 品牌
 * @property string $category 类目
 * @property string $status 状态：ACTIVE=在售 INACTIVE=停售 DISCONTINUED=停产
 * @property string $image_url 主图链接
 * @property string $remark 备注
 * @property \Carbon\Carbon $created_at 创建时间
 * @property \Carbon\Carbon $updated_at 更新时间
 */
class Listing extends Model
{
    /**
     * The table associated with the model.
     */
    protected ?string $table = 'listings';

    /**
     * The attributes that are mass assignable.
     */
    protected array $fillable = ['id', 'parent_asin', 'title', 'marketplace', 'brand', 'category', 'status', 'image_url', 'remark', 'created_at', 'updated_at'];

    /**
     * The attributes that should be cast to native types.
     */
    protected array $casts = ['id' => 'integer', 'created_at' => 'datetime', 'updated_at' => 'datetime'];
}


