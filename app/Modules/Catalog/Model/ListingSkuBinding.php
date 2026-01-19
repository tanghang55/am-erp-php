<?php

declare(strict_types=1);

namespace App\Catalog\Model;

use Hyperf\DbConnection\Model\Model;

/**
 * @property int $id 绑定ID
 * @property int $listing_id 父体ID
 * @property int $sku_id SKU ID
 * @property int $is_main_sku 是否主力SKU（1=是 0=否）
 * @property \Carbon\Carbon $created_at 创建时间
 * @property \Carbon\Carbon $updated_at 更新时间
 */
class ListingSkuBinding extends Model
{
    /**
     * The table associated with the model.
     */
    protected ?string $table = 'listing_sku_bindings';

    /**
     * The attributes that are mass assignable.
     */
    protected array $fillable = ['id', 'listing_id', 'sku_id', 'is_main_sku', 'created_at', 'updated_at'];

    /**
     * The attributes that should be cast to native types.
     */
    protected array $casts = ['id' => 'integer', 'listing_id' => 'integer', 'sku_id' => 'integer', 'is_main_sku' => 'integer', 'created_at' => 'datetime', 'updated_at' => 'datetime'];
}


