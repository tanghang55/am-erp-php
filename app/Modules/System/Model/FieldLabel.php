<?php

declare(strict_types=1);

namespace App\Modules\System\Model;

use Hyperf\DbConnection\Model\Model;

class FieldLabel extends Model
{
    protected ?string $table = 'field_labels';

    protected array $fillable = [
        'label_key',
        'labels',
        'created_at',
        'updated_at',
    ];

    protected array $casts = [
        'id' => 'integer',
        'labels' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function getLabel(string $locale): ?string
    {
        $labels = $this->labels ?? [];
        if (isset($labels[$locale])) {
            return (string) $labels[$locale];
        }
        if (isset($labels['zh-CN'])) {
            return (string) $labels['zh-CN'];
        }
        if (!empty($labels)) {
            return (string) reset($labels);
        }
        return null;
    }
}
