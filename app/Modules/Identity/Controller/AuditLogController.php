<?php

declare(strict_types=1);

namespace App\Identity\Controller;

use App\Common\Response\ApiResponse;
use App\Identity\Service\AuditLogService;
use Hyperf\HttpServer\Annotation\Controller;
use Hyperf\HttpServer\Annotation\GetMapping;
use Hyperf\HttpServer\Contract\RequestInterface;
use Psr\Http\Message\ResponseInterface;

#[Controller(prefix: '/api/system/audit-logs')]
class AuditLogController
{
    public function __construct(private AuditLogService $auditLogService)
    {
    }

    /**
     * 获取审计日志列表
     * GET /api/system/audit-logs
     */
    #[GetMapping('')]
    public function list(RequestInterface $request): ResponseInterface
    {
        $params = [
            'page' => (int) $request->input('page', 1),
            'page_size' => (int) $request->input('page_size', 20),
            'module' => $request->input('module'),
            'action' => $request->input('action'),
            'user_id' => $request->input('user_id'),
            'username' => $request->input('username'),
            'entity_type' => $request->input('entity_type'),
            'entity_id' => $request->input('entity_id'),
            'keyword' => $request->input('keyword'),
            'date_from' => $request->input('date_from'),
            'date_to' => $request->input('date_to'),
        ];

        $result = $this->auditLogService->list($params);
        $result['data'] = $result['items'];
        unset($result['items']);
        return ApiResponse::success($result);
    }
}
