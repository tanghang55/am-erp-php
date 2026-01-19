<?php

declare(strict_types=1);

namespace App\Identity\Service;

use App\Identity\Model\AuditLog;
use App\Identity\Model\User;
use Hyperf\HttpServer\Contract\RequestInterface;
use Hyperf\Context\ApplicationContext;

class AuditLogService
{
    /**
     * 获取审计日志列表
     */
    public function list(array $params): array
    {
        $query = AuditLog::query();

        if (!empty($params['module'])) {
            $query->where('module', $params['module']);
        }
        if (!empty($params['action'])) {
            $query->where('action', $params['action']);
        }
        if (!empty($params['user_id'])) {
            $query->where('user_id', (int) $params['user_id']);
        }
        if (!empty($params['username'])) {
            $query->where('username', 'like', '%' . $params['username'] . '%');
        }
        if (!empty($params['entity_type'])) {
            $query->where('entity_type', $params['entity_type']);
        }
        if (!empty($params['entity_id'])) {
            $query->where('entity_id', (string) $params['entity_id']);
        }
        if (!empty($params['date_from'])) {
            $query->where('created_at', '>=', $params['date_from']);
        }
        if (!empty($params['date_to'])) {
            $query->where('created_at', '<=', $params['date_to']);
        }
        if (!empty($params['keyword'])) {
            $keyword = $params['keyword'];
            $query->where(function ($q) use ($keyword) {
                $q->where('trace_id', 'like', '%' . $keyword . '%')
                    ->orWhere('username', 'like', '%' . $keyword . '%')
                    ->orWhere('entity_id', 'like', '%' . $keyword . '%');
            });
        }

        $page = (int) ($params['page'] ?? 1);
        $pageSize = (int) ($params['page_size'] ?? 20);

        $total = $query->count();
        $items = $query->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->offset(($page - 1) * $pageSize)
            ->limit($pageSize)
            ->get()
            ->toArray();

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'page_size' => $pageSize,
        ];
    }

    /**
     * 写入审计日志
     */
    public function record(
        string $module,
        string $action,
        string $entityType,
        string $entityId,
        array $changes,
        ?int $userId = null,
        ?string $traceId = null
    ): void {
        $request = ApplicationContext::getContainer()->get(RequestInterface::class);

        $resolvedTraceId = $traceId
            ?: $request->getHeaderLine('X-Trace-Id')
            ?: $request->getHeaderLine('Trace-Id')
            ?: $this->generateTraceId();

        $username = null;
        if ($userId) {
            $user = User::find($userId);
            $username = $user?->username;
        }

        AuditLog::create([
            'trace_id' => $resolvedTraceId,
            'user_id' => $userId,
            'username' => $username,
            'module' => $module,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'changes' => json_encode($changes, JSON_UNESCAPED_UNICODE),
            'ip_address' => method_exists($request, 'ip') ? $request->ip() : ($request->getServerParams()['remote_addr'] ?? null),
            'user_agent' => $request->getHeaderLine('User-Agent'),
        ]);
    }

    private function generateTraceId(): string
    {
        return 'AUD-' . date('YmdHis') . '-' . substr(md5(uniqid()), 0, 8);
    }
}
