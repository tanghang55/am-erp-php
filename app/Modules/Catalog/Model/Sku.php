<?php

declare(strict_types=1);

namespace App\Catalog\Model;

use Hyperf\DbConnection\Model\Model;

/**
 * @property int $id SKU ID
 * @property string $seller_sku Seller SKU（卖家SKU）
 * @property string $asin ASIN（子体）
 * @property string $title SKU标题
 * @property string $fnsku FNSKU（亚马逊物流SKU）
 * @property string $marketplace 站点
 * @property int $supplier_id 供应商ID
 * @property string $unit_cost 单位成本（美元）
 * @property string $weight 重量（千克）
 * @property string $dimensions 尺寸（长x宽x高 cm）
 * @property string $status 状态
 * @property string $image_url 主图链接
 * @property array $images 产品图片数组（最多10张）
 * @property string $remark 备注
 * @property \Carbon\Carbon $created_at 创建时间
 * @property \Carbon\Carbon $updated_at 更新时间
 */
class Sku extends Model
{
    /**
     * The table associated with the model.
     */
    protected ?string $table = 'skus';

    /**
     * 关联供应商
     */
    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id', 'id');
    }

    /**
     * The attributes that are mass assignable.
     */
    protected array $fillable = ['id', 'seller_sku', 'asin', 'title', 'fnsku', 'marketplace', 'supplier_id', 'unit_cost', 'weight', 'dimensions', 'status', 'image_url', 'images', 'remark', 'created_at', 'updated_at'];

    /**
     * The attributes that should be cast to native types.
     */
    protected array $casts = ['id' => 'integer', 'supplier_id' => 'integer', 'images' => 'array', 'created_at' => 'datetime', 'updated_at' => 'datetime'];
}


