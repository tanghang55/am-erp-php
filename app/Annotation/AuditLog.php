<?php

declare(strict_types=1);

namespace App\Annotation;

use Hyperf\Di\Annotation\AbstractAnnotation;

#[\Attribute(\Attribute::TARGET_METHOD)]
class AuditLog extends AbstractAnnotation
{
    public function __construct(
        public string $module,
        public string $action,
        public string $entityType,
        public ?string $model = null,
        public ?string $entityId = null,
        public ?string $userId = null,
        public bool $captureBefore = true,
        public bool $captureAfter = true,
        public bool $onlyOnSuccess = true,
        public bool $useResultAsAfter = false
    ) {
    }
}
