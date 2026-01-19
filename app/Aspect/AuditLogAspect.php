<?php

declare(strict_types=1);

namespace App\Aspect;

use App\Annotation\AuditLog;
use App\Identity\Service\AuditLogService;
use Hyperf\Contract\StdoutLoggerInterface;
use Hyperf\Di\Annotation\AnnotationCollector;
use Hyperf\Di\Annotation\Aspect;
use Hyperf\Di\Aop\AbstractAspect;
use Hyperf\Di\Aop\ProceedingJoinPoint;
use Hyperf\Context\ApplicationContext;

#[Aspect]
class AuditLogAspect extends AbstractAspect
{
    public array $annotations = [
        AuditLog::class,
    ];

    public function process(ProceedingJoinPoint $proceedingJoinPoint)
    {
        $metadata = $proceedingJoinPoint->getAnnotationMetadata();
        $annotation = $metadata->method[AuditLog::class] ?? null;
        $reflection = $proceedingJoinPoint->getReflectMethod();
        if (!$annotation instanceof AuditLog) {
            $collected = AnnotationCollector::getClassMethodAnnotation(
                $reflection->getDeclaringClass()->getName(),
                $reflection->getName()
            );
            $annotation = $collected[AuditLog::class] ?? null;
        }
        if (!$annotation instanceof AuditLog) {
            $attributes = $reflection->getAttributes(AuditLog::class);
            if (!empty($attributes)) {
                $annotation = $attributes[0]->newInstance();
            }
        }
        if (!$annotation instanceof AuditLog) {
            return $proceedingJoinPoint->process();
        }

        $namedArgs = $this->resolveNamedArguments($proceedingJoinPoint);
        $entityId = $this->resolveValue($annotation->entityId, $namedArgs, null);
        $userId = $this->resolveValue($annotation->userId, $namedArgs, null);

        $beforeData = null;
        if ($annotation->captureBefore && $annotation->model && $entityId !== null) {
            $beforeData = $this->fetchModelSnapshot($annotation->model, $entityId);
        }

        $result = $proceedingJoinPoint->process();

        if ($annotation->onlyOnSuccess && $this->isFailureResult($result)) {
            return $result;
        }

        $entityId = $this->resolveValue($annotation->entityId, $namedArgs, $result) ?? $entityId;

        $afterData = null;
        if ($annotation->captureAfter) {
            if ($annotation->useResultAsAfter && is_array($result)) {
                $afterData = $result;
            } elseif ($annotation->model && $entityId !== null) {
                $afterData = $this->fetchModelSnapshot($annotation->model, $entityId);
            }
        }

        $changes = [];
        if ($beforeData !== null) {
            $changes['before'] = $beforeData;
        }
        if ($afterData !== null) {
            $changes['after'] = $afterData;
        }

        if ($entityId !== null && $entityId !== '') {
            try {
                $service = ApplicationContext::getContainer()->get(AuditLogService::class);
                $service->record(
                    $annotation->module,
                    $annotation->action,
                    $annotation->entityType,
                    (string) $entityId,
                    $changes,
                    $userId
                );
            } catch (\Throwable $e) {
                $this->getLogger()->warning('Audit log write failed: ' . $e->getMessage(), [
                    'module' => $annotation->module,
                    'action' => $annotation->action,
                    'entity_type' => $annotation->entityType,
                    'entity_id' => $entityId,
                ]);
            }
        } else {
            $this->getLogger()->warning('Audit log skipped: empty entity_id', [
                'module' => $annotation->module,
                'action' => $annotation->action,
                'entity_type' => $annotation->entityType,
                'entity_id' => $entityId,
            ]);
        }

        return $result;
    }

    private function resolveNamedArguments(ProceedingJoinPoint $proceedingJoinPoint): array
    {
        $arguments = $proceedingJoinPoint->arguments ?? [];
        if (isset($arguments['keys']) && is_array($arguments['keys'])) {
            return $arguments['keys'];
        }

        $namedArgs = [];
        $reflection = $proceedingJoinPoint->getReflectMethod();

        foreach ($reflection->getParameters() as $index => $parameter) {
            $name = $parameter->getName();
            if (array_key_exists($name, $arguments)) {
                $namedArgs[$name] = $arguments[$name];
                continue;
            }
            if (array_key_exists($index, $arguments)) {
                $namedArgs[$name] = $arguments[$index];
            }
        }

        return $namedArgs;
    }

    private function getLogger(): StdoutLoggerInterface
    {
        return ApplicationContext::getContainer()->get(StdoutLoggerInterface::class);
    }

    private function resolveValue(?string $source, array $namedArgs, mixed $result): mixed
    {
        if ($source === null || $source === '') {
            return null;
        }

        if (str_starts_with($source, 'arg.')) {
            $key = substr($source, 4);
            return $namedArgs[$key] ?? null;
        }

        if (str_starts_with($source, 'result.')) {
            $path = substr($source, 7);
            return $this->getValueByPath($result, $path);
        }

        return $namedArgs[$source] ?? null;
    }

    private function getValueByPath(mixed $value, string $path): mixed
    {
        if ($path === '') {
            return $value;
        }

        $segments = explode('.', $path);
        $current = $value;

        foreach ($segments as $segment) {
            if (is_array($current)) {
                if (!array_key_exists($segment, $current)) {
                    return null;
                }
                $current = $current[$segment];
                continue;
            }

            if (is_object($current)) {
                if (!isset($current->{$segment})) {
                    return null;
                }
                $current = $current->{$segment};
                continue;
            }

            return null;
        }

        return $current;
    }

    private function fetchModelSnapshot(string $model, mixed $id): ?array
    {
        if (!class_exists($model)) {
            return null;
        }

        try {
            $record = $model::find($id);
            return $record ? $record->toArray() : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function isFailureResult(mixed $result): bool
    {
        if (is_bool($result)) {
            return $result === false;
        }

        return $result === null;
    }
}
