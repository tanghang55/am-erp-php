<?php

declare(strict_types=1);

namespace App\Modules\System\Model;

use Hyperf\DbConnection\Model\Model;

/**
 * 系统配置模型
 */
class Setting extends Model
{
    /**
     * The table associated with the model.
     */
    protected ?string $table = 'settings';

    /**
     * The attributes that are mass assignable.
     */
    protected array $fillable = [
        'scope_type',
        'scope_id',
        'setting_key',
        'setting_type',
        'value',
        'description',
        'created_by',
        'updated_by',
    ];

    /**
     * The attributes that should be cast to native types.
     */
    protected array $casts = [
        'id' => 'integer',
        'scope_id' => 'integer',
        'created_by' => 'integer',
        'updated_by' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public const SCOPE_GLOBAL = 'GLOBAL';
    public const SCOPE_SITE = 'SITE';
    public const SCOPE_LISTING = 'LISTING';
    public const SCOPE_SKU = 'SKU';

    public const SCOPE_TYPES = [
        self::SCOPE_GLOBAL,
        self::SCOPE_SITE,
        self::SCOPE_LISTING,
        self::SCOPE_SKU,
    ];

    public const TYPE_SYSTEM = 'SYSTEM';
    public const TYPE_CUSTOM = 'CUSTOM';

    public const TYPES = [
        self::TYPE_SYSTEM,
        self::TYPE_CUSTOM,
    ];
}
